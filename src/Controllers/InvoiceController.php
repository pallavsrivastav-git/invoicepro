<?php
namespace App\Controllers;

use App\Services\EmailService;
use App\Services\PdfService;

class InvoiceController extends BaseController {

    // ── Allowed customer IDs for current user ────────────────────────────────
    private function allowedCustomerIds(): array {
        $user = currentUser();
        if (hasRole('admin','finance_manager')) return [];  // empty = all

        $stmt = db()->prepare(
            "SELECT id FROM customers WHERE created_by=? OR assigned_to=?"
        );
        $stmt->execute([$user['id'], $user['id']]);
        return array_column($stmt->fetchAll(), 'id');
    }

    private function invoiceQuery(string $extra = '', array $params = []): array {
        $user = currentUser();

        if (hasRole('admin','finance_manager')) {
            $where = "1=1";
        } else {
            $cids = $this->allowedCustomerIds();
            $cidList = $cids ? implode(',', array_map('intval',$cids)) : '0';
            $where = "(i.created_by = {$user['id']} OR i.customer_id IN ({$cidList}))";
        }

        $sql = "SELECT i.*, c.company_name as customer_name, u.name as created_by_name
                FROM invoices i
                JOIN customers c ON c.id = i.customer_id
                JOIN users u ON u.id = i.created_by
                WHERE {$where} {$extra}
                ORDER BY i.created_at DESC";

        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function index(): void {
        requireLogin();
        $status   = $_GET['status'] ?? '';
        $search   = $_GET['search'] ?? '';
        $extra    = '';
        $params   = [];

        if ($status) { $extra .= " AND i.status=?"; $params[] = $status; }
        if ($search) { $extra .= " AND (i.invoice_number LIKE ? OR c.company_name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

        $invoices = $this->invoiceQuery($extra, $params);
        $this->view('invoices/index', compact('invoices','status','search'));
    }

    public function create(): void {
        requireLogin();
        $customers = $this->getCustomerList();
        $taxes     = $this->getTaxList();
        $defaults  = [
            'invoice_number' => generateInvoiceNumber(),
            'invoice_date'   => date('Y-m-d'),
            'due_date'       => date('Y-m-d', strtotime('+' . setting('default_due_days',30) . ' days')),
            'currency'       => setting('default_currency','AED'),
            'notes'          => setting('invoice_notes',''),
            'terms'          => setting('invoice_terms',''),
            'bank_details'   => setting('bank_details',''),
            'salesperson_name'=> currentUser()['name'],
        ];
        $this->view('invoices/form', compact('customers','taxes','defaults') + ['invoice'=>null,'items'=>[],'errors'=>[]]);
    }

    public function store(): void {
        requireLogin();
        verifyCsrf();
        $data = $this->validateAndSave(null);
        if (isset($data['errors'])) {
            $customers = $this->getCustomerList();
            $taxes     = $this->getTaxList();
            $this->view('invoices/form', $data + compact('customers','taxes'));
            return;
        }
        auditLog('create','invoice',$data['id'],'Invoice ' . $data['invoice_number'] . ' created');
        $this->notifyAdmins('New Invoice Created', 'Invoice ' . $data['invoice_number'] . ' was created by ' . currentUser()['name'], '/invoices/'.$data['id']);
        flash('success', 'Invoice ' . $data['invoice_number'] . ' created successfully.', 'success');
        redirect('/invoices/' . $data['id']);
    }

    public function show(string $id): void {
        requireLogin();
        $invoice  = $this->findInvoice((int)$id);
        if (!$invoice) { $this->notFound(); return; }
        $items    = $this->getItems((int)$id);
        $customer = $this->getCustomer($invoice['customer_id']);
        $payments = $this->getPayments((int)$id);
        $taxes    = $this->getTaxList();
        $this->view('invoices/show', compact('invoice','items','customer','payments','taxes'));
    }

    public function edit(string $id): void {
        requireLogin();
        $invoice = $this->findInvoice((int)$id);
        if (!$invoice || !$this->canEdit($invoice)) { $this->notFound(); return; }
        $items     = $this->getItems((int)$id);
        $customers = $this->getCustomerList();
        $taxes     = $this->getTaxList();
        $this->view('invoices/form', compact('invoice','items','customers','taxes') + ['defaults'=>$invoice,'errors'=>[]]);
    }

    public function update(string $id): void {
        requireLogin();
        verifyCsrf();
        $invoice = $this->findInvoice((int)$id);
        if (!$invoice || !$this->canEdit($invoice)) { $this->notFound(); return; }
        $data = $this->validateAndSave((int)$id);
        if (isset($data['errors'])) {
            $customers = $this->getCustomerList();
            $taxes     = $this->getTaxList();
            $this->view('invoices/form', $data + compact('customers','taxes'));
            return;
        }
        auditLog('update','invoice',(int)$id,'Invoice updated');
        flash('success','Invoice updated successfully.','success');
        redirect('/invoices/' . $id);
    }

    public function delete(string $id): void {
        requireRole('admin');
        verifyCsrf();
        $inv = $this->findInvoice((int)$id);
        if ($inv) {
            db()->prepare("DELETE FROM invoices WHERE id=?")->execute([$id]);
            auditLog('delete','invoice',(int)$id,'Invoice '.$inv['invoice_number'].' deleted');
            flash('success','Invoice deleted.','success');
        }
        redirect('/invoices');
    }

    public function send(string $id): void {
        requireLogin();
        verifyCsrf();
        $invoice  = $this->findInvoice((int)$id);
        if (!$invoice) { $this->json(['success'=>false,'message'=>'Not found'],404); return; }

        $customer = $this->getCustomer($invoice['customer_id']);
        $items    = $this->getItems((int)$id);
        $payments = $this->getPayments((int)$id);

        $pdfContent = PdfService::generateInvoicePdf($invoice, $items, $customer, $payments);
        $subject    = EmailService::renderTemplate('email_subject_invoice', [
            'invoice_number' => $invoice['invoice_number'],
            'company_name'   => setting('company_name'),
        ]);
        $body = EmailService::renderTemplate('email_template_invoice', [
            'customer_name'  => $customer['company_name'],
            'invoice_number' => $invoice['invoice_number'],
            'currency'       => $invoice['currency'],
            'total'          => number_format((float)$invoice['total'],2),
            'due_date'       => $invoice['due_date'] ? formatDate($invoice['due_date']) : '-',
            'notes'          => $invoice['notes'] ?? '',
            'company_name'   => setting('company_name'),
            'company_email'  => setting('company_email'),
        ]);

        $ccList = array_filter(array_map('trim', explode(',', $customer['cc_emails'] ?? '')));
        if (!empty($_POST['extra_cc'])) {
            $ccList = array_merge($ccList, array_filter(array_map('trim', explode(',', $_POST['extra_cc']))));
        }

        $sent = EmailService::send(
            $customer['email'],
            $customer['company_name'],
            $subject,
            $body,
            [['string' => $pdfContent, 'name' => 'Invoice-' . $invoice['invoice_number'] . '.pdf']],
            $ccList
        );

        if ($sent) {
            db()->prepare("UPDATE invoices SET status='sent', sent_at=NOW() WHERE id=? AND status='draft'")->execute([$id]);
            auditLog('send','invoice',(int)$id,'Invoice emailed to '.$customer['email']);
            $this->json(['success'=>true,'message'=>'Invoice sent to '.$customer['email']]);
        } else {
            $this->json(['success'=>false,'message'=>'Failed to send email. Check SMTP settings.'],500);
        }
    }

    public function pdf(string $id): void {
        requireLogin();
        $invoice  = $this->findInvoice((int)$id);
        if (!$invoice) { $this->notFound(); return; }
        $items    = $this->getItems((int)$id);
        $customer = $this->getCustomer($invoice['customer_id']);
        $payments = $this->getPayments((int)$id);
        $content  = PdfService::generateInvoicePdf($invoice, $items, $customer, $payments);
        $this->pdf($content, 'Invoice-' . $invoice['invoice_number'] . '.pdf');
    }

    public function printView(string $id): void {
        requireLogin();
        $invoice  = $this->findInvoice((int)$id);
        if (!$invoice) { $this->notFound(); return; }
        $items    = $this->getItems((int)$id);
        $customer = $this->getCustomer($invoice['customer_id']);
        $payments = $this->getPayments((int)$id);
        echo PdfService::renderInvoiceHtml($invoice, $items, $customer, $payments);
        exit;
    }

    public function duplicate(string $id): void {
        requireLogin();
        verifyCsrf();
        $invoice = $this->findInvoice((int)$id);
        if (!$invoice) { $this->notFound(); return; }
        $items   = $this->getItems((int)$id);

        $newNum = generateInvoiceNumber();
        $stmt   = db()->prepare(
            "INSERT INTO invoices (invoice_number,created_by,customer_id,salesperson_name,status,
             invoice_date,due_date,po_number,currency,subtotal,tax_total,discount_amount,total,
             amount_due,notes,terms,bank_details,template_id)
             VALUES (?,?,?,?,'draft',?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            $newNum, currentUser()['id'], $invoice['customer_id'], $invoice['salesperson_name'],
            date('Y-m-d'),
            date('Y-m-d', strtotime('+' . setting('default_due_days',30) . ' days')),
            $invoice['po_number'], $invoice['currency'],
            $invoice['subtotal'], $invoice['tax_total'], $invoice['discount_amount'],
            $invoice['total'], $invoice['total'],
            $invoice['notes'], $invoice['terms'], $invoice['bank_details'],
            $invoice['template_id'],
        ]);
        $newId = db()->lastInsertId();
        foreach ($items as $item) {
            db()->prepare(
                "INSERT INTO invoice_items (invoice_id,product_id,sku,description,quantity,unit,
                 unit_price,tax_id,tax_rate,tax_amount,line_subtotal,line_total,sort_order)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)"
            )->execute([$newId,$item['product_id'],$item['sku'],$item['description'],
                $item['quantity'],$item['unit'],$item['unit_price'],$item['tax_id'],
                $item['tax_rate'],$item['tax_amount'],$item['line_subtotal'],$item['line_total'],$item['sort_order']]);
        }
        flash('success','Invoice duplicated as draft ' . $newNum . '.','success');
        redirect('/invoices/' . $newId);
    }

    // ── Private helpers ──────────────────────────────────────────────────────

    private function validateAndSave(?int $id): array {
        $post     = $_POST;
        $invoice  = null;
        if ($id) $invoice = $this->findInvoice($id);

        $errors = [];
        if (empty($post['customer_id'])) $errors[] = 'Customer is required.';
        if (empty($post['invoice_date'])) $errors[] = 'Invoice date is required.';
        if (empty($post['invoice_number'])) $errors[] = 'Invoice number is required.';
        if (empty($post['items']) || !is_array($post['items'])) $errors[] = 'At least one line item is required.';

        if ($errors) {
            return ['errors' => $errors, 'invoice' => $invoice, 'items' => $post['items'] ?? [], 'defaults' => $post];
        }

        // Calculate totals
        $subtotal   = 0;
        $taxTotal   = 0;
        $parsedItems = [];
        foreach ($post['items'] as $idx => $item) {
            if (empty($item['description'])) continue;
            $qty        = (float)($item['quantity'] ?? 1);
            $unitPrice  = (float)($item['unit_price'] ?? 0);
            $taxRate    = (float)($item['tax_rate'] ?? 0);
            $lineSub    = round($qty * $unitPrice, 2);
            $taxAmt     = round($lineSub * $taxRate / 100, 2);
            $lineTotal  = $lineSub + $taxAmt;
            $subtotal   += $lineSub;
            $taxTotal   += $taxAmt;
            $parsedItems[] = [
                'product_id'   => (int)($item['product_id'] ?? 0) ?: null,
                'sku'          => $item['sku'] ?? '',
                'description'  => $item['description'],
                'quantity'     => $qty,
                'unit'         => $item['unit'] ?? 'Unit',
                'unit_price'   => $unitPrice,
                'tax_id'       => (int)($item['tax_id'] ?? 0) ?: null,
                'tax_rate'     => $taxRate,
                'tax_amount'   => $taxAmt,
                'line_subtotal'=> $lineSub,
                'line_total'   => $lineTotal,
                'sort_order'   => $idx,
            ];
        }

        $discount  = (float)($post['discount_amount'] ?? 0);
        $total     = $subtotal + $taxTotal - $discount;
        $amountPaid = $invoice ? (float)$invoice['amount_paid'] : 0;
        $amountDue  = max(0, $total - $amountPaid);
        $status     = $post['status'] ?? ($invoice['status'] ?? 'draft');

        // Save/update invoice
        if ($id) {
            db()->prepare(
                "UPDATE invoices SET invoice_number=?,customer_id=?,salesperson_name=?,status=?,
                 invoice_date=?,due_date=?,po_number=?,currency=?,subtotal=?,tax_total=?,
                 discount_amount=?,total=?,amount_due=?,notes=?,terms=?,bank_details=?,
                 template_id=?,recurring_type=?,recurring_active=?,recurring_end_date=?,
                 internal_comments=? WHERE id=?"
            )->execute([
                $post['invoice_number'], $post['customer_id'], $post['salesperson_name'] ?? '',
                $status, $post['invoice_date'], $post['due_date'] ?? null,
                $post['po_number'] ?? '', $post['currency'] ?? 'AED',
                $subtotal, $taxTotal, $discount, $total, $amountDue,
                $post['notes'] ?? '', $post['terms'] ?? '', $post['bank_details'] ?? '',
                (int)($post['template_id'] ?? 1),
                $post['recurring_type'] ?? 'none',
                !empty($post['recurring_active']) ? 1 : 0,
                $post['recurring_end_date'] ?? null,
                $post['internal_comments'] ?? '',
                $id,
            ]);
            db()->prepare("DELETE FROM invoice_items WHERE invoice_id=?")->execute([$id]);
            $returnId = $id;
        } else {
            db()->prepare(
                "INSERT INTO invoices (invoice_number,created_by,customer_id,salesperson_name,status,
                 invoice_date,due_date,po_number,currency,subtotal,tax_total,discount_amount,total,
                 amount_paid,amount_due,notes,terms,bank_details,template_id,recurring_type,
                 recurring_active,recurring_end_date,internal_comments)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,0,?,?,?,?,?,?,?,?,?)"
            )->execute([
                $post['invoice_number'], currentUser()['id'], $post['customer_id'],
                $post['salesperson_name'] ?? '', $status, $post['invoice_date'],
                $post['due_date'] ?? null, $post['po_number'] ?? '',
                $post['currency'] ?? 'AED', $subtotal, $taxTotal, $discount, $total, $amountDue,
                $post['notes'] ?? '', $post['terms'] ?? '', $post['bank_details'] ?? '',
                (int)($post['template_id'] ?? 1), $post['recurring_type'] ?? 'none',
                !empty($post['recurring_active']) ? 1 : 0, $post['recurring_end_date'] ?? null,
                $post['internal_comments'] ?? '',
            ]);
            $returnId = (int)db()->lastInsertId();
        }

        // Save items + upsert product master
        foreach ($parsedItems as $item) {
            db()->prepare(
                "INSERT INTO invoice_items (invoice_id,product_id,sku,description,quantity,unit,
                 unit_price,tax_id,tax_rate,tax_amount,line_subtotal,line_total,sort_order)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)"
            )->execute([$returnId, $item['product_id'], $item['sku'], $item['description'],
                $item['quantity'], $item['unit'], $item['unit_price'], $item['tax_id'],
                $item['tax_rate'], $item['tax_amount'], $item['line_subtotal'],
                $item['line_total'], $item['sort_order']]);

            // Auto-save/update product master data
            if (!empty($item['sku'])) {
                $existing = db()->prepare("SELECT id FROM products WHERE sku=? LIMIT 1");
                $existing->execute([$item['sku']]);
                $prod = $existing->fetch();
                if ($prod) {
                    db()->prepare("UPDATE products SET name=?,description=?,unit_price=?,unit=?,default_tax_id=?,updated_at=NOW() WHERE id=?")
                       ->execute([$item['description'], $item['description'], $item['unit_price'],
                                  $item['unit'], $item['tax_id'], $prod['id']]);
                } else {
                    db()->prepare("INSERT INTO products (created_by,sku,name,description,unit_price,unit,default_tax_id) VALUES (?,?,?,?,?,?,?)")
                       ->execute([currentUser()['id'], $item['sku'], $item['description'],
                                  $item['description'], $item['unit_price'], $item['unit'], $item['tax_id']]);
                }
            }
        }

        // Set recurring next date
        if (!empty($post['recurring_active']) && $post['recurring_type'] !== 'none') {
            $nextMap = ['monthly'=>'+1 month','quarterly'=>'+3 months','yearly'=>'+1 year'];
            $next    = date('Y-m-d', strtotime($nextMap[$post['recurring_type']] ?? '+1 month', strtotime($post['invoice_date'])));
            db()->prepare("UPDATE invoices SET recurring_next_date=? WHERE id=?")->execute([$next, $returnId]);
        }

        $inv = $this->findInvoice($returnId);
        return ['id' => $returnId, 'invoice_number' => $inv['invoice_number']];
    }

    private function findInvoice(int $id): ?array {
        $user = currentUser();
        $stmt = db()->prepare(
            "SELECT i.*, c.company_name as customer_name
             FROM invoices i JOIN customers c ON c.id=i.customer_id
             WHERE i.id=? LIMIT 1"
        );
        $stmt->execute([$id]);
        $inv = $stmt->fetch() ?: null;

        if (!$inv) return null;

        // Access control for consultant
        if (hasRole('finance_consultant')) {
            $allowed = $this->allowedCustomerIds();
            if ($inv['created_by'] != $user['id'] && !in_array($inv['customer_id'], $allowed)) {
                return null;
            }
        }
        return $inv;
    }

    private function canEdit(array $invoice): bool {
        if (hasRole('admin')) return true;
        if (hasRole('finance_manager')) return false;
        return $invoice['created_by'] == currentUser()['id'];
    }

    private function getItems(int $invoiceId): array {
        $stmt = db()->prepare("SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY sort_order");
        $stmt->execute([$invoiceId]);
        return $stmt->fetchAll();
    }

    private function getCustomer(int $id): array {
        $stmt = db()->prepare("SELECT * FROM customers WHERE id=? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: [];
    }

    private function getPayments(int $invoiceId): array {
        $stmt = db()->prepare(
            "SELECT p.*, u.name as recorded_by_name FROM payments p
             JOIN users u ON u.id=p.recorded_by WHERE p.invoice_id=? ORDER BY p.payment_date"
        );
        $stmt->execute([$invoiceId]);
        return $stmt->fetchAll();
    }

    private function getCustomerList(): array {
        if (hasRole('admin','finance_manager')) {
            return db()->query("SELECT id, company_name, email, cc_emails, trn_number FROM customers WHERE is_active=1 ORDER BY company_name")->fetchAll();
        }
        $uid  = currentUser()['id'];
        $stmt = db()->prepare("SELECT id, company_name, email, cc_emails, trn_number FROM customers WHERE is_active=1 AND (created_by=? OR assigned_to=?) ORDER BY company_name");
        $stmt->execute([$uid, $uid]);
        return $stmt->fetchAll();
    }

    private function getTaxList(): array {
        return db()->query("SELECT * FROM taxes WHERE is_active=1 ORDER BY rate")->fetchAll();
    }

    private function notifyAdmins(string $title, string $message, string $link = ''): void {
        $admins = db()->query("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name IN ('admin','finance_manager') AND u.is_active=1")->fetchAll();
        foreach ($admins as $a) {
            createNotification($a['id'], 'invoice', $title, $message, $link);
        }
    }
}
