<?php
// pages/reports/not-paid.php - Patient Not Paid History & Ledger Report
$pageTitle = "Patient Not Paid Ledger";
require_once __DIR__ . '/../../includes/access_control.php';
require_access('page:reports/not-paid');
$extraHead = '
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
  <style>
    .report-table-container {
      max-height: calc(100vh - 390px);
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
    .skeleton-box {
      background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
      background-size: 200% 100%;
      animation: skeleton-loading 1.2s infinite;
      border-radius: 6px;
    }
    @keyframes skeleton-loading {
      0% { background-position: 200% 0; }
      100% { background-position: -200% 0; }
    }
  </style>
';
?>

<div class="space-y-5">
  <!-- Header -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div>
      <h1 class="text-xl font-black text-slate-800 tracking-tight m-0">Patient Not Paid History &amp; Ledger</h1>
      <p class="text-xs text-slate-500 mt-1 m-0">Track when unpaid balances occurred, carried forward, partially paid, and settled across visits.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <!-- View Toggle -->
      <div class="inline-flex bg-slate-100 p-1 rounded-xl border border-slate-200">
        <button id="tab-patients" onclick="switchView('patients')" class="px-3 py-1.5 text-xs font-bold rounded-lg bg-white text-blue-700 shadow-sm transition-all">By Patient</button>
        <button id="tab-ledger" onclick="switchView('ledger')" class="px-3 py-1.5 text-xs font-bold rounded-lg text-slate-600 hover:text-slate-800 transition-all">Chronological Ledger</button>
      </div>
      <button type="button" id="btn-refresh" onclick="loadReport(true)" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors flex items-center gap-1.5 disabled:opacity-60">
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

  <!-- KPI Cards -->
  <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
      <div class="text-[11px] font-bold uppercase text-slate-400">Currently Unpaid Patients</div>
      <div class="text-2xl font-black text-slate-800 mt-1" id="kpi-unpaid-count">0</div>
    </div>
    <div class="bg-white rounded-2xl border border-rose-100 shadow-sm p-4">
      <div class="text-[11px] font-bold uppercase text-rose-500">Total Outstanding Balance</div>
      <div class="text-2xl font-black text-rose-600 mt-1" id="kpi-outstanding">Rs. 0.00</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4">
      <div class="text-[11px] font-bold uppercase text-slate-400">Total Not Paid (Debits)</div>
      <div class="text-2xl font-black text-slate-800 mt-1" id="kpi-total-debt">Rs. 0.00</div>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-100 shadow-sm p-4">
      <div class="text-[11px] font-bold uppercase text-emerald-600">Total Paid Back (Credits)</div>
      <div class="text-2xl font-black text-emerald-700 mt-1" id="kpi-total-settled">Rs. 0.00</div>
    </div>
    <div class="bg-white rounded-2xl border border-blue-100 shadow-sm p-4">
      <div class="text-[11px] font-bold uppercase text-blue-600">Recovery Rate</div>
      <div class="text-2xl font-black text-blue-700 mt-1" id="kpi-recovery">0%</div>
    </div>
  </div>

  <!-- Filters -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3 items-end">
      <div class="lg:col-span-2">
        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Search</label>
        <input type="text" id="flt-search" oninput="debouncedLoad()" placeholder="Patient name, phone, DOB, serial #..." class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 outline-none">
      </div>
      <div id="wrap-status">
        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Status</label>
        <select id="flt-status" onchange="loadReport()" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-white focus:ring-2 focus:ring-blue-500 outline-none">
          <option value="unpaid" selected>Currently Unpaid</option>
          <option value="settled">Settled History</option>
          <option value="all">All Patients</option>
        </select>
      </div>
      <div id="wrap-event" class="hidden">
        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Event Type</label>
        <select id="flt-event" onchange="loadReport()" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-white focus:ring-2 focus:ring-blue-500 outline-none">
          <option value="all" selected>All Events</option>
          <option value="new_debt">Not Paid (New Debt)</option>
          <option value="partial_paid">Partially Paid</option>
          <option value="settled">Paid / Settled</option>
          <option value="carried_forward">Carried Forward</option>
        </select>
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Payment Method</label>
        <select id="flt-pm" onchange="loadReport()" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-white focus:ring-2 focus:ring-blue-500 outline-none">
          <option value="0">All Methods</option>
        </select>
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Cashier Nurse</label>
        <select id="flt-nurse" onchange="loadReport()" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs bg-white focus:ring-2 focus:ring-blue-500 outline-none">
          <option value="0">All Cashiers</option>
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
        <button onclick="clearFilters()" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold self-end">Clear</button>
      </div>
    </div>
  </div>

  <!-- Table -->
  <div class="report-table-container">
    <table id="notPaidTable">
      <thead id="report-thead"></thead>
      <tbody id="report-tbody" class="divide-y divide-slate-100 text-xs">
        <tr><td colspan="9" class="py-10 text-center text-slate-400">Loading ledger...</td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Patient Ledger Statement Modal -->
<div id="patientLedgerModal" class="fixed inset-0 bg-black/50 hidden z-[1100] flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-5xl overflow-hidden flex flex-col max-h-[90vh]">
    <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center bg-slate-50 shrink-0">
      <div>
        <h3 class="text-base font-black text-slate-800 m-0" id="stmtPatientName">Patient Ledger Statement</h3>
        <p class="text-xs text-slate-500 mt-0.5 m-0" id="stmtPatientMeta">Phone • DOB</p>
      </div>
      <div class="flex items-center gap-2">
        <button onclick="exportPatientStatementPdf()" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-lg flex items-center gap-1.5">
          <i class="fa fa-file-pdf"></i> Statement PDF
        </button>
        <button type="button" onclick="closePatientLedgerModal()" class="text-slate-400 hover:text-slate-600 text-2xl leading-none px-1">&times;</button>
      </div>
    </div>

    <div class="p-5 overflow-y-auto space-y-4">
      <div class="grid grid-cols-3 gap-3">
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 text-center">
          <div class="text-[10px] font-bold uppercase text-slate-500">Total Debits (Not Paid)</div>
          <div class="text-lg font-black text-slate-800" id="stmtTotalDebt">Rs. 0.00</div>
        </div>
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-3 text-center">
          <div class="text-[10px] font-bold uppercase text-emerald-600">Total Credits (Paid Back)</div>
          <div class="text-lg font-black text-emerald-700" id="stmtTotalSettled">Rs. 0.00</div>
        </div>
        <div class="bg-rose-50 border border-rose-200 rounded-xl p-3 text-center">
          <div class="text-[10px] font-bold uppercase text-rose-600">Current Balance Due</div>
          <div class="text-lg font-black text-rose-600" id="stmtBalanceDue">Rs. 0.00</div>
        </div>
      </div>

      <div class="border border-slate-200 rounded-xl overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
          <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
            <tr>
              <th class="px-3 py-2.5 whitespace-nowrap">Date &amp; Time</th>
              <th class="px-3 py-2.5">Serial #</th>
              <th class="px-3 py-2.5">Event</th>
              <th class="px-3 py-2.5 text-right">Bill Total</th>
              <th class="px-3 py-2.5 text-right">Paid Now</th>
              <th class="px-3 py-2.5 text-right">Debit (+)</th>
              <th class="px-3 py-2.5 text-right">Credit (−)</th>
              <th class="px-3 py-2.5 text-right">Balance</th>
              <th class="px-3 py-2.5">Method</th>
              <th class="px-3 py-2.5">Cashier</th>
              <th class="px-3 py-2.5">Remarks</th>
            </tr>
          </thead>
          <tbody id="stmtTableBody" class="divide-y divide-slate-100"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
let currentView = 'patients';
let currentSort = 'last_activity_date';
let currentDir = 'desc';
let reportRows = [];
let activeStatement = null;
let filtersLoaded = false;
let searchTimer = null;

function fmtMoney(v) {
  return Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapeHtml(s) {
  return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function eventBadgeHtml(type, label) {
  if (type === 'settled') return `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 whitespace-nowrap">${escapeHtml(label)}</span>`;
  if (type === 'partial_paid') return `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 whitespace-nowrap">${escapeHtml(label)}</span>`;
  if (type === 'carried_forward') return `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 whitespace-nowrap">${escapeHtml(label)}</span>`;
  return `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 whitespace-nowrap">${escapeHtml(label)}</span>`;
}

function debouncedLoad() {
  renderTable();
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => loadReport(false), 250);
}

function renderNotPaidSkeleton() {
  const kpiIds = ['kpi-unpaid-count', 'kpi-outstanding', 'kpi-total-debt', 'kpi-total-settled', 'kpi-recovery'];
  kpiIds.forEach(id => {
    const el = document.getElementById(id);
    if (el) el.innerHTML = '<div class="skeleton-box h-7 w-24 mt-1"></div>';
  });

  const tbody = document.getElementById('report-tbody');
  if (!tbody) return;
  const cols = currentView === 'ledger' ? 13 : 9;
  let rows = '';
  for (let i = 0; i < 6; i++) {
    rows += '<tr>';
    for (let c = 0; c < cols; c++) {
      rows += '<td class="px-3 py-3"><div class="skeleton-box h-4 w-full"></div></td>';
    }
    rows += '</tr>';
  }
  tbody.innerHTML = rows;
}

function switchView(view) {
  currentView = view;
  currentSort = view === 'ledger' ? 'created_at' : 'last_activity_date';
  currentDir = 'desc';

  document.getElementById('tab-patients').className = view === 'patients'
    ? 'px-3 py-1.5 text-xs font-bold rounded-lg bg-white text-blue-700 shadow-sm transition-all'
    : 'px-3 py-1.5 text-xs font-bold rounded-lg text-slate-600 hover:text-slate-800 transition-all';
  document.getElementById('tab-ledger').className = view === 'ledger'
    ? 'px-3 py-1.5 text-xs font-bold rounded-lg bg-white text-blue-700 shadow-sm transition-all'
    : 'px-3 py-1.5 text-xs font-bold rounded-lg text-slate-600 hover:text-slate-800 transition-all';

  document.getElementById('wrap-status').classList.toggle('hidden', view === 'ledger');
  document.getElementById('wrap-event').classList.toggle('hidden', view !== 'ledger');
  loadReport();
}

function changeSort(col) {
  if (currentSort === col) {
    currentDir = currentDir === 'asc' ? 'desc' : 'asc';
  } else {
    currentSort = col;
    currentDir = 'desc';
  }
  loadReport();
}

function clearFilters() {
  document.getElementById('flt-search').value = '';
  document.getElementById('flt-status').value = 'unpaid';
  document.getElementById('flt-event').value = 'all';
  document.getElementById('flt-pm').value = '0';
  document.getElementById('flt-nurse').value = '0';
  document.getElementById('flt-from').value = '';
  document.getElementById('flt-to').value = '';
  loadReport();
}

async function loadReport(showSkeleton = true) {
  const btnRefresh = document.getElementById('btn-refresh');
  const refreshIcon = document.getElementById('refresh-icon');
  if (btnRefresh) btnRefresh.disabled = true;
  if (refreshIcon) refreshIcon.classList.add('fa-spin');
  if (showSkeleton) renderNotPaidSkeleton();

  const params = new URLSearchParams({
    view: currentView,
    status: document.getElementById('flt-status').value,
    event_type: document.getElementById('flt-event').value,
    payment_method_id: document.getElementById('flt-pm').value,
    nurse_id: document.getElementById('flt-nurse').value,
    from: document.getElementById('flt-from').value,
    to: document.getElementById('flt-to').value,
    search: document.getElementById('flt-search').value.trim(),
    sort: currentSort,
    dir: currentDir,
    _t: Date.now()
  });

  try {
    const fetchPromise = fetch(`../api/reports/not-paid.php?${params.toString()}`, { cache: 'no-store' });
    const [res] = showSkeleton
      ? await Promise.all([fetchPromise, new Promise(r => setTimeout(r, 220))])
      : [await fetchPromise];
    const data = await res.json();
    if (!data.success) {
      alert(data.error || 'Failed to load not-paid report.');
      return;
    }

    if (!filtersLoaded && data.filters) {
      const pmSel = document.getElementById('flt-pm');
      (data.filters.payment_methods || []).forEach(pm => {
        pmSel.innerHTML += `<option value="${pm.id}">${escapeHtml(pm.name.toUpperCase())}</option>`;
      });
      const nSel = document.getElementById('flt-nurse');
      (data.filters.nurses || []).forEach(n => {
        nSel.innerHTML += `<option value="${n.id}">${escapeHtml(n.name)}</option>`;
      });
      filtersLoaded = true;
    }

    const k = data.kpis || {};
    document.getElementById('kpi-unpaid-count').textContent = k.unpaid_patients_count || 0;
    document.getElementById('kpi-outstanding').textContent = `Rs. ${fmtMoney(k.total_outstanding_amount)}`;
    document.getElementById('kpi-total-debt').textContent = `Rs. ${fmtMoney(k.total_debt_recorded)}`;
    document.getElementById('kpi-total-settled').textContent = `Rs. ${fmtMoney(k.total_recovered_amount)}`;
    document.getElementById('kpi-recovery').textContent = `${k.recovery_rate_percent || 0}%`;

    reportRows = data.data || [];
    renderTable();
  } catch (err) {
    console.error(err);
  } finally {
    if (refreshIcon) refreshIcon.classList.remove('fa-spin');
    if (btnRefresh) btnRefresh.disabled = false;
  }
}

function renderTable() {
  const thead = document.getElementById('report-thead');
  const tbody = document.getElementById('report-tbody');

  const q = (document.getElementById('flt-search').value || '').trim().toLowerCase().replace(/\s+/g, ' ');
  const visibleRows = q
    ? reportRows.filter(r => {
        const hay = `${r.patient_name || ''} ${r.tel || ''} ${r.dob || ''} ${r.serial || ''}`.toLowerCase().replace(/\s+/g, ' ');
        return hay.includes(q);
      })
    : reportRows;

  if (currentView === 'ledger') {
    thead.innerHTML = `
      <tr>
        <th onclick="changeSort('created_at')">Date &amp; Time</th>
        <th onclick="changeSort('serial')">Serial #</th>
        <th onclick="changeSort('patient_name')">Patient</th>
        <th>Event</th>
        <th class="text-right" onclick="changeSort('bill_total')">Bill Total</th>
        <th class="text-right">Paid Now</th>
        <th class="text-right" onclick="changeSort('debit')">Debit (+)</th>
        <th class="text-right" onclick="changeSort('credit')">Credit (−)</th>
        <th class="text-right" onclick="changeSort('running_balance')">Balance</th>
        <th>Method</th>
        <th>Cashier</th>
        <th>Remarks</th>
        <th class="text-center">Action</th>
      </tr>
    `;

    if (visibleRows.length === 0) {
      tbody.innerHTML = '<tr><td colspan="13" class="py-10 text-center text-slate-400">No ledger entries match the selected filters.</td></tr>';
      return;
    }

    tbody.innerHTML = visibleRows.map(e => `
      <tr class="hover:bg-slate-50/70">
        <td class="px-3 py-2.5 whitespace-nowrap text-slate-600">${escapeHtml(e.created_at)}</td>
        <td class="px-3 py-2.5 font-mono font-bold text-slate-700">#${e.serial}</td>
        <td class="px-3 py-2.5">
          <button onclick="openPatientLedger(${e.patient_id})" class="font-bold text-blue-700 hover:underline text-left uppercase">${escapeHtml((e.patient_name || '').toUpperCase())}</button>
        </td>
        <td class="px-3 py-2.5">${eventBadgeHtml(e.event_type, e.event_label)}</td>
        <td class="px-3 py-2.5 text-right font-mono">${fmtMoney(e.bill_total)}</td>
        <td class="px-3 py-2.5 text-right font-mono text-slate-600">${fmtMoney(e.paid_now)}</td>
        <td class="px-3 py-2.5 text-right font-mono font-bold text-rose-600">${e.debit > 0 ? '+' + fmtMoney(e.debit) : '—'}</td>
        <td class="px-3 py-2.5 text-right font-mono font-bold text-emerald-700">${e.credit > 0 ? '−' + fmtMoney(e.credit) : '—'}</td>
        <td class="px-3 py-2.5 text-right font-mono font-extrabold ${e.running_balance > 0 ? 'text-rose-700' : 'text-emerald-700'}">${fmtMoney(e.running_balance)}</td>
        <td class="px-3 py-2.5 uppercase text-[11px] text-slate-600">${escapeHtml(e.payment_method)}</td>
        <td class="px-3 py-2.5 text-slate-600">${escapeHtml(e.cashier_name)}</td>
        <td class="px-3 py-2.5 text-slate-500 max-w-[180px] truncate" title="${escapeHtml(e.remarks)}">${escapeHtml(e.remarks || '-')}</td>
        <td class="px-3 py-2.5 text-center whitespace-nowrap">
          <button onclick="openPatientLedger(${e.patient_id})" class="px-2.5 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-[11px] font-bold">
            View Ledger
          </button>
        </td>
      </tr>
    `).join('');
    return;
  }

  thead.innerHTML = `
    <tr>
      <th onclick="changeSort('patient_name')">Patient</th>
      <th>Phone</th>
      <th onclick="changeSort('unpaid_since')">Unpaid Since</th>
      <th onclick="changeSort('last_activity_date')">Last Activity</th>
      <th class="text-right" onclick="changeSort('total_debt')">Total Not Paid (Debit)</th>
      <th class="text-right" onclick="changeSort('total_settled')">Total Paid Back (Credit)</th>
      <th class="text-right" onclick="changeSort('current_balance')">Balance Due</th>
      <th class="text-center">Status</th>
      <th class="text-center">Action</th>
    </tr>
  `;

  if (visibleRows.length === 0) {
    tbody.innerHTML = '<tr><td colspan="9" class="py-10 text-center text-slate-400">No patients match the selected filters.</td></tr>';
    return;
  }

  tbody.innerHTML = visibleRows.map(p => {
    const isUnpaid = p.status === 'unpaid';
    const badge = isUnpaid
      ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Unpaid</span>'
      : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Settled</span>';
    const unpaidSince = p.unpaid_since
      ? `${p.unpaid_since.slice(0, 10)} <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 text-[10px] font-bold">${p.days_overdue}d</span>`
      : '<span class="text-slate-400">—</span>';

    return `
      <tr class="hover:bg-slate-50/70">
        <td class="px-3 py-2.5">
          <div class="font-bold text-slate-900 uppercase">${escapeHtml((p.patient_name || '').toUpperCase())} ${p.patient_status === 0 ? '<span class="ml-1 text-[10px] px-1.5 py-0.5 bg-slate-200 text-slate-600 rounded">Hidden</span>' : ''}</div>
          <div class="text-[11px] text-slate-400">DOB: ${escapeHtml(p.dob || '-')} • ${p.entry_count} entries</div>
        </td>
        <td class="px-3 py-2.5 whitespace-nowrap">
          ${p.tel ? `<a href="tel:${escapeHtml(p.tel)}" class="text-blue-600 hover:underline font-medium">${escapeHtml(p.tel)}</a>` : '-'}
        </td>
        <td class="px-3 py-2.5 whitespace-nowrap">${unpaidSince}</td>
        <td class="px-3 py-2.5 whitespace-nowrap text-slate-600">${p.last_activity_date ? p.last_activity_date.slice(0, 16) : '-'}</td>
        <td class="px-3 py-2.5 text-right font-mono text-slate-700">${fmtMoney(p.total_debt)}</td>
        <td class="px-3 py-2.5 text-right font-mono text-emerald-700">${fmtMoney(p.total_settled)}</td>
        <td class="px-3 py-2.5 text-right font-mono font-extrabold ${isUnpaid ? 'text-rose-600' : 'text-emerald-700'}">${fmtMoney(p.current_balance)}</td>
        <td class="px-3 py-2.5 text-center">${badge}</td>
        <td class="px-3 py-2.5 text-center">
          <button onclick="openPatientLedger(${p.patient_id})" class="px-2.5 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 rounded-lg text-[11px] font-bold">
            View Ledger
          </button>
        </td>
      </tr>
    `;
  }).join('');
}

async function openPatientLedger(patientId) {
  const res = await fetch(`../api/reports/not-paid.php?view=patient_detail&patient_id=${patientId}`);
  const data = await res.json();
  if (!data.success || !data.patient) {
    alert(data.error || 'Could not load patient ledger.');
    return;
  }

  activeStatement = data.patient;
  document.getElementById('stmtPatientName').textContent = (activeStatement.patient_name || '').toUpperCase();
  document.getElementById('stmtPatientMeta').textContent = `Phone: ${activeStatement.tel || 'N/A'} • DOB: ${activeStatement.dob || 'N/A'}`;
  document.getElementById('stmtTotalDebt').textContent = `Rs. ${fmtMoney(activeStatement.total_debt)}`;
  document.getElementById('stmtTotalSettled').textContent = `Rs. ${fmtMoney(activeStatement.total_settled)}`;
  document.getElementById('stmtBalanceDue').textContent = `Rs. ${fmtMoney(activeStatement.current_balance)}`;

  document.getElementById('stmtTableBody').innerHTML = [...(activeStatement.entries || [])].reverse().map(e => `
    <tr class="hover:bg-slate-50">
      <td class="px-3 py-2 whitespace-nowrap text-slate-600">${escapeHtml(e.created_at)}</td>
      <td class="px-3 py-2 font-mono font-bold">#${e.serial}</td>
      <td class="px-3 py-2">${eventBadgeHtml(e.event_type, e.event_label)}</td>
      <td class="px-3 py-2 text-right font-mono">${fmtMoney(e.bill_total)}</td>
      <td class="px-3 py-2 text-right font-mono text-slate-600">${fmtMoney(e.paid_now)}</td>
      <td class="px-3 py-2 text-right font-mono font-bold text-rose-600">${e.debit > 0 ? '+' + fmtMoney(e.debit) : '—'}</td>
      <td class="px-3 py-2 text-right font-mono font-bold text-emerald-700">${e.credit > 0 ? '−' + fmtMoney(e.credit) : '—'}</td>
      <td class="px-3 py-2 text-right font-mono font-extrabold ${e.running_balance > 0 ? 'text-rose-700' : 'text-emerald-700'}">${fmtMoney(e.running_balance)}</td>
      <td class="px-3 py-2 uppercase text-[11px] text-slate-600">${escapeHtml(e.payment_method)}</td>
      <td class="px-3 py-2 text-slate-600">${escapeHtml(e.cashier_name)}</td>
      <td class="px-3 py-2 text-slate-500">${escapeHtml(e.remarks || '-')}</td>
    </tr>
  `).join('');

  document.getElementById('patientLedgerModal').classList.remove('hidden');
}

function closePatientLedgerModal() {
  document.getElementById('patientLedgerModal').classList.add('hidden');
}

function exportPatientStatementPdf() {
  if (!activeStatement) return;
  const { jsPDF } = window.jspdf;
  const doc = new jsPDF('landscape');
  doc.setFontSize(14);
  doc.text(`Jeewaka Medical Center - Patient Not Paid Statement`, 14, 15);
  doc.setFontSize(10);
  doc.text(`Patient: ${(activeStatement.patient_name || '').toUpperCase()} | Phone: ${activeStatement.tel || 'N/A'} | DOB: ${activeStatement.dob || 'N/A'}`, 14, 22);
  doc.text(`Total Debits: Rs. ${fmtMoney(activeStatement.total_debt)} | Total Credits: Rs. ${fmtMoney(activeStatement.total_settled)} | Balance Due: Rs. ${fmtMoney(activeStatement.current_balance)}`, 14, 28);

  const headers = ['Date & Time', 'Serial', 'Event', 'Bill Total', 'Paid Now', 'Debit (+)', 'Credit (-)', 'Balance', 'Method', 'Cashier'];
  const body = [...(activeStatement.entries || [])].reverse().map(e => [
    e.created_at, `#${e.serial}`, e.event_label, fmtMoney(e.bill_total), fmtMoney(e.paid_now),
    e.debit > 0 ? '+' + fmtMoney(e.debit) : '-', e.credit > 0 ? '-' + fmtMoney(e.credit) : '-',
    fmtMoney(e.running_balance), e.payment_method.toUpperCase(), e.cashier_name
  ]);
  doc.autoTable({ head: [headers], body, startY: 33, styles: { fontSize: 7.5 }, headStyles: { fillColor: [30, 41, 59] } });
  const safeName = (activeStatement.patient_name || 'Patient').replace(/[^a-zA-Z0-9_-]/g, '_');
  doc.save(`Not_Paid_Statement_${safeName}.pdf`);
}

function exportExcel() {
  if (reportRows.length === 0) return alert('No data to export.');
  let headers, rows;
  const q = (document.getElementById('flt-search').value || '').trim().toLowerCase().replace(/\s+/g, ' ');
  const visibleRows = q
    ? reportRows.filter(r => {
        const hay = `${r.patient_name || ''} ${r.tel || ''} ${r.dob || ''} ${r.serial || ''}`.toLowerCase().replace(/\s+/g, ' ');
        return hay.includes(q);
      })
    : reportRows;

  if (currentView === 'ledger') {
    headers = ['Date & Time', 'Serial', 'Patient', 'Event', 'Bill Total', 'Paid Now', 'Debit (+)', 'Credit (-)', 'Balance', 'Method', 'Cashier', 'Remarks'];
    rows = reportRows.map(e => [e.created_at, e.serial, (e.patient_name || '').toUpperCase(), e.event_label, e.bill_total, e.paid_now, e.debit, e.credit, e.running_balance, e.payment_method, e.cashier_name, e.remarks]);
  } else {
    headers = ['Patient', 'DOB', 'Phone', 'Unpaid Since', 'Days Overdue', 'Last Activity', 'Total Debit', 'Total Credit', 'Balance Due', 'Status'];
    rows = reportRows.map(p => [(p.patient_name || '').toUpperCase(), p.dob, p.tel, p.unpaid_since || '-', p.days_overdue, p.last_activity_date, p.total_debt, p.total_settled, p.current_balance, p.status.toUpperCase()]);
  }
  const ws = XLSX.utils.aoa_to_sheet([headers, ...rows]);
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, 'NotPaidLedger');
  XLSX.writeFile(wb, `Patient_Not_Paid_${currentView}_${new Date().toISOString().slice(0, 10)}.xlsx`);
}

function exportPdf() {
  if (reportRows.length === 0) return alert('No data to export.');
  const { jsPDF } = window.jspdf;
  const doc = new jsPDF('landscape');
  doc.setFontSize(14);
  doc.text(`Jeewaka Medical Center - Patient Not Paid ${currentView === 'ledger' ? 'Ledger' : 'Summary'}`, 14, 15);
  doc.setFontSize(9);
  doc.text(`Generated on: ${new Date().toLocaleString()}`, 14, 21);

  let headers, body;
  const q = (document.getElementById('flt-search').value || '').trim().toLowerCase().replace(/\s+/g, ' ');
  const visibleRows = q
    ? reportRows.filter(r => {
        const hay = `${r.patient_name || ''} ${r.tel || ''} ${r.dob || ''} ${r.serial || ''}`.toLowerCase().replace(/\s+/g, ' ');
        return hay.includes(q);
      })
    : reportRows;

  if (currentView === 'ledger') {
    headers = ['Date', 'Serial', 'Patient', 'Event', 'Bill', 'Paid', 'Debit', 'Credit', 'Balance', 'Method'];
    body = reportRows.map(e => [e.created_at.slice(0, 16), `#${e.serial}`, (e.patient_name || '').toUpperCase(), e.event_label, fmtMoney(e.bill_total), fmtMoney(e.paid_now), e.debit > 0 ? '+' + fmtMoney(e.debit) : '-', e.credit > 0 ? '-' + fmtMoney(e.credit) : '-', fmtMoney(e.running_balance), e.payment_method.toUpperCase()]);
  } else {
    headers = ['Patient', 'Phone', 'Unpaid Since', 'Last Activity', 'Debit', 'Credit', 'Balance Due', 'Status'];
    body = reportRows.map(p => [(p.patient_name || '').toUpperCase(), p.tel || '-', p.unpaid_since ? p.unpaid_since.slice(0, 10) : '-', p.last_activity_date ? p.last_activity_date.slice(0, 10) : '-', fmtMoney(p.total_debt), fmtMoney(p.total_settled), fmtMoney(p.current_balance), p.status.toUpperCase()]);
  }
  doc.autoTable({ head: [headers], body, startY: 25, styles: { fontSize: 7.5 }, headStyles: { fillColor: [30, 41, 59] } });
  doc.save(`Patient_Not_Paid_${currentView}_${new Date().toISOString().slice(0, 10)}.pdf`);
}

document.addEventListener('DOMContentLoaded', loadReport);
</script>
