<?php
namespace App\Controllers;

use App\Services\EmailService;

class AuthController extends BaseController {

    public function loginForm(): void {
        if (isLoggedIn()) redirect('/dashboard');
        $this->authView('auth/login', ['error' => flash('error'), 'success' => flash('success')]);
    }

    public function login(): void {
        verifyCsrf();
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            flash('error', 'Email and password are required.', 'error');
            redirect('/auth/login');
        }

        $stmt = db()->prepare(
            "SELECT u.*, r.name as role FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = ? AND u.is_active = 1 LIMIT 1"
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            flash('error', 'Invalid email or password.', 'error');
            redirect('/auth/login');
        }

        if (empty($user['email_verified_at'])) {
            flash('error', 'Your account has not been activated yet. Please check your invite email.', 'error');
            redirect('/auth/login');
        }

        $_SESSION['user'] = [
            'id'      => $user['id'],
            'name'    => $user['name'],
            'email'   => $user['email'],
            'role'    => $user['role'],
            'role_id' => $user['role_id'],
            'avatar'  => $user['avatar'],
        ];

        db()->prepare("UPDATE users SET last_login_at=NOW() WHERE id=?")->execute([$user['id']]);
        auditLog('login', 'user', $user['id'], 'User logged in');

        $intended = $_SESSION['intended'] ?? '/dashboard';
        unset($_SESSION['intended']);
        redirect($intended);
    }

    public function logout(): void {
        $uid = currentUser()['id'] ?? null;
        if ($uid) auditLog('logout', 'user', $uid, 'User logged out');
        session_destroy();
        redirect('/auth/login');
    }

    public function forgotForm(): void {
        $this->authView('auth/forgot', ['success' => flash('success'), 'error' => flash('error')]);
    }

    public function forgot(): void {
        verifyCsrf();
        $email = trim($_POST['email'] ?? '');
        $stmt  = db()->prepare("SELECT id, name FROM users WHERE email=? AND is_active=1 LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $token   = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            db()->prepare("UPDATE users SET password_reset_token=?, password_reset_expires=? WHERE id=?")
               ->execute([$token, $expires, $user['id']]);

            $resetUrl = ($_ENV['APP_URL'] ?? '') . '/auth/reset?token=' . $token . '&email=' . urlencode($email);
            $body = "<p>Hi {$user['name']},</p><p>Click the link below to reset your password. This link expires in 1 hour.</p><p><a href=\"{$resetUrl}\">{$resetUrl}</a></p><p>If you did not request this, ignore this email.</p>";
            EmailService::send($email, $user['name'], 'Password Reset - ' . setting('company_name'), $body);
        }

        flash('success', 'If that email exists, a reset link has been sent.', 'success');
        redirect('/auth/forgot');
    }

    public function resetForm(): void {
        $token = $_GET['token'] ?? '';
        $email = $_GET['email'] ?? '';
        $this->authView('auth/reset', compact('token', 'email') + ['error' => flash('error')]);
    }

    public function reset(): void {
        verifyCsrf();
        $token    = $_POST['token'] ?? '';
        $email    = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (strlen($password) < 8) {
            flash('error', 'Password must be at least 8 characters.', 'error');
            redirect('/auth/reset?token=' . $token . '&email=' . urlencode($email));
        }
        if ($password !== $confirm) {
            flash('error', 'Passwords do not match.', 'error');
            redirect('/auth/reset?token=' . $token . '&email=' . urlencode($email));
        }

        $stmt = db()->prepare(
            "SELECT id FROM users WHERE email=? AND password_reset_token=?
             AND password_reset_expires > NOW() AND is_active=1 LIMIT 1"
        );
        $stmt->execute([$email, $token]);
        $user = $stmt->fetch();

        if (!$user) {
            flash('error', 'Invalid or expired reset link.', 'error');
            redirect('/auth/forgot');
        }

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        db()->prepare(
            "UPDATE users SET password_hash=?, password_reset_token=NULL, password_reset_expires=NULL,
             email_verified_at=COALESCE(email_verified_at,NOW()) WHERE id=?"
        )->execute([$hash, $user['id']]);

        flash('success', 'Password updated successfully. Please log in.', 'success');
        redirect('/auth/login');
    }

    public function acceptInvite(): void {
        $token = $_GET['token'] ?? '';
        $stmt  = db()->prepare(
            "SELECT id, name, email FROM users WHERE invite_token=?
             AND invite_expires_at > NOW() AND is_active=1 LIMIT 1"
        );
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) {
            $this->authView('auth/invite-expired');
            return;
        }
        $this->authView('auth/set-password', ['token' => $token, 'user' => $user, 'error' => flash('error')]);
    }

    public function setPassword(): void {
        verifyCsrf();
        $token    = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (strlen($password) < 8) {
            flash('error', 'Password must be at least 8 characters.', 'error');
            redirect('/auth/invite?token=' . $token);
        }
        if ($password !== $confirm) {
            flash('error', 'Passwords do not match.', 'error');
            redirect('/auth/invite?token=' . $token);
        }

        $stmt = db()->prepare(
            "SELECT id FROM users WHERE invite_token=? AND invite_expires_at > NOW() AND is_active=1 LIMIT 1"
        );
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) {
            flash('error', 'Invalid or expired invite.', 'error');
            redirect('/auth/login');
        }

        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        db()->prepare(
            "UPDATE users SET password_hash=?, invite_token=NULL, invite_expires_at=NULL,
             email_verified_at=NOW() WHERE id=?"
        )->execute([$hash, $user['id']]);

        flash('success', 'Account activated! Please log in.', 'success');
        redirect('/auth/login');
    }
}
