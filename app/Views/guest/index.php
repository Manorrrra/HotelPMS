<?php
$pageTitle = 'Guest CRM — Lumière PMS';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>
<style>
        
        .guest-crm-topbar .guest-crm-title-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px 12px;
        }

        .guest-crm-topbar .guest-crm-sub.page-head-sub {
            letter-spacing: .8px;
        }

        .guest-crm-topbar .guest-count-pill {
            font-size: 12px;
            letter-spacing: .5px;
            color: var(--gold-muted);
            font-family: 'Montserrat', sans-serif;
            font-weight: 500;
        }

        .guest-search-tag {
            background: rgba(197, 160, 89, .12) !important;
            border-color: rgba(197, 160, 89, .35) !important;
            color: var(--gold-light) !important;
        }

        .badge-gold {
            background: var(--gold-dim);
            color: var(--gold-light);
            border: 1px solid rgba(201, 168, 76, .3);
            font-size: 11px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 5px 12px;
            border-radius: 3px;
            font-weight: 500;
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

        .vip-star {
            color: #f59e0b;
        }

      
        .highlight {
            background: rgba(197, 160, 89, .28);
            border-radius: 2px;
            padding: 0 2px;
        }

       
        .guest-modal .form-label {
            color: #C9A84C !important;
        }

        .guest-modal .modal-title {
            color: #f0dfab;
            font-weight: 700;
        }

        .guest-modal .back-link {
            color: #9a9486;
            text-decoration: none;
        }

        .guest-modal .back-link:hover {
            color: #C9A84C;
        }

      
        @media (max-width: 768px) {

            .guest-crm-topbar {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 12px;
                padding-left: 56px !important;
            }

            .guest-crm-topbar .topbar-right {
                align-self: stretch;
            }

         
            .filter-row .col-md-4,
            .filter-row .col-md-2 {
                flex: 0 0 100%;
                max-width: 100%;
            }

            .filter-row .col-md-4.d-flex {
                flex-direction: row;
                gap: 8px;
            }

            
            .table-responsive-wrapper {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            
            .col-hide-mobile {
                display: none;
            }

           
            .btn-action-text {
                display: none;
            }

           
            .card-footer.d-flex {
                flex-direction: column;
                gap: 6px;
                align-items: center !important;
            }

         
            .guest-modal .modal-dialog {
                margin: 0;
                max-width: 100%;
                height: 100%;
            }

            .guest-modal .modal-content {
                border-radius: 0;
                min-height: 100vh;
                border-left: none;
                border-right: none;
            }
        }

        @media (max-width: 480px) {
            .badge-gold {
                font-size: 10px;
                padding: 4px 8px;
            }

            .col-hide-xs {
                display: none;
            }
        }
    </style>
<?php
    $guests = $guests ?? [];
    $total  = $total  ?? 0;
    $pages  = $pages  ?? 1;
    $page   = $page   ?? 1;
    $q      = $_GET['q'] ?? '';
    ?>

    <div class="topbar guest-crm-topbar">
        <div class="flex-grow-1">
            <div class="guest-crm-title-row font-serif" style="font-size:20px;color:var(--gold);letter-spacing:.5px">
                <i class="bi bi-people-fill" style="font-size:19px;opacity:.95"></i>
                <span>Guest CRM</span>
                <span id="guestCount" class="guest-count-pill"><?= number_format($total) ?> guests</span>
            </div>
            <div class="guest-crm-sub">Guest profiles, loyalty tiers, preferences &amp; stay history</div>
        </div>
        <div class="topbar-right d-flex align-items-center gap-2 flex-shrink-0">
            <span class="badge-gold"><?= htmlspecialchars($_SESSION['role'] ?? 'Staff') ?></span>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createGuestModal">
                <i class="bi bi-person-plus-fill me-1"></i>
                <span class="btn-action-text">New Guest</span>
            </button>
        </div>
    </div>

    <div class="main-content guest-crm-scope">
        <div class="container-fluid py-4">

         
            <?php
            $msgs = [
                'created'    => ['success', 'Guest created successfully.'],
                'updated'    => ['success', 'Guest profile updated.'],
                'anonymised' => ['warning', 'Guest anonymised. Personal data wiped — billing records retained.'],
                'deleted'    => ['warning', 'Guest deleted.'],
                'all_deleted' => ['danger', 'All guests have been deleted.'],
            ];
            if (!empty($_GET['msg']) && isset($msgs[$_GET['msg']])): [$type, $text] = $msgs[$_GET['msg']]; ?>
                <div class="alert alert-<?= $type ?> alert-dismissible fade show mb-3">
                    <?= $text ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if (!empty($_GET['err'])): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-3">
                    <?= htmlspecialchars($_GET['err']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Search / Filter -->
            <div class="card mb-4 border-0 shadow-sm">
                <div class="card-body py-3 lumiere-form">
                    <form method="GET" class="row g-2 align-items-end filter-row lumiere-form" id="searchForm">
                        <input type="hidden" name="module" value="guests">
                        <input type="hidden" name="action" value="index">

                        <div class="col-md-4">
                            <label class="form-label">Search</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="bi bi-search"></i></span>
                                <input type="text" name="q" id="searchInput" class="form-control"
                                    placeholder="Name, email, phone, ID..."
                                    value="<?= htmlspecialchars($q) ?>" autocomplete="off">
                                <?php if ($q): ?>
                                    <span class="input-group-text guest-search-tag small fw-semibold">
                                        &ldquo;<?= htmlspecialchars($q) ?>&rdquo;
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Sort By</label>
                            <select name="sort" class="form-select form-select-sm">
                                <option value="created_at" <?= (($_GET['sort'] ?? 'created_at') === 'created_at') ? 'selected' : '' ?>>Date Added</option>
                                <option value="ltv" <?= (($_GET['sort'] ?? '') === 'ltv') ? 'selected' : '' ?>>LTV</option>
                                <option value="last_name" <?= (($_GET['sort'] ?? '') === 'last_name') ? 'selected' : '' ?>>Name</option>
                                <option value="total_nights" <?= (($_GET['sort'] ?? '') === 'total_nights') ? 'selected' : '' ?>>Nights</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <label class="form-label">Order</label>
                            <select name="order" class="form-select form-select-sm">
                                <option value="DESC" <?= (($_GET['order'] ?? 'DESC') === 'DESC') ? 'selected' : '' ?>>Newest first</option>
                                <option value="ASC" <?= (($_GET['order'] ?? '') === 'ASC') ? 'selected' : '' ?>>Oldest first</option>
                            </select>
                        </div>

                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-sm btn-primary w-100">
                                <i class="bi bi-search me-1"></i> Search
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger w-100"
                                data-bs-toggle="modal" data-bs-target="#resetModal">
                                <i class="bi bi-trash3 me-1"></i> Reset
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            
            <div class="card">
                <div class="table-responsive-wrapper">
                    <table class="table table-hover mb-0 align-middle" id="guestTable">
                        <thead class="table-light">
                            <tr>
                                <th class="col-hide-mobile">#</th>
                                <th>Photo</th>
                                <th>Guest Name</th>
                                <th class="col-hide-mobile">Email</th>
                                <th class="col-hide-mobile">Phone</th>
                                <th>Tier</th>
                                <th>LTV (EGP)</th>
                                <th class="col-hide-xs">Nights</th>
                                <th class="col-hide-xs">Visits</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="guestTableBody">
                            <?php if (empty($guests)): ?>
                                <tr id="noResultsRow">
                                    <td colspan="10" class="text-center text-muted py-4">No guests found.</td>
                                </tr>
                                <?php else: foreach ($guests as $g):
                                    $isAnon    = !empty($g['is_anonymised']);
                                    $dispName  = $isAnon ? 'Anonymised Guest' : htmlspecialchars($g['first_name'] . ' ' . $g['last_name']);
                                    $dispEmail = $isAnon ? '—' : htmlspecialchars($g['email']);
                                    $dispPhone = $isAnon ? '—' : htmlspecialchars($g['phone'] ?? '—');
                                ?>
                                    <tr data-name="<?= $isAnon ? 'anonymised guest' : strtolower($g['first_name'] . ' ' . $g['last_name']) ?>"
                                        data-email="<?= $isAnon ? '' : strtolower($g['email']) ?>"
                                        data-phone="<?= $isAnon ? '' : strtolower($g['phone'] ?? '') ?>">

                                        <td class="text-muted small col-hide-mobile"><?= $g['guest_id'] ?></td>

                                        <td>
                                            <?php if (!$isAnon && !empty($g['photo_path'])): ?>
                                                <img src="/hotelpms/<?= htmlspecialchars($g['photo_path']) ?>"
                                                    alt="" width="36" height="36"
                                                    class="rounded-circle border" style="object-fit:cover"
                                                    onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
                                                <svg width="36" height="36" viewBox="0 0 100 100" style="display:none"
                                                    class="rounded-circle border" xmlns="http://www.w3.org/2000/svg">
                                                    <rect width="100" height="100" fill="#e0e0e0" rx="50" />
                                                    <circle cx="50" cy="38" r="22" fill="#bdbdbd" />
                                                    <ellipse cx="50" cy="95" rx="35" ry="28" fill="#bdbdbd" />
                                                </svg>
                                            <?php else: ?>
                                               
                                                <svg width="36" height="36" viewBox="0 0 100 100"
                                                    class="rounded-circle border <?= $isAnon ? 'opacity-50' : '' ?>"
                                                    xmlns="http://www.w3.org/2000/svg">
                                                    <rect width="100" height="100" fill="#e0e0e0" rx="50" />
                                                    <circle cx="50" cy="38" r="22" fill="#bdbdbd" />
                                                    <ellipse cx="50" cy="95" rx="35" ry="28" fill="#bdbdbd" />
                                                </svg>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?php if ($isAnon): ?>
                                                <span class="badge bg-secondary me-1" style="font-size:.6rem">ANON</span>
                                            <?php elseif ($g['vip_flag']): ?>
                                                <i class="bi bi-star-fill vip-star me-1" title="VIP"></i>
                                            <?php endif; ?>
                                            <span class="fw-semibold guest-name <?= $isAnon ? 'text-muted fst-italic' : '' ?>">
                                                <?= $dispName ?>
                                            </span>
                                        </td>

                                        <td class="small guest-email text-muted fst-italic col-hide-mobile"><?= $dispEmail ?></td>
                                        <td class="small col-hide-mobile"><?= $dispPhone ?></td>

                                        <td><span class="tier-badge tier-<?= $g['loyalty_tier'] ?>"><?= $g['loyalty_tier'] ?></span></td>
                                        <td class="fw-semibold text-success"><?= number_format((float)$g['ltv'], 2) ?></td>
                                        <td class="col-hide-xs"><?= $g['total_nights'] ?></td>
                                        <td class="col-hide-xs"><?= $g['visit_count'] ?></td>

                                        <td class="text-end">
                                            <a href="?module=guests&action=profile&id=<?= $g['guest_id'] ?>"
                                                class="btn btn-sm btn-outline-primary me-1" title="Profile">
                                                <i class="bi bi-person-lines-fill"></i>
                                            </a>
                                            <?php if (!$isAnon): ?>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" title="Edit"
                                                    onclick="openEditModal(
                                            <?= $g['guest_id'] ?>,
                                            '<?= addslashes($g['first_name']) ?>',
                                            '<?= addslashes($g['last_name']) ?>',
                                            '<?= addslashes($g['email']) ?>',
                                            '<?= addslashes($g['phone'] ?? '') ?>',
                                            '<?= addslashes($g['nationality'] ?? '') ?>',
                                            '<?= addslashes($g['date_of_birth'] ?? '') ?>',
                                            '<?= addslashes($g['id_type'] ?? '') ?>',
                                            '<?= addslashes($g['id_number'] ?? '') ?>'
                                        )">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                            <?php endforeach;
                            endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($pages > 1): ?>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <small class="text-muted">Page <?= $page ?> of <?= $pages ?></small>
                        <nav>
                            <ul class="pagination pagination-sm mb-0 flex-wrap">
                                <?php for ($i = 1; $i <= $pages; $i++): ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link"
                                            href="?module=guests&action=index&page=<?= $i ?>&q=<?= urlencode($q) ?>&sort=<?= $_GET['sort'] ?? 'created_at' ?>&order=<?= $_GET['order'] ?? 'DESC' ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    </div>
                <?php endif; ?>
            </div>

        </div>

  
    <div class="modal fade" id="resetModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold text-danger">
                        <i class="bi bi-trash3-fill me-2"></i>Reset Guests
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="card border mb-3">
                        <div class="card-body">
                            <h6 class="fw-bold mb-2"><i class="bi bi-person-x-fill me-2 text-warning"></i>Delete a Specific Guest</h6>
                            <form method="POST" action="?module=guests&action=delete_one"
                                onsubmit="return confirm('Delete this guest permanently?')">
                                <div class="input-group input-group-sm">
                                    <input type="number" name="guest_id" class="form-control"
                                        placeholder="Enter Guest ID..." min="1" required>
                                    <button class="btn btn-warning">Delete Guest</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php if (($_SESSION['role'] ?? '') === 'Manager'): ?>
                        <div class="card border border-danger">
                            <div class="card-body">
                                <h6 class="fw-bold mb-1 text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Delete ALL Guests</h6>
                                <p class="small text-muted mb-2">This will permanently delete every guest. Reservations and folios are <strong>not</strong> affected.</p>
                                <form method="POST" action="?module=guests&action=delete_all"
                                    onsubmit="return confirm('DELETE ALL GUESTS? This cannot be undone!')">
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="confirm" class="form-control"
                                            placeholder="Type DELETE_ALL to confirm" required>
                                        <button class="btn btn-danger">Delete All</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                </div>
            </div>
        </div>
    </div>


   
    <div class="modal fade guest-modal" id="createGuestModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form method="POST" action="?module=guests&action=store" enctype="multipart/form-data" class="lumiere-form">
                    <div class="modal-body">
                        <div class="d-flex justify-content-between align-items-start mb-4">
                            <div>
                                <h5 class="modal-title mb-0"><i class="bi bi-person-plus-fill me-2 text-primary"></i>New Guest</h5>
                                <a href="?module=guests&action=index" class="small back-link"><i class="bi bi-arrow-left me-1"></i>Back to Guests</a>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">First Name *</label><input type="text" name="first_name" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Last Name *</label><input type="text" name="last_name" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label">Nationality</label><input type="text" name="nationality" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label">Date of Birth</label><input type="date" name="date_of_birth" class="form-control"></div>
                            <div class="col-md-4">
                                <label class="form-label">ID Type</label>
                                <select name="id_type" class="form-select">
                                    <option value="">— Select —</option>
                                    <?php foreach (['Passport', 'National ID', 'Driver License', 'Other'] as $t): ?>
                                        <option value="<?= $t ?>"><?= $t ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-8"><label class="form-label">ID Number</label><input type="text" name="id_number" class="form-control"></div>
                            <div class="col-12">
                                <label class="form-label">Guest Photo</label>
                                <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                                <div class="form-text text-muted">Optional · Max 2 MB · JPG / PNG / WEBP</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Create Guest</button>
                    </div>
                </form>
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
                                <h5 class="modal-title mb-0"><i class="bi bi-person-gear-fill me-2 text-primary"></i>Edit Guest</h5>
                                <a href="?module=guests&action=index" class="small back-link"><i class="bi bi-arrow-left me-1"></i>Back to Guests</a>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <?php if (!empty($_GET['edit_err'])): ?>
                            <div class="alert alert-danger py-2 small"><?= htmlspecialchars($_GET['edit_err']) ?></div>
                        <?php endif; ?>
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

    </div><!-- /main-content -->

    <script>
        
        function openEditModal(id, first, last, email, phone, nationality, dob, idType, idNumber) {
            document.getElementById('editGuestId').value = id;
            document.getElementById('editFirstName').value = first;
            document.getElementById('editLastName').value = last;
            document.getElementById('editEmail').value = email;
            document.getElementById('editPhone').value = phone;
            document.getElementById('editNationality').value = nationality;
            document.getElementById('editDob').value = dob;
            document.getElementById('editIdNumber').value = idNumber;
            const sel = document.getElementById('editIdType');
            for (let i = 0; i < sel.options.length; i++) sel.options[i].selected = (sel.options[i].value === idType);
            new bootstrap.Modal(document.getElementById('editGuestModal')).show();
        }

        
        document.getElementById('searchInput').addEventListener('input', function() {
            const q = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll('#guestTableBody tr[data-name]');
            let visible = 0;
            rows.forEach(row => {
                const match = !q || row.dataset.name.startsWith(q) || row.dataset.email.includes(q) || row.dataset.phone.startsWith(q);
                row.style.display = match ? '' : 'none';
                if (match) visible++;
                const nc = row.querySelector('.guest-name');
                if (nc) {
                    const orig = nc.textContent.trim();
                    if (q) {
                        const rx = new RegExp('^(' + q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'i');
                        nc.innerHTML = orig.replace(rx, '<span class="highlight">$1</span>');
                    } else {
                        nc.innerHTML = orig;
                    }
                }
            });
            let noRow = document.getElementById('noResultsRow');
            if (visible === 0 && rows.length > 0) {
                if (!noRow) {
                    noRow = document.createElement('tr');
                    noRow.id = 'noResultsRow';
                    noRow.innerHTML = '<td colspan="10" class="text-center text-muted py-3">No guests match "' + q + '"</td>';
                    document.getElementById('guestTableBody').appendChild(noRow);
                }
                noRow.style.display = '';
            } else if (noRow) {
                noRow.style.display = 'none';
            }
            document.getElementById('guestCount').textContent = visible + ' guest' + (visible !== 1 ? 's' : '');
        });

        <?php if ($q): ?> document.getElementById('searchInput').select();
        <?php endif; ?>

       
        function checkMobile() {
            const btn = document.getElementById('sidebarToggle');
            if (btn) btn.style.display = window.innerWidth <= 768 ? 'flex' : 'none';
        }
        checkMobile();
        window.addEventListener('resize', checkMobile);
    </script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>