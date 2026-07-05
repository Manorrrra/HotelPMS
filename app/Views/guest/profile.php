<?php
$pageTitle = 'Guest Profile — Lumière PMS';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>
<style>
        .list-group-item {
            background: var(--panel);
            border-color: var(--border);
            color: var(--text);
        }

        .tier-badge {
            font-size: .72rem;
            padding: .3em .65em;
            border-radius: .4rem;
            font-weight: 700;
        }

        .tier-Bronze {
            background: rgba(255, 255, 255, .08);
            color: var(--muted);
        }

        .tier-Silver {
            background: rgba(122, 184, 232, .15);
            color: var(--info);
        }

        .tier-Gold {
            background: rgba(197, 160, 89, .18);
            color: var(--gold-light);
        }

        .tier-Platinum {
            background: rgba(180, 150, 232, .15);
            color: #B496E8;
        }

        .sev-Preference {
            background: rgba(122, 184, 232, .12);
            color: var(--info);
        }

        .sev-Allergy {
            background: rgba(232, 112, 112, .12);
            color: var(--danger);
        }

        .sev-Requirement {
            background: rgba(197, 160, 89, .12);
            color: var(--gold-light);
        }

        .timeline-dot {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--gold);
            color: #0a0a0a;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: .85rem;
        }

        /* Tier progress bar colours */
        .progress-Bronze .progress-bar {
            background: #aaa;
        }

        .progress-Silver .progress-bar {
            background: #1a56db;
        }

        .progress-Gold .progress-bar {
            background: #d97706;
        }

        .progress-Platinum .progress-bar {
            background: #7c3aed;
        }

        /* Folio item type badge */
        .item-RoomRate {
            background: rgba(110, 201, 154, .15);
            color: var(--success);
        }

        .item-POSCharge {
            background: rgba(197, 160, 89, .15);
            color: var(--gold-light);
        }

        .item-Minibar {
            background: rgba(180, 150, 232, .15);
            color: #B496E8;
        }

        .item-Tax {
            background: rgba(255, 255, 255, .06);
            color: var(--muted);
        }

        .item-TourismLevy {
            background: rgba(255, 255, 255, .06);
            color: var(--muted);
        }

        .item-Manual {
            background: rgba(122, 184, 232, .12);
            color: var(--info);
        }

        .item-Cancellation {
            background: rgba(232, 112, 112, .12);
            color: var(--danger);
        }

        .item-NoShowPenalty {
            background: rgba(232, 112, 200, .12);
            color: #E878C8;
        }

        .item-badge {
            font-size: .65rem;
            padding: .25em .55em;
            border-radius: .35rem;
            font-weight: 700;
        }
    </style>
<?php
    $guest          = $guest          ?? [];
    $history        = $history        ?? [];
    $preferences    = $preferences    ?? [];
    $specialDates   = $specialDates   ?? [];
    $isBlacklisted  = $isBlacklisted  ?? false;
    $folioItemsMap  = $folioItemsMap  ?? [];
    $tierThresholds = $tierThresholds ?? ['Platinum' => 10000, 'Gold' => 5000, 'Silver' => 2000, 'Bronze' => 0];

    // ANONYMISE helpers — mask personal data, keep financial
    $isAnon = !empty($guest['is_anonymised']);

    // Calculate tier progress
    $currentLtv   = (float)($guest['ltv'] ?? 0);
    $currentTier  = $guest['loyalty_tier'] ?? 'Bronze';
    $tiers        = array_keys($tierThresholds);            // Platinum,Gold,Silver,Bronze
    $tierIndex    = array_search($currentTier, $tiers);
    $nextTier     = $tierIndex > 0 ? $tiers[$tierIndex - 1] : null;
    $nextMin      = $nextTier ? $tierThresholds[$nextTier] : null;
    $currentMin   = $tierThresholds[$currentTier];
    $progressPct  = $nextMin
        ? min(100, (int)(($currentLtv - $currentMin) / ($nextMin - $currentMin) * 100))
        : 100;
    $remaining    = $nextMin ? max(0, $nextMin - $currentLtv) : 0;
?>

<div class="main-content guest-crm-scope">
    <div class="container-fluid py-4">

        <!-- Top bar -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <a href="?module=guests&action=index" class="text-muted small">
                    <i class="bi bi-arrow-left me-1"></i>Back to Guests
                </a>
                <h4 class="fw-bold mb-0 mt-1">
                    <?php if ($isAnon): ?>
                        <i class="bi bi-shield-lock text-secondary me-1" title="Anonymised"></i>
                        <span class="text-muted fst-italic">Anonymised Guest</span>
                        <span class="badge bg-secondary ms-2" style="font-size:.65rem">GDPR</span>
                    <?php else: ?>
                        <?php if ($guest['vip_flag']): ?>
                            <i class="bi bi-star-fill text-warning me-1" title="VIP"></i>
                        <?php endif; ?>
                        <?= htmlspecialchars($guest['first_name'] . ' ' . $guest['last_name']) ?>
                        <?php if ($isBlacklisted): ?>
                            <span class="badge bg-danger ms-2" style="font-size:.65rem">BLACKLISTED</span>
                        <?php endif; ?>
                    <?php endif; ?>
                </h4>
            </div>
            <div class="d-flex gap-2">
                <?php if (!$isAnon): ?>
                 <button class="btn btn-sm btn-outline-primary"
    onclick="openEditModal(
        <?= $guest['guest_id'] ?>,
        '<?= addslashes($guest['first_name']) ?>',
        '<?= addslashes($guest['last_name']) ?>',
        '<?= addslashes($guest['email']) ?>',
        '<?= addslashes($guest['phone'] ?? '') ?>',
        '<?= addslashes($guest['nationality'] ?? '') ?>',
        '<?= addslashes($guest['date_of_birth'] ?? '') ?>',
        '<?= addslashes($guest['id_type'] ?? '') ?>',
        '<?= addslashes($guest['id_number'] ?? '') ?>'
    )">
    <i class="bi bi-pencil me-1"></i> Edit
</button>
                <?php endif; ?>
                <form method="POST" action="?module=guests&action=recalc" class="d-inline">
                    <input type="hidden" name="guest_id" value="<?= $guest['guest_id'] ?>">
                    <button class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-repeat me-1"></i> Recalc LTV
                    </button>
                </form>
            </div>
        </div>

    
        <?php
        $msgs = [
            'created'        => ['success', 'Guest created successfully.'],
            'updated'        => ['success', 'Guest profile updated.'],
            'anonymised'     => ['warning', 'Guest anonymised. Personal data wiped — billing records retained for audit.'],
            'blacklisted'    => ['warning', 'Guest added to blacklist.'],
            'unblacklisted'  => ['success', 'Guest removed from blacklist.'],
            'pref_added'     => ['success', 'Preference saved.'],
            'pref_deleted'   => ['success', 'Preference removed.'],
            'photo_uploaded' => ['success', 'Photo uploaded successfully.'],
            'recalculated'   => ['success', 'Loyalty tier and LTV recalculated.'],
            'date_added'     => ['success', 'Special date saved.'],
        ];
        if (!empty($_GET['msg']) && isset($msgs[$_GET['msg']])): [$type, $text] = $msgs[$_GET['msg']]; ?>
            <div class="alert alert-<?= $type ?> alert-dismissible fade show">
                <?= $text ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($_GET['err'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= htmlspecialchars($_GET['err']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">

            
            <div class="col-lg-4">

                
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body text-center pt-4">
                        <?php
                       
                        $hasPhoto = !$isAnon && !empty($guest['photo_path']);
                        $anonStyle = $isAnon ? 'opacity:.5;filter:grayscale(1)' : '';
                        ?>
                        <?php if ($hasPhoto): ?>
                            <img src="/hotelpms/<?= htmlspecialchars($guest['photo_path']) ?>"
                                alt="Guest Photo"
                                class="rounded-circle border mb-3"
                                width="90" height="90"
                                style="object-fit:cover"
                                onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
                            
                            <svg width="90" height="90" viewBox="0 0 100 100"
                                class="rounded-circle border mb-3"
                                style="display:none"
                                xmlns="http://www.w3.org/2000/svg">
                                <rect width="100" height="100" fill="#e0e0e0" rx="50" />
                                <circle cx="50" cy="38" r="22" fill="#bdbdbd" />
                                <ellipse cx="50" cy="95" rx="35" ry="28" fill="#bdbdbd" />
                            </svg>
                        <?php else: ?>
                            <
                            <svg width="90" height="90" viewBox="0 0 100 100"
                                class="rounded-circle border mb-3"
                                style="<?= $anonStyle ?>"
                                xmlns="http://www.w3.org/2000/svg">
                                <rect width="100" height="100" fill="#e0e0e0" rx="50" />
                                <circle cx="50" cy="38" r="22" fill="#bdbdbd" />
                                <ellipse cx="50" cy="95" rx="35" ry="28" fill="#bdbdbd" />
                            </svg>
                        <?php endif; ?>

                        <h5 class="fw-bold mb-1">
                            <?php if ($isAnon): ?>
                                <span class="text-muted fst-italic">Anonymised Guest</span>
                            <?php else: ?>
                                <?= htmlspecialchars($guest['first_name'] . ' ' . $guest['last_name']) ?>
                            <?php endif; ?>
                        </h5>
                        <span class="tier-badge tier-<?= $currentTier ?>">
                            <?= $currentTier ?> Member
                        </span>

                   
                        <div class="mt-3 px-1">
                            <?php if ($nextTier): ?>
                                <div class="d-flex justify-content-between small text-muted mb-1">
                                    <span><?= $currentTier ?></span>
                                    <span><?= $nextTier ?></span>
                                </div>
                                <div class="progress progress-<?= $currentTier ?>" style="height:8px;border-radius:4px">
                                    <div class="progress-bar" style="width:<?= $progressPct ?>%"></div>
                                </div>
                                <div class="small text-muted mt-1">
                                    <?= number_format($remaining, 0) ?> EGP to reach <strong><?= $nextTier ?></strong>
                                </div>
                            <?php else: ?>
                                <div class="small text-success fw-semibold mt-2">
                                    <i class="bi bi-trophy-fill me-1"></i> Maximum Tier Reached
                                </div>
                            <?php endif; ?>
                        </div>

                       
                        <div class="row text-center border-top mt-3 pt-3 g-0">
                            <div class="col-4">
                                <div class="fw-bold text-success"><?= number_format($currentLtv, 0) ?></div>
                                <div class="small text-muted">LTV (EGP)</div>
                            </div>
                            <div class="col-4">
                                <div class="fw-bold"><?= $guest['total_nights'] ?></div>
                                <div class="small text-muted">Nights</div>
                            </div>
                            <div class="col-4">
                                <div class="fw-bold"><?= $guest['visit_count'] ?></div>
                                <div class="small text-muted">Visits</div>
                            </div>
                        </div>
                    </div>

                    
                    <div class="card-footer border-0 pt-0 pb-3 px-3">
                        <div class="small text-muted fw-semibold mb-1">Tier Limits (LTV)</div>
                        <div class="d-flex flex-wrap gap-1">
                            <span class="tier-badge tier-Bronze">Bronze: 0</span>
                            <span class="tier-badge tier-Silver">Silver: 2,000+</span>
                            <span class="tier-badge tier-Gold">Gold: 5,000+</span>
                            <span class="tier-badge tier-Platinum">Platinum: 10,000+</span>
                        </div>
                    </div>

                  
                    <?php $unk = '<span class="text-muted fst-italic small">Unknown</span>'; ?>
                    <ul class="list-group list-group-flush small">
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted"><i class="bi bi-envelope me-2"></i>Email</span>
                            <?= $isAnon ? $unk : '<span>' . htmlspecialchars($guest['email']) . '</span>' ?>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted"><i class="bi bi-telephone me-2"></i>Phone</span>
                            <?= $isAnon ? $unk : '<span>' . htmlspecialchars($guest['phone'] ?? '—') . '</span>' ?>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted"><i class="bi bi-globe me-2"></i>Nationality</span>
                            <?= $isAnon ? $unk : '<span>' . htmlspecialchars($guest['nationality'] ?? '—') . '</span>' ?>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted"><i class="bi bi-calendar me-2"></i>DOB</span>
                            <?= $isAnon ? $unk : '<span>' . htmlspecialchars($guest['date_of_birth'] ?? '—') . '</span>' ?>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted"><i class="bi bi-card-text me-2"></i>ID</span>
                            <?= $isAnon ? $unk : '<span>' . htmlspecialchars(($guest['id_type'] ?? '') . ' ' . ($guest['id_number'] ?? '')) . '</span>' ?>
                        </li>
                        <!-- LTV & avg rate always visible — financial record -->
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted"><i class="bi bi-cash-coin me-2"></i>Avg/night</span>
                            <span><?= number_format((float)$guest['avg_daily_rate'], 2) ?> EGP</span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span class="text-muted"><i class="bi bi-calendar-plus me-2"></i>Since</span>
                            <span><?= date('d M Y', strtotime($guest['created_at'])) ?></span>
                        </li>
                    </ul>
                </div>

                <!-- Photo Upload — hidden if already anonymised -->
                <?php if (!$isAnon): ?>
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header pt-3" style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--gold)">
                            <i class="bi bi-camera-fill me-2" style="color:var(--gold)"></i>Update Photo
                        </div>
                        <div class="card-body lumiere-form">
                            <form method="POST" action="?module=guests&action=upload_photo" enctype="multipart/form-data" class="lumiere-form">
                                <input type="hidden" name="guest_id" value="<?= $guest['guest_id'] ?>">
                                <input type="file" name="photo" class="form-control form-control-sm mb-2"
                                    accept="image/jpeg,image/png,image/webp">
                                <div class="form-text text-muted mb-2">Max 2 MB · JPG / PNG / WEBP</div>
                                <button class="btn btn-sm btn-primary w-100">
                                    <i class="bi bi-upload me-1"></i> Upload
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; // !$isAnon photo upload 
                ?>

                <!-- Blacklist Panel — hidden if anonymised -->
                <?php if (!$isAnon && in_array($_SESSION['role'] ?? '', ['Manager', 'FrontDesk'])): ?>
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header pt-3 text-<?= $isBlacklisted ? 'success' : 'danger' ?>" style="font-size:11px;letter-spacing:1px;text-transform:uppercase">
                            <i class="bi bi-shield-exclamation me-2"></i>
                            <?= $isBlacklisted ? 'Remove from Blacklist' : 'Blacklist Guest' ?>
                        </div>
                        <div class="card-body">
                            <?php if ($isBlacklisted): ?>
                                <form method="POST" action="?module=guests&action=unblacklist"
                                    onsubmit="return confirm('Remove guest from blacklist?')">
                                    <input type="hidden" name="guest_id" value="<?= $guest['guest_id'] ?>">
                                    <button class="btn btn-sm btn-success w-100">
                                        <i class="bi bi-check-circle me-1"></i> Remove Blacklist
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="POST" action="?module=guests&action=blacklist"
                                    onsubmit="return confirm('Blacklist this guest?')">
                                    <input type="hidden" name="guest_id" value="<?= $guest['guest_id'] ?>">
                                    <textarea name="reason" class="form-control form-control-sm mb-2"
                                        rows="2" placeholder="Reason..." required></textarea>
                                    <button class="btn btn-sm btn-danger w-100">
                                        <i class="bi bi-slash-circle me-1"></i> Blacklist Guest
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- GDPR — Manager only -->
                <?php if (($_SESSION['role'] ?? '') === 'Manager'): ?>
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header pt-3" style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--gold)">
                            <i class="bi bi-shield-lock me-2"></i>GDPR — Right to be Forgotten
                        </div>
                        <div class="card-body lumiere-form">
                            <p class="small text-muted mb-2">
                                Anonymises all personal data. Financial records retained for audit.
                            </p>
                            <form method="POST" action="?module=guests&action=anonymise" class="lumiere-form"
                                onsubmit="return confirm('IRREVERSIBLE — proceed?')">
                                <input type="hidden" name="guest_id" value="<?= $guest['guest_id'] ?>">
                                <input type="text" name="confirm" class="form-control form-control-sm mb-2"
                                    placeholder="Type ANONYMISE to confirm" required>
                                <button class="btn btn-sm btn-dark w-100">
                                    <i class="bi bi-eraser-fill me-1"></i> Anonymise
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>

            </div><!-- /LEFT COLUMN -->

           
            <div class="col-lg-8">

                
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header pt-3 d-flex justify-content-between" style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--gold)">
                        <span><i class="bi bi-receipt me-2"></i>Stay History & Billing</span>
                        <small class="text-muted"><?= count($history) ?> reservation(s)</small>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($history)): ?>
                            <p class="text-muted text-center py-3">No reservation history yet.</p>
                            <?php else: foreach ($history as $stay):
                                $hasFolio = $stay['folio_id'] > 0;
                                $folioItems = $folioItemsMap[$stay['reservation_id']] ?? [];
                                $activeItems = array_filter($folioItems, fn($fi) => !$fi['is_voided']);
                                $voidedItems = array_filter($folioItems, fn($fi) =>  $fi['is_voided']);
                            ?>

                           
                                <div class="border-bottom">
                                    <div class="d-flex gap-3 p-3">
                                        <div class="timeline-dot flex-shrink-0">
                                            <i class="bi bi-door-open-fill"></i>
                                        </div>
                                        <div class="flex-grow-1">

                                            <!-- Reservation header -->
                                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                                <div>
                                                    <span class="fw-semibold">
                                                        Room <?= htmlspecialchars($stay['room_number']) ?>
                                                        <small class="text-muted">(<?= $stay['room_type'] ?>)</small>
                                                    </span>
                                                    <span class="state-badge state-<?= $stay['state'] ?> ms-2">
                                                        <?= $stay['state'] ?>
                                                    </span>
                                                    <div class="small text-muted mt-1">
                                                        <?= $stay['arrival_date'] ?> → <?= $stay['departure_date'] ?>
                                                        · <strong><?= $stay['nights'] ?></strong> night(s)
                                                        · Reservation #<?= $stay['reservation_id'] ?>
                                                    </div>
                                                </div>

                                                <!-- Folio summary -->
                                                <?php if ($hasFolio): ?>
                                                    <div class="text-end">
                                                        <div class="small fw-bold">
                                                            Folio #<?= $stay['folio_id'] ?>
                                                            <span class="badge bg-<?= $stay['folio_status'] === 'Closed' ? 'secondary' : 'success' ?> ms-1"
                                                                style="font-size:.6rem">
                                                                <?= $stay['folio_status'] ?>
                                                            </span>
                                                        </div>
                                                        <div class="small text-success fw-bold">
                                                            Total: <?= number_format((float)$stay['total_amount'], 2) ?> EGP
                                                        </div>
                                                        <div class="small text-muted">
                                                            Paid: <?= number_format((float)$stay['total_paid'], 2) ?>
                                                            <?php if ((float)$stay['outstanding_balance'] > 0): ?>
                                                                · <span class="text-danger">
                                                                    Due: <?= number_format((float)$stay['outstanding_balance'], 2) ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <!-- Toggle folio items -->
                                                        <?php if (!empty($folioItems)): ?>
                                                            <button class="btn btn-xs btn-outline-secondary mt-1"
                                                                style="font-size:.7rem;padding:.15rem .45rem"
                                                                data-bs-toggle="collapse"
                                                                data-bs-target="#folio_<?= $stay['reservation_id'] ?>">
                                                                <i class="bi bi-list-ul me-1"></i>
                                                                <?= count($activeItems) ?> item(s)
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="small text-muted fst-italic">No folio</span>
                                                <?php endif; ?>
                                            </div>

                                            
                                            <?php if ($hasFolio && !empty($folioItems)): ?>
                                                <div class="collapse mt-2" id="folio_<?= $stay['reservation_id'] ?>">
                                                    <div class="card border-0 bg-light">
                                                        <div class="card-body p-2">
                                                            <table class="table table-sm mb-0" style="font-size:.8rem">
                                                                <thead class="table-light">
                                                                    <tr>
                                                                        <th>Description</th>
                                                                        <th>Type</th>
                                                                        <th class="text-center">Qty</th>
                                                                        <th class="text-end">Rate</th>
                                                                        <th class="text-end">Total</th>
                                                                        <th>Date</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    <?php foreach ($folioItems as $fi): ?>
                                                                        <tr class="<?= $fi['is_voided'] ? 'text-decoration-line-through text-muted' : '' ?>">
                                                                            <td>
                                                                                <?= htmlspecialchars($fi['description']) ?>
                                                                                <?php if ($fi['is_voided']): ?>
                                                                                    <span class="badge bg-danger" style="font-size:.6rem">VOID</span>
                                                                                <?php endif; ?>
                                                                            </td>
                                                                            <td>
                                                                                <span class="item-badge item-<?= $fi['item_type'] ?>">
                                                                                    <?= $fi['item_type'] ?>
                                                                                </span>
                                                                            </td>
                                                                            <td class="text-center"><?= $fi['quantity'] ?></td>
                                                                            <td class="text-end"><?= number_format((float)$fi['unit_rate'], 2) ?></td>
                                                                            <td class="text-end fw-semibold
                                         <?= $fi['is_voided'] ? '' : 'text-success' ?>">
                                                                                <?= number_format((float)$fi['total'], 2) ?>
                                                                            </td>
                                                                            <td class="text-muted">
                                                                                <?= date('d M', strtotime($fi['posted_at'])) ?>
                                                                            </td>
                                                                        </tr>
                                                                    <?php endforeach; ?>
                                                                </tbody>
                                                                <!-- Subtotal row -->
                                                                <tfoot>
                                                                    <tr class="table-light fw-bold">
                                                                        <td colspan="4" class="text-end">Total Charged:</td>
                                                                        <td class="text-end text-success">
                                                                            <?= number_format((float)$stay['total_amount'], 2) ?> EGP
                                                                        </td>
                                                                        <td></td>
                                                                    </tr>
                                                                    <?php if ((float)$stay['outstanding_balance'] > 0): ?>
                                                                        <tr class="fw-bold">
                                                                            <td colspan="4" class="text-end text-danger">Outstanding:</td>
                                                                            <td class="text-end text-danger">
                                                                                <?= number_format((float)$stay['outstanding_balance'], 2) ?> EGP
                                                                            </td>
                                                                            <td></td>
                                                                        </tr>
                                                                    <?php endif; ?>
                                                                </tfoot>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>

                                        </div><!-- /flex-grow-1 -->
                                    </div><!-- /d-flex gap-3 -->
                                </div><!-- /border-bottom -->

                        <?php endforeach;
                        endif; ?>
                    </div><!-- /card-body -->
                </div><!-- /card -->

              
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header pt-3" style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--gold)">
                        <i class="bi bi-heart-fill me-2 text-danger"></i>Preferences & Allergies
                    </div>
                    <div class="card-body">
                        <?php if ($isAnon): ?>
                            <p class="text-muted text-center fst-italic small py-2">
                                <i class="bi bi-shield-lock me-1"></i>
                                Preferences wiped per GDPR anonymisation.
                            </p>
                        <?php else: ?>
                            <form method="POST" action="?module=guests&action=add_pref"
                                class="row g-2 mb-3 align-items-end">
                                <input type="hidden" name="guest_id" value="<?= $guest['guest_id'] ?>">
                                <div class="col-md-3">
                                    <input type="text" name="category" class="form-control form-control-sm"
                                        placeholder="Category" required>
                                </div>
                                <div class="col-md-4">
                                    <input type="text" name="value" class="form-control form-control-sm"
                                        placeholder="e.g. Foam pillows only" required>
                                </div>
                                <div class="col-md-3">
                                    <select name="severity" class="form-select form-select-sm">
                                        <option value="Preference">Preference</option>
                                        <option value="Allergy">Allergy</option>
                                        <option value="Requirement">Requirement</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-sm btn-success w-100">
                                        <i class="bi bi-plus-lg"></i> Add
                                    </button>
                                </div>
                            </form>

                            <?php if (empty($preferences)): ?>
                                <p class="text-muted text-center small">No preferences recorded.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover table-sm align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Category</th>
                                                <th>Value</th>
                                                <th>Severity</th>
                                                <th>Date</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($preferences as $pref): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($pref['category']) ?></td>
                                                    <td><?= htmlspecialchars($pref['value']) ?></td>
                                                    <td>
                                                        <span class="tier-badge sev-<?= $pref['severity'] ?>">
                                                            <?= $pref['severity'] ?>
                                                        </span>
                                                    </td>
                                                    <td class="small text-muted"><?= date('d M Y', strtotime($pref['recorded_at'])) ?></td>
                                                    <td>
                                                        <a href="?module=guests&action=del_pref&pref_id=<?= $pref['preference_id'] ?>&guest_id=<?= $guest['guest_id'] ?>"
                                                            class="btn btn-sm btn-outline-danger"
                                                            onclick="return confirm('Remove preference?')">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header pt-3" style="font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--gold)">
                        <i class="bi bi-gift-fill me-2 text-warning"></i>Special Dates
                    </div>
                    <div class="card-body">
                        <?php if ($isAnon): ?>
                            <p class="text-muted text-center fst-italic small py-2">
                                <i class="bi bi-shield-lock me-1"></i>
                                Special dates wiped per GDPR anonymisation.
                            </p>
                        <?php else: ?>
                            <form method="POST" action="?module=guests&action=add_date"
                                class="row g-2 mb-3 align-items-end">
                                <input type="hidden" name="guest_id" value="<?= $guest['guest_id'] ?>">
                                <div class="col-md-3">
                                    <select name="date_type" class="form-select form-select-sm">
                                        <option value="Birthday">Birthday</option>
                                        <option value="Anniversary">Anniversary</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" name="month" class="form-control form-control-sm"
                                        placeholder="Month" min="1" max="12" required>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" name="day" class="form-control form-control-sm"
                                        placeholder="Day" min="1" max="31" required>
                                </div>
                                <div class="col-md-3">
                                    <input type="text" name="label" class="form-control form-control-sm"
                                        placeholder="Label (optional)">
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-sm btn-warning w-100">
                                        <i class="bi bi-plus-lg"></i> Add
                                    </button>
                                </div>
                            </form>

                            <?php if (empty($specialDates)): ?>
                                <p class="text-muted text-center small">No special dates recorded.</p>
                            <?php else: ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($specialDates as $sd): ?>
                                        <li class="list-group-item d-flex align-items-center gap-2">
                                            <span class="tier-badge tier-Gold"><?= $sd['date_type'] ?></span>
                                            <strong><?= sprintf('%02d/%02d', $sd['day'], $sd['month']) ?></strong>
                                            <?php if ($sd['label']): ?>
                                                <span class="text-muted small">— <?= htmlspecialchars($sd['label']) ?></span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; // special dates list 
                            ?>
                        <?php endif; // !$isAnon 
                        ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<div class="modal fade guest-modal" id="editGuestModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" action="?module=guests&action=update" enctype="multipart/form-data" class="lumiere-form">
                <input type="hidden" name="guest_id" id="editGuestId">
                <div class="modal-body">
                    <div class="d-flex justify-content-between align-items-start mb-4">
                        <div>
                            <h5 class="modal-title mb-0">
                                <i class="bi bi-person-gear-fill me-2 text-primary"></i>Edit Guest
                            </h5>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">First Name *</label><input type="text" name="first_name" id="editFirstName" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Last Name *</label><input type="text" name="last_name" id="editLastName" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Email *</label><input type="email" name="email" id="editEmail" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label">Phone</label><input type="tel" name="phone" id="editPhone" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label">Nationality</label><input type="text" name="nationality" id="editNationality" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" id="editDob" class="form-control"></div>
                        <div class="col-md-4">
                            <label class="form-label">ID Type</label>
                            <select name="id_type" id="editIdType" class="form-select">
                                <option value="">— Select —</option>
                                <?php foreach (['Passport', 'National ID', 'Driver License', 'Other'] as $t): ?>
                                    <option value="<?= $t ?>"><?= $t ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-8"><label class="form-label">ID Number</label><input type="text" name="id_number" id="editIdNumber" class="form-control"></div>
                        <div class="col-12">
                            <label class="form-label">Guest Photo</label>
                            <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                            <div class="form-text text-muted">Optional · Max 2 MB · JPG / PNG / WEBP</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
function openEditModal(id, first, last, email, phone, nationality, dob, idType, idNumber) {
    document.getElementById('editGuestId').value     = id;
    document.getElementById('editFirstName').value   = first;
    document.getElementById('editLastName').value    = last;
    document.getElementById('editEmail').value       = email;
    document.getElementById('editPhone').value       = phone;
    document.getElementById('editNationality').value = nationality;
    document.getElementById('editDob').value         = dob;
    document.getElementById('editIdNumber').value    = idNumber;
    const sel = document.getElementById('editIdType');
    for (let i = 0; i < sel.options.length; i++) {
        sel.options[i].selected = (sel.options[i].value === idType);
    }
    new bootstrap.Modal(document.getElementById('editGuestModal')).show();
}
</script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>