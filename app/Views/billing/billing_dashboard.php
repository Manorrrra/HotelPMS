<?php
require_once __DIR__ . '/../../../middleware/auth.php';
requireAuth();
$pageTitle = 'Billing Dashboard — Lumière PMS';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';

$db = Database::getInstance()->getConnection();

$stmt = $db->query(
    "SELECT r.reservation_id, r.guest_id, r.room_id, g.first_name, g.last_name, g.email, r.credit_limit,
            ro.room_number, f.folio_id
     FROM reservations r
     JOIN guests g ON r.guest_id = g.guest_id
     JOIN rooms ro ON r.room_id = ro.room_id
     LEFT JOIN folios f ON r.reservation_id = f.reservation_id
     WHERE r.state = 'CheckedIn'
     ORDER BY r.arrival_date DESC"
);
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
  .billing-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 24px; }
  .billing-card { background: var(--panel); border: 1px solid var(--border); padding: 24px; border-radius: 4px; }
  .billing-card-title {
    font-family: 'Playfair Display', serif;
    font-size: 16px; color: var(--gold);
    margin-bottom: 16px; letter-spacing: 1px;
    border-bottom: 1px solid var(--border); padding-bottom: 12px;
  }
  .reservation-info { font-size: 13px; line-height: 1.8; margin-bottom: 16px; color: var(--text); }
  .reservation-info strong { color: var(--gold); }
  .action-buttons { display: flex; flex-direction: column; gap: 8px; }

  .btn-billing {
    padding: 10px 16px;
    background: linear-gradient(135deg, #c9a84c, #e8d48b, #c9a84c);
    color: #0a0a0a;
    font-family: 'Montserrat', sans-serif;
    font-weight: 700; font-size: 11px;
    letter-spacing: 1px; text-transform: uppercase;
    border: none; cursor: pointer;
    transition: opacity 0.2s; border-radius: 2px;
    width: 100%; text-align: center;
  }
  .btn-billing:hover { opacity: 0.85; }
  .btn-billing-outline {
    padding: 10px 16px;
    background: transparent;
    color: var(--gold);
    border: 1px solid var(--gold);
    font-family: 'Montserrat', sans-serif;
    font-weight: 700; font-size: 11px;
    letter-spacing: 1px; text-transform: uppercase;
    cursor: pointer; transition: all 0.2s; border-radius: 2px;
    width: 100%; text-align: center; text-decoration: none;
    display: block;
  }
  .btn-billing-outline:hover { background: var(--gold); color: #0a0a0a; }

  .billing-modal {
    position: fixed; top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.85);
    z-index: 2000;
    align-items: center; justify-content: center;
    display: none;
  }
  .billing-modal.active { display: flex !important; }
  .billing-modal-content {
    background: var(--panel);
    border: 1px solid var(--gold);
    padding: 32px;
    border-radius: 4px;
    width: 100%; max-width: 480px;
    position: relative;
    max-height: 90vh;
    overflow-y: auto;
  }
  .billing-modal-title {
    font-family: 'Playfair Display', serif;
    font-size: 20px; color: var(--gold);
    margin-bottom: 24px; letter-spacing: 1px;
  }
  .close-btn {
    position: absolute; top: 16px; right: 16px;
    background: none; border: none;
    color: var(--muted); font-size: 24px;
    cursor: pointer; line-height: 1;
  }
  .close-btn:hover { color: var(--gold); }

  .form-group { margin-bottom: 16px; }
  .form-group label {
    display: block; font-size: 11px;
    letter-spacing: 2px; text-transform: uppercase;
    color: var(--muted); margin-bottom: 6px;
  }
  .form-group input,
  .form-group select {
    width: 100%; padding: 10px 12px;
    background: var(--bg); border: 1px solid var(--border);
    color: var(--text); font-family: 'Montserrat', sans-serif;
    font-size: 13px; border-radius: 2px;
  }
  .form-group input:focus,
  .form-group select:focus {
    outline: none; border-color: var(--gold);
  }

  .msg-box { padding: 12px 16px; border-radius: 4px; margin-bottom: 16px; font-size: 13px; }
  .msg-success { background: #1a2e1a; border: 1px solid #4a7a4a; color: #90ee90; }
  .msg-error   { background: #2e1a1a; border: 1px solid #7a4a4a; color: #ff6b6b; }

  .folio-summary {
    background: var(--bg); border: 1px solid var(--border);
    padding: 16px; border-radius: 2px; margin-top: 12px;
  }
  .folio-line {
    display: flex; justify-content: space-between;
    padding: 6px 0; font-size: 13px; color: var(--text);
    border-bottom: 1px solid var(--border);
  }
  .folio-line:last-child { border-bottom: none; }
  .folio-total { color: var(--gold); font-weight: 700; font-size: 15px; }
</style>

<div class="main-content">
  <div class="topbar" style="margin-left:0; margin-bottom:24px; border-radius:4px;">
    <div class="page-head">
      <div class="page-head-title"><i class="bi bi-receipt me-2"></i> Billing Dashboard</div>
      <div class="page-head-sub">Manage folios, charges and payments for checked-in guests</div>
    </div>
  </div>

  <div class="billing-grid">
    <?php foreach ($reservations as $res): ?>
    <div class="billing-card">
      <div class="billing-card-title">Reservation #<?= $res['reservation_id'] ?></div>

      <div class="reservation-info">
        <strong>Guest:</strong> <?= htmlspecialchars($res['first_name'] . ' ' . $res['last_name']) ?><br>
        <strong>Email:</strong> <?= htmlspecialchars($res['email']) ?><br>
        <strong>Room:</strong> <?= htmlspecialchars($res['room_number']) ?><br>
        <strong>Credit Limit:</strong> EGP <?= number_format($res['credit_limit'], 2) ?><br>
        <strong>Folio ID:</strong> <?= $res['folio_id'] ?? 'Not Created' ?>
      </div>

      <div class="action-buttons">
        <button class="btn-billing" onclick="openChargeModal(<?= $res['reservation_id'] ?>, <?= $res['guest_id'] ?>, <?= $res['room_id'] ?>)">
          Post Charge
        </button>

        <button class="btn-billing" onclick="openConsolidatedFolioModal(<?= $res['reservation_id'] ?>)">
          Generate Folio
        </button>

        <a class="btn-billing-outline" href="index.php?module=billing&action=folio&id=<?= $res['reservation_id'] ?>">
          View Folio
        </a>

        <button class="btn-billing" onclick="openPaymentModal(<?= $res['folio_id'] ?? 0 ?>)">
          Process Payment
        </button>

        <button class="btn-billing" onclick="openSplitModal(<?= $res['folio_id'] ?? 0 ?>)">
          Split Bill
        </button>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>

<!-- Modal: Post Charge -->
<div id="chargeModal" class="billing-modal">
  <div class="billing-modal-content">
    <button class="close-btn" onclick="closeModal('chargeModal')">&times;</button>
    <div class="billing-modal-title">Post Charge to Room</div>
    <div id="chargeMessage"></div>
    <form onsubmit="postCharge(event)">
      <input type="hidden" id="chargeReservationId">
      <input type="hidden" id="chargeGuestId">
      <input type="hidden" id="chargeRoomId">
      <div class="form-group">
        <label>Description</label>
        <input type="text" id="chargeDescription" placeholder="e.g., Spa Service" required>
      </div>
      <div class="form-group">
        <label>Amount (EGP)</label>
        <input type="number" id="chargeAmount" placeholder="0.00" step="0.01" min="0" required>
      </div>
      <div class="form-group">
        <label>Type</label>
        <select id="chargeType" required>
          <option value="POSCharge">POS Charge</option>
          <option value="Minibar">Minibar</option>
          <option value="Manual">Manual</option>
          <option value="RoomRate">Room Rate</option>
        </select>
      </div>
      <button type="submit" class="btn-billing">Post Charge</button>
    </form>
  </div>
</div>

<!-- Modal: Generate Consolidated Folio -->
<div id="folioModal" class="billing-modal">
  <div class="billing-modal-content">
    <button class="close-btn" onclick="closeModal('folioModal')">&times;</button>
    <div class="billing-modal-title">Generate Consolidated Folio</div>
    <div id="folioMessage"></div>
    <div id="folioSummary"></div>
    <button class="btn-billing" onclick="generateConsolidatedFolio()" style="margin-top: 16px;">
      Generate Folio
    </button>
    <a id="viewFolioLink" class="btn-billing-outline" href="#" style="margin-top:8px; display:none;">
      View Full Folio Page
    </a>
  </div>
</div>

<!-- Modal: Multi-Currency Payment -->
<div id="paymentModal" class="billing-modal">
  <div class="billing-modal-content">
    <button class="close-btn" onclick="closeModal('paymentModal')">&times;</button>
    <div class="billing-modal-title">Process Multi-Currency Payment</div>
    <div id="paymentMessage"></div>
    <form onsubmit="processPayment(event)">
      <input type="hidden" id="paymentFolioId">
      <div class="form-group">
        <label>Currency</label>
        <select id="paymentCurrency" required onchange="convertBalance()">
          <option value="EGP">EGP (ج.م)</option>
          <option value="USD">USD ($)</option>
          <option value="EUR">EUR (€)</option>
          <option value="GBP">GBP (£)</option>
        </select>
      </div>
      <div class="form-group">
        <label>Converted Amount</label>
        <div id="convertedAmount" class="folio-summary">Select currency to calculate...</div>
      </div>
      <button type="submit" class="btn-billing">Process Payment</button>
    </form>
  </div>
</div>

<!-- Modal: Split Bill -->
<div id="splitModal" class="billing-modal">
  <div class="billing-modal-content">
    <button class="close-btn" onclick="closeModal('splitModal')">&times;</button>
    <div class="billing-modal-title">Split Guest Folio</div>
    <div id="splitMessage"></div>
    <form onsubmit="splitFolio(event)">
      <input type="hidden" id="splitFolioId">
      <div class="form-group">
        <label>Split Method</label>
        <select id="splitMethod" required onchange="toggleCustomPercent(); previewSplit();">
          <option value="equal">Equal Split</option>
          <option value="by_item">By Item</option>
          <option value="custom">Custom Percentage</option>
        </select>
      </div>
      <div class="form-group" id="customPercentageGroup" style="display:none;">
        <label>Guest A Percentage (%)</label>
        <input type="number" id="customPercentage" min="0" max="100" value="50" onchange="previewSplit()">
      </div>
      <div class="form-group">
        <label>Guest A ID</label>
        <input type="number" id="splitGuestA" required>
      </div>
      <div class="form-group">
        <label>Guest B ID</label>
        <input type="number" id="splitGuestB" required>
      </div>
      <div id="splitPreview" class="folio-summary" style="margin-top:12px;"></div>
      <button type="submit" class="btn-billing" style="margin-top: 16px;">Execute Split</button>
    </form>
  </div>
</div>

<script>
function openModal(id)  { document.getElementById(id).classList.add('active'); }
function closeModal(id) {
  document.getElementById(id).classList.remove('active');
  const msg = document.getElementById(id + 'Message');
  if (msg) msg.innerHTML = '';
}

function openChargeModal(reservationId, guestId, roomId) {
  document.getElementById('chargeReservationId').value = reservationId;
  document.getElementById('chargeGuestId').value = guestId;
  document.getElementById('chargeRoomId').value = roomId;
  openModal('chargeModal');
}
function postCharge(e) {
  e.preventDefault();
  const fd = new FormData();
  fd.append('room_id',     document.getElementById('chargeRoomId').value);
  fd.append('description', document.getElementById('chargeDescription').value);
  fd.append('amount',      document.getElementById('chargeAmount').value);
  fd.append('item_type',   document.getElementById('chargeType').value);
  fetch('index.php?module=billing&action=charge', { method: 'POST', body: fd })
    .then(r => r.json()).then(data => {
      const msg = document.getElementById('chargeMessage');
      if (data.success) {
        msg.innerHTML = '<div class="msg-box msg-success">' + data.message + '</div>';
        document.getElementById('chargeDescription').value = '';
        document.getElementById('chargeAmount').value = '';
        setTimeout(() => closeModal('chargeModal'), 1500);
      } else {
        msg.innerHTML = '<div class="msg-box msg-error">' + (data.error || 'Error posting charge') + '</div>';
      }
    }).catch(err => {
      document.getElementById('chargeMessage').innerHTML = '<div class="msg-box msg-error">' + err.message + '</div>';
    });
}

function openConsolidatedFolioModal(reservationId) {
  document.getElementById('folioModal').dataset.reservationId = reservationId;
  document.getElementById('folioSummary').innerHTML = '';
  document.getElementById('folioMessage').innerHTML = '';
  document.getElementById('viewFolioLink').style.display = 'none';
  openModal('folioModal');
}
function generateConsolidatedFolio() {
  const reservationId = document.getElementById('folioModal').dataset.reservationId;
  const fd = new FormData();
  fd.append('reservation_id', reservationId);
  fetch('index.php?module=billing&action=folio', { method: 'POST', body: fd })
    .then(r => r.json()).then(data => {
      const msg     = document.getElementById('folioMessage');
      const summary = document.getElementById('folioSummary');
      if (data.success) {
        msg.innerHTML = '<div class="msg-box msg-success">Folio generated successfully</div>';
        summary.innerHTML = `
          <div class="folio-summary">
            <div class="folio-line"><span>Room Charges</span><span>EGP ${parseFloat(data.items.room_charges).toFixed(2)}</span></div>
            <div class="folio-line"><span>Subtotal</span><span>EGP ${parseFloat(data.subtotal).toFixed(2)}</span></div>
            <div class="folio-line"><span>Taxes & Levies</span><span>EGP ${parseFloat(data.taxes_total).toFixed(2)}</span></div>
            <div class="folio-line folio-total"><span>GRAND TOTAL</span><span>EGP ${parseFloat(data.grand_total).toFixed(2)}</span></div>
          </div>`;
        const link = document.getElementById('viewFolioLink');
        link.href = 'index.php?module=billing&action=folio&id=' + reservationId;
        link.style.display = 'block';
      } else {
        msg.innerHTML = '<div class="msg-box msg-error">' + (data.error || 'Error generating folio') + '</div>';
      }
    }).catch(err => {
      document.getElementById('folioMessage').innerHTML = '<div class="msg-box msg-error">' + err.message + '</div>';
    });
}

function openPaymentModal(folioId) {
  if (!folioId || folioId <= 0) { alert('Generate a folio first'); return; }
  document.getElementById('paymentFolioId').value = folioId;
  document.getElementById('convertedAmount').innerHTML = 'Select currency to calculate...';
  openModal('paymentModal');
}
function convertBalance() {
  const folioId  = document.getElementById('paymentFolioId').value;
  const currency = document.getElementById('paymentCurrency').value;
  const fd = new FormData();
  fd.append('action',        'convert_balance');
  fd.append('folio_id',      folioId);
  fd.append('currency_code', currency);
  fetch('index.php?module=billing&action=payment', { method: 'POST', body: fd })
    .then(r => r.json()).then(data => {
      const display = document.getElementById('convertedAmount');
      if (data.success) {
        display.innerHTML = `
          <div class="folio-line"><span>Original (EGP)</span><span>${parseFloat(data.balance_usd).toFixed(2)}</span></div>
          <div class="folio-line"><span>Exchange Rate</span><span>${parseFloat(data.exchange_rate).toFixed(4)}</span></div>
          <div class="folio-line folio-total"><span>In ${data.currency_code}</span><span>${parseFloat(data.converted_amount).toFixed(2)}</span></div>`;
      } else {
        display.innerHTML = '<div class="msg-box msg-error">' + (data.error || 'Rate not found') + '</div>';
      }
    });
}
function processPayment(e) {
  e.preventDefault();
  const fd = new FormData();
  fd.append('action',        'process_payment');
  fd.append('folio_id',      document.getElementById('paymentFolioId').value);
  fd.append('currency_code', document.getElementById('paymentCurrency').value);
  fetch('index.php?module=billing&action=payment', { method: 'POST', body: fd })
    .then(r => r.json()).then(data => {
      const msg = document.getElementById('paymentMessage');
      if (data.success) {
        msg.innerHTML = '<div class="msg-box msg-success">' + data.message + '</div>';
        setTimeout(() => { closeModal('paymentModal'); location.reload(); }, 1500);
      } else {
        msg.innerHTML = '<div class="msg-box msg-error">' + (data.error || 'Error') + '</div>';
      }
    });
}

function toggleCustomPercent() {
  const method = document.getElementById('splitMethod').value;
  document.getElementById('customPercentageGroup').style.display = method === 'custom' ? 'block' : 'none';
}
function openSplitModal(folioId) {
  if (!folioId || folioId <= 0) { alert('Generate a folio first'); return; }
  document.getElementById('splitFolioId').value = folioId;
  openModal('splitModal');
  previewSplit();
}
function previewSplit() {
  const folioId = document.getElementById('splitFolioId').value;
  const method  = document.getElementById('splitMethod').value;
  const fd = new FormData();
  fd.append('action',       'preview_split');
  fd.append('folio_id',     folioId);
  fd.append('split_method', method);
  if (method === 'custom') fd.append('percentage_a', document.getElementById('customPercentage').value);
  fetch('index.php?module=billing&action=split', { method: 'POST', body: fd })
    .then(r => r.json()).then(data => {
      if (data.success) {
        document.getElementById('splitPreview').innerHTML = `
          <div class="folio-line"><span>Total Balance</span><span>EGP ${parseFloat(data.total_balance).toFixed(2)}</span></div>
          <div class="folio-line"><span>Guest A Share</span><span>EGP ${parseFloat(data.sub_folio_a.total).toFixed(2)}</span></div>
          <div class="folio-line folio-total"><span>Guest B Share</span><span>EGP ${parseFloat(data.sub_folio_b.total).toFixed(2)}</span></div>`;
      }
    });
}
function splitFolio(e) {
  e.preventDefault();
  const fd = new FormData();
  fd.append('action',            'execute_split');
  fd.append('original_folio_id', document.getElementById('splitFolioId').value);
  fd.append('guest_a_id',        document.getElementById('splitGuestA').value);
  fd.append('guest_b_id',        document.getElementById('splitGuestB').value);
  fd.append('split_method',      document.getElementById('splitMethod').value);
  if (document.getElementById('splitMethod').value === 'custom')
    fd.append('percentage_a', document.getElementById('customPercentage').value);
  fetch('index.php?module=billing&action=split', { method: 'POST', body: fd })
    .then(r => r.json()).then(data => {
      const msg = document.getElementById('splitMessage');
      if (data.success) {
        msg.innerHTML = '<div class="msg-box msg-success">' + data.message + '</div>';
        setTimeout(() => { closeModal('splitModal'); location.reload(); }, 1500);
      } else {
        msg.innerHTML = '<div class="msg-box msg-error">' + (data.error || 'Error') + '</div>';
      }
    });
}
</script>
