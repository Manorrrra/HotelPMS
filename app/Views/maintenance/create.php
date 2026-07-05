<?php
$pageTitle = 'New Work Order — Lumière PMS';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>

<div class="topbar">
    <div class="page-head">
        <div class="page-head-title"><i class="bi bi-tools"></i> New Maintenance Work Order</div>
        <div class="page-head-sub">Log the issue, location, and priority so engineering can pick it up.</div>
    </div>
    <a href="?module=maintenance&action=index" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<div class="main-content">
    <div class="container py-5" style="max-width:600px">
        <div class="card border-0 shadow-sm">
            <div class="card-body px-4 py-4 lumiere-form">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $e): ?>
                                <li><?= htmlspecialchars($e) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="?module=maintenance&action=store" class="lumiere-form">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Room *</label>
                            <select name="room_id" class="form-select" required>
                                <option value="">— Select Room —</option>
                                <?php foreach ($rooms ?? [] as $r): ?>
                                    <option value="<?= $r['room_id'] ?>" <?= (($_POST['room_id'] ?? '') == $r['room_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($r['room_number']) ?> (<?= $r['room_type'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description *</label>
                            <textarea name="description" class="form-control" rows="3"
                                placeholder="Describe the issue..." required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Severity *</label>
                            <select name="severity" class="form-select" required>
                                <option value="">— Select —</option>
                                <?php foreach (['Critical', 'Major', 'Minor'] as $sv): ?>
                                    <option value="<?= $sv ?>" <?= (($_POST['severity'] ?? '') === $sv) ? 'selected' : '' ?>><?= $sv ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Priority</label>
                            <select name="priority" class="form-select">
                                <?php foreach (['NORMAL', 'URGENT', 'LOW'] as $p): ?>
                                    <option value="<?= $p ?>" <?= (($_POST['priority'] ?? 'NORMAL') === $p) ? 'selected' : '' ?>><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="alert alert-warning mt-3 small py-2">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        <strong>Note:</strong> Selecting <strong>Critical</strong> will automatically set the room to <em>Out of Order</em>.
                    </div>

                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-lg me-1"></i>Submit Work Order
                        </button>
                        <a href="?module=maintenance&action=index" class="btn btn-outline-secondary w-100">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
