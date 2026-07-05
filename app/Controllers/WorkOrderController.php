<?php
require_once __DIR__ . '/../Models/WorkOrder.php';
require_once __DIR__ . '/../../config/Database.php';

class WorkOrderController
{
    private WorkOrder $model;
    private PDO       $db;

    public function __construct()
    {
        $this->model = new WorkOrder();
        $this->db    = Database::getInstance()->getConnection();
    }

    
    public function handleRequest(): void
    {
        require_once __DIR__ . '/../../middleware/auth.php';
        requireAuth(['Manager', 'FrontDesk', 'Housekeeper', 'HKSupervisor']);

        $action = $_GET['action'] ?? 'index';

        match ($action) {
            'index'        => $this->index(),
            'create'       => $this->showCreateForm(),
            'store'        => $this->store(),
            'update_status' => $this->updateStatus(),
            'assign'       => $this->assign(),
            'delete'       => $this->delete((int)($_GET['id'] ?? 0)),
            'schedule'     => $this->showSchedule(),
            'add_schedule' => $this->addSchedule(),
            default        => $this->index(),
        };
    }

    
    private function index(): void
    {
        $filters = [
            'status'   => $_GET['status']   ?? '',
            'severity' => $_GET['severity'] ?? '',
            'room_id'  => $_GET['room_id']  ?? '',
        ];
        $workOrders = $this->model->getAll($filters);
        $rooms      = $this->db->query("SELECT room_id, room_number FROM rooms ORDER BY room_number")->fetchAll();
        require __DIR__ . '/../Views/maintenance/index.php';
        exit;
    }

    
    private function showCreateForm(): void
    {
        $rooms = $this->db->query("SELECT room_id, room_number, room_type FROM rooms ORDER BY room_number")->fetchAll();
        require __DIR__ . '/../Views/maintenance/create.php';
        exit;
    }

    
    private function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?module=maintenance&action=create');
            exit;
        }

        $errors = [];
        if (empty($_POST['room_id']))     $errors[] = 'Room is required.';
        if (empty($_POST['description'])) $errors[] = 'Description is required.';
        if (empty($_POST['severity']))    $errors[] = 'Severity is required.';

        if (!empty($errors)) {
            $rooms = $this->db->query("SELECT room_id, room_number, room_type FROM rooms ORDER BY room_number")->fetchAll();
            require __DIR__ . '/../Views/maintenance/create.php';
            return;
        }

        $data = [
            'room_id'     => (int)$_POST['room_id'],
            'reported_by' => $_SESSION['user_id'],
            'description' => trim($_POST['description']),
            'severity'    => $_POST['severity'],
            'priority'    => $_POST['priority'] ?? 'NORMAL',
        ];

        $newId = $this->model->create($data);

        if ($newId) {
            // Critical → الأوضة OutOfOrder أوتوماتيك
            if ($data['severity'] === 'Critical') {
                $this->db->prepare("UPDATE rooms SET status='OutOfOrder' WHERE room_id=:id")
                    ->execute([':id' => $data['room_id']]);
            }
            $this->logAction('CREATE_WORKORDER', $newId, null, json_encode($data));
            header('Location: ?module=maintenance&action=index&msg=created');
        } else {
            header('Location: ?module=maintenance&action=create&err=failed');
        }
        exit;
    }

    
    private function updateStatus(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?module=maintenance&action=index');
            exit;
        }
        $id        = (int)$_POST['work_order_id'];
        $newStatus = $_POST['status'];
        $old       = $this->model->getById($id);
        $ok        = $this->model->updateStatus($id, $newStatus);

        if ($ok) $this->logAction('UPDATE_STATUS', $id, json_encode($old), json_encode(['status' => $newStatus]));
        header('Location: ?module=maintenance&action=index&msg=' . ($ok ? 'updated' : 'failed'));
        exit;
    }

   
    private function assign(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?module=maintenance&action=index');
            exit;
        }
        $id     = (int)$_POST['work_order_id'];
        $userId = (int)$_POST['user_id'];
        $ok     = $this->model->assignTo($id, $userId);
        header('Location: ?module=maintenance&action=index&msg=' . ($ok ? 'assigned' : 'failed'));
        exit;
    }

   
    private function delete(int $id): void
    {
        $old = $this->model->getById($id);
        $this->model->delete($id);
        $this->logAction('DELETE_WORKORDER', $id, json_encode($old), null);
        header('Location: ?module=maintenance&action=index&msg=deleted');
        exit;
    }

    
    private function showSchedule(): void
    {
        $schedules = $this->model->getAllSchedules();
        $rooms     = $this->db->query("SELECT room_id, room_number FROM rooms ORDER BY room_number")->fetchAll();
        require __DIR__ . '/../Views/maintenance/schedule.php';
        exit;
    }

    
    private function addSchedule(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ?module=maintenance&action=schedule');
            exit;
        }
        $data = [
            'task_type'     => $_POST['task_type'],
            'label'         => $_POST['label'],
            'interval_days' => (int)$_POST['interval_days'],
            'room_scope'    => $_POST['room_scope'],
            'room_type'     => $_POST['room_type']    ?? null,
            'floor_number'  => $_POST['floor_number'] ?? null,
            'room_id'       => !empty($_POST['room_id']) ? (int)$_POST['room_id'] : null,
            'created_by'    => $_SESSION['user_id'],
        ];
        $ok = $this->model->addSchedule($data);
        header('Location: ?module=maintenance&action=schedule&msg=' . ($ok ? 'created' : 'failed'));
        exit;
    }

    
    private function logAction(string $action, int $entityId, ?string $old, ?string $new): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO audit_log (actor_id, action, entity_type, entity_id, old_value, new_value, ip_address)
             VALUES (:actor, :action, 'work_order', :entity, :old, :new, :ip)"
        );
        $stmt->execute([
            ':actor'  => $_SESSION['user_id'] ?? 1,
            ':action' => $action,
            ':entity' => $entityId,
            ':old'    => $old,
            ':new'    => $new,
            ':ip'     => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        ]);
    }
}
