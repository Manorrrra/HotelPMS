<?php
require_once __DIR__ . '/../../config/Database.php';

class Notification
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // بعت VIP alert لكل FrontDesk و Manager
    public function sendVIPAlert(int $guestId, int $reservationId, string $guestName): void
    {
        $recipients = $this->db->query(
            "SELECT user_id FROM users WHERE role IN ('FrontDesk','Manager') AND is_active = 1"
        )->fetchAll(PDO::FETCH_COLUMN);

        $ins = $this->db->prepare(
            "INSERT INTO notifications (recipient_id, title, message, type, related_type, related_id)
             VALUES (:uid, :title, :msg, 'VIPArrival', 'reservation', :rid)"
        );
        foreach ($recipients as $uid) {
            $ins->execute([
                ':uid'   => $uid,
                ':title' => '⭐ VIP Guest Arriving',
                ':msg'   => "VIP guest {$guestName} has reservation #{$reservationId}. Ensure personalised setup.",
                ':rid'   => $reservationId,
            ]);
        }
    }
    public function sendCheckInAlert(int $guestId, int $reservationId, string $guestName, string $roomNumber): void
{
    $recipients = $this->db->query(
        "SELECT user_id FROM users WHERE role IN ('FrontDesk','Manager') AND is_active = 1"
    )->fetchAll(PDO::FETCH_COLUMN);

    $ins = $this->db->prepare(
        "INSERT INTO notifications (recipient_id, title, message, type, related_type, related_id)
         VALUES (:uid, :title, :msg, 'General', 'reservation', :rid)"
    );
    foreach ($recipients as $uid) {
        $ins->execute([
            ':uid'   => $uid,
            ':title' => '🛎️ Guest Checked In',
            ':msg'   => "{$guestName} checked into Room {$roomNumber} (Reservation #{$reservationId}).",
            ':rid'   => $reservationId,
        ]);
    }
}
public function sendPaymentAlert(int $reservationId, string $guestName, float $amount): void
{
    $recipients = $this->db->query(
        "SELECT user_id FROM users WHERE role IN ('Accountant','Manager') AND is_active = 1"
    )->fetchAll(PDO::FETCH_COLUMN);

    $ins = $this->db->prepare(
        "INSERT INTO notifications (recipient_id, title, message, type, related_type, related_id)
         VALUES (:uid, :title, :msg, 'General', 'reservation', :rid)"
    );
    foreach ($recipients as $uid) {
        $ins->execute([
            ':uid'   => $uid,
            ':title' => '💰 Payment Received',
            ':msg'   => "EGP " . number_format($amount, 2) . " received from {$guestName}.",
            ':rid'   => $reservationId,
        ]);
    }
}
public function sendCheckOutAlert(int $reservationId, string $guestName, string $roomNumber): void
{
    $recipients = $this->db->query(
        "SELECT user_id FROM users WHERE role IN ('FrontDesk','Manager','Housekeeper','HKSupervisor') AND is_active = 1"
    )->fetchAll(PDO::FETCH_COLUMN);

    $ins = $this->db->prepare(
        "INSERT INTO notifications (recipient_id, title, message, type, related_type, related_id)
         VALUES (:uid, :title, :msg, 'RoomReady', 'reservation', :rid)"
    );
    foreach ($recipients as $uid) {
        $ins->execute([
            ':uid'   => $uid,
            ':title' => '🚪 Guest Checked Out',
            ':msg'   => "{$guestName} checked out from Room {$roomNumber}. Room needs cleaning.",
            ':rid'   => $reservationId,
        ]);
    }
}


   
    public function getUnread(int $userId, int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            "SELECT notification_id, title, message, type, created_at
             FROM notifications
             WHERE recipient_id = :uid AND is_read = 0
             ORDER BY created_at DESC LIMIT :lim"
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

  
    public function countUnread(int $userId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM notifications WHERE recipient_id = :uid AND is_read = 0"
        );
        $stmt->execute([':uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    
    public function getAll(int $userId, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            "SELECT notification_id, title, message, type, is_read, created_at
             FROM notifications
             WHERE recipient_id = :uid
             ORDER BY created_at DESC LIMIT :lim"
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit,  PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

  
    public function markRead(int $notificationId, int $userId): void
    {
        $this->db->prepare(
            "UPDATE notifications SET is_read = 1 WHERE notification_id = :nid AND recipient_id = :uid"
        )->execute([':nid' => $notificationId, ':uid' => $userId]);
    }

   
    public function markAllRead(int $userId): void
    {
        $this->db->prepare(
            "UPDATE notifications SET is_read = 1 WHERE recipient_id = :uid AND is_read = 0"
        )->execute([':uid' => $userId]);
    }
}
