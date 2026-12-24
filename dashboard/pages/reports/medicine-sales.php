<?php
// pages/reports/medicine-sales.php - Medicine Sales & Profit Report
$pageTitle = "Medicine Sales & Profit Report";
require_once __DIR__ . '/../../includes/access_control.php';
require_access('page:reports/medicine-sales');
$canViewRevenue = can_access('action:view_revenue');
$extraHead = '
  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <!-- XLSX (SheetJS) -->
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <!-- jsPDF & AutoTable -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
  <style>
    .report-table-container {
      max-height: calc(100vh - 360px);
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
    .report-table-container thead th:hover {
      background: #f1f5f9;
      color: #0f172a;
    }
    .report-table-container thead th .sort-icon {
      margin-left: 4px;
      opacity: 0.3;
      font-size: 0.68rem;
    }
    .report-table-container thead th.sorted-asc .sort-icon,
    .report-table-container thead th.sorted-desc .sort-icon {
      opacity: 1;
      color: #2563eb;
    }
    .report-table-container tbody td {
      padding: 8px 8px;
      border-bottom: 1px solid #f1f5f9;
      border-right: 1px solid #f8fafc;
      font-size: 0.75rem;
      color: #1e293b;
      vertical-align: middle;
      white-space: nowrap;
    }
    .report-table-container tbody tr:hover {
      background-color: #f8fafc;
    }

    /* Sticky Left Columns (# and Brand Name) */
    .sticky-col-idx {
      position: sticky !important;
      left: 0;
      z-index: 10;
      background-color: #ffffff;
    }
    .sticky-col-brand {
      position: sticky !important;
      left: 44px;
      z-index: 10;
      background-color: #ffffff;
      box-shadow: 3px 0 6px -2px rgba(0, 0, 0, 0.07);
      border-right: 2px solid #e2e8f0 !important;
    }

    /* Top Left Header Intersections */
    thead th.sticky-col-idx {
      position: sticky !important;
      left: 0;
      top: 0;
      z-index: 35 !important;
      background-color: #f8fafc !important;
    }
    thead th.sticky-col-brand {
      position: sticky !important;
      left: 44px;
      top: 0;
      z-index: 35 !important;
      background-color: #f8fafc !important;
      box-shadow: 3px 0 6px -2px rgba(0, 0, 0, 0.07);
      border-right: 2px solid #cbd5e1 !important;
    }

    /* Row hover for sticky columns */
    .report-table-container tbody tr:hover td.sticky-col-idx,
    .report-table-container tbody tr:hover td.sticky-col-brand {
      background-color: #f8fafc !important;
    }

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
      box-shadow: 0 1px 3px rgba(37, 99, 235, 0.25);
    }
    .profit-pill-positive {
      background-color: #ecfdf5;
      color: #047857;
      border: 1px solid #a7f3d0;
      font-weight: 600;
      padding: 2px 6px;
      border-radius: 4px;
      font-size: 0.7rem;
    }
    .profit-pill-negative {
      background-color: #fef2f2;
      color: #b91c1c;
      border: 1px solid #fecaca;
      font-weight: 600;
      padding: 2px 6px;
      border-radius: 4px;
      font-size: 0.7rem;
    }
    .skeleton-box {
      background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
      background-size: 200% 100%;
      animation: skeleton-loading 1.5s infinite;
      border-radius: 4px;
    }
    @keyframes skeleton-loading {
      0% { background-position: 200% 0; }
      100% { background-position: -200% 0; }
    }
  </style>
';
?>

<div class="space-y-1">
  <!-- Top Banner & Filters -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
      <!-- Title -->
      <div>
        <div class="flex items-center gap-2">
          <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold shadow-sm">
            <i class="fa-solid fa-pills text-base"></i>
          </div>
          <div>
            <h2 class="text-lg font-bold text-slate-800 tracking-tight m-0">Medicine Sales & Profit Report</h2>
            <!-- <p class="text-xs text-slate-500 m-0">Itemized dispensary quantities, revenue, discounts, acquisition costs, and profit breakdown.</p> -->
          </div>
        </div>
      </div>

      <!-- Quick Date Range Presets & Inputs -->
      <div class="flex flex-wrap items-start gap-2">
        <div class="flex items-center gap-1 bg-slate-50 p-1 rounded-xl border border-slate-200">
          <button type="button" class="preset-chip active" onclick="setPresetDate('this_month')">This Month</button>
          <button type="button" class="preset-chip" onclick="setPresetDate('ytd')">Year to Date</button>
          <!-- <button type="button" class="preset-chip" onclick="setPresetDate('today')">Today</button> -->
          <!-- <button type="button" class="preset-chip" onclick="setPresetDate('last_7')">Last 7D</button> -->
          <!-- <button type="button" class="preset-chip" onclick="setPresetDate('last_month')">Last Month</button> -->
        </div>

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

        <button type="button" id="btn-refresh" onclick="loadSalesReport()" class="inline-flex items-center gap-1.5 px-4 py-1.5 text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition-all focus:ring-2 focus:ring-blue-500/20 active:scale-95">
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
            <a href="javascript:void(0)" onclick="exportReportToPDF()" class="flex items-center gap-2.5 px-3 py-2 text-slate-700 hover:bg-rose-50 hover:text-rose-600 font-medium">
              <i class="fa-solid fa-file-pdf text-rose-500 text-sm"></i> Export as PDF
            </a>
            <a href="javascript:void(0)" onclick="exportReportToExcel()" class="flex items-center gap-2.5 px-3 py-2 text-slate-700 hover:bg-emerald-50 hover:text-emerald-600 font-medium">
              <i class="fa-solid fa-file-excel text-emerald-500 text-sm"></i> Export as Excel (.xlsx)
            </a>
            <a href="javascript:void(0)" onclick="exportReportToCSV()" class="flex items-center gap-2.5 px-3 py-2 text-slate-700 hover:bg-blue-50 hover:text-blue-600 font-medium">
              <i class="fa-solid fa-file-csv text-blue-500 text-sm"></i> Export as CSV
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- KPI Summary Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" id="kpi-container">
    <!-- Card 1: Quantity Sold -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm relative overflow-hidden">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase m-0">Total Units Sold</p>
          <h3 class="text-2xl font-black text-slate-800 mt-1 m-0 tracking-tight" id="kpi-qty">0</h3>
        </div>
        <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg shadow-sm">
          <i class="fa-solid fa-pills"></i>
        </div>
      </div>
      <div class="mt-3 flex items-center gap-1.5 text-[11px] text-slate-500">
        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-100/70 text-indigo-700 font-semibold" id="kpi-unique-products">0 items</span>
        <span>dispensed across sessions</span>
      </div>
      <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-indigo-500 to-purple-500"></div>
    </div>

    <!-- Card 2: Gross Retail Sales -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm relative overflow-hidden">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase m-0">Gross Retail Sales</p>
          <h3 class="text-2xl font-black text-slate-800 mt-1 m-0 tracking-tight" id="kpi-gross-sale">Rs. 0.00</h3>
        </div>
        <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shadow-sm">
          <i class="fa-solid fa-cash-register"></i>
        </div>
      </div>
      <div class="mt-3 flex items-center gap-1.5 text-[11px] text-slate-500">
        <span class="text-slate-600 font-medium">Standard Retail Value</span>
      </div>
      <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-blue-500 to-cyan-500"></div>
    </div>

    <!-- Card 3: Net Revenue & Discounts -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm relative overflow-hidden">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase m-0">Net Collected Revenue</p>
          <h3 class="text-2xl font-black text-emerald-600 mt-1 m-0 tracking-tight" id="kpi-net-sale">Rs. 0.00</h3>
        </div>
        <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shadow-sm">
          <i class="fa-solid fa-hand-holding-dollar"></i>
        </div>
      </div>
      <div class="mt-3 flex items-center gap-1.5 text-[11px] text-slate-500">
        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 font-medium" id="kpi-discount-amount">Discounts: Rs. 0.00</span>
      </div>
      <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
    </div>

    <!-- Card 4: Net Profit & Margin -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm relative overflow-hidden">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase m-0">Net Profit</p>
          <h3 class="text-2xl font-black text-slate-800 mt-1 m-0 tracking-tight" id="kpi-net-profit">Rs. 0.00</h3>
        </div>
        <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg shadow-sm">
          <i class="fa-solid fa-chart-pie"></i>
        </div>
      </div>
      <div class="mt-3 flex items-center gap-2 text-[11px] text-slate-500">
        <span class="inline-flex items-center px-1.5 py-0.5 rounded font-bold" id="kpi-margin-badge">0.0% Margin</span>
        <span class="text-slate-400" id="kpi-cost-summary">Cost: Rs. 0.00</span>
      </div>
      <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-rose-500 to-orange-500"></div>
    </div>
  </div>

  <!-- Table Card & Interactive Controls -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 space-y-4">
    <!-- Filter & Search Toolbar -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
      <!-- Search Input -->
      <div class="relative flex-1 max-w-sm">
        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
          <i class="fa-solid fa-magnifying-glass text-xs"></i>
        </span>
        <input type="text" id="table-search" placeholder="Search brand, generic, rep..." class="w-full pl-9 pr-8 py-1.5 text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
        <button type="button" id="clear-search" onclick="clearSearch()" class="hidden absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600">
          <i class="fa-solid fa-xmark text-xs"></i>
        </button>
      </div>

      <!-- Advanced Filter Controls -->
      <div class="flex flex-wrap items-center gap-2.5">
        <!-- Med Rep Filter -->
        <div class="flex items-center gap-1 text-xs">
          <span class="text-slate-400 font-medium">Rep:</span>
          <select id="filter-rep" onchange="applyFilters()" class="text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 outline-none focus:ring-2 focus:ring-blue-500/20">
            <option value="ALL">All Medical Reps</option>
          </select>
        </div>

        <!-- Margin Filter -->
        <div class="flex items-center gap-1 text-xs">
          <span class="text-slate-400 font-medium">Margin:</span>
          <select id="filter-margin" onchange="applyFilters()" class="text-xs text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 outline-none focus:ring-2 focus:ring-blue-500/20">
            <option value="ALL">All Margins</option>
            <option value="HIGH">High (> 35%)</option>
            <option value="MEDIUM">Medium (15% - 35%)</option>
            <option value="LOW">Low (0% - 15%)</option>
            <option value="LOSS">Loss (< 0%)</option>
          </select>
        </div>

        <!-- Toggle Catalog / Sold Only -->
        <label class="flex items-center gap-1.5 cursor-pointer text-xs text-slate-600 select-none bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1">
          <input type="checkbox" id="show-all-items" onchange="toggleShowAllItems()" class="rounded border-slate-300 text-blue-600 focus:ring-0">
          <span>Include Unsold Catalog</span>
        </label>

        <!-- Showing count badge -->
        <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2 py-1 rounded-md" id="row-count-badge">
          0 items
        </span>
      </div>
    </div>

    <!-- Data Table Container -->
    <div class="report-table-container">
      <table id="sales-table">
        <thead>
          <tr>
            <th class="text-center sticky-col-idx" style="width: 44px; min-width: 44px; max-width: 44px;">#</th>
            <th onclick="sortTable('generic_name')" class="sticky-col-brand" style="min-width: 170px;">Medicine Name <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('brand_name')">Generic <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('medi_rep')" class="text-center">Med Rep <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('ws_price')" class="text-right">WS<i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('retail_price')" class="text-right">Retail<i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('bill_profit_percent')" class="text-center">Bill P% <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('final_profit_percent')" class="text-center">Final P% <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('cost_per_item')" class="text-right">Cost PI <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('qty_sold')" class="text-center">Qty Sold <i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('total_retail_sale')" class="text-right">Gross Retail<i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('total_discounted_sale')" class="text-right">Net Revenue<i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('discount_amount')" class="text-right">Discount<i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('total_cost')" class="text-right">Total Cost<i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('net_profit')" class="text-right">Net Profit<i class="fa-solid fa-sort sort-icon"></i></th>
            <th onclick="sortTable('margin_percent')" class="text-center">Margin % <i class="fa-solid fa-sort sort-icon"></i></th>
          </tr>
        </thead>
        <tbody id="sales-tbody">
          <!-- Populated by JavaScript -->
        </tbody>
        <tfoot id="sales-tfoot">
          <tr>
            <td colspan="9" class="text-right font-black uppercase tracking-wider text-slate-300">Grand Summary Totals:</td>
            <td class="text-center font-black text-amber-400" id="tf-qty">0</td>
            <td class="text-right font-black" id="tf-gross-sale">0.00</td>
            <td class="text-right font-black text-emerald-400" id="tf-net-sale">0.00</td>
            <td class="text-right font-black text-amber-300" id="tf-discount">0.00</td>
            <td class="text-right font-black text-rose-300" id="tf-cost">0.00</td>
            <td class="text-right font-black text-emerald-300" id="tf-profit">0.00</td>
            <td class="text-center font-black" id="tf-margin">0.0%</td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
</div>

<script>
// Master State Variables
let rawSalesData = [];
let filteredSalesData = [];
let currentSummary = {};
let currentSort = { column: 'qty_sold', dir: 'desc' };

// Date Preset Helper
function setPresetDate(preset) {
  document.querySelectorAll('.preset-chip').forEach(el => el.classList.remove('active'));
  if (event && event.target) {
    event.target.classList.add('active');
  }

  const today = new Date();
  let from = new Date();
  let to = new Date();

  if (preset === 'today') {
    // today only
  } else if (preset === 'last_7') {
    from.setDate(today.getDate() - 7);
  } else if (preset === 'this_month') {
    from = new Date(today.getFullYear(), today.getMonth(), 1);
  } else if (preset === 'last_month') {
    from = new Date(today.getFullYear(), today.getMonth() - 1, 1);
    to = new Date(today.getFullYear(), today.getMonth(), 0);
  } else if (preset === 'ytd') {
    from = new Date(today.getFullYear(), 0, 1);
  }

  const fmt = (d) => {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  };

  document.getElementById('date-from').value = fmt(from);
  document.getElementById('date-to').value = fmt(to);

  loadSalesReport();
}

// Initial Date setup (This Month)
(function initDateDefaults() {
  const today = new Date();
  const firstOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
  const fmt = (d) => {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  };

  document.getElementById('date-from').value = fmt(firstOfMonth);
  document.getElementById('date-to').value = fmt(today);
})();

let canViewRevenue = <?php echo $canViewRevenue ? 'true' : 'false'; ?>;

// Currency Formatter
function formatMoney(amount) {
  if (!canViewRevenue) return '***';
  return parseFloat(amount || 0).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
}

function formatQty(qty) {
  return parseFloat(qty || 0).toLocaleString('en-US', {
    maximumFractionDigits: 0
  });
}

// Fetch Master Sales Report Data
async function loadSalesReport() {
  const from = document.getElementById('date-from').value;
  const to = document.getElementById('date-to').value;
  const showAll = document.getElementById('show-all-items').checked ? 1 : 0;

  if (!from || !to) {
    alert('Please specify both From and To dates.');
    return;
  }

  const refreshIcon = document.getElementById('refresh-icon');
  if (refreshIcon) refreshIcon.classList.add('fa-spin');

  // Render skeleton loading in table
  renderSkeletonLoading();

  try {
    const url = `../api/reports/sales-report.php?from=${from}&to=${to}&all=${showAll}&_t=${Date.now()}`;
    const response = await fetch(url);
    const rawText = await response.text();
    let result;
    try {
      result = JSON.parse(rawText);
    } catch (e) {
      throw new Error('Server returned invalid response format. Please check server logs.');
    }

    if (!response.ok || !result.success) {
      throw new Error(result.error || `Server error (${response.status})`);
    }

    if (result.can_view_revenue !== undefined) {
      canViewRevenue = result.can_view_revenue;
    }

    rawSalesData = result.data || [];
    currentSummary = result.summary || {};

    populateRepFilterOptions();
    applyFilters();
    updateKPIs();
  } catch (error) {
    console.error('Sales report error:', error);
    document.getElementById('sales-tbody').innerHTML = `
      <tr>
        <td colspan="16" class="text-center py-12 text-rose-500">
          <i class="fa-solid fa-triangle-exclamation text-2xl mb-2"></i>
          <p class="font-bold text-sm">Failed to generate report</p>
          <p class="text-xs text-slate-500">${error.message}</p>
        </td>
      </tr>
    `;
  } finally {
    if (refreshIcon) refreshIcon.classList.remove('fa-spin');
  }
}

// Populate Medical Rep Filter Dropdown dynamically
function populateRepFilterOptions() {
  const repSelect = document.getElementById('filter-rep');
  const currentVal = repSelect.value;
  
  const reps = new Set();
  rawSalesData.forEach(item => {
    if (item.medi_rep && item.medi_rep !== '-') {
      reps.add(item.medi_rep.trim());
    }
  });

  const sortedReps = Array.from(reps).sort();
  let optionsHtml = '<option value="ALL">All Medical Reps</option>';
  sortedReps.forEach(rep => {
    optionsHtml += `<option value="${rep}">${rep}</option>`;
  });

  repSelect.innerHTML = optionsHtml;
  if (reps.has(currentVal)) {
    repSelect.value = currentVal;
  }
}

// Update KPI Summary Cards
function updateKPIs() {
  // Compute dynamically from filtered dataset for accurate live filtering feedback
  let totalQty = 0;
  let uniqueProducts = 0;
  let grossSale = 0;
  let netSale = 0;
  let discountAmount = 0;
  let totalCost = 0;
  let netProfit = 0;

  filteredSalesData.forEach(item => {
    if (item.qty_sold > 0) {
      uniqueProducts++;
      totalQty += item.qty_sold;
      grossSale += (item.total_retail_sale || 0);
      netSale += (item.total_discounted_sale || 0);
      discountAmount += (item.discount_amount || 0);
      totalCost += (item.total_cost || 0);
      netProfit += (item.net_profit || 0);
    }
  });

  const marginPct = netSale > 0 ? (netProfit / netSale) * 100 : 0;

  document.getElementById('kpi-qty').innerText = formatQty(totalQty);
  document.getElementById('kpi-unique-products').innerText = `${uniqueProducts} items`;
  document.getElementById('kpi-gross-sale').innerText = canViewRevenue ? `Rs. ${formatMoney(grossSale)}` : '***';
  document.getElementById('kpi-net-sale').innerText = canViewRevenue ? `Rs. ${formatMoney(netSale)}` : '***';
  document.getElementById('kpi-discount-amount').innerText = canViewRevenue ? `Discounts: Rs. ${formatMoney(discountAmount)}` : 'Discounts: ***';
  document.getElementById('kpi-net-profit').innerText = canViewRevenue ? `Rs. ${formatMoney(netProfit)}` : '***';

  const marginBadge = document.getElementById('kpi-margin-badge');
  if (!canViewRevenue) {
    marginBadge.innerText = '***';
    marginBadge.className = 'inline-flex items-center px-1.5 py-0.5 rounded font-bold bg-slate-100 text-slate-500';
  } else {
    marginBadge.innerText = `${marginPct.toFixed(1)}% Margin`;
    if (marginPct >= 25) {
      marginBadge.className = 'inline-flex items-center px-1.5 py-0.5 rounded font-bold bg-emerald-100 text-emerald-700';
    } else if (marginPct > 0) {
      marginBadge.className = 'inline-flex items-center px-1.5 py-0.5 rounded font-bold bg-blue-100 text-blue-700';
    } else {
      marginBadge.className = 'inline-flex items-center px-1.5 py-0.5 rounded font-bold bg-rose-100 text-rose-700';
    }
  }

  document.getElementById('kpi-cost-summary').innerText = canViewRevenue ? `Cost: Rs. ${formatMoney(totalCost)}` : 'Cost: ***';
}

// Apply Search & Filters
function applyFilters() {
  const searchTerm = (document.getElementById('table-search').value || '').trim().toLowerCase();
  const repFilter = document.getElementById('filter-rep').value;
  const marginFilter = document.getElementById('filter-margin').value;

  filteredSalesData = rawSalesData.filter(item => {
    // Search query match
    const brand = (item.brand_name || '').toLowerCase();
    const generic = (item.generic_name || '').toLowerCase();
    const rep = (item.medi_rep || '').toLowerCase();
    const matchesSearch = !searchTerm || brand.includes(searchTerm) || generic.includes(searchTerm) || rep.includes(searchTerm);

    // Med Rep match
    const matchesRep = (repFilter === 'ALL') || (item.medi_rep === repFilter);

    // Margin match
    let matchesMargin = true;
    const margin = item.margin_percent || 0;
    if (marginFilter === 'HIGH') {
      matchesMargin = margin >= 35;
    } else if (marginFilter === 'MEDIUM') {
      matchesMargin = margin >= 15 && margin < 35;
    } else if (marginFilter === 'LOW') {
      matchesMargin = margin >= 0 && margin < 15;
    } else if (marginFilter === 'LOSS') {
      matchesMargin = margin < 0;
    }

    return matchesSearch && matchesRep && matchesMargin;
  });

  // Apply sorting
  sortDataset();
  renderTable();
  updateKPIs();

  // Update clear button
  const clearBtn = document.getElementById('clear-search');
  if (clearBtn) {
    clearBtn.classList.toggle('hidden', searchTerm.length === 0);
  }
}

function clearSearch() {
  document.getElementById('table-search').value = '';
  applyFilters();
}

document.getElementById('table-search').addEventListener('input', applyFilters);

function toggleShowAllItems() {
  loadSalesReport();
}

// Sorting logic
function sortTable(column) {
  if (currentSort.column === column) {
    currentSort.dir = currentSort.dir === 'asc' ? 'desc' : 'asc';
  } else {
    currentSort.column = column;
    currentSort.dir = ['brand_name', 'generic_name', 'medi_rep'].includes(column) ? 'asc' : 'desc';
  }

  // Update table header icons
  document.querySelectorAll('#sales-table thead th').forEach(th => {
    th.classList.remove('sorted-asc', 'sorted-desc');
  });

  const activeTh = Array.from(document.querySelectorAll('#sales-table thead th')).find(th => 
    th.getAttribute('onclick') && th.getAttribute('onclick').includes(column)
  );
  if (activeTh) {
    activeTh.classList.add(currentSort.dir === 'asc' ? 'sorted-asc' : 'sorted-desc');
    const icon = activeTh.querySelector('.sort-icon');
    if (icon) {
      icon.className = `fa-solid ${currentSort.dir === 'asc' ? 'fa-sort-up' : 'fa-sort-down'} sort-icon`;
    }
  }

  sortDataset();
  renderTable();
}

function sortDataset() {
  const col = currentSort.column;
  const dir = currentSort.dir === 'asc' ? 1 : -1;

  filteredSalesData.sort((a, b) => {
    let valA = a[col];
    let valB = b[col];

    if (typeof valA === 'string') {
      return dir * (valA.localeCompare(valB));
    }
    return dir * ((valA || 0) - (valB || 0));
  });
}

// Render Table Body & Footers
function renderTable() {
  const tbody = document.getElementById('sales-tbody');
  document.getElementById('row-count-badge').innerText = `Showing ${filteredSalesData.length} items`;

  if (filteredSalesData.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="16" class="text-center py-16 text-slate-400">
          <i class="fa-solid fa-folder-open text-3xl mb-2 text-slate-300"></i>
          <p class="font-bold text-sm text-slate-600">No matching sales records found</p>
          <p class="text-xs text-slate-400">Try adjusting your date range or search filters.</p>
        </td>
      </tr>
    `;
    updateTableFooters(0, 0, 0, 0, 0, 0, 0);
    return;
  }

  let grandQty = 0;
  let grandGross = 0;
  let grandNet = 0;
  let grandDiscount = 0;
  let grandCost = 0;
  let grandProfit = 0;

  const rowsHtml = filteredSalesData.map((item, idx) => {
    grandQty += (item.qty_sold || 0);
    grandGross += (item.total_retail_sale || 0);
    grandNet += (item.total_discounted_sale || 0);
    grandDiscount += (item.discount_amount || 0);
    grandCost += (item.total_cost || 0);
    grandProfit += (item.net_profit || 0);

    const profitVal = item.net_profit !== null ? item.net_profit : 0;
    const marginVal = item.margin_percent !== null ? item.margin_percent : 0;
    const profitClass = profitVal >= 0 ? 'text-emerald-700 font-semibold' : 'text-rose-600 font-semibold';
    const marginBadgeClass = marginVal >= 0 ? 'profit-pill-positive' : 'profit-pill-negative';

    return `
      <tr class="cursor-pointer" onclick="openSoldHistoryModal(${item.medicine_id || item.id}, ${idx})" title="Click to view sold history">
        <td class="text-center text-slate-400 font-mono text-[11px] sticky-col-idx" style="width: 44px; min-width: 44px; max-width: 44px;">${idx + 1}</td>
        <td class="font-bold text-slate-800 sticky-col-brand" style="min-width: 170px;">${item.generic_name}</td>
        <td class="text-slate-600 font-medium">${item.brand_name}</td>
        <td class="text-center"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-medium text-[11px]">${item.medi_rep}</span></td>
        <td class="text-right font-mono">${item.ws_price !== null && item.ws_price > 0 ? formatMoney(item.ws_price) : (canViewRevenue ? '-' : '***')}</td>
        <td class="text-right font-mono font-medium">${item.retail_price !== null && item.retail_price > 0 ? formatMoney(item.retail_price) : (canViewRevenue ? '-' : '***')}</td>
        <td class="text-center font-mono text-slate-500">${canViewRevenue ? (item.bill_profit_percent > 0 ? item.bill_profit_percent.toFixed(0) + '%' : '-') : '***'}</td>
        <td class="text-center font-mono text-slate-500">${canViewRevenue ? (item.final_profit_percent > 0 ? item.final_profit_percent.toFixed(0) + '%' : '-') : '***'}</td>
        <td class="text-right font-mono text-slate-500">${item.cost_per_item !== null && item.cost_per_item > 0 ? formatMoney(item.cost_per_item) : (canViewRevenue ? '-' : '***')}</td>
        <td class="text-center font-bold text-slate-800 bg-slate-50/50">${item.qty_sold > 0 ? formatQty(item.qty_sold) : '<span class="text-slate-300">0</span>'}</td>
        <td class="text-right font-mono">${item.total_retail_sale !== null && item.total_retail_sale > 0 ? formatMoney(item.total_retail_sale) : (canViewRevenue ? '-' : '***')}</td>
        <td class="text-right font-mono font-bold text-slate-900">${item.total_discounted_sale !== null && item.total_discounted_sale > 0 ? formatMoney(item.total_discounted_sale) : (canViewRevenue ? '-' : '***')}</td>
        <td class="text-right font-mono text-amber-600">${item.discount_amount !== null && item.discount_amount > 0 ? formatMoney(item.discount_amount) : (canViewRevenue ? '-' : '***')}</td>
        <td class="text-right font-mono text-slate-600">${item.total_cost !== null && item.total_cost > 0 ? formatMoney(item.total_cost) : (canViewRevenue ? '-' : '***')}</td>
        <td class="text-right font-mono ${profitClass}">${formatMoney(item.net_profit)}</td>
        <td class="text-center"><span class="${canViewRevenue ? marginBadgeClass : 'profit-pill-positive'}">${canViewRevenue ? marginVal.toFixed(1) + '%' : '***'}</span></td>
      </tr>
    `;
  }).join('');

  tbody.innerHTML = rowsHtml;
  const overallMargin = grandNet > 0 ? (grandProfit / grandNet) * 100 : 0;
  updateTableFooters(grandQty, grandGross, grandNet, grandDiscount, grandCost, grandProfit, overallMargin);
}

function updateTableFooters(qty, gross, net, disc, cost, profit, margin) {
  document.getElementById('tf-qty').innerText = formatQty(qty);
  document.getElementById('tf-gross-sale').innerText = formatMoney(gross);
  document.getElementById('tf-net-sale').innerText = formatMoney(net);
  document.getElementById('tf-discount').innerText = formatMoney(disc);
  document.getElementById('tf-cost').innerText = formatMoney(cost);
  document.getElementById('tf-profit').innerText = formatMoney(profit);
  document.getElementById('tf-margin').innerText = canViewRevenue ? `${margin.toFixed(1)}%` : '***';
}

function renderSkeletonLoading() {
  const tbody = document.getElementById('sales-tbody');
  let skeletonRows = '';
  for (let i = 0; i < 8; i++) {
    skeletonRows += `
      <tr>
        <td class="text-center sticky-col-idx"><div class="skeleton-box h-4 w-6 mx-auto"></div></td>
        <td class="sticky-col-brand"><div class="skeleton-box h-4 w-32"></div></td>
        <td><div class="skeleton-box h-4 w-24"></div></td>
        <td><div class="skeleton-box h-4 w-16 mx-auto"></div></td>
        <td><div class="skeleton-box h-4 w-12 ml-auto"></div></td>
        <td><div class="skeleton-box h-4 w-12 ml-auto"></div></td>
        <td><div class="skeleton-box h-4 w-10 mx-auto"></div></td>
        <td><div class="skeleton-box h-4 w-10 mx-auto"></div></td>
        <td><div class="skeleton-box h-4 w-12 ml-auto"></div></td>
        <td><div class="skeleton-box h-4 w-14 mx-auto"></div></td>
        <td><div class="skeleton-box h-4 w-16 ml-auto"></div></td>
        <td><div class="skeleton-box h-4 w-16 ml-auto"></div></td>
        <td><div class="skeleton-box h-4 w-12 ml-auto"></div></td>
        <td><div class="skeleton-box h-4 w-16 ml-auto"></div></td>
        <td><div class="skeleton-box h-4 w-16 ml-auto"></div></td>
        <td><div class="skeleton-box h-4 w-12 mx-auto"></div></td>
      </tr>
    `;
  }
  tbody.innerHTML = skeletonRows;
}

// Dropdown Toggle
function toggleExportMenu() {
  const menu = document.getElementById('exportMenu');
  menu.classList.toggle('hidden');
}

// Close export dropdown on click outside
document.addEventListener('click', (e) => {
  const container = document.getElementById('exportDropdownContainer');
  const menu = document.getElementById('exportMenu');
  if (container && !container.contains(e.target) && menu && !menu.classList.contains('hidden')) {
    menu.classList.add('hidden');
  }
});

// ================= EXPORT ENGINES =================

// Universal Blob Downloader
function downloadBlob(blob, filename) {
  if (window.navigator && window.navigator.msSaveOrOpenBlob) {
    window.navigator.msSaveOrOpenBlob(blob, filename);
    return;
  }
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.style.display = 'none';
  a.href = url;
  a.download = filename;
  a.setAttribute('download', filename);
  document.body.appendChild(a);

  // Dispatch click event
  try {
    const clickEvt = new MouseEvent('click', {
      bubbles: true,
      cancelable: true,
      view: window
    });
    a.dispatchEvent(clickEvt);
  } catch (e) {
    a.click();
  }

  setTimeout(() => {
    if (document.body.contains(a)) {
      document.body.removeChild(a);
    }
    URL.revokeObjectURL(url);
  }, 1000);
}

// 1. PDF Export
function exportReportToPDF() {
  const menu = document.getElementById('exportMenu');
  if (menu) menu.classList.add('hidden');

  if (!filteredSalesData || filteredSalesData.length === 0) {
    alert('No data available to export.');
    return;
  }

  const fromVal = document.getElementById('date-from').value || 'start';
  const toVal = document.getElementById('date-to').value || 'end';
  const cleanFrom = fromVal.replace(/[^a-zA-Z0-9_\-]/g, '_');
  const cleanTo = toVal.replace(/[^a-zA-Z0-9_\-]/g, '_');
  const fileName = `Jeewaka_Medicine_Sales_Report_${cleanFrom}_to_${cleanTo}.pdf`;

  const { jsPDF } = window.jspdf;
  const doc = new jsPDF('landscape', 'mm', 'a4'); // Landscape A4

  // Header Banner
  doc.setFillColor(15, 23, 42); // slate-900
  doc.rect(0, 0, 297, 24, 'F');

  doc.setTextColor(255, 255, 255);
  doc.setFontSize(13);
  doc.setFont('helvetica', 'bold');
  doc.text("JEEWAKA MEDICAL CENTER — MEDICINE SALES & PROFIT REPORT", 14, 11);

  doc.setFontSize(8);
  doc.setFont('helvetica', 'normal');
  doc.setTextColor(203, 213, 225);
  doc.text(`Period: ${fromVal} to ${toVal}   |   Generated: ${new Date().toLocaleString('en-US')}`, 14, 18);

  // Summary Metrics Block
  let totalQty = 0, totalGross = 0, totalNet = 0, totalDisc = 0, totalCost = 0, totalProfit = 0;
  filteredSalesData.forEach(item => {
    totalQty += item.qty_sold;
    totalGross += item.total_retail_sale;
    totalNet += item.total_discounted_sale;
    totalDisc += item.discount_amount;
    totalCost += item.total_cost;
    totalProfit += item.net_profit;
  });
  const overallMargin = totalNet > 0 ? (totalProfit / totalNet) * 100 : 0;

  doc.setFillColor(248, 250, 252);
  doc.setDrawColor(226, 232, 240);
  doc.roundedRect(14, 28, 269, 12, 2, 2, 'FD');

  doc.setTextColor(51, 65, 85);
  doc.setFontSize(7.5);
  doc.setFont('helvetica', 'bold');
  doc.text(`Units Sold: ${formatQty(totalQty)}`, 18, 35.5);
  doc.text(`Gross Retail: Rs. ${formatMoney(totalGross)}`, 75, 35.5);
  doc.text(`Net Revenue: Rs. ${formatMoney(totalNet)}`, 140, 35.5);
  doc.text(`Total Cost: Rs. ${formatMoney(totalCost)}`, 200, 35.5);
  doc.text(`Net Profit: Rs. ${formatMoney(totalProfit)} (${overallMargin.toFixed(1)}%)`, 245, 35.5);

  // Table Data Mapping
  const headers = [
    ['#', 'Medicine Name', 'Generic', 'Rep', 'WS (Rs)', 'Retail (Rs)', 'Cost PI', 'Qty', 'Gross (Rs)', 'Net Sale (Rs)', 'Discount', 'Total Cost', 'Net Profit', 'Margin']
  ];

  const rows = filteredSalesData.map((item, i) => [
    i + 1,
    item.brand_name,
    item.generic_name,
    item.medi_rep,
    item.ws_price > 0 ? formatMoney(item.ws_price) : '-',
    item.retail_price > 0 ? formatMoney(item.retail_price) : '-',
    item.cost_per_item > 0 ? formatMoney(item.cost_per_item) : '-',
    formatQty(item.qty_sold),
    formatMoney(item.total_retail_sale),
    formatMoney(item.total_discounted_sale),
    formatMoney(item.discount_amount),
    formatMoney(item.total_cost),
    formatMoney(item.net_profit),
    `${item.margin_percent.toFixed(1)}%`
  ]);

  // Grand Total Row in AutoTable
  rows.push([
    '', 'TOTALS', '', '', '', '', '',
    formatQty(totalQty),
    formatMoney(totalGross),
    formatMoney(totalNet),
    formatMoney(totalDisc),
    formatMoney(totalCost),
    formatMoney(totalProfit),
    `${overallMargin.toFixed(1)}%`
  ]);

  doc.autoTable({
    startY: 44,
    head: headers,
    body: rows,
    theme: 'grid',
    styles: {
      fontSize: 6.5,
      cellPadding: 1.5,
      overflow: 'linebreak',
      valign: 'middle'
    },
    headStyles: {
      fillColor: [37, 99, 235],
      textColor: 255,
      fontStyle: 'bold',
      halign: 'center'
    },
    columnStyles: {
      0: { halign: 'center', cellWidth: 8 },
      1: { cellWidth: 32, fontStyle: 'bold' },
      2: { cellWidth: 35 },
      3: { halign: 'center', cellWidth: 16 },
      4: { halign: 'right', cellWidth: 15 },
      5: { halign: 'right', cellWidth: 15 },
      6: { halign: 'right', cellWidth: 15 },
      7: { halign: 'center', cellWidth: 14, fontStyle: 'bold' },
      8: { halign: 'right', cellWidth: 20 },
      9: { halign: 'right', cellWidth: 22, fontStyle: 'bold' },
      10: { halign: 'right', cellWidth: 16 },
      11: { halign: 'right', cellWidth: 20 },
      12: { halign: 'right', cellWidth: 22, fontStyle: 'bold' },
      13: { halign: 'center', cellWidth: 15 }
    },
    didParseCell: function(data) {
      if (data.row.index === rows.length - 1) {
        data.cell.styles.fillColor = [15, 23, 42];
        data.cell.styles.textColor = [255, 255, 255];
        data.cell.styles.fontStyle = 'bold';
      }
    }
  });

  const pdfBlob = doc.output('blob');
  downloadBlob(pdfBlob, fileName);
}

// 2. Excel Export
function exportReportToExcel() {
  const menu = document.getElementById('exportMenu');
  if (menu) menu.classList.add('hidden');

  if (!filteredSalesData || filteredSalesData.length === 0) {
    alert('No data available to export.');
    return;
  }

  const fromVal = document.getElementById('date-from').value || 'start';
  const toVal = document.getElementById('date-to').value || 'end';
  const cleanFrom = fromVal.replace(/[^a-zA-Z0-9_\-]/g, '_');
  const cleanTo = toVal.replace(/[^a-zA-Z0-9_\-]/g, '_');
  const fileName = `Jeewaka_Medicine_Sales_Report_${cleanFrom}_to_${cleanTo}.xlsx`;

  const excelRows = filteredSalesData.map((item, idx) => ({
    '#': idx + 1,
    'Medicine Name': item.generic_name,
    'Generic': item.brand_name,
    'Medical Rep': item.medi_rep,
    'WS Price (Rs)': item.ws_price,
    'Retail Price (Rs)': item.retail_price,
    'Bill Profit %': item.bill_profit_percent,
    'Final Profit %': item.final_profit_percent,
    'Cost Per Item (Rs)': item.cost_per_item,
    'Quantity Sold': item.qty_sold,
    'Gross Retail Total (Rs)': item.total_retail_sale,
    'Net Revenue / Discounted Sale (Rs)': item.total_discounted_sale,
    'Discount Amount (Rs)': item.discount_amount,
    'Total Cost (Rs)': item.total_cost,
    'Gross Profit (Rs)': item.gross_profit,
    'Net Profit (Rs)': item.net_profit,
    'Net Margin %': parseFloat(item.margin_percent.toFixed(2))
  }));

  const worksheet = XLSX.utils.json_to_sheet(excelRows);
  const workbook = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(workbook, worksheet, 'Medicine Sales & Profit');

  // Auto-fit column widths
  const colWidths = [
    { wch: 5 },  // #
    { wch: 25 }, // Brand
    { wch: 28 }, // Generic
    { wch: 16 }, // Rep
    { wch: 14 }, // WS
    { wch: 14 }, // Retail
    { wch: 12 }, // Bill P%
    { wch: 12 }, // Final P%
    { wch: 15 }, // Cost PI
    { wch: 14 }, // Qty
    { wch: 20 }, // Gross
    { wch: 22 }, // Net
    { wch: 16 }, // Discount
    { wch: 18 }, // Cost
    { wch: 18 }, // Gross Profit
    { wch: 18 }, // Net Profit
    { wch: 14 }  // Margin %
  ];
  worksheet['!cols'] = colWidths;

  const excelBuffer = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });
  const blob = new Blob([excelBuffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
  downloadBlob(blob, fileName);
}

// 3. CSV Export
function exportReportToCSV() {
  const menu = document.getElementById('exportMenu');
  if (menu) menu.classList.add('hidden');

  if (!filteredSalesData || filteredSalesData.length === 0) {
    alert('No data available to export.');
    return;
  }

  const fromVal = document.getElementById('date-from').value || 'start';
  const toVal = document.getElementById('date-to').value || 'end';
  const cleanFrom = fromVal.replace(/[^a-zA-Z0-9_\-]/g, '_');
  const cleanTo = toVal.replace(/[^a-zA-Z0-9_\-]/g, '_');
  const fileName = `Jeewaka_Medicine_Sales_Report_${cleanFrom}_to_${cleanTo}.csv`;

  // Start with UTF-8 BOM so Excel opens it with proper characters and column recognition
  let csv = "\uFEFF#,Medicine Name,Generic,Med Rep,WS Price (Rs),Retail Price (Rs),Bill P%,Final P%,Cost Per Item (Rs),Qty Sold,Gross Retail (Rs),Net Revenue (Rs),Discount (Rs),Total Cost (Rs),Net Profit (Rs),Margin %\n";

  filteredSalesData.forEach((item, idx) => {
    const rowNum = idx + 1;
    const brand = `"${(item.brand_name || '').replace(/"/g, '""')}"`;
    const generic = `"${(item.generic_name || '').replace(/"/g, '""')}"`;
    const rep = `"${(item.medi_rep || '').replace(/"/g, '""')}"`;
    const ws = Number(item.ws_price || 0).toFixed(2);
    const retail = Number(item.retail_price || 0).toFixed(2);
    const billP = Number(item.bill_profit_percent || 0).toFixed(1);
    const finalP = Number(item.final_profit_percent || 0).toFixed(1);
    const costPI = Number(item.cost_per_item || 0).toFixed(2);
    const qty = item.qty_sold || 0;
    const gross = Number(item.total_retail_sale || 0).toFixed(2);
    const net = Number(item.total_discounted_sale || 0).toFixed(2);
    const disc = Number(item.discount_amount || 0).toFixed(2);
    const cost = Number(item.total_cost || 0).toFixed(2);
    const profit = Number(item.net_profit || 0).toFixed(2);
    const margin = Number(item.margin_percent || 0).toFixed(1);

    csv += `${rowNum},${brand},${generic},${rep},${ws},${retail},${billP}%,${finalP}%,${costPI},${qty},${gross},${net},${disc},${cost},${profit},${margin}%\n`;
  });

  const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
  downloadBlob(blob, fileName);
}

// Auto-run on mount
$(document).ready(function() {
  loadSalesReport();
});

// =========================================================================
// FULL-SCREEN SOLD HISTORY MODAL
// =========================================================================
let soldHistoryState = {
  medicineId: 0,
  medicineName: '',
  page: 1,
  perPage: 50,
  totalPages: 1,
  canViewRevenue: false,
  rows: []
};

function getSalesIsoDateOffset(daysAgo = 0) {
  const d = new Date();
  d.setDate(d.getDate() - daysAgo);
  return d.getFullYear() + '-' +
    String(d.getMonth() + 1).padStart(2, '0') + '-' +
    String(d.getDate()).padStart(2, '0');
}

function openSoldHistoryModal(medicineId, rowIdx) {
  const item = (typeof filteredSalesData !== 'undefined' && filteredSalesData[rowIdx]) ? filteredSalesData[rowIdx] : null;
  soldHistoryState.medicineId = medicineId;
  soldHistoryState.medicineName = item ? (item.generic_name || item.brand_name || 'Medicine') : 'Medicine';
  soldHistoryState.page = 1;

  document.getElementById('sold-modal-med-name').textContent = soldHistoryState.medicineName;
  document.getElementById('sold-modal-med-meta').textContent = item ? `${item.brand_name || 'Generic'} • Rep: ${item.medi_rep || '-'}` : '';

  const repFrom = document.getElementById('fromDate')?.value || getSalesIsoDateOffset(30);
  const repTo = document.getElementById('toDate')?.value || getSalesIsoDateOffset(0);
  document.getElementById('sold-from').value = repFrom;
  document.getElementById('sold-to').value = repTo;

  document.getElementById('sold-history-modal').classList.remove('hidden');
  loadSoldHistory(1);
}

function closeSoldHistoryModal() {
  document.getElementById('sold-history-modal').classList.add('hidden');
}

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    const m = document.getElementById('sold-history-modal');
    if (m && !m.classList.contains('hidden')) closeSoldHistoryModal();
  }
});

function setSoldPreset(preset) {
  const fromEl = document.getElementById('sold-from');
  const toEl = document.getElementById('sold-to');
  if (preset === 'today') {
    fromEl.value = getSalesIsoDateOffset(0);
    toEl.value = getSalesIsoDateOffset(0);
  } else if (preset === '7d') {
    fromEl.value = getSalesIsoDateOffset(7);
    toEl.value = getSalesIsoDateOffset(0);
  } else if (preset === '30d') {
    fromEl.value = getSalesIsoDateOffset(30);
    toEl.value = getSalesIsoDateOffset(0);
  } else {
    fromEl.value = '';
    toEl.value = '';
  }
  loadSoldHistory(1);
}

function resetSoldHistoryFilters() {
  setSoldPreset('all');
}

function loadSoldHistory(page = 1) {
  soldHistoryState.page = page;
  const tbody = document.getElementById('sold-history-tbody');
  tbody.innerHTML = '<tr><td colspan="10" class="py-10 text-center text-gray-400">Loading sold history...</td></tr>';

  const params = new URLSearchParams({
    medicine_id: soldHistoryState.medicineId,
    from: document.getElementById('sold-from').value,
    to: document.getElementById('sold-to').value,
    page: soldHistoryState.page,
    per_page: soldHistoryState.perPage
  });

  fetch('../api/stock/sold-history.php?' + params.toString())
    .then(res => res.json())
    .then(res => {
      if (!res.success) {
        tbody.innerHTML = `<tr><td colspan="10" class="py-10 text-center text-rose-500">${res.error || 'Failed to load sold history'}</td></tr>`;
        return;
      }

      soldHistoryState.canViewRevenue = Boolean(res.can_view_revenue);
      soldHistoryState.rows = res.data || [];
      const sum = res.summary || {};
      const pag = res.pagination || { page: 1, per_page: 50, total: 0, total_pages: 1 };
      soldHistoryState.totalPages = pag.total_pages || 1;

      document.getElementById('sold-kpi-txns').textContent = Number(sum.total_transactions || 0).toLocaleString();
      document.getElementById('sold-kpi-qty').textContent = Number(sum.total_qty_sold || 0).toLocaleString();

      const revCard = document.getElementById('sold-kpi-rev-card');
      const netCol = document.getElementById('sold-th-net');
      if (soldHistoryState.canViewRevenue) {
        revCard.classList.remove('hidden');
        if (netCol) netCol.classList.remove('hidden');
        document.getElementById('sold-kpi-rev').textContent = 'Rs. ' + Number(sum.total_net_amount || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      } else {
        revCard.classList.add('hidden');
        if (netCol) netCol.classList.add('hidden');
      }

      if (soldHistoryState.rows.length === 0) {
        tbody.innerHTML = '<tr><td colspan="10" class="py-10 text-center text-gray-400">No sold records found for the selected date range.</td></tr>';
      } else {
        tbody.innerHTML = soldHistoryState.rows.map(r => {
          let billBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">Payment</span>';
          if (parseInt(r.print_status_id, 10) === 2) {
            billBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap">Quotation</span>';
          } else if (parseInt(r.print_status_id, 10) === 3 || (r.bill_type || '').toUpperCase().includes('QUOTATION')) {
            billBadge = '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200 whitespace-nowrap">Sale Print</span>';
          }
          return `
            <tr class="hover:bg-slate-50/70">
              <td class="px-3 py-2.5 text-gray-700 whitespace-nowrap">${r.sold_at}</td>
              <td class="px-3 py-2.5 font-mono font-bold text-gray-700">${r.serial ? '#' + r.serial : '-'}</td>
              <td class="px-3 py-2.5 font-semibold text-gray-900 uppercase">${(r.patient_name || '-').toUpperCase()}</td>
              <td class="px-3 py-2.5 text-center font-bold text-indigo-700">${r.doc_code || '-'}</td>
              <td class="px-3 py-2.5 text-center font-bold text-teal-700">${r.pn_code || '-'}</td>
              <td class="px-3 py-2.5 text-center font-mono text-gray-600 whitespace-nowrap">${r.dosage || '-'}</td>
              <td class="px-3 py-2.5 text-right font-extrabold text-gray-900">${Number(r.qty).toLocaleString()}</td>
              <td class="px-3 py-2.5 text-right text-gray-600">${Number(r.discount_percent || 0).toFixed(1)}%</td>
              ${soldHistoryState.canViewRevenue ? `<td class="px-3 py-2.5 text-right font-mono font-semibold text-emerald-700">Rs. ${Number(r.net_price || 0).toFixed(2)}</td>` : ''}
              <td class="px-3 py-2.5 text-center">${billBadge}</td>
            </tr>
          `;
        }).join('');
      }

      const start = pag.total === 0 ? 0 : (pag.page - 1) * pag.per_page + 1;
      const end = Math.min(pag.page * pag.per_page, pag.total);
      document.getElementById('sold-pag-info').textContent = `Showing ${start} to ${end} of ${pag.total} records`;
      document.getElementById('sold-btn-prev').disabled = pag.page <= 1;
      document.getElementById('sold-btn-next').disabled = pag.page >= pag.total_pages;
    })
    .catch(() => {
      tbody.innerHTML = '<tr><td colspan="10" class="py-10 text-center text-rose-500">Network error loading sold history.</td></tr>';
    });
}

function soldHistoryPrevPage() {
  if (soldHistoryState.page > 1) loadSoldHistory(soldHistoryState.page - 1);
}

function soldHistoryNextPage() {
  if (soldHistoryState.page < soldHistoryState.totalPages) loadSoldHistory(soldHistoryState.page + 1);
}

function exportSoldHistoryCsv() {
  const params = new URLSearchParams({
    medicine_id: soldHistoryState.medicineId,
    from: document.getElementById('sold-from').value,
    to: document.getElementById('sold-to').value,
    per_page: 'all'
  });
  fetch('../api/stock/sold-history.php?' + params.toString())
    .then(res => res.json())
    .then(res => {
      if (!res.success || !res.data || res.data.length === 0) return alert('No sold history data to export');
      let csv = '\uFEFFDate & Time,Serial,Patient,DOC,PN,Dosage,Qty Sold,Discount %,' + (res.can_view_revenue ? 'Net Price (Rs.),' : '') + 'Bill Status\n';
      res.data.forEach(r => {
        const name = `"${String(r.patient_name || '').toUpperCase().replace(/"/g, '""')}"`;
        csv += `${r.sold_at},${r.serial || ''},${name},${r.doc_code},${r.pn_code},${r.dosage},${r.qty},${r.discount_percent},${res.can_view_revenue ? Number(r.net_price || 0).toFixed(2) + ',' : ''}${r.bill_type}\n`;
      });
      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      const safeName = soldHistoryState.medicineName.replace(/[^a-zA-Z0-9_-]/g, '_');
      a.download = `Sold_History_${safeName}.csv`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    });
}
</script>

<!-- Full-Screen Sold History Modal -->
<div id="sold-history-modal" class="fixed inset-0 z-[9999] hidden bg-white flex flex-col">
  <div class="px-6 py-4 border-b border-gray-200 bg-slate-50 flex items-center justify-between shrink-0">
    <div class="min-w-0">
      <h2 class="text-lg font-extrabold text-gray-900 truncate m-0" id="sold-modal-med-name">Medicine Name</h2>
      <p class="text-xs text-gray-500 m-0" id="sold-modal-med-meta">Brand • Rep</p>
    </div>
    <div class="flex items-center gap-2 shrink-0">
      <button type="button" onclick="exportSoldHistoryCsv()" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm flex items-center gap-1.5">
        <i class="fa fa-download"></i> Export CSV
      </button>
      <button type="button" onclick="closeSoldHistoryModal()" class="px-3 py-1.5 text-gray-500 hover:text-gray-800 hover:bg-gray-200 rounded-xl text-lg font-bold">&times;</button>
    </div>
  </div>

  <div class="flex-1 overflow-hidden flex flex-col p-4 sm:p-6 gap-4 bg-slate-100">
    <div class="bg-white rounded-xl border border-gray-200 p-3.5 flex flex-wrap items-end justify-between gap-3 shrink-0 shadow-sm">
      <div class="flex flex-wrap items-end gap-3">
        <div>
          <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">From Date</label>
          <input type="date" id="sold-from" class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs">
        </div>
        <div>
          <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">To Date</label>
          <input type="date" id="sold-to" class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs">
        </div>
        <button type="button" onclick="loadSoldHistory(1)" class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg">Apply</button>
        <button type="button" onclick="resetSoldHistoryFilters()" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-lg">Reset</button>
      </div>
      <div class="flex flex-wrap items-center gap-1.5">
        <button type="button" onclick="setSoldPreset('today')" class="px-2.5 py-1 text-[11px] font-semibold bg-slate-100 hover:bg-blue-50 hover:text-blue-700 rounded-lg">Today</button>
        <button type="button" onclick="setSoldPreset('7d')" class="px-2.5 py-1 text-[11px] font-semibold bg-slate-100 hover:bg-blue-50 hover:text-blue-700 rounded-lg">Last 7 Days</button>
        <button type="button" onclick="setSoldPreset('30d')" class="px-2.5 py-1 text-[11px] font-semibold bg-slate-100 hover:bg-blue-50 hover:text-blue-700 rounded-lg">Last 30 Days</button>
        <button type="button" onclick="setSoldPreset('all')" class="px-2.5 py-1 text-[11px] font-semibold bg-slate-100 hover:bg-blue-50 hover:text-blue-700 rounded-lg">All Time</button>
      </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 shrink-0">
      <div class="bg-white rounded-xl border border-gray-200 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold uppercase text-gray-400">Transactions</div>
        <div class="text-xl font-black text-gray-800 mt-0.5" id="sold-kpi-txns">0</div>
      </div>
      <div class="bg-white rounded-xl border border-gray-200 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold uppercase text-blue-600">Total Qty Sold</div>
        <div class="text-xl font-black text-blue-700 mt-0.5" id="sold-kpi-qty">0</div>
      </div>
      <div class="bg-white rounded-xl border border-gray-200 p-3.5 shadow-sm" id="sold-kpi-rev-card">
        <div class="text-[11px] font-bold uppercase text-emerald-600">Total Net Sales</div>
        <div class="text-xl font-black text-emerald-700 mt-0.5" id="sold-kpi-rev">Rs. 0.00</div>
      </div>
    </div>

    <div class="flex-1 bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col">
      <div class="flex-1 overflow-auto">
        <table class="w-full text-left text-xs border-collapse">
          <thead class="sticky top-0 z-10 bg-gray-50 border-b border-gray-200 text-gray-600 uppercase text-[11px] font-bold">
            <tr>
              <th class="px-3 py-3">Date &amp; Time</th>
              <th class="px-3 py-3">Serial #</th>
              <th class="px-3 py-3">Patient</th>
              <th class="px-3 py-3 text-center">DOC</th>
              <th class="px-3 py-3 text-center">PN</th>
              <th class="px-3 py-3 text-center">Dosage</th>
              <th class="px-3 py-3 text-right">Qty Sold</th>
              <th class="px-3 py-3 text-right">Discount %</th>
              <th class="px-3 py-3 text-right" id="sold-th-net">Net Price</th>
              <th class="px-3 py-3 text-center">Status</th>
            </tr>
          </thead>
          <tbody id="sold-history-tbody" class="divide-y divide-gray-100"></tbody>
        </table>
      </div>
      <div class="px-4 py-2.5 bg-gray-50 border-t border-gray-200 flex items-center justify-between text-xs text-gray-600 shrink-0">
        <span id="sold-pag-info">Showing 0 to 0 of 0 records</span>
        <div class="flex items-center gap-2">
          <button type="button" id="sold-btn-prev" onclick="soldHistoryPrevPage()" class="px-3 py-1 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed">Prev</button>
          <button type="button" id="sold-btn-next" onclick="soldHistoryNextPage()" class="px-3 py-1 bg-white border border-gray-300 rounded-lg hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed">Next</button>
        </div>
      </div>
    </div>
  </div>
</div>
