
<?php
$db = Database::getInstance()->getConnection();
 

$rev = $db->query("
    SELECT COALESCE(SUM(base_currency_equivalent),0) AS total
    FROM payments
    WHERE MONTH(processed_at) = MONTH(CURDATE())
      AND YEAR(processed_at)  = YEAR(CURDATE())
")->fetchColumn();
 

$daily = $db->query("
    SELECT DATE(processed_at) AS day, SUM(base_currency_equivalent) AS total
    FROM payments
    WHERE processed_at >= CURDATE() - INTERVAL 7 DAY
    GROUP BY DATE(processed_at)
    ORDER BY day ASC
")->fetchAll(PDO::FETCH_ASSOC);
 

$adr = $db->query("
    SELECT COALESCE(AVG(fi.total),0) AS adr
    FROM folio_items fi
    WHERE fi.item_type = 'RoomRate'
      AND MONTH(fi.posted_at) = MONTH(CURDATE())
")->fetchColumn();
 

$totalRooms = $db->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$occupied   = $db->query("SELECT COUNT(*) FROM rooms WHERE status = 'Occupied'")->fetchColumn();
$occupancy  = $totalRooms > 0 ? round(($occupied / $totalRooms) * 100, 1) : 0;
 

$roomStatus = $db->query("
    SELECT status, COUNT(*) AS cnt FROM rooms GROUP BY status
")->fetchAll(PDO::FETCH_ASSOC);
 

$tiers = $db->query("
    SELECT loyalty_tier, COUNT(*) AS cnt FROM guests
    WHERE is_anonymised = 0
    GROUP BY loyalty_tier
")->fetchAll(PDO::FETCH_ASSOC);
 

$topGuests = $db->query("
    SELECT first_name, last_name, loyalty_tier, ltv, total_nights, visit_count
    FROM guests
    WHERE is_anonymised = 0
    ORDER BY ltv DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
 

$openFolios = $db->query("
    SELECT f.folio_id, g.first_name, g.last_name,
           f.outstanding_balance, f.created_at,
           ro.room_number
    FROM folios f
    JOIN guests g ON f.guest_id = g.guest_id
    JOIN reservations r ON f.reservation_id = r.reservation_id
    JOIN rooms ro ON r.room_id = ro.room_id
    WHERE f.status = 'Open'
    ORDER BY f.outstanding_balance DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

$todayPayments = $db->query("
    SELECT p.payment_id, g.first_name, g.last_name,
           p.base_currency_equivalent, p.currency, p.payment_method, p.processed_at
    FROM payments p
    JOIN folios f ON p.folio_id = f.folio_id
    JOIN guests g ON f.guest_id = g.guest_id
    WHERE DATE(p.processed_at) = CURDATE()
    ORDER BY p.processed_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
 

$auditHistory = $db->query("
    SELECT DATE(posted_at) AS audit_date,
           COUNT(*) AS charges,
           SUM(total) AS revenue
    FROM folio_items
    WHERE item_type = 'RoomRate'
    GROUP BY DATE(posted_at)
    ORDER BY audit_date DESC
    LIMIT 7
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reports — Hotel PMS</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=Raleway:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
:root {
  --bg:      #080808;
  --panel:   #0f0f0f;
  --panel2:  #141414;
  --border:  #222;
  --gold:    #c9a84c;
  --gold2:   #e8d48b;
  --text:    #e2d5b0;
  --muted:   #6b6045;
  --green:   #4a7a4a;
  --red:     #7a3030;
}
* { margin:0; padding:0; box-sizing:border-box; }
body {
  background: var(--bg);
  color: var(--text);
  font-family: 'Raleway', sans-serif;
  min-height: 100vh;
  padding: 36px 28px;
}
.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  margin-bottom: 36px;
  padding-bottom: 20px;
  border-bottom: 1px solid var(--border);
}
.page-title {
  font-family: 'Cormorant Garamond', serif;
  font-size: 34px;
  color: var(--gold);
  letter-spacing: 2px;
}
.page-title span {
  display: block;
  font-family: 'Raleway', sans-serif;
  font-size: 11px;
  color: var(--muted);
  letter-spacing: 4px;
  text-transform: uppercase;
  margin-top: 4px;
}
.back-link {
  color: var(--muted);
  text-decoration: none;
  font-size: 12px;
  letter-spacing: 2px;
  text-transform: uppercase;
  transition: color .2s;
}
.back-link:hover { color: var(--gold); }
 
/* ── Tabs ── */
.tabs {
  display: flex;
  gap: 4px;
  margin-bottom: 28px;
  border-bottom: 1px solid var(--border);
  padding-bottom: 0;
}
.tab {
  padding: 10px 20px;
  font-size: 11px;
  letter-spacing: 2px;
  text-transform: uppercase;
  color: var(--muted);
  cursor: pointer;
  border-bottom: 2px solid transparent;
  margin-bottom: -1px;
  transition: all .2s;
  background: none;
  border-top: none;
  border-left: none;
  border-right: none;
  font-family: 'Raleway', sans-serif;
}
.tab:hover { color: var(--gold2); }
.tab.active { color: var(--gold); border-bottom-color: var(--gold); }
 
/* ── Tab panels ── */
.tab-panel { display: none; }
.tab-panel.active { display: block; }
 
/* ── KPI cards ── */
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 16px;
  margin-bottom: 28px;
}
.kpi {
  background: var(--panel);
  border: 1px solid var(--border);
  padding: 22px 20px;
  border-radius: 4px;
  position: relative;
  overflow: hidden;
}
.kpi::before {
  content: '';
  position: absolute;
  top: 0; left: 0;
  width: 3px; height: 100%;
  background: var(--gold);
}
.kpi-label {
  font-size: 10px;
  letter-spacing: 3px;
  text-transform: uppercase;
  color: var(--muted);
  margin-bottom: 10px;
}
.kpi-value {
  font-family: 'Cormorant Garamond', serif;
  font-size: 32px;
  color: var(--gold);
  line-height: 1;
}
.kpi-sub {
  font-size: 11px;
  color: var(--muted);
  margin-top: 6px;
}
 
/* ── Section title ── */
.section-title {
  font-family: 'Cormorant Garamond', serif;
  font-size: 18px;
  color: var(--gold);
  letter-spacing: 2px;
  margin-bottom: 16px;
  padding-bottom: 8px;
  border-bottom: 1px solid var(--border);
}
 

.chart-wrap {
  background: var(--panel);
  border: 1px solid var(--border);
  padding: 24px;
  border-radius: 4px;
  margin-bottom: 24px;
}
.bar-chart {
  display: flex;
  align-items: flex-end;
  gap: 10px;
  height: 140px;
  margin-top: 12px;
}
.bar-col {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  height: 100%;
  justify-content: flex-end;
  gap: 6px;
}
.bar {
  width: 100%;
  background: linear-gradient(to top, var(--gold), var(--gold2));
  border-radius: 2px 2px 0 0;
  min-height: 4px;
  transition: opacity .2s;
}
.bar:hover { opacity: .8; }
.bar-label {
  font-size: 10px;
  color: var(--muted);
  white-space: nowrap;
}
.bar-val {
  font-size: 10px;
  color: var(--gold2);
}
 

.donut-wrap {
  display: flex;
  align-items: center;
  gap: 28px;
  flex-wrap: wrap;
}
.donut-legend { flex: 1; min-width: 160px; }
.legend-item {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 8px;
  font-size: 12px;
  color: var(--text);
}
.legend-dot {
  width: 10px; height: 10px;
  border-radius: 50%;
  flex-shrink: 0;
}
 

.report-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}
.report-table th {
  text-align: left;
  padding: 10px 14px;
  font-size: 10px;
  letter-spacing: 2px;
  text-transform: uppercase;
  color: var(--gold);
  border-bottom: 1px solid var(--border);
  font-weight: 600;
}
.report-table td {
  padding: 12px 14px;
  border-bottom: 1px solid #111;
  color: var(--text);
}
.report-table tr:hover td { background: var(--panel2); }
.report-table tr:last-child td { border-bottom: none; }
 
.badge {
  display: inline-block;
  padding: 2px 10px;
  border-radius: 20px;
  font-size: 10px;
  letter-spacing: 1px;
  font-weight: 600;
}
.badge-bronze   { background: #3a2a10; color: #cd7f32; }
.badge-silver   { background: #1a1a2a; color: #aaa; }
.badge-gold     { background: #2a2010; color: var(--gold); }
.badge-platinum { background: #1a2a2a; color: #b0d0d0; }
.badge-open     { background: #1a2e1a; color: #90ee90; }
.badge-closed   { background: #2e1a1a; color: #ff9090; }
 
.two-col {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
  margin-bottom: 24px;
}
@media(max-width:700px){ .two-col { grid-template-columns: 1fr; } }
 
.panel-box {
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: 4px;
  padding: 20px;
}
 
.occupancy-bar-wrap {
  margin: 10px 0;
}
.occupancy-track {
  height: 10px;
  background: var(--border);
  border-radius: 5px;
  overflow: hidden;
  margin-bottom: 6px;
}
.occupancy-fill {
  height: 100%;
  background: linear-gradient(to right, var(--gold), var(--gold2));
  border-radius: 5px;
  transition: width .6s ease;
}
.occ-label {
  display: flex;
  justify-content: space-between;
  font-size: 11px;
  color: var(--muted);
}
 
.empty-state {
  text-align: center;
  padding: 32px;
  color: var(--muted);
  font-size: 13px;
  font-style: italic;
}
</style>
</head>
<body>
 
<div class="page-header">
  <div>
    <div class="page-title">
      Reports
      <span>Hotel Performance Analytics</span>
    </div>
  </div>
  <a href="index.php?module=billing&action=dashboard" class="back-link">
    <i class="bi bi-arrow-left"></i> Back to Billing
  </a>
</div>
 
<!-- Tabs -->
<div class="tabs">
  <button class="tab active" onclick="showTab('revenue')"><i class="bi bi-cash-stack"></i> Revenue</button>
  <button class="tab" onclick="showTab('occupancy')"><i class="bi bi-building"></i> Occupancy</button>
  <button class="tab" onclick="showTab('guests')"><i class="bi bi-people"></i> Guests</button>
  <button class="tab" onclick="showTab('billing')"><i class="bi bi-receipt"></i> Billing</button>
</div>
 

<div id="tab-revenue" class="tab-panel active">
 
  <div class="kpi-grid">
    <div class="kpi">
      <div class="kpi-label">Revenue This Month</div>
      <div class="kpi-value">EGP <?= number_format($rev, 0) ?></div>
      <div class="kpi-sub">Total collected payments</div>
    </div>
    <div class="kpi">
      <div class="kpi-label">Avg Daily Rate</div>
      <div class="kpi-value">EGP <?= number_format($adr, 0) ?></div>
      <div class="kpi-sub">Per room this month</div>
    </div>
    <div class="kpi">
      <div class="kpi-label">Payments Today</div>
      <div class="kpi-value"><?= count($todayPayments) ?></div>
      <div class="kpi-sub">Transactions processed</div>
    </div>
    <div class="kpi">
      <div class="kpi-label">Open Folios</div>
      <div class="kpi-value"><?= count($openFolios) ?></div>
      <div class="kpi-sub">Pending settlement</div>
    </div>
  </div>
 

  <div class="chart-wrap">
    <div class="section-title">Revenue — Last 7 Days</div>
    <?php
      $maxRev = max(array_column($daily, 'total') ?: [1]);
      
      $days = [];
      for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days"));
        $days[$d] = 0;
      }
      foreach ($daily as $r) $days[$r['day']] = floatval($r['total']);
    ?>
    <div class="bar-chart">
      <?php foreach ($days as $day => $amount): ?>
      <div class="bar-col">
        <div class="bar-val"><?= $amount > 0 ? number_format($amount/1000, 1).'k' : '' ?></div>
        <div class="bar" style="height:<?= $maxRev > 0 ? round(($amount/$maxRev)*100) : 4 ?>%"></div>
        <div class="bar-label"><?= date('D', strtotime($day)) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
 
 
  <div class="section-title">Night Audit History</div>
  <div class="panel-box">
    <?php if (empty($auditHistory)): ?>
      <div class="empty-state">No audit data yet — run the Night Audit first.</div>
    <?php else: ?>
    <table class="report-table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Charges Posted</th>
          <th>Revenue (EGP)</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($auditHistory as $a): ?>
        <tr>
          <td><?= $a['audit_date'] ?></td>
          <td><?= $a['charges'] ?></td>
          <td>EGP <?= number_format($a['revenue'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>
 

<div id="tab-occupancy" class="tab-panel">
 
  <div class="kpi-grid">
    <div class="kpi">
      <div class="kpi-label">Occupancy Rate</div>
      <div class="kpi-value"><?= $occupancy ?>%</div>
      <div class="kpi-sub"><?= $occupied ?> of <?= $totalRooms ?> rooms occupied</div>
    </div>
    <div class="kpi">
      <div class="kpi-label">Total Rooms</div>
      <div class="kpi-value"><?= $totalRooms ?></div>
      <div class="kpi-sub">In inventory</div>
    </div>
    <div class="kpi">
      <div class="kpi-label">Available</div>
      <div class="kpi-value"><?= $totalRooms - $occupied ?></div>
      <div class="kpi-sub">Ready to book</div>
    </div>
  </div>
 
  
  <div class="panel-box" style="margin-bottom:24px;">
    <div class="section-title">Occupancy Rate</div>
    <div class="occupancy-bar-wrap">
      <div class="occupancy-track">
        <div class="occupancy-fill" style="width:<?= $occupancy ?>%"></div>
      </div>
      <div class="occ-label">
        <span>0%</span>
        <span style="color:var(--gold); font-weight:600"><?= $occupancy ?>% Occupied</span>
        <span>100%</span>
      </div>
    </div>
  </div>
 
 
  <div class="section-title">Room Status Breakdown</div>
  <div class="panel-box">
    <?php
    $statusColors = [
      'Clean'      => '#4a7a4a',
      'Occupied'   => '#c9a84c',
      'Dirty'      => '#7a4a4a',
      'InCleaning' => '#4a5a7a',
      'Inspecting' => '#7a6a3a',
      'Ready'      => '#3a7a5a',
      'OutOfOrder' => '#5a3030',
    ];
    ?>
    <table class="report-table">
      <thead>
        <tr>
          <th>Status</th>
          <th>Count</th>
          <th>Percentage</th>
          <th>Visual</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($roomStatus as $s): ?>
        <?php $pct = $totalRooms > 0 ? round(($s['cnt']/$totalRooms)*100,1) : 0; ?>
        <tr>
          <td>
            <span style="display:inline-flex;align-items:center;gap:8px;">
              <span style="width:8px;height:8px;border-radius:50%;background:<?= $statusColors[$s['status']] ?? '#555' ?>;display:inline-block;"></span>
              <?= $s['status'] ?>
            </span>
          </td>
          <td><?= $s['cnt'] ?></td>
          <td><?= $pct ?>%</td>
          <td style="width:120px">
            <div class="occupancy-track" style="margin:0">
              <div class="occupancy-fill" style="width:<?= $pct ?>%;background:<?= $statusColors[$s['status']] ?? '#555' ?>"></div>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
 

<div id="tab-guests" class="tab-panel">
 
  <div class="two-col">
    <!-- Tier breakdown -->
    <div class="panel-box">
      <div class="section-title">Loyalty Tier Distribution</div>
      <?php
        $tierColors = [
          'Bronze'   => '#cd7f32',
          'Silver'   => '#aaaaaa',
          'Gold'     => '#c9a84c',
          'Platinum' => '#b0d0d0',
        ];
        $totalGuests = array_sum(array_column($tiers, 'cnt')) ?: 1;
      ?>
      <?php foreach ($tiers as $t): ?>
      <?php $pct = round(($t['cnt']/$totalGuests)*100,1); ?>
      <div style="margin-bottom:14px;">
        <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
          <span style="font-size:12px;color:<?= $tierColors[$t['loyalty_tier']] ?? '#aaa' ?>"><?= $t['loyalty_tier'] ?></span>
          <span style="font-size:12px;color:var(--muted)"><?= $t['cnt'] ?> guests (<?= $pct ?>%)</span>
        </div>
        <div class="occupancy-track">
          <div class="occupancy-fill" style="width:<?= $pct ?>%;background:<?= $tierColors[$t['loyalty_tier']] ?? '#aaa' ?>"></div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (empty($tiers)): ?>
        <div class="empty-state">No guest data available.</div>
      <?php endif; ?>
    </div>
 
    
    <div style="display:flex;flex-direction:column;gap:16px;">
      <div class="kpi">
        <div class="kpi-label">Total Guests</div>
        <div class="kpi-value"><?= $totalGuests ?></div>
        <div class="kpi-sub">Active profiles</div>
      </div>
      <div class="kpi">
        <div class="kpi-label">VIP Guests</div>
        <div class="kpi-value">
          <?= $db->query("SELECT COUNT(*) FROM guests WHERE vip_flag=1 AND is_anonymised=0")->fetchColumn() ?>
        </div>
        <div class="kpi-sub">High LTV guests</div>
      </div>
    </div>
  </div>
 
  
  <div class="section-title">Top 5 Guests by Lifetime Value</div>
  <div class="panel-box">
    <?php if (empty($topGuests)): ?>
      <div class="empty-state">No guest data available.</div>
    <?php else: ?>
    <table class="report-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Guest</th>
          <th>Tier</th>
          <th>LTV (EGP)</th>
          <th>Nights</th>
          <th>Visits</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($topGuests as $i => $g): ?>
        <tr>
          <td style="color:var(--muted)"><?= $i+1 ?></td>
          <td><?= htmlspecialchars($g['first_name'] . ' ' . $g['last_name']) ?></td>
          <td>
            <span class="badge badge-<?= strtolower($g['loyalty_tier']) ?>">
              <?= $g['loyalty_tier'] ?>
            </span>
          </td>
          <td style="color:var(--gold)">EGP <?= number_format($g['ltv'], 2) ?></td>
          <td><?= $g['total_nights'] ?></td>
          <td><?= $g['visit_count'] ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>
 

<div id="tab-billing" class="tab-panel">
 
  <!-- Open folios -->
  <div class="section-title">Open Folios</div>
  <div class="panel-box" style="margin-bottom:24px;">
    <?php if (empty($openFolios)): ?>
      <div class="empty-state">No open folios — all settled.</div>
    <?php else: ?>
    <table class="report-table">
      <thead>
        <tr>
          <th>Folio</th>
          <th>Guest</th>
          <th>Room</th>
          <th>Outstanding (EGP)</th>
          <th>Created</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($openFolios as $f): ?>
        <tr>
          <td>#<?= $f['folio_id'] ?></td>
          <td><?= htmlspecialchars($f['first_name'] . ' ' . $f['last_name']) ?></td>
          <td><?= $f['room_number'] ?></td>
          <td style="color:var(--gold)">EGP <?= number_format($f['outstanding_balance'], 2) ?></td>
          <td style="color:var(--muted);font-size:12px"><?= date('Y-m-d', strtotime($f['created_at'])) ?></td>
          <td>
            <a href="index.php?module=billing&action=folio&id=<?= $f['folio_id'] ?>"
               style="color:var(--gold);font-size:11px;text-decoration:none;letter-spacing:1px;text-transform:uppercase;">
              View →
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
 
  
  <div class="section-title">Payments Today</div>
  <div class="panel-box">
    <?php if (empty($todayPayments)): ?>
      <div class="empty-state">No payments processed today.</div>
    <?php else: ?>
    <table class="report-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Guest</th>
          <th>Amount (EGP)</th>
          <th>Currency</th>
          <th>Method</th>
          <th>Time</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($todayPayments as $p): ?>
        <tr>
          <td style="color:var(--muted)"><?= $p['payment_id'] ?></td>
          <td><?= htmlspecialchars($p['first_name'] . ' ' . $p['last_name']) ?></td>
          <td style="color:var(--gold)">EGP <?= number_format($p['base_currency_equivalent'], 2) ?></td>
          <td><?= $p['currency'] ?></td>
          <td><?= $p['payment_method'] ?></td>
          <td style="color:var(--muted);font-size:12px"><?= date('H:i', strtotime($p['processed_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>
 
<script>
function showTab(name) {
  document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  document.getElementById('tab-' + name).classList.add('active');
  event.target.classList.add('active');
}
</script>
</body>
</html>
 