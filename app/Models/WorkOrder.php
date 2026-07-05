<?php
require_once __DIR__ . '/../../config/Database.php';

class WorkOrder
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

   
    public function create(array $data): int|false
    {
        $hours = match ($data['severity']) {
            'Critical' => 4,
            'Major'    => 24,
            default    => 72,
        };
        $slaDeadline = date('Y-m-d H:i:s', strtotime("+{$hours} hours"));

        $stmt = $this->db->prepare(
            "INSERT INTO work_orders
                (room_id, reported_by, description, severity, priority, status, sla_deadline)
             VALUES
                (:room_id, :reported_by, :description, :severity, :priority, 'Open', :sla_deadline)"
        );
        $ok = $stmt->execute([
            ':room_id'      => $data['room_id'],
            ':reported_by'  => $data['reported_by'],
            ':description'  => $data['description'],
            ':severity'     => $data['severity'],
            ':priority'     => $data['priority'] ?? 'NORMAL',
            ':sla_deadline' => $slaDeadline,
        ]);
        return $ok ? (int)$this->db->lastInsertId() : false;
    }

   
    public function getAll(array $filters = []): array
    {
        $sql = "SELECT
                    wo.*,
                    r.room_number,
                    r.room_type,
                    u.full_name AS reported_by_name
                FROM work_orders wo
                JOIN rooms r ON wo.room_id    = r.room_id
                JOIN users u ON wo.reported_by = u.user_id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND wo.status = :status";
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['severity'])) {
            $sql .= " AND wo.severity = :severity";
            $params[':severity'] = $filters['severity'];
        }
        if (!empty($filters['room_id'])) {
            $sql .= " AND wo.room_id = :room_id";
            $params[':room_id'] = $filters['room_id'];
        }

        $sql .= " ORDER BY wo.created_at DESC";
        $stmt  = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

  
    public function getById(int $id): array|false
    {
        $stmt = $this->db->prepare(
            "SELECT wo.*, r.room_number, r.room_type, u.full_name AS reported_by_name
             FROM work_orders wo
             JOIN rooms r ON wo.room_id     = r.room_id
             JOIN users u ON wo.reported_by = u.user_id
             WHERE wo.work_order_id = :id"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    public function updateStatus(int $id, string $newStatus): bool
    {
        if ($newStatus === 'Resolved') {
            $sql = "UPDATE work_orders
                    SET status       = :status,
                        resolved_at  = NOW(),
                        sla_breached = CASE WHEN sla_deadline < NOW() THEN 1 ELSE 0 END
                    WHERE work_order_id = :id";
        } else {
            $sql = "UPDATE work_orders SET status = :status WHERE work_order_id = :id";
        }
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':status' => $newStatus, ':id' => $id]);
    }

  
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM work_orders WHERE work_order_id = :id");
        return $stmt->execute([':id' => $id]);
    }

  
    public function addSchedule(array $data): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO maintenance_schedule
                (task_type, label, interval_days, room_scope, room_type, floor_number, room_id, created_by)
             VALUES
                (:task_type, :label, :interval_days, :room_scope, :room_type, :floor_number, :room_id, :created_by)"
        );
        return $stmt->execute([
            ':task_type'     => $data['task_type'],
            ':label'         => $data['label'],
            ':interval_days' => $data['interval_days'],
            ':room_scope'    => $data['room_scope'],
            ':room_type'     => $data['room_type']    ?? null,
            ':floor_number'  => $data['floor_number'] ?? null,
            ':room_id'       => $data['room_id']      ?? null,
            ':created_by'    => $data['created_by'],
        ]);
    }


    public function getAllSchedules(): array
    {
        $stmt = $this->db->prepare(
            "SELECT ms.*, u.full_name AS created_by_name
             FROM maintenance_schedule ms
             JOIN users u ON ms.created_by = u.user_id
             WHERE ms.is_active = 1
             ORDER BY ms.created_at DESC"
        );
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function assignTo(int $workOrderId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE work_orders
             SET assigned_to = :user_id,
                 status      = 'InProgress'
             WHERE work_order_id = :id"
        );
        return $stmt->execute([':user_id' => $userId, ':id' => $workOrderId]);
    }
}
