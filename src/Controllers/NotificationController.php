<?php
namespace App\Controllers;

class NotificationController extends BaseController {
    public function index(): void {
        requireLogin();
        $stmt = db()->prepare(
            "SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50"
        );
        $stmt->execute([currentUser()['id']]);
        $notifications = $stmt->fetchAll();
        // Mark all read
        db()->prepare("UPDATE notifications SET read_at=NOW() WHERE user_id=? AND read_at IS NULL")
           ->execute([currentUser()['id']]);
        $this->view('notifications/index', compact('notifications'));
    }

    public function markRead(): void {
        requireLogin();
        verifyCsrf();
        db()->prepare("UPDATE notifications SET read_at=NOW() WHERE user_id=? AND read_at IS NULL")
           ->execute([currentUser()['id']]);
        $this->json(['success' => true]);
    }
}
