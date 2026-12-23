<?php
// pages/reports/pending-mr-bonus.php - Pending MR Bonus Report
$pageTitle = "Pending MR Bonus Report";
require_once __DIR__ . '/../../includes/access_control.php';
require_access('page:reports/pending-mr-bonus');
$canViewRevenue = can_access('action:view_revenue');
$extraHead = '
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
  <style>
    .report-table-container {
      max-height: calc(100vh - 380px);
      min-height: 360px;
      overflow: auto;
      border: 1px solid #e2e8f0;
      border-radius: 0.75rem;
      background: #ffffff;
    }
    .report-table-container table {
      border-collapse: separate;
      border-spacing: 0;
      width: 100%;
    }
    .report-table-container thead th {
      position: sticky;
      top: 0;
      z-index: 20;
      background: #f8fafc;
      border-bottom: 2px solid #cbd5e1;
      padding: 10px 8px;
      font-size: 0.72rem;
      font-weight: 700;
      color: #334155;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      white-space: nowrap;
      cursor: pointer;
      user-select: none;
    }
    .report-table-container thead th:hover {
      background: #f1f5f9;
    }
  </style>
';
?>

<div class="space-y-5">
  <!-- Header -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
      <h1 class="text-xl font-black text-slate-800 tracking-tight m-0">Pending MR Bonus Report</h1>
      <p class="text-xs text-slate-500 mt-1 m-0">Track promised, partially received, and outstanding medical rep bonuses across GRNs.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <button type="button" onclick="loadReport()" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors flex items-center gap-1.5">
        <i id="refresh-icon" class="fa fa-rotate"></i> Refresh
      </button>
      <button onclick="exportExcel()" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition-colors shadow-sm flex items-center gap-1.5">
        <i class="fa fa-file-excel"></i> Export Excel
      </button>
      <button onclick="exportPdf()" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition-colors shadow-sm flex items-center gap-1.5">
        <i class="fa fa-file-pdf"></i> Export PDF
      </button>
    </div>
  </div>

  <!-- KPI Summary Cards -->
  <div class="grid grid-cols-2 md:grid-cols-4 <?php echo $canViewRevenue ? 'lg:grid-cols-5' : ''; ?> gap-4">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
      <div class="text-[11px] font-bold uppercase text-slate-400">Pending Items / GRNs</div>
      <div class="text-2xl font-black text-slate-800 mt-1" id="kpi-items">0 / 0</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
      <div class="text-[11px] font-bold uppercase text-slate-400">Promised vs Came</div>
      <div class="text-2xl font-black text-blue-700 mt-1" id="kpi-prom-rec">0 / 0</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
      <div class="text-[11px] font-bold uppercase text-amber-600">Remaining Packs</div>
      <div class="text-2xl font-black text-amber-600 mt-1" id="kpi-rem-packs">0</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
      <div class="text-[11px] font-bold uppercase text-slate-400">Remaining Physical Units</div>
      <div class="text-2xl font-black text-slate-800 mt-1" id="kpi-rem-items">0</div>
    </div>
    <?php if ($canViewRevenue): ?>
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
      <div class="text-[11px] font-bold uppercase text-emerald-600">Est. Remaining Value</div>
      <div class="text-2xl font-black text-emerald-700 mt-1" id="kpi-rem-val">Rs. 0.00</div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Filters -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3 items-end">
      <div class="lg:col-span-2">
        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Search</label>
        <input type="text" id="flt-search" oninput="debouncedLoad()" placeholder="Invoice #, Medicine, Rep..." class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 outline-none">
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Status</label>
        <select id="flt-status" onchange="loadReport()" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-white focus:ring-2 focus:ring-blue-500 outline-none">
          <option value="uncompleted" selected>Uncompleted (Pending + Partial)</option>
          <option value="pending">Pending Only (0 Came)</option>
          <option value="partial">Partial Only</option>
          <option value="completed">Completed</option>
          <option value="all">All MR Bonuses</option>
        </select>
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Medical Rep</label>
        <select id="flt-rep" onchange="loadReport()" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-white focus:ring-2 focus:ring-blue-500 outline-none">
          <option value="0">All Reps</option>
        </select>
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Company</label>
        <select id="flt-company" onchange="loadReport()" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-white focus:ring-2 focus:ring-blue-500 outline-none">
          <option value="0">All Companies</option>
        </select>
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">From Date</label>
        <input type="date" id="flt-from" onchange="loadReport()" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 outline-none">
      </div>
      <div class="flex gap-2">
        <div class="flex-1">
          <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">To Date</label>
          <input type="date" id="flt-to" onchange="loadReport()" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 outline-none">
        </div>
        <button onclick="clearFilters()" title="Clear Filters" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold self-end">Clear</button>
      </div>
    </div>
  </div>

  <!-- Table -->
  <div class="report-table-container">
    <table>
      <thead>
        <tr>
          <th onclick="changeSort('grn_date')">GRN # &amp; Date</th>
          <th onclick="changeSort('inv_number')">Invoice No</th>
          <th onclick="changeSort('company_name')">Company</th>
          <th onclick="changeSort('rep_name')">Rep (Code)</th>
          <th onclick="changeSort('medicine_name')">Medicine</th>
          <th class="text-center">Pack Size</th>
          <th class="text-right" onclick="changeSort('promised_packs')">Promised</th>
          <th class="text-right" onclick="changeSort('received_packs')">Came</th>
          <th class="text-right" onclick="changeSort('remaining_packs')">Remains (Packs)</th>
          <th class="text-right" onclick="changeSort('remaining_items')">Remains (Items)</th>
          <?php if ($canViewRevenue): ?>
          <th class="text-right" onclick="changeSort('remaining_value')">Est. Value (Rs.)</th>
          <?php endif; ?>
          <th>Last Visit</th>
          <th class="text-center">Status</th>
          <th class="text-center">Action</th>
        </tr>
      </thead>
      <tbody id="report-tbody" class="divide-y divide-slate-100 text-xs">
        <tr><td colspan="<?php echo $canViewRevenue ? 14 : 13; ?>" class="py-10 text-center text-slate-400">Loading report...</td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Receive / History Modal -->
<div id="repMrbModal" class="fixed inset-0 bg-black/50 hidden z-[1100] flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col max-h-[90vh]">
    <div class="px-5 py-3.5 border-b border-slate-200 flex justify-between items-center bg-slate-50 shrink-0">
      <div>
        <h3 class="text-sm font-bold text-slate-800 m-0">MR Bonus Receipts</h3>
        <p class="text-[11px] text-slate-500 m-0" id="repMrbSubtitle">Medicine • Rep • Invoice</p>
      </div>
      <button type="button" onclick="closeRepMrbModal()" class="text-slate-400 hover:text-slate-600 text-lg leading-none">&times;</button>
    </div>

    <div class="p-5 overflow-y-auto space-y-4">
      <div class="grid grid-cols-3 gap-3">
        <div class="bg-slate-50 border border-slate-200 rounded-lg p-3 text-center">
          <div class="text-[10px] font-bold uppercase text-slate-500">Promised</div>
          <div class="text-base font-extrabold text-slate-800" id="repSumPromised">0</div>
        </div>
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 text-center">
          <div class="text-[10px] font-bold uppercase text-blue-600">Came So Far</div>
          <div class="text-base font-extrabold text-blue-700" id="repSumReceived">0</div>
        </div>
        <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-center">
          <div class="text-[10px] font-bold uppercase text-amber-600">Remains</div>
          <div class="text-base font-extrabold text-amber-700" id="repSumRemaining">0</div>
        </div>
      </div>

      <form id="repMrbForm" onsubmit="submitRepMrbReceipt(event)" class="bg-blue-50/40 border border-blue-200 rounded-lg p-4 space-y-3">
        <input type="hidden" id="repMrbGrnItemId">
        <div class="flex items-center justify-between">
          <h4 class="text-xs font-bold text-slate-800 m-0">Record Rep Visit Delivery</h4>
          <button type="button" id="repMrbFillAllBtn" onclick="fillAllRepMrb()" class="text-[11px] font-bold text-blue-600 hover:text-blue-800 underline">All Remaining</button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Packs Brought <span class="text-red-500">*</span></label>
            <input type="number" step="any" min="0.01" id="repMrbPacksInput" required class="w-full px-2.5 py-1.5 border border-slate-300 rounded text-xs">
          </div>
          <div>
            <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Date &amp; Time <span class="text-red-500">*</span></label>
            <input type="datetime-local" id="repMrbDateTimeInput" required class="w-full px-2.5 py-1.5 border border-slate-300 rounded text-xs">
          </div>
          <div>
            <label class="block text-[11px] font-bold uppercase text-slate-600 mb-1">Note</label>
            <input type="text" id="repMrbNotesInput" class="w-full px-2.5 py-1.5 border border-slate-300 rounded text-xs" placeholder="Optional note...">
          </div>
        </div>
        <div class="flex justify-end">
          <button type="submit" id="repMrbSubmitBtn" class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded shadow-sm">Add MR Bonus to Stock</button>
        </div>
      </form>

      <div>
        <h4 class="text-xs font-bold text-slate-700 mb-2">Visit History</h4>
        <div class="border border-slate-200 rounded-lg overflow-hidden">
          <table class="w-full text-left text-xs border-collapse">
            <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
              <tr>
                <th class="px-3 py-2">Date &amp; Time</th>
                <th class="px-3 py-2 text-right">Came</th>
                <th class="px-3 py-2 text-right">Remained</th>
                <th class="px-3 py-2">Recorded By</th>
                <th class="px-3 py-2">Notes</th>
              </tr>
            </thead>
            <tbody id="repMrbHistoryBody" class="divide-y divide-slate-100"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const canViewRevenue = <?php echo $canViewRevenue ? 'true' : 'false'; ?>;
let reportRows = [];
let currentSort = 'grn_date';
let currentDir = 'desc';
let filtersLoaded = false;
let searchTimer = null;

function debouncedLoad() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(loadReport, 300);
}

function changeSort(col) {
  if (currentSort === col) {
    currentDir = currentDir === 'asc' ? 'desc' : 'asc';
  } else {
    currentSort = col;
    currentDir = 'asc';
  }
  loadReport();
}

function clearFilters() {
  document.getElementById('flt-search').value = '';
  document.getElementById('flt-status').value = 'uncompleted';
  document.getElementById('flt-rep').value = '0';
  document.getElementById('flt-company').value = '0';
  document.getElementById('flt-from').value = '';
  document.getElementById('flt-to').value = '';
  loadReport();
}

async function loadReport() {
  const params = new URLSearchParams({
    search: document.getElementById('flt-search').value.trim(),
    status: document.getElementById('flt-status').value,
    rep_id: document.getElementById('flt-rep').value,
    company_id: document.getElementById('flt-company').value,
    from: document.getElementById('flt-from').value,
    to: document.getElementById('flt-to').value,
    sort: currentSort,
    dir: currentDir
  });

  try {
    const res = await fetch(`../api/reports/pending-mr-bonus.php?${params.toString()}`);
    const data = await res.json();
    if (!data.success) {
      alert(data.error || 'Failed to load report.');
      return;
    }

    if (!filtersLoaded && data.filters) {
      const compSel = document.getElementById('flt-company');
      (data.filters.companies || []).forEach(c => {
        compSel.innerHTML += `<option value="${c.id}">${c.name}</option>`;
      });
      const repSel = document.getElementById('flt-rep');
      (data.filters.reps || []).forEach(r => {
        const label = r.code ? `${r.code} - ${r.name}` : r.name;
        repSel.innerHTML += `<option value="${r.id}">${label}</option>`;
      });
      filtersLoaded = true;
    }

    const k = data.kpis || {};
    document.getElementById('kpi-items').textContent = `${k.pending_line_items || 0} / ${k.pending_grns || 0}`;
    document.getElementById('kpi-prom-rec').textContent = `${k.total_promised_packs || 0} / ${k.total_received_packs || 0}`;
    document.getElementById('kpi-rem-packs').textContent = k.total_remaining_packs || 0;
    document.getElementById('kpi-rem-items').textContent = Number(k.total_remaining_items || 0).toLocaleString();
    if (canViewRevenue) {
      document.getElementById('kpi-rem-val').textContent = `Rs. ${Number(k.total_remaining_value || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    }

    reportRows = data.data || [];
    renderReportTable();
  } catch (err) {
    console.error(err);
  }
}

function renderReportTable() {
  const tbody = document.getElementById('report-tbody');
  const colSpan = canViewRevenue ? 14 : 13;

  if (reportRows.length === 0) {
    tbody.innerHTML = `<tr><td colspan="${colSpan}" class="py-10 text-center text-slate-400">No MR bonus records match the selected filters.</td></tr>`;
    return;
  }

  tbody.innerHTML = reportRows.map(r => {
    let badge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Completed</span>';
    if (r.status === 'pending') {
      badge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Pending</span>';
    } else if (r.status === 'partial') {
      badge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">Partial</span>';
    }

    return `
      <tr class="hover:bg-slate-50/70">
        <td class="px-3 py-2.5 whitespace-nowrap"><a href="index.php?page=inventory/grn&grn_id=${r.grn_id}" class="font-bold text-blue-700 hover:underline">#${r.grn_id}</a> <span class="text-slate-400 ml-1">${r.grn_date}</span></td>
        <td class="px-3 py-2.5 font-mono text-slate-800 whitespace-nowrap">${r.inv_number}</td>
        <td class="px-3 py-2.5 text-slate-700">${r.company_name}</td>
        <td class="px-3 py-2.5 font-bold text-slate-700">${r.rep_code}</td>
        <td class="px-3 py-2.5 font-semibold text-slate-900">${r.medicine_name}</td>
        <td class="px-3 py-2.5 text-center text-slate-600">${r.pack_size}</td>
        <td class="px-3 py-2.5 text-right font-semibold text-slate-700">${r.promised_packs}</td>
        <td class="px-3 py-2.5 text-right font-semibold text-blue-700">${r.received_packs}</td>
        <td class="px-3 py-2.5 text-right font-extrabold text-amber-700">${r.remaining_packs}</td>
        <td class="px-3 py-2.5 text-right font-mono text-slate-700">${Number(r.remaining_items).toLocaleString()}</td>
        ${canViewRevenue ? `<td class="px-3 py-2.5 text-right font-mono text-emerald-700">${Number(r.remaining_value || 0).toFixed(2)}</td>` : ''}
        <td class="px-3 py-2.5 text-slate-500 whitespace-nowrap">${r.last_received_at || '-'}</td>
        <td class="px-3 py-2.5 text-center">${badge}</td>
        <td class="px-3 py-2.5 text-center">
          <button onclick="openRepMrbModal(${r.grn_item_id})" class="px-2.5 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-[11px] font-bold">
            ${r.remaining_packs > 0 ? 'Receive' : 'History'}
          </button>
        </td>
      </tr>
    `;
  }).join('');
}

async function openRepMrbModal(grnItemId) {
  document.getElementById('repMrbGrnItemId').value = grnItemId;
  const now = new Date();
  document.getElementById('repMrbDateTimeInput').value = `${now.getFullYear()}-${String(now.getMonth()+1).padStart(2,'0')}-${String(now.getDate()).padStart(2,'0')}T${String(now.getHours()).padStart(2,'0')}:${String(now.getMinutes()).padStart(2,'0')}`;
  document.getElementById('repMrbPacksInput').value = '';
  document.getElementById('repMrbNotesInput').value = '';

  const res = await fetch(`../api/grn/update.php?grn_item_id=${grnItemId}`);
  const data = await res.json();
  if (!data.success || !data.item) {
    alert(data.error || 'Failed to load MR bonus details.');
    return;
  }

  const it = data.item;
  document.getElementById('repMrbSubtitle').textContent = `${it.medicine_name} • Rep: ${it.rep_code} • Inv: ${it.inv_number} • Pack Size: ${it.pack_size}`;
  document.getElementById('repSumPromised').textContent = `${it.promised_packs} Packs`;
  document.getElementById('repSumReceived').textContent = `${it.received_packs} Packs`;
  document.getElementById('repSumRemaining').textContent = `${it.remaining_packs} Packs`;

  const form = document.getElementById('repMrbForm');
  const packsInput = document.getElementById('repMrbPacksInput');
  const fillBtn = document.getElementById('repMrbFillAllBtn');
  if (it.remaining_packs <= 0) {
    form.classList.add('hidden');
  } else {
    form.classList.remove('hidden');
    packsInput.max = it.remaining_packs;
    packsInput.dataset.remaining = it.remaining_packs;
    fillBtn.textContent = `All Remaining (${it.remaining_packs})`;
  }

  const tbody = document.getElementById('repMrbHistoryBody');
  const logs = data.logs || [];
  if (logs.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" class="px-3 py-4 text-center text-slate-400">No receipts recorded yet.</td></tr>';
  } else {
    let running = 0;
    tbody.innerHTML = logs.map(l => {
      running += parseFloat(l.received_packs || 0);
      const rem = Math.max(0, it.promised_packs - running);
      return `
        <tr>
          <td class="px-3 py-2 text-slate-700 whitespace-nowrap">${l.received_at}</td>
          <td class="px-3 py-2 text-right font-bold text-blue-700">+${l.received_packs} (${Number(l.received_items).toLocaleString()} items)</td>
          <td class="px-3 py-2 text-right font-semibold text-amber-700">${rem}</td>
          <td class="px-3 py-2 text-slate-600">${l.received_by_name}</td>
          <td class="px-3 py-2 text-slate-500">${l.notes || '-'}</td>
        </tr>
      `;
    }).join('');
  }

  document.getElementById('repMrbModal').classList.remove('hidden');
}

function closeRepMrbModal() {
  document.getElementById('repMrbModal').classList.add('hidden');
}

function fillAllRepMrb() {
  const inp = document.getElementById('repMrbPacksInput');
  inp.value = inp.dataset.remaining || '';
}

async function submitRepMrbReceipt(e) {
  e.preventDefault();
  const grnItemId = parseInt(document.getElementById('repMrbGrnItemId').value, 10);
  const packs = parseFloat(document.getElementById('repMrbPacksInput').value) || 0;
  const receivedAt = document.getElementById('repMrbDateTimeInput').value;
  const notes = document.getElementById('repMrbNotesInput').value.trim();

  const btn = document.getElementById('repMrbSubmitBtn');
  btn.disabled = true;
  btn.textContent = 'Saving...';

  try {
    const res = await fetch('../api/grn/update.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ grn_item_id: grnItemId, received_packs: packs, received_at: receivedAt, notes })
    });
    const data = await res.json();
    if (!data.success) {
      alert('Error: ' + (data.error || 'Could not record MR bonus.'));
      return;
    }
    await openRepMrbModal(grnItemId);
    loadReport();
  } finally {
    btn.disabled = false;
    btn.textContent = 'Add MR Bonus to Stock';
  }
}

function exportExcel() {
  if (reportRows.length === 0) return alert('No data to export.');
  const headers = ['GRN #', 'Date', 'Invoice No', 'Company', 'Rep', 'Medicine', 'Pack Size', 'Promised', 'Came', 'Remains (Packs)', 'Remains (Items)', 'Last Visit', 'Status'];
  const rows = reportRows.map(r => [
    r.grn_id, r.grn_date, r.inv_number, r.company_name, r.rep_code, r.medicine_name, r.pack_size,
    r.promised_packs, r.received_packs, r.remaining_packs, r.remaining_items, r.last_received_at || '-', r.status.toUpperCase()
  ]);
  const ws = XLSX.utils.aoa_to_sheet([headers, ...rows]);
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, 'PendingMRBonus');
  XLSX.writeFile(wb, `Pending_MR_Bonus_Report_${new Date().toISOString().slice(0, 10)}.xlsx`);
}

function exportPdf() {
  if (reportRows.length === 0) return alert('No data to export.');
  const { jsPDF } = window.jspdf;
  const doc = new jsPDF('landscape');
  doc.setFontSize(14);
  doc.text('Jeewaka Medical Center - Pending MR Bonus Report', 14, 15);
  doc.setFontSize(9);
  doc.text(`Generated on: ${new Date().toLocaleString()}`, 14, 21);

  const headers = ['GRN #', 'Date', 'Invoice', 'Company', 'Rep', 'Medicine', 'PS', 'Prom', 'Came', 'Rem(P)', 'Rem(I)', 'Status'];
  const body = reportRows.map(r => [
    r.grn_id, r.grn_date, r.inv_number, r.company_name, r.rep_code, r.medicine_name,
    r.pack_size, r.promised_packs, r.received_packs, r.remaining_packs, r.remaining_items, r.status.toUpperCase()
  ]);
  doc.autoTable({ head: [headers], body, startY: 25, styles: { fontSize: 7 }, headStyles: { fillColor: [30, 41, 59] } });
  doc.save(`Pending_MR_Bonus_Report_${new Date().toISOString().slice(0, 10)}.pdf`);
}

document.addEventListener('DOMContentLoaded', loadReport);
</script>
