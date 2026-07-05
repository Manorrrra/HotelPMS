<?php
require_once __DIR__ . '/../../../middleware/auth.php';
requireAuth();
require_once __DIR__ . '/../../Controllers/ConsolidatedFolioController.php';

$pageTitle = 'Folio — Lumière PMS';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';

$db = Database::getInstance()->getConnection();
$reservation_id = intval($_GET['id'] ?? 0);

if ($reservation_id === 0) {
    die(json_encode(['success' => false, 'error' => 'reservation_id is required']));
}

$stmt = $db->prepare(
    "SELECT f.folio_id, f.guest_id, g.first_name, g.last_name, g.email
     FROM folios f
     JOIN guests g ON f.guest_id = g.guest_id
     WHERE f.reservation_id = ?"
);
$stmt->execute([$reservation_id]);
$folioData = $stmt->fetch(PDO::FETCH_ASSOC);

$items      = [];
$grand_total = 0;

if ($folioData) {
    $stmt = $db->prepare(
        "SELECT line_id, folio_id, description, quantity, unit_rate, total, item_type, posted_at
         FROM folio_items
         WHERE folio_id = ? AND is_voided = 0
         ORDER BY posted_at"
    );
    $stmt->execute([$folioData['folio_id']]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $grand_total = array_sum(array_column($items, 'total'));
}
?>

<style>
  .folio-header {
    border-bottom: 1px solid var(--gold);
    padding-bottom: 24px;
    margin-bottom: 36px;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
  }
  .folio-hotel-name {
    font-family: 'Playfair Display', serif;
    font-size: 28px;
    color: var(--gold);
    letter-spacing: 3px;
    text-transform: uppercase;
  }
  .folio-hotel-name span {
    display: block;
    font-family: 'Montserrat', sans-serif;
    font-size: 11px;
    letter-spacing: 6px;
    color: var(--muted);
    margin-top: 4px;
  }
  .invoice-meta { text-align: right; font-size: 13px; color: var(--muted); }
  .invoice-meta strong { color: var(--gold); display: block; font-size: 18px; margin-bottom: 4px; }

  .guest-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px 24px;
    margin-bottom: 32px;
    font-size: 13px;
    color: var(--text);
  }
  .guest-info span { color: var(--muted); margin-right: 6px; }

  .section-title {
    font-family: 'Playfair Display', serif;
    font-size: 13px;
    letter-spacing: 4px;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 16px;
  }

  .folio-table { width: 100%; border-collapse: collapse; margin-bottom: 0; }
  .folio-table thead tr { border-bottom: 1px solid var(--gold); }
  .folio-table th {
    font-family: 'Montserrat', sans-serif;
    font-weight: 600;
    font-size: 11px;
    letter-spacing: 3px;
    text-transform: uppercase;
    color: var(--gold);
    padding: 12px 16px;
    text-align: left;
  }
  .folio-table td {
    padding: 14px 16px;
    font-size: 14px;
    color: var(--text);
    border-bottom: 1px solid var(--border);
  }
  .folio-table tbody tr:hover { background: var(--panel-raised); }
  .no-charges {
    text-align: center;
    color: var(--muted);
    font-style: italic;
    padding: 40px;
    font-size: 14px;
  }

  .total-row td {
    border-top: 1px solid var(--gold);
    border-bottom: none;
    padding-top: 18px;
    font-weight: 700;
    font-size: 15px;
    color: var(--gold);
    letter-spacing: 1px;
  }

  .folio-actions {
    margin-top: 32px;
    display: flex;
    gap: 12px;
  }
  .btn-folio-print {
    display: inline-block;
    padding: 14px 36px;
    background: linear-gradient(135deg, #c9a84c, #e8d48b, #c9a84c);
    color: #0a0a0a;
    font-family: 'Montserrat', sans-serif;
    font-weight: 700;
    font-size: 12px;
    letter-spacing: 3px;
    text-transform: uppercase;
    text-decoration: none;
    border: none;
    cursor: pointer;
    transition: opacity 0.2s;
    border-radius: 2px;
  }
  .btn-folio-print:hover { opacity: 0.85; color: #0a0a0a; }

  .folio-footer {
    margin-top: 48px;
    border-top: 1px solid var(--border);
    padding-top: 20px;
    font-size: 11px;
    color: var(--muted);
    letter-spacing: 2px;
    text-align: center;
    text-transform: uppercase;
  }

  .empty-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--muted);
  }
  .empty-state h2 { font-family: 'Playfair Display', serif; color: var(--gold); margin-bottom: 12px; }

  .folio-msg { padding: 12px 16px; border-radius: 4px; margin-top: 16px; font-size: 13px; display:none; }
  .folio-msg-success { background: #1a2e1a; border: 1px solid #4a7a4a; color: #90ee90; }
  .folio-msg-error   { background: #2e1a1a; border: 1px solid #7a4a4a; color: #ff6b6b; }
</style>

<div class="main-content">
  <div class="topbar" style="margin-left:0; margin-bottom:24px; border-radius:4px;">
    <div class="page-head">
      <div class="page-head-title">
        <i class="bi bi-file-text me-2"></i> Folio — Reservation #<?= $reservation_id ?>
      </div>
      <div class="page-head-sub">
        <a href="index.php?module=billing&action=dashboard" style="color:var(--muted);text-decoration:none;">
          <i class="bi bi-arrow-left me-1"></i> Back to Billing Dashboard
        </a>
      </div>
    </div>
  </div>

  <div style="max-width:900px;">

    <!-- Header -->
    <div class="folio-header">
      <div>
        <div class="folio-hotel-name">Hotel PMS <span>Property Management System</span></div>
      </div>
      <div class="invoice-meta">
        <strong>Reservation #<?= $reservation_id ?></strong>
        Date: <?= date('Y-m-d') ?>
      </div>
    </div>

    <?php if (!$folioData): ?>
    <div class="empty-state">
      <h2>No Folio Found</h2>
      <p>No folio exists for this reservation yet.</p>
      <button class="btn-folio-print" onclick="generateFolio()" style="margin-top:20px;">Generate Folio Now</button>
      <div id="genMessage" class="folio-msg"></div>
    </div>

    <?php else: ?>

    <div class="guest-info">
      <div><span>Guest:</span><?= htmlspecialchars($folioData['first_name'] . ' ' . $folioData['last_name']) ?></div>
      <div><span>Folio ID:</span>#<?= $folioData['folio_id'] ?></div>
      <div><span>Email:</span><?= htmlspecialchars($folioData['email']) ?></div>
      <div><span>Reservation:</span>#<?= $reservation_id ?></div>
    </div>

    <p class="section-title">Folio Charges</p>

    <table class="folio-table">
      <thead>
        <tr>
          <th>Description</th>
          <th>Type</th>
          <th>Qty</th>
          <th>Unit Rate</th>
          <th>Total</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($items)): ?>
          <tr><td colspan="6" class="no-charges">No charges found — generate the folio first.</td></tr>
        <?php else: ?>
          <?php foreach ($items as $item): ?>
          <tr>
            <td><?= htmlspecialchars($item['description']) ?></td>
            <td><?= htmlspecialchars($item['item_type']) ?></td>
            <td><?= intval($item['quantity']) ?></td>
            <td>EGP <?= number_format($item['unit_rate'], 2) ?></td>
            <td>EGP <?= number_format($item['total'], 2) ?></td>
            <td><?= $item['posted_at'] ?></td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
      <?php if (!empty($items)): ?>
      <tfoot>
        <tr class="total-row">
          <td colspan="4" style="text-align:right; padding-right:24px;">GRAND TOTAL</td>
          <td colspan="2">EGP <?= number_format($grand_total, 2) ?></td>
        </tr>
      </tfoot>
      <?php endif; ?>
    </table>

    <div class="folio-actions">
      <button class="btn-folio-print" onclick="generateFolio()">Re-generate Folio</button>
      <a href="index.php?module=billing&action=invoice&id=<?= $reservation_id ?>"
         target="_blank"
         class="btn-folio-print">
        Print Invoice PDF
      </a>
    </div>
    <div id="genMessage" class="folio-msg"></div>

    <?php endif; ?>

    <div class="folio-footer">Hotel PMS &mdash; Confidential Guest Document</div>
  </div>
</div>

<script>
function generateFolio() {
  const msg = document.getElementById('genMessage');
  msg.style.display = 'none';

  const formData = new FormData();
  formData.append('reservation_id', <?= $reservation_id ?>);

  fetch('index.php?module=billing&action=folio', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      msg.style.display = 'block';
      if (data.success) {
        msg.className = 'folio-msg folio-msg-success';
        msg.textContent = 'Folio generated! Grand Total: EGP ' + parseFloat(data.grand_total).toFixed(2);
        setTimeout(() => location.reload(), 1500);
      } else {
        msg.className = 'folio-msg folio-msg-error';
        msg.textContent = data.error || 'Error generating folio';
      }
    })
    .catch(err => {
      msg.style.display = 'block';
      msg.className = 'folio-msg folio-msg-error';
      msg.textContent = 'Error: ' + err.message;
    });
}
</script>
