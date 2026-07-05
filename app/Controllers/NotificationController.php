<?php


class NotificationController
{
    private Notification $notif;

    public function __construct()
    {
        $this->notif = new Notification();
    }

    public function handleRequest(): void
    {
        require_once __DIR__ . '/../../middleware/auth.php';
        requireAuth();

        $action = $_GET['action'] ?? 'index';

        if ($action === 'mark_read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->notif->markRead((int)($_POST['notification_id'] ?? 0), (int)$_SESSION['user_id']);
            header('Content-Type: application/json');
            echo '{"ok":true}';
            exit;
        }

        if ($action === 'mark_all_read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->notif->markAllRead((int)$_SESSION['user_id']);
            header('Content-Type: application/json');
            echo '{"ok":true}';
            exit;
        }

        
        $notifications = $this->notif->getAll((int)$_SESSION['user_id'], 50);
        require __DIR__ . '/../Views/notification/index.php';
    }
}
