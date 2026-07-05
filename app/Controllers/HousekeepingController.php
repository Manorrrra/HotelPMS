<?php
require_once __DIR__ . '/../Models/HouseKeeping.php';

class HousekeepingController
{
    private HouseKeeping $hkModel;

    public function __construct()
    {
        $this->hkModel = new HouseKeeping();
    }

    public function handleRequest(): void
    {
        require_once __DIR__ . '/../../middleware/auth.php';
        requireAuth(['Housekeeper', 'HKSupervisor', 'Manager']);

        $action = $_GET['action'] ?? 'index';

        match ($action) {
            'index' => $this->index(),
            'create_task' => $this->createTask(),
            'assign_task' => $this->assignTask(),
            'update_task_status' => $this->updateTaskStatus(),
            'update_room_status' => $this->updateRoomStatus(),
            'inspect_task' => $this->inspectTask(),
            'add_lost_found' => $this->addLostFound(),
            'send_alert' => $this->sendAlert(),
            default => $this->index(),
        };
    }

    private function index(): void
    {
        $filters = [
            'status' => $_GET['status'] ?? '',
            'priority' => $_GET['priority'] ?? '',
            'assigned_to' => $_GET['assigned_to'] ?? '',
            'task_type' => $_GET['task_type'] ?? '',
        ];

        $dashboard = $this->hkModel->getDashboardData($filters);
        require __DIR__ . '/../Views/HouseKeeping/index.php';
    }

    private function createTask(): void
    {
        $roomId = (int)($_POST['room_id'] ?? 0);
        if ($roomId <= 0) {
            $this->redirectWith('err', 'Room is required.');
        }
        try {
            $ok = $this->hkModel->createTask([
                'room_id' => $roomId,
                'reservation_id' => !empty($_POST['reservation_id']) ? (int)$_POST['reservation_id'] : null,
                'assigned_to' => !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null,
                'task_type' => $_POST['task_type'] ?? 'Cleaning',
                'priority' => $_POST['priority'] ?? 'NORMAL',
                'deadline' => $_POST['deadline'] ?? null,
                'notes' => trim($_POST['notes'] ?? ''),
            ]);

            $ok ? $this->redirectWith('msg', 'task_created') : $this->redirectWith('err', 'Unable to create task. Check room and dropdown data.');
        } catch (Exception $e) {
            $this->redirectWith('err', 'Create task failed: ' . $e->getMessage());
        }
    }

    private function assignTask(): void
    {
        $taskId = (int)($_POST['task_id'] ?? 0);
        $userId = (int)($_POST['assigned_to'] ?? 0);

        if ($taskId <= 0 || $userId <= 0) {
            $this->redirectWith('err', 'Task and assignee are required.');
        }

        $ok = $this->hkModel->assignTask($taskId, $userId);
        $ok ? $this->redirectWith('msg', 'task_assigned') : $this->redirectWith('err', 'Assignment failed.');
    }

    private function updateTaskStatus(): void
    {
        $taskId = (int)($_POST['task_id'] ?? 0);
        $status = $_POST['status'] ?? '';

        if ($taskId <= 0 || $status === '') {
            $this->redirectWith('err', 'Task and status are required.');
        }

        $ok = $this->hkModel->updateTaskStatus($taskId, $status);
        $ok ? $this->redirectWith('msg', 'task_status_updated') : $this->redirectWith('err', 'Task status update failed.');
    }

    private function updateRoomStatus(): void
    {
        $roomId = (int)($_POST['room_id'] ?? 0);
        $toState = $_POST['to_state'] ?? '';
        $actorId = (int)($_SESSION['user_id'] ?? 1);

        if ($roomId <= 0 || $toState === '') {
            $this->redirectWith('err', 'Room and new state are required.');
        }

        try {
            $this->hkModel->transitionRoomState($roomId, $toState, $actorId);
            $this->redirectWith('msg', 'room_status_updated');
        } catch (InvalidArgumentException $e) {
            $this->redirectWith('err', $e->getMessage());
        } catch (Exception) {
            $this->redirectWith('err', 'Room status transition failed.');
        }
    }

    private function inspectTask(): void
    {
        $taskId = (int)($_POST['task_id'] ?? 0);
        $score = (float)($_POST['quality_score'] ?? 0);
        $inspectorId = (int)($_SESSION['user_id'] ?? 1);

        if ($taskId <= 0 || $score < 1 || $score > 5) {
            $this->redirectWith('err', 'Inspection score must be from 1 to 5.');
        }

        $ok = $this->hkModel->inspectTask($taskId, $score, $inspectorId);
        $ok ? $this->redirectWith('msg', 'task_inspected') : $this->redirectWith('err', 'Inspection update failed.');
    }

    private function addLostFound(): void
    {
        $roomId = (int)($_POST['room_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $foundBy = (int)($_SESSION['user_id'] ?? 1);

        if ($roomId <= 0 || $description === '') {
            $this->redirectWith('err', 'Room and description are required.');
        }

        $ok = $this->hkModel->addLostFound([
            'room_id' => $roomId,
            'found_by' => $foundBy,
            'linked_guest_id' => !empty($_POST['linked_guest_id']) ? (int)$_POST['linked_guest_id'] : null,
            'description' => $description,
            'found_date' => $_POST['found_date'] ?? date('Y-m-d'),
            'status' => $_POST['status'] ?? 'Unclaimed',
            'claimant_name' => trim($_POST['claimant_name'] ?? ''),
            'claimant_contact' => trim($_POST['claimant_contact'] ?? ''),
        ]);

        $ok ? $this->redirectWith('msg', 'lost_found_added') : $this->redirectWith('err', 'Could not add lost & found item.');
    }

    private function sendAlert(): void
    {
        $roomId = (int)($_POST['room_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');
        $sender = $_SESSION['full_name'] ?? 'HK Team';

        if ($roomId <= 0 || $message === '') {
            $this->redirectWith('err', 'Room and message are required.');
        }

        $ok = $this->hkModel->notifyFrontDesk($roomId, $message, $sender);
        $ok ? $this->redirectWith('msg', 'alert_sent') : $this->redirectWith('err', 'Unable to send alert.');
    }

    private function redirectWith(string $key, string $value): void
    {
        header('Location: ?url=housekeeping&' . $key . '=' . urlencode($value));
        exit;
    }
}
