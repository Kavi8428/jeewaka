<?php
// pages/inventory/stock/index.php - Inventory Stock Management
$pageTitle = "Inventory Stock Levels";
$canAdjustStock = can_access('action:stock_adjust');
$canToggleMedicineStatus = can_access('action:status_medicines');
?>

<div class="space-y-5 sm:space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
        <div>
            <h2 class="text-xl sm:text-2xl font-extrabold text-gray-900 tracking-tight flex flex-wrap items-center gap-2 sm:gap-3">
                <span>Inventory Stock Levels</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                    Live Database
                </span>
            </h2>
            <p class="text-xs sm:text-sm text-gray-500 mt-1">Real-time item stock tracking, batch-level breakdowns, pack size metrics, and expiration warnings.</p>
        </div>
        <div class="flex items-center gap-2 sm:gap-2.5">
            <button onclick="fetchStockData()" class="inline-flex items-center gap-1.5 sm:gap-2 px-3 py-1.5 sm:px-3.5 sm:py-2 bg-white hover:bg-gray-50 text-gray-700 text-xs sm:text-sm font-medium rounded-xl border border-gray-200 shadow-sm hover:shadow transition-all duration-150">
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-gray-500" id="refresh-icon"></i>
                <span>Refresh</span>
            </button>
            <button onclick="exportToCSV()" class="inline-flex items-center gap-1.5 sm:gap-2 px-3 py-1.5 sm:px-3.5 sm:py-2 bg-white hover:bg-gray-50 text-gray-700 text-xs sm:text-sm font-medium rounded-xl border border-gray-200 shadow-sm hover:shadow transition-all duration-150">
                <i data-lucide="download" class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-gray-500"></i>
                <span>Export CSV</span>
            </button>
            <button onclick="printStockReport()" class="inline-flex items-center gap-1.5 sm:gap-2 px-3.5 py-1.5 sm:px-4 sm:py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm hover:shadow-md transition-all duration-150">
                <i data-lucide="printer" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></i>
                <span>Print Report</span>
            </button>
        </div>
    </div>

    <!-- KPI Summary Cards (5 Cards: Total Meds, Low Stock, Sale Value, Cost Value, Wholesale Value) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3 sm:gap-4">
        <!-- Total Medicines -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-gray-100 shadow-sm hover:shadow transition-all duration-200 flex items-center gap-3 sm:gap-4 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <i data-lucide="pill" class="w-5 h-5"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[10px] sm:text-[11px] font-bold text-gray-400 uppercase tracking-wider truncate">Total Medicines</p>
                <h3 class="text-sm sm:text-base lg:text-lg font-extrabold text-gray-900 mt-0.5 tracking-tight truncate" id="kpi-total-meds">-</h3>
            </div>
        </div>

        <!-- Low Stock Alert (<10) -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-gray-100 shadow-sm hover:shadow transition-all duration-200 flex items-center gap-3 sm:gap-4 cursor-pointer hover:border-amber-200 min-w-0" onclick="filterByQuickStatus('low_stock')">
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <i data-lucide="alert-triangle" class="w-5 h-5"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[10px] sm:text-[11px] font-bold text-gray-400 uppercase tracking-wider truncate">Low Stock (&lt; 10)</p>
                <h3 class="text-sm sm:text-base lg:text-lg font-extrabold text-amber-600 mt-0.5 tracking-tight truncate" id="kpi-low-stock">-</h3>
            </div>
        </div>

        <!-- Total Sale Stock Value (Retail x Stock) -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-gray-100 shadow-sm hover:shadow transition-all duration-200 flex items-center gap-3 sm:gap-4 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <i data-lucide="badge-dollar-sign" class="w-5 h-5"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[10px] sm:text-[11px] font-bold text-gray-400 uppercase tracking-wider truncate">Total Sale Value</p>
                <h3 class="text-xs sm:text-sm lg:text-base font-extrabold text-emerald-600 mt-0.5 tracking-tight truncate" id="kpi-sale-value">-</h3>
            </div>
        </div>

        <!-- Total Cost Value (Last GRN Cost x Stock) -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-gray-100 shadow-sm hover:shadow transition-all duration-200 flex items-center gap-3 sm:gap-4 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <i data-lucide="wallet" class="w-5 h-5"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[10px] sm:text-[11px] font-bold text-gray-400 uppercase tracking-wider truncate">Total Cost Value</p>
                <h3 class="text-xs sm:text-sm lg:text-base font-extrabold text-indigo-600 mt-0.5 tracking-tight truncate" id="kpi-cost-value">-</h3>
            </div>
        </div>

        <!-- Total Wholesale Value (Last GRN WS x Stock) -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-gray-100 shadow-sm hover:shadow transition-all duration-200 flex items-center gap-3 sm:gap-4 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                <i data-lucide="boxes" class="w-5 h-5"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-[10px] sm:text-[11px] font-bold text-gray-400 uppercase tracking-wider truncate">Total Wholesale Value</p>
                <h3 class="text-xs sm:text-sm lg:text-base font-extrabold text-purple-600 mt-0.5 tracking-tight truncate" id="kpi-ws-value">-</h3>
            </div>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-3.5 sm:p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 sm:gap-3 items-center">
            <!-- Search -->
            <div class="sm:col-span-2 lg:col-span-5 relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input type="text" id="filter-search" class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all placeholder-gray-400" placeholder="Search by medicine, brand, rep...">
            </div>

            <!-- Stock Status Filter -->
            <div class="sm:col-span-1 lg:col-span-3">
                <select id="filter-stock-status" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white text-gray-700">
                    <option value="all">All Stock Statuses</option>
                    <!-- <option value="in_stock">In Stock (&gt; 0 items)</option> -->
                    <option value="low_3">Critical Stock (&lt; 3 items)</option>
                    <option value="low_5">Low Stock (&lt; 5 items)</option>
                    <option value="low_stock">Low Stock (&lt; 10 items)</option>
                    <option value="low_100">Below 100 (&lt; 100 items)</option>
                    <option value="low_300">Below 300 (&lt; 300 items)</option>
                    <option value="low_500">Below 500 (&lt; 500 items)</option>
                    <option value="out_stock">Out of Stock (0 items)</option>
                </select>
            </div>

            <!-- Expiry Filter -->
            <div class="sm:col-span-1 lg:col-span-3">
                <select id="filter-expiry" class="w-full px-3 py-2 border border-gray-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white text-gray-700">
                    <option value="all">All Expiry Dates</option>
                    <option value="expired">Expired Only</option>
                    <option value="expiring_30">Expiring in &le; 30 Days</option>
                    <option value="expiring_60">Expiring in &le; 60 Days</option>
                    <option value="expiring_90">Expiring in &le; 90 Days</option>
                </select>
            </div>

            <!-- Clear Filters -->
            <div class="sm:col-span-2 lg:col-span-1">
                <button onclick="clearAllFilters()" title="Reset Filters" class="w-full py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-xl text-xs sm:text-sm font-semibold transition-colors flex items-center justify-center gap-1">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    <span class="sm:hidden lg:hidden">Reset</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Main Stock Table Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto overflow-y-auto max-h-[calc(100vh-300px)] min-h-[360px] relative">
            <table class="w-full text-left border-collapse text-xs sm:text-sm min-w-[1000px]" id="stock-table">
                <thead class="sticky top-0 z-10 bg-gray-50 border-b border-gray-200 text-xs font-semibold text-gray-500 uppercase tracking-wider select-none shadow-sm">
                    <tr>
                        <th class="px-3 py-3 w-10 text-center bg-gray-50">#</th>
                        <th class="px-3.5 py-3 min-w-[180px] bg-gray-50 cursor-pointer hover:text-blue-600 transition-colors" onclick="handleSort('name')">
                            <div class="flex items-center gap-1.5">
                                <span>Medicine Name</span>
                                <span id="sort-icon-name" class="text-gray-400">↕</span>
                            </div>
                        </th>
                        <th class="px-3.5 py-3 min-w-[130px] bg-gray-50">Generic</th>
                        <th class="px-2.5 py-3 w-16 text-center bg-gray-50">Rep</th>
                        <th class="px-2 py-3 w-14 text-center bg-gray-50 cursor-pointer hover:text-blue-600 transition-colors" onclick="handleSort('pack_size')">
                            <div class="flex items-center justify-center gap-1">
                                <span>Pack</span>
                                <span id="sort-icon-pack_size" class="text-gray-400">↕</span>
                            </div>
                        </th>
                        <th class="px-2.5 py-3 min-w-[90px] text-right bg-gray-50 cursor-pointer hover:text-blue-600 transition-colors" onclick="handleSort('total_qty')">
                            <div class="flex items-center justify-end gap-1">
                                <span>Stock</span>
                                <span id="sort-icon-total_qty" class="text-gray-400">↕</span>
                            </div>
                        </th>
                        <th class="px-2.5 py-3 min-w-[85px] text-right bg-gray-50 cursor-pointer hover:text-blue-600 transition-colors" onclick="handleSort('retail_price')">
                            <div class="flex items-center justify-end gap-1">
                                <span>Retail</span>
                                <span id="sort-icon-retail_price" class="text-gray-400">↕</span>
                            </div>
                        </th>
                        <th class="px-2.5 py-3 min-w-[100px] text-right bg-emerald-50/60 text-emerald-700 cursor-pointer hover:text-emerald-900 transition-colors" onclick="handleSort('sale_stock_value')">
                            <div class="flex items-center justify-end gap-1">
                                <span>Sale Value</span>
                                <span id="sort-icon-sale_stock_value" class="text-emerald-400">↕</span>
                            </div>
                        </th>
                        <th class="px-2.5 py-3 min-w-[100px] text-right bg-indigo-50/60 text-indigo-700 cursor-pointer hover:text-indigo-900 transition-colors" onclick="handleSort('cost_stock_value')">
                            <div class="flex items-center justify-end gap-1">
                                <span>Cost Value</span>
                                <span id="sort-icon-cost_stock_value" class="text-indigo-400">↕</span>
                            </div>
                        </th>
                        <th class="px-2.5 py-3 min-w-[100px] text-right bg-purple-50/60 text-purple-700 cursor-pointer hover:text-purple-900 transition-colors" onclick="handleSort('wholesale_stock_value')">
                            <div class="flex items-center justify-end gap-1">
                                <span>W/S Value</span>
                                <span id="sort-icon-wholesale_stock_value" class="text-purple-400">↕</span>
                            </div>
                        </th>
                        <th class="px-2.5 py-3 min-w-[105px] text-center bg-gray-50 cursor-pointer hover:text-blue-600 transition-colors" onclick="handleSort('nearest_expiry')">
                            <div class="flex items-center justify-center gap-1">
                                <span>Expiry</span>
                                <span id="sort-icon-nearest_expiry" class="text-gray-400">↕</span>
                            </div>
                        </th>
                        <th class="px-2.5 py-3 min-w-[95px] text-center bg-gray-50">Status</th>
                        <th class="px-2 py-3 w-10 text-center bg-gray-50"></th>
                    </tr>
                </thead>
                <tbody id="stock-tbody" class="divide-y divide-gray-100">
                    <!-- Loading State -->
                    <tr>
                        <td colspan="12" class="py-12 text-center text-gray-400">
                            <div class="flex flex-col items-center justify-center gap-3">
                                <i data-lucide="loader-2" class="w-8 h-8 text-blue-600 animate-spin"></i>
                                <span class="text-sm font-medium">Fetching inventory stock data...</span>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Table Footer / Pagination -->
        <div class="px-4 py-3 sm:px-6 sm:py-3.5 border-t border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs sm:text-sm text-gray-600">
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <span id="pagination-info">Showing 0 to 0 of 0 entries</span>
                <div class="flex items-center gap-1.5 ml-0 sm:ml-2">
                    <span class="text-xs text-gray-400">Rows per page:</span>
                    <select id="per-page-select" onchange="changePerPage(this.value)" class="px-2 py-1 bg-white border border-gray-200 rounded-lg text-xs font-semibold focus:outline-none focus:ring-1 focus:ring-blue-500">
                        <option value="10">10</option>
                        <option value="25" selected>25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                    </select>
                </div>
            </div>
            <div class="flex items-center gap-1.5" id="pagination-controls">
                <!-- Buttons rendered via JS -->
            </div>
        </div>
    </div>
</div>

<!-- Auto-Create GRN Confirmation Modal -->
<div id="auto-grn-modal" class="fixed inset-0 z-[9999] hidden bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden border border-gray-200">
        <div class="px-6 py-4 bg-amber-50 border-b border-amber-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-amber-900 m-0">No GRN Found — Create GRN?</h3>
                <p class="text-xs text-amber-700 mt-0.5 m-0">Medicine: <strong id="auto-grn-med-name">-</strong></p>
            </div>
            <button type="button" onclick="closeAutoGrnModal()" class="text-amber-700 hover:text-amber-900 text-xl font-bold px-2">&times;</button>
        </div>
        <div class="p-5 space-y-4 text-xs">
            <p class="text-gray-600 m-0">No GRN batch exists yet for this medicine. Would you like to create a GRN automatically with the resolved details below and save the new retail price? <span class="text-gray-500">(Existing stock quantity will be linked, not doubled.)</span></p>
            <input type="hidden" id="auto-grn-med-id">
            <input type="hidden" id="auto-grn-company-id">
            <input type="hidden" id="auto-grn-rep-id">
            <div class="grid grid-cols-3 gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200">
                <div><span class="text-[10px] font-bold uppercase text-gray-400 block">Company</span><span class="font-bold text-gray-800" id="auto-grn-company-name">-</span></div>
                <div><span class="text-[10px] font-bold uppercase text-gray-400 block">Medical Rep</span><span class="font-bold text-gray-800" id="auto-grn-rep-name">-</span></div>
                <div><span class="text-[10px] font-bold uppercase text-gray-400 block">Linked Stock</span><span class="font-bold text-blue-700" id="auto-grn-stock-qty">0</span></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Invoice No</label>
                    <input type="text" id="auto-grn-inv" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">New Retail Price (Rs.)</label>
                    <input type="number" step="0.01" min="0" id="auto-grn-retail" class="w-full px-3 py-1.5 border border-blue-400 rounded-lg text-xs font-bold text-gray-900">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Unit Cost (Rs.)</label>
                    <input type="number" step="0.01" min="0" id="auto-grn-cost" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Pack Size</label>
                    <input type="number" step="1" min="1" id="auto-grn-pack-size" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs">
                </div>
                <div class="col-span-2">
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Expiry Date (Optional)</label>
                    <input type="date" id="auto-grn-expiry" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs">
                </div>
            </div>
        </div>
        <div class="px-5 py-3 bg-gray-50 border-t border-gray-200 flex justify-end gap-2">
            <button type="button" onclick="closeAutoGrnModal()" class="px-4 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-bold rounded-lg">Cancel</button>
            <button type="button" id="btn-submit-auto-grn" onclick="submitAutoGrn()" class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm disabled:opacity-50">Create GRN &amp; Save Price</button>
        </div>
    </div>
</div>

<!-- Quantity Adjustment Modal (Admin) -->
<div id="adjust-modal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity opacity-0" id="adjust-modal-bg" onclick="closeAdjustModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6 transform scale-95 opacity-0 transition-all pointer-events-auto" id="adjust-modal-panel">
            <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <i data-lucide="edit-3" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Adjust Stock Quantity</h3>
                        <p class="text-xs text-gray-500" id="adjust-med-name">Medicine Name</p>
                    </div>
                </div>
                <button onclick="closeAdjustModal()" class="text-gray-400 hover:text-gray-600 p-1.5 hover:bg-gray-100 rounded-lg transition-colors">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form id="adjust-form" onsubmit="submitQuantityAdjustment(event)" class="mt-4 space-y-4">
                <input type="hidden" id="adjust-stock-id" value="">
                <input type="hidden" id="adjust-medicine-id" value="">

                <div class="bg-blue-50/70 border border-blue-100 rounded-xl p-3 text-xs text-blue-800 space-y-1">
                    <p class="font-semibold flex items-center gap-1.5">
                        <i data-lucide="info" class="w-3.5 h-3.5 text-blue-600"></i>
                        <span>Item-Level Quantity Adjustment</span>
                    </p>
                    <p class="text-blue-700">Stock quantities represent single physical items (units). Enter the verified inventory count below.</p>
                </div>

                <div id="adjust-batch-info" class="text-xs text-gray-500 bg-gray-50 p-3 rounded-xl border border-gray-100 hidden">
                    <!-- Dynamic batch details if updating specific batch -->
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">New Stock Count (Items)</label>
                    <input type="number" step="1" min="0" id="adjust-qty-input" required class="w-full px-4 py-2.5 border border-gray-300 rounded-xl text-base font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all">
                </div>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" onclick="closeAdjustModal()" class="px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100 rounded-xl transition-colors">Cancel</button>
                    <button type="submit" id="adjust-submit-btn" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-xl shadow-sm transition-colors flex items-center gap-2">
                        <i data-lucide="check" class="w-4 h-4"></i>
                        <span>Save Adjustment</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Batch Breakdown Modal Dialog -->
<div id="batch-modal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity opacity-0" id="batch-modal-bg" onclick="closeBatchModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-3 sm:p-4 pointer-events-none">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-5xl p-4 sm:p-6 transform scale-95 opacity-0 transition-all pointer-events-auto flex flex-col max-h-[85vh]" id="batch-modal-panel">
            <div class="flex items-center justify-between pb-3.5 border-b border-gray-100 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <i data-lucide="layers" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-bold text-gray-900 truncate" id="batch-modal-med-name">Medicine Name</h3>
                            <span class="text-[11px] font-bold bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full shrink-0" id="batch-modal-count-badge">0 batches</span>
                        </div>
                        <p class="text-xs text-gray-500 truncate" id="batch-modal-subtitle">Batch level tracking breakdown</p>
                    </div>
                </div>
                <button onclick="closeBatchModal()" class="text-gray-400 hover:text-gray-600 p-1.5 hover:bg-gray-100 rounded-lg transition-colors shrink-0">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="overflow-hidden flex-1 my-3 sm:my-4 pr-1 flex flex-col border border-gray-100 rounded-xl">
                <div class="overflow-auto flex-1 max-h-[400px]">
                    <table class="w-full text-left text-xs min-w-[620px] relative">
                        <thead class="sticky top-0 z-10 bg-gray-50 border-b border-gray-200 shadow-sm">
                            <tr class="text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                                <th class="py-2.5 px-3 text-center w-16 bg-gray-50">GRN</th>
                                <th class="py-2.5 px-3 bg-gray-50">INVOICE NO</th>
                                <th class="py-2.5 px-3 text-center bg-gray-50">GRN Date</th>
                                <th class="py-2.5 px-3 text-center bg-gray-50">Expiry</th>
                                <th class="py-2.5 px-3 text-right bg-gray-50">Cost</th>
                                <th class="py-2.5 px-3 text-right bg-gray-50">Wholesale</th>
                                <th class="py-2.5 px-3 text-right bg-gray-50">Retail Price</th>
                                <th class="py-2.5 px-3 text-center bg-gray-50">Pack Size</th>
                                <th class="py-2.5 px-3 text-right bg-gray-50">Item Received</th>
                            </tr>
                        </thead>
                        <tbody id="batch-modal-tbody" class="divide-y divide-gray-100">
                            <!-- Populated via JS -->
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="pt-3 border-t border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-3 shrink-0">
                <div class="text-xs text-gray-500 font-medium" id="batch-pagination-info"></div>
                <div class="flex items-center gap-1.5" id="batch-pagination-controls"></div>
                <button onclick="closeBatchModal()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition-colors w-full sm:w-auto">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Auto-Create GRN Confirmation Modal -->
<div id="auto-grn-modal" class="fixed inset-0 z-[9999] hidden bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden border border-gray-200">
        <div class="px-6 py-4 bg-amber-50 border-b border-amber-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-amber-900 m-0">No GRN Found — Create GRN?</h3>
                <p class="text-xs text-amber-700 mt-0.5 m-0">Medicine: <strong id="auto-grn-med-name">-</strong></p>
            </div>
            <button type="button" onclick="closeAutoGrnModal()" class="text-amber-700 hover:text-amber-900 text-xl font-bold px-2">&times;</button>
        </div>
        <div class="p-5 space-y-4 text-xs">
            <p class="text-gray-600 m-0">No GRN batch exists yet for this medicine. Would you like to create a GRN automatically with the resolved details below and save the new retail price? <span class="text-gray-500">(Existing stock quantity will be linked, not doubled.)</span></p>
            <input type="hidden" id="auto-grn-med-id">
            <input type="hidden" id="auto-grn-company-id">
            <input type="hidden" id="auto-grn-rep-id">
            <div class="grid grid-cols-3 gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200">
                <div><span class="text-[10px] font-bold uppercase text-gray-400 block">Company</span><span class="font-bold text-gray-800" id="auto-grn-company-name">-</span></div>
                <div><span class="text-[10px] font-bold uppercase text-gray-400 block">Medical Rep</span><span class="font-bold text-gray-800" id="auto-grn-rep-name">-</span></div>
                <div><span class="text-[10px] font-bold uppercase text-gray-400 block">Linked Stock</span><span class="font-bold text-blue-700" id="auto-grn-stock-qty">0</span></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Invoice No</label>
                    <input type="text" id="auto-grn-inv" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">New Retail Price (Rs.)</label>
                    <input type="number" step="0.01" min="0" id="auto-grn-retail" class="w-full px-3 py-1.5 border border-blue-400 rounded-lg text-xs font-bold text-gray-900">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Unit Cost (Rs.)</label>
                    <input type="number" step="0.01" min="0" id="auto-grn-cost" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Pack Size</label>
                    <input type="number" step="1" min="1" id="auto-grn-pack-size" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs">
                </div>
                <div class="col-span-2">
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Expiry Date (Optional)</label>
                    <input type="date" id="auto-grn-expiry" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs">
                </div>
            </div>
        </div>
        <div class="px-5 py-3 bg-gray-50 border-t border-gray-200 flex justify-end gap-2">
            <button type="button" onclick="closeAutoGrnModal()" class="px-4 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-bold rounded-lg">Cancel</button>
            <button type="button" id="btn-submit-auto-grn" onclick="submitAutoGrn()" class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm disabled:opacity-50">Create GRN &amp; Save Price</button>
        </div>
    </div>
</div>

<!-- Print Report Hidden Container -->
<div id="print-area" class="hidden"></div>

<style>
/* Sub-row expansion styling */
.batch-subrow {
    background-color: #f8fafc;
}
.batch-subrow td {
    padding: 0 !important;
}

@media print {
    body * {
        visibility: hidden;
    }
    #print-area, #print-area * {
        visibility: visible;
    }
    #print-area {
        display: block !important;
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        background: white;
        color: black;
        font-family: sans-serif;
    }
}
</style>

<script>
const canAdjustStock = <?php echo !empty($canAdjustStock) ? 'true' : 'false'; ?>;
const canToggleMedicineStatus = <?php echo !empty($canToggleMedicineStatus) ? 'true' : 'false'; ?>;
const isAdmin = canAdjustStock;
let stockData = [];

// Batch Modal Pagination State
let currentBatchItem = null;
let currentBatchPage = 1;
const batchPerPage = 10;

// Filter & Sort State
let currentPage = 1;
let perPage = 25;
let currentSort = 'name';
let currentDir = 'asc';
let searchDebounceTimer = null;

document.addEventListener('DOMContentLoaded', () => {
    // Initial fetch
    fetchStockData();

    // Attach search debounce listener
    const searchInput = document.getElementById('filter-search');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(() => {
                currentPage = 1;
                fetchStockData();
            }, 300);
        });
    }

    // Select filters
    document.getElementById('filter-stock-status').addEventListener('change', () => {
        currentPage = 1;
        fetchStockData();
    });
    document.getElementById('filter-expiry').addEventListener('change', () => {
        currentPage = 1;
        fetchStockData();
    });

    // Keyboard ESC listener for modals
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeBatchModal();
            closeAdjustModal();
        }
    });

    // Attach ContextMenu for table rows
    if (typeof ContextMenu !== 'undefined') {
        ContextMenu.attach('#stock-tbody tr.med-row', (row, e) => {
            const index = row.getAttribute('data-index');
            if (index === null || !stockData[index]) return [];
            const item = stockData[index];
            const batchCount = item.batches ? item.batches.length : 0;

            return [
                {
                    label: 'View Batch Breakdown (' + batchCount + ')',
                    icon: 'layers',
                    action: () => openBatchModal(item)
                },
                {
                    label: 'Sold History',
                    icon: 'history',
                    action: () => openSoldHistoryModal(item)
                },
                ...(isAdmin ? [{
                    label: 'Adjust Item Quantity',
                    icon: 'edit-3',
                    action: () => openAdjustModalForMedicine(item)
                }] : []),
                ...(canToggleMedicineStatus ? [{
                    label: 'Inactive Medicine',
                    icon: 'eye-off',
                    danger: true,
                    action: () => confirmHideMedicine(item)
                }] : []),
                {
                    label: 'View Medicine Profile',
                    icon: 'external-link',
                    action: () => {
                        window.location.href = 'index.php?page=items&search=' + encodeURIComponent(item.name);
                    }
                }
            ];
        });
    }
});

function fetchStockData() {
    const refreshIcon = document.getElementById('refresh-icon');
    if (refreshIcon) refreshIcon.classList.add('animate-spin');

    const search = document.getElementById('filter-search').value.trim();
    const stockStatus = document.getElementById('filter-stock-status').value;
    const expiryFilter = document.getElementById('filter-expiry').value;

    const params = new URLSearchParams({
        page: currentPage,
        per_page: perPage,
        sort: currentSort,
        dir: currentDir,
        search: search,
        stock_status: stockStatus,
        expiry_filter: expiryFilter
    });

    fetch('../api/stock/fetch.php?' + params.toString())
        .then(res => res.json())
        .then(res => {
            if (refreshIcon) refreshIcon.classList.remove('animate-spin');
            if (!res.success) {
                showToast(res.error || 'Failed to load stock data', 'error');
                return;
            }

            stockData = res.data || [];
            updateKPICards(res.kpis);
            renderStockTable(stockData);
            renderPagination(res.total, res.page, res.per_page, res.total_pages);
        })
        .catch(err => {
            if (refreshIcon) refreshIcon.classList.remove('animate-spin');
            console.error('Error fetching stock:', err);
            showToast('Network error while loading stock data', 'error');
        });
}

function updateKPICards(kpis) {
    if (!kpis) return;
    const totalMeds = (kpis.total_medicines || 0).toLocaleString();
    const lowStock = (kpis.low_stock_count || 0).toLocaleString();
    const fmtRs = (v) => 'Rs. ' + Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const elMeds = document.getElementById('kpi-total-meds');
    if (elMeds) { elMeds.textContent = totalMeds; elMeds.title = totalMeds; }

    const elLow = document.getElementById('kpi-low-stock');
    if (elLow) { elLow.textContent = lowStock; elLow.title = lowStock; }

    const elSale = document.getElementById('kpi-sale-value');
    if (elSale) { const s = fmtRs(kpis.total_sale_stock_value); elSale.textContent = s; elSale.title = s; }

    const elCost = document.getElementById('kpi-cost-value');
    if (elCost) { const s = fmtRs(kpis.total_cost_stock_value); elCost.textContent = s; elCost.title = s; }

    const elWs = document.getElementById('kpi-ws-value');
    if (elWs) { const s = fmtRs(kpis.total_wholesale_stock_value); elWs.textContent = s; elWs.title = s; }
}

function renderStockTable(items) {
    const tbody = document.getElementById('stock-tbody');
    if (!tbody) return;

    if (items.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="12" class="py-12 text-center text-gray-500">
                    <div class="flex flex-col items-center justify-center gap-2">
                        <i data-lucide="package-open" class="w-10 h-10 text-gray-300"></i>
                        <p class="font-semibold text-gray-700">No stock records found</p>
                        <p class="text-xs text-gray-400">Try adjusting your filters or search keywords.</p>
                    </div>
                </td>
            </tr>
        `;
        if (typeof lucide !== 'undefined') lucide.createIcons({ el: tbody });
        return;
    }

    let html = '';
    const startIndex = (currentPage - 1) * perPage;

    items.forEach((item, index) => {
        const rowNum = startIndex + index + 1;

        // Sanitize string fields
        const cleanName = escapeHtml((item.name || '').replace(/^['"\s]+|['"\s]+$/g, ''));
        const cleanBrand = escapeHtml((item.brand_names || 'Generic').replace(/^['"\s]+|['"\s]+$/g, ''));
        const cleanRepFull = (item.rep_name || 'Unassigned').replace(/^['"\s]+|['"\s]+$/g, '');
        const cleanRepShort = (!cleanRepFull || cleanRepFull.toLowerCase() === 'unassigned') ? '-' : escapeHtml(cleanRepFull.substring(0, 4).toUpperCase());
        const cleanRepTitle = escapeHtml(cleanRepFull);

        // Status Badge formatting
        let statusBadgeHtml = '';
        if (item.stock_status === 'out_of_stock') {
            statusBadgeHtml = `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 whitespace-nowrap">Out of Stock</span>`;
        } else if (item.stock_status === 'low_stock') {
            statusBadgeHtml = `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap">⚠️ Low (&lt;10)</span>`;
        } else {
            statusBadgeHtml = `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">In Stock</span>`;
        }

        // Expiry formatting: Primary = Latest GRN Expiry; Secondary = Oldest active batch if earlier
        let expiryHtml = '<span class="text-gray-400">-</span>';
        const primaryExp = item.latest_expiry || item.nearest_expiry;
        const primaryExpStatus = item.latest_expiry ? (item.latest_expiry_status || item.expiry_status) : item.expiry_status;
        const primaryDays = item.latest_expiry ? item.latest_days_to_expiry : item.days_to_expiry;

        if (primaryExp) {
            let mainBadge = '';
            if (primaryExpStatus === 'expired') {
                mainBadge = `<span class="text-[11px] font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200 whitespace-nowrap" title="Latest GRN batch expired">${primaryExp} (Expired)</span>`;
            } else if (primaryExpStatus === 'expiring_soon') {
                mainBadge = `<span class="text-[11px] font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200 whitespace-nowrap" title="Latest GRN batch expiring soon">${primaryExp} (${primaryDays}d)</span>`;
            } else {
                mainBadge = `<span class="text-xs font-semibold text-gray-800 whitespace-nowrap" title="Latest GRN expiry">${primaryExp}</span>`;
            }

            let olderSub = '';
            if (item.total_qty > 0 && item.nearest_expiry && item.nearest_expiry !== primaryExp && item.nearest_expiry < primaryExp) {
                if (item.expiry_status === 'expired') {
                    olderSub = `<div class="text-[10px] font-bold text-rose-600 mt-0.5 whitespace-nowrap" title="An older in-stock batch has expired">Oldest: ${item.nearest_expiry} (Exp)</div>`;
                } else if (item.expiry_status === 'expiring_soon') {
                    olderSub = `<div class="text-[10px] font-semibold text-amber-600 mt-0.5 whitespace-nowrap" title="An older in-stock batch is expiring soon">Oldest: ${item.nearest_expiry}</div>`;
                } else {
                    olderSub = `<div class="text-[10px] text-gray-400 mt-0.5 whitespace-nowrap" title="Earliest in-stock batch expiry">Oldest: ${item.nearest_expiry}</div>`;
                }
            }
            expiryHtml = `<div class="flex flex-col items-center leading-tight">${mainBadge}${olderSub}</div>`;
        }

        // Pack size formatting
        const packSizeFormatted = Number(item.pack_size || 1).toLocaleString();

        // Valuation columns (computed from latest GRN)
        const saleVal = Number(item.sale_stock_value || 0);
        const costVal = Number(item.cost_stock_value || 0);
        const wsVal = Number(item.wholesale_stock_value || 0);
        const fmtMoney = (n) => n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        // Row background highlights for warning
        let rowBgClass = 'hover:bg-blue-50/40 transition-colors';
        if (item.expiry_status === 'expired' && item.total_qty > 0) {
            rowBgClass = 'bg-rose-50/30 hover:bg-rose-50/60 transition-colors';
        } else if (item.stock_status === 'out_of_stock') {
            rowBgClass = 'bg-gray-50/60 hover:bg-gray-100/60 text-gray-400 transition-colors';
        }

        html += `
            <tr class="med-row ${rowBgClass} group" data-index="${index}" data-id="${item.id}">
                <td class="px-3 py-2.5 text-center text-xs font-semibold text-gray-400">${rowNum}</td>
                <td class="px-3.5 py-2.5">
                    <div class="font-bold text-gray-900 group-hover:text-blue-600 transition-colors flex items-center gap-1.5">
                        <span>${cleanName}</span>
                        ${item.batches && item.batches.length > 1 ? `<span class="text-[10px] font-bold bg-blue-50 text-blue-700 hover:bg-blue-100 px-1.5 py-0.2 rounded-md transition-colors" title="${item.batches.length} batch breakdown entries">${item.batches.length}b</span>` : ''}
                    </div>
                </td>
                <td class="px-3.5 py-2.5 text-xs text-gray-600">
                    <div class="font-medium text-gray-800">${cleanBrand}</div>
                    ${item.category ? `<div class="text-[11px] text-gray-400">${escapeHtml(item.category)}</div>` : ''}
                </td>
                <td class="px-2.5 py-2.5 text-center text-xs text-gray-700 font-bold whitespace-nowrap" title="${cleanRepTitle}">
                    ${cleanRepShort}
                </td>
                <td class="px-2 py-2.5 text-center text-xs text-gray-700 font-medium">
                    <span class="bg-gray-100 text-gray-700 px-1.5 py-0.5 rounded-md font-mono">${packSizeFormatted}</span>
                </td>
                <td class="px-2.5 py-2.5 text-right whitespace-nowrap ${canAdjustStock ? 'cursor-text' : ''}" ${canAdjustStock ? `ondblclick="startInlineEdit(this, ${index}, 'quantity')" title="Double-click to edit stock"` : ''}>
                    <span class="text-xs sm:text-sm font-extrabold ${item.total_qty <= 0 ? 'text-gray-400' : (item.total_qty < 10 ? 'text-amber-600' : 'text-gray-900')}">
                        ${Number(item.total_qty).toLocaleString()}
                    </span>
                </td>
                <td class="px-2.5 py-2.5 text-right text-xs font-semibold text-gray-900 font-mono whitespace-nowrap ${canAdjustStock ? 'cursor-text' : ''}" ${canAdjustStock ? `ondblclick="startInlineEdit(this, ${index}, 'retail_price')" title="Double-click to edit retail price"` : ''}>
                    ${fmtMoney(Number(item.retail_price || 0))}
                </td>
                <td class="px-2.5 py-2.5 text-right text-xs font-bold font-mono whitespace-nowrap bg-emerald-50/30 text-emerald-700" title="Retail x Stock">
                    ${fmtMoney(saleVal)}
                </td>
                <td class="px-2.5 py-2.5 text-right text-xs font-bold font-mono whitespace-nowrap bg-indigo-50/30 text-indigo-700" title="Last GRN Cost (${fmtMoney(Number(item.latest_cost || 0))}) x Stock">
                    ${fmtMoney(costVal)}
                </td>
                <td class="px-2.5 py-2.5 text-right text-xs font-bold font-mono whitespace-nowrap bg-purple-50/30 text-purple-700" title="Last GRN Wholesale (${fmtMoney(Number(item.latest_wholesale || 0))}) x Stock">
                    ${fmtMoney(wsVal)}
                </td>
                <td class="px-3.5 py-2.5 text-center text-xs">
                    ${expiryHtml}
                </td>
                <td class="px-3.5 py-2.5 text-center text-xs">
                    ${statusBadgeHtml}
                </td>
                <td class="px-3 py-2.5 text-center relative" onclick="event.stopPropagation()">
                    <button type="button" class="kebab-btn p-1.5 text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors" title="Actions (Right-click row)" onclick="openRowContextMenu(event, ${index})">
                        <i data-lucide="more-vertical" class="w-4 h-4"></i>
                    </button>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons({ el: tbody });
}


// Inline double-click editing for Stock (Items) and Retail Price
function startInlineEdit(cell, index, field) {
    if (!canAdjustStock || !stockData[index] || cell.querySelector('input')) return;
    const item = stockData[index];
    const originalHtml = cell.innerHTML;
    const currentValue = field === 'quantity' ? Number(item.total_qty || 0) : Number(item.retail_price || 0);
    let finished = false;

    const input = document.createElement('input');
    input.type = 'number';
    input.min = '0';
    input.step = field === 'quantity' ? '1' : '0.01';
    input.value = currentValue;
    input.className = 'w-24 px-2 py-1 text-right text-sm font-bold text-gray-900 border border-blue-400 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500';
    cell.innerHTML = '';
    cell.appendChild(input);
    input.focus();
    input.select();
    input.addEventListener('click', (e) => e.stopPropagation());
    input.addEventListener('dblclick', (e) => e.stopPropagation());

    const cancel = () => {
        if (finished) return;
        finished = true;
        cell.innerHTML = originalHtml;
    };

    const save = () => {
        if (finished) return;
        const newValue = parseFloat(input.value);
        if (isNaN(newValue) || newValue < 0) {
            showToast('Please enter a valid non-negative value', 'error');
            cancel();
            return;
        }
        if (newValue === currentValue) {
            cancel();
            return;
        }
        finished = true;
        input.disabled = true;

        const payload = field === 'quantity'
            ? { medicine_id: parseInt(item.id), quantity: newValue }
            : { medicine_id: parseInt(item.id), retail_price: newValue };

        fetch('../api/stock/update.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast(field === 'quantity' ? 'Stock quantity updated successfully!' : 'Retail price updated successfully!', 'success');
                fetchStockData();
            } else if (data.needs_grn && field === 'retail_price') {
                cell.innerHTML = originalHtml;
                openAutoGrnModal(item, newValue, data.defaults || {});
            } else {
                cell.innerHTML = originalHtml;
                showToast(data.error || 'Failed to update', 'error');
            }
        })
        .catch(err => {
            cell.innerHTML = originalHtml;
            console.error('Inline update error:', err);
            showToast('Network error while updating', 'error');
        });
    };

    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            save();
        } else if (e.key === 'Escape') {
            e.preventDefault();
            cancel();
        }
    });
    input.addEventListener('blur', save);
}

function openAutoGrnModal(item, newPrice, defaults) {
    document.getElementById('auto-grn-med-id').value = item.id;
    document.getElementById('auto-grn-med-name').textContent = item.name || 'Medicine';
    document.getElementById('auto-grn-company-id').value = defaults.company_id || 0;
    document.getElementById('auto-grn-rep-id').value = defaults.medi_rep_id || 0;
    document.getElementById('auto-grn-company-name').textContent = defaults.company_name || 'Default Company';
    document.getElementById('auto-grn-rep-name').textContent = defaults.rep_name || 'Default Rep';
    document.getElementById('auto-grn-stock-qty').textContent = `${Number(defaults.total_items || 0).toLocaleString()} items`;
    document.getElementById('auto-grn-inv').value = defaults.inv_number || '';
    document.getElementById('auto-grn-cost').value = Number(defaults.cost_per_item || 0).toFixed(2);
    document.getElementById('auto-grn-pack-size').value = Number(defaults.pack_size || 1);
    document.getElementById('auto-grn-expiry').value = (defaults.expire_date && defaults.expire_date !== '0000-00-00') ? defaults.expire_date : '';
    document.getElementById('auto-grn-retail').value = Number(newPrice || 0).toFixed(2);
    document.getElementById('auto-grn-modal').classList.remove('hidden');
}

function closeAutoGrnModal() {
    document.getElementById('auto-grn-modal').classList.add('hidden');
}

function submitAutoGrn() {
    const btn = document.getElementById('btn-submit-auto-grn');
    btn.disabled = true;
    const payload = {
        medicine_id: parseInt(document.getElementById('auto-grn-med-id').value),
        retail_price: parseFloat(document.getElementById('auto-grn-retail').value) || 0,
        create_grn: true,
        inv_number: document.getElementById('auto-grn-inv').value.trim(),
        company_id: parseInt(document.getElementById('auto-grn-company-id').value) || 0,
        medi_rep_id: parseInt(document.getElementById('auto-grn-rep-id').value) || 0,
        cost_per_item: parseFloat(document.getElementById('auto-grn-cost').value) || 0,
        pack_size: parseFloat(document.getElementById('auto-grn-pack-size').value) || 1,
        expire_date: document.getElementById('auto-grn-expiry').value || '0000-00-00'
    };

    fetch('../api/stock/update.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        if (data.success) {
            closeAutoGrnModal();
            showToast(data.message || 'GRN created and retail price updated!', 'success');
            fetchStockData();
        } else {
            showToast(data.error || 'Failed to create GRN', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        showToast('Network error while creating GRN', 'error');
    });
}

function handleRowClick(event, index) {
    // If clicking a button, link, or context kebab button, ignore
    if (event.target.closest('button') || event.target.closest('a') || event.target.closest('.kebab-btn')) {
        return;
    }
    if (stockData && stockData[index]) {
        openBatchModal(stockData[index]);
    }
}

function openBatchModal(item) {
    if (!item) return;
    currentBatchItem = item;
    currentBatchPage = 1;

    const modal = document.getElementById('batch-modal');
    const bg = document.getElementById('batch-modal-bg');
    const panel = document.getElementById('batch-modal-panel');
    const nameEl = document.getElementById('batch-modal-med-name');
    const subEl = document.getElementById('batch-modal-subtitle');
    const countEl = document.getElementById('batch-modal-count-badge');

    if (!modal || !nameEl) return;

    const cleanName = (item.name || '').replace(/^['"\s]+|['"\s]+$/g, '');
    const cleanBrand = (item.brand_names || 'Generic').replace(/^['"\s]+|['"\s]+$/g, '');

    nameEl.textContent = cleanName;
    subEl.textContent = cleanBrand + (item.category ? ' • ' + item.category : '');
    countEl.textContent = (item.batches ? item.batches.length : 0) + ' batch(es)';

    renderBatchModalPage();

    if (typeof lucide !== 'undefined') lucide.createIcons({ el: modal });

    modal.classList.remove('hidden');
    setTimeout(() => {
        bg.classList.remove('opacity-0');
        panel.classList.remove('scale-95', 'opacity-0');
        panel.classList.add('scale-100', 'opacity-100');
    }, 10);
}

function renderBatchModalPage() {
    const tbody = document.getElementById('batch-modal-tbody');
    const info = document.getElementById('batch-pagination-info');
    const controls = document.getElementById('batch-pagination-controls');
    if (!tbody || !info || !controls || !currentBatchItem) return;

    const item = currentBatchItem;
    let rowsHtml = '';
    
    if (!item.batches || item.batches.length === 0) {
        rowsHtml = `
            <tr>
                <td colspan="7" class="py-8 text-center text-gray-400">
                    <p class="font-medium text-xs">No active batch tracking records found for this medicine.</p>
                </td>
            </tr>
        `;
        info.textContent = 'Showing 0 to 0 of 0 batches';
        controls.innerHTML = '';
    } else {
        const totalBatches = item.batches.length;
        const totalPages = Math.ceil(totalBatches / batchPerPage);
        
        // Ensure page is within bounds
        if (currentBatchPage > totalPages) currentBatchPage = totalPages;
        if (currentBatchPage < 1) currentBatchPage = 1;

        const startIndex = (currentBatchPage - 1) * batchPerPage;
        const endIndex = Math.min(startIndex + batchPerPage, totalBatches);
        const paginatedBatches = item.batches.slice(startIndex, endIndex);

        paginatedBatches.forEach((b, bIdx) => {
            let bExpHtml = '<span class="text-gray-400">-</span>';
            if (b.expire_date) {
                const today = new Date().toISOString().split('T')[0];
                if (b.expire_date < today) {
                    bExpHtml = `<span class="text-rose-600 font-bold bg-rose-50 px-2 py-0.5 rounded border border-rose-200">${b.expire_date} (Expired)</span>`;
                } else {
                    bExpHtml = `<span class="text-gray-700 font-medium">${b.expire_date}</span>`;
                }
            }

            const grnDisplay = b.grn_id ? `<span class="font-bold text-blue-700">#${b.grn_id}</span>` : '<span class="text-gray-400">N/A</span>';
            const invDisplay = (b.inv_number && b.inv_number !== 'N/A') ? `<span class="font-mono font-semibold text-gray-900">${escapeHtml(b.inv_number)}</span>` : '<span class="text-gray-400">N/A</span>';

            rowsHtml += `
                <tr class="hover:bg-blue-50/30 transition-colors text-xs">
                    <td class="py-2.5 px-3 text-center whitespace-nowrap">${grnDisplay}</td>
                    <td class="py-2.5 px-3 whitespace-nowrap">${invDisplay}</td>
                    <td class="py-2.5 px-3 text-center text-gray-600 whitespace-nowrap">${b.grn_date || '-'}</td>
                    <td class="py-2.5 px-3 text-center whitespace-nowrap">${bExpHtml}</td>
                    <td class="py-2.5 px-3 text-right font-mono text-gray-700 whitespace-nowrap">Rs. ${Number(b.cost || 0).toFixed(2)}</td>
                    <td class="py-2.5 px-3 text-right font-mono text-indigo-700 whitespace-nowrap">Rs. ${Number(b.wholesale_price || 0).toFixed(2)}</td>
                    <td class="py-2.5 px-3 text-right font-mono text-gray-900 whitespace-nowrap">Rs. ${Number(b.retail_price || 0).toFixed(2)}</td>
                    <td class="py-2.5 px-3 text-center text-gray-600">${Number(b.pack_size || 1)}</td>
                    <td class="py-2.5 px-3 text-right font-bold text-gray-900 whitespace-nowrap">
                        <div>${Number(b.received_qty ?? b.quantity).toLocaleString()} <span class="text-[10px] text-gray-400 font-normal">rcvd</span></div>
                        <div class="text-[10px] font-semibold ${Number(b.quantity) > 0 ? 'text-emerald-600' : 'text-gray-400'}">${Number(b.quantity).toLocaleString()} in stock</div>
                    </td>
                </tr>
            `;
        });

        // Update Info
        info.textContent = `Showing ${startIndex + 1} to ${endIndex} of ${totalBatches} batches`;

        // Update Pagination Controls
        let btnHtml = '';
        
        // Prev button
        btnHtml += `
            <button onclick="changeBatchPage(${currentBatchPage - 1})" ${currentBatchPage === 1 ? 'disabled' : ''} class="w-7 h-7 flex items-center justify-center rounded-lg border ${currentBatchPage === 1 ? 'border-gray-100 text-gray-300 cursor-not-allowed bg-gray-50' : 'border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-blue-600'} transition-colors">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </button>
        `;

        // Page numbers
        for (let i = 1; i <= totalPages; i++) {
            if (i === 1 || i === totalPages || (i >= currentBatchPage - 1 && i <= currentBatchPage + 1)) {
                btnHtml += `
                    <button onclick="changeBatchPage(${i})" class="w-7 h-7 flex items-center justify-center rounded-lg border text-xs font-bold transition-colors ${i === currentBatchPage ? 'border-blue-600 bg-blue-50 text-blue-700' : 'border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-blue-600'}">
                        ${i}
                    </button>
                `;
            } else if (i === currentBatchPage - 2 || i === currentBatchPage + 2) {
                btnHtml += `<span class="text-gray-400 text-xs px-1">...</span>`;
            }
        }

        // Next button
        btnHtml += `
            <button onclick="changeBatchPage(${currentBatchPage + 1})" ${currentBatchPage === totalPages ? 'disabled' : ''} class="w-7 h-7 flex items-center justify-center rounded-lg border ${currentBatchPage === totalPages ? 'border-gray-100 text-gray-300 cursor-not-allowed bg-gray-50' : 'border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-blue-600'} transition-colors">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </button>
        `;
        controls.innerHTML = btnHtml;
    }

    tbody.innerHTML = rowsHtml;
    if (typeof lucide !== 'undefined') lucide.createIcons({ el: tbody });
    if (typeof lucide !== 'undefined') lucide.createIcons({ el: controls });
}

function changeBatchPage(page) {
    currentBatchPage = page;
    renderBatchModalPage();
}

function closeBatchModal() {
    const modal = document.getElementById('batch-modal');
    const bg = document.getElementById('batch-modal-bg');
    const panel = document.getElementById('batch-modal-panel');
    if (!modal) return;

    bg.classList.add('opacity-0');
    panel.classList.remove('scale-100', 'opacity-100');
    panel.classList.add('scale-95', 'opacity-0');

    setTimeout(() => {
        modal.classList.add('hidden');
    }, 200);
}

function openRowContextMenu(e, index) {
    e.preventDefault();
    e.stopPropagation();
    if (!stockData[index] || typeof ContextMenu === 'undefined') return;

    const item = stockData[index];
    const rect = e.currentTarget.getBoundingClientRect();
    const batchCount = item.batches ? item.batches.length : 0;

    const items = [
        {
            label: 'View Batch Breakdown (' + batchCount + ')',
            icon: 'layers',
            action: () => openBatchModal(item)
        },
        {
            label: 'Sold History',
            icon: 'history',
            action: () => openSoldHistoryModal(item)
        },
        ...(canAdjustStock ? [{
            label: 'Adjust Item Quantity',
            icon: 'edit-3',
            action: () => openAdjustModalForMedicine(item)
        }] : []),
        ...(canToggleMedicineStatus ? [{
            label: 'Inactive Medicine',
            icon: 'eye-off',
            danger: true,
            action: () => confirmHideMedicine(item)
        }] : []),
        {
            label: 'View Medicine Profile',
            icon: 'external-link',
            action: () => {
                window.location.href = 'index.php?page=items&search=' + encodeURIComponent(item.name);
            }
        }
    ];

    ContextMenu.show(rect.left - 120, rect.bottom + 5, items);
}

function confirmHideMedicine(item) {
    if (!item || !item.id) return;
    const stockQty = parseFloat(item.total_qty || 0);
    let msg = `Hide "${item.name}" from the entire system?\n\nThis will mark it as Inactive and remove it from Stock Levels, Pharmacy, GRN, Order Forecast, and Dashboard totals. Historical records will remain intact.`;
    if (stockQty > 0) {
        msg += `\n\nWARNING: This medicine currently has ${stockQty} item(s) in stock.`;
    }
    if (!confirm(msg)) return;

    fetch('../api/medicine/status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ medicine_id: item.id, status: 0 })
    })
        .then(res => res.json())
        .then(res => {
            if (!res.success) {
                showToast(res.error || 'Failed to hide medicine', 'error');
                return;
            }
            showToast(res.message || 'Medicine hidden successfully', 'success');
            fetchStockData();
        })
        .catch(() => {
            showToast('Network error while hiding medicine', 'error');
        });
}

function handleSort(column) {
    if (currentSort === column) {
        currentDir = currentDir === 'asc' ? 'desc' : 'asc';
    } else {
        currentSort = column;
        currentDir = 'asc';
    }

    // Update icons
    const cols = ['name', 'pack_size', 'total_qty', 'retail_price', 'profit', 'nearest_expiry'];
    cols.forEach(c => {
        const el = document.getElementById('sort-icon-' + c);
        if (el) {
            if (c === currentSort) {
                el.textContent = currentDir === 'asc' ? '↑' : '↓';
                el.className = 'text-blue-600 font-bold';
            } else {
                el.textContent = '↕';
                el.className = 'text-gray-400';
            }
        }
    });

    fetchStockData();
}

function renderPagination(total, page, perPageNum, totalPages) {
    const info = document.getElementById('pagination-info');
    const controls = document.getElementById('pagination-controls');
    if (!info || !controls) return;

    if (total === 0) {
        info.textContent = 'Showing 0 to 0 of 0 entries';
        controls.innerHTML = '';
        return;
    }

    const start = (page - 1) * perPageNum + 1;
    const end = Math.min(total, page * perPageNum);
    info.textContent = `Showing ${start} to ${end} of ${total} entries`;

    let html = '';
    // Previous Button
    html += `
        <button onclick="goToPage(${page - 1})" ${page <= 1 ? 'disabled' : ''} class="px-3 py-1.5 border border-gray-200 rounded-lg text-xs font-semibold ${page <= 1 ? 'text-gray-300 cursor-not-allowed bg-gray-50' : 'text-gray-700 hover:bg-gray-100 bg-white'} transition-colors">
            Prev
        </button>
    `;

    // Page Numbers (limit visible window)
    const maxBtns = 5;
    let startPage = Math.max(1, page - 2);
    let endPage = Math.min(totalPages, startPage + maxBtns - 1);
    if (endPage - startPage + 1 < maxBtns) {
        startPage = Math.max(1, endPage - maxBtns + 1);
    }

    if (startPage > 1) {
        html += `<button onclick="goToPage(1)" class="px-3 py-1.5 border border-gray-200 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-100 bg-white">1</button>`;
        if (startPage > 2) html += `<span class="px-1 text-gray-400">...</span>`;
    }

    for (let p = startPage; p <= endPage; p++) {
        if (p === page) {
            html += `<button class="px-3 py-1.5 rounded-lg text-xs font-bold bg-blue-600 text-white shadow-sm">${p}</button>`;
        } else {
            html += `<button onclick="goToPage(${p})" class="px-3 py-1.5 border border-gray-200 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-100 bg-white">${p}</button>`;
        }
    }

    if (endPage < totalPages) {
        if (endPage < totalPages - 1) html += `<span class="px-1 text-gray-400">...</span>`;
        html += `<button onclick="goToPage(${totalPages})" class="px-3 py-1.5 border border-gray-200 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-100 bg-white">${totalPages}</button>`;
    }

    // Next Button
    html += `
        <button onclick="goToPage(${page + 1})" ${page >= totalPages ? 'disabled' : ''} class="px-3 py-1.5 border border-gray-200 rounded-lg text-xs font-semibold ${page >= totalPages ? 'text-gray-300 cursor-not-allowed bg-gray-50' : 'text-gray-700 hover:bg-gray-100 bg-white'} transition-colors">
            Next
        </button>
    `;

    controls.innerHTML = html;
}

function goToPage(page) {
    if (page < 1) return;
    currentPage = page;
    fetchStockData();
}

function changePerPage(val) {
    perPage = parseInt(val) || 25;
    currentPage = 1;
    fetchStockData();
}

function clearAllFilters() {
    document.getElementById('filter-search').value = '';
    document.getElementById('filter-stock-status').value = 'all';
    document.getElementById('filter-expiry').value = 'all';
    currentPage = 1;
    fetchStockData();
}

function filterByQuickStatus(status) {
    document.getElementById('filter-stock-status').value = status;
    currentPage = 1;
    fetchStockData();
}

function filterByQuickExpiry(expiry) {
    document.getElementById('filter-expiry').value = expiry;
    currentPage = 1;
    fetchStockData();
}

// Adjust Quantity Modal Functions
function openAdjustModalForMedicine(item) {
    document.getElementById('adjust-stock-id').value = '';
    document.getElementById('adjust-medicine-id').value = item.id;
    document.getElementById('adjust-med-name').textContent = item.name;
    document.getElementById('adjust-qty-input').value = item.total_qty;

    const bInfo = document.getElementById('adjust-batch-info');
    bInfo.classList.add('hidden');
    bInfo.innerHTML = '';

    openModalAnim();
}

function openAdjustModalForBatch(stockId, medId, medName, currentQty, invNumber) {
    document.getElementById('adjust-stock-id').value = stockId;
    document.getElementById('adjust-medicine-id').value = medId;
    document.getElementById('adjust-med-name').textContent = medName;
    document.getElementById('adjust-qty-input').value = currentQty;

    const bInfo = document.getElementById('adjust-batch-info');
    bInfo.classList.remove('hidden');
    bInfo.innerHTML = `<strong>Editing specific batch:</strong> GRN ${escapeHtml(invNumber)} (Stock ID: ${stockId})`;

    openModalAnim();
}

function openModalAnim() {
    const modal = document.getElementById('adjust-modal');
    const bg = document.getElementById('adjust-modal-bg');
    const panel = document.getElementById('adjust-modal-panel');

    modal.classList.remove('hidden');
    setTimeout(() => {
        bg.classList.remove('opacity-0');
        panel.classList.remove('scale-95', 'opacity-0');
        panel.classList.add('scale-100', 'opacity-100');
        document.getElementById('adjust-qty-input').focus();
    }, 20);
}

function closeAdjustModal() {
    const modal = document.getElementById('adjust-modal');
    const bg = document.getElementById('adjust-modal-bg');
    const panel = document.getElementById('adjust-modal-panel');

    bg.classList.add('opacity-0');
    panel.classList.remove('scale-100', 'opacity-100');
    panel.classList.add('scale-95', 'opacity-0');

    setTimeout(() => {
        modal.classList.add('hidden');
    }, 200);
}

function submitQuantityAdjustment(e) {
    e.preventDefault();
    const stockId = document.getElementById('adjust-stock-id').value;
    const medicineId = document.getElementById('adjust-medicine-id').value;
    const qty = parseFloat(document.getElementById('adjust-qty-input').value);

    if (isNaN(qty) || qty < 0) {
        showToast('Please enter a valid non-negative quantity', 'error');
        return;
    }

    const submitBtn = document.getElementById('adjust-submit-btn');
    submitBtn.disabled = true;
    submitBtn.innerHTML = `<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Saving...`;

    const payload = stockId ? { stock_id: parseInt(stockId), quantity: qty } : { medicine_id: parseInt(medicineId), quantity: qty };

    fetch('../api/stock/update.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = `<i data-lucide="check" class="w-4 h-4"></i><span>Save Adjustment</span>`;
        if (typeof lucide !== 'undefined') lucide.createIcons({ el: submitBtn });

        if (data.success) {
            showToast('Stock quantity updated successfully!', 'success');
            closeAdjustModal();
            fetchStockData();
        } else {
            showToast(data.error || 'Failed to update stock', 'error');
        }
    })
    .catch(err => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = `<i data-lucide="check" class="w-4 h-4"></i><span>Save Adjustment</span>`;
        if (typeof lucide !== 'undefined') lucide.createIcons({ el: submitBtn });
        console.error('Update error:', err);
        showToast('Network error while updating quantity', 'error');
    });
}

function exportToCSV() {
    const search = document.getElementById('filter-search') ? document.getElementById('filter-search').value.trim() : '';
    const stockStatus = document.getElementById('filter-stock-status') ? document.getElementById('filter-stock-status').value : 'all';
    const expiryFilter = document.getElementById('filter-expiry') ? document.getElementById('filter-expiry').value : 'all';

    showToast('Fetching full stock sheet for CSV export...', 'success');

    const params = new URLSearchParams({
        export: '1',
        sort: currentSort,
        dir: currentDir,
        search: search,
        stock_status: stockStatus,
        expiry_filter: expiryFilter
    });

    fetch('../api/stock/fetch.php?' + params.toString())
        .then(res => res.json())
        .then(res => {
            if (!res.success || !res.data || res.data.length === 0) {
                showToast(res.error || 'No stock data available to export', 'error');
                return;
            }

            const allItems = res.data;

            // Add UTF-8 BOM for Excel compatibility
            let csv = "\uFEFF#,Medicine Name,Generic,Category,Rep,Pack Size,Stock Qty (Items),Retail Price (Rs),Sale Stock Value (Rs),Cost Stock Value (Rs),Wholesale Stock Value (Rs),Nearest Expiry,Status\n";

            let sumSale = 0, sumCost = 0, sumWs = 0;
            allItems.forEach((item, index) => {
                const rowNum = index + 1;
                const cleanName = `"${(item.name || '').replace(/^['"\s]+|['"\s]+$/g, '').replace(/"/g, '""')}"`;
                const cleanBrand = `"${(item.brand_names || 'Generic').replace(/^['"\s]+|['"\s]+$/g, '').replace(/"/g, '""')}"`;
                const cleanCat = `"${(item.category || '').replace(/"/g, '""')}"`;
                const rawRep = (item.rep_name || 'Unassigned').replace(/^['"\s]+|['"\s]+$/g, '');
                const shortRep = (!rawRep || rawRep.toLowerCase() === 'unassigned') ? '-' : rawRep.substring(0, 4).toUpperCase();
                const cleanRep = `"${shortRep.replace(/"/g, '""')}"`;
                const packSize = item.pack_size || 1;
                const qty = item.total_qty || 0;
                const retail = Number(item.retail_price || 0).toFixed(2);
                const saleVal = Number(item.sale_stock_value || 0);
                const costVal = Number(item.cost_stock_value || 0);
                const wsVal = Number(item.wholesale_stock_value || 0);
                sumSale += saleVal;
                sumCost += costVal;
                sumWs += wsVal;
                const expiry = item.latest_expiry || item.nearest_expiry || 'N/A';
                const status = item.stock_status === 'out_of_stock' ? 'Out of Stock' : (item.stock_status === 'low_stock' ? 'Low Stock' : 'In Stock');

                csv += `${rowNum},${cleanName},${cleanBrand},${cleanCat},${cleanRep},${packSize},${qty},${retail},${saleVal.toFixed(2)},${costVal.toFixed(2)},${wsVal.toFixed(2)},${expiry},${status}\n`;
            });
            csv += `,"GRAND TOTALS",,,,,,,${sumSale.toFixed(2)},${sumCost.toFixed(2)},${sumWs.toFixed(2)},,\n`;

            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.style.display = 'none';
            a.href = url;
            const fileName = `Stock_Report_All_${new Date().toISOString().split('T')[0]}.csv`;
            a.setAttribute('download', fileName);
            document.body.appendChild(a);
            a.click();

            setTimeout(() => {
                if (document.body.contains(a)) {
                    document.body.removeChild(a);
                }
                URL.revokeObjectURL(url);
            }, 150);

            showToast(`Exported all ${allItems.length.toLocaleString()} stock records to CSV!`, 'success');
        })
        .catch(err => {
            console.error('Export error:', err);
            showToast('Network error while exporting stock sheet', 'error');
        });
}

function printStockReport() {
    const printArea = document.getElementById('print-area');
    if (!printArea) return;

    showToast('Preparing complete stock report for printing...', 'success');

    const search = document.getElementById('filter-search') ? document.getElementById('filter-search').value.trim() : '';
    const stockStatus = document.getElementById('filter-stock-status') ? document.getElementById('filter-stock-status').value : 'all';
    const expiryFilter = document.getElementById('filter-expiry') ? document.getElementById('filter-expiry').value : 'all';

    const params = new URLSearchParams({
        export: '1',
        sort: currentSort,
        dir: currentDir,
        search: search,
        stock_status: stockStatus,
        expiry_filter: expiryFilter
    });

    fetch('../api/stock/fetch.php?' + params.toString())
        .then(res => res.json())
        .then(res => {
            if (!res.success || !res.data || res.data.length === 0) {
                showToast('No stock data available to print', 'error');
                return;
            }

            const allItems = res.data;
            let rowsHtml = '';
            allItems.forEach((item) => {
                const cleanName = (item.name || '').replace(/^['"\s]+|['"\s]+$/g, '');
                const status = item.stock_status === 'out_of_stock' ? 'Out of Stock' : (item.stock_status === 'low_stock' ? 'Low Stock' : 'In Stock');

                rowsHtml += `
                    <tr style="border-bottom: 2px solid #cbd5e1;">
                        <td style="padding: 12px 14px; font-weight: 800; font-size: 18px; color: #0f172a;">${escapeHtml(cleanName)}</td>
                        <td style="padding: 12px 14px; text-align: center; font-weight: 800; font-size: 18px;">${escapeHtml(status)}</td>
                        <td style="padding: 12px 14px; text-align: right; font-weight: 900; font-size: 20px; color: #0f172a;">${Number(item.total_qty).toLocaleString()}</td>
                    </tr>
                `;
            });

            const nowStr = new Date().toLocaleString();
            printArea.innerHTML = `
                <div style="padding: 20px; font-family: Arial, sans-serif;">
                    <div style="text-align: center; margin-bottom: 18px; border-bottom: 3px solid #0f172a; padding-bottom: 10px;">
                        <h1 style="margin: 0; font-size: 26px; font-weight: 900; letter-spacing: 0.5px;">JEEWAKA MEDICAL CENTER — STOCK LIST</h1>
                        <p style="margin: 6px 0 0 0; font-size: 14px; font-weight: 700; color: #334155;">${allItems.length.toLocaleString()} Items • ${nowStr}</p>
                    </div>
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background-color: #e2e8f0; border-bottom: 3px solid #0f172a;">
                                <th style="padding: 12px 14px; text-align: left; font-size: 18px; font-weight: 900; text-transform: uppercase;">Medicine Name</th>
                                <th style="padding: 12px 14px; text-align: center; font-size: 18px; font-weight: 900; text-transform: uppercase;">Availability</th>
                                <th style="padding: 12px 14px; text-align: right; font-size: 18px; font-weight: 900; text-transform: uppercase;">Stock Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${rowsHtml}
                        </tbody>
                    </table>
                </div>
            `;

            window.print();
        })
        .catch(err => {
            console.error('Print fetch error:', err);
            showToast('Network error preparing print report', 'error');
        });
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `fixed bottom-5 right-5 z-[9999] px-4 py-3 rounded-xl shadow-xl text-white text-sm font-semibold flex items-center gap-2 transform transition-all duration-200 translate-y-3 opacity-0 ${type === 'error' ? 'bg-rose-600' : 'bg-emerald-600'}`;
    toast.innerHTML = `
        <i data-lucide="${type === 'error' ? 'alert-circle' : 'check-circle-2'}" class="w-5 h-5"></i>
        <span>${escapeHtml(message)}</span>
    `;
    document.body.appendChild(toast);
    if (typeof lucide !== 'undefined') lucide.createIcons({ el: toast });

    setTimeout(() => {
        toast.classList.remove('translate-y-3', 'opacity-0');
    }, 10);

    setTimeout(() => {
        toast.classList.add('translate-y-3', 'opacity-0');
        setTimeout(() => toast.remove(), 200);
    }, 3000);
}

// =========================================================================
// FULL-SCREEN SOLD HISTORY MODAL
// =========================================================================
let soldHistoryState = {
    medicineId: 0,
    medicineName: '',
    brandNames: '',
    totalQty: 0,
    page: 1,
    perPage: 50,
    totalPages: 1,
    canViewRevenue: false,
    rows: []
};

function getIsoDateOffset(daysAgo = 0) {
    const d = new Date();
    d.setDate(d.getDate() - daysAgo);
    return d.getFullYear() + '-' +
        String(d.getMonth() + 1).padStart(2, '0') + '-' +
        String(d.getDate()).padStart(2, '0');
}

function openSoldHistoryModal(item) {
    soldHistoryState.medicineId = item.id;
    soldHistoryState.medicineName = item.name || 'Medicine';
    soldHistoryState.brandNames = item.brand_names || '';
    soldHistoryState.totalQty = Number(item.total_qty || 0);
    soldHistoryState.page = 1;

    document.getElementById('sold-modal-med-name').textContent = soldHistoryState.medicineName;
    document.getElementById('sold-modal-med-meta').textContent = `${soldHistoryState.brandNames || 'Generic'} • ${item.category || 'Uncategorized'}`;
    document.getElementById('sold-modal-stock-badge').textContent = `Stock: ${soldHistoryState.totalQty.toLocaleString()} items`;

    // Default to last 30 days
    document.getElementById('sold-from').value = getIsoDateOffset(30);
    document.getElementById('sold-to').value = getIsoDateOffset(0);

    document.getElementById('sold-history-modal').classList.remove('hidden');
    if (typeof lucide !== 'undefined') lucide.createIcons();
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
        fromEl.value = getIsoDateOffset(0);
        toEl.value = getIsoDateOffset(0);
    } else if (preset === '7d') {
        fromEl.value = getIsoDateOffset(7);
        toEl.value = getIsoDateOffset(0);
    } else if (preset === '30d') {
        fromEl.value = getIsoDateOffset(30);
        toEl.value = getIsoDateOffset(0);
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
                tbody.innerHTML = `<tr><td colspan="10" class="py-10 text-center text-rose-500">${escapeHtml(res.error || 'Failed to load sold history')}</td></tr>`;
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
                            <td class="px-3 py-2.5 text-gray-700 whitespace-nowrap">${escapeHtml(r.sold_at)}</td>
                            <td class="px-3 py-2.5 font-mono font-bold text-gray-700">${r.serial ? '#' + r.serial : '-'}</td>
                            <td class="px-3 py-2.5 font-semibold text-gray-900">${escapeHtml(r.patient_name)}</td>
                            <td class="px-3 py-2.5 text-center font-bold text-indigo-700">${escapeHtml(r.doc_code)}</td>
                            <td class="px-3 py-2.5 text-center font-bold text-teal-700">${escapeHtml(r.pn_code)}</td>
                            <td class="px-3 py-2.5 text-center font-bold text-sky-700">${escapeHtml(r.cn_code || '-')}</td>
                            <td class="px-3 py-2.5 text-center font-mono text-gray-600 whitespace-nowrap">${escapeHtml(r.dosage)}</td>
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
            if (!res.success || !res.data || res.data.length === 0) {
                showToast('No sold history data to export', 'error');
                return;
            }
            let csv = '\uFEFFDate & Time,Serial,Patient,DOC,PN,CN,Dosage,Qty Sold,Discount %,' + (res.can_view_revenue ? 'Net Price (Rs.),' : '') + 'Bill Status\n';
            res.data.forEach(r => {
                const name = `"${String(r.patient_name || '').replace(/"/g, '""')}"`;
                csv += `${r.sold_at},${r.serial || ''},${name},${r.doc_code},${r.pn_code},${r.cn_code || '-'},${r.dosage},${r.qty},${r.discount_percent},${res.can_view_revenue ? Number(r.net_price || 0).toFixed(2) + ',' : ''}${r.bill_type}\n`;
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
<div id="sold-history-modal" class="fixed inset-0 z-[1050] hidden bg-white flex flex-col">
    <!-- Modal Header -->
    <div class="px-6 py-4 border-b border-gray-200 bg-slate-50 flex items-center justify-between shrink-0">
        <div class="flex items-center gap-3 min-w-0">
            <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                <i data-lucide="history" class="w-5 h-5"></i>
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h2 class="text-lg font-extrabold text-gray-900 truncate m-0" id="sold-modal-med-name">Medicine Name</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 shrink-0" id="sold-modal-stock-badge">Stock: 0</span>
                </div>
                <p class="text-xs text-gray-500 m-0" id="sold-modal-med-meta">Brand • Category</p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" onclick="exportSoldHistoryCsv()" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm flex items-center gap-1.5">
                <i data-lucide="download" class="w-4 h-4"></i> Export CSV
            </button>
            <button type="button" onclick="closeSoldHistoryModal()" class="p-2 text-gray-500 hover:text-gray-800 hover:bg-gray-200 rounded-xl transition-colors" title="Close (Esc)">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
    </div>

    <!-- Modal Body -->
    <div class="flex-1 overflow-hidden flex flex-col p-4 sm:p-6 gap-4 bg-slate-100">
        <!-- Filters -->
        <div class="bg-white rounded-xl border border-gray-200 p-3.5 flex flex-wrap items-end justify-between gap-3 shrink-0 shadow-sm">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">From Date</label>
                    <input type="date" id="sold-from" class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-gray-500 mb-1">To Date</label>
                    <input type="date" id="sold-to" class="px-3 py-1.5 border border-gray-300 rounded-lg text-xs focus:ring-2 focus:ring-blue-500 outline-none">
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

        <!-- Summary KPI Strip -->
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

        <!-- Sold History Table -->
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
                            <th class="px-3 py-3 text-center">CN</th>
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

<!-- Auto-Create GRN Confirmation Modal -->
<div id="auto-grn-modal" class="fixed inset-0 z-[9999] hidden bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden border border-gray-200">
        <div class="px-6 py-4 bg-amber-50 border-b border-amber-200 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-amber-900 m-0">No GRN Found — Create GRN?</h3>
                <p class="text-xs text-amber-700 mt-0.5 m-0">Medicine: <strong id="auto-grn-med-name">-</strong></p>
            </div>
            <button type="button" onclick="closeAutoGrnModal()" class="text-amber-700 hover:text-amber-900 text-xl font-bold px-2">&times;</button>
        </div>
        <div class="p-5 space-y-4 text-xs">
            <p class="text-gray-600 m-0">No GRN batch exists yet for this medicine. Would you like to create a GRN automatically with the resolved details below and save the new retail price? <span class="text-gray-500">(Existing stock quantity will be linked, not doubled.)</span></p>
            <input type="hidden" id="auto-grn-med-id">
            <input type="hidden" id="auto-grn-company-id">
            <input type="hidden" id="auto-grn-rep-id">
            <div class="grid grid-cols-3 gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200">
                <div><span class="text-[10px] font-bold uppercase text-gray-400 block">Company</span><span class="font-bold text-gray-800" id="auto-grn-company-name">-</span></div>
                <div><span class="text-[10px] font-bold uppercase text-gray-400 block">Medical Rep</span><span class="font-bold text-gray-800" id="auto-grn-rep-name">-</span></div>
                <div><span class="text-[10px] font-bold uppercase text-gray-400 block">Linked Stock</span><span class="font-bold text-blue-700" id="auto-grn-stock-qty">0</span></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Invoice No</label>
                    <input type="text" id="auto-grn-inv" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs font-mono">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">New Retail Price (Rs.)</label>
                    <input type="number" step="0.01" min="0" id="auto-grn-retail" class="w-full px-3 py-1.5 border border-blue-400 rounded-lg text-xs font-bold text-gray-900">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Unit Cost (Rs.)</label>
                    <input type="number" step="0.01" min="0" id="auto-grn-cost" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Pack Size</label>
                    <input type="number" step="1" min="1" id="auto-grn-pack-size" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs">
                </div>
                <div class="col-span-2">
                    <label class="block text-[11px] font-bold text-gray-600 mb-1">Expiry Date (Optional)</label>
                    <input type="date" id="auto-grn-expiry" class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs">
                </div>
            </div>
        </div>
        <div class="px-5 py-3 bg-gray-50 border-t border-gray-200 flex justify-end gap-2">
            <button type="button" onclick="closeAutoGrnModal()" class="px-4 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-bold rounded-lg">Cancel</button>
            <button type="button" id="btn-submit-auto-grn" onclick="submitAutoGrn()" class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm disabled:opacity-50">Create GRN &amp; Save Price</button>
        </div>
    </div>
</div>
