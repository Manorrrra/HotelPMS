<?php
$role = $_SESSION['role'] ?? '';
$name = $_SESSION['full_name'] ?? 'User';

require_once __DIR__ . '/../../Models/Notification.php';
$_notif       = new Notification();
$_unreadCount = isset($_SESSION['user_id']) ? $_notif->countUnread((int)$_SESSION['user_id']) : 0;
$_unreadList  = isset($_SESSION['user_id']) ? $_notif->getUnread((int)$_SESSION['user_id'], 10) : [];

function notifIcon(string $type): string
{
    return match ($type) {
        'VIPArrival'      => '⭐',
        'RoomReady'       => '🛏️',
        'NoShowAlert'     => '⚠️',
        'MaintenanceAlert' => '🔧',
        default           => '🔔',
    };
}
function timeAgo(string $dt): string
{
    $d = time() - strtotime($dt);
    if ($d < 60)    return 'Just now';
    if ($d < 3600)  return floor($d / 60) . 'm ago';
    if ($d < 86400) return floor($d / 3600) . 'h ago';
    return floor($d / 86400) . 'd ago';
}
?>

<!-- ═══════════ MOBILE TOGGLE BUTTON ═══════════ -->
<button id="sidebarToggle" onclick="openSidebar()" style="
    display:none;
    position:fixed; top:14px; left:14px; z-index:1035;
    width:38px; height:38px;
    background:var(--panel); border:1px solid var(--border);
    border-radius:4px; color:var(--text); font-size:18px;
    cursor:pointer; align-items:center; justify-content:center;">
    ☰
</button>
<!-- Mobile dim overlay -->
<div id="sidebarOverlay" onclick="closeSidebar()" style="
    display:none; position:fixed; inset:0;
    background:rgba(0,0,0,.65); z-index:1029;"></div>

<!-- ═══════════════════════════════════════════
     SIDEBAR
═══════════════════════════════════════════ -->
<div class="sidebar d-flex flex-column overflow-hidden" id="mainSidebar">

    <!-- Brand -->
    <div class="brand">LUMIÈRE</div>

    <!-- Nav links -->
    <nav class="flex-grow-1 py-3" style="overflow-y:auto;min-height:0">
        <div class="nav-section">Main</div>
        <a href="index.php?url=/dashboard" class="nav-link d-block"><i class="bi bi-grid"></i> Dashboard</a>

        <?php if (in_array($role, ['FrontDesk', 'Manager', 'SalesManager'])): ?>
            <div class="nav-section">Front Desk</div>
            <a href="index.php?module=reservations&action=index" class="nav-link d-block"><i class="bi bi-calendar-check"></i> All Reservations</a>
            <a href="index.php?module=guests&action=index" class="nav-link d-block"><i class="bi bi-people"></i> Guests</a>
            <a href="index.php?url=rooms" class="nav-link d-block"><i class="bi bi-door-open"></i> Rooms</a>
        <?php endif; ?>

        <?php if (in_array($role, ['Housekeeper', 'HKSupervisor', 'Manager'])): ?>
            <div class="nav-section">Housekeeping</div>
            <a href="/hotelpms/public/index.php?url=housekeeping" class="nav-link d-block"><i class="bi bi-stars"></i> HK Tasks</a>
        <?php endif; ?>

        <?php if (in_array($role, ['Housekeeper', 'HKSupervisor', 'Manager', 'FrontDesk'])): ?>
            <div class="nav-section">Maintenance</div>
            <a href="index.php?module=maintenance&action=index" class="nav-link d-block">
                <i class="bi bi-tools"></i> Work Orders
            </a>
            <a href="index.php?module=maintenance&action=schedule" class="nav-link d-block">
                <i class="bi bi-calendar-check"></i> Preventive Schedule
            </a>
        <?php endif; ?>

            <div class="nav-section">Billing</div>
    <a href="index.php?module=billing&action=dashboard" class="nav-link d-block">
        <i class="bi bi-receipt"></i> Folios & Billing
    </a>
   
    <a href="index.php?module=billing&action=night_audit" class="nav-link d-block">
        <i class="bi bi-moon-stars"></i> Night Audit
    </a>
    

        <?php if ($role === 'Manager'): ?>
            <div class="nav-section">Management</div>
            <a href="/hotelpms/public/index.php?url=/users" class="nav-link d-block"><i class="bi bi-person-gear"></i> Staff Users</a>
           <a href="index.php?url=reports" class="nav-link d-block">
  <i class="bi bi-bar-chart"></i> Reports
</a>
        <?php endif; ?>

    </nav>

    <div class="mt-auto flex-shrink-0" style="border-top:1px solid var(--border);">
        <div style="padding:12px 20px 10px;">
            <div style="font-size:12px;color:var(--muted)"><?= htmlspecialchars($name) ?></div>
            <div style="font-size:11px;color:var(--gold-muted)"><?= htmlspecialchars($role) ?></div>
        </div>
        <a href="index.php?url=logout" class="nav-link d-flex align-items-center gap-2 py-3 border-top"
            style="border-color:var(--border)!important;margin:0;border-radius:0;">
            <i class="bi bi-box-arrow-right"></i>
            <span>Log out</span>
        </a>
    </div>

</div><!-- /sidebar -->


<!-- ═══════════════════════════════════════════
     NOTIFICATION BELL — fixed bottom-right
═══════════════════════════════════════════ -->
<div id="notif-anchor" style="
    position:fixed;
    bottom:24px; right:24px;
    z-index:9998;">

    <!-- Bell Button -->
    <button onclick="toggleNotif()" style="
        position:relative;
        width:46px; height:46px;
        background:var(--panel);
        border:1px solid var(--border);
        border-radius:50%;
        display:flex; align-items:center; justify-content:center;
        cursor:pointer;
        box-shadow:0 4px 20px rgba(0,0,0,.5);
        transition:border-color .2s, transform .15s;"
        onmouseover="this.style.borderColor='var(--gold)';this.style.transform='scale(1.08)'"
        onmouseout="this.style.borderColor='var(--border)';this.style.transform='scale(1)'">
        <i class="bi bi-bell" style="font-size:18px;color:var(--muted)"></i>

        <?php if ($_unreadCount > 0): ?>
            <span id="notif-badge" style="
            position:absolute; top:-3px; right:-3px;
            background:var(--gold); color:#000;
            font-size:9px; font-weight:700;
            min-width:17px; height:17px; border-radius:50%;
            display:flex; align-items:center; justify-content:center; padding:0 3px;">
                <?= min($_unreadCount, 99) ?>
            </span>
        <?php else: ?>
            <span id="notif-badge" style="display:none"></span>
        <?php endif; ?>
    </button>

    <!-- Dropdown — opens UPWARD -->
    <div id="notif-dd" style="
        display:none;
        position:absolute;
        bottom:56px; right:0;
        width:315px;
        background:var(--panel);
        border:1px solid var(--border);
        border-radius:8px;
        box-shadow:0 -8px 40px rgba(0,0,0,.7);
        overflow:hidden;">

        <div style="padding:12px 16px;border-bottom:1px solid var(--border);
            display:flex;justify-content:space-between;align-items:center;">
            <span style="font-family:'Cormorant Garamond',serif;font-size:16px;color:var(--gold)">Notifications</span>
            <?php if ($_unreadCount > 0): ?>
                <a href="javascript:void(0)" onclick="markAll()"
                    style="font-size:11px;color:var(--muted);text-decoration:none"
                    onmouseover="this.style.color='var(--gold)'"
                    onmouseout="this.style.color='var(--muted)'">Mark all read</a>
            <?php endif; ?>
        </div>

        <div id="notif-list" style="max-height:320px;overflow-y:auto;">
            <?php if (empty($_unreadList)): ?>
                <div style="padding:28px;text-align:center;color:var(--muted);font-size:13px;">
                    <i class="bi bi-bell-slash" style="font-size:24px;display:block;margin-bottom:8px"></i>
                    No new notifications
                </div>
                <?php else: foreach ($_unreadList as $n): ?>
                    <div onclick="markOne(<?= $n['notification_id'] ?>, this)" style="
                padding:11px 15px;
                border-bottom:1px solid rgba(42,42,58,.6);
                cursor:pointer; transition:background .15s;"
                        onmouseover="this.style.background='rgba(201,168,76,.05)'"
                        onmouseout="this.style.background='transparent'">
                        <div style="display:flex;gap:10px;align-items:flex-start;">
                            <span style="font-size:17px;line-height:1.4"><?= notifIcon($n['type']) ?></span>
                            <div style="flex:1;min-width:0">
                                <div style="font-size:12px;color:var(--text);font-weight:500;
                            white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                                    <?= htmlspecialchars($n['title']) ?>
                                </div>
                                <div style="font-size:11px;color:var(--muted);margin-top:2px;
                            display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">
                                    <?= htmlspecialchars($n['message']) ?>
                                </div>
                                <div style="font-size:10px;color:var(--border);margin-top:3px">
                                    <?= timeAgo($n['created_at']) ?>
                                </div>
                            </div>
                        </div>
                    </div>
            <?php endforeach;
            endif; ?>
        </div>

        <div style="padding:10px 16px;border-top:1px solid var(--border);text-align:center">
            <a href="?url=notifications"
                style="font-size:11px;color:var(--muted);text-decoration:none;letter-spacing:1px;text-transform:uppercase"
                onmouseover="this.style.color='var(--gold)'"
                onmouseout="this.style.color='var(--muted)'">View All</a>
        </div>
    </div>
</div>


<script>
    /* notification */
    function toggleNotif() {
        const dd = document.getElementById('notif-dd');
        dd.style.display = dd.style.display === 'none' ? 'block' : 'none';
    }
    document.addEventListener('click', e => {
        const a = document.getElementById('notif-anchor');
        if (a && !a.contains(e.target))
            document.getElementById('notif-dd').style.display = 'none';
    });

    function markOne(id, el) {
        fetch('?url=notifications&action=mark_read', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: 'notification_id=' + id
        }).then(() => {
            el.style.transition = 'opacity .3s';
            el.style.opacity = '0';
            setTimeout(() => el.remove(), 300);
            updateBadge(-1);
        });
    }

    function markAll() {
        fetch('?url=notifications&action=mark_all_read', {
            method: 'POST'
        }).then(() => {
            document.getElementById('notif-dd').querySelector('[style*="max-height"]').innerHTML =
                '<div style="padding:26px;text-align:center;color:var(--muted);font-size:13px">' +
                '<i class="bi bi-bell-slash" style="font-size:22px;display:block;margin-bottom:8px"></i>' +
                'No new notifications</div>';
            document.getElementById('notif-badge').style.display = 'none';
        });
    }

    function updateBadge(delta) {
        const b = document.getElementById('notif-badge');
        let n = Math.max(0, (parseInt(b.textContent) || 0) + delta);
        b.textContent = n;
        b.style.display = n ? 'flex' : 'none';
    }

    /* mobile sidebar */
    function openSidebar() {
        document.getElementById('mainSidebar').classList.add('sidebar-open');
        document.getElementById('sidebarOverlay').style.display = 'block';
    }

    function closeSidebar() {
        document.getElementById('mainSidebar').classList.remove('sidebar-open');
        document.getElementById('sidebarOverlay').style.display = 'none';
    }
</script>