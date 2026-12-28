<?php
// pages/items/index.php - Items & Medicines Directory
$pageTitle = "Items & Medicines Directory";
$isAdmin = (isset($userRole) && strtolower($userRole) === 'admin');
$canManageStatus = can_access('action:status_medicines');
?>

<div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h2 class="text-2xl font-extrabold text-gray-900">Items & Medicines Directory</h2>
        <p class="text-gray-500 text-sm mt-1">Manage medicine items, brands, and categories. Right-click any row for quick actions.</p>
    </div>
    <div>
        <button id="btn-add-medicine" onclick="openAddModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium shadow-sm flex items-center gap-2 transition-colors">
            <i data-lucide="plus" class="w-4 h-4"></i> Add Medicine
        </button>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
        <div class="lg:col-span-2">
            <label class="block text-xs font-bold text-gray-700 mb-1">Search</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input type="text" id="filter-search" class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Name, Brand, Category...">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Generic</label>
            <select id="filter-brand" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500">
                <option value="0">All Generics</option>
                <!-- Populated via JS -->
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Medical Rep</label>
            <select id="filter-rep" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500">
                <option value="0">All Reps</option>
                <!-- Populated via JS -->
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Stock Status</label>
            <select id="filter-stock" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500">
                <option value="all">All</option>
                <option value="in_stock">In Stock</option>
                <option value="low_stock">Low Stock (< 10)</option>
                <option value="out_stock">Out of Stock</option>
            </select>
        </div>
        <?php if ($canManageStatus): ?>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Visibility</label>
            <select id="filter-status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500">
                <option value="1" selected>Active Only</option>
                <option value="0">Inactive</option>
                <option value="all">All Medicines</option>
            </select>
        </div>
        <?php endif; ?>
        <div>
            <button onclick="clearFilters()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                Clear
            </button>
        </div>
    </div>
</div>

<!-- Table -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">
    <div class="overflow-auto max-h-[calc(100vh-320px)]">
        <table class="w-full whitespace-nowrap text-left text-sm relative">
            <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 font-bold uppercase text-xs tracking-wider select-none sticky top-0 z-10 shadow-sm">
                <tr>
                    <th class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors" onclick="toggleSort('name')">Medicine Name <i data-lucide="arrow-up-down" class="w-3 h-3 inline-block ml-1"></i></th>
                    <th class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors" onclick="toggleSort('brand_names')">Generic <i data-lucide="arrow-up-down" class="w-3 h-3 inline-block ml-1"></i></th>
                    <th class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors" onclick="toggleSort('category')">Category <i data-lucide="arrow-up-down" class="w-3 h-3 inline-block ml-1"></i></th>
                    <th class="px-6 py-4">Rep(s)</th>
                    <th class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors text-right" onclick="toggleSort('total_qty')">Stock Qty <i data-lucide="arrow-up-down" class="w-3 h-3 inline-block ml-1"></i></th>
                    <th class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors text-right" onclick="toggleSort('latest_cost')">Unit Cost <i data-lucide="arrow-up-down" class="w-3 h-3 inline-block ml-1"></i></th>
                    <th class="px-6 py-4 text-right">Retail Price</th>
                    <th class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors text-center" onclick="toggleSort('status')">Status <i data-lucide="arrow-up-down" class="w-3 h-3 inline-block ml-1"></i></th>
                </tr>
            </thead> 
            <tbody id="items-tbody" class="divide-y divide-gray-100">
                <!-- Rows populated by JS -->
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <div class="bg-gray-50 px-6 py-3 border-t border-gray-200 flex items-center justify-between select-none">
        <div class="flex items-center gap-2">
            <span class="text-sm text-gray-500">Show</span>
            <select id="per-page-select" class="border border-gray-300 rounded text-sm py-1 px-2 focus:ring-blue-500 focus:border-blue-500">
                <option value="10">10</option>
                <option value="25" selected>25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
            <span class="text-sm text-gray-500">entries</span>
        </div>
        
        <div class="flex items-center gap-4">
            <span class="text-sm text-gray-600">
                Showing <span id="page-info-start" class="font-medium">0</span> to <span id="page-info-end" class="font-medium">0</span> of <span id="page-info-total" class="font-medium">0</span>
            </span>
            <div class="flex gap-1">
                <button onclick="changePage(currentPage - 1)" id="btn-prev" class="p-1 rounded text-gray-500 hover:bg-gray-200 disabled:opacity-50 disabled:cursor-not-allowed">
                    <i data-lucide="chevron-left" class="w-5 h-5"></i>
                </button>
                <span id="page-indicator" class="px-3 py-1 text-sm font-medium bg-white border border-gray-200 rounded">1</span>
                <button onclick="changePage(currentPage + 1)" id="btn-next" class="p-1 rounded text-gray-500 hover:bg-gray-200 disabled:opacity-50 disabled:cursor-not-allowed">
                    <i data-lucide="chevron-right" class="w-5 h-5"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Medicine Modal -->
<div id="medicine-modal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity opacity-0" id="medicine-modal-bg" onclick="closeMedicineModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg transform scale-95 opacity-0 transition-all pointer-events-auto flex flex-col max-h-[90vh]" id="medicine-modal-panel">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50/50 rounded-t-2xl">
                <div>
                    <h3 class="text-xl font-extrabold text-gray-800" id="medicine-modal-title">Add Medicine</h3>
                    <p class="text-sm text-gray-500 mt-1">Fill in the medicine details.</p>
                </div>
                <button onclick="closeMedicineModal()" class="text-gray-400 hover:text-gray-600 transition-colors p-2 hover:bg-gray-100 rounded-full">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            
            <form id="medicine-form" class="flex-1 overflow-y-auto p-6 space-y-5" onsubmit="handleMedicineSubmit(event)">
                <input type="hidden" id="med-id" name="id" value="0">
                
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Medicine Name <span class="text-red-500">*</span></label>
                    <input type="text" id="med-name" name="name" required class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all text-gray-800">
                </div>
                
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Category / Description</label>
                    <input type="text" id="med-description" name="description" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all text-gray-800">
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Generics</label>
                    <input type="text" id="search-generics" placeholder="Search generics..." oninput="filterCheckboxList('med-brands-container', this.value)" class="w-full px-3 py-1.5 mb-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 text-gray-800">
                    <div class="border border-gray-300 rounded-xl p-3 max-h-40 overflow-y-auto bg-gray-50 mb-2" id="med-brands-container">
                        <!-- Checkboxes populated via JS -->
                    </div>
                    <div class="flex gap-2">
                        <input type="text" id="new-brand-name" placeholder="Add new generic..." class="flex-1 px-3 py-1.5 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 text-gray-800">
                        <button type="button" onclick="createNewBrand()" class="bg-gray-800 hover:bg-gray-900 text-white px-3 py-1.5 rounded-lg text-sm font-medium transition-colors whitespace-nowrap">Add Generic</button>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Select one or more generics linked to this medicine.</p>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Medical Representatives</label>
                    <input type="text" id="search-reps" placeholder="Search medical reps..." oninput="filterCheckboxList('med-reps-container', this.value)" class="w-full px-3 py-1.5 mb-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 text-gray-800">
                    <div class="border border-gray-300 rounded-xl p-3 max-h-40 overflow-y-auto bg-gray-50" id="med-reps-container">
                        <!-- Checkboxes populated via JS -->
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Select medical rep(s) associated with this medicine.</p>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Status</label>
                    <select id="med-status" name="status" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all text-gray-800">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                
                <!-- Submission Buttons hidden in form, handled by footer -->
                <button type="submit" id="hidden-submit" class="hidden"></button>
            </form>
            
            <div class="p-6 border-t border-gray-100 bg-gray-50/50 rounded-b-2xl flex justify-end gap-3">
                <button type="button" onclick="closeMedicineModal()" class="px-5 py-2.5 text-gray-600 font-medium hover:bg-gray-100 rounded-xl transition-colors">Cancel</button>
                <button type="button" onclick="document.getElementById('hidden-submit').click()" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-sm transition-colors flex items-center gap-2">
                    <i data-lucide="save" class="w-4 h-4"></i> Save Medicine
                </button>
            </div>
        </div>
    </div>
</div>

<!-- View Profile Modal -->
<div id="profile-modal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity opacity-0" id="profile-modal-bg" onclick="closeProfileModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4 sm:p-6 pointer-events-none">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col transform scale-95 opacity-0 transition-all pointer-events-auto" id="profile-modal-panel">
            
            <!-- Header -->
            <div class="relative bg-gradient-to-r from-blue-700 to-blue-900 rounded-t-2xl p-6 sm:p-8 text-white overflow-hidden shrink-0">
                <div class="absolute top-0 right-0 w-64 h-64 bg-white opacity-5 rounded-full -mt-20 -mr-20 blur-2xl"></div>
                
                <button onclick="closeProfileModal()" class="absolute top-4 right-4 text-white/70 hover:text-white transition-colors p-2 hover:bg-white/10 rounded-full">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
                
                <div class="flex items-center gap-5 relative z-10">
                    <div class="w-16 h-16 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center shadow-lg">
                        <i data-lucide="pill" class="w-8 h-8 text-blue-100"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-3 mb-1">
                            <h2 class="text-3xl font-extrabold tracking-tight" id="profile-name">...</h2>
                            <span id="profile-status" class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider"></span>
                        </div>
                        <p class="text-blue-100 font-medium" id="profile-brands">...</p>
                    </div>
                </div>
            </div>
            
            <!-- Body -->
            <div class="p-6 sm:p-8 overflow-y-auto bg-gray-50 flex-1 grid grid-cols-1 lg:grid-cols-3 gap-6 rounded-b-2xl">
                
                <!-- Left Column: Info & Reps -->
                <div class="space-y-6 lg:col-span-1">
                    
                    <!-- Basic Info -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4">Details</h4>
                        <div class="space-y-4">
                            <div>
                                <p class="text-xs text-gray-500 mb-1">Category</p>
                                <p class="font-medium text-gray-900" id="profile-category">-</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Medical Reps -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4 flex items-center justify-between">
                            Assigned Reps
                            <span id="profile-rep-count" class="bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full text-xs">0</span>
                        </h4>
                        <div id="profile-reps-list" class="space-y-3 max-h-48 overflow-y-auto pr-2">
                            <!-- Reps populated here -->
                        </div>
                    </div>
                    
                </div>
                
                <!-- Right Column: Stock History -->
                <div class="lg:col-span-2 flex flex-col h-full bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100 flex justify-between items-center">
                        <h4 class="text-sm font-bold text-gray-800 flex items-center gap-2">
                            <i data-lucide="package" class="w-4 h-4 text-gray-500"></i> Stock History
                        </h4>
                    </div>
                    <div class="flex-1 overflow-auto p-0">
                        <table class="w-full text-left text-sm whitespace-nowrap">
                            <thead class="bg-gray-50 sticky top-0 border-b border-gray-200">
                                <tr>
                                    <th class="px-4 py-3 font-semibold text-gray-600">GRN #</th>
                                    <th class="px-4 py-3 font-semibold text-gray-600">Date Added</th>
                                    <th class="px-4 py-3 font-semibold text-gray-600 text-right">Unit Cost (Rs)</th>
                                    <th class="px-4 py-3 font-semibold text-gray-600 text-right">Quantity</th>
                                    <th class="px-4 py-3 font-semibold text-gray-600">Expiry Date</th>
                                </tr>
                            </thead>
                            <tbody id="profile-stock-history" class="divide-y divide-gray-100">
                                <!-- Stock history populated here -->
                            </tbody>
                        </table>
                    </div>
                </div>
                
            </div>
        </div>
    </div>
</div>

<script>
const isAdmin = <?php echo $isAdmin ? 'true' : 'false'; ?>;
const canManageStatus = <?php echo $canManageStatus ? 'true' : 'false'; ?>;
let allBrands = [];
let allReps = [];
let tableData = [];

// Pagination & Filter State
let currentPage = 1;
let perPage = 25;
let currentSort = 'name';
let currentDir = 'asc';

// Debounce timer
let searchTimer = null;

// Context Menu Setup
document.addEventListener('DOMContentLoaded', () => {
    if (typeof ContextMenu !== 'undefined') {
        ContextMenu.attach('#items-tbody tr', (row) => {
            const idx = row.getAttribute('data-index');
            if (idx === null || !tableData[idx]) return [];
            const item = tableData[idx];

            let items = [
                {
                    label: 'View Details',
                    icon: 'eye',
                    action: () => openProfileModal(item.id)
                },
                {
                    label: 'Edit Medicine',
                    icon: 'edit',
                    action: () => openEditModal(item)
                }
            ];

            if (canManageStatus) {
                items.push({ separator: true });
                if (item.status === 0) {
                    items.push({
                        label: 'Activate Medicine',
                        icon: 'eye',
                        action: () => toggleMedicineStatus(item.id, item.name, 1)
                    });
                } else {
                    items.push({
                        label: 'Inactive Medicine',
                        icon: 'eye-off',
                        danger: true,
                        action: () => toggleMedicineStatus(item.id, item.name, 0)
                    });
                }
            }

            if (isAdmin) {
                items.push({ separator: true });
                items.push({
                    label: 'Delete Medicine',
                    icon: 'trash-2',
                    danger: true,
                    action: () => deleteMedicine(item.id, item.name)
                });
            }
            return items;
        });
    }

    // Pre-fill search filter from URL query parameter if present
    const urlParams = new URLSearchParams(window.location.search);
    const initialSearch = urlParams.get('search');
    if (initialSearch) {
        document.getElementById('filter-search').value = initialSearch;
    }

    // Load dropdown data
    loadDropdownData();

    // Event listeners
    const addBtn = document.getElementById('btn-add-medicine');
    if (addBtn) {
        addBtn.addEventListener('click', (e) => {
            e.preventDefault();
            openAddModal();
        });
    }

    document.getElementById('filter-search').addEventListener('input', (e) => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            currentPage = 1;
            fetchTableData();
        }, 400);
    });

    ['filter-brand', 'filter-rep', 'filter-status', 'filter-stock', 'per-page-select'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', () => {
                if (id === 'per-page-select') perPage = parseInt(el.value);
                currentPage = 1;
                fetchTableData();
            });
        }
    });
});

async function loadDropdownData() {
    try {
        let basePath = window.location.pathname.includes('/pages/') ? '../../../' : '../';
        
        const [brandRes, repRes] = await Promise.all([
            fetch(`${basePath}api/medicine/brands.php`).then(r => r.json()),
            fetch(`${basePath}api/medicine/reps.php`).then(r => r.json())
        ]);

        if (brandRes.success) {
            allBrands = brandRes.brands;
            const brandSelect = document.getElementById('filter-brand');
            allBrands.forEach(b => {
                const opt = document.createElement('option');
                opt.value = b.id;
                opt.textContent = b.name;
                brandSelect.appendChild(opt);
            });
        }

        if (repRes.success) {
            allReps = repRes.reps;
            const repSelect = document.getElementById('filter-rep');
            allReps.forEach(r => {
                const opt = document.createElement('option');
                opt.value = r.id;
                opt.textContent = r.name;
                repSelect.appendChild(opt);
            });
        }
        
        fetchTableData();
    } catch (e) {
        console.error("Error loading dropdowns", e);
    }
}

async function fetchTableData() {
    let basePath = window.location.pathname.includes('/pages/') ? '../../../' : '../';
    const tbody = document.getElementById('items-tbody');
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-8 text-gray-500"><i data-lucide="loader-2" class="w-6 h-6 animate-spin mx-auto mb-2"></i> Loading data...</td></tr>';
    if (typeof lucide !== 'undefined') lucide.createIcons();

    const search = document.getElementById('filter-search').value;
    const brand_id = document.getElementById('filter-brand').value;
    const rep_id = document.getElementById('filter-rep').value;
    const stock_status = document.getElementById('filter-stock').value;
    const statusEl = document.getElementById('filter-status');
    const status = statusEl ? statusEl.value : '1';
    
    const params = new URLSearchParams({
        page: currentPage,
        per_page: perPage,
        sort: currentSort,
        dir: currentDir,
        search: search,
        brand_id: brand_id,
        rep_id: rep_id,
        stock_status: stock_status,
        status: status
    });

    try {
        const res = await fetch(`${basePath}api/medicine/list.php?${params.toString()}`);
        const json = await res.json();
        
        if (json.success) {
            tableData = json.data;
            renderTable(json.data);
            updatePagination(json);
        } else {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-red-500">Error loading data</td></tr>`;
        }
    } catch (e) {
        console.error(e);
        tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-red-500">Network error</td></tr>`;
    }
}

function showItemsToast(message, type = 'success') {
    let container = document.getElementById('items-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'items-toast-container';
        container.className = 'fixed top-5 right-5 z-[9999] flex flex-col gap-2 pointer-events-none';
        document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    const isErr = type === 'error';
    toast.className = `pointer-events-auto px-4 py-2.5 rounded-xl shadow-lg border text-xs font-bold flex items-center gap-2 transition-all duration-200 ${
        isErr ? 'bg-rose-600 text-white border-rose-700' : 'bg-emerald-600 text-white border-emerald-700'
    }`;
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(() => {
        toast.classList.add('opacity-0', 'translate-x-2');
        setTimeout(() => toast.remove(), 220);
    }, 2500);
}

async function toggleMedicineStatus(medicineId, name, targetStatus) {
    const actionText = targetStatus === 0 ? 'inactivate' : 'activate';
    const row = document.querySelector(`#items-tbody tr[data-medicine-id="${medicineId}"]`);
    const statusCell = row ? row.querySelector('.status-cell') : null;
    const prevBtn = statusCell ? statusCell.querySelector('button') : null;
    if (prevBtn) {
        prevBtn.disabled = true;
        prevBtn.classList.add('opacity-60', 'pointer-events-none');
    }

    let basePath = window.location.pathname.includes('/pages/') ? '../../../' : '../';
    try {
        const res = await fetch(`${basePath}api/medicine/status.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ medicine_id: medicineId, status: targetStatus })
        });
        const json = await res.json();
        if (!json.success) {
            if (prevBtn) {
                prevBtn.disabled = false;
                prevBtn.classList.remove('opacity-60', 'pointer-events-none');
            }
            showItemsToast(json.error || `Failed to ${actionText} medicine`, 'error');
            return;
        }

        const item = tableData.find(x => parseInt(x.id) === parseInt(medicineId));
        if (item) item.status = targetStatus;

        if (row) {
            row.className = targetStatus === 0
                ? 'bg-rose-50/40 hover:bg-rose-50 transition-colors cursor-context-menu group'
                : 'hover:bg-blue-50/50 transition-colors cursor-context-menu group';
        }
        if (statusCell && canManageStatus) {
            const nextStatus = targetStatus === 1 ? 0 : 1;
            const safeName = JSON.stringify(name || '').replace(/"/g, '&quot;');
            statusCell.innerHTML = targetStatus === 1
                ? `<button type="button" onclick="event.stopPropagation(); toggleMedicineStatus(${medicineId}, ${safeName}, ${nextStatus})" title="Click to mark as Inactive" class="px-2.5 py-1 bg-green-50 hover:bg-green-100 text-green-700 rounded-full text-xs font-bold border border-green-200 cursor-pointer transition-colors">Active</button>`
                : `<button type="button" onclick="event.stopPropagation(); toggleMedicineStatus(${medicineId}, ${safeName}, ${nextStatus})" title="Click to mark as Active" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-full text-xs font-bold border border-rose-200 cursor-pointer transition-colors">Inactive</button>`;
        }

        showItemsToast(json.message || `${name} marked as ${targetStatus === 0 ? 'Inactive' : 'Active'}`, 'success');
    } catch (e) {
        if (prevBtn) {
            prevBtn.disabled = false;
            prevBtn.classList.remove('opacity-60', 'pointer-events-none');
        }
        showItemsToast(`Network error while trying to ${actionText} medicine.`, 'error');
    }
}

function filterCheckboxList(containerId, query) {
    const container = document.getElementById(containerId);
    if (!container) return;
    const q = (query || '').trim().toLowerCase();
    container.querySelectorAll('label').forEach(lbl => {
        const text = (lbl.textContent || '').toLowerCase();
        lbl.style.display = (!q || text.includes(q)) ? '' : 'none';
    });
}

function renderTable(data) {
    const tbody = document.getElementById('items-tbody');
    if (data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-8 text-gray-500">No items found matching filters.</td></tr>';
        return;
    }

    let html = '';
    data.forEach((item, index) => {
        const nextStatus = item.status === 1 ? 0 : 1;
        const safeName = JSON.stringify(item.name || '').replace(/"/g, '&quot;');
        const statusBadge = canManageStatus
            ? (item.status === 1
                ? `<button type="button" onclick="event.stopPropagation(); toggleMedicineStatus(${item.id}, ${safeName}, ${nextStatus})" title="Click to mark as Inactive" class="px-2.5 py-1 bg-green-50 hover:bg-green-100 text-green-700 rounded-full text-xs font-bold border border-green-200 cursor-pointer transition-colors">Active</button>`
                : `<button type="button" onclick="event.stopPropagation(); toggleMedicineStatus(${item.id}, ${safeName}, ${nextStatus})" title="Click to mark as Active" class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-full text-xs font-bold border border-rose-200 cursor-pointer transition-colors">Inactive</button>`)
            : (item.status === 1
                ? `<span class="px-2.5 py-1 bg-green-50 text-green-700 rounded-full text-xs font-bold border border-green-200">Active</span>`
                : `<span class="px-2.5 py-1 bg-rose-50 text-rose-700 rounded-full text-xs font-bold border border-rose-200">Inactive</span>`);
        const rowClass = item.status === 0
            ? 'bg-rose-50/40 hover:bg-rose-50 transition-colors cursor-context-menu group'
            : 'hover:bg-blue-50/50 transition-colors cursor-context-menu group';
            
        let qtyClass = "text-gray-900";
        if (item.total_qty <= 0) qtyClass = "text-red-600 font-bold";
        else if (item.total_qty < 10) qtyClass = "text-yellow-600 font-bold";

        let repsDisplay = '-';
        if (item.rep_count > 0) {
            repsDisplay = item.first_rep_name;
            if (item.rep_count > 1) {
                repsDisplay += ` <span class="text-xs text-gray-400 font-medium bg-gray-100 px-1.5 rounded">+${item.rep_count - 1}</span>`;
            }
        }

        html += `
        <tr class="${rowClass}" data-index="${index}" data-medicine-id="${item.id}">
            <td class="px-6 py-4">
                <div class="font-bold text-gray-900 group-hover:text-blue-700 transition-colors">${item.name}</div>
            </td>
            <td class="px-6 py-4">
                <div class="text-gray-600 truncate max-w-[200px]" title="${item.brand_names || '-'}">${item.brand_names || '-'}</div>
            </td>
            <td class="px-6 py-4">
                <span class="text-gray-600 text-xs">${item.category || '-'}</span>
            </td>
            <td class="px-6 py-4">
                <div class="text-gray-600 text-sm truncate max-w-[150px]">${repsDisplay}</div>
            </td>
            <td class="px-6 py-4 text-right">
                <span class="${qtyClass}">${item.total_qty}</span>
            </td>
            <td class="px-6 py-4 text-right font-medium text-gray-700">
                ${item.latest_cost > 0 ? item.latest_cost.toFixed(2) : '-'}
            </td>
            <td class="px-6 py-4 text-right font-bold text-emerald-700">
                ${parseFloat(item.latest_retail_price || 0) > 0 ? parseFloat(item.latest_retail_price).toFixed(2) : '-'}
            </td>
            <td class="px-6 py-4 text-center status-cell">
                ${statusBadge}
            </td>
        </tr>`;
    });
    
    tbody.innerHTML = html;
}

function updatePagination(json) {
    document.getElementById('page-info-start').textContent = json.total > 0 ? ((json.page - 1) * json.per_page) + 1 : 0;
    document.getElementById('page-info-end').textContent = Math.min(json.page * json.per_page, json.total);
    document.getElementById('page-info-total').textContent = json.total;
    
    document.getElementById('page-indicator').textContent = json.page;
    
    document.getElementById('btn-prev').disabled = json.page <= 1;
    document.getElementById('btn-next').disabled = json.page >= json.total_pages;
}

function changePage(page) {
    currentPage = page;
    fetchTableData();
}

function toggleSort(col) {
    if (currentSort === col) {
        currentDir = currentDir === 'asc' ? 'desc' : 'asc';
    } else {
        currentSort = col;
        currentDir = 'asc';
    }
    currentPage = 1;
    fetchTableData();
}

function clearFilters() {
    document.getElementById('filter-search').value = '';
    document.getElementById('filter-brand').value = '0';
    document.getElementById('filter-rep').value = '0';
    document.getElementById('filter-stock').value = 'all';
    currentPage = 1;
    fetchTableData();
}

// Modals
function populateBrandCheckboxes(selectedIds = []) {
    const container = document.getElementById('med-brands-container');
    if (!container) return;
    container.innerHTML = '';
    
    if (!allBrands || allBrands.length === 0) {
        container.innerHTML = '<p class="text-sm text-gray-500">No brands available.</p>';
        return;
    }
    
    const strSelected = (Array.isArray(selectedIds) ? selectedIds : []).map(id => String(id));
    
    allBrands.forEach(b => {
        const isChecked = strSelected.includes(String(b.id)) ? 'checked' : '';
        const safeName = String(b.name).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        
        const label = document.createElement('label');
        label.className = 'flex items-center gap-2 p-1.5 hover:bg-gray-100 rounded cursor-pointer transition-colors';
        label.innerHTML = `
            <input type="checkbox" name="brand_ids[]" value="${b.id}" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500" ${isChecked}>
            <span class="text-sm text-gray-700">${safeName}</span>
        `;
        container.appendChild(label);
    });
}

function populateRepCheckboxes(selectedIds = []) {
    const container = document.getElementById('med-reps-container');
    if (!container) return;
    container.innerHTML = '';
    
    if (!allReps || allReps.length === 0) {
        container.innerHTML = '<p class="text-sm text-gray-500">No medical reps available.</p>';
        return;
    }
    
    const strSelected = (Array.isArray(selectedIds) ? selectedIds : []).map(id => String(id));
    
    allReps.forEach(r => {
        const isChecked = strSelected.includes(String(r.id)) ? 'checked' : '';
        const safeName = String(r.name).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        const safeCode = r.code ? ` (${String(r.code).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')})` : '';
        
        const label = document.createElement('label');
        label.className = 'flex items-center gap-2 p-1.5 hover:bg-gray-100 rounded cursor-pointer transition-colors';
        label.innerHTML = `
            <input type="checkbox" name="rep_ids[]" value="${r.id}" class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500" ${isChecked}>
            <span class="text-sm text-gray-700 font-medium">${safeName}</span>
            <span class="text-xs text-gray-400">${safeCode}</span>
        `;
        container.appendChild(label);
    });
}

async function createNewBrand() {
    const nameInput = document.getElementById('new-brand-name');
    if (!nameInput) return;
    const name = nameInput.value.trim();
    if (!name) return;
    
    let basePath = window.location.pathname.includes('/pages/') ? '../../../' : '../';
    const formData = new FormData();
    formData.append('name', name);
    
    try {
        const res = await fetch(`${basePath}api/medicine/create_brand.php`, {
            method: 'POST',
            body: formData
        });
        const json = await res.json();
        
        if (json.success) {
            nameInput.value = '';
            // Reload brands
            const brandRes = await fetch(`${basePath}api/medicine/brands.php`).then(r => r.json());
            if (brandRes.success) {
                allBrands = brandRes.brands;
                // Get currently checked before re-rendering
                const checked = Array.from(document.querySelectorAll('input[name="brand_ids[]"]:checked')).map(el => parseInt(el.value));
                checked.push(json.id); // Check the newly created brand
                populateBrandCheckboxes(checked);
                
                // Update filter dropdown too
                const brandSelect = document.getElementById('filter-brand');
                if (brandSelect) {
                    brandSelect.innerHTML = '<option value="0">All Brands</option>';
                    allBrands.forEach(b => {
                        const opt = document.createElement('option');
                        opt.value = b.id;
                        opt.textContent = b.name;
                        brandSelect.appendChild(opt);
                    });
                }
            }
        } else {
            alert(json.error || 'Failed to create brand');
        }
    } catch (e) {
        console.error(e);
        alert('Network error');
    }
}

function openAddModal() {
    try {
        const form = document.getElementById('medicine-form');
        if (form) form.reset();
        const medId = document.getElementById('med-id');
        if (medId) medId.value = '0';
        const title = document.getElementById('medicine-modal-title');
        if (title) title.textContent = 'Add Medicine';
        populateBrandCheckboxes([]);
        populateRepCheckboxes([]);
        showModal('medicine-modal');
    } catch (err) {
        console.error("Error opening add modal:", err);
    }
}

function openEditModal(item) {
    try {
        const form = document.getElementById('medicine-form');
        if (form) form.reset();
        if (document.getElementById('med-id')) document.getElementById('med-id').value = item.id;
        if (document.getElementById('med-name')) document.getElementById('med-name').value = item.name || '';
        if (document.getElementById('med-description')) document.getElementById('med-description').value = item.category || '';
        if (document.getElementById('med-status')) document.getElementById('med-status').value = item.status;
        if (document.getElementById('medicine-modal-title')) document.getElementById('medicine-modal-title').textContent = 'Edit Medicine';
        populateBrandCheckboxes(item.brand_ids || []);
        populateRepCheckboxes(item.rep_ids || []);
        showModal('medicine-modal');
    } catch (err) {
        console.error("Error opening edit modal:", err);
    }
}

function closeMedicineModal() {
    hideModal('medicine-modal');
}

async function handleMedicineSubmit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const id = formData.get('id');
    const endpoint = id === '0' ? 'create.php' : 'edit.php';
    
    let basePath = window.location.pathname.includes('/pages/') ? '../../../' : '../';
    
    try {
        const res = await fetch(`${basePath}api/medicine/${endpoint}`, {
            method: 'POST',
            body: formData
        });
        const json = await res.json();
        if (json.success) {
            closeMedicineModal();
            fetchTableData();
        } else {
            alert(json.error || 'Failed to save medicine');
        }
    } catch (err) {
        console.error(err);
        alert('Network error');
    }
}

async function deleteMedicine(id, name) {
    if (!confirm(`Are you sure you want to delete ${name}? This will also delete its stock history and brand associations.`)) return;
    
    let basePath = window.location.pathname.includes('/pages/') ? '../../../' : '../';
    const formData = new FormData();
    formData.append('id', id);
    
    try {
        const res = await fetch(`${basePath}api/medicine/delete.php`, {
            method: 'POST',
            body: formData
        });
        const json = await res.json();
        if (json.success) {
            fetchTableData();
        } else {
            alert(json.error || 'Failed to delete');
        }
    } catch (e) {
        console.error(e);
        alert('Network error');
    }
}

async function openProfileModal(id) {
    // Show modal in loading state
    document.getElementById('profile-name').textContent = 'Loading...';
    document.getElementById('profile-status').textContent = '';
    document.getElementById('profile-status').className = '';
    document.getElementById('profile-brands').textContent = '';
    document.getElementById('profile-category').textContent = '-';
    document.getElementById('profile-rep-count').textContent = '0';
    document.getElementById('profile-reps-list').innerHTML = '';
    document.getElementById('profile-stock-history').innerHTML = '<tr><td colspan="5" class="text-center py-8 text-gray-500"><i data-lucide="loader-2" class="w-6 h-6 animate-spin mx-auto mb-2"></i> Fetching details...</td></tr>';
    
    showModal('profile-modal');
    if (typeof lucide !== 'undefined') lucide.createIcons();
    
    let basePath = window.location.pathname.includes('/pages/') ? '../../../' : '../';
    
    try {
        const res = await fetch(`${basePath}api/medicine/view.php?id=${id}`);
        const json = await res.json();
        
        if (json.success) {
            const med = json.medicine;
            document.getElementById('profile-name').textContent = med.name;
            
            if (med.status === 1) {
                document.getElementById('profile-status').textContent = 'Active';
                document.getElementById('profile-status').className = 'px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-green-400/20 text-green-100 border border-green-400/30';
            } else {
                document.getElementById('profile-status').textContent = 'Inactive';
                document.getElementById('profile-status').className = 'px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-gray-400/20 text-gray-100 border border-gray-400/30';
            }
            
            const brandNames = json.brands.map(b => b.name).join(', ') || 'No brands assigned';
            document.getElementById('profile-brands').textContent = brandNames;
            document.getElementById('profile-category').textContent = med.category || 'N/A';
            
            document.getElementById('profile-rep-count').textContent = json.reps.length;
            let repsHtml = '';
            if (json.reps.length > 0) {
                json.reps.forEach(r => {
                    repsHtml += `
                    <div class="flex items-center justify-between p-2 hover:bg-gray-50 rounded-lg border border-transparent hover:border-gray-100 transition-colors">
                        <div>
                            <p class="text-sm font-bold text-gray-800">${r.name}</p>
                            <p class="text-xs text-gray-500">${r.code || 'No Code'}</p>
                        </div>
                        ${r.tel ? `<a href="tel:${r.tel}" class="text-blue-600 hover:text-blue-800 p-1 bg-blue-50 rounded-md"><i data-lucide="phone" class="w-4 h-4"></i></a>` : ''}
                    </div>`;
                });
            } else {
                repsHtml = '<p class="text-sm text-gray-500 italic">No medical reps assigned.</p>';
            }
            document.getElementById('profile-reps-list').innerHTML = repsHtml;
            
            let stockHtml = '';
            if (json.stock_history.length > 0) {
                json.stock_history.forEach(s => {
                    const dateAdded = new Date(s.created_at).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
                    const expiry = s.expire_date ? new Date(s.expire_date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' }) : '-';
                    
                    let qtyClass = "text-gray-900";
                    if (s.quantity <= 0) qtyClass = "text-red-600 font-bold";
                    
                    const grnDisplay = s.grn_id ? `<span class="font-bold text-blue-700">#${s.grn_id}</span>` : '<span class="text-gray-400">-</span>';
                    stockHtml += `
                    <tr class="hover:bg-blue-50/50 transition-colors">
                        <td class="px-4 py-3 whitespace-nowrap">${grnDisplay}</td>
                        <td class="px-4 py-3 text-gray-600">${dateAdded}</td>
                        <td class="px-4 py-3 text-right font-medium text-gray-800">${s.cost > 0 ? s.cost.toFixed(2) : '-'}</td>
                        <td class="px-4 py-3 text-right ${qtyClass}">${s.quantity}</td>
                        <td class="px-4 py-3 text-gray-600">${expiry}</td>
                    </tr>`;
                });
            } else {
                stockHtml = '<tr><td colspan="5" class="text-center py-8 text-gray-500">No stock history found.</td></tr>';
            }
            document.getElementById('profile-stock-history').innerHTML = stockHtml;
            
            if (typeof lucide !== 'undefined') lucide.createIcons();
            
        } else {
            alert(json.error || 'Failed to load details');
            closeProfileModal();
        }
    } catch (err) {
        console.error(err);
        alert('Network error');
        closeProfileModal();
    }
}

function closeProfileModal() {
    hideModal('profile-modal');
}

// Modal Utility functions
function showModal(id) {
    const modal = document.getElementById(id);
    const bg = document.getElementById(`${id}-bg`);
    const panel = document.getElementById(`${id}-panel`);
    
    modal.classList.remove('hidden');
    // Force reflow
    void modal.offsetWidth;
    
    bg.classList.remove('opacity-0');
    panel.classList.remove('opacity-0', 'scale-95');
    panel.classList.add('scale-100');
}

function hideModal(id) {
    const modal = document.getElementById(id);
    const bg = document.getElementById(`${id}-bg`);
    const panel = document.getElementById(`${id}-panel`);
    
    bg.classList.add('opacity-0');
    panel.classList.remove('scale-100');
    panel.classList.add('opacity-0', 'scale-95');
    
    setTimeout(() => {
        modal.classList.add('hidden');
    }, 300);
}
</script>
