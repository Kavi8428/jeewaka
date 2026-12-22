<?php
// pages/system/settings/reset-stock.php - Reset all stock quantities to 0 for physical stock counting (Admin only)
$pageTitle = "Reset Stock";
$isAdmin = (isset($userRole) && strpos(strtolower(trim($userRole)), 'admin') !== false);
?>

<div class="space-y-6 max-w-4xl mx-auto">
  <!-- Header -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 flex items-center gap-3.5">
    <a href="index.php?page=system/settings" class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition-colors">
      <i class="fa fa-arrow-left"></i>
    </a>
    <div>
      <h1 class="text-xl font-black text-slate-800 tracking-tight m-0">Reset Stock Quantities</h1>
      <p class="text-xs text-slate-500 mt-0.5 m-0">Empty all current stock quantities to 0 before starting a physical stock count and restocking.</p>
    </div>
  </div>

  <?php if (!$isAdmin): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 rounded-2xl p-6 text-sm font-medium">
      Permission denied. Only General Administrators can reset stock quantities.
    </div>
  <?php else: ?>
    <!-- Critical Warning Alert -->
    <div class="bg-red-50 border-2 border-red-200 rounded-2xl p-5 flex items-start gap-3 text-red-800">
      <i class="fa fa-triangle-exclamation text-2xl text-red-600 mt-0.5"></i>
      <div class="text-xs space-y-1">
        <p class="font-extrabold text-sm m-0">CRITICAL WARNING — IRREVERSIBLE ACTION</p>
        <p class="m-0">This will set <strong>ALL</strong> stock batch quantities to <strong>0</strong> immediately. Batch records, GRN links, costs, and expiry dates are kept safe, but every medicine will show <strong>Out of Stock (0)</strong> until restocked one by one.</p>
      </div>
    </div>

    <!-- Summary Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 text-center">
        <div class="text-[11px] font-bold uppercase text-slate-400">Active Batches (&gt; 0)</div>
        <div class="text-2xl font-black text-slate-800 mt-1" id="sum-active-batches">-</div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 text-center">
        <div class="text-[11px] font-bold uppercase text-slate-400">Medicines In Stock</div>
        <div class="text-2xl font-black text-amber-600 mt-1" id="sum-meds-in-stock">-</div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 text-center">
        <div class="text-[11px] font-bold uppercase text-slate-400">Total Units to Zero Out</div>
        <div class="text-2xl font-black text-red-600 mt-1" id="sum-total-units">-</div>
      </div>
    </div>

    <!-- Action Box -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h3 class="text-sm font-bold text-slate-800 m-0">Ready to empty all stock for recount?</h3>
        <p class="text-xs text-slate-500 mt-1 m-0">You will be asked to type <strong>RESET STOCK</strong> in the confirmation popup.</p>
      </div>
      <button onclick="openResetStockModal()" id="btn-open-reset" class="px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-xl shadow-sm transition-colors flex items-center gap-2 shrink-0">
        <i class="fa fa-trash-can"></i> Reset All Stock to 0
      </button>
    </div>
  <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
<!-- Confirmation Modal -->
<div id="resetStockModal" class="fixed inset-0 bg-black/60 hidden z-[1100] flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
    <div class="px-5 py-4 bg-red-600 text-white flex justify-between items-center">
      <h3 class="text-sm font-extrabold m-0">Confirm Complete Stock Reset</h3>
      <button onclick="closeResetStockModal()" class="text-white/80 hover:text-white text-xl leading-none">&times;</button>
    </div>
    <div class="p-5 space-y-3 text-xs text-slate-700">
      <p class="m-0">You are about to set <strong class="text-red-600" id="modal-units-count">0</strong> units across <strong class="text-red-600" id="modal-batches-count">0</strong> active batches to <strong>0</strong>.</p>
      <p class="m-0">Type <strong class="font-mono text-red-700">RESET STOCK</strong> below to confirm:</p>
      <input type="text" id="resetConfirmInput" oninput="checkResetConfirm()" placeholder="Type RESET STOCK" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-xs font-bold focus:ring-2 focus:ring-red-500 outline-none">
      <div class="pt-2 flex justify-end gap-2">
        <button onclick="closeResetStockModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg">Cancel</button>
        <button onclick="executeStockReset()" id="btn-confirm-reset" disabled class="px-4 py-2 bg-red-600 hover:bg-red-700 disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold rounded-lg">Confirm Reset</button>
      </div>
    </div>
  </div>
</div>

<script>
async function loadStockSummary() {
  try {
    const res = await fetch('/jmc/api/stock/reset.php');
    const data = await res.json();
    if (!data.success) return;
    const s = data.summary || {};
    document.getElementById('sum-active-batches').textContent = Number(s.active_batches || 0).toLocaleString();
    document.getElementById('sum-meds-in-stock').textContent = Number(s.medicines_in_stock || 0).toLocaleString();
    document.getElementById('sum-total-units').textContent = Number(s.total_units || 0).toLocaleString();
    document.getElementById('modal-batches-count').textContent = Number(s.active_batches || 0).toLocaleString();
    document.getElementById('modal-units-count').textContent = Number(s.total_units || 0).toLocaleString();
  } catch (err) {
    console.error(err);
  }
}

function openResetStockModal() {
  document.getElementById('resetConfirmInput').value = '';
  document.getElementById('btn-confirm-reset').disabled = true;
  document.getElementById('resetStockModal').classList.remove('hidden');
  setTimeout(() => document.getElementById('resetConfirmInput').focus(), 50);
}

function closeResetStockModal() {
  document.getElementById('resetStockModal').classList.add('hidden');
}

function checkResetConfirm() {
  const val = document.getElementById('resetConfirmInput').value.trim();
  document.getElementById('btn-confirm-reset').disabled = (val !== 'RESET STOCK');
}

async function executeStockReset() {
  const btn = document.getElementById('btn-confirm-reset');
  btn.disabled = true;
  btn.textContent = 'Resetting...';

  try {
    const res = await fetch('/jmc/api/stock/reset.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ confirm_text: 'RESET STOCK' })
    });
    const data = await res.json();
    if (data.success) {
      alert(data.message || 'Stock reset successfully.');
      closeResetStockModal();
      loadStockSummary();
    } else {
      alert(data.error || 'Failed to reset stock.');
    }
  } catch (err) {
    alert('Network error: ' + err.message);
  } finally {
    btn.textContent = 'Confirm Reset';
    checkResetConfirm();
  }
}

document.addEventListener('DOMContentLoaded', loadStockSummary);
</script>
<?php endif; ?>
