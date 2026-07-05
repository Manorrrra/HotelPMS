<?php
require_once __DIR__ . '/../../../middleware/auth.php';
requireAuth();
$pageTitle = 'Dashboard — Lumière PMS';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
 
$role = $_SESSION['role'];
$name = $_SESSION['full_name'];
$db   = Database::getInstance()->getConnection();
 

$totalRooms = (int)$db->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$occupied   = (int)$db->query("SELECT COUNT(*) FROM rooms WHERE status='Occupied'")->fetchColumn();
$occupancy  = $totalRooms > 0 ? round(($occupied / $totalRooms) * 100) : 0;
 

$revToday = (float)$db->query(
    "SELECT COALESCE(SUM(base_currency_equivalent),0)
     FROM payments WHERE DATE(processed_at) = CURDATE()"
)->fetchColumn();
 

$checkinsToday = (int)$db->query(
    "SELECT COUNT(*) FROM reservations
     WHERE arrival_date = CURDATE()
       AND state IN ('Confirmed','CheckedIn')"
)->fetchColumn();
 
$pendingArrivals = (int)$db->query(
    "SELECT COUNT(*) FROM reservations
     WHERE arrival_date = CURDATE() AND state = 'Confirmed'"
)->fetchColumn();
 

$available  = (int)$db->query("SELECT COUNT(*) FROM rooms WHERE status='Clean'")->fetchColumn();
$outOfOrder = (int)$db->query("SELECT COUNT(*) FROM rooms WHERE status='OutOfOrder'")->fetchColumn();
 

$monthly = $db->query(
    "SELECT DATE_FORMAT(processed_at,'%b') AS mo,
            DATE_FORMAT(processed_at,'%Y-%m') AS ym,
            SUM(base_currency_equivalent) AS total
     FROM payments
     WHERE processed_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY ym, mo
     ORDER BY ym ASC
     LIMIT 6"
)->fetchAll(PDO::FETCH_ASSOC);
 

$maxMonthly = max(array_column($monthly, 'total') ?: [1]);
 

$occByType = $db->query(
    "SELECT r.room_type,
            COUNT(*) AS total,
            SUM(CASE WHEN r.status='Occupied' THEN 1 ELSE 0 END) AS occ
     FROM rooms r
     GROUP BY r.room_type"
)->fetchAll(PDO::FETCH_ASSOC);
 

$arrivals = $db->query(
    "SELECT res.reservation_id, res.state, res.arrival_time,
            res.adults, res.children,
            CONCAT(g.first_name,' ',g.last_name) AS guest_name,
            g.vip_flag,
            ro.room_number, ro.room_type
     FROM reservations res
     JOIN guests g  ON g.guest_id  = res.guest_id
     JOIN rooms  ro ON ro.room_id  = res.room_id
     WHERE res.arrival_date = CURDATE()
       AND res.state NOT IN ('Cancelled','NoShow','CheckedOut','FolioClosed')
     ORDER BY res.arrival_time ASC
     LIMIT 10"
)->fetchAll(PDO::FETCH_ASSOC);

$checkedIn = $db->query(
    "SELECT res.reservation_id, res.guest_id,
            CONCAT(g.first_name,' ',g.last_name) AS guest_name,
            ro.room_number, f.folio_id,
            COALESCE(f.outstanding_balance,0) AS balance
     FROM reservations res
     JOIN guests g  ON g.guest_id = res.guest_id
     JOIN rooms  ro ON ro.room_id = res.room_id
     LEFT JOIN folios f ON f.reservation_id = res.reservation_id
     WHERE res.state = 'CheckedIn'
     ORDER BY res.arrival_date DESC
     LIMIT 5"
)->fetchAll(PDO::FETCH_ASSOC);
 

$transitions = [
    'Inquiry'   => 'Confirmed',
    'Confirmed' => 'CheckedIn',
    'CheckedIn' => 'CheckedOut',
];
?>
 
<div class="topbar">
  <div class="page-head">
    <div class="page-head-title">Dashboard</div>
    <div class="page-head-sub">Live property overview &mdash; <?= date('l, d M Y') ?></div>
  </div>
  <div><span class="badge-gold"><?= htmlspecialchars($role) ?></span></div>
</div>
 
<div class="main-content">
<style>
.kpi { background:var(--panel); border:1px solid var(--border); padding:18px 20px; min-height:110px; }
.kpi .lbl { color:var(--muted); font-size:10px; letter-spacing:.18em; text-transform:uppercase; margin-bottom:8px; }
.kpi .val { font-family:'Playfair Display',serif; font-size:46px; line-height:1; color:var(--text); }
.kpi .sub { font-size:11px; margin-top:8px; color:var(--muted); }
.sub.up   { color:var(--success); }
.sub.down { color:var(--danger); }
 
.panel    { background:var(--panel); border:1px solid var(--border); margin-top:16px; }
.panel-h  { border-bottom:1px solid var(--border); padding:14px 18px; display:flex; justify-content:space-between; align-items:center; }
.panel-t  { font-weight:500; color:var(--text); font-size:15px; }
.panel-s  { color:var(--muted); font-size:10px; letter-spacing:.18em; text-transform:uppercase; }
 
/* Revenue chart */
.rev-chart { padding:12px 18px 20px; display:flex; gap:14px; align-items:stretch; }
.rev-chart-y { display:flex; flex-direction:column; justify-content:space-between; min-height:200px; padding-bottom:28px; width:42px; flex-shrink:0; text-align:right; font-size:10px; letter-spacing:.06em; color:var(--muted); }
.rev-chart-plot-wrap { flex:1; min-width:0; position:relative; }
.rev-chart-grid { position:absolute; left:0; right:0; top:0; bottom:28px; display:flex; flex-direction:column; justify-content:space-between; pointer-events:none; }
.rev-chart-grid span { display:block; border-top:1px solid rgba(255,255,255,.06); height:0; }
.rev-chart-bars { position:absolute; left:0; right:0; top:0; bottom:28px; display:flex; align-items:flex-end; gap:8px; z-index:1; }
.rev-chart-col { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:flex-end; min-width:0; height:100%; }
.rev-chart-val { font-size:10px; font-weight:600; letter-spacing:.04em; color:var(--gold-muted); margin-bottom:6px; }
.rev-chart-bar-bg { width:100%; max-width:52px; height:100%; display:flex; align-items:flex-end; justify-content:center; }
.rev-chart-bar { width:100%; min-height:4px; border-radius:4px 4px 2px 2px; background:linear-gradient(180deg,rgba(201,168,76,.95),rgba(201,168,76,.35)); border:1px solid rgba(201,168,76,.45); box-shadow:0 4px 14px rgba(0,0,0,.35); }
.rev-chart-bar.is-dim { background:linear-gradient(180deg,rgba(90,90,110,.9),rgba(45,45,58,.5)); border-color:rgba(255,255,255,.08); box-shadow:none; }
.rev-chart-bar.is-peak { background:linear-gradient(180deg,#e8d5a0,rgba(201,168,76,.55)); border-color:rgba(232,213,160,.6); }
.rev-chart-month { margin-top:10px; font-size:10px; letter-spacing:.14em; text-transform:uppercase; color:var(--muted); }
.rev-chart-foot { padding:0 18px 14px; font-size:10px; letter-spacing:.12em; text-transform:uppercase; color:var(--muted); border-top:1px solid rgba(255,255,255,.04); margin:0 18px; padding-top:10px; }
.empty-chart { text-align:center; padding:40px; color:var(--muted); font-size:13px; font-style:italic; }
 
/* Occupancy bars */
.occ-wrap { padding:18px; }
.occ-row  { margin-bottom:14px; }
.occ-row:last-child { margin-bottom:0; }
.occ-meta { display:flex; justify-content:space-between; font-size:11px; color:var(--muted); margin-bottom:5px; }
.occ-track { height:6px; border-radius:999px; background:#232334; border:1px solid #2d2d40; overflow:hidden; }
.occ-fill  { height:100%; background:var(--gold); }
 
/* Arrivals table */
.arrivals td, .arrivals th { font-size:12px; }
.vip-star { color:var(--gold); margin-left:4px; }
 
/* Checked-in now */
.live-row { display:flex; justify-content:space-between; align-items:center; padding:10px 18px; border-bottom:1px solid var(--border); font-size:13px; }
.live-row:last-child { border-bottom:none; }
.live-name { color:var(--text); }
.live-room { color:var(--muted); font-size:11px; margin-top:2px; }
.live-bal  { color:var(--gold); font-size:12px; }
.btn-mini  {
  padding:4px 12px; font-size:10px; letter-spacing:1px; text-transform:uppercase;
  background:transparent; border:1px solid var(--border); color:var(--muted);
  cursor:pointer; transition:.2s; border-radius:2px; text-decoration:none;
  display:inline-block;
}
.btn-mini:hover { border-color:var(--gold); color:var(--gold); }
</style>
 
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div style="color:var(--muted);font-size:14px;">
      Welcome back, <span style="color:var(--text)"><?= htmlspecialchars($name) ?></span>
    </div>
  </div>
 

  <div class="row g-3">
    <div class="col-lg-3 col-md-6">
      <div class="kpi">
        <div class="lbl">Occupancy Rate</div>
        <div class="val"><?= $occupancy ?>%</div>
        <div class="sub"><?= $occupied ?> of <?= $totalRooms ?> rooms occupied</div>
      </div>
    </div>
    <div class="col-lg-3 col-md-6">
      <div class="kpi">
        <div class="lbl">Revenue Today</div>
        <div class="val"><?= $revToday >= 1000 ? round($revToday/1000).'K' : number_format($revToday,0) ?></div>
        <div class="sub <?= $revToday > 0 ? 'up' : '' ?>">
          EGP <?= number_format($revToday, 2) ?>
        </div>
      </div>
    </div>
    <div class="col-lg-3 col-md-6">
      <div class="kpi">
        <div class="lbl">Check-ins Today</div>
        <div class="val"><?= $checkinsToday ?></div>
        <div class="sub"><?= $pendingArrivals ?> pending arrivals</div>
      </div>
    </div>
    <div class="col-lg-3 col-md-6">
      <div class="kpi">
        <div class="lbl">Available Rooms</div>
        <div class="val"><?= $available ?></div>
        <div class="sub <?= $outOfOrder > 0 ? 'down' : '' ?>">
          <?= $outOfOrder > 0 ? "- $outOfOrder out of order" : 'All operational' ?>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3 mt-1">
 

    <div class="col-lg-8">
      <div class="panel">
        <div class="panel-h">
          <div class="panel-t">Monthly Revenue</div>
          <div class="panel-s">EGP — last 6 months</div>
        </div>
        <?php if (empty($monthly)): ?>
          <div class="empty-chart">No payment data yet — process payments to see revenue.</div>
        <?php else: ?>
        <?php
          $yMax = $maxMonthly;
          $yLabels = [
            number_format($yMax/1000,0).'k',
            number_format($yMax*0.75/1000,0).'k',
            number_format($yMax*0.5/1000,0).'k',
            number_format($yMax*0.25/1000,0).'k',
            '0'
          ];
          $peakIdx = array_search(max(array_column($monthly,'total')), array_column($monthly,'total'));
        ?>
        <div class="rev-chart">
          <div class="rev-chart-y">
            <?php foreach ($yLabels as $l): ?><span><?= $l ?></span><?php endforeach; ?>
          </div>
          <div class="rev-chart-plot-wrap">
            <div class="rev-chart-grid"><span></span><span></span><span></span><span></span><span></span></div>
            <div class="rev-chart-bars">
              <?php foreach ($monthly as $i => $m): ?>
              <?php
                $pct   = $yMax > 0 ? round(($m['total']/$yMax)*100) : 4;
                $cls   = $i === $peakIdx ? 'is-peak' : 'is-dim';
                $label = $m['total'] >= 1000 ? round($m['total']/1000).'k' : number_format($m['total'],0);
              ?>
              <div class="rev-chart-col">
                <div class="rev-chart-val"><?= $label ?></div>
                <div class="rev-chart-bar-bg">
                  <div class="rev-chart-bar <?= $cls ?>" style="height:<?= max($pct,4) ?>%"
                       title="<?= $m['mo'] ?> — EGP <?= number_format($m['total'],2) ?>"></div>
                </div>
                <div class="rev-chart-month"><?= $m['mo'] ?></div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <div class="rev-chart-foot">Scale: EGP thousands &middot; last 6 months of payments</div>
        <?php endif; ?>
      </div>
    </div>
 

    <div class="col-lg-4">
      <div class="panel">
        <div class="panel-h">
          <div class="panel-t">Occupancy by Type</div>
          <div class="panel-s">Live</div>
        </div>
        <div class="occ-wrap">
          <?php if (empty($occByType)): ?>
            <div style="color:var(--muted);font-size:13px;text-align:center;padding:20px;">No rooms configured.</div>
          <?php else: ?>
          <?php foreach ($occByType as $ot): ?>
          <?php $pct = $ot['total'] > 0 ? round(($ot['occ']/$ot['total'])*100) : 0; ?>
          <div class="occ-row">
            <div class="occ-meta">
              <span><?= $ot['room_type'] ?></span>
              <span><?= $pct ?>% (<?= $ot['occ'] ?>/<?= $ot['total'] ?>)</span>
            </div>
            <div class="occ-track">
              <div class="occ-fill" style="width:<?= $pct ?>%"></div>
            </div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
 

  <div class="panel mt-3">
    <div class="panel-h">
      <div class="panel-t">Today's Arrivals</div>
      <a href="index.php?module=reservations&action=index&arrival_date=<?= date('Y-m-d') ?>" class="panel-s">
        View all reservations →
      </a>
    </div>
    <div class="table-responsive">
      <?php if (empty($arrivals)): ?>
        <div style="padding:28px;text-align:center;color:var(--muted);font-size:13px;font-style:italic;">
          No arrivals scheduled for today.
        </div>
      <?php else: ?>
      <table class="table table-hover arrivals mb-0">
        <thead>
          <tr>
            <th>Guest</th>
            <th>Room</th>
            <th>Type</th>
            <th>ETA</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($arrivals as $a): ?>
          <tr>
            <td>
              <?= htmlspecialchars($a['guest_name']) ?>
              <?php if ($a['vip_flag']): ?>
                <span class="vip-star" title="VIP">⭐</span>
              <?php endif; ?>
            </td>
            <td><?= $a['room_number'] ?></td>
            <td><?= $a['room_type'] ?></td>
            <td><?= $a['arrival_time'] ? substr($a['arrival_time'],0,5) : '—' ?></td>
            <td>
              <span class="state-badge state-<?= $a['state'] ?>"><?= $a['state'] ?></span>
            </td>
            <td>
              <?php if (isset($transitions[$a['state']])): ?>
              <?php $next = $transitions[$a['state']]; ?>
              <?php $actionMap = ['Confirmed'=>'checkin','CheckedIn'=>'checkout']; ?>
              <?php $act = $actionMap[$a['state']] ?? ''; ?>
              <?php if ($act): ?>
              <a href="index.php?module=reservations&action=<?= $act ?>&id=<?= $a['reservation_id'] ?>"
                 class="btn btn-sm btn-outline-primary"
                 onclick="return confirm('<?= $next ?> reservation #<?= $a['reservation_id'] ?>?')">
                Set <?= $next ?>
              </a>
              <?php endif; ?>
              <?php else: ?>
              <span style="color:var(--muted);font-size:11px;"><?= $a['state'] ?></span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>
 

  <?php if (!empty($checkedIn)): ?>
  <div class="panel mt-3">
    <div class="panel-h">
      <div class="panel-t">Currently Checked-in</div>
      <a href="index.php?module=billing&action=dashboard" class="panel-s">Open Billing Dashboard →</a>
    </div>
    <?php foreach ($checkedIn as $ci): ?>
    <div class="live-row">
      <div>
        <div class="live-name"><?= htmlspecialchars($ci['guest_name']) ?></div>
        <div class="live-room">Room <?= $ci['room_number'] ?> &middot; Res #<?= $ci['reservation_id'] ?></div>
      </div>
      <div style="display:flex;align-items:center;gap:12px;">
        <div class="live-bal">
          <?= $ci['folio_id'] ? 'EGP '.number_format($ci['balance'],2) : 'No folio' ?>
        </div>
        <?php if ($ci['folio_id']): ?>
        <a href="index.php?module=billing&action=folio&id=<?= $ci['reservation_id'] ?>" class="btn-mini">
          View Folio
        </a>
        <?php else: ?>
        <a href="index.php?module=billing&action=dashboard" class="btn-mini">
          Create Folio
        </a>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
 
</div>
 
<?php require_once __DIR__ . '/../layout/footer.php'; ?>