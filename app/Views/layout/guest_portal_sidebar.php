<?php
$guestName = $_SESSION['guest_name'] ?? 'Guest';
?>

<button id="sidebarToggle" onclick="openSidebar()" style="
    display:none;
    position:fixed; top:14px; left:14px; z-index:1035;
    width:38px; height:38px;
    background:var(--panel); border:1px solid var(--border);
    border-radius:4px; color:var(--gold); font-size:18px;
    cursor:pointer; align-items:center; justify-content:center;">
    ☰
</button>
<div id="sidebarOverlay" onclick="closeSidebar()" style="
    display:none; position:fixed; inset:0;
    background:rgba(0,0,0,.65); z-index:1029;"></div>

<div class="sidebar d-flex flex-column overflow-hidden" id="mainSidebar">
    <div class="brand">LUMIÈRE</div>
    <nav class="flex-grow-1 py-3" style="overflow-y:auto;min-height:0">
        <div class="nav-section">Guest Portal</div>
        <a href="index.php?url=guest-dashboard" class="nav-link d-block"><i class="bi bi-grid"></i> Home</a>
    </nav>
    <div class="mt-auto flex-shrink-0" style="border-top:1px solid var(--border);">
        <div style="padding:12px 20px 10px;">
            <div style="font-size:12px;color:var(--muted)"><?= htmlspecialchars($guestName) ?></div>
        </div>
        <a href="index.php?url=guest-logout" class="nav-link d-flex align-items-center gap-2 py-3 border-top"
            style="border-color:var(--border)!important;margin:0;border-radius:0;">
            <i class="bi bi-box-arrow-right"></i>
            <span>Log out</span>
        </a>
    </div>
</div>

<script>
    function openSidebar() {
        document.getElementById('mainSidebar').classList.add('sidebar-open');
        document.getElementById('sidebarOverlay').style.display = 'block';
    }
    function closeSidebar() {
        document.getElementById('mainSidebar').classList.remove('sidebar-open');
        document.getElementById('sidebarOverlay').style.display = 'none';
    }
</script>
