#!/usr/bin/env php
<?php
/**
 * InvoicePro Recurring Invoice Processor
 * Run daily via cron: 0 8 * * * /usr/bin/php /path/to/invoicepro/cron/process-recurring.php
 */

define('ROOT', dirname(__DIR__));
require_once ROOT . '/config/app.php';

use App\Services\EmailService;
use App\Services\PdfService;

echo "[" . date('Y-m-d H:i:s') . "] Processing recurring invoices...\n";

$invoices = db()->query(
    "SELECT i.*, c.email as customer_email, c.company_name as customer_company,
            c.cc_emails, c.trn_number as customer_trn,
            c.address_line1, c.city, c.country
     FROM invoices i
     JOIN customers c ON c.id = i.customer_id
     WHERE i.recurring_active = 1
       AND i.recurring_type != 'none'
       AND i.recurring_next_date <= CURDATE()
       AND (i.recurring_end_date IS NULL OR i.recurring_end_date >= CURDATE())
       AND i.status NOT IN ('cancelled')"
)->fetchAll();

foreach ($invoices as $invoice) {
    echo "  Processing invoice #{$invoice['invoice_number']} (ID: {$invoice['id']})\n";

    try {
        // Generate new invoice number
        $newNum = generateInvoiceNumber();

        // Create new invoice
        db()->prepare(
            "INSERT INTO invoices (invoice_number, created_by, customer_id, salesperson_name, status,
             invoice_date, due_date, po_number, currency, subtotal, tax_total, discount_amount,
             total, amount_paid, amount_due, notes, terms, bank_details, template_id,
             recurring_type, recurring_active, recurring_end_date, parent_invoice_id)
             VALUES (?,?,?,?,'draft',CURDATE(),
             DATE_ADD(CURDATE(), INTERVAL ? DAY),
             ?,?,?,?,?,?,?,0,?,?,?,?,?,?,?,?,?)"
        )->execute([
            $newNum,
            $invoice['created_by'],
            $invoice['customer_id'],
            $invoice['salesperson_name'],
            (int)setting('default_due_days', 30),
            $invoice['po_number'],
            $invoice['currency'],
            $invoice['subtotal'],
            $invoice['tax_total'],
            $invoice['discount_amount'],
            $invoice['total'],
            $invoice['total'], // amount_due = total (new invoice)
            $invoice['notes'],
            $invoice['terms'],
            $invoice['bank_details'],
            $invoice['template_id'],
            $invoice['recurring_type'],
            1,
            $invoice['recurring_end_date'],
            $invoice['id'], // parent_invoice_id
        ]);
        $newInvoiceId = db()->lastInsertId();

        // Copy line items
        $items = db()->prepare("SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY sort_order");
        $items->execute([$invoice['id']]);
        foreach ($items->fetchAll() as $item) {
            db()->prepare(
                "INSERT INTO invoice_items (invoice_id,product_id,sku,description,quantity,unit,
                 unit_price,tax_id,tax_rate,tax_amount,line_subtotal,line_total,sort_order)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)"
            )->execute([
                $newInvoiceId, $item['product_id'], $item['sku'], $item['description'],
                $item['quantity'], $item['unit'], $item['unit_price'], $item['tax_id'],
                $item['tax_rate'], $item['tax_amount'], $item['line_subtotal'],
                $item['line_total'], $item['sort_order'],
            ]);
        }

        // Update recurring_next_date on source invoice
        $nextMap = ['monthly'=>'+1 month','quarterly'=>'+3 months','yearly'=>'+1 year'];
        $nextDate = date('Y-m-d', strtotime($nextMap[$invoice['recurring_type']] ?? '+1 month'));
        db()->prepare("UPDATE invoices SET recurring_next_date=? WHERE id=?")
           ->execute([$nextDate, $invoice['id']]);

        // Fetch newly created invoice for PDF
        $newInv = db()->prepare("SELECT * FROM invoices WHERE id=? LIMIT 1");
        $newInv->execute([$newInvoiceId]);
        $newInv = $newInv->fetch();

        $customer = db()->prepare("SELECT * FROM customers WHERE id=? LIMIT 1");
        $customer->execute([$invoice['customer_id']]);
        $customer = $customer->fetch();

        $itemsFetched = db()->prepare("SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY sort_order");
        $itemsFetched->execute([$newInvoiceId]);
        $itemsFetched = $itemsFetched->fetchAll();

        // Generate PDF and send email
        if (!empty($invoice['customer_email'])) {
            $pdfContent = PdfService::generateInvoicePdf($newInv, $itemsFetched, $customer);
            $subject    = EmailService::renderTemplate('email_subject_invoice', [
                'invoice_number' => $newNum,
                'company_name'   => setting('company_name'),
            ]);
            $body = EmailService::renderTemplate('email_template_invoice', [
                'customer_name'  => $invoice['customer_company'],
                'invoice_number' => $newNum,
                'currency'       => $newInv['currency'],
                'total'          => number_format((float)$newInv['total'], 2),
                'due_date'       => $newInv['due_date'] ? formatDate($newInv['due_date']) : '-',
                'notes'          => $newInv['notes'] ?? '',
                'company_name'   => setting('company_name'),
                'company_email'  => setting('company_email'),
            ]);
            $ccList = array_filter(array_map('trim', explode(',', $invoice['cc_emails'] ?? '')));
            $sent = EmailService::send(
                $invoice['customer_email'],
                $invoice['customer_company'],
                $subject,
                $body,
                [['string' => $pdfContent, 'name' => "Invoice-{$newNum}.pdf"]],
                $ccList
            );

            if ($sent) {
                db()->prepare("UPDATE invoices SET status='sent', sent_at=NOW() WHERE id=?")
                   ->execute([$newInvoiceId]);
                echo "    ✓ Sent to {$invoice['customer_email']}\n";
            } else {
                echo "    ✗ Email failed for {$invoice['customer_email']}\n";
            }
        }

        // Notify admins
        $admins = db()->query("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name IN ('admin','finance_manager') AND u.is_active=1")->fetchAll();
        foreach ($admins as $a) {
            createNotification($a['id'], 'recurring', 'Recurring Invoice Created',
                "Invoice #{$newNum} auto-generated from #{$invoice['invoice_number']} for {$invoice['customer_company']}",
                "/invoices/{$newInvoiceId}");
        }

        echo "    ✓ Created invoice #{$newNum} (ID: {$newInvoiceId})\n";

    } catch (\Throwable $e) {
        echo "    ✗ ERROR: " . $e->getMessage() . "\n";
        error_log("Recurring cron error for invoice {$invoice['id']}: " . $e->getMessage());
    }
}

echo "[" . date('Y-m-d H:i:s') . "] Done. Processed " . count($invoices) . " recurring invoice(s).\n";
