<?php
namespace App\Controllers;

use App\Services\PdfService;
use App\Services\EmailService;

class PaymentController extends BaseController {

    public function store(string $invoiceId): void {
        requireLogin();
        verifyCsrf();

        $stmt = db()->prepare("SELECT i.*, c.company_name, c.email, c.cc_emails FROM invoices i JOIN customers c ON c.id=i.customer_id WHERE i.id=? LIMIT 1");
        $stmt->execute([$invoiceId]);
        $invoice = $stmt->fetch();
        if (!$invoice) { $this->json(['success'=>false,'message'=>'Invoice not found'],404); return; }

        $amount    = (float)($_POST['amount'] ?? 0);
        $date      = $_POST['payment_date'] ?? date('Y-m-d');
        $mode      = $_POST['payment_mode'] ?? 'bank_transfer';
        $ref       = $_POST['reference_number'] ?? '';
        $notes     = $_POST['notes'] ?? '';
        $sendReceipt = !empty($_POST['send_receipt']);

        if ($amount <= 0) { $this->json(['success'=>false,'message'=>'Invalid amount'],422); return; }

        $receiptNum = generateReceiptNumber();
        db()->prepare(
            "INSERT INTO payments (invoice_id,recorded_by,amount,payment_date,payment_mode,reference_number,notes,receipt_number)
             VALUES (?,?,?,?,?,?,?,?)"
        )->execute([$invoiceId, currentUser()['id'], $amount, $date, $mode, $ref, $notes, $receiptNum]);
        $paymentId = db()->lastInsertId();

        // Update invoice paid/due
        $newPaid = (float)$invoice['amount_paid'] + $amount;
        $newDue  = max(0, (float)$invoice['total'] - $newPaid);
        $newStatus = $newDue <= 0 ? 'paid' : ($newPaid > 0 ? 'partial' : $invoice['status']);
        db()->prepare("UPDATE invoices SET amount_paid=?, amount_due=?, status=? WHERE id=?")
           ->execute([$newPaid, $newDue, $newStatus, $invoiceId]);

        auditLog('payment','invoice',(int)$invoiceId,"Payment of {$invoice['currency']}{$amount} recorded. Receipt: {$receiptNum}");

        // Send receipt email if requested
        if ($sendReceipt && $invoice['email']) {
            $payment  = $this->getPayment((int)$paymentId);
            $customer = db()->prepare("SELECT * FROM customers WHERE id=? LIMIT 1");
            $customer->execute([$invoice['customer_id']]);
            $customer = $customer->fetch();

            $pdf = PdfService::generateReceiptPdf($payment, $invoice, $customer);
            $subject = EmailService::renderTemplate('email_subject_receipt', [
                'receipt_number' => $receiptNum,
                'company_name'   => setting('company_name'),
            ]);
            $body = EmailService::renderTemplate('email_template_receipt', [
                'customer_name'  => $invoice['company_name'],
                'currency'       => $invoice['currency'],
                'amount'         => number_format($amount,2),
                'payment_date'   => formatDate($date),
                'receipt_number' => $receiptNum,
                'company_name'   => setting('company_name'),
            ]);
            $ccList = array_filter(array_map('trim', explode(',', $invoice['cc_emails'] ?? '')));
            EmailService::send($invoice['email'], $invoice['company_name'], $subject, $body,
                [['string'=>$pdf,'name'=>"Receipt-{$receiptNum}.pdf"]], $ccList);
        }

        $this->json(['success'=>true,'message'=>"Payment recorded. Receipt: {$receiptNum}",'receipt_number'=>$receiptNum]);
    }

    public function receipt(string $paymentId): void {
        requireLogin();
        $payment = $this->getPayment((int)$paymentId);
        if (!$payment) { $this->notFound(); return; }
        $stmt = db()->prepare("SELECT i.*, c.* FROM invoices i JOIN customers c ON c.id=i.customer_id WHERE i.id=? LIMIT 1");
        $stmt->execute([$payment['invoice_id']]);
        $row = $stmt->fetch();
        $invoice  = $row;
        $customer = $row;
        echo PdfService::renderReceiptHtml($payment, $invoice, $customer);
        exit;
    }

    public function receiptPdf(string $paymentId): void {
        requireLogin();
        $payment = $this->getPayment((int)$paymentId);
        if (!$payment) { $this->notFound(); return; }
        $stmt = db()->prepare("SELECT i.*, c.* FROM invoices i JOIN customers c ON c.id=i.customer_id WHERE i.id=? LIMIT 1");
        $stmt->execute([$payment['invoice_id']]);
        $row      = $stmt->fetch();
        $pdf      = PdfService::generateReceiptPdf($payment, $row, $row);
        $this->pdf($pdf, 'Receipt-' . $payment['receipt_number'] . '.pdf');
    }

    public function delete(string $paymentId): void {
        requireRole('admin');
        verifyCsrf();
        $payment = $this->getPayment((int)$paymentId);
        if ($payment) {
            $invoiceId = $payment['invoice_id'];
            db()->prepare("DELETE FROM payments WHERE id=?")->execute([$paymentId]);
            // Recalculate
            $totals = db()->prepare("SELECT COALESCE(SUM(amount),0) as paid FROM payments WHERE invoice_id=?");
            $totals->execute([$invoiceId]);
            $paid = (float)$totals->fetchColumn();
            $inv  = db()->prepare("SELECT total FROM invoices WHERE id=?");
            $inv->execute([$invoiceId]);
            $total = (float)$inv->fetchColumn();
            $due   = max(0, $total - $paid);
            $status = $due <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'sent');
            db()->prepare("UPDATE invoices SET amount_paid=?,amount_due=?,status=? WHERE id=?")
               ->execute([$paid, $due, $status, $invoiceId]);
            flash('success','Payment deleted.','success');
        }
        redirect('/invoices/' . ($payment['invoice_id'] ?? ''));
    }

    private function getPayment(int $id): ?array {
        $stmt = db()->prepare("SELECT p.*, u.name as recorded_by_name FROM payments p JOIN users u ON u.id=p.recorded_by WHERE p.id=? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
