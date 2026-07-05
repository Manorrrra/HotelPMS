<?php
require_once __DIR__ . '/../../../middleware/auth.php';
requireAuth(['Housekeeper', 'HKSupervisor', 'Manager']);
$pageTitle = 'Housekeeping — Lumière PMS';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';

$summary = $dashboard['summary'] ?? [];
$tasks = $dashboard['tasks'] ?? [];
$rooms = $dashboard['rooms'] ?? [];
$staff = $dashboard['staff'] ?? [];
$reservations = $dashboard['reservations'] ?? [];
$lostFound = $dashboard['lost_found'] ?? [];

$reservationByRoom = [];
foreach ($reservations as $res) {
    $reservationByRoom[(int)$res['room_id']] = (int)$res['reservation_id'];
}
?>

<style>
    .hk-page .hk-head-title {
        font-family: 'Playfair Display', serif;
        font-size: 15px;
        font-weight: 500;
        color: var(--gold);
        letter-spacing: .4px;
        margin: 0;
    }

    .hk-page .card-header {
        background: var(--panel) !important;
        border-bottom: 1px solid var(--border) !important;
    }

    .hk-page .text-warning {
        color: var(--gold-muted) !important;
    }

    .hk-card {
        background: linear-gradient(180deg, rgba(255, 255, 255, .02), rgba(255, 255, 255, 0));
        border: 1px solid var(--border);
        border-radius: 10px;
    }

    .hk-card .metric-number {
        font-size: 28px;
        font-weight: 600;
        color: var(--gold-light);
        line-height: 1;
    }

    .hk-room-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 12px;
    }

    .hk-room-item {
        border: 1px solid var(--border);
        border-radius: 8px;
        background: rgba(255, 255, 255, .02);
        padding: 12px;
    }

    .hk-room-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 8px;
    }

    .task-chip {
        font-size: 11px;
        border: 1px solid var(--border-light);
        color: var(--muted);
        border-radius: 999px;
        padding: 2px 8px;
    }

    .badge-Pending {
        background: rgba(201, 168, 76, .15);
        color: var(--gold-light);
    }

    .badge-InProgress {
        background: rgba(122, 184, 232, .15);
        color: var(--info);
    }

    .badge-Completed {
        background: rgba(110, 201, 154, .15);
        color: var(--success);
    }

    .badge-Cancelled {
        background: rgba(232, 112, 112, .15);
        color: var(--danger);
    }

    .hk-task-status {
        font-size: .72rem;
        padding: .32em .6em;
        border-radius: .35rem;
        font-weight: 600;
    }

    .hk-page .pagination .page-link {
        background: var(--panel);
        border-color: var(--border);
        color: var(--muted);
    }

    .hk-page .pagination .page-item.active .page-link {
        background: rgba(197, 160, 89, .2);
        border-color: var(--gold);
        color: var(--gold-light);
    }
</style>

<div class="topbar hk-page">
    <div class="page-head">
        <div class="page-head-title"><i class="bi bi-stars" style="opacity:.9"></i> Housekeeping Operations</div>
        <div class="page-head-sub">Room status, task assignment, inspection, and lost &amp; found.</div>
    </div>
    <span class="badge-gold"><?= htmlspecialchars($_SESSION['role'] ?? 'HK') ?></span>
</div>

<div class="main-content hk-page">
    <?php if (!empty($_GET['msg'])): ?>
        <div class="alert alert-success">
            <?= match ($_GET['msg']) {
                'task_created' => 'HK task created successfully.',
                'task_assigned' => 'Task assigned successfully.',
                'task_status_updated' => 'Task status updated.',
                'room_status_updated' => 'Room status transitioned successfully.',
                'task_inspected' => 'Inspection score saved.',
                'lost_found_added' => 'Lost & found item logged.',
                'alert_sent' => 'Front desk alert sent.',
                default => 'Action completed.'
            } ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($_GET['err'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($_GET['err']) ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-4 px-1 px-md-0">
        <div class="col-md-3">
            <div class="hk-card p-3 shadow-sm">
                <div class="text-muted small">Total Tasks</div>
                <div class="metric-number"><?= (int)($summary['total'] ?? 0) ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="hk-card p-3 shadow-sm">
                <div class="text-muted small">Pending</div>
                <div class="metric-number"><?= (int)($summary['Pending'] ?? 0) ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="hk-card p-3 shadow-sm">
                <div class="text-muted small">In Progress</div>
                <div class="metric-number"><?= (int)($summary['InProgress'] ?? 0) ?></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="hk-card p-3 shadow-sm">
                <div class="text-muted small">Completed</div>
                <div class="metric-number"><?= (int)($summary['Completed'] ?? 0) ?></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="hk-head-title">HK Tasks</span>
                    <form method="GET" class="d-flex gap-2">
                        <input type="hidden" name="url" value="housekeeping">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All Status</option>
                            <?php foreach (['Pending', 'InProgress', 'Completed', 'Cancelled'] as $st): ?>
                                <option value="<?= $st ?>" <?= (($_GET['status'] ?? '') === $st) ? 'selected' : '' ?>><?= $st ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sm btn-outline-primary">Filter</button>
                    </form>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Room</th>
                                <th>Task</th>
                                <th>Assignee</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($tasks)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No tasks yet.</td>
                                </tr>
                                <?php else: foreach ($tasks as $task): ?>
                                    <tr>
                                        <td class="fw-semibold">#<?= htmlspecialchars($task['room_number']) ?></td>
                                        <td>
                                            <div><?= htmlspecialchars($task['task_type']) ?></div>
                                            <?php if (!empty($task['notes'])): ?><small class="text-muted"><?= htmlspecialchars($task['notes']) ?></small><?php endif; ?>
                                        </td>
                                        <td><?= htmlspecialchars($task['assignee_name'] ?? 'Unassigned') ?></td>
                                        <td><span class="task-chip"><?= htmlspecialchars($task['priority']) ?></span></td>
                                        <td><span class="hk-task-status badge-<?= htmlspecialchars($task['status']) ?>"><?= htmlspecialchars($task['status']) ?></span></td>
                                        <td>
                                            <div class="d-flex gap-1 flex-wrap">
                                                <form method="POST" action="?url=housekeeping&action=update_task_status">
                                                    <input type="hidden" name="task_id" value="<?= (int)$task['task_id'] ?>">
                                                    <input type="hidden" name="status" value="InProgress">
                                                    <button class="btn btn-sm btn-outline-primary" type="submit">Start</button>
                                                </form>
                                                <form method="POST" action="?url=housekeeping&action=update_task_status">
                                                    <input type="hidden" name="task_id" value="<?= (int)$task['task_id'] ?>">
                                                    <input type="hidden" name="status" value="Completed">
                                                    <button class="btn btn-sm btn-outline-success" type="submit">Done</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                            <?php endforeach;
                            endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-header"><span class="hk-head-title">Room Status Grid</span></div>
                <div class="card-body">
                    <div class="hk-room-grid">
                        <?php foreach ($rooms as $room): ?>
                            <div class="hk-room-item">
                                <div class="hk-room-head">
                                    <strong>Room <?= htmlspecialchars($room['room_number']) ?></strong>
                                    <span class="status-badge badge-<?= htmlspecialchars($room['status']) ?>"><?= htmlspecialchars($room['status']) ?></span>
                                </div>
                                <div class="text-muted small mb-2">Type: <?= htmlspecialchars($room['room_type']) ?> | Floor <?= (int)$room['floor_number'] ?></div>
                                <form method="POST" action="?url=housekeeping&action=update_room_status" class="d-flex gap-2">
                                    <input type="hidden" name="room_id" value="<?= (int)$room['room_id'] ?>">
                                    <select name="to_state" class="form-select form-select-sm" required>
                                        <option value="">Transition To</option>
                                        <?php foreach (['Occupied', 'Dirty', 'InCleaning', 'Inspecting', 'Ready', 'Clean', 'OutOfOrder'] as $state): ?>
                                            <option value="<?= $state ?>"><?= $state ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header"><span class="hk-head-title">Lost &amp; Found Log</span></div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Room</th>
                                <th>Description</th>
                                <th>Found By</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($lostFound)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">No records.</td>
                                </tr>
                                <?php else: foreach ($lostFound as $item): ?>
                                    <tr>
                                        <td>#<?= htmlspecialchars($item['room_number']) ?></td>
                                        <td><?= htmlspecialchars($item['description']) ?></td>
                                        <td><?= htmlspecialchars($item['found_by_name']) ?></td>
                                        <td><?= htmlspecialchars($item['found_date']) ?></td>
                                        <td><?= htmlspecialchars($item['status']) ?></td>
                                    </tr>
                            <?php endforeach;
                            endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-header"><span class="hk-head-title">Create HK Task</span></div>
                <div class="card-body">
                    <?php if (empty($rooms)): ?>
                        <div class="alert alert-warning mb-3">
                            No rooms found yet. Please create at least one room first from Rooms module.
                            <a href="?module=rooms&action=create" class="ms-2">Create room</a>
                        </div>
                    <?php endif; ?>
                    <form method="POST" action="?url=housekeeping&action=create_task" class="row g-2">
                        <div class="col-12">
                            <label class="form-label">Room</label>
                            <select name="room_id" class="form-select" required <?= empty($rooms) ? 'disabled' : '' ?>>
                                <option value="">Select room</option>
                                <?php foreach ($rooms as $room): ?>
                                    <option value="<?= (int)$room['room_id'] ?>"><?= htmlspecialchars($room['room_number']) ?> (<?= htmlspecialchars($room['status']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (empty($rooms)): ?>
                                <input type="hidden" name="room_id" value="">
                            <?php endif; ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Linked Reservation (optional)</label>
                            <select name="reservation_id" class="form-select">
                                <option value="">No linked reservation</option>
                                <?php foreach ($reservations as $reservation): ?>
                                    <option value="<?= (int)$reservation['reservation_id'] ?>">
                                        #<?= (int)$reservation['reservation_id'] ?> (Room ID: <?= (int)$reservation['room_id'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Assign To</label>
                            <select name="assigned_to" class="form-select" <?= empty($staff) ? 'disabled' : '' ?>>
                                <option value="">Unassigned</option>
                                <?php foreach ($staff as $member): ?>
                                    <option value="<?= (int)$member['user_id'] ?>"><?= htmlspecialchars($member['full_name']) ?> (<?= htmlspecialchars($member['role']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (empty($staff)): ?>
                                <small class="text-warning">No Housekeeper/HKSupervisor users found. Task will be unassigned.</small>
                                <input type="hidden" name="assigned_to" value="">
                            <?php endif; ?>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Task Type</label>
                            <select name="task_type" class="form-select">
                                <?php foreach (['Cleaning', 'SpecialSetup', 'Inspection', 'DeepClean', 'TurnDown'] as $type): ?>
                                    <option value="<?= $type ?>"><?= $type ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Priority</label>
                            <select name="priority" class="form-select">
                                <?php foreach (['LOW', 'NORMAL', 'HIGH', 'URGENT'] as $priority): ?>
                                    <option value="<?= $priority ?>"><?= $priority ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deadline</label>
                            <input type="datetime-local" name="deadline" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary w-100" <?= empty($rooms) ? 'disabled' : '' ?>>Create Task</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-header"><span class="hk-head-title">Assign + Inspect</span></div>
                <div class="card-body">
                    <?php if (empty($tasks)): ?>
                        <div class="alert alert-info py-2">No tasks available yet. Create one first, then assign/inspect.</div>
                    <?php endif; ?>
                    <form method="POST" action="?url=housekeeping&action=assign_task" class="mb-3">
                        <label class="form-label">Assign Task</label>
                        <div class="d-flex gap-2 mb-2">
                            <select name="task_id" class="form-select form-select-sm" required <?= empty($tasks) ? 'disabled' : '' ?>>
                                <option value="">Task</option>
                                <?php foreach ($tasks as $task): ?>
                                    <option value="<?= (int)$task['task_id'] ?>">#<?= (int)$task['task_id'] ?> - Room <?= htmlspecialchars($task['room_number']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select name="assigned_to" class="form-select form-select-sm" required <?= empty($staff) ? 'disabled' : '' ?>>
                                <option value="">Staff</option>
                                <?php foreach ($staff as $member): ?>
                                    <option value="<?= (int)$member['user_id'] ?>"><?= htmlspecialchars($member['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="btn btn-sm btn-outline-primary w-100" <?= (empty($tasks) || empty($staff)) ? 'disabled' : '' ?>>Assign</button>
                    </form>

                    <form method="POST" action="?url=housekeeping&action=inspect_task">
                        <label class="form-label">Inspection Score</label>
                        <div class="d-flex gap-2 mb-2">
                            <select name="task_id" class="form-select form-select-sm" required <?= empty($tasks) ? 'disabled' : '' ?>>
                                <option value="">Task</option>
                                <?php foreach ($tasks as $task): ?>
                                    <option value="<?= (int)$task['task_id'] ?>">#<?= (int)$task['task_id'] ?> - <?= htmlspecialchars($task['task_type']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="number" name="quality_score" class="form-control form-control-sm" min="1" max="5" step="0.1" placeholder="1-5" required <?= empty($tasks) ? 'disabled' : '' ?>>
                        </div>
                        <button class="btn btn-sm btn-outline-success w-100" <?= empty($tasks) ? 'disabled' : '' ?>>Save Inspection</button>
                    </form>
                </div>
            </div>

            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-header"><span class="hk-head-title">HK → Front Desk Alert</span></div>
                <div class="card-body">
                    <form method="POST" action="?url=housekeeping&action=send_alert" class="row g-2">
                        <div class="col-12">
                            <label class="form-label">Room</label>
                            <select name="room_id" class="form-select" required>
                                <option value="">Select room</option>
                                <?php foreach ($rooms as $room): ?>
                                    <option value="<?= (int)$room['room_id'] ?>"><?= htmlspecialchars($room['room_number']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Message</label>
                            <textarea name="message" class="form-control" rows="2" placeholder="Room ready / extra request / issue..." required></textarea>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary w-100">Send Alert</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header"><span class="hk-head-title">Add Lost &amp; Found</span></div>
                <div class="card-body">
                    <form method="POST" action="?url=housekeeping&action=add_lost_found" class="row g-2">
                        <div class="col-12">
                            <label class="form-label">Room</label>
                            <select name="room_id" class="form-select" required>
                                <option value="">Select room</option>
                                <?php foreach ($rooms as $room): ?>
                                    <option value="<?= (int)$room['room_id'] ?>"><?= htmlspecialchars($room['room_number']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2" required></textarea>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Found Date</label>
                            <input type="date" name="found_date" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <?php foreach (['Unclaimed', 'Returned', 'Disposed'] as $lfStatus): ?>
                                    <option value="<?= $lfStatus ?>"><?= $lfStatus ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-outline-primary w-100">Add Log Item</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>