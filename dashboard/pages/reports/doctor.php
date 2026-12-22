<?php
// pages/reports/doctor.php - Doctor Revenue Performance Report
$pageTitle = "Doctor Revenue Performance Report";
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
      max-height: calc(100vh - 400px);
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
    .report-table-container thead th.sorted-desc .sort-icon { opacity: 1; color: #2563eb; }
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
    .sticky-col-date {
      position: sticky !important;
      left: 44px;
      z-index: 10;
      background-color: #ffffff;
      box-shadow: 3px 0 6px -2px rgba(0,0,0,0.07);
      border-right: 2px solid #e2e8f0 !important;
    }
    thead th.sticky-col-idx  { z-index: 35 !important; background-color: #f8fafc !important; }
    thead th.sticky-col-date { z-index: 35 !important; background-color: #f8fafc !important; box-shadow: 3px 0 6px -2px rgba(0,0,0,0.07); border-right: 2px solid #cbd5e1 !important; }
    .report-table-container tbody tr:hover td.sticky-col-idx,
    .report-table-container tbody tr:hover td.sticky-col-date { background-color: #f8fafc !important; }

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
      padding: 3px 10px;
      font-size: 0.72rem;
      font-weight: 600;
      border-radius: 9999px;
      border: 1px solid #e2e8f0;
      background: #f8fafc;
      color: #475569;
      cursor: pointer;
      transition: all 0.15s ease-in-out;
    }
    .preset-chip:hover, .preset-chip.active {
      background: #2563eb;
      color: #ffffff;
      border-color: #2563eb;
      box-shadow: 0 1px 3px rgba(37,99,235,0.25);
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
      padding: 1px 7px;
      font-size: 0.68rem;
      font-weight: 600;
      border-radius: 9999px;
      background: #eff6ff;
      color: #1d4ed8;
      border: 1px solid #bfdbfe;
    }
  </style>
';
?>

<div class="space-y-1">

  <!-- ── Top Banner & Filters ─────────────────────────────── -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">

      <!-- Title -->
      <div>
        <div class="flex items-center gap-2">
          <div class="w-9 h-9 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center font-bold shadow-sm">
            <i class="fa-solid fa-user-doctor text-base"></i>
          </div>
          <div>
            <h3 class="text-lg font-bold text-slate-800 tracking-tight m-0">Doctor's Revenue</h2>
            <!-- <p class="text-xs text-slate-500 m-0">Grouped session fee tallies (JD, JMC, Remain) by doctor and date range.</p> -->
          </div>
        </div>
      </div>

      <!-- Filters -->
      <div class="flex flex-wrap items-start gap-2">

        <!-- Preset Chips -->
        <div class="flex items-center gap-1 bg-slate-50 p-1 rounded-xl border border-slate-200">
          <button type="button" id="pill-this_month" class="preset-chip active" onclick="setPresetDate('this_month')">This Month</button>
          <button type="button" id="pill-last_month" class="preset-chip" onclick="setPresetDate('last_month')">Last Month</button>
          <!-- <button type="button" id="pill-ytd" class="preset-chip" onclick="setPresetDate('ytd')">Year to Date</button> -->
        </div>

        <!-- Date Inputs -->
        <div class="flex items-center gap-1.5">
          <div class="flex items-center gap-1 bg-white border border-slate-200 rounded-lg px-2.5 py-1 shadow-sm">
            <span class="text-[11px] font-semibold text-slate-400">From:</span>
            <input type="date" id="date-from" class="text-xs font-semibold text-slate-700 border-0 p-0 focus:ring-0 outline-none bg-transparent cursor-pointer">
          </div>
          <div class="flex items-center gap-1 bg-white border border-slate-200 rounded-lg px-2.5 py-1 shadow-sm">
            <span class="text-[11px] font-semibold text-slate-400">To:</span>
            <input type="date" id="date-to" class="text-xs font-semibold text-slate-700 border-0 p-0 focus:ring-0 outline-none bg-transparent cursor-pointer">
          </div>
        </div>

        <!-- Generate Button -->
        <button type="button" id="btn-generate" onclick="loadDoctorReport()" class="inline-flex items-center gap-1.5 px-4 py-1.5 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition-all focus:ring-2 focus:ring-blue-500/20 active:scale-95">
          <i class="fa-solid fa-arrows-rotate" id="refresh-icon"></i>
          <span>Generate</span>
        </button>

        <!-- Export Dropdown -->
        <div class="relative inline-block text-left" id="exportDropdownContainer">
          <button type="button" onclick="toggleExportMenu()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg border border-slate-200 transition shadow-sm">
            <i class="fa-solid fa-cloud-arrow-down text-slate-600"></i>
            <span>Export</span>
            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
          </button>
          <div id="exportMenu" class="hidden absolute right-0 mt-1.5 w-44 rounded-xl bg-white shadow-xl border border-slate-100 ring-1 ring-black/5 z-50 py-1 text-xs">
            <a href="javascript:void(0)" onclick="exportToPDF()" class="flex items-center gap-2.5 px-3 py-2 text-slate-700 hover:bg-rose-50 hover:text-rose-600 font-medium">
              <i class="fa-solid fa-file-pdf text-rose-500 text-sm"></i> Export as PDF
            </a>
            <a href="javascript:void(0)" onclick="exportToExcel()" class="flex items-center gap-2.5 px-3 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-600 font-medium">
              <i class="fa-solid fa-file-excel text-emerald-500 text-sm"></i> Export as Excel (.xlsx)
            </a>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- ── KPI Cards ─────────────────────────────────────────── -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

    <!-- Sessions -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm relative overflow-hidden">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase m-0">Total Sessions</p>
          <h3 class="text-2xl font-black text-slate-800 mt-1 m-0 tracking-tight" id="kpi-sessions">0</h3>
        </div>
        <div class="w-11 h-11 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center text-lg shadow-sm">
          <i class="fa-solid fa-stethoscope"></i>
        </div>
      </div>
      <div class="mt-3 text-[11px] text-slate-500">
        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-violet-100/70 text-violet-700 font-semibold" id="kpi-date-range-label">—</span>
      </div>
      <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-violet-500 to-purple-500"></div>
    </div>

    <!-- Doctor Fee (JD) -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm relative overflow-hidden">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase m-0">Doctor Fee (JD)</p>
          <h3 class="text-2xl font-black text-slate-800 mt-1 m-0 tracking-tight" id="kpi-jd">Rs. 0.00</h3>
        </div>
        <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shadow-sm">
          <i class="fa-solid fa-user-doctor"></i>
        </div>
      </div>
      <div class="mt-3 text-[11px] text-slate-500">
        <span class="text-slate-600 font-medium">Doctor share of session fees</span>
      </div>
      <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-blue-500 to-cyan-500"></div>
    </div>

    <!-- Center Fee (JMC) -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm relative overflow-hidden">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase m-0">Center Fee (JMC)</p>
          <h3 class="text-2xl font-black text-emerald-600 mt-1 m-0 tracking-tight" id="kpi-jmc">Rs. 0.00</h3>
        </div>
        <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shadow-sm">
          <i class="fa-solid fa-hospital"></i>
        </div>
      </div>
      <div class="mt-3 text-[11px] text-slate-500">
        <span class="text-slate-600 font-medium">Medical center revenue share</span>
      </div>
      <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
    </div>

    <!-- Total Revenue -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm relative overflow-hidden">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase m-0">Total Revenue</p>
          <h3 class="text-2xl font-black text-slate-800 mt-1 m-0 tracking-tight" id="kpi-total">Rs. 0.00</h3>
        </div>
        <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg shadow-sm">
          <i class="fa-solid fa-coins"></i>
        </div>
      </div>
      <div class="mt-3 flex items-center gap-1.5 text-[11px] text-slate-500">
        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 font-medium" id="kpi-remain">Remaining: Rs. 0.00</span>
      </div>
      <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-amber-500 to-orange-500"></div>
    </div>

  </div>

  <!-- ── Table Card ─────────────────────────────────────────── -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 space-y-4">

    <!-- Search & Filter Toolbar -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">

      <!-- Search -->
      <div class="relative flex-1 max-w-sm">
        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
          <i class="fa-solid fa-magnifying-glass text-xs"></i>
        </span>
        <input type="text" id="table-search" placeholder="Search doctor, patient, nurse..." class="w-full pl-9 pr-8 py-1.5 text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
        <button type="button" id="clear-search" onclick="clearSearch()" class="hidden absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600">
          <i class="fa-solid fa-xmark text-xs"></i>
        </button>
      </div>

      <!-- Right Controls -->
      <div class="flex flex-wrap items-center gap-2.5">

        <!-- Doctor Filter -->
        <div class="flex items-center gap-1 text-xs">
          <span class="text-slate-400 font-medium">Doctor:</span>
          <select id="filter-doctor" onchange="applyFilters()" class="text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 outline-none focus:ring-2 focus:ring-blue-500/20">
            <option value="ALL">All Doctors</option>
          </select>
        </div>

        <!-- Row count badge -->
        <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2 py-1 rounded-md" id="row-count-badge">0 sessions</span>
      </div>
    </div>

    <!-- Data Table -->
    <div class="report-table-container">
      <table id="doctor-table">
        <thead>
          <tr>
            <th class="text-center sticky-col-idx" style="width:44px;min-width:44px;max-width:44px;">#</th>
            <th onclick="sortTable('session_date')" class="sticky-col-date" style="min-width:100px;">Date <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('doctor')" style="min-width:100px;">Doctor <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('nurse')" style="min-width:100px;">Nurse <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('patient_name')" style="min-width:160px;">Patient Name <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('jd')" class="text-right" style="min-width:110px;">JD <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('jmc')" class="text-right" style="min-width:110px;">JMC <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('total')" class="text-right" style="min-width:110px;">Total <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('remain')" class="text-right" style="min-width:90px;">Remaining <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('payment_method')" class="text-center" style="min-width:100px;">Payment <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('next_visit_date')" class="text-center" style="min-width:100px;">Next Visit <i class="fa-solid fa-sort sort-icon"></i></th>
          </tr>
        </thead>
        <tbody id="doctor-tbody">
          <!-- Populated by JS -->
        </tbody>
        <tfoot id="doctor-tfoot">
          <tr>
            <td colspan="5" class="text-right font-black uppercase tracking-wider text-slate-400">Grand Totals:</td>
            <td class="text-right font-black text-blue-300" id="tf-jd">0.00</td>
            <td class="text-right font-black text-emerald-400" id="tf-jmc">0.00</td>
            <td class="text-right font-black text-amber-300" id="tf-total">0.00</td>
            <td class="text-right font-black text-rose-300" id="tf-remain">0.00</td>
            <td colspan="2"></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>

</div>

<script>
// ── State ─────────────────────────────────────────────────────
let rawData      = [];
let filteredData = [];
let currentSort  = { column: 'session_date', dir: 'desc' };

// ── Date Helpers ──────────────────────────────────────────────
const fmt = (d) => {
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
};

function setPresetDate(type) {
  const now = new Date();
  let from = new Date();
  let to   = new Date();

  // Active pill highlight
  document.querySelectorAll('.preset-chip').forEach(btn => {
    btn.classList.remove('active');
  });
  const activeBtn = document.getElementById(`pill-${type}`);
  if (activeBtn) {
    activeBtn.classList.add('active');
  }

  if (type === 'today') {
    from = new Date();
    to   = new Date();
  } else if (type === 'this_month') {
    from = new Date(now.getFullYear(), now.getMonth(), 1);
    to   = new Date();
  } else if (type === 'last_month') {
    from = new Date(now.getFullYear(), now.getMonth() - 1, 1);
    to   = new Date(now.getFullYear(), now.getMonth(), 0);
  } else if (type === 'ytd') {
    from = new Date(now.getFullYear(), 0, 1);
    to   = new Date();
  }

  document.getElementById('date-from').value = fmt(from);
  document.getElementById('date-to').value   = fmt(to);

  loadDoctorReport();
}
// Alias in case invoked as setDatePreset
window.setDatePreset = setPresetDate;

// ── Init Date Defaults (This Month) ──────────────────────────
(function initDates() {
  const now = new Date();
  const firstOfMonth = new Date(now.getFullYear(), now.getMonth(), 1);
  document.getElementById('date-from').value = fmt(firstOfMonth);
  document.getElementById('date-to').value   = fmt(now);
  const thisMonthBtn = document.getElementById('pill-this_month');
  if (thisMonthBtn) thisMonthBtn.classList.add('active');
})();

// Remove active preset highlight if user manually edits the date inputs
document.getElementById('date-from').addEventListener('change', () => {
  document.querySelectorAll('.preset-chip').forEach(btn => btn.classList.remove('active'));
});
document.getElementById('date-to').addEventListener('change', () => {
  document.querySelectorAll('.preset-chip').forEach(btn => btn.classList.remove('active'));
});

// ── Currency Formatter ────────────────────────────────────────
function fmtMoney(val) {
  if (val === null || val === undefined) return '***';
  const num = parseFloat(val) || 0;
  return num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// ── Load Report ───────────────────────────────────────────────
async function loadDoctorReport() {
  const from = document.getElementById('date-from').value;
  const to   = document.getElementById('date-to').value;

  if (!from || !to) { alert('Please specify both From and To dates.'); return; }

  const icon = document.getElementById('refresh-icon');
  if (icon) icon.classList.add('fa-spin');

  renderSkeleton();

  try {
    const url = `../api/reports/doc-report.php?from=${from}&to=${to}&_t=${Date.now()}`;
    const res  = await fetch(url);
    const json = await res.json();

    if (!json.success) throw new Error(json.error || 'Failed to fetch data');

    rawData = json.data || [];
    updateKPIs(json.summary || {}, from, to, json.can_view_revenue);
    populateDoctorFilter();
    applyFilters();
  } catch (err) {
    console.error(err);
    document.getElementById('doctor-tbody').innerHTML = `
      <tr>
        <td colspan="11" class="text-center py-12 text-rose-500">
          <i class="fa-solid fa-triangle-exclamation text-2xl mb-2"></i>
          <p class="font-bold text-sm">Failed to load report</p>
          <p class="text-xs text-slate-500">${err.message}</p>
        </td>
      </tr>`;
  } finally {
    if (icon) icon.classList.remove('fa-spin');
  }
}

// ── KPI Update ────────────────────────────────────────────────
function updateKPIs(summary, from, to, canViewRevenue) {
  document.getElementById('kpi-sessions').innerText = summary.session_count || 0;
  document.getElementById('kpi-jd').innerText   = canViewRevenue ? `Rs. ${fmtMoney(summary.total_jd)}` : '***';
  document.getElementById('kpi-jmc').innerText  = canViewRevenue ? `Rs. ${fmtMoney(summary.total_jmc)}` : '***';
  document.getElementById('kpi-total').innerText = canViewRevenue ? `Rs. ${fmtMoney(summary.total_revenue)}` : '***';
  document.getElementById('kpi-remain').innerText = canViewRevenue ? `Remaining: Rs. ${fmtMoney(summary.total_remain)}` : 'Remaining: ***';
  if (from && to) {
    document.getElementById('kpi-date-range-label').innerText = `${from} → ${to}`;
  }
}

// ── Populate Doctor Filter ────────────────────────────────────
function populateDoctorFilter() {
  const sel = document.getElementById('filter-doctor');
  const cur = sel.value;
  const doctors = new Set();
  rawData.forEach(r => { if (r.doctor) doctors.add(r.doctor.trim()); });
  let html = '<option value="ALL">All Doctors</option>';
  Array.from(doctors).sort().forEach(d => { html += `<option value="${d}">${d}</option>`; });
  sel.innerHTML = html;
  if (doctors.has(cur)) sel.value = cur;
}

// ── Filters & Search ──────────────────────────────────────────
function applyFilters() {
  const search    = (document.getElementById('table-search').value || '').trim().toLowerCase();
  const docFilter = document.getElementById('filter-doctor').value;

  filteredData = rawData.filter(r => {
    const matchSearch = !search ||
      (r.doctor       || '').toLowerCase().includes(search) ||
      (r.patient_name || '').toLowerCase().includes(search) ||
      (r.nurse        || '').toLowerCase().includes(search);
    const matchDoc = docFilter === 'ALL' || (r.doctor || '').trim() === docFilter;
    return matchSearch && matchDoc;
  });

  sortDataset();
  renderTable();

  const clearBtn = document.getElementById('clear-search');
  if (clearBtn) clearBtn.classList.toggle('hidden', search.length === 0);
}

function clearSearch() {
  document.getElementById('table-search').value = '';
  applyFilters();
}

document.getElementById('table-search').addEventListener('input', applyFilters);

// ── Sorting ───────────────────────────────────────────────────
function sortTable(col) {
  if (currentSort.column === col) {
    currentSort.dir = currentSort.dir === 'asc' ? 'desc' : 'asc';
  } else {
    currentSort.column = col;
    currentSort.dir = ['session_date','doctor','nurse','patient_name','payment_method','next_visit_date'].includes(col) ? 'asc' : 'desc';
  }

  document.querySelectorAll('#doctor-table thead th').forEach(th => th.classList.remove('sorted-asc','sorted-desc'));
  const activeTh = Array.from(document.querySelectorAll('#doctor-table thead th')).find(
    th => th.getAttribute('onclick') && th.getAttribute('onclick').includes(col)
  );
  if (activeTh) {
    activeTh.classList.add(currentSort.dir === 'asc' ? 'sorted-asc' : 'sorted-desc');
    const icon = activeTh.querySelector('.sort-icon');
    if (icon) icon.className = `fa-solid ${currentSort.dir === 'asc' ? 'fa-sort-up' : 'fa-sort-down'} sort-icon`;
  }

  sortDataset();
  renderTable();
}

function sortDataset() {
  const col = currentSort.column;
  const dir = currentSort.dir === 'asc' ? 1 : -1;
  filteredData.sort((a, b) => {
    let vA = a[col], vB = b[col];
    if (typeof vA === 'string') return dir * ((vA || '').localeCompare(vB || ''));
    return dir * ((vA || 0) - (vB || 0));
  });
}

// ── Render Table ──────────────────────────────────────────────
function renderTable() {
  const tbody = document.getElementById('doctor-tbody');
  document.getElementById('row-count-badge').innerText = `${filteredData.length} sessions`;

  if (filteredData.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="11" class="text-center py-16 text-slate-400">
          <i class="fa-solid fa-folder-open text-3xl mb-2 text-slate-300"></i>
          <p class="font-bold text-sm text-slate-600">No records found</p>
          <p class="text-xs text-slate-400">Try adjusting your date range or search filters.</p>
        </td>
      </tr>`;
    updateFooters(0, 0, 0, 0);
    return;
  }

  let sumJd = 0, sumJmc = 0, sumTotal = 0, sumRemain = 0;

  const rows = filteredData.map((r, idx) => {
    sumJd     += r.jd;
    sumJmc    += r.jmc;
    sumTotal  += r.total;
    sumRemain += r.remain;

    const remainClass = r.remain > 0 ? 'text-amber-600 font-semibold' : 'text-slate-400';
    const nextVisit = r.next_visit_date
      ? `<span class="text-slate-600">${r.next_visit_date}</span>`
      : '<span class="text-slate-300">—</span>';
    const payBadge = r.payment_method
      ? `<span class="payment-badge">${r.payment_method}</span>`
      : '<span class="text-slate-300">—</span>';

    return `
      <tr>
        <td class="text-center text-slate-400 font-mono text-[11px] sticky-col-idx" style="width:44px;min-width:44px;max-width:44px;">${idx + 1}</td>
        <td class="font-mono text-slate-600 sticky-col-date" style="min-width:100px;">${r.session_date || '—'}</td>
        <td class="font-bold text-slate-800">${r.doctor || '<span class="text-slate-400">—</span>'}</td>
        <td class="text-slate-600">${r.nurse || '<span class="text-slate-400">—</span>'}</td>
        <td class="font-medium text-slate-800">${r.patient_name || '<span class="text-slate-400">—</span>'}</td>
        <td class="text-right font-mono font-bold text-blue-700">Rs. ${fmtMoney(r.jd)}</td>
        <td class="text-right font-mono font-bold text-emerald-700">Rs. ${fmtMoney(r.jmc)}</td>
        <td class="text-right font-mono font-black text-slate-900">Rs. ${fmtMoney(r.total)}</td>
        <td class="text-right font-mono ${remainClass}">Rs. ${fmtMoney(r.remain)}</td>
        <td class="text-center">${payBadge}</td>
        <td class="text-center font-mono text-[11px]">${nextVisit}</td>
      </tr>`;
  }).join('');

  tbody.innerHTML = rows;
  updateFooters(sumJd, sumJmc, sumTotal, sumRemain);
}

function updateFooters(jd, jmc, total, remain) {
  document.getElementById('tf-jd').innerText     = fmtMoney(jd);
  document.getElementById('tf-jmc').innerText    = fmtMoney(jmc);
  document.getElementById('tf-total').innerText  = fmtMoney(total);
  document.getElementById('tf-remain').innerText = fmtMoney(remain);
}

// ── Skeleton Loading ──────────────────────────────────────────
function renderSkeleton() {
  const tbody = document.getElementById('doctor-tbody');
  let html = '';
  for (let i = 0; i < 8; i++) {
    html += `<tr>
      <td class="text-center sticky-col-idx"><div class="skeleton-box h-4 w-5 mx-auto"></div></td>
      <td class="sticky-col-date"><div class="skeleton-box h-4 w-20"></div></td>
      <td><div class="skeleton-box h-4 w-14"></div></td>
      <td><div class="skeleton-box h-4 w-16"></div></td>
      <td><div class="skeleton-box h-4 w-28"></div></td>
      <td><div class="skeleton-box h-4 w-16 ml-auto"></div></td>
      <td><div class="skeleton-box h-4 w-16 ml-auto"></div></td>
      <td><div class="skeleton-box h-4 w-16 ml-auto"></div></td>
      <td><div class="skeleton-box h-4 w-14 ml-auto"></div></td>
      <td><div class="skeleton-box h-4 w-14 mx-auto"></div></td>
      <td><div class="skeleton-box h-4 w-18 mx-auto"></div></td>
    </tr>`;
  }
  tbody.innerHTML = html;
}

// ── Export Dropdown ───────────────────────────────────────────
function toggleExportMenu() {
  const menu = document.getElementById('exportMenu');
  menu.classList.toggle('hidden');
}
document.addEventListener('click', function(e) {
  const container = document.getElementById('exportDropdownContainer');
  if (container && !container.contains(e.target)) {
    document.getElementById('exportMenu').classList.add('hidden');
  }
});

// ── Export PDF ────────────────────────────────────────────────
function exportToPDF() {
  document.getElementById('exportMenu').classList.add('hidden');
  if (filteredData.length === 0) { alert('No data to export.'); return; }

  const { jsPDF } = window.jspdf;
  const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });

  const from = document.getElementById('date-from').value;
  const to   = document.getElementById('date-to').value;
  doc.setFontSize(12);
  doc.setFont('helvetica', 'bold');
  doc.text('Doctor Revenue Performance Report', 14, 15);
  doc.setFont('helvetica', 'normal');
  doc.setFontSize(8);
  doc.text(`Period: ${from} to ${to}    Generated: ${new Date().toLocaleString()}`, 14, 21);

  doc.autoTable({
    startY: 26,
    head: [['#','Date','Doctor','Nurse','Patient','JD (Rs.)','JMC (Rs.)','Total (Rs.)','Remain (Rs.)','Payment','Next Visit']],
    body: filteredData.map((r, i) => [
      i + 1,
      r.session_date || '',
      r.doctor || '',
      r.nurse || '',
      r.patient_name || '',
      fmtMoney(r.jd),
      fmtMoney(r.jmc),
      fmtMoney(r.total),
      fmtMoney(r.remain),
      r.payment_method || '',
      r.next_visit_date || ''
    ]),
    styles: { fontSize: 7, cellPadding: 2 },
    headStyles: { fillColor: [37, 99, 235], textColor: 255, fontStyle: 'bold' },
    alternateRowStyles: { fillColor: [248, 250, 252] },
    columnStyles: { 5: { halign: 'right' }, 6: { halign: 'right' }, 7: { halign: 'right' }, 8: { halign: 'right' } }
  });

  doc.save(`Doctor_Revenue_Report_${from}_to_${to}.pdf`);
}

// ── Export Excel ──────────────────────────────────────────────
function exportToExcel() {
  document.getElementById('exportMenu').classList.add('hidden');
  if (filteredData.length === 0) { alert('No data to export.'); return; }

  const from = document.getElementById('date-from').value;
  const to   = document.getElementById('date-to').value;

  const wsData = [
    ['#','Date','Doctor','Nurse','Patient Name','Doctor Fee JD (Rs.)','Center Fee JMC (Rs.)','Total Revenue (Rs.)','Remaining (Rs.)','Payment Method','Next Visit Date'],
    ...filteredData.map((r, i) => [
      i + 1,
      r.session_date || '',
      r.doctor || '',
      r.nurse || '',
      r.patient_name || '',
      parseFloat(r.jd || 0),
      parseFloat(r.jmc || 0),
      parseFloat(r.total || 0),
      parseFloat(r.remain || 0),
      r.payment_method || '',
      r.next_visit_date || ''
    ])
  ];

  const ws = XLSX.utils.aoa_to_sheet(wsData);
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, 'Doctor Revenue');
  XLSX.writeFile(wb, `Doctor_Revenue_Report_${from}_to_${to}.xlsx`);
}

// ── Initial Load ──────────────────────────────────────────────
loadDoctorReport();
</script>
