<?php
// pages/inventory/orders/list.php - Monthly Order Spreadsheets
$pageTitle = "Order Spreadsheets";
$isAdmin = (isset($userRole) && strtolower($userRole) === 'admin');
$extraHead = '
  <!-- Select2 & jQuery for Forecast modal -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <!-- XLSX -->
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <!-- jsPDF for Forecast Export -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.13/jspdf.plugin.autotable.min.js"></script>
  <style>
    /* Full-screen forecast dialog */
    .forecast-dialog-overlay {
      position: fixed;
      top: 0; left: 0; right: 0; bottom: 0;
      background: rgba(15, 23, 42, 0.7);
      backdrop-filter: blur(4px);
      z-index: 1050;
      display: none;
      opacity: 0;
      transition: opacity 0.2s ease-in-out;
    }
    .forecast-dialog-overlay.active {
      display: flex;
      opacity: 1;
    }
    .forecast-dialog-content {
      background: #ffffff;
      width: 100vw;
      height: 100vh;
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }
    .forecast-table-container {
      flex: 1;
      overflow: auto;
      border: 1px solid #e2e8f0;
      border-radius: 0.5rem;
      background: #ffffff;
    }
    .forecast-table-container table {
      border-collapse: separate;
      border-spacing: 0;
      width: 100%;
    }
    .forecast-table-container thead th {
      position: sticky;
      top: 0;
      z-index: 20;
      background: #f8fafc;
      border-bottom: 2px solid #e2e8f0;
      padding: 6px 8px;
      font-size: 0.72rem;
      font-weight: 700;
      color: #475569;
      text-align: center;
      white-space: nowrap;
    }
    .forecast-table-container tbody td {
      padding: 3px 4px;
      border-bottom: 1px solid #f1f5f9;
      border-right: 1px solid #f8fafc;
      vertical-align: middle;
    }
    .forecast-table-container tbody td input {
      font-size: 0.75rem;
      padding: 3px 5px;
      height: 26px;
      border: 1px solid transparent;
      border-radius: 4px;
      width: 100%;
      background: transparent;
      transition: all 0.15s;
    }
    .forecast-table-container tbody td input:focus {
      background: #ffffff;
      border-color: #3b82f6;
      box-shadow: 0 0 0 1px #3b82f6;
      outline: none;
    }
    .forecast-table-container tbody td input[readonly] {
      background: #f8fafc;
      color: #64748b;
      cursor: default;
    }
    .forecast-table-container .select2-container .select2-selection--single {
      height: 26px !important;
      font-size: 0.75rem !important;
      padding: 0px 4px !important;
      border: 1px solid #cbd5e1 !important;
      border-radius: 4px !important;
      display: flex;
      align-items: center;
    }
    .forecast-table-container .select2-container--default .select2-selection--single .select2-selection__rendered {
      line-height: 24px !important;
      padding-left: 2px !important;
    }
    .forecast-table-container .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 24px !important;
    }
    .select2-dropdown {
      z-index: 1060 !important;
      font-size: 0.75rem !important;
    }
    .summary-table-wrapper {
      max-height: calc(100vh - 220px);
      overflow-y: auto;
    }
    .summary-table-wrapper thead th {
      position: sticky;
      top: 0;
      z-index: 10;
      background-color: #f8fafc;
    }
  </style>
';
?>

<div class="space-y-4 sm:space-y-5">
  <!-- Top Header Section -->
  <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
    <div>
      <h2 class="text-xl sm:text-2xl font-extrabold text-gray-900 tracking-tight flex flex-wrap items-center gap-2 sm:gap-3">
        <span>Order Spreadsheets</span>
      </h2>
    </div>
    <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
      <!-- Search Input -->
      <div class="relative min-w-[200px] sm:min-w-[240px]">
        <i data-lucide="search" class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input type="text" id="monthSearchInput" oninput="filterSummaryTable()" placeholder="Search month..." class="w-full text-xs font-medium pl-9 pr-3 py-2 bg-white border border-gray-200 rounded-xl shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
      </div>

      <button onclick="loadMonthlySummaries()" class="inline-flex items-center gap-1.5 px-3 py-1.5 sm:px-3.5 sm:py-2 bg-white hover:bg-gray-50 text-gray-700 text-xs sm:text-sm font-medium rounded-xl border border-gray-200 shadow-sm hover:shadow transition-all duration-150">
        <i data-lucide="refresh-cw" class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-gray-500" id="refresh-icon"></i>
        <span>Refresh</span>
      </button>

      <button onclick="openNewForecastModal()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 sm:px-4 sm:py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm hover:shadow-md transition-all duration-150">
        <i data-lucide="plus-circle" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></i>
        <span>+ New Forecast</span>
      </button>
    </div>
  </div>

  <!-- Monthly Overview Table Card -->
  <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="p-4 sm:p-5 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
      <div>
        <h3 class="text-base font-bold text-gray-900 m-0">Monthly Purchase Order Sheets</h3>
        <p class="text-xs text-gray-500 mt-0.5 mb-0">Overview of all saved forecast sheets. Click any row or action to open the full-screen editor.</p>
      </div>
      <div class="text-xs font-semibold text-gray-500">
        Total Sheets: <span id="totalSheetsCount" class="font-extrabold text-gray-900">0</span>
      </div>
    </div>

    <div class="summary-table-wrapper">
      <table class="w-full text-left border-collapse text-xs sm:text-sm">
        <thead>
          <tr class="border-b border-gray-200 text-gray-600 text-[11px] sm:text-xs font-bold uppercase tracking-wider">
            <th class="py-3 px-4 sm:px-6">Active Forecast (Month)</th>
            <th class="py-3 px-4 text-center">Forecast Items</th>
            <th class="py-3 px-4 text-right">Total Order Qty</th>
            <th class="py-3 px-4 text-right sm:pr-6">Estimated Total Cost</th>
            <th class="py-3 px-4 text-center">Actions</th>
          </tr>
        </thead>
        <tbody id="summaryTableBody" class="divide-y divide-gray-100 text-gray-800 font-medium">
          <tr>
            <td colspan="5" class="py-8 text-center text-gray-500">Loading forecast spreadsheets...</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ========================================================================= -->
<!-- FULL SCREEN NEW FORECAST MODAL                                            -->
<!-- ========================================================================= -->
<div id="forecastModalOverlay" class="forecast-dialog-overlay">
  <div class="forecast-dialog-content">
    <!-- Modal Header -->
    <div class="px-4 sm:px-6 py-3 border-b border-gray-200 bg-white flex flex-wrap items-center justify-between gap-3 shrink-0">
      <div class="flex items-center gap-3">
        <div class="w-9 h-9 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold text-lg shadow-sm">
          <i data-lucide="calculator" class="w-5 h-5"></i>
        </div>
        <div>
          <h3 class="text-base sm:text-lg font-extrabold text-gray-900 leading-tight">Purchase Order Forecasting</h3>
          <p class="text-xs text-gray-500 m-0">Forecast monthly stock requirements, item bonuses, and estimate purchase costs.</p>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <button type="button" onclick="downloadForecastPdf()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 shadow-sm transition">
          <i data-lucide="file-text" class="w-3.5 h-3.5 text-rose-500"></i>
          <span>Download PDF</span>
        </button>

        <button type="button" onclick="exportForecastToExcel()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg hover:bg-emerald-100 shadow-sm transition">
          <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
          <span>Export Excel</span>
        </button>

        <button type="button" id="saveForecastBtn" onclick="saveForecastData()" class="inline-flex items-center gap-1.5 px-4 py-1.5 text-xs font-bold text-white bg-blue-600 rounded-lg hover:bg-blue-700 shadow-sm transition">
          <i data-lucide="save" class="w-3.5 h-3.5"></i>
          <span>Save Forecast</span>
        </button>

        <button type="button" onclick="closeForecastModal()" class="w-8 h-8 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center transition">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>
    </div>

    <!-- Modal Controls Bar -->
    <div class="px-4 sm:px-6 py-2.5 bg-slate-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3 shrink-0">
      <div class="flex flex-wrap items-center gap-4">
        <!-- Month Picker -->
        <div class="flex items-center gap-2">
          <label for="dlgMonth" class="text-xs font-bold uppercase tracking-wider text-gray-600">Order Month *</label>
          <input type="month" id="dlgMonth" class="text-xs font-bold bg-white border border-gray-300 rounded-lg px-2.5 py-1 shadow-sm focus:ring-1 focus:ring-blue-500 outline-none">
        </div>

        <!-- Quick Select past month to clone/view -->
        <div class="flex items-center gap-2">
          <label for="dlgSavedMonths" class="text-xs font-bold uppercase tracking-wider text-gray-600">Quick Populate From Past Month:</label>
          <select id="dlgSavedMonths" class="text-xs bg-white border border-gray-300 rounded-lg px-2 py-1 shadow-sm focus:ring-1 focus:ring-blue-500 outline-none" style="min-width: 170px;">
            <option value="">Choose past month...</option>
          </select>
        </div>
      </div>

      <!-- Estimated Cost Display -->
      <div class="flex items-center gap-2 bg-white px-3.5 py-1 rounded-xl border border-blue-100 shadow-sm">
        <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Est. Total Cost:</span>
        <span id="dlg-total-cost-display" class="text-base font-extrabold text-blue-600">Rs 0.00</span>
      </div>
    </div>

    <!-- Modal Scrollable Table Body -->
    <div class="p-3 sm:p-4 flex-1 flex flex-col overflow-hidden bg-slate-100">
      <div class="forecast-table-container">
        <table id="forecastTable">
          <thead>
            <tr>
              <th style="width: 220px;">Medicine Name</th>
              <th style="width: 80px;">MRN</th>
              <th style="width: 75px;">Order Qty</th>
              <th style="width: 60px;">Pack Size</th>
              <th style="width: 60px;" title="Last Order Qty">LOQ</th>
              <th style="width: 65px;">Total Items</th>
              <th style="width: 70px;">Item Price</th>
              <th style="width: 75px;">Pack Price</th>
              <th style="width: 75px;">Retail Price</th>
              <th style="width: 55px;">SP %</th>
              <th style="width: 60px;">Bill Bonus</th>
              <th style="width: 55px;">BB %</th>
              <th style="width: 60px;">MR Bonus</th>
              <th style="width: 55px;">MRB %</th>
              <th style="width: 65px;" title="Total Expending Items">TEI</th>
              <th style="width: 70px;">Cost / Item</th>
              <th style="width: 85px;">Total Cost</th>
              <th style="width: 40px;">Act</th>
            </tr>
          </thead>
          <tbody id="forecastTableBody">
            <!-- Dynamic forecast rows added here -->
          </tbody>
        </table>
      </div>

      <!-- Table Bottom Footer with Action -->
      <div class="pt-3 flex items-center justify-between shrink-0">
        <button type="button" onclick="addForecastRow()" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-blue-700 bg-blue-50 border border-blue-200 rounded-lg hover:bg-blue-100 transition shadow-sm">
          <i data-lucide="plus" class="w-3.5 h-3.5"></i>
          <span>Add Item Row</span>
        </button>

        <div class="text-xs text-gray-500 font-medium">
          <span id="forecastRowCount">0</span> item(s) in current forecast
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Inline Add / Edit Medical Rep Modal -->
<div id="forecastRepModal" class="fixed inset-0 bg-black/50 hidden z-[1100] flex items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden">
    <div class="px-5 py-3.5 border-b border-gray-200 flex justify-between items-center bg-gray-50">
      <h3 class="text-sm font-bold text-gray-800 m-0" id="fRepModalTitle">Add Medical Rep</h3>
      <button type="button" onclick="closeForecastRepModal()" class="text-gray-400 hover:text-gray-600 text-lg leading-none">&times;</button>
    </div>
    <form id="fRepForm" onsubmit="saveForecastRep(event)" class="p-5 space-y-3">
      <input type="hidden" id="fRepId">
      <input type="hidden" id="fRepTargetRow">
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Code <span class="text-red-500">*</span></label>
          <input type="text" id="fRepCode" required class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs uppercase focus:ring-blue-500 focus:border-blue-500" placeholder="e.g. ANAN" oninput="this.dataset.manual='1'">
        </div>
        <div>
          <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Telephone</label>
          <input type="text" id="fRepTel" class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500" placeholder="07XXXXXXXX">
        </div>
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Full Name <span class="text-red-500">*</span></label>
        <input type="text" id="fRepName" required class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500" placeholder="Representative Name" oninput="autoSuggestForecastRepCode(this.value)">
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Company</label>
        <select id="fRepCompany" class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500">
          <option value="0">None / Unknown</option>
        </select>
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Description / Remarks</label>
        <textarea id="fRepDesc" rows="2" class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500" placeholder="Optional notes..."></textarea>
      </div>
      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="closeForecastRepModal()" class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded">Cancel</button>
        <button type="submit" id="fRepSaveBtn" class="px-3.5 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded">Save Rep</button>
      </div>
    </form>
  </div>
</div>

<script>
// =========================================================================
// GLOBAL STATE & INITIALIZATION
// =========================================================================
let monthlySummariesData = [];
let medicinesCatalog = [];
let forecastRepsList = [];
let forecastCompaniesList = [];
let forecastRowCount = 0;

function refreshIcons() {
  if (typeof lucide !== 'undefined') {
    lucide.createIcons();
  }
}

document.addEventListener('DOMContentLoaded', () => {
  refreshIcons();
  loadMonthlySummaries();
  preloadMedicinesCatalog();
  preloadRepsCatalog();
  preloadCompaniesCatalog();

  // Auto-focus Select2 search field when opened in modal
  if (window.jQuery) {
    $(document).on('select2:open', () => {
      setTimeout(() => {
        const searchInput = document.querySelector('.select2-container--open .select2-search__field');
        if (searchInput) searchInput.focus();
      }, 20);
    });
  }
});

// =========================================================================
// SUMMARY TABLE OVERVIEW LOGIC
// =========================================================================
async function loadMonthlySummaries() {
  const refreshIcon = document.getElementById('refresh-icon');
  if (refreshIcon) refreshIcon.classList.add('animate-spin');

  try {
    const res = await fetch('../api/orders/fetch.php');
    const result = await res.json();

    if (!result.success) {
      console.error("API error:", result);
      return;
    }

    monthlySummariesData = result.monthly_summaries || [];
    renderSummaryTable(monthlySummariesData);

    // Populate Dialog saved months dropdown
    const dlgSavedMonths = document.getElementById('dlgSavedMonths');
    if (dlgSavedMonths) {
      dlgSavedMonths.innerHTML = '<option value="">Choose past month...</option>';
      (result.months || []).forEach(m => {
        const opt = document.createElement('option');
        opt.value = m;
        opt.textContent = m;
        dlgSavedMonths.appendChild(opt);
      });
    }

  } catch (err) {
    console.error("Error loading monthly summaries:", err);
    document.getElementById('summaryTableBody').innerHTML = `
      <tr><td colspan="5" class="py-8 text-center text-rose-500 font-semibold">Error loading forecast sheets.</td></tr>
    `;
  } finally {
    if (refreshIcon) refreshIcon.classList.remove('animate-spin');
    refreshIcons();
  }
}

function renderSummaryTable(data) {
  const tbody = document.getElementById('summaryTableBody');
  document.getElementById('totalSheetsCount').textContent = data.length;

  if (!data || data.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="5" class="py-12 text-center text-gray-400">
          <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
          </svg>
          <p class="font-bold text-gray-600 text-sm m-0">No order forecast spreadsheets found</p>
          <p class="text-xs text-gray-400 mt-1">Click "+ New Forecast" above to create your first monthly forecast sheet.</p>
        </td>
      </tr>
    `;
    return;
  }

  tbody.innerHTML = '';
  data.forEach(row => {
    const tr = document.createElement('tr');
    tr.className = 'hover:bg-slate-50 transition-colors cursor-pointer group';
    
    const formattedCost = 'Rs ' + Number(row.total_cost || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const itemsCount = Number(row.total_items || 0).toLocaleString();
    const orderQty = Number(row.total_order_qty || 0).toLocaleString();

    tr.innerHTML = `
      <td class="py-3.5 px-4 sm:px-6">
        <div class="flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold shrink-0">
            <i data-lucide="calendar" class="w-4 h-4"></i>
          </div>
          <div>
            <span class="font-extrabold text-blue-700 text-sm group-hover:text-blue-800 transition">${row.order_month}</span>
            <span class="block text-[11px] text-gray-400 font-normal">Monthly Sheet</span>
          </div>
        </div>
      </td>
      <td class="py-3.5 px-4 text-center font-bold text-gray-900">${itemsCount}</td>
      <td class="py-3.5 px-4 text-right font-bold text-purple-700">${orderQty}</td>
      <td class="py-3.5 px-4 text-right sm:pr-6 font-extrabold text-emerald-700">${formattedCost}</td>
      <td class="py-3.5 px-4 text-center" onclick="event.stopPropagation()">
        <div class="flex items-center justify-center gap-1.5">
          <button type="button" onclick="openForecastModalForMonth('${row.order_month}')" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-lg transition border border-blue-200 shadow-sm" title="Open Fullscreen Forecast Sheet">
            <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
            <span>Open Editor</span>
          </button>
          <button type="button" onclick="exportMonthToExcel('${row.order_month}')" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition border border-emerald-200" title="Export Excel">
            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i>
          </button>
          <button type="button" onclick="exportMonthToPdf('${row.order_month}')" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg transition border border-rose-200" title="Download PDF">
            <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
          </button>
        </div>
      </td>
    `;

    tr.addEventListener('click', () => openForecastModalForMonth(row.order_month));
    tbody.appendChild(tr);
  });

  refreshIcons();
}

function filterSummaryTable() {
  const query = document.getElementById('monthSearchInput').value.toLowerCase().trim();
  if (!query) {
    renderSummaryTable(monthlySummariesData);
    return;
  }
  const filtered = monthlySummariesData.filter(r => r.order_month.toLowerCase().includes(query));
  renderSummaryTable(filtered);
}

// Export single month to Excel directly from row
async function exportMonthToExcel(month) {
  try {
    const res = await fetch(`../api/orders/fetch.php?order_month=${encodeURIComponent(month)}`);
    const result = await res.json();
    if (!result.success || !result.data || result.data.length === 0) {
      alert("No data available to export for " + month);
      return;
    }

    const colHeaders = ['Medicine Name', 'MRN / Rep', 'Expiry', 'Order Qty', 'Pack Size', 'Pack Qty', 'Total Items', 'Item Price', 'Pack Price', 'Retail Price', 'SP %', 'Bill Bonus', 'BB %', 'MR Bonus', 'MRB %', 'Total RI', 'Cost / Item', 'Total Cost', 'Order Month'];
    const rows = result.data.map(r => [
      r.medicine_name, r.rep_name, r.expire_date, r.order_qt, r.pack_size, r.pack_qt, r.total_item, r.item_price, r.pack_price, r.retail_price, r.sale_percentage, r.bill_bonus, r.bill_bonus_percent, r.rep_bonus, r.rep_bonus_percent, r.total_received_item, r.cost_per_item, r.final_profit, r.order_month
    ]);

    const ws = XLSX.utils.aoa_to_sheet([colHeaders, ...rows]);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'OrderForecast');
    XLSX.writeFile(wb, `Order_Forecast_${month}.xlsx`);
  } catch (err) {
    console.error("Export error:", err);
  }
}

// Export single month to PDF directly from row
async function exportMonthToPdf(month) {
  try {
    const res = await fetch(`../api/orders/fetch.php?order_month=${encodeURIComponent(month)}`);
    const result = await res.json();
    if (!result.success || !result.data || result.data.length === 0) {
      alert("No data available to export for " + month);
      return;
    }

    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('landscape');

    doc.setFontSize(14);
    doc.text(`Jeewaka Medical Center - Monthly Order Forecast (${month})`, 14, 15);
    doc.setFontSize(9);
    doc.text(`Generated on: ${new Date().toLocaleString()}`, 14, 22);

    const headers = ['Medicine Name', 'MRN', 'Expiry', 'OQ', 'PS', 'PQ', 'TI', 'IP', 'PP', 'RP', 'SP%', 'BB', 'BB%', 'MRB', 'MRB%', 'TRI', 'Cost/Item', 'Total Cost'];
    const body = result.data.map(r => [
      r.medicine_name, r.rep_name, r.expire_date, r.order_qt, r.pack_size, r.pack_qt, r.total_item, r.item_price, r.pack_price, r.retail_price, r.sale_percentage, r.bill_bonus, r.bill_bonus_percent, r.rep_bonus, r.rep_bonus_percent, r.total_received_item, r.cost_per_item, r.final_profit
    ]);

    doc.autoTable({
      head: [headers],
      body: body,
      startY: 26,
      styles: { fontSize: 6.5, cellPadding: 1.5 },
      headStyles: { fillColor: [30, 41, 59] }
    });

    doc.save(`Order_Forecast_${month}.pdf`);
  } catch (err) {
    console.error("Export PDF error:", err);
  }
}

// =========================================================================
// FORECAST MODAL (NEW / EDIT FORECAST FULL-SCREEN DIALOG)
// =========================================================================
async function preloadMedicinesCatalog() {
  try {
    const res = await fetch('../api/orders/medicine-latest.php');
    const result = await res.json();
    if (result.success) {
      medicinesCatalog = result.data || [];
    }
  } catch (err) {
    console.error("Error preloading medicines catalog:", err);
  }
}

async function preloadRepsCatalog() {
  try {
    const res = await fetch('../api/medical-rep/list.php?per_page=5000');
    const result = await res.json();
    forecastRepsList = result.data || [];
    refreshAllForecastRepSelects();
  } catch (err) {
    console.error("Error preloading reps catalog:", err);
  }
}

async function preloadCompaniesCatalog() {
  try {
    const res = await fetch('../api/companies/list.php?per_page=5000');
    const result = await res.json();
    forecastCompaniesList = result.data || [];
    const compSel = document.getElementById('fRepCompany');
    if (compSel) {
      compSel.innerHTML = '<option value="0">None / Unknown</option>';
      forecastCompaniesList.forEach(c => {
        compSel.innerHTML += `<option value="${c.id}">${c.name}</option>`;
      });
    }
  } catch (err) {
    console.error("Error preloading companies:", err);
  }
}

function getForecastRepOptionsHtml(selectedId = '') {
  let html = '<option value="">- None -</option>';
  html += '<option value="__new__">+ Add New MR...</option>';
  forecastRepsList.forEach(rep => {
    const sel = (selectedId && String(rep.id) === String(selectedId)) ? 'selected' : '';
    const label = rep.code || rep.name;
    html += `<option value="${rep.id}" ${sel}>${label}</option>`;
  });
  return html;
}

function refreshAllForecastRepSelects() {
  document.querySelectorAll('select.forecast-rep-select').forEach(sel => {
    const currentVal = sel.value;
    sel.innerHTML = getForecastRepOptionsHtml(currentVal);
    if (window.jQuery && $.fn.select2) {
      $(sel).val(currentVal).trigger('change.select2');
    }
    const r = sel.id.replace('f_mrn_', '');
    updateForecastRepBtnState(r);
  });
}

function openNewForecastModal() {
  const overlay = document.getElementById('forecastModalOverlay');
  overlay.classList.add('active');

  const today = new Date();
  const yyyy = today.getFullYear();
  const mm = String(today.getMonth() + 1).padStart(2, '0');
  const monthInput = document.getElementById('dlgMonth');
  monthInput.value = `${yyyy}-${mm}`;

  const tbody = document.getElementById('forecastTableBody');
  tbody.innerHTML = '';
  forecastRowCount = 0;
  addForecastRow();
  recalcForecastTotalCost();

  refreshIcons();
}

async function openForecastModalForMonth(month) {
  const overlay = document.getElementById('forecastModalOverlay');
  overlay.classList.add('active');

  const monthInput = document.getElementById('dlgMonth');
  if (month && month.length === 7) {
    monthInput.value = month;
  }

  const tbody = document.getElementById('forecastTableBody');
  tbody.innerHTML = '<tr><td colspan="19" class="py-8 text-center text-gray-500">Loading forecast data for ' + month + '...</td></tr>';

  try {
    const res = await fetch(`../api/orders/fetch.php?order_month=${encodeURIComponent(month)}`);
    const result = await res.json();

    tbody.innerHTML = '';
    forecastRowCount = 0;

    if (result.success && result.data && result.data.length > 0) {
      result.data.forEach(item => {
        addForecastRow(item);
      });
    } else {
      addForecastRow();
    }
    recalcForecastTotalCost();
  } catch (err) {
    console.error("Error loading month forecast details:", err);
    tbody.innerHTML = '';
    addForecastRow();
  }

  refreshIcons();
}

function closeForecastModal() {
  const overlay = document.getElementById('forecastModalOverlay');
  overlay.classList.remove('active');
}

// Close on Escape key
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    const overlay = document.getElementById('forecastModalOverlay');
    if (overlay && overlay.classList.contains('active')) {
      closeForecastModal();
    }
  }
});

// Quick Populate from past month
document.getElementById('dlgSavedMonths').addEventListener('change', async function() {
  const pastMonth = this.value;
  if (!pastMonth) return;

  if (!confirm(`Do you want to load all items and parameters from ${pastMonth} into this forecast editor?`)) {
    this.value = '';
    return;
  }

  try {
    const res = await fetch(`../api/orders/fetch.php?order_month=${encodeURIComponent(pastMonth)}`);
    const result = await res.json();
    if (result.success && result.data && result.data.length > 0) {
      const tbody = document.getElementById('forecastTableBody');
      tbody.innerHTML = '';
      forecastRowCount = 0;

      result.data.forEach(item => {
        addForecastRow(item);
      });
      recalcForecastTotalCost();
    }
  } catch (err) {
    console.error("Error loading past forecast data:", err);
  }
});

function getMedicineOptionsHtml(selectedId = '') {
  let html = '<option value="">Select Medicine</option>';
  medicinesCatalog.forEach(m => {
    const sel = String(m.id) === String(selectedId) ? 'selected' : '';
    html += `<option value="${m.id}" ${sel}>${m.name}</option>`;
  });
  return html;
}

function addForecastRow(rowData = null) {
  const tbody = document.getElementById('forecastTableBody');
  const r = forecastRowCount++;

  const selectedMediId = rowData ? (rowData.medicine_id || '') : '';
  const mrnId = rowData ? (rowData.rep_id || '') : '';
  const ex = rowData ? (rowData.expire_date ? rowData.expire_date.substring(5,7)+'/'+rowData.expire_date.substring(2,4) : '') : '';
  const oq = rowData ? (rowData.order_qt || '') : '';
  const ps = rowData ? (rowData.pack_size || '') : '';
  const pq = rowData ? (rowData.pack_qt || '') : '';
  const ti = rowData ? (rowData.total_item || '') : '';
  const ip = rowData ? (rowData.item_price || '') : '';
  const pp = rowData ? (rowData.pack_price || '') : '';
  const rp = rowData ? (rowData.retail_price || '') : '';
  const sp = rowData ? (rowData.sale_percentage || '') : '';
  const bb = rowData ? (rowData.bill_bonus || '') : '';
  const bbp = rowData ? (rowData.bill_bonus_percent || '') : '';
  const mrb = rowData ? (rowData.rep_bonus || '') : '';
  const mrbp = rowData ? (rowData.rep_bonus_percent || '') : '';
  const tri = rowData ? (rowData.total_received_item || '') : '';
  const cpi = rowData ? (rowData.cost_per_item || '') : '';
  const cost = rowData ? (rowData.final_profit || '') : '';

  const tr = document.createElement('tr');
  tr.id = `frow_${r}`;
  tr.innerHTML = `
    <td>
      <select id="f_medi_${r}" class="w-full text-xs" onchange="onForecastMedicineChange(${r})">
        ${getMedicineOptionsHtml(selectedMediId)}
      </select>
    </td>
    <td>
      <div class="flex items-center gap-0.5">
        <div class="flex-1 min-w-0">
          <select id="f_mrn_${r}" class="forecast-rep-select w-full text-xs">${getForecastRepOptionsHtml(mrnId)}</select>
        </div>
        <button type="button" id="f_repBtn_${r}" onclick="handleForecastRepBtnClick(${r})" title="Add New Medical Rep" class="shrink-0 w-5 h-6 rounded border border-gray-300 bg-gray-50 hover:bg-blue-50 hover:text-blue-600 text-gray-600 flex items-center justify-center text-[11px] font-bold leading-none">+</button>
      </div>
    </td>
    <td><input type="number" id="f_oq_${r}" value="${oq}" class="font-bold text-blue-700" placeholder="0" oninput="calcForecastRow(${r})"></td>
    <td><input type="number" id="f_ps_${r}" value="${ps}" oninput="calcForecastRow(${r})"></td>
    <td><input type="number" id="f_pq_${r}" value="${pq}" oninput="calcForecastRow(${r})"></td>
    <td><input type="text" id="f_ti_${r}" value="${ti}" readonly></td>
    <td><input type="number" id="f_ip_${r}" value="${ip}" step="0.01" oninput="calcForecastRow(${r})"></td>
    <td><input type="number" id="f_pp_${r}" value="${pp}" step="0.01" oninput="calcForecastRow(${r})"></td>
    <td><input type="number" id="f_rp_${r}" value="${rp}" step="0.01" oninput="calcForecastRow(${r})"></td>
    <td><input type="number" id="f_sp_${r}" value="${sp}" readonly></td>
    <td><input type="number" id="f_bb_${r}" value="${bb}" oninput="calcForecastRow(${r})"></td>
    <td><input type="number" id="f_bbp_${r}" value="${bbp}" readonly></td>
    <td><input type="number" id="f_mrb_${r}" value="${mrb}" oninput="calcForecastRow(${r})"></td>
    <td><input type="number" id="f_mrbp_${r}" value="${mrbp}" readonly></td>
    <td><input type="text" id="f_tri_${r}" value="${tri}" readonly></td>
    <td><input type="text" id="f_cpi_${r}" value="${cpi}" readonly class="font-semibold text-gray-700"></td>
    <td><input type="text" id="f_cost_${r}" value="${cost}" readonly class="font-bold text-emerald-700"></td>
    <td class="text-center">
      <button type="button" class="text-rose-500 hover:text-rose-700 p-1 transition" onclick="removeForecastRow(${r})">
        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
      </button>
    </td>
  `;

  tbody.appendChild(tr);

  // Initialize Select2 on the medicine select
  if (window.jQuery && $.fn.select2) {
    $(`#f_medi_${r}`).select2({
      dropdownParent: $('#forecastModalOverlay'),
      placeholder: 'Search Medicine...',
      width: '100%'
    }).on('select2:select', function() {
      onForecastMedicineChange(r);
    }).on('select2:open', function() {
      setTimeout(() => {
        const searchInput = document.querySelector('.select2-container--open .select2-search__field');
        if (searchInput) searchInput.focus();
      }, 30);
    });

    if (selectedMediId) {
      $(`#f_medi_${r}`).val(selectedMediId).trigger('change.select2');
    }

    $(`#f_mrn_${r}`).select2({
      dropdownParent: $('#forecastModalOverlay'),
      placeholder: '- None -',
      width: '100%'
    }).on('select2:select', function() {
      onForecastRepChanged(r);
    });
    if (mrnId) {
      $(`#f_mrn_${r}`).val(mrnId).trigger('change.select2');
    }
  }
  updateForecastRepBtnState(r);

  updateForecastRowCount();
  refreshIcons();
}

function removeForecastRow(r) {
  const row = document.getElementById(`frow_${r}`);
  if (row) row.remove();
  updateForecastRowCount();
  recalcForecastTotalCost();
}

function updateForecastRowCount() {
  const rows = document.querySelectorAll('#forecastTableBody tr');
  document.getElementById('forecastRowCount').textContent = rows.length;
}

function onForecastMedicineChange(r) {
  const mediSelect = document.getElementById(`f_medi_${r}`);
  const mediId = mediSelect.value;
  if (!mediId) return;

  const found = medicinesCatalog.find(m => String(m.id) === String(mediId));
  if (found) {
    const repSel = document.getElementById(`f_mrn_${r}`);
    if (repSel) {
      repSel.value = found.rep_id ? String(found.rep_id) : '';
      if (window.jQuery && $.fn.select2) {
        $(repSel).trigger('change.select2');
      }
      updateForecastRepBtnState(r);
    }
    document.getElementById(`f_ps_${r}`).value = found.pack_size || 1;
    document.getElementById(`f_pq_${r}`).value = found.pack_qt || 1;
    document.getElementById(`f_ti_${r}`).value = found.total_items || (found.pack_size * found.pack_qt);
    document.getElementById(`f_ip_${r}`).value = found.price_per_item || 0;
    document.getElementById(`f_pp_${r}`).value = found.price_per_pack || 0;
    document.getElementById(`f_rp_${r}`).value = found.retail_price || 0;
    document.getElementById(`f_sp_${r}`).value = found.sale_percentage || 0;
    document.getElementById(`f_bb_${r}`).value = found.bill_bonus || 0;
    document.getElementById(`f_bbp_${r}`).value = found.bill_bonus_percent || 0;
    document.getElementById(`f_mrb_${r}`).value = found.mr_bonus || 0;
    document.getElementById(`f_mrbp_${r}`).value = found.mr_bonus_percent || 0;
    document.getElementById(`f_tri_${r}`).value = found.total_received_item || 0;
    document.getElementById(`f_cpi_${r}`).value = found.cost_per_item ? Number(found.cost_per_item).toFixed(2) : '0.00';
    
    calcForecastRow(r);
  }
}

function calcForecastRow(r) {
  const oq = parseFloat(document.getElementById(`f_oq_${r}`).value) || 0;
  const ps = parseFloat(document.getElementById(`f_ps_${r}`).value) || 0;
  const pq = parseFloat(document.getElementById(`f_pq_${r}`).value) || 0;
  const pp = parseFloat(document.getElementById(`f_pp_${r}`).value) || 0;
  const ip = parseFloat(document.getElementById(`f_ip_${r}`).value) || 0;
  const rp = parseFloat(document.getElementById(`f_rp_${r}`).value) || 0;
  const bb = parseFloat(document.getElementById(`f_bb_${r}`).value) || 0;
  const mrb = parseFloat(document.getElementById(`f_mrb_${r}`).value) || 0;

  const totalItems = ps * pq;
  document.getElementById(`f_ti_${r}`).value = totalItems > 0 ? totalItems : '';

  const bbp = totalItems > 0 ? ((bb / totalItems) * 100).toFixed(0) : 0;
  document.getElementById(`f_bbp_${r}`).value = bbp;

  const mrbp = totalItems > 0 ? ((mrb / totalItems) * 100).toFixed(0) : 0;
  document.getElementById(`f_mrbp_${r}`).value = mrbp;

  const tri = totalItems + bb + mrb;
  document.getElementById(`f_tri_${r}`).value = tri;

  const cpi = tri > 0 ? ((pp > 0 ? pp : (ip * ps)) / (ps + (bb + mrb) / (pq > 0 ? pq : 1))) : ip;
  if (!isNaN(cpi) && cpi > 0) {
    document.getElementById(`f_cpi_${r}`).value = cpi.toFixed(2);
  }

  const unitCost = pp > 0 ? pp : (ip * (ps > 0 ? ps : 1));
  const rowCost = oq * unitCost;
  document.getElementById(`f_cost_${r}`).value = rowCost.toFixed(2);

  recalcForecastTotalCost();
}

function recalcForecastTotalCost() {
  let grandTotal = 0;
  document.querySelectorAll('[id^="f_cost_"]').forEach(inp => {
    const val = parseFloat(inp.value) || 0;
    grandTotal += val;
  });

  document.getElementById('dlg-total-cost-display').textContent = 
    'Rs ' + grandTotal.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// Export modal's current table to Excel
function exportForecastToExcel() {
  const month = document.getElementById('dlgMonth').value || 'New';
  const rows = document.querySelectorAll('#forecastTableBody tr');
  if (rows.length === 0) {
    alert('No forecast items to export.');
    return;
  }

  const colHeaders = ['Medicine Name', 'MRN', 'Order Qty', 'Pack Size', 'LOQ', 'Total Items', 'Item Price', 'Pack Price', 'Retail Price', 'SP %', 'Bill Bonus', 'BB %', 'MR Bonus', 'MRB %', 'TEI', 'Cost / Item', 'Total Cost'];
  const bodyData = [];

  rows.forEach(tr => {
    const r = tr.id.replace('frow_', '');
    const mediSelect = document.getElementById(`f_medi_${r}`);
    const mediText = mediSelect && mediSelect.selectedIndex >= 0 ? mediSelect.options[mediSelect.selectedIndex].text : '';
    if (!mediText || mediText === 'Select Medicine') return;

    bodyData.push([
      mediText,
      document.getElementById(`f_mrn_${r}`).value,
      document.getElementById(`f_oq_${r}`).value,
      document.getElementById(`f_ps_${r}`).value,
      document.getElementById(`f_pq_${r}`).value,
      document.getElementById(`f_ti_${r}`).value,
      document.getElementById(`f_ip_${r}`).value,
      document.getElementById(`f_pp_${r}`).value,
      document.getElementById(`f_rp_${r}`).value,
      document.getElementById(`f_sp_${r}`).value,
      document.getElementById(`f_bb_${r}`).value,
      document.getElementById(`f_bbp_${r}`).value,
      document.getElementById(`f_mrb_${r}`).value,
      document.getElementById(`f_mrbp_${r}`).value,
      document.getElementById(`f_tri_${r}`).value,
      document.getElementById(`f_cpi_${r}`).value,
      document.getElementById(`f_cost_${r}`).value
    ]);
  });

  if (bodyData.length === 0) {
    alert('No items in the forecast table to export.');
    return;
  }

  const ws = XLSX.utils.aoa_to_sheet([colHeaders, ...bodyData]);
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, ws, 'ForecastSheet');
  XLSX.writeFile(wb, `Order_Forecast_${month}.xlsx`);
}

// Save Forecast Data
async function saveForecastData() {
  const monthInput = document.getElementById('dlgMonth').value;
  if (!monthInput) {
    alert('Please select an order month (YYYY-MM).');
    return;
  }

  const rows = document.querySelectorAll('#forecastTableBody tr');
  if (rows.length === 0) {
    alert('Please add at least one medicine item to the forecast.');
    return;
  }

  const items = [];
  rows.forEach(tr => {
    const r = tr.id.replace('frow_', '');
    const mediSelect = document.getElementById(`f_medi_${r}`);
    if (!mediSelect || !mediSelect.value) return;

    items.push({
      medicine_id: mediSelect.value,
      rep: document.getElementById(`f_mrn_${r}`).value,
      ex: '',
      tc: document.getElementById(`f_oq_${r}`).value || 0,
      pSize: document.getElementById(`f_ps_${r}`).value || 1,
      pQT: document.getElementById(`f_pq_${r}`).value || 1,
      totalI: document.getElementById(`f_ti_${r}`).value || 1,
      pricePI: document.getElementById(`f_ip_${r}`).value || 0,
      pricePP: document.getElementById(`f_pp_${r}`).value || 0,
      retailerP: document.getElementById(`f_rp_${r}`).value || 0,
      cBonus: document.getElementById(`f_sp_${r}`).value || 0,
      bBonus: document.getElementById(`f_bb_${r}`).value || 0,
      bBP: document.getElementById(`f_bbp_${r}`).value || 0,
      mrBonus: document.getElementById(`f_mrb_${r}`).value || 0,
      mrBP: document.getElementById(`f_mrbp_${r}`).value || 0,
      totalRI: document.getElementById(`f_tri_${r}`).value || 0,
      costPI: document.getElementById(`f_cpi_${r}`).value || 0,
      profit: document.getElementById(`f_cost_${r}`).value || 0,
      date: monthInput
    });
  });

  if (items.length === 0) {
    alert('No medicine items selected in the forecast.');
    return;
  }

  const saveBtn = document.getElementById('saveForecastBtn');
  const originalText = saveBtn.innerHTML;
  saveBtn.disabled = true;
  saveBtn.innerHTML = `<span>Saving...</span>`;

  try {
    const res = await fetch('../api/orders/send.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        order_month: monthInput,
        items: items
      })
    });

    const result = await res.json();
    if (result.success) {
      alert(result.message || 'Forecast saved successfully!');
      closeForecastModal();
      // Reload main summary table
      loadMonthlySummaries();
    } else {
      alert('Error saving forecast: ' + (result.error || 'Unknown error'));
    }
  } catch (err) {
    console.error("Save error:", err);
    alert('Error connecting to server while saving forecast.');
  } finally {
    saveBtn.disabled = false;
    saveBtn.innerHTML = originalText;
    refreshIcons();
  }
}

// Download PDF
function downloadForecastPdf() {
  if (!window.jspdf || !window.jspdf.jsPDF) {
    alert('PDF library not ready. Please try again.');
    return;
  }

  const { jsPDF } = window.jspdf;
  const doc = new jsPDF('landscape');

  const month = document.getElementById('dlgMonth').value || 'New';
  doc.setFontSize(14);
  doc.text(`Jeewaka Medical Center - Monthly Order Forecast (${month})`, 14, 15);
  doc.setFontSize(9);
  doc.text(`Generated on: ${new Date().toLocaleString()}`, 14, 22);

  const table = document.getElementById('forecastTable');
  const headers = [];
  table.querySelectorAll('thead th').forEach((th, i) => {
    if (i < 18) headers.push(th.innerText.trim());
  });

  const body = [];
  table.querySelectorAll('#forecastTableBody tr').forEach(tr => {
    const row = [];
    const r = tr.id.replace('frow_', '');
    const mediSelect = document.getElementById(`f_medi_${r}`);
    const mediText = mediSelect && mediSelect.selectedIndex >= 0 ? mediSelect.options[mediSelect.selectedIndex].text : '';
    if (!mediText || mediText === 'Select Medicine') return;

    row.push(mediText);
    row.push(document.getElementById(`f_mrn_${r}`).value);
    row.push(document.getElementById(`f_oq_${r}`).value);
    row.push(document.getElementById(`f_ps_${r}`).value);
    row.push(document.getElementById(`f_pq_${r}`).value);
    row.push(document.getElementById(`f_ti_${r}`).value);
    row.push(document.getElementById(`f_ip_${r}`).value);
    row.push(document.getElementById(`f_pp_${r}`).value);
    row.push(document.getElementById(`f_rp_${r}`).value);
    row.push(document.getElementById(`f_sp_${r}`).value);
    row.push(document.getElementById(`f_bb_${r}`).value);
    row.push(document.getElementById(`f_bbp_${r}`).value);
    row.push(document.getElementById(`f_mrb_${r}`).value);
    row.push(document.getElementById(`f_mrbp_${r}`).value);
    row.push(document.getElementById(`f_tri_${r}`).value);
    row.push(document.getElementById(`f_cpi_${r}`).value);
    row.push(document.getElementById(`f_cost_${r}`).value);

    body.push(row);
  });

  if (body.length === 0) {
    alert('No items in the forecast table to export.');
    return;
  }

  doc.autoTable({
    head: [headers],
    body: body,
    startY: 26,
    styles: { fontSize: 6.5, cellPadding: 1.5 },
    headStyles: { fillColor: [30, 41, 59] }
  });

  doc.save(`Order_Forecast_${month}.pdf`);
}
function onForecastRepChanged(r) {
  const repSel = document.getElementById(`f_mrn_${r}`);
  if (repSel && repSel.value === '__new__') {
    repSel.value = '';
    if (window.jQuery && $.fn.select2) {
      $(repSel).trigger('change.select2');
    }
    updateForecastRepBtnState(r);
    openForecastRepModal(r, 'add');
    return;
  }
  updateForecastRepBtnState(r);
}

function updateForecastRepBtnState(r) {
  const repSel = document.getElementById(`f_mrn_${r}`);
  const btn = document.getElementById(`f_repBtn_${r}`);
  if (!repSel || !btn) return;
  if (repSel.value && repSel.value !== '__new__') {
    btn.innerHTML = '&#9998;';
    btn.title = 'Edit Selected Medical Rep';
    btn.classList.add('text-blue-600', 'bg-blue-50', 'border-blue-200');
    btn.classList.remove('text-gray-600', 'bg-gray-50', 'border-gray-300');
  } else {
    btn.innerHTML = '+';
    btn.title = 'Add New Medical Rep';
    btn.classList.remove('text-blue-600', 'bg-blue-50', 'border-blue-200');
    btn.classList.add('text-gray-600', 'bg-gray-50', 'border-gray-300');
  }
}

function handleForecastRepBtnClick(r) {
  const repSel = document.getElementById(`f_mrn_${r}`);
  if (repSel && repSel.value && repSel.value !== '__new__') {
    openForecastRepModal(r, 'edit');
  } else {
    openForecastRepModal(r, 'add');
  }
}

function autoSuggestForecastRepCode(nameVal) {
  const codeInput = document.getElementById('fRepCode');
  if (document.getElementById('fRepId').value || codeInput.dataset.manual === '1') return;
  codeInput.value = nameVal.replace(/[^a-zA-Z0-9]/g, '').toUpperCase().substring(0, 6);
}

function openForecastRepModal(r, mode = 'add') {
  const modal = document.getElementById('forecastRepModal');
  const form = document.getElementById('fRepForm');
  form.reset();
  const codeInput = document.getElementById('fRepCode');
  delete codeInput.dataset.manual;

  document.getElementById('fRepTargetRow').value = (r !== null && r !== undefined) ? r : '';

  if (mode === 'edit' && r !== null) {
    const repId = parseInt(document.getElementById(`f_mrn_${r}`).value, 10);
    const rep = forecastRepsList.find(rp => parseInt(rp.id, 10) === repId);
    if (!rep) return;

    document.getElementById('fRepModalTitle').textContent = 'Edit Medical Rep';
    document.getElementById('fRepId').value = rep.id;
    codeInput.value = rep.code || '';
    codeInput.dataset.manual = '1';
    document.getElementById('fRepName').value = rep.name || '';
    document.getElementById('fRepTel').value = rep.tel || '';
    document.getElementById('fRepCompany').value = rep.company_id || 0;
    document.getElementById('fRepDesc').value = rep.description || '';
  } else {
    document.getElementById('fRepModalTitle').textContent = 'Add Medical Rep';
    document.getElementById('fRepId').value = '';
  }

  modal.classList.remove('hidden');
  setTimeout(() => document.getElementById('fRepName').focus(), 50);
}

function closeForecastRepModal() {
  document.getElementById('forecastRepModal').classList.add('hidden');
}

async function saveForecastRep(e) {
  e.preventDefault();
  const id = document.getElementById('fRepId').value;
  const targetRow = document.getElementById('fRepTargetRow').value;
  const payload = {
    code: document.getElementById('fRepCode').value.trim().toUpperCase(),
    name: document.getElementById('fRepName').value.trim(),
    tel: document.getElementById('fRepTel').value.trim(),
    company_id: parseInt(document.getElementById('fRepCompany').value, 10) || 0,
    description: document.getElementById('fRepDesc').value.trim()
  };

  const endpoint = id ? '../api/medical-rep/edit.php' : '../api/medical-rep/create.php';
  if (id) payload.id = parseInt(id, 10);

  const btn = document.getElementById('fRepSaveBtn');
  btn.disabled = true;
  btn.textContent = 'Saving...';

  try {
    const res = await fetch(endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const result = await res.json();
    if (!result.success) {
      alert('Error: ' + (result.error || 'Could not save Medical Rep.'));
      return;
    }

    const savedId = id ? parseInt(id, 10) : parseInt(result.id, 10);
    await preloadRepsCatalog();

    if (targetRow !== '') {
      const repSel = document.getElementById(`f_mrn_${targetRow}`);
      if (repSel) {
        repSel.value = String(savedId);
        if (window.jQuery && $.fn.select2) {
          $(repSel).trigger('change.select2');
        }
        updateForecastRepBtnState(targetRow);
      }
    }
    closeForecastRepModal();
  } catch (err) {
    alert('Network error saving Medical Rep.');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Save Rep';
  }
}
</script>
