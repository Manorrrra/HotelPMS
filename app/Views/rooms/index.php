<?php
$pageTitle = 'Rooms — Lumière PMS';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>

<div class="topbar">
    <div class="page-head">
        <div class="page-head-title"><i class="bi bi-building"></i> Room Management</div>
        <div class="page-head-sub">Room types, housekeeping state, and inventory for the property.</div>
    </div>
    <a href="?module=rooms&action=create" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Add Room
    </a>
</div>


<div class="main-content">
    <div class="container-fluid py-4">

        <?php if (!empty($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= match ($_GET['msg']) {
                    'created' => 'Room added successfully.',
                    'updated' => 'Room updated successfully.',
                    'deleted' => 'Room deleted.',
                    default => 'Done.',
                } ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card mb-4 border-0 shadow-sm">
            <div class="card-body lumiere-form">
                <form method="GET" class="row g-2 align-items-end lumiere-form">
                    <input type="hidden" name="module" value="rooms">
                    <input type="hidden" name="action" value="index">
                    <div class="col-md-3">
                        <label class="form-label">Room Number</label>
                        <input type="text" name="search" class="form-control form-control-sm"
                            placeholder="e.g. 101" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Type</label>
                        <select name="room_type" class="form-select form-select-sm">
                            <option value="">All</option>
                            <?php foreach (['Single', 'Double', 'Suite'] as $t): ?>
                                <option value="<?= $t ?>" <?= (($_GET['room_type'] ?? '') === $t) ? 'selected' : '' ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All</option>
                            <?php foreach (['Clean', 'Occupied', 'Dirty', 'InCleaning', 'Inspecting', 'Ready', 'OutOfOrder'] as $s): ?>
                                <option value="<?= $s ?>" <?= (($_GET['status'] ?? '') === $s) ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Floor</label>
                        <input type="number" name="floor_number" class="form-control form-control-sm"
                            placeholder="e.g. 2" value="<?= htmlspecialchars($_GET['floor_number'] ?? '') ?>">
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button class="btn btn-sm btn-primary w-100"><i class="bi bi-search me-1"></i>Search</button>
                        <a href="?module=rooms&action=index" class="btn btn-sm btn-outline-secondary w-100">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Room #</th>
                            <th>Type</th>
                            <th>Floor</th>
                            <th>Capacity</th>
                            <th>Base Rate (EGP)</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rooms)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No rooms found.</td>
                            </tr>
                        <?php else:
                            foreach ($rooms as $room): ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($room['room_number']) ?></td>
                                    <td><?= $room['room_type'] ?></td>
                                    <td><?= $room['floor_number'] ?></td>
                                    <td><?= $room['capacity'] ?></td>
                                    <td><?= number_format($room['base_rate'], 2) ?></td>
                                    <td>
                                        <span class="status-badge badge-<?= $room['status'] ?>">
                                            <?= $room['status'] ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="index.php?module=rooms&action=edit&id=<?= $room['room_id'] ?>" class="btn btn-sm btn-outline-primary me-1">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="index.php?module=rooms&action=delete&id=<?= $room['room_id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete room?')">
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
