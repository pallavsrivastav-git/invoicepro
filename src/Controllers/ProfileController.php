<?php
namespace App\Controllers;

class ProfileController extends BaseController {
    public function index(): void {
        requireLogin();
        $user = db()->prepare("SELECT u.*, r.name as role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? LIMIT 1");
        $user->execute([currentUser()['id']]);
        $user = $user->fetch();
        $this->view('profile/index', compact('user') + ['errors'=>[],'success'=>flash('success')]);
    }

    public function update(): void {
        requireLogin();
        verifyCsrf();
        $uid    = currentUser()['id'];
        $errors = [];
        if (empty($_POST['name'])) $errors[] = 'Name is required.';

        // Password change
        if (!empty($_POST['new_password'])) {
            if (strlen($_POST['new_password']) < 8) $errors[] = 'Password must be at least 8 characters.';
            if ($_POST['new_password'] !== ($_POST['confirm_password']??'')) $errors[] = 'Passwords do not match.';
            $row = db()->prepare("SELECT password_hash FROM users WHERE id=?");
            $row->execute([$uid]);
            $row = $row->fetch();
            if (!password_verify($_POST['current_password']??'', $row['password_hash'])) $errors[] = 'Current password is incorrect.';
        }

        if ($errors) {
            $user = db()->prepare("SELECT u.*, r.name as role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? LIMIT 1");
            $user->execute([$uid]);
            $this->view('profile/index', ['user'=>$user->fetch(),'errors'=>$errors,'success'=>null]);
            return;
        }

        // Handle avatar upload
        $avatar = currentUser()['avatar'] ?? '';
        if (!empty($_FILES['avatar']['tmp_name'])) {
            $ext    = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
            $fname  = 'avatar_' . $uid . '_' . time() . '.' . $ext;
            $dest   = ROOT . '/public/uploads/avatars/' . $fname;
            if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0755, true);
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                $avatar = '/uploads/avatars/' . $fname;
            }
        }

        $fields = [$_POST['name'], $_POST['phone']??'', $_POST['company_name']??'', $_POST['city']??'', $_POST['country']??'', $avatar];
        if (!empty($_POST['new_password'])) {
            $fields[] = password_hash($_POST['new_password'], PASSWORD_BCRYPT, ['cost'=>12]);
            $fields[] = $uid;
            db()->prepare("UPDATE users SET name=?,phone=?,company_name=?,city=?,country=?,avatar=?,password_hash=? WHERE id=?")->execute($fields);
        } else {
            $fields[] = $uid;
            db()->prepare("UPDATE users SET name=?,phone=?,company_name=?,city=?,country=?,avatar=? WHERE id=?")->execute($fields);
        }

        // Refresh session
        $_SESSION['user']['name']   = $_POST['name'];
        $_SESSION['user']['avatar'] = $avatar;

        flash('success','Profile updated successfully.','success');
        redirect('/profile');
    }
}

class NotificationController extends BaseController {
    public function index(): void {
        requireLogin();
        $stmt = db()->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
        $stmt->execute([currentUser()['id']]);
        $notifications = $stmt->fetchAll();
        db()->prepare("UPDATE notifications SET read_at=NOW() WHERE user_id=? AND read_at IS NULL")->execute([currentUser()['id']]);
        $this->view('notifications/index', compact('notifications'));
    }

    public function markRead(): void {
        requireLogin();
        verifyCsrf();
        db()->prepare("UPDATE notifications SET read_at=NOW() WHERE user_id=? AND read_at IS NULL")->execute([currentUser()['id']]);
        $this->json(['success'=>true]);
    }
}
