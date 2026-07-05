<?php
$pageTitle = 'Preventive Schedule — Lumière PMS';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>

<div class="topbar">
    <div class="page-head">
        <div class="page-head-title"><i class="bi bi-calendar-check"></i> Preventive Maintenance Schedule</div>
        <div class="page-head-sub">Recurring inspections and asset service windows to reduce downtime.</div>
    </div>
    <a href="?module=maintenance&action=index" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back to Work Orders
    </a>
</div>

<div class="main-content">
    <div class="container-fluid py-4">
        <?php if (!empty($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $_GET['msg'] === 'created' ? 'Schedule added successfully.' : 'Done.' ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body lumiere-form">
                        <h6 class="fw-bold mb-3" style="font-family:'Playfair Display',serif;color:var(--gold)">
                            <i class="bi bi-plus-circle me-2"></i>Add New Schedule
                        </h6>
                        <form method="POST" action="?module=maintenance&action=add_schedule" class="lumiere-form">
                            <div class="mb-3">
                                <label class="form-label">Task Type *</label>
                                <select name="task_type" class="form-select form-select-sm" required>
                                    <option value="DeepClean">Deep Clean</option>
                                    <option value="HVAC">HVAC Check</option>
                                    <option value="PestControl">Pest Control</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Label *</label>
                                <input type="text" name="label" class="form-control form-control-sm"
                                    placeholder="e.g. Monthly HVAC inspection" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Every X Days *</label>
                                <input type="number" name="interval_days" class="form-control form-control-sm" min="1" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Apply To</label>
                                <select name="room_scope" class="form-select form-select-sm" id="scopeSelect">
                                    <option value="All">All Rooms</option>
                                    <option value="ByType">By Room Type</option>
                                    <option value="ByFloor">By Floor</option>
                                    <option value="Specific">Specific Room</option>
                                </select>
                            </div>
                            <div class="mb-3 d-none" id="typeField">
                                <label class="form-label">Room Type</label>
                                <select name="room_type" class="form-select form-select-sm">
                                    <option value="">All</option>
                                    <?php foreach (['Single', 'Double', 'Suite'] as $t): ?>
                                        <option value="<?= $t ?>"><?= $t ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3 d-none" id="floorField">
                                <label class="form-label">Floor Number</label>
                                <input type="number" name="floor_number" class="form-control form-control-sm" min="1">
                            </div>
                            <div class="mb-3 d-none" id="roomField">
                                <label class="form-label">Room</label>
                                <select name="room_id" class="form-select form-select-sm">
                                    <option value="">— Select —</option>
                                    <?php foreach ($rooms ?? [] as $r): ?>
                                        <option value="<?= $r['room_id'] ?>"><?= htmlspecialchars($r['room_number']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm w-100">
                                <i class="bi bi-plus-lg me-1"></i>Add Schedule
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Task Type</th>
                                    <th>Label</th>
                                    <th>Interval</th>
                                    <th>Scope</th>
                                    <th>Created By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($schedules)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">No schedules yet.</td>
                                    </tr>
                                <?php else:
                                    foreach ($schedules as $sc): ?>
                                        <tr>
                                            <td><span class="badge badge-gold"><?= $sc['task_type'] ?></span></td>
                                            <td><?= htmlspecialchars($sc['label']) ?></td>
                                            <td>Every <?= $sc['interval_days'] ?> days</td>
                                            <td class="small text-muted">
                                                <?= $sc['room_scope'] ?>
                                                <?php if ($sc['room_type']) {
                                                    echo ' · ' . $sc['room_type'];
                                                } ?>
                                                <?php if ($sc['floor_number']) {
                                                    echo ' · Floor ' . $sc['floor_number'];
                                                } ?>
                                            </td>
                                            <td class="small text-muted"><?= htmlspecialchars($sc['created_by_name']) ?></td>
                                        </tr>
                                <?php endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('scopeSelect').addEventListener('change', function() {
        document.getElementById('typeField').classList.add('d-none');
        document.getElementById('floorField').classList.add('d-none');
        document.getElementById('roomField').classList.add('d-none');
        if (this.value === 'ByType') document.getElementById('typeField').classList.remove('d-none');
        if (this.value === 'ByFloor') document.getElementById('floorField').classList.remove('d-none');
        if (this.value === 'Specific') document.getElementById('roomField').classList.remove('d-none');
    });
</script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
