/* =============================================================
   assets/js/app.js – SmartHealth Insurance System
   ============================================================= */

/* ── Table Search Filter ───────────────────────────────────── */
function initTableSearch(inputId, tableId) {
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  if (!input || !table) return;
  input.addEventListener('input', function () {
    const q = this.value.toLowerCase();
    Array.from(table.querySelectorAll('tbody tr')).forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}

/* ── Confirm Delete / Action ───────────────────────────────── */
function confirmAction(msg) {
  return confirm(msg || 'Are you sure?');
}

/* ── File Upload Preview ───────────────────────────────────── */
function initUploadZone(zoneId, inputId) {
  const zone  = document.getElementById(zoneId);
  const input = document.getElementById(inputId);
  if (!zone || !input) return;
  zone.addEventListener('click', () => input.click());
  zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('drag-over'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
  zone.addEventListener('drop', e => {
    e.preventDefault(); zone.classList.remove('drag-over');
    input.files = e.dataTransfer.files;
    updateZoneLabel(zone, input);
  });
  input.addEventListener('change', () => updateZoneLabel(zone, input));
}

function updateZoneLabel(zone, input) {
  const names = Array.from(input.files).map(f => f.name).join(', ');
  const label = zone.querySelector('.upload-label');
  if (label) label.textContent = names || 'Drag & drop or click to upload';
}

/* ── Auto-dismiss Alerts ───────────────────────────────────── */
document.addEventListener('DOMContentLoaded', function () {
  // Dismiss alerts after 4 s
  document.querySelectorAll('.alert-auto-dismiss').forEach(el => {
    setTimeout(() => {
      const alert = bootstrap.Alert.getOrCreateInstance(el);
      if (alert) alert.close();
    }, 4000);
  });

  // Activate table searches
  initTableSearch('searchInput', 'mainTable');
  initUploadZone('uploadZone', 'documentFiles');
});

/* ── Fraud Score Color ─────────────────────────────────────── */
function colorFraudBar(score) {
  if (score <= 30)  return '#198754';
  if (score <= 60)  return '#fd7e14';
  return '#dc3545';
}

document.querySelectorAll('.fraud-score-fill').forEach(el => {
  const score = parseInt(el.dataset.score || 0);
  el.style.width = score + '%';
  el.style.background = colorFraudBar(score);
});

/* ── Policy Number Validator ───────────────────────────────── */
function validatePolicyNumber(value) {
  return /^POL-\d{4}-\d{4}$/.test(value.trim());
}

/* ── Claim Amount Formatter ────────────────────────────────── */
function formatPKR(amount) {
  return 'PKR ' + parseFloat(amount).toLocaleString('en-PK', { minimumFractionDigits: 2 });
}

/* ── Tooltip init ──────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
    new bootstrap.Tooltip(el);
  });
});
