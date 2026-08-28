<?php
namespace App\Controllers;

class CustomerController extends BaseController {

    public function index(): void {
        requireLogin();
        $search = $_GET['search'] ?? '';
        if (hasRole('admin','finance_manager')) {
            $stmt = db()->prepare("SELECT c.*, u.name as assigned_to_name FROM customers c LEFT JOIN users u ON u.id=c.assigned_to WHERE c.is_active=1 AND (c.company_name LIKE ? OR c.email LIKE ? OR c.trn_number LIKE ?) ORDER BY c.company_name");
            $stmt->execute(["%$search%","%$search%","%$search%"]);
        } else {
            $uid  = currentUser()['id'];
            $stmt = db()->prepare("SELECT c.*, u.name as assigned_to_name FROM customers c LEFT JOIN users u ON u.id=c.assigned_to WHERE c.is_active=1 AND (c.created_by=? OR c.assigned_to=?) AND (c.company_name LIKE ? OR c.email LIKE ?) ORDER BY c.company_name");
            $stmt->execute([$uid,$uid,"%$search%","%$search%"]);
        }
        $customers = $stmt->fetchAll();
        $this->view('customers/index', compact('customers','search'));
    }

    public function create(): void {
        requireLogin();
        $consultants = $this->getConsultants();
        $this->view('customers/form', ['customer'=>null,'consultants'=>$consultants,'errors'=>[]]);
    }

    public function store(): void {
        requireLogin();
        verifyCsrf();
        $errors = $this->validate();
        if ($errors) {
            $this->view('customers/form', ['customer'=>null,'consultants'=>$this->getConsultants(),'errors'=>$errors]);
            return;
        }
        $stmt = db()->prepare(
            "INSERT INTO customers (created_by,assigned_to,company_name,contact_person,email,cc_emails,phone,
             address_line1,address_line2,city,state,country,postal_code,trn_number,vat_registration_number,notes)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute($this->fields(0));
        $id = db()->lastInsertId();
        auditLog('create','customer',(int)$id,'Customer created: '.$_POST['company_name']);
        flash('success','Customer added successfully.','success');
        redirect('/customers');
    }

    public function show(string $id): void {
        requireLogin();
        $customer = $this->find((int)$id);
        if (!$customer) { $this->notFound(); return; }
        $invoices = db()->prepare("SELECT * FROM invoices WHERE customer_id=? ORDER BY created_at DESC LIMIT 20");
        $invoices->execute([$id]);
        $invoices = $invoices->fetchAll();
        $this->view('customers/show', compact('customer','invoices'));
    }

    public function edit(string $id): void {
        requireLogin();
        $customer = $this->find((int)$id);
        if (!$customer) { $this->notFound(); return; }
        $this->view('customers/form', ['customer'=>$customer,'consultants'=>$this->getConsultants(),'errors'=>[]]);
    }

    public function update(string $id): void {
        requireLogin();
        verifyCsrf();
        $customer = $this->find((int)$id);
        if (!$customer) { $this->notFound(); return; }
        $errors = $this->validate();
        if ($errors) {
            $this->view('customers/form', compact('customer','errors') + ['consultants'=>$this->getConsultants()]);
            return;
        }
        $stmt = db()->prepare(
            "UPDATE customers SET assigned_to=?,company_name=?,contact_person=?,email=?,cc_emails=?,phone=?,
             address_line1=?,address_line2=?,city=?,state=?,country=?,postal_code=?,
             trn_number=?,vat_registration_number=?,notes=? WHERE id=?"
        );
        $fields = $this->fields((int)$id);
        array_shift($fields); // remove created_by
        $fields[] = $id;
        $stmt->execute($fields);
        auditLog('update','customer',(int)$id,'Customer updated: '.$_POST['company_name']);
        flash('success','Customer updated.','success');
        redirect('/customers');
    }

    public function delete(string $id): void {
        requireRole('admin');
        verifyCsrf();
        $check = db()->prepare("SELECT COUNT(*) FROM invoices WHERE customer_id=?");
        $check->execute([$id]);
        if ($check->fetchColumn() > 0) {
            flash('error','Cannot delete customer with existing invoices.','error');
            redirect('/customers');
            return;
        }
        db()->prepare("UPDATE customers SET is_active=0 WHERE id=?")->execute([$id]);
        flash('success','Customer removed.','success');
        redirect('/customers');
    }

    private function find(int $id): ?array {
        $stmt = db()->prepare("SELECT c.*, u.name as assigned_to_name FROM customers c LEFT JOIN users u ON u.id=c.assigned_to WHERE c.id=? AND c.is_active=1 LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    private function validate(): array {
        $errors = [];
        if (empty($_POST['company_name'])) $errors[] = 'Company name is required.';
        if (!empty($_POST['email']) && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        return $errors;
    }

    private function fields(int $id): array {
        $p = $_POST;
        return [
            $id ?: currentUser()['id'],
            !empty($p['assigned_to']) ? (int)$p['assigned_to'] : null,
            $p['company_name'] ?? '',
            $p['contact_person'] ?? '',
            $p['email'] ?? '',
            $p['cc_emails'] ?? '',
            $p['phone'] ?? '',
            $p['address_line1'] ?? '',
            $p['address_line2'] ?? '',
            $p['city'] ?? '',
            $p['state'] ?? '',
            $p['country'] ?? '',
            $p['postal_code'] ?? '',
            $p['trn_number'] ?? '',
            $p['vat_registration_number'] ?? '',
            $p['notes'] ?? '',
        ];
    }

    private function getConsultants(): array {
        return db()->query("SELECT u.id, u.name FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name='finance_consultant' AND u.is_active=1 ORDER BY u.name")->fetchAll();
    }
}
