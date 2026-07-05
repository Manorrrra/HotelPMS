<?php
// app/Views/notifications/index.php
require_once __DIR__ . '/../../../middleware/auth.php';
requireAuth();
$pageTitle = 'Notifications — Lumière PMS';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';

function nIcon(string $t): string
{
    return match ($t) {
        'VIPArrival' => '⭐',
        'RoomReady' => '🛏️',
        'NoShowAlert' => '⚠️',
        'MaintenanceAlert' => '🔧',
        default => '🔔'
    };
}
?>
<div class="topbar">
    <div class="page-head">
        <div class="page-head-title">Notifications</div>
        <div class="page-head-sub">System alerts, task updates, and operational messages for your role.</div>
    </div>
    <?php if (!empty($notifications)): ?>
        <button onclick="markAllPage()" style="
        background:transparent;border:1px solid var(--border);color:var(--muted);
        font-size:11px;padding:6px 14px;border-radius:3px;cursor:pointer;letter-spacing:1px;text-transform:uppercase;"
            onmouseover="this.style.borderColor='var(--gold)';this.style.color='var(--gold)'"
            onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--muted)'">
            Mark All Read
        </button>
    <?php endif; ?>
</div>

<div class="main-content">
    <?php if (empty($notifications)): ?>
        <div style="text-align:center;padding:80px;color:var(--muted)">
            <i class="bi bi-bell-slash" style="font-size:48px;display:block;margin-bottom:16px;opacity:.4"></i>
            <div style="font-family:'Cormorant Garamond',serif;font-size:24px">No notifications</div>
        </div>
    <?php else: ?>
        <div style="max-width:660px">
            <?php foreach ($notifications as $n): ?>
                <div id="nr-<?= $n['notification_id'] ?>" style="
            background:var(--panel);border:1px solid <?= $n['is_read'] ? 'var(--border)' : 'rgba(201,168,76,.35)' ?>;
            border-radius:4px;padding:14px 18px;margin-bottom:8px;
            display:flex;gap:14px;align-items:flex-start;
            opacity:<?= $n['is_read'] ? '.5' : '1' ?>;transition:all .3s;">

                    <span style="font-size:20px;min-width:32px;text-align:center"><?= nIcon($n['type']) ?></span>
                    <div style="flex:1">
                        <div style="font-size:13px;color:var(--text);font-weight:<?= $n['is_read'] ? '400' : '500' ?>;margin-bottom:3px">
                            <?= htmlspecialchars($n['title']) ?>
                        </div>
                        <div style="font-size:12px;color:var(--muted)"><?= htmlspecialchars($n['message']) ?></div>
                        <div style="font-size:10px;color:var(--border);margin-top:6px">
                            <?= date('D d M Y · H:i', strtotime($n['created_at'])) ?>
                        </div>
                    </div>
                    <?php if (!$n['is_read']): ?>
                        <button onclick="markOne(<?= $n['notification_id'] ?>)" style="
                background:transparent;border:none;color:var(--muted);font-size:11px;cursor:pointer;white-space:nowrap;"
                            onmouseover="this.style.color='var(--gold)'" onmouseout="this.style.color='var(--muted)'">
                            ✓ Read
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
    function markOne(id) {
        fetch('?url=notifications&action=mark_read', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: 'notification_id=' + id
        }).then(() => {
            const r = document.getElementById('nr-' + id);
            r.style.opacity = '.5';
            r.style.borderColor = 'var(--border)';
            r.querySelector('button')?.remove();
        });
    }

    function markAllPage() {
        fetch('?url=notifications&action=mark_all_read', {
            method: 'POST'
        }).then(() => location.reload());
    }
</script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>