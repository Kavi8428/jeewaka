<?php
// pages/inventory/grn/index.php - GRN Invoices List
$pageTitle = "GRN Invoices";
$isAdmin = (isset($userRole) && strtolower($userRole) === 'admin');
$extraHead = '
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <style>
    .context-menu {
      display: none;
      position: absolute;
      z-index: 1000;
      background: white;
      border: 1px solid #e5e7eb;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
      border-radius: 0.375rem;
      min-width: 160px;
    }
    .context-menu.active {
      display: block;
    }
    .context-menu-item {
      padding: 0.5rem 1rem;
      font-size: 0.875rem;
      color: #374151;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .context-menu-item:hover {
      background-color: #f3f4f6;
    }
    .context-menu-item.text-red-600:hover {
      background-color: #fef2f2;
    }
    .table-container {
      max-height: calc(100vh - 250px);
      overflow-y: auto;
    }
    /* Sticky header for the table */
    .table-container thead th {
      position: sticky;
      top: 0;
      z-index: 10;
      background-color: #f9fafb;
    }
    /* Custom scrollbar */
    .table-container::-webkit-scrollbar {
      width: 6px;
      height: 6px;
    }
    .table-container::-webkit-scrollbar-track {
      background: #f1f1f1; 
    }
    .table-container::-webkit-scrollbar-thumb {
      background: #cbd5e1; 
      border-radius: 4px;
    }
    .table-container::-webkit-scrollbar-thumb:hover {
      background: #94a3b8; 
    }
    
    /* Full screen dialog styles */
    .grn-dialog-overlay {
      position: fixed;
      top: 0; left: 0; right: 0; bottom: 0;
      background: rgba(0,0,0,0.5);
      z-index: 1050;
      display: none;
    }
    .grn-dialog-overlay.active {
      display: flex;
      justify-content: center;
      align-items: center;
    }
    .grn-dialog {
      background: white;
      width: 100vw;
      height: 100vh;
      display: flex;
      flex-direction: column;
    }
    .grn-dialog-header {
      padding: 0.75rem 1.25rem;
      border-bottom: 1px solid #e5e7eb;
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: #f9fafb;
    }
    .grn-dialog-body {
      padding: 1rem;
      flex: 1;
      overflow-y: auto;
      overflow-x: hidden;
    }
    .grn-table-container {
      width: 100%;
      overflow-x: auto;
    }
    .grn-table-container table {
      width: 100%;
      table-layout: fixed;
      border-collapse: collapse;
    }
    .grn-table-container th {
      padding: 4px 2px;
      font-size: 0.7rem;
      font-weight: 700;
      border: 1px solid #cbd5e1;
      background-color: #f8fafc;
      color: #475569;
      white-space: nowrap;
      text-overflow: ellipsis;
      overflow: hidden;
    }
    .grn-table-container td {
      padding: 2px 2px;
      font-size: 0.72rem;
      border: 1px solid #e2e8f0;
      text-align: center;
      vertical-align: middle;
    }
    .grn-table-container input, .grn-table-container select {
      font-size: 0.72rem;
      padding: 1px 2px;
      border: 1px solid #cbd5e1;
      border-radius: 2px;
      width: 100%;
      height: 24px;
      box-sizing: border-box;
      text-align: center;
    }
    .grn-table-container input:focus {
      outline: none;
      border-color: #3b82f6;
      background-color: #eff6ff;
    }
    .grn-table-container input:read-only {
      background-color: #f8fafc;
      border-color: #e2e8f0;
      color: #334155;
    }
    /* Select2 overrides for compact table inputs & z-index */
    .select2-container--default .select2-selection--single {
      height: 24px !important;
      padding: 0 2px !important;
      font-size: 0.72rem !important;
      border-color: #cbd5e1 !important;
      border-radius: 2px !important;
      display: flex !important;
      align-items: center !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
      line-height: 22px !important;
      padding-left: 2px !important;
      padding-right: 14px !important;
      color: #1f2937 !important;
      text-align: left;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 22px !important;
      width: 16px !important;
    }
    .select2-dropdown {
      z-index: 9999 !important;
      font-size: 0.72rem !important;
    }
    .select2-search__field {
      font-size: 0.72rem !important;
      padding: 3px !important;
    }
  </style>
';
?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 flex flex-col h-full">
  <div class="p-6 border-b border-gray-100 flex-shrink-0">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div>
        <h3 class="text-lg font-bold text-gray-800 m-0">Good Receipt Notes (GRN)</h3>
        <p class="text-xs text-gray-500 m-0">Manage incoming supplier inventory batches and invoice statuses.</p>
      </div>
      <div>
        <button onclick="openGrnDialog()" class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 flex items-center gap-2">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
          New GRN Entry
        </button>
      </div>
    </div>

    <!-- Filters -->
    <div class="mt-6 flex flex-wrap items-center gap-3">
      <div class="relative flex-1 min-w-[200px]">
        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
          <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
        </div>
        <input type="text" id="searchInput" placeholder="Search invoices or companies..." class="block w-full pl-10 pr-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 bg-gray-50">
      </div>
      
      <select id="mrBonusFilter" class="border border-gray-200 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 bg-gray-50">
        <option value="">All MR Bonus Status</option>
        <option value="0">Pending</option>
        <option value="2">Partial</option>
        <option value="1">Completed</option>
      </select>

      <select id="paymentFilter" class="border border-gray-200 rounded-lg text-sm py-2 px-3 focus:ring-blue-500 focus:border-blue-500 bg-gray-50">
        <option value="">All Payments</option>
        <option value="0">Unpaid</option>
        <option value="1">Paid</option>
      </select>
    </div>
  </div>

  <!-- Table -->
  <div class="flex-1 table-container p-0">
    <table class="w-full text-left border-collapse" id="grnTable">
      <thead>
        <tr>
          <th class="py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider border-b border-gray-200 cursor-pointer hover:bg-gray-100" data-sort="g.id">GRN NO <span class="sort-icon"></span></th>
          <th class="py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider border-b border-gray-200 cursor-pointer hover:bg-gray-100" data-sort="g.inv_number">Invoice <span class="sort-icon"></span></th>
          <th class="py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider border-b border-gray-200 cursor-pointer hover:bg-gray-100" data-sort="c.name">Company <span class="sort-icon"></span></th>
          <th class="py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider border-b border-gray-200">Items</th>
          <th class="py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider border-b border-gray-200 text-right cursor-pointer hover:bg-gray-100" data-sort="total_tc">Total Cost <span class="sort-icon"></span></th>
          <th class="py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider border-b border-gray-200 text-center">MR Bonus</th>
          <th class="py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider border-b border-gray-200 text-center">Payment</th>
          <th class="py-3 px-4 text-xs font-semibold text-gray-500 uppercase tracking-wider border-b border-gray-200 cursor-pointer hover:bg-gray-100" data-sort="g.created_at">Date <span class="sort-icon"></span></th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100" id="grnTableBody">
        <tr><td colspan="8" class="text-center py-8 text-gray-500">Loading...</td></tr>
      </tbody>
    </table>
  </div>
  
  <!-- Pagination -->
  <div class="p-4 border-t border-gray-100 flex items-center justify-between bg-gray-50 rounded-b-xl flex-shrink-0">
    <div class="text-sm text-gray-500">
      Showing <span class="font-medium text-gray-900" id="pageStart">0</span> to <span class="font-medium text-gray-900" id="pageEnd">0</span> of <span class="font-medium text-gray-900" id="totalRecords">0</span> results
    </div>
    <div class="flex items-center gap-2">
      <button id="prevPageBtn" class="px-3 py-1.5 border border-gray-200 text-sm font-medium rounded hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed text-gray-700 bg-white">Previous</button>
      <div id="pageNumbers" class="flex gap-1"></div>
      <button id="nextPageBtn" class="px-3 py-1.5 border border-gray-200 text-sm font-medium rounded hover:bg-gray-100 disabled:opacity-50 disabled:cursor-not-allowed text-gray-700 bg-white">Next</button>
    </div>
  </div>
</div>

<!-- Inline Add / Edit Medical Rep Modal -->
<div id="grnRepModal" class="fixed inset-0 bg-black/50 hidden z-[1100] flex items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden">
    <div class="px-5 py-3.5 border-b border-gray-200 flex justify-between items-center bg-gray-50">
      <h3 class="text-sm font-bold text-gray-800 m-0" id="grnRepModalTitle">Add Medical Rep</h3>
      <button type="button" onclick="closeGrnRepModal()" class="text-gray-400 hover:text-gray-600 text-lg leading-none">&times;</button>
    </div>
    <form id="grnRepForm" onsubmit="saveGrnRep(event)" class="p-5 space-y-3">
      <input type="hidden" id="grnRepId">
      <input type="hidden" id="grnRepTargetRow">
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Code <span class="text-red-500">*</span></label>
          <input type="text" id="grnRepCode" required class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs uppercase focus:ring-blue-500 focus:border-blue-500" placeholder="e.g. ANAN" oninput="this.dataset.manual='1'">
        </div>
        <div>
          <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Telephone</label>
          <input type="text" id="grnRepTel" class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500" placeholder="07XXXXXXXX">
        </div>
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Full Name <span class="text-red-500">*</span></label>
        <input type="text" id="grnRepName" required class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500" placeholder="Representative Name" oninput="autoSuggestRepCode(this.value)">
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Company</label>
        <select id="grnRepCompany" class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500">
          <option value="0">None / Unknown</option>
        </select>
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Description / Remarks</label>
        <textarea id="grnRepDesc" rows="2" class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500" placeholder="Optional notes..."></textarea>
      </div>
      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="closeGrnRepModal()" class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded">Cancel</button>
        <button type="submit" id="grnRepSaveBtn" class="px-3.5 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded">Save Rep</button>
      </div>
    </form>
  </div>
</div>

<!-- Context Menu -->
<div id="grnContextMenu" class="context-menu">
  <div class="context-menu-item" id="ctxView">
    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
    View / MR Bonus
  </div>
  <div class="context-menu-item" id="ctxPayment">
    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
    Toggle Payment
  </div>
  <?php if ($isAdmin): ?>
  <div class="context-menu-item text-red-600" id="ctxDelete">
    <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
    Delete
  </div>
  <?php endif; ?>
</div>

<!-- Full Screen GRN Dialog -->
<div id="grnDialog" class="grn-dialog-overlay">
  <div class="grn-dialog">
    <div class="grn-dialog-header">
      <div class="flex items-center gap-4">
        <h2 class="text-xl font-bold text-gray-800 m-0" id="grnDialogTitle">New GRN Entry</h2>
        <span id="grnDialogIdBadge" class="bg-blue-100 text-blue-800 text-xs font-bold px-2.5 py-0.5 rounded hidden"></span>
      </div>
      <div class="flex items-center gap-3">
        <!-- Save Actions Dropdown -->
        <div class="relative inline-block text-left">
          <button type="button" class="inline-flex justify-center w-full rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:text-sm items-center gap-2" id="saveMenuBtn" onclick="document.getElementById('saveMenuDropdown').classList.toggle('hidden')">
            Save Options
            <svg class="-mr-1 ml-2 h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
          </button>
          <div id="saveMenuDropdown" class="origin-top-right absolute right-0 mt-2 w-56 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 divide-y divide-gray-100 focus:outline-none hidden z-50">
            <div class="py-1">
              <a href="#" onclick="saveGrn(0); return false;" class="group flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 hover:text-gray-900" id="optSavePending">
                Save
              </a>
            </div>
            <div class="py-1">
              <a href="#" onclick="toggleDialogPayment(); return false;" class="group flex items-center px-4 py-2 text-sm text-success hover:bg-green-50" id="optTogglePayment">
                Toggle Payment Status
              </a>
            </div>
          </div>
        </div>
        <button onclick="closeGrnDialog()" class="text-gray-400 hover:text-gray-500 focus:outline-none">
          <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
      </div>
    </div>
    
    <div class="grn-dialog-body">
      <!-- GRN Header info -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-3">
        <div>
          <label class="block text-[11px] font-bold uppercase text-gray-600 mb-0.5">Invoice Number <span class="text-red-500">*</span></label>
          <input type="text" id="dlgInvoice" class="block w-full border border-gray-300 rounded py-1 px-2 text-xs focus:ring-blue-500 focus:border-blue-500" placeholder="INV-001">
        </div>
        <div>
          <label class="block text-[11px] font-bold uppercase text-gray-600 mb-0.5">Company <span class="text-red-500">*</span></label>
          <select id="dlgCompany" class="block w-full border border-gray-300 rounded py-1 px-2 text-xs focus:ring-blue-500 focus:border-blue-500">
            <option value="">Select Company</option>
          </select>
        </div>
        <div>
          <label class="block text-[11px] font-bold uppercase text-gray-600 mb-0.5">Date <span class="text-red-500">*</span></label>
          <input type="date" id="dlgDate" class="block w-full border border-gray-300 rounded py-1 px-2 text-xs focus:ring-blue-500 focus:border-blue-500">
          <p class="text-[9px] text-gray-400 mt-0.5 leading-tight">Select GRN date.</p>
        </div>
        <div>
          <label class="block text-[11px] font-bold uppercase text-gray-600 mb-0.5">Total Cost (Rs)</label>
          <input type="text" id="dlgTotalCost" class="block w-full border border-gray-300 rounded py-1 px-2 text-xs font-bold bg-red-50 text-red-700" value="0.00" readonly>
        </div>
      </div>

      <!-- Items Table -->
      <div class="mb-1.5 flex justify-between items-center">
        <h4 class="text-xs font-bold text-gray-800 m-0">Items</h4>
        <button id="addRowBtn" onclick="addGrnRow()" class="px-2 py-1 bg-gray-100 text-gray-700 text-xs font-medium rounded hover:bg-gray-200 flex items-center gap-1 border border-gray-300">
          <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
          Add Row
        </button>
      </div>
      
      <div class="grn-table-container">
        <table id="grnItemsTable">
          <colgroup>
            <col style="width: 12.5%;"> <!-- Medicine Name -->
            <col style="width: 9.5%;">  <!-- MR -->
            <col style="width: 4.5%;">  <!-- EX -->
            <col style="width: 5%;">    <!-- TC -->
            <col style="width: 4%;">    <!-- PS -->
            <col style="width: 4%;">    <!-- PQ -->
            <col style="width: 4%;">    <!-- TI -->
            <col style="width: 5%;">    <!-- IP -->
            <col style="width: 5%;">    <!-- PP -->
            <col style="width: 5.5%;">  <!-- RP -->
            <col style="width: 4%;">    <!-- SP % -->
            <col style="width: 4%;">    <!-- BB -->
            <col style="width: 4%;">    <!-- BB % -->
            <col style="width: 6%;">    <!-- MRB -->
            <col style="width: 4%;">    <!-- MRB % -->
            <col style="width: 5%;">   <!-- T.R.I -->
            <col style="width: 5%;">   <!-- A.C.P -->
            <col style="width: 5%;">   <!-- P % -->
            <col style="width: 4%;">   <!-- Act -->
          </colgroup>
          <thead>
            <tr>
              <th>Medicine Name</th>
              <th>
                <div class="flex items-center justify-center gap-1">
                  <span>MR</span>
                  <button type="button" onclick="openGrnRepModal(null, 'add')" title="Add New Medical Rep" class="w-4 h-4 rounded bg-blue-100 hover:bg-blue-200 text-blue-700 flex items-center justify-center text-[10px] font-bold leading-none">+</button>
                </div>
              </th>
              <th>EX</th>
              <th>TC</th>
              <th>PS</th>
              <th>PQ</th>
              <th>TI</th>
              <th>IP</th>
              <th>PP</th>
              <th class="text-red-600">RP</th>
              <th>SP%</th>
              <th>BB</th>
              <th>BB%</th>
              <th class="text-blue-800">MRB</th>
              <th>MRB%</th>
              <th>T.R.I</th>
              <th class="font-bold">A.C.P</th>
              <th class="font-bold">P%</th>
              <th>Act</th>
            </tr>
          </thead>
          <tbody id="grnItemsBody">
            <!-- Rows injected here -->
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Inline Add / Edit Medical Rep Modal -->
<div id="grnRepModal" class="fixed inset-0 bg-black/50 hidden z-[1100] flex items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden">
    <div class="px-5 py-3.5 border-b border-gray-200 flex justify-between items-center bg-gray-50">
      <h3 class="text-sm font-bold text-gray-800 m-0" id="grnRepModalTitle">Add Medical Rep</h3>
      <button type="button" onclick="closeGrnRepModal()" class="text-gray-400 hover:text-gray-600 text-lg leading-none">&times;</button>
    </div>
    <form id="grnRepForm" onsubmit="saveGrnRep(event)" class="p-5 space-y-3">
      <input type="hidden" id="grnRepId">
      <input type="hidden" id="grnRepTargetRow">
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Code <span class="text-red-500">*</span></label>
          <input type="text" id="grnRepCode" required class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs uppercase focus:ring-blue-500 focus:border-blue-500" placeholder="e.g. ANAN" oninput="this.dataset.manual='1'">
        </div>
        <div>
          <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Telephone</label>
          <input type="text" id="grnRepTel" class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500" placeholder="07XXXXXXXX">
        </div>
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Full Name <span class="text-red-500">*</span></label>
        <input type="text" id="grnRepName" required class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500" placeholder="Representative Name" oninput="autoSuggestRepCode(this.value)">
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Company</label>
        <select id="grnRepCompany" class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500">
          <option value="0">None / Unknown</option>
        </select>
      </div>
      <div>
        <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Description / Remarks</label>
        <textarea id="grnRepDesc" rows="2" class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500" placeholder="Optional notes..."></textarea>
      </div>
      <div class="pt-2 flex justify-end gap-2">
        <button type="button" onclick="closeGrnRepModal()" class="px-3 py-1.5 text-xs font-medium text-gray-600 bg-gray-100 hover:bg-gray-200 rounded">Cancel</button>
        <button type="submit" id="grnRepSaveBtn" class="px-3.5 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded">Save Rep</button>
      </div>
    </form>
  </div>
</div>

<!-- MR Bonus Visit Tracking Modal -->
<div id="mrbTrackModal" class="fixed inset-0 bg-black/50 hidden z-[1100] flex items-center justify-center p-4">
  <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col max-h-[90vh]">
    <div class="px-5 py-3.5 border-b border-gray-200 flex justify-between items-center bg-gray-50 shrink-0">
      <div>
        <h3 class="text-sm font-bold text-gray-800 m-0" id="mrbModalTitle">MR Bonus Receipts</h3>
        <p class="text-[11px] text-gray-500 m-0" id="mrbModalSubtitle">Medicine • Rep • Invoice</p>
      </div>
      <button type="button" onclick="closeMrbTrackModal()" class="text-gray-400 hover:text-gray-600 text-lg leading-none">&times;</button>
    </div>

    <div class="p-5 overflow-y-auto space-y-4">
      <!-- Summary Strip -->
      <div class="grid grid-cols-3 gap-3">
        <div class="bg-slate-50 border border-slate-200 rounded-lg p-3 text-center">
          <div class="text-[10px] font-bold uppercase text-slate-500">Promised</div>
          <div class="text-base font-extrabold text-slate-800" id="mrbSumPromised">0</div>
          <div class="text-[10px] text-slate-400" id="mrbSumPromisedItems">0 items</div>
        </div>
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 text-center">
          <div class="text-[10px] font-bold uppercase text-blue-600">Came So Far</div>
          <div class="text-base font-extrabold text-blue-700" id="mrbSumReceived">0</div>
          <div class="text-[10px] text-blue-500" id="mrbSumReceivedItems">0 items</div>
        </div>
        <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-center">
          <div class="text-[10px] font-bold uppercase text-amber-600">Remains</div>
          <div class="text-base font-extrabold text-amber-700" id="mrbSumRemaining">0</div>
          <div class="text-[10px] text-amber-500" id="mrbSumRemainingItems">0 items</div>
        </div>
      </div>

      <!-- Add Visit Form -->
      <form id="mrbReceiptForm" onsubmit="submitMrbReceipt(event)" class="bg-blue-50/40 border border-blue-200 rounded-lg p-4 space-y-3">
        <input type="hidden" id="mrbTargetRow">
        <input type="hidden" id="mrbGrnItemId">
        <div class="flex items-center justify-between">
          <h4 class="text-xs font-bold text-gray-800 m-0">Record Rep Visit Delivery</h4>
          <button type="button" id="mrbFillAllBtn" onclick="fillAllRemainingMrb()" class="text-[11px] font-bold text-blue-600 hover:text-blue-800 underline">All Remaining</button>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Packs Brought <span class="text-red-500">*</span></label>
            <input type="number" step="any" min="0.01" id="mrbPacksInput" required oninput="updateMrbItemsPreview()" class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500" placeholder="e.g. 2">
            <div class="text-[10px] text-emerald-700 font-semibold mt-0.5" id="mrbItemsPreview">+0 items to stock</div>
          </div>
          <div>
            <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Date &amp; Time <span class="text-red-500">*</span></label>
            <input type="datetime-local" id="mrbDateTimeInput" required class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500">
          </div>
          <div>
            <label class="block text-[11px] font-bold uppercase text-gray-600 mb-1">Note</label>
            <input type="text" id="mrbNotesInput" class="w-full px-2.5 py-1.5 border border-gray-300 rounded text-xs focus:ring-blue-500 focus:border-blue-500" placeholder="Optional note...">
          </div>
        </div>
        <div class="flex justify-end">
          <button type="submit" id="mrbSubmitBtn" class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded shadow-sm">Add MR Bonus to Stock</button>
        </div>
      </form>

      <!-- Visit History Table -->
      <div>
        <h4 class="text-xs font-bold text-gray-700 mb-2">Visit History</h4>
        <div class="border border-gray-200 rounded-lg overflow-hidden">
          <table class="w-full text-left text-xs border-collapse">
            <thead class="bg-gray-50 text-gray-600 border-b border-gray-200">
              <tr>
                <th class="px-3 py-2">Date &amp; Time</th>
                <th class="px-3 py-2 text-right">Came</th>
                <th class="px-3 py-2 text-right">Remained</th>
                <th class="px-3 py-2">Recorded By</th>
                <th class="px-3 py-2">Notes</th>
              </tr>
            </thead>
            <tbody id="mrbHistoryBody" class="divide-y divide-gray-100">
              <tr><td colspan="5" class="px-3 py-4 text-center text-gray-400">No MR bonus receipts recorded yet.</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// State
let state = {
  data: [],
  page: 1,
  perPage: 10,
  search: '',
  mrStatus: '',
  payStatus: '',
  sort: 'g.created_at',
  dir: 'desc',
  total: 0
};
let ctxGrnId = null;
let editGrnId = null;
let companiesList = [];
let medicinesList = [];
let repsList = [];
let rowCount = 0;
let stagedMrbReceipts = {};

// Elements
const tableBody = document.getElementById('grnTableBody');
const searchInput = document.getElementById('searchInput');
const mrBonusFilter = document.getElementById('mrBonusFilter');
const paymentFilter = document.getElementById('paymentFilter');
const prevPageBtn = document.getElementById('prevPageBtn');
const nextPageBtn = document.getElementById('nextPageBtn');
const contextMenu = document.getElementById('grnContextMenu');
const grnDialog = document.getElementById('grnDialog');

// Initialization
document.addEventListener('DOMContentLoaded', () => {
  loadData();
  loadCompanies();
  loadMedicines();
  loadReps();

  const urlParams = new URLSearchParams(window.location.search);
  const openGrnParam = parseInt(urlParams.get('grn_id'), 10);
  if (openGrnParam > 0) {
    setTimeout(() => openGrnDialog(openGrnParam), 300);
  }
  
  // Event Listeners for filters
  let searchTimeout;
  searchInput.addEventListener('input', (e) => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
      state.search = e.target.value;
      state.page = 1;
      loadData();
    }, 300);
  });
  
  mrBonusFilter.addEventListener('change', (e) => {
    state.mrStatus = e.target.value;
    state.page = 1;
    loadData();
  });
  
  paymentFilter.addEventListener('change', (e) => {
    state.payStatus = e.target.value;
    state.page = 1;
    loadData();
  });
  
  // Sorting
  document.querySelectorAll('th[data-sort]').forEach(th => {
    th.addEventListener('click', () => {
      const field = th.dataset.sort;
      if (state.sort === field) {
        state.dir = state.dir === 'asc' ? 'desc' : 'asc';
      } else {
        state.sort = field;
        state.dir = 'asc';
      }
      updateSortIcons();
      loadData();
    });
  });
  
  // Pagination
  prevPageBtn.addEventListener('click', () => {
    if (state.page > 1) {
      state.page--;
      loadData();
    }
  });
  nextPageBtn.addEventListener('click', () => {
    state.page++;
    loadData();
  });

  // Context Menu Hide
  document.addEventListener('click', (e) => {
    if (!contextMenu.contains(e.target)) {
      contextMenu.classList.remove('active');
    }
  });
});

function updateSortIcons() {
  document.querySelectorAll('th[data-sort] .sort-icon').forEach(icon => {
    icon.innerHTML = '';
  });
  const activeTh = document.querySelector(`th[data-sort="${state.sort}"]`);
  if (activeTh) {
    const icon = activeTh.querySelector('.sort-icon');
    icon.innerHTML = state.dir === 'asc' 
      ? '<svg class="w-3 h-3 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>'
      : '<svg class="w-3 h-3 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>';
  }
}

async function loadData() {
  tableBody.innerHTML = '<tr><td colspan="8" class="text-center py-8 text-gray-500">Loading...</td></tr>';
  
  try {
    const params = new URLSearchParams({
      page: state.page,
      per_page: state.perPage,
      search: state.search,
      mr_status: state.mrStatus,
      pay_status: state.payStatus,
      sort: state.sort,
      dir: state.dir
    });
    
    const res = await fetch(`../api/grn/fetch.php?${params.toString()}`);
    const data = await res.json();
    
    state.data = data.data;
    state.total = data.pagination.total;
    
    renderTable();
    updatePagination(data.pagination);
  } catch (err) {
    console.error(err);
    tableBody.innerHTML = '<tr><td colspan="8" class="text-center py-8 text-red-500">Error loading data.</td></tr>';
  }
}

function renderTable() {
  tableBody.innerHTML = '';
  
  if (state.data.length === 0) {
    tableBody.innerHTML = '<tr><td colspan="8" class="text-center py-8 text-gray-500">No GRNs found.</td></tr>';
    return;
  }
  
  state.data.forEach(row => {
    const tr = document.createElement('tr');
    tr.className = 'hover:bg-gray-50 transition-colors cursor-context-menu';
    tr.dataset.id = row.id;
    
    const promMrb = parseFloat(row.total_mrb_promised || 0);
    const recMrb = parseFloat(row.total_mrb_received || 0);
    const mrbStatus = parseInt(row.mr_bonus_status);
    let mrBonusBadge = '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-500">None</span>';
    if (promMrb > 0) {
      if (mrbStatus === 1 || recMrb >= promMrb) {
        mrBonusBadge = `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">Completed (${recMrb}/${promMrb})</span>`;
      } else if (mrbStatus === 2 || recMrb > 0) {
        mrBonusBadge = `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">Partial (${recMrb}/${promMrb})</span>`;
      } else {
        mrBonusBadge = `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800">Pending (0/${promMrb})</span>`;
      }
    }
      
    const payBadge = parseInt(row.payment_status) === 1
      ? '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">Paid</span>'
      : '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800">Unpaid</span>';

    const dateFormatted = row.created_at ? row.created_at.split(' ')[0] : '-';

    tr.innerHTML = `
      <td class="py-3 px-4 whitespace-nowrap"><button type="button" onclick="openGrnDialog(${row.id})" class="font-bold text-blue-700 hover:underline cursor-pointer bg-transparent border-0 p-0">#${row.id}</button></td>
      <td class="py-3 px-4 whitespace-nowrap text-sm text-gray-900">${row.inv_number}</td>
      <td class="py-3 px-4 whitespace-nowrap text-sm text-gray-900">${row.company_name}</td>
      <td class="py-3 px-4 whitespace-nowrap text-sm text-gray-900">${row.item_count} items</td>
      <td class="py-3 px-4 whitespace-nowrap text-sm font-medium text-gray-900 text-right">${parseFloat(row.total_tc).toFixed(2)}</td>
      <td class="py-3 px-4 whitespace-nowrap text-center">${mrBonusBadge}</td>
      <td class="py-3 px-4 whitespace-nowrap text-center">${payBadge}</td>
      <td class="py-3 px-4 whitespace-nowrap text-sm text-gray-500">${dateFormatted}</td>
    `;
    
    tr.addEventListener('contextmenu', (e) => showContextMenu(e, row.id));
    tableBody.appendChild(tr);
  });
}

function updatePagination(pag) {
  const start = pag.total === 0 ? 0 : ((pag.page - 1) * pag.per_page) + 1;
  const end = Math.min(pag.page * pag.per_page, pag.total);
  
  document.getElementById('pageStart').textContent = start;
  document.getElementById('pageEnd').textContent = end;
  document.getElementById('totalRecords').textContent = pag.total;
  
  prevPageBtn.disabled = pag.page <= 1;
  nextPageBtn.disabled = pag.page >= pag.total_pages || pag.total_pages === 0;
}

function showContextMenu(e, id) {
  e.preventDefault();
  e.stopPropagation();
  ctxGrnId = id;
  
  contextMenu.style.left = `${e.pageX}px`;
  contextMenu.style.top = `${e.pageY}px`;
  contextMenu.classList.add('active');
  
  // Adjust position if it goes out of screen
  const rect = contextMenu.getBoundingClientRect();
  if (rect.right > window.innerWidth) {
    contextMenu.style.left = `${window.innerWidth - rect.width - 10}px`;
  }
  if (rect.bottom > window.innerHeight) {
    contextMenu.style.top = `${window.innerHeight - rect.height - 10}px`;
  }
}

document.getElementById('ctxView').addEventListener('click', () => {
  contextMenu.classList.remove('active');
  openGrnDialog(ctxGrnId);
});

document.getElementById('ctxPayment').addEventListener('click', async () => {
  contextMenu.classList.remove('active');
  try {
    const res = await fetch('../api/grn/payment-toggle.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: ctxGrnId })
    });
    const result = await res.json();
    if(result.success) {
      loadData();
    } else {
      alert("Error: " + result.error);
    }
  } catch(err) {
    alert("Network error.");
  }
});

<?php if ($isAdmin): ?>
document.getElementById('ctxDelete').addEventListener('click', async () => {
  contextMenu.classList.remove('active');
  if (confirm("Are you sure you want to delete this GRN? This will remove all associated items and cannot be undone.")) {
    try {
      const res = await fetch('../api/grn/delete.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: ctxGrnId })
      });
      const result = await res.json();
      if(result.success) {
        loadData();
      } else {
        alert("Error: " + result.error);
      }
    } catch(err) {
      alert("Network error.");
    }
  }
});
<?php endif; ?>

// ----------------------------------------------------------------------
// FULL SCREEN DIALOG LOGIC
// ----------------------------------------------------------------------

async function loadCompanies() {
  try {
    const res = await fetch('../api/companies/list.php?per_page=5000');
    const data = await res.json();
    companiesList = data.data || [];
    const sel = document.getElementById('dlgCompany');
    const repCompSel = document.getElementById('grnRepCompany');
    sel.innerHTML = '<option value="">Select Company</option>';
    if (repCompSel) repCompSel.innerHTML = '<option value="0">None / Unknown</option>';
    companiesList.forEach(c => {
      sel.innerHTML += `<option value="${c.id}">${c.name}</option>`;
      if (repCompSel) repCompSel.innerHTML += `<option value="${c.id}">${c.name}</option>`;
    });
    if (window.jQuery && $.fn.select2) {
      $('#dlgCompany').select2({
        dropdownParent: $('#grnDialog'),
        placeholder: 'Select Company',
        width: '100%'
      });
    }
  } catch(err) { console.error("Error loading companies", err); }
}

async function loadMedicines() {
  try {
    const res = await fetch('../api/medicine/list.php?per_page=5000&status=1');
    const data = await res.json();
    medicinesList = data.data || [];
  } catch(err) { console.error("Error loading medicines", err); }
}

async function loadReps() {
  try {
    const res = await fetch('../api/medical-rep/list.php?per_page=5000');
    const data = await res.json();
    repsList = data.data || [];
    refreshAllRepSelects();
  } catch(err) { console.error("Error loading reps", err); }
}

function getRepOptionsHtml(selectedId = null) {
  let html = '<option value="">- None -</option>';
  html += '<option value="__new__">+ Add New MR...</option>';
  repsList.forEach(rep => {
    const sel = (selectedId && parseInt(rep.id) === parseInt(selectedId)) ? 'selected' : '';
    const label = rep.code || rep.name;
    html += `<option value="${rep.id}" ${sel}>${label}</option>`;
  });
  return html;
}

function refreshAllRepSelects() {
  document.querySelectorAll('select.rep-select').forEach(sel => {
    const currentVal = sel.value;
    sel.innerHTML = getRepOptionsHtml(currentVal);
    if (window.jQuery && $.fn.select2) {
      $(sel).val(currentVal).trigger('change.select2');
    }
    const r = sel.id.replace('r_repId_', '');
    updateRepBtnState(r);
  });
}

function openGrnDialog(grnId = null) {
  editGrnId = grnId;
  const d = new Date();
  const today = d.toISOString().split('T')[0];
  
  document.getElementById('grnItemsBody').innerHTML = '';
  rowCount = 0;
  stagedMrbReceipts = {};
  const isViewOnly = Boolean(grnId);

  document.getElementById('dlgInvoice').disabled = isViewOnly;
  document.getElementById('dlgDate').disabled = isViewOnly;
  document.getElementById('dlgCompany').disabled = isViewOnly;
  if (window.jQuery && $.fn.select2) {
    $('#dlgCompany').prop('disabled', isViewOnly);
  }
  const addRowBtn = document.getElementById('addRowBtn');
  if (addRowBtn) addRowBtn.classList.toggle('hidden', isViewOnly);
  const optSavePending = document.getElementById('optSavePending');
  if (optSavePending) optSavePending.classList.toggle('hidden', isViewOnly);

  if (grnId) {
    document.getElementById('grnDialogTitle').textContent = "View GRN (MR Bonus Tracking)";
    document.getElementById('grnDialogIdBadge').textContent = `#${grnId}`;
    document.getElementById('grnDialogIdBadge').classList.remove('hidden');
    
    // Load GRN details
    const rowData = state.data.find(r => parseInt(r.id) === parseInt(grnId));
    if(rowData) {
      document.getElementById('dlgInvoice').value = rowData.inv_number || '';
      if (window.jQuery && $.fn.select2) {
        $('#dlgCompany').val(rowData.company_id).trigger('change');
      } else {
        document.getElementById('dlgCompany').value = rowData.company_id || '';
      }
      if (rowData.created_at) {
        document.getElementById('dlgDate').value = rowData.created_at.split(' ')[0];
      }
    }
    
    // Fetch items
    fetch(`../api/grn/fetch-products.php?grn_id=${grnId}`)
      .then(res => res.json())
      .then(res => {
        if(res.success) {
          if (res.grn) {
            document.getElementById('dlgInvoice').value = res.grn.inv_number || '';
            if (window.jQuery && $.fn.select2) {
              $('#dlgCompany').val(res.grn.company_id).trigger('change');
            } else {
              document.getElementById('dlgCompany').value = res.grn.company_id || '';
            }
            if (res.grn.created_at) {
              document.getElementById('dlgDate').value = res.grn.created_at.split(' ')[0];
            }
          }
          if(res.data && res.data.length > 0) {
            res.data.forEach(item => {
              addGrnRow(item);
            });
            calculateGrandTotal();
          } else {
            addGrnRow();
          }
        } else {
          addGrnRow();
        }
      });
      
  } else {
    document.getElementById('grnDialogTitle').textContent = "New GRN Entry";
    document.getElementById('grnDialogIdBadge').textContent = "#...";
    document.getElementById('grnDialogIdBadge').classList.remove('hidden');
    fetch('../api/grn/next-id.php')
      .then(res => res.json())
      .then(res => {
        if (res.success && res.next_id) {
          document.getElementById('grnDialogIdBadge').textContent = `#${res.next_id}`;
        }
      })
      .catch(err => console.error("Error fetching next GRN ID", err));

    document.getElementById('dlgInvoice').value = '';
    if (window.jQuery && $.fn.select2) {
      $('#dlgCompany').val('').trigger('change');
    } else {
      document.getElementById('dlgCompany').value = '';
    }
    document.getElementById('dlgDate').value = today;
    document.getElementById('dlgTotalCost').value = '0.00';
    document.getElementById('optSavePending').textContent = "Complete WITHOUT MR Bonus";
    addGrnRow();
  }
  
  grnDialog.classList.add('active');
}

function closeGrnDialog() {
  grnDialog.classList.remove('active');
}

function getMediOptionsHtml(selectedId = null) {
  let html = '<option value="">Select</option>';
  medicinesList.forEach(m => {
    const sel = parseInt(m.id) === parseInt(selectedId) ? 'selected' : '';
    const desc = m.brand_names || m.category || '';
    const label = desc ? `${m.name} (${desc})` : m.name;
    const firstRepId = (m.rep_ids && m.rep_ids.length > 0) ? m.rep_ids[0] : (m.rep_id || '');
    const firstRepName = m.first_rep_name || m.rep_name || '';
    html += `<option value="${m.id}" data-rep="${firstRepId}" data-rep-name="${firstRepName}" ${sel}>${label}</option>`;
  });
  return html;
}

function addGrnRow(item = null) {
  const tbody = document.getElementById('grnItemsBody');
  const tr = document.createElement('tr');
  const r = rowCount++;
  
  const mId = item ? item.medi_id : '';
  const ex = item ? (item.expire_date ? item.expire_date.substring(5,7)+'/'+item.expire_date.substring(2,4) : '') : ''; // simple formatting
  const tc = item ? item.tc : '';
  const ps = item ? item.pack_size : '';
  const pq = item ? item.pack_qt : '';
  const rp = item ? item.retail_price : '';
  const sp = item ? item.sp : '';
  const bb = item ? item.bill_bonus : '';
  const mrb = item ? item.mr_bonus : '';
  const mrbReceived = item ? (parseFloat(item.mr_bonus_received) || 0) : 0;
  const grnItemId = item ? (item.id || '') : '';
  const repId = item ? (item.medi_rep_id || '') : '';
  const isViewOnly = Boolean(editGrnId);
  const disAttr = isViewOnly ? 'disabled' : '';
  stagedMrbReceipts[r] = [];
  
  tr.innerHTML = `
    <td><select id="r_medi_${r}" class="medi-select" ${disAttr}>${getMediOptionsHtml(mId)}</select></td>
    <td>
      <div class="flex items-center gap-0.5">
        <div class="flex-1 min-w-0">
          <select id="r_repId_${r}" class="rep-select" ${disAttr}>${getRepOptionsHtml(repId)}</select>
        </div>
        ${isViewOnly ? '' : `<button type="button" id="r_repBtn_${r}" onclick="handleRepBtnClick(${r})" title="Add New Medical Rep" class="shrink-0 w-5 h-6 rounded border border-gray-300 bg-gray-50 hover:bg-blue-50 hover:text-blue-600 text-gray-600 flex items-center justify-center text-[11px] font-bold leading-none">+</button>`}
      </div>
    </td>
    <td><input type="text" id="r_ex_${r}" value="${ex}" placeholder="MM/YY" maxlength="5" ${disAttr} oninput="formatExpiryDate(this, event)"></td>
    <td><input type="number" id="r_tc_${r}" value="${tc}" ${disAttr} oninput="calcRow(${r})"></td>
    <td><input type="number" id="r_ps_${r}" value="${ps}" ${disAttr} oninput="calcRow(${r})"></td>
    <td><input type="number" id="r_pq_${r}" value="${pq}" ${disAttr} oninput="calcRow(${r})"></td>
    <td><input type="text" id="r_ti_${r}" readonly></td>
    <td><input type="text" id="r_ip_${r}" readonly></td>
    <td><input type="text" id="r_pp_${r}" readonly></td>
    <td><input type="number" id="r_rp_${r}" value="${rp}" ${disAttr} class="font-bold text-red-600" oninput="calcRow(${r})"></td>
    <td><input type="text" id="r_sp_${r}" value="${sp}" readonly></td>
    <td><input type="number" id="r_bb_${r}" value="${bb}" ${disAttr} oninput="calcRow(${r})"></td>
    <td><input type="text" id="r_bbp_${r}" readonly></td>
    <td>
      <div class="flex items-center gap-0.5">
        <input type="number" id="r_mrb_${r}" value="${mrb}" ${disAttr} data-grn-item-id="${grnItemId}" data-mrb-received="${mrbReceived}" oninput="calcRow(${r}); updateMrbBtnState(${r});">
        <button type="button" id="r_mrbBtn_${r}" onclick="openMrbTrackModal(${r})" title="Track MR Bonus Receipts" class="shrink-0 px-1 h-6 rounded border text-[10px] font-bold leading-none hidden"></button>
      </div>
    </td>
    <td><input type="text" id="r_mrbp_${r}" readonly></td>
    <td><input type="text" id="r_tri_${r}" readonly></td>
    <td><input type="text" id="r_cpi_${r}" readonly class="font-bold"></td>
    <td><input type="text" id="r_prof_${r}" readonly class="font-bold"></td>
    <td class="text-center">
      ${isViewOnly ? '<span class="text-gray-300 text-[10px]">Locked</span>' : `<button class="text-red-500 hover:text-red-700" onclick="this.closest('tr').remove(); calculateGrandTotal();"><svg class="w-4 h-4 inline" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg></button>`}
    </td>
  `;
  tbody.appendChild(tr);
  if (window.jQuery && $.fn.select2) {
    $(`#r_medi_${r}`).select2({
      dropdownParent: $('#grnDialog'),
      placeholder: 'Select Medicine',
      width: '100%'
    }).on('select2:select', function() {
      mediChanged(r);
    });
    if (item && item.medi_id) {
      $(`#r_medi_${r}`).val(item.medi_id).trigger('change.select2');
    }

    $(`#r_repId_${r}`).select2({
      dropdownParent: $('#grnDialog'),
      placeholder: '- None -',
      width: '100%',
      language: {
        noResults: function(params) {
          const term = (params && params.term) ? params.term.trim() : '';
          const safeTerm = term.replace(/'/g, "\\'").replace(/"/g, '&quot;');
          const $btn = $(`<div class="p-1 text-center"><button type="button" class="w-full px-2 py-1 text-xs font-bold text-blue-600 bg-blue-50 hover:bg-blue-100 rounded">+ Add "${safeTerm || 'New MR'}"</button></div>`);
          $btn.find('button').on('mousedown', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(`#r_repId_${r}`).select2('close');
            openGrnRepModal(r, 'add', term);
          });
          return $btn;
        }
      }
    }).on('select2:select', function() {
      repChanged(r);
    });
    if (repId) {
      $(`#r_repId_${r}`).val(repId).trigger('change.select2');
    }
  } else {
    document.getElementById(`r_medi_${r}`).addEventListener('change', () => mediChanged(r));
    document.getElementById(`r_repId_${r}`).addEventListener('change', () => repChanged(r));
  }
  updateRepBtnState(r);
  updateMrbBtnState(r);
  if (item) calcRow(r);
}

// Fix Select2 focus issue in modals
if (window.jQuery) {
  $(document).on('select2:open', () => {
    setTimeout(() => {
      document.querySelector('.select2-search__field').focus();
    }, 50);
  });
}

function mediChanged(r) {
  const sel = document.getElementById(`r_medi_${r}`);
  const mId = parseInt(sel.value);
  let autoRepId = '';

  if (mId) {
    const med = medicinesList.find(m => parseInt(m.id) === mId);
    if (med && med.rep_ids && med.rep_ids.length > 0) {
      const compId = parseInt(document.getElementById('dlgCompany').value) || 0;
      if (compId > 0 && med.rep_ids.length > 1) {
        const compMatch = med.rep_ids.find(rid => {
          const repObj = repsList.find(rp => parseInt(rp.id) === parseInt(rid));
          return repObj && parseInt(repObj.company_id) === compId;
        });
        autoRepId = compMatch || med.rep_ids[0];
      } else {
        autoRepId = med.rep_ids[0];
      }
    } else {
      const opt = sel.options[sel.selectedIndex];
      autoRepId = (opt && opt.dataset.rep) ? opt.dataset.rep : '';
    }
  }

  const repSel = document.getElementById(`r_repId_${r}`);
  repSel.value = autoRepId ? String(autoRepId) : '';
  if (window.jQuery && $.fn.select2) {
    $(repSel).trigger('change.select2');
  }
  updateRepBtnState(r);
}

function repChanged(r) {
  const repSel = document.getElementById(`r_repId_${r}`);
  if (repSel.value === '__new__') {
    repSel.value = '';
    if (window.jQuery && $.fn.select2) {
      $(repSel).trigger('change.select2');
    }
    updateRepBtnState(r);
    openGrnRepModal(r, 'add');
    return;
  }
  updateRepBtnState(r);
}

function updateRepBtnState(r) {
  const repSel = document.getElementById(`r_repId_${r}`);
  const btn = document.getElementById(`r_repBtn_${r}`);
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

function handleRepBtnClick(r) {
  const repSel = document.getElementById(`r_repId_${r}`);
  if (repSel && repSel.value && repSel.value !== '__new__') {
    openGrnRepModal(r, 'edit');
  } else {
    openGrnRepModal(r, 'add');
  }
}

function autoSuggestRepCode(nameVal) {
  const codeInput = document.getElementById('grnRepCode');
  if (document.getElementById('grnRepId').value || codeInput.dataset.manual === '1') return;
  const cleaned = nameVal.replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
  codeInput.value = cleaned.substring(0, 6);
}

function openGrnRepModal(r, mode = 'add', prefillName = '') {
  const modal = document.getElementById('grnRepModal');
  const form = document.getElementById('grnRepForm');
  form.reset();
  const codeInput = document.getElementById('grnRepCode');
  delete codeInput.dataset.manual;

  document.getElementById('grnRepTargetRow').value = (r !== null && r !== undefined) ? r : '';

  if (mode === 'edit' && r !== null) {
    const repId = parseInt(document.getElementById(`r_repId_${r}`).value);
    const rep = repsList.find(rp => parseInt(rp.id) === repId);
    if (!rep) return;

    document.getElementById('grnRepModalTitle').textContent = 'Edit Medical Rep';
    document.getElementById('grnRepId').value = rep.id;
    codeInput.value = rep.code || '';
    codeInput.dataset.manual = '1';
    document.getElementById('grnRepName').value = rep.name || '';
    document.getElementById('grnRepTel').value = rep.tel || '';
    document.getElementById('grnRepCompany').value = rep.company_id || 0;
    document.getElementById('grnRepDesc').value = rep.description || '';
  } else {
    document.getElementById('grnRepModalTitle').textContent = 'Add Medical Rep';
    document.getElementById('grnRepId').value = '';
    const dlgComp = document.getElementById('dlgCompany').value;
    document.getElementById('grnRepCompany').value = dlgComp ? dlgComp : 0;
    if (prefillName) {
      document.getElementById('grnRepName').value = prefillName;
      autoSuggestRepCode(prefillName);
    }
  }

  modal.classList.remove('hidden');
  setTimeout(() => document.getElementById('grnRepName').focus(), 50);
}

function closeGrnRepModal() {
  document.getElementById('grnRepModal').classList.add('hidden');
}

async function saveGrnRep(e) {
  e.preventDefault();
  const id = document.getElementById('grnRepId').value;
  const targetRow = document.getElementById('grnRepTargetRow').value;
  const payload = {
    code: document.getElementById('grnRepCode').value.trim().toUpperCase(),
    name: document.getElementById('grnRepName').value.trim(),
    tel: document.getElementById('grnRepTel').value.trim(),
    company_id: parseInt(document.getElementById('grnRepCompany').value) || 0,
    description: document.getElementById('grnRepDesc').value.trim()
  };

  const endpoint = id ? '../api/medical-rep/edit.php' : '../api/medical-rep/create.php';
  if (id) payload.id = parseInt(id);

  const btn = document.getElementById('grnRepSaveBtn');
  const origText = btn.textContent;
  btn.textContent = 'Saving...';
  btn.disabled = true;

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

    const savedId = id ? parseInt(id) : parseInt(result.id);
    await loadReps();

    if (targetRow !== '') {
      const repSel = document.getElementById(`r_repId_${targetRow}`);
      if (repSel) {
        repSel.value = String(savedId);
        if (window.jQuery && $.fn.select2) {
          $(repSel).trigger('change.select2');
        }
        updateRepBtnState(targetRow);
      }

      // Update in-memory medicinesList so new rows in this session autofill the new rep
      const medSel = document.getElementById(`r_medi_${targetRow}`);
      const mId = medSel ? parseInt(medSel.value) : 0;
      if (mId) {
        const med = medicinesList.find(m => parseInt(m.id) === mId);
        if (med) {
          if (!Array.isArray(med.rep_ids)) med.rep_ids = [];
          if (!med.rep_ids.includes(savedId)) med.rep_ids.unshift(savedId);
        }
      }
    }

    closeGrnRepModal();
  } catch (err) {
    alert('Network error saving Medical Rep.');
  } finally {
    btn.textContent = origText;
    btn.disabled = false;
  }
}

function calcRow(r) {
  const tc = parseFloat(document.getElementById(`r_tc_${r}`).value) || 0;
  const ps = parseFloat(document.getElementById(`r_ps_${r}`).value) || 0;
  const pq = parseFloat(document.getElementById(`r_pq_${r}`).value) || 0;
  const rp = parseFloat(document.getElementById(`r_rp_${r}`).value) || 0;
  
  const bb = parseFloat(document.getElementById(`r_bb_${r}`).value) || 0;
  const mrb = parseFloat(document.getElementById(`r_mrb_${r}`).value) || 0;
  
  // Total Items
  const ti = ps * pq;
  document.getElementById(`r_ti_${r}`).value = ti > 0 ? ti : '';
  
  // Item Price (without bonus)
  const ip = ti > 0 ? (tc / ti) : 0;
  document.getElementById(`r_ip_${r}`).value = ip > 0 ? ip.toFixed(2) : '';
  
  // Pack Price (without bonus)
  const pp = pq > 0 ? (tc / pq) : 0;
  document.getElementById(`r_pp_${r}`).value = pp > 0 ? pp.toFixed(2) : '';
  
  // Standard Profit % (without bonus)
  const sp = ip > 0 ? (((rp - ip) / ip) * 100) : 0;
  document.getElementById(`r_sp_${r}`).value = sp !== 0 ? (sp % 1 === 0 ? sp : sp.toFixed(1)) : (rp > 0 && ip > 0 ? '0' : '');
  
  // Bill Bonus %
  const bbp = pq > 0 ? ((bb / pq) * 100) : 0;
  document.getElementById(`r_bbp_${r}`).value = pq > 0 ? (bbp % 1 === 0 ? bbp : bbp.toFixed(1)) : '';
  
  // MR Bonus %
  const mrbp = pq > 0 ? ((mrb / pq) * 100) : 0;
  document.getElementById(`r_mrbp_${r}`).value = pq > 0 ? (mrbp % 1 === 0 ? mrbp : mrbp.toFixed(1)) : '';
  
  // Total Received Items = ((Bill Bonus + Received MR Bonus) * pack_size) + total_items
  const mrbEl = document.getElementById(`r_mrb_${r}`);
  const mrbReceived = mrbEl ? (parseFloat(mrbEl.dataset.mrbReceived) || 0) : 0;
  const tri = ((bb + mrbReceived) * ps) + ti;
  document.getElementById(`r_tri_${r}`).value = tri > 0 ? tri : '';
  
  // Cost Per Item (Actual Cost Per Item with all bonuses)
  const cpi = tri > 0 ? (tc / tri) : 0;
  document.getElementById(`r_cpi_${r}`).value = cpi > 0 ? cpi.toFixed(2) : '';
  
  // Final Profit %
  const prof = cpi > 0 ? (((rp - cpi) / cpi) * 100) : 0;
  document.getElementById(`r_prof_${r}`).value = prof !== 0 ? (prof % 1 === 0 ? prof : prof.toFixed(1)) : '';
  
  calculateGrandTotal();
}

function calculateGrandTotal() {
  let sum = 0;
  document.querySelectorAll('input[id^="r_tc_"]').forEach(el => {
    sum += parseFloat(el.value) || 0;
  });
  document.getElementById('dlgTotalCost').value = sum.toFixed(2);
}

// Convert MM/YY to YYYY-MM-DD (last day of month)
function parseExpiry(val) {
  if (!val) return null;
  const trimmed = String(val).trim();
  const match = trimmed.match(/^(\d{2})\/(\d{2})$/);
  if (!match) return null;
  const month = parseInt(match[1], 10);
  const year = 2000 + parseInt(match[2], 10);
  if (month < 1 || month > 12) return null;
  // Get last day of month
  const d = new Date(year, month, 0);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

let isSavingGrn = false;

async function saveGrn(mrStatus) {
  if (isSavingGrn) return;
  const inv = document.getElementById('dlgInvoice').value.trim();
  const comp = document.getElementById('dlgCompany').value;
  const grnDate = document.getElementById('dlgDate').value;
  
  if(!inv || !comp) {
    alert("Invoice number and Company are required.");
    return;
  }
  
  if(!grnDate) {
    alert("GRN Date is required.");
    return;
  }
  
  const items = [];
  let hasError = false;
  
  const tbody = document.getElementById('grnItemsBody');
  const trs = tbody.querySelectorAll('tr');
  trs.forEach((tr) => {
    const rMatch = tr.innerHTML.match(/id="r_medi_(\d+)"/);
    if(rMatch) {
      const r = rMatch[1];
      const mId = document.getElementById(`r_medi_${r}`).value;
      if(mId) {
        const exVal = document.getElementById(`r_ex_${r}`).value;
        const exDate = parseExpiry(exVal);
        if(exVal && !exDate) {
          alert("Invalid expiry date format. Use MM/YY.");
          hasError = true;
        }
        
        items.push({
          medi_id: mId,
          medi_rep_id: document.getElementById(`r_repId_${r}`).value || 0,
          expire_date: exDate || '1970-01-01',
          tc: document.getElementById(`r_tc_${r}`).value || 0,
          pack_size: document.getElementById(`r_ps_${r}`).value || 0,
          pack_qt: document.getElementById(`r_pq_${r}`).value || 0,
          total_items: document.getElementById(`r_ti_${r}`).value || 0,
          price_per_item: document.getElementById(`r_ip_${r}`).value || 0,
          price_per_pack: document.getElementById(`r_pp_${r}`).value || 0,
          retail_price: document.getElementById(`r_rp_${r}`).value || 0,
          sp: document.getElementById(`r_sp_${r}`).value || 0,
          bill_bonus: document.getElementById(`r_bb_${r}`).value || 0,
          bill_bonus_percent: document.getElementById(`r_bbp_${r}`).value || 0,
          mr_bonus: document.getElementById(`r_mrb_${r}`).value || 0,
          mr_bonus_percent: document.getElementById(`r_mrbp_${r}`).value || 0,
          total_received_item: document.getElementById(`r_tri_${r}`).value || 0,
          cost_per_item: document.getElementById(`r_cpi_${r}`).value || 0,
          profit: document.getElementById(`r_prof_${r}`).value || 0,
          initial_mr_receipts: stagedMrbReceipts[r] || []
        });
      }
    }
  });
  
  if(hasError) return;
  if(items.length === 0) {
    alert("Please add at least one item to the GRN.");
    return;
  }
  
  const payload = {
    inv_number: inv,
    company_id: comp,
    date: grnDate,
    mr_bonus_status: mrStatus,
    payment_status: 0, // default, or fetch existing if edit
    items: items
  };
  
  let endpoint = '../api/grn/send.php';
  if(editGrnId) {
    endpoint = '../api/grn/update.php';
    payload.grn_id = editGrnId;
    
    // preserve payment status
    const rowData = state.data.find(r => parseInt(r.id) === editGrnId);
    if(rowData) {
      payload.payment_status = rowData.payment_status;
    }
  }
  
  isSavingGrn = true;
  const saveMenuBtn = document.getElementById('saveMenuBtn');
  const saveMenuDropdown = document.getElementById('saveMenuDropdown');
  const dialogEl = document.querySelector('#grnDialog .grn-dialog');
  const originalBtnHtml = saveMenuBtn ? saveMenuBtn.innerHTML : '';

  if (saveMenuDropdown) saveMenuDropdown.classList.add('hidden');
  if (saveMenuBtn) {
    saveMenuBtn.disabled = true;
    saveMenuBtn.classList.add('opacity-60', 'cursor-not-allowed');
    saveMenuBtn.innerHTML = 'Saving...';
  }
  if (dialogEl) dialogEl.style.pointerEvents = 'none';

  try {
    const res = await fetch(endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const result = await res.json();
    if(result.success) {
      closeGrnDialog();
      loadData();
    } else {
      alert("Error saving GRN: " + result.error);
    }
  } catch(err) {
    alert("Network error.");
  } finally {
    isSavingGrn = false;
    if (saveMenuBtn) {
      saveMenuBtn.disabled = false;
      saveMenuBtn.classList.remove('opacity-60', 'cursor-not-allowed');
      saveMenuBtn.innerHTML = originalBtnHtml;
    }
    if (dialogEl) dialogEl.style.pointerEvents = '';
  }
}

async function toggleDialogPayment() {
  if(!editGrnId) {
    alert("Please save the GRN first.");
    return;
  }
  try {
    const res = await fetch('../api/grn/payment-toggle.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: editGrnId })
    });
    const result = await res.json();
    if(result.success) {
      loadData();
      alert("Payment status toggled.");
    } else {
      alert("Error: " + result.error);
    }
  } catch(err) {
    alert("Network error.");
  }
}

window.addEventListener('click', function(e) {
  const btn = document.getElementById('saveMenuBtn');
  const dropdown = document.getElementById('saveMenuDropdown');
  if (btn && dropdown && !btn.contains(e.target) && !dropdown.contains(e.target)) {
    dropdown.classList.add('hidden');
  }
});

function updateMrbBtnState(r) {
  const mrbEl = document.getElementById(`r_mrb_${r}`);
  const btn = document.getElementById(`r_mrbBtn_${r}`);
  if (!mrbEl || !btn) return;

  const promised = parseFloat(mrbEl.value) || 0;
  const received = parseFloat(mrbEl.dataset.mrbReceived) || 0;

  if (promised <= 0) {
    btn.classList.add('hidden');
    return;
  }
  btn.classList.remove('hidden');
  btn.className = 'shrink-0 px-1 h-6 rounded border text-[10px] font-bold leading-none ';

  if (received >= promised) {
    btn.textContent = `${received}/${promised} ✓`;
    btn.className += 'bg-green-50 text-green-700 border-green-300 hover:bg-green-100';
  } else if (received > 0) {
    btn.textContent = `${received}/${promised}`;
    btn.className += 'bg-blue-50 text-blue-700 border-blue-300 hover:bg-blue-100';
  } else {
    btn.textContent = `0/${promised}`;
    btn.className += 'bg-amber-50 text-amber-700 border-amber-300 hover:bg-amber-100';
  }
}

function getLocalDateTimeInputNow() {
  const now = new Date();
  const y = now.getFullYear();
  const m = String(now.getMonth() + 1).padStart(2, '0');
  const d = String(now.getDate()).padStart(2, '0');
  const hh = String(now.getHours()).padStart(2, '0');
  const mm = String(now.getMinutes()).padStart(2, '0');
  return `${y}-${m}-${d}T${hh}:${mm}`;
}

async function openMrbTrackModal(r) {
  const mrbEl = document.getElementById(`r_mrb_${r}`);
  const promised = parseFloat(mrbEl.value) || 0;
  if (promised <= 0) return;

  const grnItemId = mrbEl.dataset.grnItemId || '';
  const ps = parseFloat(document.getElementById(`r_ps_${r}`).value) || 1;
  const medSel = document.getElementById(`r_medi_${r}`);
  const medName = medSel && medSel.selectedIndex >= 0 ? medSel.options[medSel.selectedIndex].text : 'Medicine';
  const repSel = document.getElementById(`r_repId_${r}`);
  const repCode = repSel && repSel.selectedIndex >= 0 && repSel.value ? repSel.options[repSel.selectedIndex].text : 'N/A';

  document.getElementById('mrbTargetRow').value = r;
  document.getElementById('mrbGrnItemId').value = grnItemId;
  document.getElementById('mrbModalTitle').textContent = 'MR Bonus Receipts';
  document.getElementById('mrbModalSubtitle').textContent = `${medName} • Rep: ${repCode} • Pack Size: ${ps}`;
  document.getElementById('mrbDateTimeInput').value = getLocalDateTimeInputNow();
  document.getElementById('mrbPacksInput').value = '';
  document.getElementById('mrbNotesInput').value = '';
  document.getElementById('mrbItemsPreview').textContent = '+0 items to stock';

  if (grnItemId) {
    try {
      const res = await fetch(`../api/grn/update.php?grn_item_id=${grnItemId}`);
      const data = await res.json();
      if (data.success && data.item) {
        renderMrbModalState(data.item.promised_packs, data.item.received_packs, data.item.pack_size, data.logs || []);
      }
    } catch (err) {
      alert('Error loading MR bonus history.');
    }
  } else {
    const staged = stagedMrbReceipts[r] || [];
    const recTotal = staged.reduce((s, x) => s + parseFloat(x.received_packs || 0), 0);
    renderMrbModalState(promised, recTotal, ps, staged.map(x => ({
      received_at: x.received_at.replace('T', ' '),
      received_packs: x.received_packs,
      received_items: x.received_packs * ps,
      received_by_name: 'Pending Save',
      notes: x.notes || ''
    })));
  }

  document.getElementById('mrbTrackModal').classList.remove('hidden');
}

function renderMrbModalState(promised, received, ps, logs) {
  const remaining = Math.max(0, promised - received);
  document.getElementById('mrbSumPromised').textContent = `${promised} Packs`;
  document.getElementById('mrbSumPromisedItems').textContent = `${(promised * ps).toLocaleString()} items`;
  document.getElementById('mrbSumReceived').textContent = `${received} Packs`;
  document.getElementById('mrbSumReceivedItems').textContent = `${(received * ps).toLocaleString()} items`;
  document.getElementById('mrbSumRemaining').textContent = `${remaining} Packs`;
  document.getElementById('mrbSumRemainingItems').textContent = `${(remaining * ps).toLocaleString()} items`;

  const form = document.getElementById('mrbReceiptForm');
  const packsInput = document.getElementById('mrbPacksInput');
  const fillBtn = document.getElementById('mrbFillAllBtn');
  if (remaining <= 0) {
    form.classList.add('hidden');
  } else {
    form.classList.remove('hidden');
    packsInput.max = remaining;
    packsInput.dataset.packSize = ps;
    packsInput.dataset.remaining = remaining;
    fillBtn.textContent = `All Remaining (${remaining})`;
  }

  const tbody = document.getElementById('mrbHistoryBody');
  if (!logs || logs.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" class="px-3 py-4 text-center text-gray-400">No MR bonus receipts recorded yet.</td></tr>';
    return;
  }

  let running = 0;
  tbody.innerHTML = logs.map(l => {
    running += parseFloat(l.received_packs || 0);
    const remAfter = Math.max(0, promised - running);
    return `
      <tr>
        <td class="px-3 py-2 text-gray-700 whitespace-nowrap">${l.received_at}</td>
        <td class="px-3 py-2 text-right font-bold text-blue-700">+${l.received_packs} (${Number(l.received_items || 0).toLocaleString()} items)</td>
        <td class="px-3 py-2 text-right font-semibold text-amber-700">${remAfter}</td>
        <td class="px-3 py-2 text-gray-600">${l.received_by_name || 'System'}</td>
        <td class="px-3 py-2 text-gray-500">${l.notes || '-'}</td>
      </tr>
    `;
  }).join('');
}

function closeMrbTrackModal() {
  document.getElementById('mrbTrackModal').classList.add('hidden');
}

function fillAllRemainingMrb() {
  const packsInput = document.getElementById('mrbPacksInput');
  packsInput.value = packsInput.dataset.remaining || '';
  updateMrbItemsPreview();
}

function updateMrbItemsPreview() {
  const packsInput = document.getElementById('mrbPacksInput');
  const packs = parseFloat(packsInput.value) || 0;
  const ps = parseFloat(packsInput.dataset.packSize) || 1;
  document.getElementById('mrbItemsPreview').textContent = `+${(packs * ps).toLocaleString()} items to stock`;
}

async function submitMrbReceipt(e) {
  e.preventDefault();
  const r = document.getElementById('mrbTargetRow').value;
  const grnItemId = document.getElementById('mrbGrnItemId').value;
  const packs = parseFloat(document.getElementById('mrbPacksInput').value) || 0;
  const receivedAt = document.getElementById('mrbDateTimeInput').value;
  const notes = document.getElementById('mrbNotesInput').value.trim();

  if (packs <= 0) return;

  if (!grnItemId) {
    stagedMrbReceipts[r] = stagedMrbReceipts[r] || [];
    stagedMrbReceipts[r].push({ received_packs: packs, received_at: receivedAt, notes: notes });
    const mrbEl = document.getElementById(`r_mrb_${r}`);
    const newRec = stagedMrbReceipts[r].reduce((s, x) => s + parseFloat(x.received_packs || 0), 0);
    mrbEl.dataset.mrbReceived = newRec;
    updateMrbBtnState(r);
    calcRow(r);
    openMrbTrackModal(r);
    return;
  }

  const btn = document.getElementById('mrbSubmitBtn');
  btn.disabled = true;
  btn.textContent = 'Saving...';

  try {
    const res = await fetch('../api/grn/update.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        grn_item_id: parseInt(grnItemId, 10),
        received_packs: packs,
        received_at: receivedAt,
        notes: notes
      })
    });
    const data = await res.json();
    if (!data.success) {
      alert('Error: ' + (data.error || 'Could not record MR bonus.'));
      return;
    }

    const mrbEl = document.getElementById(`r_mrb_${r}`);
    mrbEl.dataset.mrbReceived = data.received_packs_total;
    updateMrbBtnState(r);
    calcRow(r);
    loadData();
    openMrbTrackModal(r);
  } catch (err) {
    alert('Network error recording MR bonus.');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Add MR Bonus to Stock';
  }
}

function formatExpiryDate(input, event) {
  // Allow normal deletion without re-adding slash
  if (event && event.inputType && event.inputType.startsWith('delete')) {
    input.classList.remove('border-red-500', 'bg-red-50', 'text-red-700');
    return;
  }
  
  let val = input.value.replace(/\D/g, ''); // keep only digits
  if (val.length >= 2) {
    const mm = parseInt(val.substring(0, 2), 10);
    if (mm < 1 || mm > 12) {
      input.classList.add('border-red-500', 'bg-red-50', 'text-red-700');
      alert('Invalid month! Please enter a valid month (01 - 12).');
      input.value = '';
      input.classList.remove('border-red-500', 'bg-red-50', 'text-red-700');
      return;
    }
  }
  if (val.length > 2) {
    val = val.substring(0, 2) + '/' + val.substring(2, 4);
  }
  input.value = val;
  input.classList.remove('border-red-500', 'bg-red-50', 'text-red-700');
}

</script>
