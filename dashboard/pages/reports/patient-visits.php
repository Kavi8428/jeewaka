<?php
// pages/reports/patient-visits.php - Patient Visit / Clinical Report
$pageTitle = "Patient Visit Report";

require_once __DIR__ . '/../../includes/access_control.php';
$canViewRevenue = can_access('action:view_revenue');

$extraHead = '
  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <!-- SheetJS (Excel export) -->
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <!-- jsPDF & AutoTable (PDF export) -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
  <style>
    /* ── Table Container ─────────────────────────────────── */
    .report-table-container {
      max-height: calc(100vh - 380px);
      min-height: 380px;
      overflow-y: auto;
      overflow-x: auto;
      border: 1px solid #e2e8f0;
      border-radius: 0.75rem;
      background: #ffffff;
      position: relative;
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
      transition: background-color 0.15s;
    }
    .report-table-container thead th:hover { background: #f1f5f9; color: #0f172a; }
    .report-table-container thead th .sort-icon { margin-left: 4px; opacity: 0.3; font-size: 0.68rem; }
    .report-table-container thead th.sorted-asc .sort-icon,
    .report-table-container thead th.sorted-desc .sort-icon { opacity: 1; color: #0284c7; }
    .report-table-container tbody td {
      padding: 8px 8px;
      border-bottom: 1px solid #f1f5f9;
      border-right: 1px solid #f8fafc;
      font-size: 0.75rem;
      color: #1e293b;
      vertical-align: middle;
      white-space: nowrap;
    }
    .report-table-container tbody tr:hover { background-color: #f8fafc; }

    /* ── Sticky Columns ──────────────────────────────────── */
    .sticky-col-idx {
      position: sticky !important;
      left: 0;
      z-index: 10;
      background-color: #ffffff;
    }
    .sticky-col-serial {
      position: sticky !important;
      left: 44px;
      z-index: 10;
      background-color: #ffffff;
      box-shadow: 3px 0 6px -2px rgba(0,0,0,0.07);
      border-right: 2px solid #e2e8f0 !important;
    }
    thead th.sticky-col-idx  { z-index: 35 !important; background-color: #f8fafc !important; }
    thead th.sticky-col-serial { z-index: 35 !important; background-color: #f8fafc !important; box-shadow: 3px 0 6px -2px rgba(0,0,0,0.07); border-right: 2px solid #cbd5e1 !important; }
    .report-table-container tbody tr:hover td.sticky-col-idx,
    .report-table-container tbody tr:hover td.sticky-col-serial { background-color: #f8fafc !important; }

    /* ── Sticky Footer ───────────────────────────────────── */
    .report-table-container tfoot td {
      position: sticky;
      bottom: 0;
      z-index: 15;
      background: #0f172a;
      color: #ffffff;
      padding: 10px 8px;
      font-size: 0.76rem;
      font-weight: 700;
      border-top: 2px solid #334155;
      white-space: nowrap;
    }

    /* ── Preset Chips ────────────────────────────────────── */
    .preset-chip {
      padding: 4px 12px;
      font-size: 0.75rem;
      font-weight: 600;
      border-radius: 9999px;
      border: 1px solid #e2e8f0;
      background: #f8fafc;
      color: #475569;
      cursor: pointer;
      transition: all 0.15s ease-in-out;
    }
    .preset-chip:hover, .preset-chip.active {
      background: #0284c7;
      color: #ffffff;
      border-color: #0284c7;
      box-shadow: 0 1px 3px rgba(2,132,199,0.25);
    }

    /* ── Skeleton ────────────────────────────────────────── */
    .skeleton-box {
      background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
      background-size: 200% 100%;
      animation: skeleton-loading 1.5s infinite;
      border-radius: 4px;
    }
    @keyframes skeleton-loading {
      0%   { background-position: 200% 0; }
      100% { background-position: -200% 0; }
    }

    /* ── Payment badge ───────────────────────────────────── */
    .payment-badge {
      display: inline-block;
      padding: 2px 8px;
      font-size: 0.68rem;
      font-weight: 600;
      border-radius: 9999px;
      background: #f0f9ff;
      color: #0369a1;
      border: 1px solid #bae6fd;
    }
  </style>
';
?>

<div class="space-y-4">

  <!-- ── Top Banner & Filters ─────────────────────────────── -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">

      <!-- Title & Icon -->
      <div>
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center font-bold shadow-sm">
            <i class="fa fa-hospital-user text-lg"></i>
          </div>
          <div>
            <h1 class="text-xl font-bold text-slate-800 leading-tight">Patient Visit Report</h1>
            <p class="text-xs text-slate-500 mt-0.5">Clinical consultation visits, patient records, and fee allocations</p>
          </div>
        </div>
      </div>

      <!-- Actions: Search & Export -->
      <div class="flex flex-wrap items-center gap-2">
        <div class="relative">
          <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
          <input
            type="text"
            id="searchInput"
            placeholder="Search patient, doctor, serial..."
            class="pl-8 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 w-60 bg-slate-50/50"
          />
        </div>

        <button
          onclick="exportExcel()"
          class="flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold rounded-xl border border-emerald-200 transition-colors shadow-sm"
        >
          <i class="fa fa-file-excel text-emerald-600"></i>
          Excel
        </button>

        <button
          onclick="exportPDF()"
          class="flex items-center gap-1.5 px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold rounded-xl border border-rose-200 transition-colors shadow-sm"
        >
          <i class="fa fa-file-pdf text-rose-600"></i>
          PDF
        </button>

        <button
          onclick="exportCSV()"
          class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl border border-slate-200 transition-colors shadow-sm"
        >
          <i class="fa fa-file-csv text-slate-500"></i>
          CSV
        </button>
      </div>

    </div>

    <!-- Date Range & Preset Chips -->
    <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-semibold text-slate-500">Quick Filters:</span>
        <button class="preset-chip active" id="btn-this-month" onclick="setPreset('this-month')">This Month</button>
        <button class="preset-chip" id="btn-last-month" onclick="setPreset('last-month')">Last Month</button>
        <button class="preset-chip" id="btn-ytd" onclick="setPreset('ytd')">Year to Date</button>
      </div>

      <div class="flex items-center gap-2">
        <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-1">
          <label class="text-xs font-semibold text-slate-500">From:</label>
          <input
            type="date"
            id="inputFrom"
            class="text-xs bg-transparent border-0 font-medium text-slate-700 focus:outline-none cursor-pointer"
            onchange="onDateInputChange()"
          />
        </div>
        <span class="text-slate-400 text-xs font-bold">→</span>
        <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-1">
          <label class="text-xs font-semibold text-slate-500">To:</label>
          <input
            type="date"
            id="inputTo"
            class="text-xs bg-transparent border-0 font-medium text-slate-700 focus:outline-none cursor-pointer"
            onchange="onDateInputChange()"
          />
        </div>
        <button
          onclick="loadReportData()"
          class="flex items-center gap-1 px-3 py-1.5 bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold rounded-xl transition-colors shadow-sm"
        >
          <i class="fa fa-rotate text-xs"></i>
          Apply
        </button>
      </div>
    </div>
  </div>

  <!-- ── Metric Cards ─────────────────────────────────────── -->
  <div class="grid grid-cols-2 sm:grid-cols-3 <?php echo $canViewRevenue ? 'lg:grid-cols-5' : 'lg:grid-cols-1'; ?> gap-3">

    <!-- Card 1: Total Visits -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
        <i class="fa fa-users text-sm"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-slate-500 truncate">Total Visits</p>
        <p class="text-lg font-bold text-slate-800 leading-tight" id="cardVisits">-</p>
      </div>
    </div>

    <?php if ($canViewRevenue): ?>
    <!-- Card 2: Doctor Fees (JD) -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center shrink-0">
        <i class="fa fa-user-doctor text-sm"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-slate-500 truncate">Doctor Fees (JD)</p>
        <p class="text-lg font-bold text-violet-700 leading-tight" id="cardJD">-</p>
      </div>
    </div>

    <!-- Card 3: Center Fees (JMC) -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
        <i class="fa fa-hospital text-sm"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-slate-500 truncate">Center Fees (JMC)</p>
        <p class="text-lg font-bold text-blue-700 leading-tight" id="cardJMC">-</p>
      </div>
    </div>

    <!-- Card 4: Remaining Due -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
        <i class="fa fa-clock-rotate-left text-sm"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-slate-500 truncate">Remaining Due</p>
        <p class="text-lg font-bold text-rose-600 leading-tight" id="cardRemain">-</p>
      </div>
    </div>

    <!-- Card 5: Total Revenue -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm flex items-center gap-3 col-span-2 sm:col-span-1">
      <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
        <i class="fa fa-coins text-sm"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-slate-500 truncate">Total Revenue</p>
        <p class="text-lg font-bold text-emerald-700 leading-tight" id="cardRevenue">-</p>
      </div>
    </div>
    <?php endif; ?>

  </div>

  <!-- ── Table Container ──────────────────────────────────── -->
  <div class="report-table-container shadow-sm">
    <table id="reportTable">
      <thead>
        <tr>
          <th class="sticky-col-idx" style="width:40px; text-align:center;">#</th>
          <th class="sticky-col-serial" onclick="sortBy('serial')" style="width:75px;">
            Serial <i class="fa fa-sort sort-icon" id="sort-serial"></i>
          </th>
          <th onclick="sortBy('session_date')">
            Date <i class="fa fa-sort sort-icon" id="sort-session_date"></i>
          </th>
          <th onclick="sortBy('patient_name')">
            Patient Name <i class="fa fa-sort sort-icon" id="sort-patient_name"></i>
          </th>
          <th onclick="sortBy('doctor')">
            Doctor <i class="fa fa-sort sort-icon" id="sort-doctor"></i>
          </th>
          <th onclick="sortBy('cn_code')">
            CN <i class="fa fa-sort sort-icon" id="sort-cn_code"></i>
          </th>
          <th onclick="sortBy('pn_code')">
            PN <i class="fa fa-sort sort-icon" id="sort-pn_code"></i>
          </th>
          <?php if ($canViewRevenue): ?>
          <th onclick="sortBy('jd')" style="text-align:right;">
            JD (Rs) <i class="fa fa-sort sort-icon" id="sort-jd"></i>
          </th>
          <th onclick="sortBy('jmc')" style="text-align:right;">
            JMC (Rs) <i class="fa fa-sort sort-icon" id="sort-jmc"></i>
          </th>
          <th onclick="sortBy('total')" style="text-align:right;">
            Total (Rs) <i class="fa fa-sort sort-icon" id="sort-total"></i>
          </th>
          <th onclick="sortBy('remain')" style="text-align:right;">
            Remain (Rs) <i class="fa fa-sort sort-icon" id="sort-remain"></i>
          </th>
          <?php endif; ?>
          <th onclick="sortBy('payment_method')">
            Payment <i class="fa fa-sort sort-icon" id="sort-payment_method"></i>
          </th>
          <th onclick="sortBy('next_visit_date')">
            Next Visit <i class="fa fa-sort sort-icon" id="sort-next_visit_date"></i>
          </th>
        </tr>
      </thead>
      <tbody id="tableBody">
        <!-- Rows dynamically injected here -->
      </tbody>
      <tfoot id="tableFoot" style="display:none;">
        <tr>
          <td class="sticky-col-idx" style="text-align:center; background:#0f172a;">-</td>
          <td class="sticky-col-serial" style="background:#0f172a;">TOTALS</td>
          <td>-</td>
          <td id="footSessionCount">-</td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
          <?php if ($canViewRevenue): ?>
          <td id="footJD" style="text-align:right;">0.00</td>
          <td id="footJMC" style="text-align:right;">0.00</td>
          <td id="footTotal" style="text-align:right;">0.00</td>
          <td id="footRemain" style="text-align:right;">0.00</td>
          <?php endif; ?>
          <td>-</td>
          <td>-</td>
        </tr>
      </tfoot>
    </table>
  </div>

  <!-- Status / Info Bar -->
  <div class="flex items-center justify-between text-xs text-slate-500 px-1">
    <span id="recordCountInfo">Loading...</span>
    <span id="dateRangeInfo"></span>
  </div>

</div>

<script>
// ── State ──────────────────────────────────────────────────
const canViewRevenue = <?php echo json_encode($canViewRevenue); ?>;
let rawData = [];
let filteredData = [];
let sortField = 'session_date';
let sortDirection = 'desc';

// ── Helpers ────────────────────────────────────────────────
function formatLKR(val) {
  const num = parseFloat(val) || 0;
  return 'Rs ' + num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatDate(d) {
  const year = d.getFullYear();
  const month = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

// ── Preset Dates ───────────────────────────────────────────
function setPreset(preset) {
  document.querySelectorAll('.preset-chip').forEach(b => b.classList.remove('active'));
  const now = new Date();
  let fromDate, toDate;

  if (preset === 'this-month') {
    document.getElementById('btn-this-month').classList.add('active');
    fromDate = new Date(now.getFullYear(), now.getMonth(), 1);
    toDate = now;
  } else if (preset === 'last-month') {
    document.getElementById('btn-last-month').classList.add('active');
    fromDate = new Date(now.getFullYear(), now.getMonth() - 1, 1);
    toDate = new Date(now.getFullYear(), now.getMonth(), 0);
  } else if (preset === 'ytd') {
    document.getElementById('btn-ytd').classList.add('active');
    fromDate = new Date(now.getFullYear(), 0, 1);
    toDate = now;
  }

  document.getElementById('inputFrom').value = formatDate(fromDate);
  document.getElementById('inputTo').value = formatDate(toDate);
  loadReportData();
}

function onDateInputChange() {
  document.querySelectorAll('.preset-chip').forEach(b => b.classList.remove('active'));
}

// ── Loading Skeleton ───────────────────────────────────────
function showSkeleton() {
  const tbody = document.getElementById('tableBody');
  document.getElementById('tableFoot').style.display = 'none';
  tbody.innerHTML = '';
  const colCount = canViewRevenue ? 12 : 8;
  for (let i = 0; i < 8; i++) {
    const tr = document.createElement('tr');
    let cellsHtml = `
      <td class="sticky-col-idx"><div class="skeleton-box h-4 w-6 mx-auto"></div></td>
      <td class="sticky-col-serial"><div class="skeleton-box h-4 w-12"></div></td>
      <td><div class="skeleton-box h-4 w-20"></div></td>
      <td><div class="skeleton-box h-4 w-32"></div></td>
      <td><div class="skeleton-box h-4 w-20"></div></td>
      <td><div class="skeleton-box h-4 w-16"></div></td>
    `;
    if (canViewRevenue) {
      cellsHtml += `
        <td><div class="skeleton-box h-4 w-16 ml-auto"></div></td>
        <td><div class="skeleton-box h-4 w-16 ml-auto"></div></td>
        <td><div class="skeleton-box h-4 w-20 ml-auto"></div></td>
        <td><div class="skeleton-box h-4 w-16 ml-auto"></div></td>
      `;
    }
    cellsHtml += `
      <td><div class="skeleton-box h-4 w-16"></div></td>
      <td><div class="skeleton-box h-4 w-20"></div></td>
    `;
    tr.innerHTML = cellsHtml;
    tbody.appendChild(tr);
  }
}

// ── Fetch Data from API ────────────────────────────────────
function loadReportData() {
  const from = document.getElementById('inputFrom').value;
  const to = document.getElementById('inputTo').value;

  showSkeleton();
  document.getElementById('recordCountInfo').textContent = 'Fetching visits...';

  const url = `../api/reports/patient-visits.php?from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}&_t=${Date.now()}`;

  fetch(url)
    .then(res => res.json())
    .then(res => {
      if (!res.success) {
        throw new Error(res.error || 'Failed to fetch report data');
      }

      rawData = res.data || [];
      const summary = res.summary || {};

      // Update Metric Cards
      document.getElementById('cardVisits').textContent = (summary.session_count || 0).toLocaleString();
      if (canViewRevenue) {
        if (document.getElementById('cardJD')) document.getElementById('cardJD').textContent = formatLKR(summary.total_jd || 0);
        if (document.getElementById('cardJMC')) document.getElementById('cardJMC').textContent = formatLKR(summary.total_jmc || 0);
        if (document.getElementById('cardRemain')) document.getElementById('cardRemain').textContent = formatLKR(summary.total_remain || 0);
        if (document.getElementById('cardRevenue')) document.getElementById('cardRevenue').textContent = formatLKR(summary.total_revenue || 0);
      }

      document.getElementById('dateRangeInfo').textContent = `Period: ${from} to ${to}`;

      applyFilterAndRender();
    })
    .catch(err => {
      console.error('Error:', err);
      const tbody = document.getElementById('tableBody');
      const colspan = canViewRevenue ? 13 : 9;
      tbody.innerHTML = `
        <tr>
          <td colspan="${colspan}" class="text-center py-10 text-rose-500 font-medium">
            <i class="fa fa-triangle-exclamation mr-2"></i> Error loading report: ${err.message}
          </td>
        </tr>
      `;
      document.getElementById('recordCountInfo').textContent = 'Error loading records';
    });
}

// ── Filter & Sort ──────────────────────────────────────────
function applyFilterAndRender() {
  const query = document.getElementById('searchInput').value.trim().toLowerCase();

  filteredData = rawData.filter(item => {
    if (!query) return true;
    return (
      (item.serial && item.serial.toString().toLowerCase().includes(query)) ||
      (item.patient_name && item.patient_name.toLowerCase().includes(query)) ||
      (item.doctor && item.doctor.toLowerCase().includes(query)) ||
      (item.nurse && item.nurse.toLowerCase().includes(query)) ||
      (item.payment_method && item.payment_method.toLowerCase().includes(query)) ||
      (item.session_date && item.session_date.toLowerCase().includes(query))
    );
  });

  // Sort
  filteredData.sort((a, b) => {
    let valA = a[sortField];
    let valB = b[sortField];

    if (['jd', 'jmc', 'total', 'remain'].includes(sortField)) {
      valA = parseFloat(valA) || 0;
      valB = parseFloat(valB) || 0;
      return sortDirection === 'asc' ? valA - valB : valB - valA;
    }

    valA = (valA || '').toString().toLowerCase();
    valB = (valB || '').toString().toLowerCase();

    if (valA < valB) return sortDirection === 'asc' ? -1 : 1;
    if (valA > valB) return sortDirection === 'asc' ? 1 : -1;
    return 0;
  });

  renderTable();
}

function sortBy(field) {
  if (sortField === field) {
    sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
  } else {
    sortField = field;
    sortDirection = 'asc';
  }

  // Update sort icons
  document.querySelectorAll('thead th').forEach(th => th.classList.remove('sorted-asc', 'sorted-desc'));
  document.querySelectorAll('.sort-icon').forEach(icon => {
    icon.className = 'fa fa-sort sort-icon';
  });

  const headerTh = document.getElementById(`sort-${field}`)?.parentElement;
  if (headerTh) {
    headerTh.classList.add(sortDirection === 'asc' ? 'sorted-asc' : 'sorted-desc');
    const icon = document.getElementById(`sort-${field}`);
    if (icon) {
      icon.className = `fa fa-sort-${sortDirection === 'asc' ? 'up' : 'down'} sort-icon`;
    }
  }

  applyFilterAndRender();
}

// ── Render Table ───────────────────────────────────────────
function renderTable() {
  const tbody = document.getElementById('tableBody');
  tbody.innerHTML = '';
  const colspan = canViewRevenue ? 13 : 9;

  if (filteredData.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="${colspan}" class="text-center py-12 text-slate-400">
          <i class="fa fa-folder-open text-2xl mb-2 block"></i>
          No patient visits found for the selected period
        </td>
      </tr>
    `;
    document.getElementById('tableFoot').style.display = 'none';
    document.getElementById('recordCountInfo').textContent = 'Showing 0 records';
    return;
  }

  let sumJD = 0, sumJMC = 0, sumTotal = 0, sumRemain = 0;

  filteredData.forEach((row, idx) => {
    if (canViewRevenue) {
      sumJD += parseFloat(row.jd || 0);
      sumJMC += parseFloat(row.jmc || 0);
      sumTotal += parseFloat(row.total || 0);
      sumRemain += parseFloat(row.remain || 0);
    }

    const payBadge = row.payment_method
      ? `<span class="payment-badge">${row.payment_method}</span>`
      : '<span class="text-slate-400 text-xs">-</span>';

    const remainHtml = (parseFloat(row.remain || 0) > 0)
      ? `<span class="text-rose-600 font-bold">${parseFloat(row.remain).toFixed(2)}</span>`
      : `<span class="text-slate-400">0.00</span>`;

    const tr = document.createElement('tr');
    let rowContent = `
      <td class="sticky-col-idx text-center text-slate-400 font-medium">${idx + 1}</td>
      <td class="sticky-col-serial font-mono font-bold text-sky-700">${row.serial || '-'}</td>
      <td class="font-medium text-slate-600">${row.session_date || '-'}</td>
      <td class="font-semibold text-slate-800">${row.patient_name || '-'}</td>
      <td><span class="inline-block px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-medium text-xs">${row.doctor || '-'}</span></td>
      <td><span class="inline-block px-2 py-0.5 rounded-lg bg-sky-50 text-sky-700 font-bold text-xs">${row.cn_code || '-'}</span></td>
      <td><span class="inline-block px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 font-bold text-xs">${row.pn_code || '-'}</span></td>
    `;

    if (canViewRevenue) {
      rowContent += `
        <td style="text-align:right;" class="font-mono text-violet-700">${parseFloat(row.jd || 0).toFixed(2)}</td>
        <td style="text-align:right;" class="font-mono text-blue-700">${parseFloat(row.jmc || 0).toFixed(2)}</td>
        <td style="text-align:right;" class="font-mono font-bold text-slate-900">${parseFloat(row.total || 0).toFixed(2)}</td>
        <td style="text-align:right;" class="font-mono">${remainHtml}</td>
      `;
    }

    rowContent += `
      <td>${payBadge}</td>
      <td class="text-slate-500">${row.next_visit_date || '-'}</td>
    `;

    tr.innerHTML = rowContent;
    tbody.appendChild(tr);
  });

  // Footer Totals
  document.getElementById('tableFoot').style.display = 'table-footer-group';
  document.getElementById('footSessionCount').textContent = `${filteredData.length} visits`;
  if (canViewRevenue) {
    if (document.getElementById('footJD')) document.getElementById('footJD').textContent = formatLKR(sumJD);
    if (document.getElementById('footJMC')) document.getElementById('footJMC').textContent = formatLKR(sumJMC);
    if (document.getElementById('footTotal')) document.getElementById('footTotal').textContent = formatLKR(sumTotal);
    if (document.getElementById('footRemain')) document.getElementById('footRemain').textContent = formatLKR(sumRemain);
  }

  document.getElementById('recordCountInfo').textContent = `Showing ${filteredData.length} of ${rawData.length} records`;
}

// ── Search Input Event ─────────────────────────────────────
document.getElementById('searchInput').addEventListener('input', applyFilterAndRender);

// ── Export: Excel ──────────────────────────────────────────
function exportExcel() {
  if (filteredData.length === 0) {
    alert('No data to export');
    return;
  }

  const exportRows = filteredData.map((r, i) => {
    const item = {
      '#': i + 1,
      'Serial': r.serial,
      'Date': r.session_date,
      'Patient Name': r.patient_name,
      'Doctor': r.doctor,
      'Nurse': r.nurse
    };

    if (canViewRevenue) {
      item['Doctor Fee (JD)'] = parseFloat(r.jd || 0);
      item['Center Fee (JMC)'] = parseFloat(r.jmc || 0);
      item['Total (Rs)'] = parseFloat(r.total || 0);
      item['Remain (Rs)'] = parseFloat(r.remain || 0);
    }

    item['Payment Method'] = r.payment_method || '';
    item['Next Visit'] = r.next_visit_date || '';
    return item;
  });

  const worksheet = XLSX.utils.json_to_sheet(exportRows);
  const workbook = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(workbook, worksheet, 'Patient Visits');

  const from = document.getElementById('inputFrom').value;
  const to = document.getElementById('inputTo').value;
  XLSX.writeFile(workbook, `Patient_Visit_Report_${from}_to_${to}.xlsx`);
}

// ── Export: CSV ────────────────────────────────────────────
function exportCSV() {
  if (filteredData.length === 0) {
    alert('No data to export');
    return;
  }

  let headers = ['#', 'Serial', 'Date', 'Patient Name', 'Doctor', 'Nurse'];
  if (canViewRevenue) {
    headers.push('Doctor Fee (JD)', 'Center Fee (JMC)', 'Total', 'Remain');
  }
  headers.push('Payment Method', 'Next Visit');

  const rows = filteredData.map((r, i) => {
    let row = [
      i + 1,
      `"${r.serial || ''}"`,
      `"${r.session_date || ''}"`,
      `"${(r.patient_name || '').replace(/"/g, '""')}"`,
      `"${r.doctor || ''}"`,
      `"${r.nurse || ''}"`
    ];

    if (canViewRevenue) {
      row.push(
        parseFloat(r.jd || 0).toFixed(2),
        parseFloat(r.jmc || 0).toFixed(2),
        parseFloat(r.total || 0).toFixed(2),
        parseFloat(r.remain || 0).toFixed(2)
      );
    }

    row.push(
      `"${r.payment_method || ''}"`,
      `"${r.next_visit_date || ''}"`
    );
    return row;
  });

  let csvContent = "data:text/csv;charset=utf-8," 
    + [headers.join(','), ...rows.map(e => e.join(','))].join('\n');

  const encodedUri = encodeURI(csvContent);
  const link = document.createElement('a');
  link.setAttribute('href', encodedUri);
  const from = document.getElementById('inputFrom').value;
  const to = document.getElementById('inputTo').value;
  link.setAttribute('download', `Patient_Visit_Report_${from}_to_${to}.csv`);
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
}

// ── Export: PDF ────────────────────────────────────────────
function exportPDF() {
  if (filteredData.length === 0) {
    alert('No data to export');
    return;
  }

  const { jsPDF } = window.jspdf;
  const doc = new jsPDF('l', 'mm', 'a4');

  const from = document.getElementById('inputFrom').value;
  const to = document.getElementById('inputTo').value;

  doc.setFontSize(14);
  doc.setTextColor(30, 41, 59);
  doc.text('Jeewaka Medical Center - Patient Visit Report', 14, 15);

  doc.setFontSize(9);
  doc.setTextColor(100, 116, 139);
  doc.text(`Period: ${from} to ${to} | Generated on: ${new Date().toLocaleString()}`, 14, 21);

  let headCols = ['#', 'Serial', 'Date', 'Patient Name', 'Doc', 'Nurse'];
  if (canViewRevenue) {
    headCols.push('JD (Rs)', 'JMC (Rs)', 'Total (Rs)', 'Remain');
  }
  headCols.push('Pay Method', 'Next Visit');

  const tableData = filteredData.map((r, i) => {
    let row = [
      i + 1,
      r.serial || '',
      r.session_date || '',
      r.patient_name || '',
      r.doctor || '',
      r.nurse || ''
    ];

    if (canViewRevenue) {
      row.push(
        parseFloat(r.jd || 0).toFixed(2),
        parseFloat(r.jmc || 0).toFixed(2),
        parseFloat(r.total || 0).toFixed(2),
        parseFloat(r.remain || 0).toFixed(2)
      );
    }

    row.push(
      r.payment_method || '',
      r.next_visit_date || ''
    );
    return row;
  });

  const colStyles = canViewRevenue ? {
    6: { halign: 'right' },
    7: { halign: 'right' },
    8: { halign: 'right' },
    9: { halign: 'right' }
  } : {};

  doc.autoTable({
    startY: 25,
    head: [headCols],
    body: tableData,
    theme: 'grid',
    headStyles: { fillColor: [15, 23, 42], textColor: [255, 255, 255], fontSize: 8 },
    bodyStyles: { fontSize: 7.5 },
    alternateRowStyles: { fillColor: [248, 250, 252] },
    columnStyles: colStyles
  });

  doc.save(`Patient_Visit_Report_${from}_to_${to}.pdf`);
}

// ── Initial Setup ──────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  setPreset('this-month');
});
</script>
