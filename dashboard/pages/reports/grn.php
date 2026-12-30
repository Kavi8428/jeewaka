<?php
// dashboard/pages/reports/grn.php - GRN Report (All GRN, By Company, By Item, Period Totals)
$pageTitle = "GRN Report";
require_once __DIR__ . '/../../includes/access_control.php';
require_access('page:reports/grn');
$extraHead = '
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <script defer src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <script defer src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script defer src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
  <style>
    .preset-chip {
      padding: 4px 10px;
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
    }
    .mode-tab {
      padding: 6px 14px;
      font-size: 0.76rem;
      font-weight: 700;
      border-radius: 0.65rem;
      border: 1px solid transparent;
      color: #475569;
      background: transparent;
      cursor: pointer;
      transition: all 0.15s;
    }
    .mode-tab:hover { background: #f1f5f9; color: #0f172a; }
    .mode-tab.active {
      background: #2563eb;
      color: #ffffff;
      box-shadow: 0 1px 3px rgba(37, 99, 235, 0.3);
    }
    .skeleton-box {
      background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
      background-size: 200% 100%;
      animation: grn-skeleton 1.4s ease-in-out infinite;
      border-radius: 4px;
    }
    @keyframes grn-skeleton {
      0% { background-position: 200% 0; }
      100% { background-position: -200% 0; }
    }
  </style>
';
?>

<div class="space-y-4 w-full min-w-0">
  <!-- Top Banner & Controls -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 sm:p-5">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-100">
          <i class="fa-solid fa-file-invoice text-base"></i>
        </div>
        <div>
          <h2 class="text-lg font-bold text-slate-800 m-0">GRN Purchase Report</h2>
        </div>
      </div>

      <!-- Date Presets & Inputs -->
      <div class="flex flex-wrap items-center gap-2">
        <div class="flex items-center gap-1 bg-slate-50 p-1 rounded-xl border border-slate-200">
          <button type="button" class="preset-chip active" onclick="setGrnPreset('this_month', this)">This Month</button>
          <button type="button" class="preset-chip" onclick="setGrnPreset('last_month', this)">Last Month</button>
          <button type="button" class="preset-chip" onclick="setGrnPreset('ytd', this)">Year to Date</button>
          <button type="button" class="preset-chip" onclick="setGrnPreset('all', this)">All Time</button>
        </div>
        <div class="flex items-center gap-1 bg-white border border-slate-200 rounded-lg px-2.5 py-1 shadow-sm">
          <span class="text-[11px] font-semibold text-slate-400">From:</span>
          <input type="date" id="grn-from" class="text-xs font-semibold text-slate-700 border-0 p-0 focus:ring-0 outline-none bg-transparent cursor-pointer">
        </div>
        <div class="flex items-center gap-1 bg-white border border-slate-200 rounded-lg px-2.5 py-1 shadow-sm">
          <span class="text-[11px] font-semibold text-slate-400">To:</span>
          <input type="date" id="grn-to" class="text-xs font-semibold text-slate-700 border-0 p-0 focus:ring-0 outline-none bg-transparent cursor-pointer">
        </div>
        <button type="button" onclick="loadGrnReport()" class="inline-flex items-center gap-1.5 px-4 py-1.5 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm">
          <i class="fa-solid fa-arrows-rotate" id="grn-refresh-icon"></i>
          <span>Generate</span>
        </button>

        <!-- Export Dropdown -->
        <div class="relative inline-block text-left" id="grnExportContainer">
          <button type="button" onclick="document.getElementById('grnExportMenu').classList.toggle('hidden')" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg border border-slate-200">
            <i class="fa-solid fa-cloud-arrow-down text-slate-600"></i>
            <span>Export</span>
            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
          </button>
          <div id="grnExportMenu" class="hidden absolute right-0 mt-1.5 w-40 rounded-xl bg-white shadow-xl border border-slate-100 z-50 py-1 text-xs">
            <a href="javascript:void(0)" onclick="exportGrnPdf()" class="flex items-center gap-2 px-3 py-2 text-slate-700 hover:bg-rose-50 hover:text-rose-600 font-medium">
              <i class="fa-solid fa-file-pdf text-rose-500"></i> Export PDF
            </a>
            <a href="javascript:void(0)" onclick="exportGrnExcel()" class="flex items-center gap-2 px-3 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-600 font-medium">
              <i class="fa-solid fa-file-excel text-emerald-500"></i> Export Excel
            </a>
            <a href="javascript:void(0)" onclick="exportGrnCsv()" class="flex items-center gap-2 px-3 py-2 text-slate-700 hover:bg-blue-50 hover:text-blue-600 font-medium">
              <i class="fa-solid fa-file-csv text-blue-500"></i> Export CSV
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Report Mode Tabs: 1. All GRN, 2. By Company, 3. By Item -->
    <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
      <div class="inline-flex items-center gap-1 bg-slate-100 p-1 rounded-xl">
        <button type="button" id="tab-all" class="mode-tab active" onclick="setReportMode('all')">1. All GRN</button>
        <button type="button" id="tab-company" class="mode-tab" onclick="setReportMode('company')">2. By Company</button>
        <button type="button" id="tab-item" class="mode-tab" onclick="setReportMode('item')">3. By Item</button>
      </div>
      <span class="text-xs text-slate-400" id="grn-mode-hint">Showing all GRNs for the selected period.</span>
    </div>
  </div>

  <!-- 4 KPI Summary Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm">
      <p class="text-[11px] font-bold uppercase text-slate-400 m-0">Total GRNs</p>
      <h3 class="text-2xl font-black text-slate-800 mt-1 m-0" id="kpi-grn-count">0</h3>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm">
      <p class="text-[11px] font-bold uppercase text-slate-400 m-0">Total Purchase Value</p>
      <h3 class="text-2xl font-black text-blue-700 mt-1 m-0" id="kpi-grn-total">Rs. 0.00</h3>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm">
      <p class="text-[11px] font-bold uppercase text-slate-400 m-0">Total Units Received</p>
      <h3 class="text-2xl font-black text-emerald-600 mt-1 m-0" id="kpi-grn-units">0</h3>
    </div>
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm">
      <p class="text-[11px] font-bold uppercase text-slate-400 m-0">Paid / Unpaid Split</p>
      <div class="mt-1 text-xs font-bold space-y-0.5">
        <div class="text-emerald-700">Paid: <span id="kpi-grn-paid">Rs. 0.00</span></div>
        <div class="text-rose-600">Unpaid: <span id="kpi-grn-unpaid">Rs. 0.00</span></div>
      </div>
    </div>
  </div>

  <!-- Table & Filters Card -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2.5">
      <input type="text" id="grn-search" oninput="debounceGrnLoad()" placeholder="Search #GRN, invoice, company..." class="flex-1 min-w-[200px] max-w-xs px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20">

      <div class="flex flex-wrap items-center gap-2">
        <div class="flex items-center gap-1 text-xs" id="wrap-company">
          <span class="text-slate-400 font-medium">Company:</span>
          <select id="grn-company" onchange="loadGrnReport()" class="text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 outline-none max-w-[190px]">
            <option value="0">All Companies</option>
          </select>
        </div>

        <div class="flex items-center gap-1 text-xs" id="wrap-item">
          <span class="text-slate-400 font-medium">Item:</span>
          <select id="grn-item" onchange="loadGrnReport()" class="text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 outline-none max-w-[210px]">
            <option value="0">All Items / Medicines</option>
          </select>
        </div>

        <div class="flex items-center gap-1 text-xs">
          <span class="text-slate-400 font-medium">Payment:</span>
          <select id="grn-pay" onchange="loadGrnReport()" class="text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-2 py-1.5 outline-none">
            <option value="">All</option>
            <option value="1">Paid</option>
            <option value="0">Unpaid</option>
          </select>
        </div>

        <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-md" id="grn-row-badge">0 GRNs</span>
      </div>
    </div>

    <div class="overflow-x-auto border border-slate-200 rounded-xl max-h-[calc(100vh-380px)] min-h-[300px]">
      <table class="w-full text-left border-collapse text-xs">
        <thead class="bg-slate-50 sticky top-0 border-b-2 border-slate-200 text-slate-600 uppercase text-[11px] font-bold">
          <tr>
            <th class="py-2.5 px-3 text-center w-10">#</th>
            <th class="py-2.5 px-3">GRN #</th>
            <th class="py-2.5 px-3">Invoice No</th>
            <th class="py-2.5 px-3">Date</th>
            <th class="py-2.5 px-3">Company</th>
            <th class="py-2.5 px-3 text-center">Items</th>
            <th class="py-2.5 px-3 text-right">Units Rcvd</th>
            <th class="py-2.5 px-3 text-center">Payment</th>
            <th class="py-2.5 px-3 text-right">Total Cost (Rs)</th>
          </tr>
        </thead>
        <tbody id="grn-report-tbody" class="divide-y divide-slate-100">
          <tr><td colspan="9" class="py-10 text-center text-slate-400">Loading GRN report...</td></tr>
        </tbody>
        <tfoot class="sticky bottom-0 bg-slate-900 text-white font-bold">
          <tr>
            <td colspan="6" class="py-2.5 px-3 text-right uppercase tracking-wider text-slate-300">Grand Summary Totals:</td>
            <td class="py-2.5 px-3 text-right text-amber-300" id="tf-grn-units">0</td>
            <td class="py-2.5 px-3"></td>
            <td class="py-2.5 px-3 text-right text-emerald-300" id="tf-grn-total">0.00</td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<script>
let grnReportRows = [];
let grnFiltersLoaded = false;
let grnMode = 'all';
let grnSearchTimer = null;

function fmtDate(d) {
  return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
}
function fmtMoney(v) {
  return Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

document.addEventListener('DOMContentLoaded', () => {
  const today = new Date();
  document.getElementById('grn-from').value = fmtDate(new Date(today.getFullYear(), today.getMonth(), 1));
  document.getElementById('grn-to').value = fmtDate(today);
  loadGrnReport();
});

document.addEventListener('click', (e) => {
  const c = document.getElementById('grnExportContainer');
  const m = document.getElementById('grnExportMenu');
  if (c && m && !c.contains(e.target)) m.classList.add('hidden');
});

function debounceGrnLoad() {
  clearTimeout(grnSearchTimer);
  grnSearchTimer = setTimeout(loadGrnReport, 300);
}

function setGrnPreset(preset, btn) {
  document.querySelectorAll('.preset-chip').forEach(el => el.classList.remove('active'));
  if (btn) btn.classList.add('active');
  const today = new Date();
  if (preset === 'this_month') {
    document.getElementById('grn-from').value = fmtDate(new Date(today.getFullYear(), today.getMonth(), 1));
    document.getElementById('grn-to').value = fmtDate(today);
  } else if (preset === 'last_month') {
    document.getElementById('grn-from').value = fmtDate(new Date(today.getFullYear(), today.getMonth() - 1, 1));
    document.getElementById('grn-to').value = fmtDate(new Date(today.getFullYear(), today.getMonth(), 0));
  } else if (preset === 'ytd') {
    document.getElementById('grn-from').value = fmtDate(new Date(today.getFullYear(), 0, 1));
    document.getElementById('grn-to').value = fmtDate(today);
  } else {
    document.getElementById('grn-from').value = '';
    document.getElementById('grn-to').value = '';
  }
  loadGrnReport();
}

function setReportMode(mode) {
  grnMode = mode;
  document.querySelectorAll('.mode-tab').forEach(el => el.classList.remove('active'));
  document.getElementById('tab-' + mode).classList.add('active');
  const hint = document.getElementById('grn-mode-hint');
  if (mode === 'all') {
    document.getElementById('grn-company').value = '0';
    document.getElementById('grn-item').value = '0';
    hint.textContent = 'Showing all GRNs for the selected period.';
  } else if (mode === 'company') {
    document.getElementById('grn-item').value = '0';
    hint.textContent = 'Select a Company below to view its GRNs and period total.';
  } else {
    document.getElementById('grn-company').value = '0';
    hint.textContent = 'Select an Item / Medicine below to view only that item\'s GRNs and period total.';
  }
  loadGrnReport();
}

function renderGrnSkeleton() {
  const tbody = document.getElementById('grn-report-tbody');
  let html = '';
  for (let i = 0; i < 8; i++) {
    html += `
      <tr>
        <td class="py-2.5 px-3"><div class="skeleton-box h-3.5 w-5 mx-auto"></div></td>
        <td class="py-2.5 px-3"><div class="skeleton-box h-3.5 w-12"></div></td>
        <td class="py-2.5 px-3"><div class="skeleton-box h-3.5 w-24"></div></td>
        <td class="py-2.5 px-3"><div class="skeleton-box h-3.5 w-20"></div></td>
        <td class="py-2.5 px-3"><div class="skeleton-box h-3.5 w-32"></div></td>
        <td class="py-2.5 px-3"><div class="skeleton-box h-3.5 w-8 mx-auto"></div></td>
        <td class="py-2.5 px-3"><div class="skeleton-box h-3.5 w-12 ml-auto"></div></td>
        <td class="py-2.5 px-3"><div class="skeleton-box h-4 w-12 mx-auto rounded-full"></div></td>
        <td class="py-2.5 px-3"><div class="skeleton-box h-3.5 w-20 ml-auto"></div></td>
      </tr>
    `;
  }
  tbody.innerHTML = html;
}

async function loadGrnReport() {
  const from = document.getElementById('grn-from').value;
  const to = document.getElementById('grn-to').value;
  const company_id = document.getElementById('grn-company').value;
  const medicine_id = document.getElementById('grn-item').value;
  const pay_status = document.getElementById('grn-pay').value;
  const search = document.getElementById('grn-search').value.trim();
  const tbody = document.getElementById('grn-report-tbody');
  const icon = document.getElementById('grn-refresh-icon');
  if (icon) icon.classList.add('fa-spin');
  renderGrnSkeleton();

  try {
    const params = new URLSearchParams({ from, to, company_id, medicine_id, pay_status, search, mode: grnMode });
    const res = await fetch(`../api/reports/grn-report.php?${params.toString()}`);
    const json = await res.json();
    if (!json.success) {
      tbody.innerHTML = `<tr><td colspan="9" class="py-10 text-center text-rose-600 font-semibold">${json.error || 'Error loading report.'}</td></tr>`;
      return;
    }

    if (!grnFiltersLoaded && json.filters) {
      const cSel = document.getElementById('grn-company');
      (json.filters.companies || []).forEach(c => { cSel.innerHTML += `<option value="${c.id}">${c.name}</option>`; });
      const mSel = document.getElementById('grn-item');
      (json.filters.medicines || []).forEach(m => { mSel.innerHTML += `<option value="${m.id}">${m.name}</option>`; });
      grnFiltersLoaded = true;
    }

    const s = json.summary || {};
    document.getElementById('kpi-grn-count').textContent = (s.total_grns || 0).toLocaleString();
    document.getElementById('kpi-grn-total').textContent = 'Rs. ' + fmtMoney(s.total_cost);
    document.getElementById('kpi-grn-units').textContent = Number(s.total_units || 0).toLocaleString();
    document.getElementById('kpi-grn-paid').textContent = 'Rs. ' + fmtMoney(s.paid_total);
    document.getElementById('kpi-grn-unpaid').textContent = 'Rs. ' + fmtMoney(s.unpaid_total);
    document.getElementById('tf-grn-units').textContent = Number(s.total_units || 0).toLocaleString();
    document.getElementById('tf-grn-total').textContent = fmtMoney(s.total_cost);

    grnReportRows = json.data || [];
    document.getElementById('grn-row-badge').textContent = `${grnReportRows.length} GRNs`;

    if (grnReportRows.length === 0) {
      tbody.innerHTML = '<tr><td colspan="9" class="py-10 text-center text-slate-400">No GRNs found for the selected filters.</td></tr>';
      return;
    }

    tbody.innerHTML = grnReportRows.map((r, i) => `
      <tr class="hover:bg-blue-50/40 transition">
        <td class="py-2.5 px-3 text-center text-slate-400 font-mono">${i + 1}</td>
        <td class="py-2.5 px-3 font-bold text-blue-700"><a href="index.php?page=inventory/grn&grn_id=${r.grn_id}" class="hover:underline">#${r.grn_id}</a></td>
        <td class="py-2.5 px-3 font-mono font-semibold text-slate-800">${r.inv_number}</td>
        <td class="py-2.5 px-3 text-slate-600 whitespace-nowrap">${r.grn_date}</td>
        <td class="py-2.5 px-3 font-semibold text-slate-800">${r.company_name}</td>
        <td class="py-2.5 px-3 text-center">${r.item_count}</td>
        <td class="py-2.5 px-3 text-right font-semibold">${Number(r.total_units).toLocaleString()}</td>
        <td class="py-2.5 px-3 text-center">${r.payment_status === 1 ? '<span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-bold text-[10px]">Paid</span>' : '<span class="px-2 py-0.5 rounded bg-rose-50 text-rose-600 font-bold text-[10px]">Unpaid</span>'}</td>
        <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-900">${fmtMoney(r.total_cost)}</td>
      </tr>
    `).join('');
  } catch (err) {
    tbody.innerHTML = '<tr><td colspan="9" class="py-10 text-center text-rose-600">Network error loading GRN report.</td></tr>';
  } finally {
    if (icon) icon.classList.remove('fa-spin');
  }
}

function exportGrnCsv() {
  document.getElementById('grnExportMenu').classList.add('hidden');
  if (!grnReportRows.length) return alert('No data to export.');
  let csv = "\uFEFF#,GRN #,Invoice No,Date,Company,Items,Units Received,Payment,Total Cost (Rs)\n";
  let sumUnits = 0, sumCost = 0;
  grnReportRows.forEach((r, i) => {
    sumUnits += Number(r.total_units || 0);
    sumCost += Number(r.total_cost || 0);
    csv += `${i+1},${r.grn_id},"${(r.inv_number||'').replace(/"/g,'""')}",${r.grn_date},"${(r.company_name||'').replace(/"/g,'""')}",${r.item_count},${r.total_units},${r.payment_status===1?'Paid':'Unpaid'},${Number(r.total_cost).toFixed(2)}\n`;
  });
  csv += `,TOTALS,,,,,${sumUnits},,${sumCost.toFixed(2)}\n`;
  const a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
  a.download = `GRN_Report_${new Date().toISOString().split('T')[0]}.csv`;
  a.click();
}

function exportGrnExcel() {
  document.getElementById('grnExportMenu').classList.add('hidden');
  if (!grnReportRows.length) return alert('No data to export.');
  const rows = grnReportRows.map((r, i) => ({
    '#': i + 1, 'GRN #': r.grn_id, 'Invoice No': r.inv_number, 'Date': r.grn_date,
    'Company': r.company_name, 'Items': r.item_count, 'Units Received': r.total_units,
    'Payment': r.payment_status === 1 ? 'Paid' : 'Unpaid', 'Total Cost (Rs)': Number(r.total_cost)
  }));
  const ws = XLSX.utils.json_to_sheet(rows);
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, 'GRN Report');
  XLSX.writeFile(wb, `GRN_Report_${new Date().toISOString().split('T')[0]}.xlsx`);
}

function exportGrnPdf() {
  document.getElementById('grnExportMenu').classList.add('hidden');
  if (!grnReportRows.length) return alert('No data to export.');
  const { jsPDF } = window.jspdf;
  const doc = new jsPDF('landscape', 'mm', 'a4');
  doc.setFontSize(13);
  doc.text('JEEWAKA MEDICAL CENTER — GRN PURCHASE REPORT', 14, 14);
  const body = grnReportRows.map((r, i) => [
    i + 1, '#' + r.grn_id, r.inv_number, r.grn_date, r.company_name,
    r.item_count, Number(r.total_units).toLocaleString(), r.payment_status === 1 ? 'Paid' : 'Unpaid', fmtMoney(r.total_cost)
  ]);
  const sumCost = grnReportRows.reduce((s, r) => s + Number(r.total_cost || 0), 0);
  body.push(['', 'TOTALS', '', '', '', '', '', '', fmtMoney(sumCost)]);
  doc.autoTable({
    startY: 20,
    head: [['#', 'GRN #', 'Invoice No', 'Date', 'Company', 'Items', 'Units', 'Payment', 'Total Cost (Rs)']],
    body,
    styles: { fontSize: 8 }
  });
  doc.save(`GRN_Report_${new Date().toISOString().split('T')[0]}.pdf`);
}
</script>
