<?php
namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\EmailService;

class UserController extends BaseController {

    public function index(): void {
        requireRole('admin');
        $users = db()->query(
            "SELECT u.*, r.name as role FROM users u JOIN roles r ON r.id=u.role_id ORDER BY u.created_at DESC"
        )->fetchAll();
        $roles = db()->query("SELECT * FROM roles ORDER BY id")->fetchAll();
        $customers = db()->query("SELECT id, company_name FROM customers WHERE is_active=1 ORDER BY company_name")->fetchAll();
        $this->view('admin/users/index', compact('users','roles','customers'));
    }

    public function invite(): void {
        requireRole('admin');
        verifyCsrf();
        $email   = trim($_POST['email'] ?? '');
        $name    = trim($_POST['name'] ?? '');
        $roleId  = (int)($_POST['role_id'] ?? 3);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error','Invalid email address.','error');
            redirect('/admin/users');
        }

        // Check duplicate
        $exists = db()->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
        $exists->execute([$email]);
        if ($exists->fetch()) {
            flash('error','A user with this email already exists.','error');
            redirect('/admin/users');
        }

        $token   = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+7 days'));

        db()->prepare(
            "INSERT INTO users (role_id,name,email,password_hash,is_active,invite_token,invite_expires_at)
             VALUES (?,?,?,?,1,?,?)"
        )->execute([$roleId, $name, $email,
            password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT), // placeholder
            $token, $expires]);
        $uid = db()->lastInsertId();

        $inviteUrl = ($_ENV['APP_URL']??'') . '/auth/invite?token=' . $token;
        $companyName = setting('company_name');
        $body = "<p>Hi {$name},</p><p>You have been invited to join <strong>{$companyName}</strong> InvoicePro.</p><p>Click below to set your password and activate your account:</p><p><a href=\"{$inviteUrl}\" style=\"background:#1a56db;color:#fff;padding:10px 20px;text-decoration:none;border-radius:6px;display:inline-block\">Accept Invitation</a></p><p>This link expires in 7 days.</p>";

        $sent = EmailService::send($email, $name, "You're invited to {$companyName} InvoicePro", $body);

        auditLog('invite','user',(int)$uid,"Invited user: {$email}");
        flash('success', $sent ? "Invitation sent to {$email}." : "User created but email failed. Invite link: {$inviteUrl}", $sent ? 'success' : 'warning');
        redirect('/admin/users');
    }

    public function edit(string $id): void {
        requireRole('admin');
        $user  = $this->findUser((int)$id);
        if (!$user) { $this->notFound(); return; }
        $roles = db()->query("SELECT * FROM roles ORDER BY id")->fetchAll();
        $customers = db()->query("SELECT id, company_name, assigned_to FROM customers WHERE is_active=1 ORDER BY company_name")->fetchAll();
        $this->view('admin/users/edit', compact('user','roles','customers'));
    }

    public function update(string $id): void {
        requireRole('admin');
        verifyCsrf();
        $user = $this->findUser((int)$id);
        if (!$user) { $this->notFound(); return; }

        db()->prepare(
            "UPDATE users SET name=?,email=?,role_id=?,phone=?,company_name=?,city=?,country=?,is_active=? WHERE id=?"
        )->execute([
            $_POST['name'], $_POST['email'], $_POST['role_id'],
            $_POST['phone']??'', $_POST['company_name']??'', $_POST['city']??'', $_POST['country']??'',
            !empty($_POST['is_active'])?1:0, $id,
        ]);
        auditLog('update','user',(int)$id,'Admin updated user: '.$_POST['email']);
        flash('success','User updated.','success');
        redirect('/admin/users');
    }

    public function resetPassword(string $id): void {
        requireRole('admin');
        verifyCsrf();
        $user = $this->findUser((int)$id);
        if (!$user) { $this->json(['success'=>false,'message'=>'Not found'],404); return; }

        $token   = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
        db()->prepare("UPDATE users SET password_reset_token=?, password_reset_expires=? WHERE id=?")
           ->execute([$token, $expires, $id]);

        $resetUrl = ($_ENV['APP_URL']??'') . '/auth/reset?token=' . $token . '&email=' . urlencode($user['email']);
        $body = "<p>Hi {$user['name']},</p><p>Your password has been reset by an administrator.</p><p><a href=\"{$resetUrl}\">Click here to set a new password</a></p><p>This link expires in 24 hours.</p>";
        $sent = EmailService::send($user['email'], $user['name'], 'Password Reset - ' . setting('company_name'), $body);

        $this->json(['success'=>true,'message'=>$sent ? 'Reset email sent.' : 'User updated but email failed. Link: '.$resetUrl]);
    }

    public function toggle(string $id): void {
        requireRole('admin');
        verifyCsrf();
        if ((int)$id === currentUser()['id']) {
            $this->json(['success'=>false,'message'=>'Cannot deactivate yourself.'],422);
            return;
        }
        $user = $this->findUser((int)$id);
        if (!$user) { $this->json(['success'=>false,'message'=>'Not found'],404); return; }
        $new = $user['is_active'] ? 0 : 1;
        db()->prepare("UPDATE users SET is_active=? WHERE id=?")->execute([$new,$id]);
        $this->json(['success'=>true,'active'=>$new]);
    }

    public function assignCustomers(string $id): void {
        requireRole('admin');
        verifyCsrf();
        $customerIds = $_POST['customer_ids'] ?? [];
        // Clear existing assignments
        db()->prepare("UPDATE customers SET assigned_to=NULL WHERE assigned_to=?")->execute([$id]);
        foreach ($customerIds as $cid) {
            db()->prepare("UPDATE customers SET assigned_to=? WHERE id=?")->execute([$id, $cid]);
        }
        flash('success','Customers assigned.','success');
        redirect('/admin/users');
    }

    private function findUser(int $id): ?array {
        $stmt = db()->prepare("SELECT u.*, r.name as role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? LIMIT 1");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
