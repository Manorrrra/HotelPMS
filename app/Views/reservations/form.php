<?php
$pageTitle = isset($is_walkin)
    ? 'Walk-In — Lumière PMS'
    : (isset($reservation['reservation_id']) ? 'Reschedule — Lumière PMS' : 'New Reservation — Lumière PMS');
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>

<style>
    #availability-results .room-card {
        cursor: pointer;
        transition: border .15s, background .15s;
    }

    #availability-results .room-card:hover,
    #availability-results .room-card.selected {
        border-color: var(--gold) !important;
        background: rgba(197, 160, 89, .08) !important;
    }

    #ajax-spinner {
        display: none;
    }
</style>

<?php
$topTitle = isset($is_walkin)
    ? 'Walk-In Check-In'
    : (isset($reservation['reservation_id']) ? 'Reschedule Reservation' : 'New Reservation');
$topIcon = isset($is_walkin) ? 'bi-person-walking' : (isset($reservation['reservation_id']) ? 'bi-calendar-event' : 'bi-calendar-plus');
$topSub = isset($is_walkin)
    ? 'Register the guest, assign a room, and capture stay details on arrival.'
    : (isset($reservation['reservation_id'])
        ? 'Adjust dates, room, guest profile, and rates for this booking.'
        : 'Check availability, pick dates and room type, then confirm the stay.');
?>

<div class="topbar">
    <div class="page-head">
        <div class="page-head-title"><i class="bi <?= htmlspecialchars($topIcon) ?>"></i> <?= htmlspecialchars($topTitle) ?></div>
        <div class="page-head-sub"><?= htmlspecialchars($topSub) ?></div>
    </div>
    <a href="?module=reservations&action=index" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Back
    </a>
</div>

<div class="main-content">
    <div class="container py-4" style="max-width:800px">
        <div class="card border-0 shadow-sm">
            <div class="card-body px-4 py-4 lumiere-form">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?>
                                <li><?= htmlspecialchars($e) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <?php
                $isEdit = isset($reservation['reservation_id']);
                $isWalkIn = isset($is_walkin);
                $formAction = $isWalkIn ? '?module=reservations&action=walkin_store'
                    : ($isEdit ? '?module=reservations&action=update'
                        : '?module=reservations&action=store');
                $val = fn($k) => htmlspecialchars($reservation[$k] ?? $data[$k] ?? '');
                ?>

                <form method="POST" action="<?= $formAction ?>">
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="reservation_id" value="<?= $reservation['reservation_id'] ?? '' ?>">
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Guest *</label>
                            <select name="guest_id" class="form-select" required>
                                <option value="">— Select Guest —</option>
                                <?php foreach ($guests ?? [] as $g): ?>
                                    <option value="<?= $g['guest_id'] ?>"
                                        <?= ($val('guest_id') == $g['guest_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($g['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Adults *</label>
                            <input type="number" name="adults" class="form-control" min="1" value="<?= $val('adults') ?: 1 ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Children</label>
                            <input type="number" name="children" class="form-control" min="0" value="<?= $val('children') ?: 0 ?>">
                        </div>

                        <?php if (!$isWalkIn): ?>
                            <div class="col-md-4">
                                <label class="form-label">Arrival Date *</label>
                                <input type="date" id="arrival_date" name="arrival_date" class="form-control"
                                    value="<?= $val('arrival_date') ?>" min="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Departure Date *</label>
                                <input type="date" id="departure_date" name="departure_date" class="form-control"
                                    value="<?= $val('departure_date') ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Room Type Filter</label>
                                <select id="filter_room_type" class="form-select">
                                    <option value="">Any</option>
                                    <option value="Single">Single</option>
                                    <option value="Double">Double</option>
                                    <option value="Suite">Suite</option>
                                </select>
                            </div>
                        <?php else: ?>
                            <input type="hidden" name="arrival_date" value="<?= date('Y-m-d') ?>">
                            <div class="col-md-6">
                                <label class="form-label">Departure Date *</label>
                                <input type="date" id="departure_date" name="departure_date" class="form-control"
                                    value="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                                    min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                            </div>
                        <?php endif; ?>

                        <div class="col-12">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <button type="button" id="btn-check-avail" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-search me-1"></i>Check Available Rooms
                                </button>
                                <span id="ajax-spinner" class="text-muted small">
                                    <span class="spinner-border spinner-border-sm me-1"></span>Searching...
                                </span>
                            </div>
                            <div id="availability-results" class="row g-2 mb-3"></div>
                            <input type="hidden" name="room_id" id="selected_room_id"
                                value="<?= $val('room_id') ?>" required>
                            <div id="selected-room-label" class="text-muted small"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Special Requests</label>
                            <textarea name="special_requests" class="form-control" rows="2"><?= $val('special_requests') ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-lg me-1"></i>
                            <?= $isWalkIn ? 'Check In Now' : ($isEdit ? 'Save Changes' : 'Create Reservation') ?>
                        </button>
                        <a href="?module=reservations&action=index" class="btn btn-outline-secondary w-100">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    (function() {
        const btnCheck = document.getElementById('btn-check-avail');
        const spinner = document.getElementById('ajax-spinner');
        const resultsDiv = document.getElementById('availability-results');
        const hiddenInput = document.getElementById('selected_room_id');
        const label = document.getElementById('selected-room-label');

        <?php if (!empty($val('room_id'))): ?>
            label.textContent = 'Currently assigned room ID: <?= $val('room_id') ?>';
        <?php endif; ?>

        btnCheck.addEventListener('click', function() {
            const arrival = document.getElementById('arrival_date')?.value ||
                '<?= date('Y-m-d') ?>';
            const departure = document.getElementById('departure_date')?.value;
            const roomType = document.getElementById('filter_room_type')?.value || '';

            if (!departure || arrival >= departure) {
                alert('Please select valid arrival and departure dates first.');
                return;
            }

            spinner.style.display = 'inline-flex';
            resultsDiv.innerHTML = '';
            btnCheck.disabled = true;

            const url = `index.php?module=rooms&action=available&arrival=${arrival}&departure=${departure}&room_type=${roomType}`;

            fetch(url)
                .then(r => r.json())
                .then(data => {
                    spinner.style.display = 'none';
                    btnCheck.disabled = false;

                    if (!data.success) {
                        resultsDiv.innerHTML = `<div class="col-12"><div class="alert alert-warning mb-0">${data.message}</div></div>`;
                        return;
                    }

                    if (data.rooms.length === 0) {
                        resultsDiv.innerHTML = '<div class="col-12"><div class="alert alert-info mb-0">No rooms available for these dates.</div></div>';
                        return;
                    }

                    data.rooms.forEach(room => {
                        const card = document.createElement('div');
                        card.className = 'col-md-4';
                        card.innerHTML = `
            <div class="card room-card border h-100" data-id="${room.room_id}" data-num="${room.room_number}">
              <div class="card-body py-2 px-3">
                <div class="fw-bold" style="color:var(--gold)">Room ${room.room_number}</div>
                <div class="small text-muted">${room.room_type} · Floor ${room.floor_number}</div>
                <div class="small">Capacity: ${room.capacity} ·
                  <span class="fw-semibold">EGP ${parseFloat(room.base_rate).toLocaleString()}/night</span>
                </div>
                <div class="small mt-1">
                  <span class="badge bg-success-subtle text-success">${room.status}</span>
                </div>
              </div>
            </div>`;

                        card.querySelector('.room-card').addEventListener('click', function() {
                            document.querySelectorAll('#availability-results .room-card').forEach(c => {
                                c.classList.remove('selected');
                            });
                            this.classList.add('selected');
                            hiddenInput.value = room.room_id;
                            label.textContent = `Selected: Room ${room.room_number} (${room.room_type}) — EGP ${parseFloat(room.base_rate).toLocaleString()}/night`;
                        });

                        resultsDiv.appendChild(card);
                    });
                })
                .catch(() => {
                    spinner.style.display = 'none';
                    btnCheck.disabled = false;
                    resultsDiv.innerHTML = '<div class="col-12"><div class="alert alert-danger mb-0">Server error. Please try again.</div></div>';
                });
        });
    })();
</script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
