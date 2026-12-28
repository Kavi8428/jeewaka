<?php
// dashboard/pages/reports/pharmacy-removals.php - Pharmacy Item Removals Audit Report
$pageTitle = "Pharmacy Item Removals Report";
$defaultFrom = date('Y-m-01');
$defaultTo = date('Y-m-d');
?>

<div class="space-y-4">
  <!-- Header Card -->
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 sm:p-5">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center border border-amber-100">
          <i data-lucide="file-minus" class="w-5 h-5"></i>
        </div>
        <div>
          <h2 class="text-lg font-extrabold text-gray-900 m-0">Pharmacy Item Removals Report</h2>
          <p class="text-xs text-gray-500 m-0">Deep audit trail of items removed from unsettled pharmacy bills, stock restorations, and Admin approvals (values shown divided by 2 per JMC rule).</p>
        </div>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" onclick="exportRemovalsCsv()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-bold transition">
          <i data-lucide="download" class="w-3.5 h-3.5"></i> CSV
        </button>
        <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-xs font-bold transition">
          <i data-lucide="printer" class="w-3.5 h-3.5"></i> Print / PDF
        </button>
      </div>
    </div>

    <!-- Filters Row -->
    <div class="mt-4 pt-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-1.5">
        <span class="text-xs font-semibold text-gray-500 mr-1">Quick Filters:</span>
        <button type="button" onclick="setQuickRange('today')" class="px-2.5 py-1 rounded-full text-xs font-semibold border border-gray-200 bg-gray-50 hover:bg-blue-50 hover:text-blue-700 transition">Today</button>
        <button type="button" onclick="setQuickRange('month')" class="px-2.5 py-1 rounded-full text-xs font-semibold border border-gray-200 bg-gray-50 hover:bg-blue-50 hover:text-blue-700 transition">This Month</button>
        <button type="button" onclick="setQuickRange('last_month')" class="px-2.5 py-1 rounded-full text-xs font-semibold border border-gray-200 bg-gray-50 hover:bg-blue-50 hover:text-blue-700 transition">Last Month</button>
        <button type="button" onclick="setQuickRange('ytd')" class="px-2.5 py-1 rounded-full text-xs font-semibold border border-gray-200 bg-gray-50 hover:bg-blue-50 hover:text-blue-700 transition">Year to Date</button>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <input type="text" id="prSearch" oninput="debounceLoadRemovals()" placeholder="Serial, patient, medicine, reason..." class="px-3 py-1.5 border border-gray-200 rounded-lg text-xs bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 w-52">
        <select id="prAdminFilter" onchange="loadRemovalsReport()" class="px-2.5 py-1.5 border border-gray-200 rounded-lg text-xs bg-gray-50">
          <option value="0">All Admins</option>
        </select>
        <select id="prNurseFilter" onchange="loadRemovalsReport()" class="px-2.5 py-1.5 border border-gray-200 rounded-lg text-xs bg-gray-50">
          <option value="0">All Nurses</option>
        </select>
        <div class="flex items-center gap-1.5 text-xs">
          <span class="text-gray-500 font-medium">From:</span>
          <input type="date" id="prFrom" value="<?php echo $defaultFrom; ?>" class="px-2 py-1.5 border border-gray-200 rounded-lg text-xs bg-gray-50">
          <span class="text-gray-500 font-medium">To:</span>
          <input type="date" id="prTo" value="<?php echo $defaultTo; ?>" class="px-2 py-1.5 border border-gray-200 rounded-lg text-xs bg-gray-50">
        </div>
        <button type="button" onclick="loadRemovalsReport()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold shadow-sm">
          <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Apply
        </button>
      </div>
    </div>
  </div>

  <!-- 4 KPI Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center"><i data-lucide="trash-2" class="w-5 h-5"></i></div>
      <div>
        <div class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Removals</div>
        <div class="text-xl font-extrabold text-gray-900" id="kpiTotalRemovals">0</div>
      </div>
    </div>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center"><i data-lucide="receipt" class="w-5 h-5"></i></div>
      <div>
        <div class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Bills Adjusted</div>
        <div class="text-xl font-extrabold text-blue-700" id="kpiBillsAffected">0</div>
      </div>
    </div>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i data-lucide="package-plus" class="w-5 h-5"></i></div>
      <div>
        <div class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Units Restored</div>
        <div class="text-xl font-extrabold text-emerald-700" id="kpiUnitsRestored">0</div>
      </div>
    </div>
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-4 flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center"><i data-lucide="banknote" class="w-5 h-5"></i></div>
      <div>
        <div class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Deleted Value</div>
        <div class="text-xl font-extrabold text-amber-700" id="kpiDeletedValue">Rs 0.00</div>
      </div>
    </div>
  </div>

  <!-- Table Card -->
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-xs">
        <thead class="bg-gray-50 border-b border-gray-200 text-gray-500 uppercase tracking-wider text-[11px] font-bold">
          <tr>
            <th class="py-3 px-3">#</th>
            <th class="py-3 px-3">Date &amp; Time</th>
            <th class="py-3 px-3">Serial</th>
            <th class="py-3 px-3">Patient</th>
            <th class="py-3 px-3">Deleted Item</th>
            <th class="py-3 px-3 text-center">Qty Restored</th>
            <th class="py-3 px-3 text-right">Actual Bill</th>
            <th class="py-3 px-3 text-right">Deleted</th>
            <th class="py-3 px-3 text-right">Adjusted Bill</th>
            <th class="py-3 px-3">Reason</th>
            <th class="py-3 px-3 text-center">Nurse</th>
            <th class="py-3 px-3 text-center">Approved By</th>
            <th class="py-3 px-3 text-center">Action</th>
          </tr>
        </thead>
        <tbody id="prTableBody" class="divide-y divide-gray-100">
          <tr><td colspan="13" class="py-10 text-center text-gray-400">Loading removal audit records...</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Deep Bill Detail Modal -->
<div id="billAuditModal" class="fixed inset-0 bg-black/50 hidden z-[1100] flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">
    <div class="px-5 py-4 bg-slate-900 text-white flex justify-between items-center shrink-0">
      <div>
        <h3 class="text-base font-bold m-0" id="baTitle">Bill Adjustment Breakdown</h3>
        <p class="text-xs text-slate-300 m-0" id="baSubtitle">-</p>
      </div>
      <button type="button" onclick="closeBillAuditModal()" class="text-slate-300 hover:text-white text-2xl leading-none">&times;</button>
    </div>

    <div class="p-5 overflow-y-auto space-y-4">
      <!-- Before / Deleted / After Summary -->
      <div class="grid grid-cols-3 gap-3">
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 text-center">
          <div class="text-[10px] font-bold uppercase text-slate-500">Actual Bill (Original)</div>
          <div class="text-lg font-extrabold text-slate-800 mt-0.5" id="baActualBill">Rs 0.00</div>
        </div>
        <div class="bg-rose-50 border border-rose-200 rounded-xl p-3 text-center">
          <div class="text-[10px] font-bold uppercase text-rose-600">Total Deleted</div>
          <div class="text-lg font-extrabold text-rose-700 mt-0.5" id="baTotalDeleted">-Rs 0.00</div>
        </div>
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-3 text-center">
          <div class="text-[10px] font-bold uppercase text-emerald-600">Adjusted Bill (Final)</div>
          <div class="text-lg font-extrabold text-emerald-700 mt-0.5" id="baAdjustedBill">Rs 0.00</div>
        </div>
      </div>

      <!-- Deleted Items -->
      <div>
        <h4 class="text-xs font-bold uppercase text-rose-700 mb-2">Deleted Items &amp; Admin Approvals</h4>
        <div class="border border-rose-200 rounded-xl overflow-hidden">
          <table class="w-full text-xs text-left border-collapse">
            <thead class="bg-rose-50 text-rose-800 border-b border-rose-200">
              <tr>
                <th class="px-3 py-2">Medicine</th>
                <th class="px-3 py-2 text-center">Qty</th>
                <th class="px-3 py-2 text-right">Deleted Val</th>
                <th class="px-3 py-2">Reason</th>
                <th class="px-3 py-2 text-center">Nurse</th>
                <th class="px-3 py-2 text-center">Approved By</th>
                <th class="px-3 py-2">Time</th>
              </tr>
            </thead>
            <tbody id="baDeletedBody" class="divide-y divide-rose-100"></tbody>
          </table>
        </div>
      </div>

      <!-- Remaining Active Items -->
      <div>
        <h4 class="text-xs font-bold uppercase text-emerald-700 mb-2">Remaining Active Items on Bill</h4>
        <div class="border border-emerald-200 rounded-xl overflow-hidden">
          <table class="w-full text-xs text-left border-collapse">
            <thead class="bg-emerald-50 text-emerald-800 border-b border-emerald-200">
              <tr>
                <th class="px-3 py-2">Medicine</th>
                <th class="px-3 py-2 text-center">Qty</th>
                <th class="px-3 py-2 text-center">Disc %</th>
                <th class="px-3 py-2 text-right">Value</th>
              </tr>
            </thead>
            <tbody id="baActiveBody" class="divide-y divide-emerald-100"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
let prRows = [];
let prSearchTimer = null;
let prFiltersInitialized = false;

document.addEventListener('DOMContentLoaded', () => {
  loadRemovalsReport();
});

function debounceLoadRemovals() {
  clearTimeout(prSearchTimer);
  prSearchTimer = setTimeout(loadRemovalsReport, 300);
}

function setQuickRange(range) {
  const now = new Date();
  let from = new Date(now);
  let to = new Date(now);

  if (range === 'month') {
    from = new Date(now.getFullYear(), now.getMonth(), 1);
  } else if (range === 'last_month') {
    from = new Date(now.getFullYear(), now.getMonth() - 1, 1);
    to = new Date(now.getFullYear(), now.getMonth(), 0);
  } else if (range === 'ytd') {
    from = new Date(now.getFullYear(), 0, 1);
  }

  document.getElementById('prFrom').value = from.toISOString().split('T')[0];
  document.getElementById('prTo').value = to.toISOString().split('T')[0];
  loadRemovalsReport();
}

async function loadRemovalsReport() {
  const from = document.getElementById('prFrom').value;
  const to = document.getElementById('prTo').value;
  const search = document.getElementById('prSearch').value.trim();
  const approved_by = document.getElementById('prAdminFilter').value;
  const requested_by = document.getElementById('prNurseFilter').value;
  const tbody = document.getElementById('prTableBody');

  tbody.innerHTML = '<tr><td colspan="13" class="py-10 text-center text-gray-400">Loading...</td></tr>';

  try {
    const params = new URLSearchParams({ from, to, search, approved_by, requested_by });
    const res = await fetch(`../api/reports/pharmacy-removals.php?${params.toString()}`);
    const json = await res.json();
    if (!json.success) {
      tbody.innerHTML = `<tr><td colspan="13" class="py-10 text-center text-rose-600 font-semibold">${json.error || 'Error loading report.'}</td></tr>`;
      return;
    }

    if (!prFiltersInitialized && json.filters) {
      const admSel = document.getElementById('prAdminFilter');
      (json.filters.admins || []).forEach(u => {
        admSel.innerHTML += `<option value="${u.id}">${u.code}</option>`;
      });
      const nSel = document.getElementById('prNurseFilter');
      (json.filters.nurses || []).forEach(u => {
        nSel.innerHTML += `<option value="${u.id}">${u.code}</option>`;
      });
      prFiltersInitialized = true;
    }

    const s = json.summary || {};
    document.getElementById('kpiTotalRemovals').textContent = (s.total_removals || 0).toLocaleString();
    document.getElementById('kpiBillsAffected').textContent = (s.bills_affected || 0).toLocaleString();
    document.getElementById('kpiUnitsRestored').textContent = (s.total_qty_restored || 0).toLocaleString();
    document.getElementById('kpiDeletedValue').textContent = 'Rs ' + Number(s.total_removed_value || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    prRows = json.data || [];
    if (prRows.length === 0) {
      tbody.innerHTML = '<tr><td colspan="13" class="py-10 text-center text-gray-400">No pharmacy item removals found for this period.</td></tr>';
      return;
    }

    tbody.innerHTML = prRows.map((r, i) => `
      <tr class="hover:bg-blue-50/40 transition">
        <td class="py-2.5 px-3 text-gray-400 font-semibold">${i + 1}</td>
        <td class="py-2.5 px-3 whitespace-nowrap text-gray-600">${r.removed_at}</td>
        <td class="py-2.5 px-3 font-bold text-blue-700 whitespace-nowrap">#${r.serial}</td>
        <td class="py-2.5 px-3 font-semibold text-gray-800 whitespace-nowrap">${(r.patient_name || '').toUpperCase()}</td>
        <td class="py-2.5 px-3 font-semibold text-rose-700">${r.medicine_name}</td>
        <td class="py-2.5 px-3 text-center">
          ${r.stock_restored ? `<span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">+${r.qty_removed}</span>` : `<span class="px-2 py-0.5 rounded bg-gray-100 text-gray-500 font-semibold">0 (Quote)</span>`}
        </td>
        <td class="py-2.5 px-3 text-right font-mono text-gray-700">${Number(r.bill_total_before).toFixed(2)}</td>
        <td class="py-2.5 px-3 text-right font-mono font-bold text-rose-600">-${Number(r.removed_value).toFixed(2)}</td>
        <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-700">${Number(r.bill_total_after).toFixed(2)}</td>
        <td class="py-2.5 px-3 text-gray-600 max-w-[180px] truncate" title="${r.reason}">${r.reason}</td>
        <td class="py-2.5 px-3 text-center"><span class="px-2 py-0.5 rounded bg-sky-50 text-sky-700 font-bold">${r.requested_by_code}</span></td>
        <td class="py-2.5 px-3 text-center"><span class="px-2 py-0.5 rounded bg-purple-50 text-purple-700 font-bold">${r.approved_by_code}</span></td>
        <td class="py-2.5 px-3 text-center whitespace-nowrap">
          <button type="button" onclick="openBillAuditModal(${r.serial})" class="px-2.5 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-[11px] font-bold">View Bill</button>
        </td>
      </tr>
    `).join('');
  } catch (err) {
    tbody.innerHTML = '<tr><td colspan="13" class="py-10 text-center text-rose-600">Network error loading report.</td></tr>';
  }
}

async function openBillAuditModal(serial) {
  const modal = document.getElementById('billAuditModal');
  modal.classList.remove('hidden');
  document.getElementById('baTitle').textContent = `Bill #${serial} Adjustment Breakdown`;
  document.getElementById('baSubtitle').textContent = 'Loading...';
  document.getElementById('baDeletedBody').innerHTML = '<tr><td colspan="7" class="px-3 py-4 text-center text-gray-400">Loading...</td></tr>';
  document.getElementById('baActiveBody').innerHTML = '<tr><td colspan="4" class="px-3 py-4 text-center text-gray-400">Loading...</td></tr>';

  try {
    const res = await fetch(`../api/reports/pharmacy-removals.php?serial=${serial}`);
    const json = await res.json();
    if (!json.success) return;

    document.getElementById('baSubtitle').textContent = `Patient: ${(json.patient_name || '').toUpperCase()}`;
    document.getElementById('baActualBill').textContent = 'Rs ' + Number(json.actual_bill || 0).toFixed(2);
    document.getElementById('baTotalDeleted').textContent = '-Rs ' + Number(json.total_deleted || 0).toFixed(2);
    document.getElementById('baAdjustedBill').textContent = 'Rs ' + Number(json.adjusted_bill || 0).toFixed(2);

    document.getElementById('baDeletedBody').innerHTML = (json.removed_items || []).map(d => `
      <tr>
        <td class="px-3 py-2 font-semibold text-rose-700">${d.medicine_name}</td>
        <td class="px-3 py-2 text-center">${d.stock_restored ? '+' + d.qty_removed : '0 (Quote)'}</td>
        <td class="px-3 py-2 text-right font-mono font-bold text-rose-600">-${Number(d.removed_value).toFixed(2)}</td>
        <td class="px-3 py-2 text-gray-600">${d.reason}</td>
        <td class="px-3 py-2 text-center font-bold text-sky-700">${d.requested_by_code}</td>
        <td class="px-3 py-2 text-center font-bold text-purple-700">${d.approved_by_code}</td>
        <td class="px-3 py-2 text-gray-500 whitespace-nowrap">${d.removed_at}</td>
      </tr>
    `).join('') || '<tr><td colspan="7" class="px-3 py-4 text-center text-gray-400">None</td></tr>';

    document.getElementById('baActiveBody').innerHTML = (json.active_items || []).map(a => `
      <tr>
        <td class="px-3 py-2 font-semibold text-gray-800">${a.medicine_name}</td>
        <td class="px-3 py-2 text-center">${a.qty}</td>
        <td class="px-3 py-2 text-center">${a.discount_percent}%</td>
        <td class="px-3 py-2 text-right font-mono font-bold text-emerald-700">${Number(a.line_total).toFixed(2)}</td>
      </tr>
    `).join('') || '<tr><td colspan="4" class="px-3 py-4 text-center text-gray-400">All items were removed from this bill.</td></tr>';
  } catch (err) {
    document.getElementById('baSubtitle').textContent = 'Error loading breakdown.';
  }
}

function closeBillAuditModal() {
  document.getElementById('billAuditModal').classList.add('hidden');
}

function exportRemovalsCsv() {
  if (!prRows.length) {
    alert('No records to export.');
    return;
  }
  const headers = ['Date & Time', 'Serial', 'Patient', 'Deleted Item', 'Qty Restored', 'Actual Bill', 'Deleted Value', 'Adjusted Bill', 'Reason', 'Nurse', 'Approved By'];
  const lines = [headers.join(',')];
  prRows.forEach(r => {
    lines.push([
      `"${r.removed_at}"`,
      r.serial,
      `"${(r.patient_name || '').replace(/"/g, '""')}"`,
      `"${(r.medicine_name || '').replace(/"/g, '""')}"`,
      r.stock_restored ? r.qty_removed : 0,
      Number(r.bill_total_before).toFixed(2),
      Number(r.removed_value).toFixed(2),
      Number(r.bill_total_after).toFixed(2),
      `"${(r.reason || '').replace(/"/g, '""')}"`,
      `"${r.requested_by_code}"`,
      `"${r.approved_by_code}"`
    ].join(','));
  });
  const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = `Pharmacy_Removals_${document.getElementById('prFrom').value}_to_${document.getElementById('prTo').value}.csv`;
  a.click();
}
</script>
