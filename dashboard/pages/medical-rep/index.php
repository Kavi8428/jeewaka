<?php
// pages/medical-rep/index.php - Medical Representatives Directory
$pageTitle = "";
$isAdmin = (isset($userRole) && strtolower($userRole) === 'admin');
?>

<div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h2 class="text-2xl font-extrabold text-gray-900">Medical Representatives</h2>
        <p class="text-gray-500 text-sm mt-1">Manage reps, assigned medicines, and sponsorships. Right-click any row for quick actions.</p>
    </div>
    <div class="flex items-center gap-2">
        <button onclick="exportToPDF()" class="bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 px-4 py-2 rounded-lg font-medium shadow-sm flex items-center gap-2 transition-colors">
            <i data-lucide="file-down" class="w-4 h-4"></i> Export PDF
        </button>
        <button onclick="openAddModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium shadow-sm flex items-center gap-2 transition-colors">
            <i data-lucide="plus" class="w-4 h-4"></i> Add Rep
        </button>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
    <div class="flex flex-wrap lg:flex-nowrap gap-3 items-end">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-bold text-gray-700 mb-1">Search</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input type="text" id="filter-search" class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Name, Code, Phone, Notes...">
            </div>
        </div>
        <div class="w-44 shrink-0">
            <label class="block text-xs font-bold text-gray-700 mb-1">Sponsor Status</label>
            <select id="filter-sponsor-status" class="w-full py-2 px-3 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 bg-white">
                <option value="">All Sponsorships</option>
                <option value="pending">Has Pending Sponsors</option>
                <option value="received">All Sponsors Received</option>
                <option value="none">No Sponsorships</option>
            </select>
        </div>
        <div class="w-36 shrink-0">
            <label class="block text-xs font-bold text-gray-700 mb-1">Status</label>
            <select id="filter-status" class="w-full py-2 px-3 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 bg-white">
                <option value="1" selected>Active Only</option>
                <option value="0">Inactive Only</option>
                <option value="all">All Reps</option>
            </select>
        </div>
        <div class="w-20 shrink-0">
            <label class="block text-xs font-bold text-gray-700 mb-1">Show Rows</label>
            <select id="filter-limit" class="w-full py-2 px-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 bg-white">
                <option value="5">5</option>
                <option value="10">10</option>
                <option value="25" selected>25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
        </div>
        <div class="shrink-0">
            <button onclick="clearFilters()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition-colors flex justify-center items-center gap-1.5 whitespace-nowrap">
                <i data-lucide="x" class="w-4 h-4"></i> Clear
            </button>
        </div>
    </div>
</div>

<!-- Main Data Table Container with Fixed Scrollable Area -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">
    <div class="overflow-x-auto max-h-[calc(100vh-280px)] overflow-y-auto">
        <table class="w-full text-left text-sm whitespace-nowrap border-collapse">
            <thead class="bg-gray-50 text-gray-600 font-medium border-b border-gray-200 sticky top-0 z-10 shadow-sm">
                <tr>
                    <th onclick="changeSort('name')" class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors select-none">
                        <div class="flex items-center gap-1.5">
                            <span>Rep & Code</span>
                            <span id="sort-icon-name" class="text-gray-400"></span>
                        </div>
                    </th>
                    <th onclick="changeSort('company_name')" class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors select-none">
                        <div class="flex items-center gap-1.5">
                            <span>Company</span>
                            <span id="sort-icon-company_name" class="text-gray-400"></span>
                        </div>
                    </th>
                    <th class="px-6 py-4">Contact</th>
                    <th class="px-6 py-4">Description</th>
                    <th onclick="changeSort('medicine_count')" class="px-6 py-4 text-center cursor-pointer hover:bg-gray-100 transition-colors select-none">
                        <div class="flex items-center justify-center gap-1.5">
                            <span>Medicines</span>
                            <span id="sort-icon-medicine_count" class="text-gray-400"></span>
                        </div>
                    </th>
                    <th onclick="changeSort('total_sponsor_value')" class="px-6 py-4 text-right cursor-pointer hover:bg-gray-100 transition-colors select-none">
                        <div class="flex items-center justify-end gap-1.5">
                            <span>Sponsorship</span>
                            <span id="sort-icon-total_sponsor_value" class="text-gray-400"></span>
                        </div>
                    </th>
                    <th class="px-6 py-4 text-center">Status</th>
                </tr>
            </thead>
            <tbody id="table-body" class="divide-y divide-gray-100">
                <tr><td colspan="6" class="px-6 py-8 text-center text-gray-500">Loading...</td></tr>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <div class="bg-gray-50 px-6 py-3 border-t border-gray-200 flex items-center justify-between shrink-0">
        <div class="text-sm text-gray-500" id="pagination-info">Showing 0 to 0 of 0</div>
        <div class="flex gap-2">
            <button id="btn-prev" class="px-3 py-1 bg-white border border-gray-300 rounded text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">Previous</button>
            <button id="btn-next" class="px-3 py-1 bg-white border border-gray-300 rounded text-gray-600 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">Next</button>
        </div>
    </div>
</div>

<!-- Modals -->

<!-- Add / Edit Modal -->
<div id="modal-form" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden transform scale-95 opacity-0 transition-all duration-200" id="modal-form-content">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50">
            <h3 class="text-lg font-bold text-gray-900" id="modal-form-title">Add Medical Rep</h3>
            <button onclick="closeModal('modal-form')" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="p-6">
            <form id="rep-form" onsubmit="saveRep(event)">
                <input type="hidden" id="form-id">
                
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Code <span class="text-red-500">*</span></label>
                        <input type="text" id="form-code" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 uppercase" placeholder="e.g. ANAN">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Telephone <span class="text-red-500">*</span></label>
                        <input type="text" id="form-tel" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="07XXXXXXXX">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Full Name <span class="text-red-500">*</span></label>
                    <input type="text" id="form-name" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Representative Name">
                </div>

                <div class="mb-4">
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Company</label>
                    <select id="form-company" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="0">None / Unknown</option>
                    </select>
                </div>

                <div class="mb-6">
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Description / Remarks</label>
                    <textarea id="form-description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Any notes..."></textarea>
                </div>

                <div class="flex justify-end gap-3">
                    <button type="button" onclick="closeModal('modal-form')" class="px-4 py-2 text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium transition-colors">Cancel</button>
                    <button type="submit" id="btn-save" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors flex items-center gap-2">
                        <i data-lucide="save" class="w-4 h-4"></i> Save
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Profile / Details Dialog Modal (Centered Dialog) -->
<div id="modal-view" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm hidden z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-4xl flex flex-col max-h-[90vh] overflow-hidden transform scale-95 opacity-0 transition-all duration-200" id="modal-view-content">
        <!-- Header -->
        <div class="bg-gradient-to-r from-blue-600 to-indigo-700 p-6 text-white shrink-0 flex justify-between items-center">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 bg-white/20 rounded-2xl flex items-center justify-center backdrop-blur-sm border border-white/30">
                    <i data-lucide="contact" class="w-7 h-7 text-white"></i>
                </div>
                <div>
                    <h2 class="text-xl font-extrabold flex items-center gap-3" id="view-name">
                        Name
                        <span id="view-code" class="text-xs font-bold bg-white/20 px-2 py-0.5 rounded-md tracking-wider border border-white/20">CODE</span>
                    </h2>
                    <p class="text-blue-100 text-xs mt-1 flex items-center gap-2">
                        <i data-lucide="building-2" class="w-3.5 h-3.5"></i> <span id="view-company-name">Company</span>
                    </p>
                </div>
            </div>
            <button onclick="closeModal('modal-view')" class="text-white/70 hover:text-white bg-black/10 hover:bg-black/20 p-2 rounded-xl transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Content -->
        <div class="flex-1 overflow-y-auto p-6 bg-gray-50">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Left Column -->
                <div class="space-y-6">
                    <!-- Info Card -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50/50">
                            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Contact & Notes</h4>
                        </div>
                        <div class="p-4 space-y-4">
                            <div>
                                <p class="text-xs text-gray-500 mb-1">Telephone</p>
                                <a href="#" id="view-tel" class="text-sm font-semibold text-gray-900 flex items-center gap-2 hover:text-blue-600">
                                    <i data-lucide="phone" class="w-4 h-4 text-blue-500"></i> <span id="view-tel-text">-</span>
                                </a>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 mb-1">Remarks / Description</p>
                                <p id="view-description" class="text-sm text-gray-700 bg-gray-50 p-3 rounded-lg border border-gray-100 min-h-[4rem] whitespace-pre-wrap">-</p>
                            </div>
                        </div>
                    </div>

                    <!-- Sponsor Summary -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider">Sponsorship</h4>
                        </div>
                        <div class="p-4 text-center">
                            <p class="text-xs text-gray-500 uppercase font-bold mb-1">Total Value</p>
                            <p class="text-3xl font-black text-indigo-600 mb-3" id="view-total-sponsor">Rs. 0.00</p>
                            <div class="text-sm text-amber-600 bg-amber-50 border border-amber-100 px-3 py-2 rounded-lg font-medium flex justify-center items-center gap-2">
                                <i data-lucide="calendar-clock" class="w-4 h-4"></i> Next Due: <span id="view-next-due">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Assigned Medicines -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50/50 flex justify-between items-center">
                            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider flex items-center gap-2">
                                <i data-lucide="pill" class="w-4 h-4 text-blue-500"></i> Assigned Medicines
                            </h4>
                            <span id="view-med-count" class="bg-blue-100 text-blue-700 font-bold text-xs px-2 py-0.5 rounded-full">0</span>
                        </div>
                        <div class="p-4">
                            <div id="view-medicines-list" class="flex flex-wrap gap-2">
                                <p class="text-sm text-gray-500 w-full text-center py-4">No medicines assigned.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Recent GRNs & Bonuses -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50/50">
                            <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider flex items-center gap-2">
                                <i data-lucide="history" class="w-4 h-4 text-emerald-500"></i> Recent GRN Bonuses
                            </h4>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm whitespace-nowrap">
                                <thead class="bg-gray-50 text-gray-600 font-medium">
                                    <tr>
                                        <th class="px-4 py-2">Date</th>
                                        <th class="px-4 py-2">GRN / Inv</th>
                                        <th class="px-4 py-2">Medicine</th>
                                        <th class="px-4 py-2 text-right">Bill B.</th>
                                        <th class="px-4 py-2 text-right">MR B.</th>
                                        <th class="px-4 py-2 text-right">Cash B.</th>
                                    </tr>
                                </thead>
                                <tbody id="view-grn-list" class="divide-y divide-gray-100">
                                    <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No recent GRN history.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        <div class="px-6 py-3 border-t border-gray-100 flex justify-end bg-white shrink-0">
            <button onclick="closeModal('modal-view')" class="px-4 py-2 text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium transition-colors text-sm">Close</button>
        </div>
    </div>
</div>

<!-- Manage Medicines Modal -->
<div id="modal-medicines" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm hidden z-[60] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl flex flex-col max-h-[90vh] overflow-hidden transform scale-95 opacity-0 transition-all duration-200" id="modal-medicines-content">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50 shrink-0">
            <div>
                <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i data-lucide="pill" class="w-5 h-5 text-blue-500"></i> Manage Medicines
                </h3>
                <p class="text-xs text-gray-500 mt-0.5">Assigned items appear at the top of the list.</p>
            </div>
            <button onclick="closeModal('modal-medicines')" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="p-4 border-b border-gray-100 shrink-0 bg-gray-50/50">
            <input type="text" id="medicines-search" class="w-full px-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 bg-white" placeholder="Search medicines by name...">
        </div>
        <div class="p-6 overflow-y-auto flex-1 bg-gray-50/30">
            <input type="hidden" id="manage-med-rep-id">
            <div id="medicines-checkbox-list" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="col-span-2 text-center text-gray-500 py-4">Loading medicines...</div>
            </div>
        </div>
        <div class="px-6 py-4 border-t border-gray-100 flex justify-end gap-3 bg-white shrink-0">
            <button onclick="closeModal('modal-medicines')" class="px-4 py-2 text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-lg font-medium transition-colors">Cancel</button>
            <button onclick="saveMedicines()" id="btn-save-meds" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors flex items-center gap-2">
                <i data-lucide="save" class="w-4 h-4"></i> Save Assignments
            </button>
        </div>
    </div>
</div>

<!-- Manage Sponsors Modal -->
<div id="modal-sponsors" class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm hidden z-[60] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-4xl flex flex-col max-h-[90vh] overflow-hidden transform scale-95 opacity-0 transition-all duration-200" id="modal-sponsors-content">
        <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-gray-50/50 shrink-0">
            <div>
                <h3 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                    <i data-lucide="badge-dollar-sign" class="w-5 h-5 text-indigo-500"></i> Sponsorship Records
                </h3>
                <p class="text-xs text-gray-500 mt-1">Manage sponsorship agreements for <span id="sponsor-rep-name" class="font-bold text-gray-700"></span></p>
            </div>
            <button onclick="closeModal('modal-sponsors')" class="text-gray-400 hover:text-gray-600 transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        
        <div class="flex-1 overflow-y-auto bg-gray-50">
            <!-- Add New Form Inline -->
            <div class="p-6 bg-indigo-50/50 border-b border-indigo-100">
                <form id="sponsor-form" onsubmit="saveSponsor(event)" class="flex flex-wrap md:flex-nowrap gap-3 items-end">
                    <input type="hidden" id="sponsor-rep-id">
                    <div class="flex-1 min-w-[110px]">
                        <label class="block text-[10px] font-bold text-indigo-800 uppercase mb-1">Given Date *</label>
                        <input type="date" id="sponsor-date" required class="w-full px-3 py-2 border border-indigo-200 rounded-lg text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                    <div class="flex-1 min-w-[110px]">
                        <label class="block text-[10px] font-bold text-indigo-800 uppercase mb-1">Value (Rs.) *</label>
                        <input type="number" step="0.01" id="sponsor-value" required class="w-full px-3 py-2 border border-indigo-200 rounded-lg text-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="0.00">
                    </div>
                    <div class="flex-1 min-w-[110px]">
                        <label class="block text-[10px] font-bold text-indigo-800 uppercase mb-1">Due Date *</label>
                        <input type="date" id="sponsor-due" required class="w-full px-3 py-2 border border-indigo-200 rounded-lg text-sm focus:ring-indigo-500 focus:border-indigo-500">
                    </div>
                    <div class="w-[110px]">
                        <label class="block text-[10px] font-bold text-indigo-800 uppercase mb-1">Status</label>
                        <select id="sponsor-status" class="w-full px-3 py-2 border border-indigo-200 rounded-lg text-sm focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                            <option value="1">Received</option>
                            <option value="0" selected>Pending</option>
                        </select>
                    </div>
                    <div class="flex-[2] min-w-[180px]">
                        <label class="block text-[10px] font-bold text-indigo-800 uppercase mb-1">Notes</label>
                        <input type="text" id="sponsor-notes" class="w-full px-3 py-2 border border-indigo-200 rounded-lg text-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="Description...">
                    </div>
                    <div class="shrink-0">
                        <button type="submit" id="btn-add-sponsor" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-medium transition-colors text-sm flex items-center gap-2">
                            <i data-lucide="plus" class="w-4 h-4"></i> Add
                        </button>
                    </div>
                </form>
            </div>

            <div class="p-6">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <table class="w-full text-left text-sm whitespace-nowrap">
                        <thead class="bg-gray-50 text-gray-600 font-medium border-b border-gray-100">
                            <tr>
                                <th class="px-4 py-3">Given Date</th>
                                <th class="px-4 py-3 text-right">Value (Rs)</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3">Due Date</th>
                                <th class="px-4 py-3">Notes</th>
                                <th class="px-4 py-3 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="sponsors-table-body" class="divide-y divide-gray-100">
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>

<script>
let state = {
    data: [],
    companies: [],
    allMedicines: [],
    total: 0,
    page: 1,
    per_page: 25,
    sort: 'name',
    dir: 'asc',
    search: '',
    sponsor_status: '',
    loading: false
};

// Custom Context Menu matching Companies page
const RepContextMenu = {
    init() {
        this.menu = document.createElement('div');
        this.menu.className = 'fixed bg-white rounded-lg shadow-xl border border-gray-100 py-1 z-50 min-w-[180px] hidden transform origin-top-left transition-all duration-150 scale-95 opacity-0';
        document.body.appendChild(this.menu);
        document.addEventListener('click', () => this.hide());
        document.addEventListener('scroll', () => this.hide(), true);
    },
    show(e, rowData) {
        e.preventDefault();
        
        const canToggleRepStatus = <?php echo can_access('action:status_medical_reps') ? 'true' : 'false'; ?>;
        const isInactive = parseInt(rowData.status) === 0;
        const statusHtml = !canToggleRepStatus ? '' : (isInactive
            ? `<button onclick="toggleRepStatus(${rowData.id}, 1, '${String(rowData.name || '').replace(/'/g, "\\'")}')" class="w-full text-left px-4 py-2 text-sm text-emerald-700 hover:bg-emerald-50 flex items-center gap-2">
                  <i data-lucide="user-check" class="w-4 h-4"></i> Activate Rep
               </button>`
            : `<button onclick="toggleRepStatus(${rowData.id}, 0, '${String(rowData.name || '').replace(/'/g, "\\'")}')" class="w-full text-left px-4 py-2 text-sm text-rose-600 hover:bg-rose-50 flex items-center gap-2">
                  <i data-lucide="user-x" class="w-4 h-4"></i> Inactive Rep
               </button>`);

        const deleteHtml = <?php echo $isAdmin ? 'true' : 'false'; ?> 
            ? `<div class="h-px bg-gray-100 my-1"></div>
               <button onclick="deleteRep(${rowData.id})" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 hover:text-red-700 flex items-center gap-2">
                  <i data-lucide="trash-2" class="w-4 h-4"></i> Delete Rep
               </button>`
            : '';

        this.menu.innerHTML = `
            <div class="px-4 py-2 border-b border-gray-50 mb-1">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider">${rowData.code}</p>
                <p class="text-sm font-semibold text-gray-900 truncate">${rowData.name}</p>
            </div>
            <button onclick="openViewModal(${rowData.id})" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-700 flex items-center gap-2">
                <i data-lucide="eye" class="w-4 h-4"></i> View Details
            </button>
            <button onclick="openEditModal(${rowData.id})" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-700 flex items-center gap-2">
                <i data-lucide="edit" class="w-4 h-4"></i> Edit Rep
            </button>
            <button onclick="openMedicinesModal(${rowData.id})" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-emerald-50 hover:text-emerald-700 flex items-center gap-2">
                <i data-lucide="pill" class="w-4 h-4"></i> Manage Medicines
            </button>
            <button onclick="openSponsorsModal(${rowData.id}, '${rowData.name}')" class="w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-indigo-50 hover:text-indigo-700 flex items-center gap-2">
                <i data-lucide="badge-dollar-sign" class="w-4 h-4"></i> Sponsorships
            </button>
            ${statusHtml}
            ${deleteHtml}
        `;
        
        lucide.createIcons({ root: this.menu });

        this.menu.style.display = 'block';
        
        // Calculate position
        const rect = this.menu.getBoundingClientRect();
        const winWidth = window.innerWidth;
        const winHeight = window.innerHeight;
        
        let x = e.clientX;
        let y = e.clientY;
        
        if (x + rect.width > winWidth) x = winWidth - rect.width - 5;
        if (y + rect.height > winHeight) y = winHeight - rect.height - 5;
        
        this.menu.style.left = `${x}px`;
        this.menu.style.top = `${y}px`;
        
        requestAnimationFrame(() => {
            this.menu.classList.remove('scale-95', 'opacity-0');
            this.menu.classList.add('scale-100', 'opacity-100');
        });
    },
    hide() {
        if (!this.menu) return;
        this.menu.classList.remove('scale-100', 'opacity-100');
        this.menu.classList.add('scale-95', 'opacity-0');
        setTimeout(() => {
            this.menu.style.display = 'none';
        }, 150);
    }
};

document.addEventListener('DOMContentLoaded', () => {
    RepContextMenu.init();
    loadCompanies();
    loadAllMedicines();
    updateSortHeaders();
    fetchData();

    // Debounce search
    let searchTimeout;
    document.getElementById('filter-search').addEventListener('input', (e) => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            state.search = e.target.value;
            state.page = 1;
            fetchData();
        }, 500);
    });

    document.getElementById('filter-sponsor-status').addEventListener('change', (e) => {
        state.sponsor_status = e.target.value;
        state.page = 1;
        fetchData();
    });

    const filterStatusEl = document.getElementById('filter-status');
    if (filterStatusEl) {
        filterStatusEl.addEventListener('change', (e) => {
            state.status = e.target.value;
            state.page = 1;
            fetchData();
        });
    }

    document.getElementById('filter-limit').addEventListener('change', (e) => {
        state.per_page = parseInt(e.target.value);
        state.page = 1;
        fetchData();
    });

    document.getElementById('btn-prev').addEventListener('click', () => {
        if (state.page > 1) { state.page--; fetchData(); }
    });
    document.getElementById('btn-next').addEventListener('click', () => {
        const totalPages = Math.ceil(state.total / state.per_page);
        if (state.page < totalPages) { state.page++; fetchData(); }
    });

    // Medicines search filter inside modal
    document.getElementById('medicines-search').addEventListener('input', filterMedicinesList);
});

function loadCompanies() {
    fetch('../api/companies/list.php?per_page=1000')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                state.companies = data.data;
                const select = document.getElementById('form-company');
                select.innerHTML = '<option value="0">None / Unknown</option>';
                state.companies.sort((a,b) => a.name.localeCompare(b.name)).forEach(c => {
                    select.innerHTML += `<option value="${c.id}">${c.name}</option>`;
                });
            }
        });
}

function loadAllMedicines() {
    fetch('../api/medicine/list.php?simple=1')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                state.allMedicines = data.data;
            }
        });
}

function changeSort(column) {
    if (state.sort === column) {
        state.dir = state.dir === 'asc' ? 'desc' : 'asc';
    } else {
        state.sort = column;
        state.dir = (column === 'total_sponsor_value' || column === 'medicine_count') ? 'desc' : 'asc';
    }
    state.page = 1;
    updateSortHeaders();
    fetchData();
}

function updateSortHeaders() {
    ['name', 'company_name', 'medicine_count', 'total_sponsor_value'].forEach(col => {
        const el = document.getElementById(`sort-icon-${col}`);
        if (!el) return;
        if (state.sort === col) {
            const icon = state.dir === 'asc' ? 'chevron-up' : 'chevron-down';
            el.className = 'text-blue-600 font-bold';
            el.innerHTML = `<i data-lucide="${icon}" class="w-4 h-4 inline"></i>`;
        } else {
            el.className = 'text-gray-300';
            el.innerHTML = `<i data-lucide="chevrons-up-down" class="w-3.5 h-3.5 inline"></i>`;
        }
    });
    lucide.createIcons();
}

function clearFilters() {
    document.getElementById('filter-search').value = '';
    document.getElementById('filter-sponsor-status').value = '';
    const filterStatusEl = document.getElementById('filter-status');
    if (filterStatusEl) filterStatusEl.value = '1';
    document.getElementById('filter-limit').value = '25';
    state.search = '';
    state.sponsor_status = '';
    state.status = '1';
    state.sort = 'name';
    state.dir = 'asc';
    state.per_page = 25;
    state.page = 1;
    updateSortHeaders();
    fetchData();
}

function fetchData() {
    state.loading = true;
    const tbody = document.getElementById('table-body');
    tbody.innerHTML = `<tr><td colspan="6" class="px-6 py-12 text-center">
        <i data-lucide="loader-2" class="w-8 h-8 text-blue-500 animate-spin mx-auto mb-2"></i>
        <p class="text-gray-500 text-sm">Loading representatives...</p>
    </td></tr>`;
    lucide.createIcons();

    const params = new URLSearchParams({
        page: state.page,
        per_page: state.per_page,
        search: state.search,
        sponsor_status: state.sponsor_status,
        status: state.status || '1',
        sort: state.sort,
        dir: state.dir
    });

    fetch(`../api/medical-rep/list.php?${params.toString()}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                state.data = data.data;
                state.total = data.total;
                renderTable();
            } else {
                tbody.innerHTML = `<tr><td colspan="6" class="px-6 py-8 text-center text-red-500">Failed to load data: ${data.error}</td></tr>`;
            }
        })
        .finally(() => {
            state.loading = false;
        });
}

function renderTable() {
    const tbody = document.getElementById('table-body');
    tbody.innerHTML = '';

    if (state.data.length === 0) {
        tbody.innerHTML = `<tr><td colspan="6" class="px-6 py-12 text-center text-gray-500">
            <div class="bg-gray-50 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-3">
                <i data-lucide="inbox" class="w-8 h-8 text-gray-400"></i>
            </div>
            <p>No representatives found.</p>
        </td></tr>`;
        lucide.createIcons();
    } else {
        state.data.forEach(rep => {
            const isInactive = parseInt(rep.status) === 0;
            const tr = document.createElement('tr');
            tr.className = isInactive
                ? "bg-rose-50/40 hover:bg-rose-50 transition-colors cursor-context-menu group"
                : "hover:bg-blue-50/50 transition-colors cursor-context-menu group";
            tr.addEventListener('contextmenu', (e) => RepContextMenu.show(e, rep));
            
            let sponsorDueBadge = '';
            if (rep.pending_sponsor_count > 0 && rep.next_due_date) {
                const isOverdue = new Date(rep.next_due_date) < new Date();
                sponsorDueBadge = `<span class="ml-2 text-[10px] px-1.5 py-0.5 rounded font-bold ${isOverdue ? 'bg-red-100 text-red-700 border border-red-200' : 'bg-amber-100 text-amber-700 border border-amber-200'}" title="${rep.pending_sponsor_count} pending sponsor(s)"><i data-lucide="clock" class="w-3 h-3 inline"></i> Due ${rep.next_due_date}</span>`;
            } else if (rep.total_sponsor_value > 0 && rep.pending_sponsor_count === 0) {
                sponsorDueBadge = `<span class="ml-2 text-[10px] px-1.5 py-0.5 rounded font-bold bg-emerald-100 text-emerald-700 border border-emerald-200"><i data-lucide="check-circle-2" class="w-3 h-3 inline"></i> Received</span>`;
            }

            tr.innerHTML = `
                <td class="px-6 py-4">
                    <div class="font-bold text-gray-900">${rep.name} ${isInactive ? '<span class="ml-1.5 px-1.5 py-0.5 text-[10px] font-bold bg-rose-100 text-rose-700 border border-rose-200 rounded">Inactive</span>' : ''}</div>
                    <div class="text-[10px] font-bold text-blue-600 bg-blue-50 inline-block px-1.5 py-0.5 rounded mt-1 border border-blue-100">${rep.code}</div>
                </td>
                <td class="px-6 py-4 text-gray-700">
                    ${rep.company_name}
                </td>
                <td class="px-6 py-4">
                    <a href="tel:${rep.tel}" class="text-gray-900 font-medium hover:text-blue-600 flex items-center gap-1.5">
                        <i data-lucide="phone-call" class="w-3.5 h-3.5 text-gray-400 group-hover:text-blue-500"></i>
                        ${rep.tel || '-'}
                    </a>
                </td>
                <td class="px-6 py-4 max-w-[200px] truncate text-gray-500 text-xs" title="${rep.description}">
                    ${rep.description || '-'}
                </td>
                <td class="px-6 py-4 text-center">
                    <span class="inline-flex items-center justify-center px-2.5 py-1 text-xs font-bold rounded-full ${rep.medicine_count > 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500'}">
                        ${rep.medicine_count}
                    </span>
                </td>
                <td class="px-6 py-4 text-right">
                    <div class="font-bold ${rep.total_sponsor_value > 0 ? 'text-indigo-600' : 'text-gray-400'}">
                        Rs. ${parseFloat(rep.total_sponsor_value || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}
                    </div>
                    ${sponsorDueBadge}
                </td>
                <td class="px-6 py-4 text-center">
                    ${isInactive
                        ? '<span class="px-2.5 py-1 bg-rose-50 text-rose-700 rounded-full text-xs font-bold border border-rose-200">Inactive</span>'
                        : '<span class="px-2.5 py-1 bg-green-50 text-green-700 rounded-full text-xs font-bold border border-green-200">Active</span>'}
                </td>
            `;
            tbody.appendChild(tr);
        });
        lucide.createIcons();
    }

    // Update pagination info
    const start = (state.page - 1) * state.per_page + 1;
    const end = Math.min(state.page * state.per_page, state.total);
    document.getElementById('pagination-info').textContent = state.total === 0 ? 'Showing 0 records' : `Showing ${start} to ${end} of ${state.total}`;
    
    const totalPages = Math.ceil(state.total / state.per_page);
    document.getElementById('btn-prev').disabled = state.page <= 1;
    document.getElementById('btn-next').disabled = state.page >= totalPages;
}

// --- Modals Base ---

function openModal(id) {
    const modal = document.getElementById(id);
    const content = document.getElementById(id + '-content');
    modal.classList.remove('hidden');
    requestAnimationFrame(() => {
        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    });
}

function closeModal(id) {
    const modal = document.getElementById(id);
    const content = document.getElementById(id + '-content');
    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 200);
}

// --- Create / Edit ---

function openAddModal() {
    document.getElementById('form-id').value = '';
    document.getElementById('rep-form').reset();
    document.getElementById('modal-form-title').textContent = 'Add Representative';
    openModal('modal-form');
}

function openEditModal(id) {
    const rep = state.data.find(r => r.id === id);
    if (!rep) return;
    
    document.getElementById('form-id').value = rep.id;
    document.getElementById('form-code').value = rep.code;
    document.getElementById('form-name').value = rep.name;
    document.getElementById('form-tel').value = rep.tel;
    document.getElementById('form-description').value = rep.description;
    document.getElementById('form-company').value = rep.company_id || 0;
    
    document.getElementById('modal-form-title').textContent = 'Edit Representative';
    openModal('modal-form');
}

function saveRep(e) {
    e.preventDefault();
    const id = document.getElementById('form-id').value;
    const data = {
        code: document.getElementById('form-code').value,
        name: document.getElementById('form-name').value,
        tel: document.getElementById('form-tel').value,
        description: document.getElementById('form-description').value,
        company_id: document.getElementById('form-company').value
    };

    const endpoint = id ? '../api/medical-rep/edit.php' : '../api/medical-rep/create.php';
    if (id) data.id = id;

    const btn = document.getElementById('btn-save');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Saving...';
    btn.disabled = true;
    lucide.createIcons();

    fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            closeModal('modal-form');
            fetchData();
        } else {
            alert("Error: " + res.error);
        }
    })
    .catch(err => alert("Connection error"))
    .finally(() => {
        btn.innerHTML = originalText;
        btn.disabled = false;
        lucide.createIcons();
    });
}

// --- Delete ---

function deleteRep(id) {
    if (!confirm("Are you sure you want to delete this representative?")) return;
    
    fetch('../api/medical-rep/delete.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id })
    })
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            fetchData();
        } else {
            alert(res.error);
        }
    })
    .catch(() => alert("Failed to connect to server."));
}

// --- View Details Dialog ---

async function toggleRepStatus(id, targetStatus, name) {
    const label = targetStatus === 1 ? 'activate' : 'mark as inactive';
    if (!confirm(`Are you sure you want to ${label} "${name || 'this rep'}"?`)) return;

    try {
        const res = await fetch('../api/medical-rep/status.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: parseInt(id), status: targetStatus })
        });
        const json = await res.json();
        if (!json.success) {
            alert(json.error || 'Failed to update rep status.');
            return;
        }
        fetchData();
    } catch (e) {
        alert('Network error while updating rep status.');
    }
}

function openViewModal(id) {
    openModal('modal-view');
    
    // reset UI
    document.getElementById('view-name').innerHTML = 'Loading...';
    document.getElementById('view-medicines-list').innerHTML = '<div class="text-sm text-gray-500 w-full py-4 text-center">Loading...</div>';
    document.getElementById('view-grn-list').innerHTML = '<tr><td colspan="6" class="text-center py-4">Loading...</td></tr>';
    
    fetch(`../api/medical-rep/view.php?id=${id}`)
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                const rep = res.rep;
                const company = res.company;
                
                document.getElementById('view-name').innerHTML = `${rep.name} <span class="text-xs font-bold bg-white/20 px-2 py-0.5 rounded-md tracking-wider border border-white/20">${rep.code}</span>`;
                document.getElementById('view-company-name').textContent = company.name || 'No Company';
                document.getElementById('view-tel-text').textContent = rep.tel || 'N/A';
                document.getElementById('view-tel').href = rep.tel ? `tel:${rep.tel}` : '#';
                document.getElementById('view-description').textContent = rep.description || 'No remarks added.';
                
                // Sponsorship stats
                let totalSponsor = 0;
                let nextDue = null;
                const now = new Date();
                res.sponsors.forEach(s => {
                    totalSponsor += parseFloat(s.value);
                    if (parseInt(s.status) === 0) { // Pending only for next due
                        const d = new Date(s.due_date);
                        if (d >= now) {
                            if (!nextDue || d < new Date(nextDue)) nextDue = s.due_date;
                        }
                    }
                });
                document.getElementById('view-total-sponsor').textContent = 'Rs. ' + totalSponsor.toLocaleString('en-US', {minimumFractionDigits: 2});
                document.getElementById('view-next-due').textContent = nextDue || 'None';
                
                // Medicines
                const medList = document.getElementById('view-medicines-list');
                document.getElementById('view-med-count').textContent = res.medicines.length;
                if (res.medicines.length === 0) {
                    medList.innerHTML = '<p class="text-sm text-gray-500 w-full py-4 text-center">No medicines assigned.</p>';
                } else {
                    medList.innerHTML = res.medicines.map(m => 
                        `<div class="bg-blue-50 border border-blue-100 text-blue-800 text-xs font-semibold px-2.5 py-1.5 rounded-lg flex items-center gap-1.5 shadow-sm">
                            <i data-lucide="pill" class="w-3.5 h-3.5 text-blue-500"></i> ${m.name}
                        </div>`
                    ).join('');
                }
                
                // GRNs
                const grnList = document.getElementById('view-grn-list');
                if (res.recent_grn_items.length === 0) {
                    grnList.innerHTML = '<tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No recent GRN history.</td></tr>';
                } else {
                    grnList.innerHTML = res.recent_grn_items.map(g => `
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-4 py-2">${g.created_at.split(' ')[0]}</td>
                            <td class="px-4 py-2 font-mono text-xs text-gray-600">${g.inv_number}</td>
                            <td class="px-4 py-2 font-semibold text-gray-800">${g.medicine_name}</td>
                            <td class="px-4 py-2 text-right font-medium text-gray-600">${g.bill_bonus > 0 ? g.bill_bonus : '-'}</td>
                            <td class="px-4 py-2 text-right font-medium text-gray-600">${g.mr_bonus > 0 ? `${g.mr_bonus_received || 0} / ${g.mr_bonus}` : '-'}</td>
                            <td class="px-4 py-2 text-right font-medium text-gray-600">${g.cash_bonus > 0 ? g.cash_bonus : '-'}</td>
                        </tr>
                    `).join('');
                }
                lucide.createIcons();
            }
        });
}

// --- Manage Medicines ---

function openMedicinesModal(id) {
    document.getElementById('manage-med-rep-id').value = id;
    const container = document.getElementById('medicines-checkbox-list');
    document.getElementById('medicines-search').value = '';
    
    // Show spinner
    container.innerHTML = '<div class="col-span-2 text-center py-8"><i data-lucide="loader-2" class="w-6 h-6 animate-spin mx-auto text-blue-500"></i></div>';
    openModal('modal-medicines');
    lucide.createIcons();

    fetch(`../api/medical-rep/medicines.php?rep_id=${id}`)
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                const assignedMap = {};
                res.data.forEach(d => assignedMap[d.medi_id] = true);
                
                // Sort medicines: assigned ones at the TOP, then alphabetically
                const sortedMeds = [...state.allMedicines].sort((a, b) => {
                    const aChecked = assignedMap[a.id] ? 1 : 0;
                    const bChecked = assignedMap[b.id] ? 1 : 0;
                    if (aChecked !== bChecked) return bChecked - aChecked; // Assigned first
                    return a.name.localeCompare(b.name);
                });

                let html = '';
                sortedMeds.forEach(m => {
                    const isChecked = !!assignedMap[m.id];
                    const checkedAttr = isChecked ? 'checked' : '';
                    const bgClass = isChecked ? 'bg-blue-50/80 border-blue-300 ring-1 ring-blue-400' : 'bg-white border-gray-200';
                    const badgeHtml = isChecked ? `<span class="assigned-badge text-[10px] uppercase font-bold text-blue-600 bg-blue-100 px-2 py-0.5 rounded-full">Assigned</span>` : `<span class="assigned-badge hidden text-[10px] uppercase font-bold text-blue-600 bg-blue-100 px-2 py-0.5 rounded-full">Assigned</span>`;
                    
                    html += `
                        <label class="med-item flex items-center justify-between gap-3 p-3 rounded-xl border hover:border-blue-400 hover:shadow-sm transition-all cursor-pointer ${bgClass}">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <input type="checkbox" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500" value="${m.id}" data-name="${m.name.toLowerCase()}" ${checkedAttr} onchange="toggleMedCardStyle(this)">
                                <span class="text-sm font-semibold text-gray-800 truncate">${m.name}</span>
                            </div>
                            ${badgeHtml}
                        </label>
                    `;
                });
                container.innerHTML = html;
            }
        });
}

function toggleMedCardStyle(input) {
    const label = input.closest('label');
    const badge = label.querySelector('.assigned-badge');
    if (input.checked) {
        label.className = 'med-item flex items-center justify-between gap-3 p-3 rounded-xl border hover:border-blue-400 hover:shadow-sm transition-all cursor-pointer bg-blue-50/80 border-blue-300 ring-1 ring-blue-400';
        if (badge) badge.classList.remove('hidden');
    } else {
        label.className = 'med-item flex items-center justify-between gap-3 p-3 rounded-xl border hover:border-blue-400 hover:shadow-sm transition-all cursor-pointer bg-white border-gray-200';
        if (badge) badge.classList.add('hidden');
    }
}

function filterMedicinesList(e) {
    const term = e.target.value.toLowerCase();
    const items = document.querySelectorAll('.med-item');
    items.forEach(item => {
        const name = item.querySelector('input').getAttribute('data-name');
        if (name.includes(term)) {
            item.style.display = 'flex';
        } else {
            item.style.display = 'none';
        }
    });
}

function saveMedicines() {
    const rep_id = document.getElementById('manage-med-rep-id').value;
    const checkboxes = document.querySelectorAll('#medicines-checkbox-list input[type="checkbox"]:checked');
    const medi_ids = Array.from(checkboxes).map(cb => cb.value);

    const btn = document.getElementById('btn-save-meds');
    btn.disabled = true;
    btn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Saving...';
    lucide.createIcons();

    fetch('../api/medical-rep/medicines.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ rep_id: rep_id, medicines: medi_ids })
    })
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            closeModal('modal-medicines');
            fetchData();
        } else {
            alert(res.error);
        }
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i data-lucide="save" class="w-4 h-4"></i> Save Assignments';
        lucide.createIcons();
    });
}

// --- Sponsorships ---

function openSponsorsModal(id, name) {
    document.getElementById('sponsor-rep-id').value = id;
    document.getElementById('sponsor-rep-name').textContent = name;
    document.getElementById('sponsor-form').reset();
    
    // Set default dates
    document.getElementById('sponsor-date').value = new Date().toISOString().split('T')[0];
    document.getElementById('sponsor-status').value = '0'; // default pending
    
    openModal('modal-sponsors');
    loadSponsors(id);
}

function loadSponsors(rep_id) {
    const tbody = document.getElementById('sponsors-table-body');
    tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center"><i data-lucide="loader-2" class="w-5 h-5 animate-spin mx-auto text-indigo-500"></i></td></tr>';
    lucide.createIcons();

    fetch(`../api/medical-rep/sponsors.php?rep_id=${rep_id}`)
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                tbody.innerHTML = '';
                if (res.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No sponsorship records found.</td></tr>';
                } else {
                    res.data.forEach(s => {
                        const tr = document.createElement('tr');
                        tr.className = "hover:bg-gray-50 transition-colors";
                        
                        const isReceived = parseInt(s.status) === 1;
                        const isOverdue = !isReceived && new Date(s.due_date) < new Date();
                        
                        const dueHtml = `<span class="px-2 py-1 rounded text-xs font-bold ${isReceived ? 'bg-gray-100 text-gray-600' : (isOverdue ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700')}">${s.due_date}</span>`;
                        
                        const statusBadge = isReceived
                            ? `<button type="button" onclick="toggleSponsorStatus(${s.id}, 0, ${rep_id})" class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 hover:bg-emerald-200 border border-emerald-200 flex items-center gap-1 transition-colors mx-auto" title="Click to mark as Pending">
                                 <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i> Received
                               </button>`
                            : `<button type="button" onclick="toggleSponsorStatus(${s.id}, 1, ${rep_id})" class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700 hover:bg-amber-200 border border-amber-200 flex items-center gap-1 transition-colors mx-auto" title="Click to mark as Received">
                                 <i data-lucide="clock" class="w-3.5 h-3.5"></i> Pending
                               </button>`;

                        tr.innerHTML = `
                            <td class="px-4 py-3 font-medium text-gray-900">${s.date}</td>
                            <td class="px-4 py-3 text-right font-bold text-indigo-600">Rs. ${parseFloat(s.value).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                            <td class="px-4 py-3 text-center">${statusBadge}</td>
                            <td class="px-4 py-3">${dueHtml}</td>
                            <td class="px-4 py-3 text-gray-500 text-xs max-w-[200px] truncate" title="${s.description}">${s.description || '-'}</td>
                            <td class="px-4 py-3 text-center">
                                <button type="button" onclick="deleteSponsor(${s.id}, ${rep_id})" class="text-red-500 hover:text-red-700 p-1 bg-red-50 rounded hover:bg-red-100 transition-colors" title="Delete">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </td>
                        `;
                        tbody.appendChild(tr);
                    });
                    lucide.createIcons();
                }
            }
        });
}

function toggleSponsorStatus(id, newStatus, rep_id) {
    fetch('../api/medical-rep/sponsors.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'toggle_status', id: id, status: newStatus })
    })
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            loadSponsors(rep_id);
            fetchData(); // refresh main table badges
        } else {
            alert(res.error);
        }
    });
}

function saveSponsor(e) {
    e.preventDefault();
    const rep_id = document.getElementById('sponsor-rep-id').value;
    const btn = document.getElementById('btn-add-sponsor');
    btn.disabled = true;
    
    const data = {
        action: 'save',
        rep_id: rep_id,
        date: document.getElementById('sponsor-date').value,
        value: document.getElementById('sponsor-value').value,
        due_date: document.getElementById('sponsor-due').value,
        status: document.getElementById('sponsor-status').value,
        description: document.getElementById('sponsor-notes').value
    };

    fetch('../api/medical-rep/sponsors.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'save', ...data })
    })
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            document.getElementById('sponsor-form').reset();
            document.getElementById('sponsor-date').value = new Date().toISOString().split('T')[0];
            document.getElementById('sponsor-status').value = '0';
            loadSponsors(rep_id);
            fetchData(); // update main table sums
        } else {
            alert(res.error);
        }
    })
    .finally(() => {
        btn.disabled = false;
    });
}

function deleteSponsor(id, rep_id) {
    if (!confirm("Delete this sponsor record?")) return;
    
    fetch('../api/medical-rep/sponsors.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete', id: id })
    })
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            loadSponsors(rep_id);
            fetchData();
        } else {
            alert(res.error);
        }
    });
}

function exportToPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('landscape');
    
    doc.setFontSize(16);
    doc.text('Medical Representatives Directory', 14, 15);
    doc.setFontSize(10);
    doc.setTextColor(100);
    doc.text('Generated on: ' + new Date().toLocaleDateString(), 14, 22);

    const headers = [['Code', 'Name', 'Company', 'Phone', 'Assigned Meds', 'Total Sponsor (Rs)', 'Next Due']];
    const data = state.data.map(r => [
        r.code,
        r.name,
        r.company_name,
        r.tel,
        r.medicine_count,
        parseFloat(r.total_sponsor_value || 0).toLocaleString('en-US', {minimumFractionDigits: 2}),
        r.next_due_date || '-'
    ]);

    doc.autoTable({
        head: headers,
        body: data,
        startY: 28,
        theme: 'striped',
        headStyles: { fillColor: [37, 99, 235] },
        styles: { fontSize: 9 }
    });

    doc.save(`Medical_Reps_${new Date().toISOString().split('T')[0]}.pdf`);
}
</script>
