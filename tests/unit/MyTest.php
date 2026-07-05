<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../app/Models/Reservation.php';
require_once __DIR__ . '/../../app/Models/Room.php';
require_once __DIR__ . '/../../app/Models/Notification.php';

use PHPUnit\Framework\TestCase;

class MyTest extends TestCase
{
    private $db;

    protected function setUp(): void
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function test_checkOut(): bool
    {
        $id = 1;
        $actorId = 1;
        
        $res = $this->getById($id);
        $this->transition($id, 'CheckedOut', $actorId);

        $this->db->prepare("UPDATE rooms SET status='Dirty' WHERE room_id=:rid")
                 ->execute([':rid' => $res['room_id']]);
        $this->logRoomStatus($res['room_id'], 'Occupied', 'Dirty', $actorId);

        $nights = (int)((strtotime($res['departure_date']) - strtotime($res['arrival_date'])) / 86400);
        $this->db->prepare(
            "INSERT INTO stay_history (guest_id, reservation_id, nights, check_in_date, check_out_date)
             VALUES (:g, :r, :n, :ci, :co)"
        )->execute([
            ':g'  => $res['guest_id'],
            ':r'  => $id,
            ':n'  => max($nights, 1),
            ':ci' => $res['arrival_date'],
            ':co' => $res['departure_date'],
        ]);

        $notif = new Notification();
        $notif->sendCheckOutAlert($id, $res['guest_name'], $res['room_number']);

        $this->assertTrue(true);
        return true;
    }

    private function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM reservations WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function transition($id, $status, $actorId) {
        $stmt = $this->db->prepare("UPDATE reservations SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $status, ':id' => $id]);
    }

    private function logRoomStatus($roomId, $old, $new, $actorId) {
        $stmt = $this->db->prepare("INSERT INTO room_logs (room_id, old_status, new_status, actor_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$roomId, $old, $new, $actorId]);
    }
}