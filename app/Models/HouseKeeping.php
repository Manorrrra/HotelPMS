<?php
require_once __DIR__ . '/../../config/Database.php';

class HouseKeeping
{
    private PDO $db;

    private const ROOM_TRANSITIONS = [
        'Clean' => ['Occupied', 'OutOfOrder'],
        'Occupied' => ['Dirty', 'OutOfOrder'],
        'Dirty' => ['InCleaning', 'OutOfOrder'],
        'InCleaning' => ['Inspecting', 'Dirty'],
        'Inspecting' => ['Ready', 'Dirty'],
        'Ready' => ['Clean', 'Occupied'],
        'OutOfOrder' => ['Clean'],
    ];

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getDashboardData(array $filters = []): array
    {
        return [
            'summary' => $this->getTaskSummary(),
            'tasks' => $this->getTasks($filters),
            'rooms' => $this->getRoomsStatus(),
            'staff' => $this->getHousekeepingStaff(),
            'reservations' => $this->getActiveReservations(),
            'lost_found' => $this->getLostFoundLog(),
        ];
    }

    public function createTask(array $data): bool
    {
        $roomExistsStmt = $this->db->prepare("SELECT room_id FROM rooms WHERE room_id = :room_id LIMIT 1");
        $roomExistsStmt->execute([':room_id' => $data['room_id']]);
        if (!$roomExistsStmt->fetchColumn()) {
            return false;
        }

        $reservationId = null;
        if (!empty($data['reservation_id'])) {
            $reservationCheckStmt = $this->db->prepare(
                "SELECT reservation_id
                 FROM reservations
                 WHERE reservation_id = :reservation_id
                 LIMIT 1"
            );
            $reservationCheckStmt->execute([':reservation_id' => (int)$data['reservation_id']]);
            $validReservationId = $reservationCheckStmt->fetchColumn();
            $reservationId = $validReservationId ? (int)$validReservationId : null;
        }

        $deadline = null;
        if (!empty($data['deadline'])) {
            $deadline = str_replace('T', ' ', $data['deadline']);
        }

        $sql = "INSERT INTO hk_tasks
                (room_id, reservation_id, assigned_to, task_type, status, priority, deadline, notes)
                VALUES
                (:room_id, :reservation_id, :assigned_to, :task_type, 'Pending', :priority, :deadline, :notes)";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':room_id' => $data['room_id'],
            ':reservation_id' => $reservationId,
            ':assigned_to' => $data['assigned_to'],
            ':task_type' => $data['task_type'],
            ':priority' => $data['priority'],
            ':deadline' => $deadline,
            ':notes' => $data['notes'] ?: null,
        ]);
    }

    public function assignTask(int $taskId, int $assignedTo): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE hk_tasks
             SET assigned_to = :assigned_to
             WHERE task_id = :task_id"
        );
        return $stmt->execute([
            ':assigned_to' => $assignedTo,
            ':task_id' => $taskId,
        ]);
    }

    public function updateTaskStatus(int $taskId, string $status): bool
    {
        $allowed = ['Pending', 'InProgress', 'Completed', 'Cancelled'];
        if (!in_array($status, $allowed, true)) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE hk_tasks
             SET status = :status,
                 completed_at = CASE WHEN :status = 'Completed' THEN NOW() ELSE completed_at END
             WHERE task_id = :task_id"
        );

        return $stmt->execute([
            ':status' => $status,
            ':task_id' => $taskId,
        ]);
    }

    public function inspectTask(int $taskId, float $score, int $inspectorId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE hk_tasks
             SET quality_score = :score,
                 inspected_by = :inspected_by,
                 status = CASE WHEN status = 'Pending' THEN 'Completed' ELSE status END,
                 completed_at = CASE WHEN completed_at IS NULL THEN NOW() ELSE completed_at END
             WHERE task_id = :task_id"
        );
        return $stmt->execute([
            ':score' => $score,
            ':inspected_by' => $inspectorId,
            ':task_id' => $taskId,
        ]);
    }

    public function addLostFound(array $data): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO lost_found
            (room_id, found_by, linked_guest_id, description, found_date, status, claimant_name, claimant_contact)
            VALUES
            (:room_id, :found_by, :linked_guest_id, :description, :found_date, :status, :claimant_name, :claimant_contact)"
        );

        return $stmt->execute([
            ':room_id' => $data['room_id'],
            ':found_by' => $data['found_by'],
            ':linked_guest_id' => $data['linked_guest_id'],
            ':description' => $data['description'],
            ':found_date' => $data['found_date'],
            ':status' => $data['status'],
            ':claimant_name' => $data['claimant_name'] ?: null,
            ':claimant_contact' => $data['claimant_contact'] ?: null,
        ]);
    }

    public function notifyFrontDesk(int $roomId, string $message, string $senderName): bool
    {
        $recipients = $this->db->query(
            "SELECT user_id FROM users
             WHERE role IN ('FrontDesk', 'Manager') AND is_active = 1"
        )->fetchAll(PDO::FETCH_COLUMN);

        if (empty($recipients)) {
            return false;
        }

        $sql = "INSERT INTO notifications
                (recipient_id, title, message, type, related_type, related_id)
                VALUES (:recipient_id, :title, :message, 'General', 'room', :related_id)";
        $stmt = $this->db->prepare($sql);

        foreach ($recipients as $recipientId) {
            $ok = $stmt->execute([
                ':recipient_id' => (int)$recipientId,
                ':title' => 'HK Alert - Room #' . $roomId,
                ':message' => $senderName . ': ' . $message,
                ':related_id' => $roomId,
            ]);

            if (!$ok) {
                return false;
            }
        }

        return true;
    }

    public function transitionRoomState(int $roomId, string $toState, int $actorId): bool
    {
        $stmt = $this->db->prepare("SELECT status FROM rooms WHERE room_id = :id LIMIT 1");
        $stmt->execute([':id' => $roomId]);
        $currentState = $stmt->fetchColumn();

        if (!$currentState) {
            throw new InvalidArgumentException('Room not found.');
        }

        $allowed = self::ROOM_TRANSITIONS[$currentState] ?? [];
        if (!in_array($toState, $allowed, true)) {
            throw new InvalidArgumentException("Invalid transition from {$currentState} to {$toState}.");
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare("UPDATE rooms SET status = :status WHERE room_id = :id")
                ->execute([':status' => $toState, ':id' => $roomId]);

            $this->db->prepare(
                "INSERT INTO room_status_log (room_id, previous_state, new_state, changed_by)
                 VALUES (:room_id, :previous_state, :new_state, :changed_by)"
            )->execute([
                ':room_id' => $roomId,
                ':previous_state' => $currentState,
                ':new_state' => $toState,
                ':changed_by' => $actorId,
            ]);

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function getTaskSummary(): array
    {
        $rows = $this->db->query(
            "SELECT status, COUNT(*) AS total
             FROM hk_tasks
             GROUP BY status"
        )->fetchAll();

        $summary = [
            'Pending' => 0,
            'InProgress' => 0,
            'Completed' => 0,
            'Cancelled' => 0,
        ];

        foreach ($rows as $row) {
            $summary[$row['status']] = (int)$row['total'];
        }
        $summary['total'] = array_sum($summary);

        return $summary;
    }

    private function getTasks(array $filters = []): array
    {
        $sql = "SELECT t.*,
                       r.room_number,
                       CONCAT(u.full_name) AS assignee_name,
                       CONCAT(i.full_name) AS inspector_name
                FROM hk_tasks t
                JOIN rooms r ON r.room_id = t.room_id
                LEFT JOIN users u ON u.user_id = t.assigned_to
                LEFT JOIN users i ON i.user_id = t.inspected_by
                WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND t.status = :status";
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['priority'])) {
            $sql .= " AND t.priority = :priority";
            $params[':priority'] = $filters['priority'];
        }
        if (!empty($filters['assigned_to'])) {
            $sql .= " AND t.assigned_to = :assigned_to";
            $params[':assigned_to'] = (int)$filters['assigned_to'];
        }
        if (!empty($filters['task_type'])) {
            $sql .= " AND t.task_type = :task_type";
            $params[':task_type'] = $filters['task_type'];
        }

        $sql .= " ORDER BY FIELD(t.priority,'URGENT','HIGH','NORMAL','LOW'), t.created_at DESC LIMIT 30";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function getRoomsStatus(): array
    {
        return $this->db->query(
            "SELECT room_id, room_number, room_type, floor_number, status
             FROM rooms
             ORDER BY floor_number ASC, room_number ASC
             LIMIT 30"
        )->fetchAll();
    }

    private function getHousekeepingStaff(): array
    {
        return $this->db->query(
            "SELECT user_id, full_name, role
             FROM users
             WHERE role IN ('Housekeeper', 'HKSupervisor') AND is_active = 1
             ORDER BY full_name ASC"
        )->fetchAll();
    }

    private function getActiveReservations(): array
    {
        return $this->db->query(
            "SELECT reservation_id, room_id
             FROM reservations
             WHERE state IN ('Confirmed', 'CheckedIn')
             ORDER BY reservation_id DESC
             LIMIT 100"
        )->fetchAll();
    }

    private function getLostFoundLog(): array
    {
        return $this->db->query(
            "SELECT lf.*,
                    r.room_number,
                    u.full_name AS found_by_name
             FROM lost_found lf
             JOIN rooms r ON r.room_id = lf.room_id
             JOIN users u ON u.user_id = lf.found_by
             ORDER BY lf.item_id DESC
             LIMIT 12"
        )->fetchAll();
    }
}
