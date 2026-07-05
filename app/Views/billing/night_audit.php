<?php
require_once __DIR__ . '/../../../middleware/auth.php';
requireAuth();
$pageTitle = 'Night Audit — Lumière PMS';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>

<style>
  .audit-card {
    background: var(--panel);
    border: 1px solid var(--border);
    padding: 32px;
    border-radius: 4px;
    margin-bottom: 24px;
    max-width: 700px;
  }
  .audit-card h3 {
    font-family: 'Playfair Display', serif;
    font-size: 18px;
    color: var(--gold);
    margin-bottom: 16px;
    letter-spacing: 2px;
  }
  .audit-card p {
    color: var(--text);
    font-size: 14px;
    line-height: 1.6;
    margin-bottom: 20px;
  }
  .btn-audit {
    padding: 14px 28px;
    background: linear-gradient(135deg, #c9a84c, #e8d48b, #c9a84c);
    color: #0a0a0a;
    font-family: 'Montserrat', sans-serif;
    font-weight: 700;
    font-size: 12px;
    letter-spacing: 2px;
    text-transform: uppercase;
    border: none;
    cursor: pointer;
    transition: opacity 0.2s;
    width: 100%;
    border-radius: 2px;
  }
  .btn-audit:hover { opacity: 0.85; }
  .btn-audit:disabled { opacity: 0.5; cursor: not-allowed; }
  .audit-msg {
    padding: 16px;
    border-radius: 4px;
    margin-top: 16px;
    font-size: 13px;
  }
  .audit-success {
    background: #1a2e1a;
    border: 1px solid #4a7a4a;
    color: #90ee90;
  }
  .audit-error {
    background: #2e1a1a;
    border: 1px solid #7a4a4a;
    color: #ff6b6b;
  }
  .audit-loading {
    display: none;
    text-align: center;
    color: var(--gold);
    font-size: 12px;
    margin-top: 16px;
  }
  .spinner {
    border: 2px solid var(--border);
    border-top: 2px solid var(--gold);
    border-radius: 50%;
    width: 24px;
    height: 24px;
    animation: spin 1s linear infinite;
    margin: 0 auto 8px;
  }
  @keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }
  .audit-stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-top: 20px;
  }
  .stat-box {
    background: var(--bg);
    padding: 16px;
    border: 1px solid var(--border);
    text-align: center;
    border-radius: 2px;
  }
  .stat-number {
    font-size: 24px;
    color: var(--gold);
    font-weight: 700;
  }
  .stat-label {
    font-size: 11px;
    color: var(--muted);
    margin-top: 8px;
    letter-spacing: 1px;
  }
</style>

<div class="main-content">
  <div class="topbar" style="margin-left:0; margin-bottom:24px; border-radius:4px;">
    <div class="page-head">
      <div class="page-head-title"><i class="bi bi-moon-stars me-2"></i> Night Audit</div>
      <div class="page-head-sub">Daily Revenue Processing System — run once at end of business hours</div>
    </div>
  </div>

  <div class="audit-card">
    <h3>Execute Night Audit</h3>
    <p>This process charges all active reservations and generates revenue reports. Run this process once daily at the end of business hours.</p>

    <button onclick="runAudit()" class="btn-audit" id="auditBtn">Execute Audit Now</button>

    <div class="audit-loading" id="loading">
      <div class="spinner"></div>
      Processing audit...
    </div>

    <div id="messageBox"></div>

    <div class="audit-stats" id="stats" style="display:none;">
      <div class="stat-box">
        <div class="stat-number" id="chargedCount">0</div>
        <div class="stat-label">Reservations Charged</div>
      </div>
      <div class="stat-box">
        <div class="stat-number" id="totalRevenue">$0</div>
        <div class="stat-label">Total Revenue</div>
      </div>
    </div>
  </div>
</div>

<script>
function runAudit() {
  const btn = document.getElementById('auditBtn');
  const loading = document.getElementById('loading');
  const messageBox = document.getElementById('messageBox');
  const stats = document.getElementById('stats');

  btn.disabled = true;
  loading.style.display = 'block';
  messageBox.innerHTML = '';

  fetch('index.php?module=billing&action=night_audit', { method: 'POST' })
    .then(response => response.json())
    .then(data => {
      loading.style.display = 'none';
      if (data.success) {
        messageBox.innerHTML = `<div class="audit-msg audit-success">${data.message}</div>`;
        document.getElementById('chargedCount').textContent = data.chargedCount || '0';
        document.getElementById('totalRevenue').textContent = '$' + (data.totalRevenue || '0');
        stats.style.display = 'grid';
      } else {
        messageBox.innerHTML = `<div class="audit-msg audit-error">${data.error || 'Audit failed'}</div>`;
        btn.disabled = false;
      }
    })
    .catch(error => {
      loading.style.display = 'none';
      messageBox.innerHTML = `<div class="audit-msg audit-error">Error: ${error.message}</div>`;
      btn.disabled = false;
    });
}
</script>
