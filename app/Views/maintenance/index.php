<?php
$pageTitle = 'Maintenance — Lumière PMS';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>

<style>
    .wo-status-badge {
        font-size: .75rem;
        padding: .35em .65em;
        border-radius: .4rem;
        font-weight: 600;
    }

    .wo-badge-Open {
        background: rgba(232, 201, 122, .15);
        color: var(--gold-light);
    }

    .wo-badge-InProgress {
        background: rgba(122, 184, 232, .15);
        color: var(--info);
    }

    .wo-badge-Resolved {
        background: rgba(110, 201, 154, .15);
        color: var(--success);
    }

    .sev-Critical {
        background: rgba(232, 112, 112, .15);
        color: var(--danger);
        font-size: .75rem;
        padding: .35em .65em;
        border-radius: .4rem;
        font-weight: 600;
    }

    .sev-Major {
        background: rgba(232, 201, 122, .15);
        color: var(--gold-light);
        font-size: .75rem;
        padding: .35em .65em;
        border-radius: .4rem;
        font-weight: 600;
    }

    .sev-Minor {
        background: rgba(255, 255, 255, .06);
        color: var(--muted);
        font-size: .75rem;
        padding: .35em .65em;
        border-radius: .4rem;
        font-weight: 600;
    }

    .sla-breached {
        color: var(--danger);
        font-weight: 600;
        font-size: .8rem;
    }
</style>

<div class="topbar">
    <div class="page-head">
        <div class="page-head-title"><i class="bi bi-tools"></i> Maintenance Work Orders</div>
        <div class="page-head-sub">Track open jobs, assignments, urgency, and resolution across engineering.</div>
    </div>
    <div class="d-flex gap-2 flex-shrink-0">
        <a href="?module=maintenance&action=schedule" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-calendar-check me-1"></i>Preventive Schedule
        </a>
        <a href="?module=maintenance&action=create" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i>New Work Order
        </a>
    </div>
</div>

<div class="main-content">
    <div class="container-fluid py-4">
        <?php if (!empty($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= match ($_GET['msg']) {
                    'created' => 'Work order created successfully.',
                    'updated' => 'Status updated successfully.',
                    'deleted' => 'Work order deleted.',
                    'assigned' => 'Work order assigned.',
                    default => 'Done.',
                } ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($_GET['err'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                Something went wrong. Please try again.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card mb-4 border-0 shadow-sm">
            <div class="card-body lumiere-form">
                <form method="GET" class="row g-2 align-items-end lumiere-form">
                    <input type="hidden" name="module" value="maintenance">
                    <input type="hidden" name="action" value="index">
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All</option>
                            <?php foreach (['Open', 'InProgress', 'Resolved'] as $s): ?>
                                <option value="<?= $s ?>" <?= (($_GET['status'] ?? '') === $s) ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Severity</label>
                        <select name="severity" class="form-select form-select-sm">
                            <option value="">All</option>
                            <?php foreach (['Critical', 'Major', 'Minor'] as $sv): ?>
                                <option value="<?= $sv ?>" <?= (($_GET['severity'] ?? '') === $sv) ? 'selected' : '' ?>><?= $sv ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Room</label>
                        <select name="room_id" class="form-select form-select-sm">
                            <option value="">All Rooms</option>
                            <?php $rooms = $rooms ?? []; ?>
                            <?php foreach ($rooms as $r): ?>
                                <option value="<?= $r['room_id'] ?>" <?= (($_GET['room_id'] ?? '') == $r['room_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($r['room_number']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button class="btn btn-sm btn-primary w-100"><i class="bi bi-search me-1"></i>Search</button>
                        <a href="?module=maintenance&action=index" class="btn btn-sm btn-outline-secondary w-100">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Room</th>
                            <th>Description</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <th>SLA Deadline</th>
                            <th>Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($workOrders)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No work orders found.</td>
                            </tr>
                        <?php else:
                            foreach ($workOrders as $wo): ?>
                                <tr>
                                    <td class="text-muted small">#<?= $wo['work_order_id'] ?></td>
                                    <td>
                                        <span class="fw-semibold"><?= htmlspecialchars($wo['room_number']) ?></span>
                                        <span class="text-muted small d-block"><?= $wo['room_type'] ?></span>
                                    </td>
                                    <td style="max-width:200px;">
                                        <?= htmlspecialchars(mb_substr($wo['description'], 0, 55)) ?><?= mb_strlen($wo['description']) > 55 ? '…' : '' ?>
                                    </td>
                                    <td><span class="sev-<?= $wo['severity'] ?>"><?= $wo['severity'] ?></span></td>
                                    <td><span class="wo-status-badge wo-badge-<?= $wo['status'] ?>"><?= $wo['status'] ?></span></td>
                                    <td>
                                        <?php if ($wo['sla_breached']): ?>
                                            <span class="sla-breached"><i class="bi bi-exclamation-triangle-fill me-1"></i>Breached</span>
                                        <?php elseif ($wo['sla_deadline']): ?>
                                            <span class="small"><?= date('d M, H:i', strtotime($wo['sla_deadline'])) ?></span>
                                        <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?= date('d M Y', strtotime($wo['created_at'])) ?></td>
                                    <td class="text-end">
                                        <?php if ($wo['status'] !== 'Resolved'): ?>
                                            <form method="POST" action="?module=maintenance&action=update_status" class="d-inline">
                                                <input type="hidden" name="work_order_id" value="<?= $wo['work_order_id'] ?>">
                                                <input type="hidden" name="status" value="<?= $wo['status'] === 'Open' ? 'InProgress' : 'Resolved' ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-primary me-1">
                                                    <?= $wo['status'] === 'Open'
                                                        ? '<i class="bi bi-play-fill"></i> Start'
                                                        : '<i class="bi bi-check-lg"></i> Resolve' ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="?module=maintenance&action=delete&id=<?= $wo['work_order_id'] ?>"
                                            class="btn btn-sm btn-outline-danger"
                                            onclick="return confirm('Delete this work order?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                        <?php endforeach;
                        endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
