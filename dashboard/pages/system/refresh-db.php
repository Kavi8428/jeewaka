<?php
// pages/system/refresh-db.php - System Database Refresh & Purge
$pageTitle = "Database Refresh";
$extraHead = '
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
';
?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 max-w-4xl mx-auto">
  <div class="mb-4 pb-3 border-bottom">
    <h3 class="text-lg font-bold text-gray-800 m-0">Database Maintenance & Purge</h3>
    <p class="text-xs text-gray-500 m-0">Permanently remove old transactional and clinical records before a designated cutoff date.</p>
  </div>

  <div class="alert alert-danger d-flex align-items-center gap-3 p-3 rounded-lg text-sm mb-4" role="alert">
    <i class="fa fa-triangle-exclamation text-xl"></i>
    <div>
      <strong class="font-bold">CRITICAL WARNING:</strong> This operation permanently deletes clinical records, transactions, and logs created strictly BEFORE the selected date. This action cannot be undone.
    </div>
  </div>

  <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 mb-4">
    <label class="form-label text-xs font-bold uppercase text-gray-700 mb-2">Select Cutoff Date *</label>
    <input type="date" id="cutoffDate" class="form-control form-control-sm mb-1" style="max-width: 250px;">
    <small class="text-xs text-gray-500 d-block">All transactional records with timestamps prior to this date will be purged.</small>

    <div class="d-flex gap-3 mt-4">
      <button type="button" class="btn btn-primary btn-sm px-4" id="previewBtn">
        <i class="fa fa-eye me-1"></i> Preview Affected Records
      </button>
      <button type="button" class="btn btn-danger btn-sm px-4" id="refreshBtn" disabled>
        <i class="fa fa-trash-can me-1"></i> Execute DB Purge
      </button>
    </div>
  </div>

  <div id="resultsArea" style="display: none;" class="mt-4">
    <h5 class="text-sm font-bold text-gray-800 mb-2">Affected Tables Preview</h5>
    <ul class="list-group text-sm" id="tablesList"></ul>
  </div>
</div>

<!-- Confirmation Modal -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title font-bold" id="confirmModalLabel">Confirm Permanent Database Purge</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4 text-sm">
        <p class="text-gray-700">You are about to permanently purge <strong id="modalTotalCount" class="text-danger">0</strong> historical records from the database.</p>
        <p class="text-gray-600 mb-2">To confirm this action, please type <strong class="text-danger">DELETE</strong> in the box below:</p>
        <input type="text" id="confirmInput" class="form-control form-control-sm font-bold" placeholder="Type DELETE to enable confirmation">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger btn-sm px-4" id="executeRefreshBtn" disabled>Proceed with Purge</button>
      </div>
    </div>
  </div>
</div>

<script>
let confirmModalInstance = null;

document.addEventListener("DOMContentLoaded", function() {
  confirmModalInstance = new bootstrap.Modal(document.getElementById('confirmModal'));
});

document.getElementById('previewBtn').addEventListener('click', async () => {
  const cutoffDate = document.getElementById('cutoffDate').value;
  if (!cutoffDate) {
    alert('Please select a cutoff date first.');
    return;
  }

  const previewBtn = document.getElementById('previewBtn');
  const originalHtml = previewBtn.innerHTML;
  previewBtn.disabled = true;
  previewBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Scanning...';

  try {
    const res = await fetch('../attributes/previewRefreshDb.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ cutoff_date: cutoffDate })
    });
    const data = await res.json();
    
    if (data.success) {
      const list = document.getElementById('tablesList');
      list.innerHTML = '';
      let total = 0;
      for (const [table, count] of Object.entries(data.counts || {})) {
        total += parseInt(count, 10);
        list.innerHTML += `
          <li class="list-group-item d-flex justify-content-between align-items-center">
            <span class="font-mono text-xs">${table}</span>
            <span class="badge ${count > 0 ? 'bg-danger' : 'bg-secondary'} rounded-pill">${count} rows</span>
          </li>
        `;
      }
      document.getElementById('resultsArea').style.display = 'block';
      document.getElementById('modalTotalCount').innerText = total;

      if (total > 0) {
        document.getElementById('refreshBtn').disabled = false;
      } else {
        alert('No historical records found before this cutoff date.');
        document.getElementById('refreshBtn').disabled = true;
      }
    } else {
      alert(data.message || 'Error occurred during preview scan.');
    }
  } catch (e) {
    alert('Network error connecting to preview endpoint.');
  } finally {
    previewBtn.disabled = false;
    previewBtn.innerHTML = originalHtml;
  }
});

document.getElementById('refreshBtn').addEventListener('click', () => {
  document.getElementById('confirmInput').value = '';
  document.getElementById('executeRefreshBtn').disabled = true;
  confirmModalInstance.show();
});

document.getElementById('confirmInput').addEventListener('input', (e) => {
  document.getElementById('executeRefreshBtn').disabled = (e.target.value !== 'DELETE');
});

document.getElementById('executeRefreshBtn').addEventListener('click', async () => {
  const cutoffDate = document.getElementById('cutoffDate').value;
  const btn = document.getElementById('executeRefreshBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Purging...';

  try {
    const res = await fetch('../attributes/refreshDb.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ cutoff_date: cutoffDate })
    });
    const data = await res.json();
    
    if (data.success) {
      alert(data.message + '\nRows purged successfully.');
      window.location.reload();
    } else {
      alert(data.message || 'Error executing purge operation.');
      btn.disabled = false;
      btn.innerText = 'Proceed with Purge';
    }
  } catch (e) {
    alert('Network error executing purge.');
    btn.disabled = false;
    btn.innerText = 'Proceed with Purge';
  }
});
</script>
