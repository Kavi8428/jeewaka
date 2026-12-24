<?php
// pages/companies/index.php - Companies Directory
$pageTitle = "Companies Directory";
$isAdmin = (isset($userRole) && strtolower($userRole) === 'admin');
?>

<div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h2 class="text-2xl font-extrabold text-gray-900">Companies Directory</h2>
        <p class="text-gray-500 text-sm mt-1">Manage pharmaceutical supplier companies. Right-click any row for quick actions.</p>
    </div>
    <div>
        <button id="btn-add-company" onclick="openAddModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium shadow-sm flex items-center gap-2 transition-colors">
            <i data-lucide="plus" class="w-4 h-4"></i> Add Company
        </button>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-4 lg:grid-cols-5 gap-4 items-end">
        <div class="lg:col-span-2">
            <label class="block text-xs font-bold text-gray-700 mb-1">Search</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input type="text" id="filter-search" class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Name, Code, Phone, Notes...">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Sort By</label>
            <select id="filter-sort" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500">
                <option value="name">Company Name</option>
                <option value="code">Company Code</option>
                <option value="rep_count">Rep Count</option>
                <option value="grn_count">GRN Count</option>
                <option value="updated_at">Recently Updated</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Status</label>
            <select id="filter-status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500">
                <option value="1" selected>Active Only</option>
                <option value="0">Inactive Only</option>
                <option value="all">All Companies</option>
            </select>
        </div>
        <div>
            <button onclick="clearFilters()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                Clear Filters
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
                    <th class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors" onclick="toggleSort('name')">Company Name & Code <i data-lucide="arrow-up-down" class="w-3 h-3 inline-block ml-1"></i></th>
                    <th class="px-6 py-4">Contact Number</th>
                    <th class="px-6 py-4">Description / Notes</th>
                    <th class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors" onclick="toggleSort('rep_count')">Assigned Reps <i data-lucide="arrow-up-down" class="w-3 h-3 inline-block ml-1"></i></th>
                    <th class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors text-center" onclick="toggleSort('grn_count')">GRNs <i data-lucide="arrow-up-down" class="w-3 h-3 inline-block ml-1"></i></th>
                    <th class="px-6 py-4 text-center">Status</th>
                </tr>
            </thead>
            <tbody id="companies-tbody" class="divide-y divide-gray-100">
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

<!-- Add/Edit Company Modal -->
<div id="company-modal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity opacity-0" id="company-modal-bg" onclick="closeCompanyModal()"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4 pointer-events-none">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg transform scale-95 opacity-0 transition-all pointer-events-auto flex flex-col max-h-[90vh]" id="company-modal-panel">
            <div class="p-6 border-b border-gray-100 flex justify-between items-center bg-gray-50/50 rounded-t-2xl">
                <div>
                    <h3 class="text-xl font-extrabold text-gray-800" id="company-modal-title">Add Company</h3>
                    <p class="text-sm text-gray-500 mt-1">Fill in the company details.</p>
                </div>
                <button onclick="closeCompanyModal()" class="text-gray-400 hover:text-gray-600 transition-colors p-2 hover:bg-gray-100 rounded-full">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            
            <form id="company-form" class="flex-1 overflow-y-auto p-6 space-y-5" onsubmit="handleCompanySubmit(event)">
                <input type="hidden" id="company-id" name="id" value="0">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Company Code <span class="text-red-500">*</span></label>
                        <input type="text" id="company-code" name="code" required class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all text-gray-800 uppercase" placeholder="e.g. SPC">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Company Name <span class="text-red-500">*</span></label>
                        <input type="text" id="company-name" name="name" required class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all text-gray-800">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Telephone / Hotline</label>
                    <input type="text" id="company-tel" name="tel" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all text-gray-800">
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Description / Notes</label>
                    <textarea id="company-description" name="description" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all text-gray-800"></textarea>
                </div>
                
                <!-- Submission Buttons hidden in form, handled by footer -->
                <button type="submit" id="hidden-submit" class="hidden"></button>
            </form>
            
            <div class="p-6 border-t border-gray-100 bg-gray-50/50 rounded-b-2xl flex justify-end gap-3">
                <button type="button" onclick="closeCompanyModal()" class="px-5 py-2.5 text-gray-600 font-medium hover:bg-gray-100 rounded-xl transition-colors">Cancel</button>
                <button type="button" onclick="document.getElementById('hidden-submit').click()" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-sm transition-colors flex items-center gap-2">
                    <i data-lucide="save" class="w-4 h-4"></i> Save Company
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
            <div class="relative bg-gradient-to-r from-indigo-700 to-indigo-900 rounded-t-2xl p-6 sm:p-8 text-white overflow-hidden shrink-0">
                <div class="absolute top-0 right-0 w-64 h-64 bg-white opacity-5 rounded-full -mt-20 -mr-20 blur-2xl"></div>
                
                <div class="absolute top-4 right-14 flex items-center gap-2 z-20">
                    <button type="button" id="profile-status-btn" class="px-3 py-1.5 rounded-lg text-xs font-bold border transition-colors shadow-sm bg-white/15 border-white/30 text-white hover:bg-white/25">
                        Mark Inactive
                    </button>
                </div>
                <button onclick="closeProfileModal()" class="absolute top-4 right-4 text-white/70 hover:text-white transition-colors p-2 hover:bg-white/10 rounded-full">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
                
                <div class="flex items-center gap-5 relative z-10">
                    <div class="w-16 h-16 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 flex items-center justify-center shadow-lg">
                        <i data-lucide="building-2" class="w-8 h-8 text-indigo-100"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-3 mb-1">
                            <h2 class="text-3xl font-extrabold tracking-tight" id="profile-name">...</h2>
                            <span id="profile-code" class="px-2.5 py-0.5 rounded-full text-xs font-bold tracking-wider bg-white/20 border border-white/30 text-white"></span>
                        </div>
                        <p class="text-indigo-100 font-medium" id="profile-tel">...</p>
                    </div>
                </div>
            </div>
            
            <!-- Body -->
            <div class="p-6 sm:p-8 overflow-y-auto bg-gray-50 flex-1 grid grid-cols-1 lg:grid-cols-3 gap-6 rounded-b-2xl">
                
                <!-- Left Column: Info & Reps -->
                <div class="space-y-6 lg:col-span-1">
                    
                    <!-- Basic Info -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4">Details & Notes</h4>
                        <div class="space-y-4">
                            <div>
                                <p class="text-gray-800 text-sm whitespace-pre-wrap" id="profile-description">-</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Medical Reps -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-5">
                        <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4 flex items-center justify-between">
                            Assigned Reps
                            <span id="profile-rep-count" class="bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded-full text-xs">0</span>
                        </h4>
                        <div id="profile-reps-list" class="space-y-3 max-h-48 overflow-y-auto pr-2">
                            <!-- Reps populated here -->
                        </div>
                    </div>
                    
                </div>
                
                <!-- Right Column: Stock History (GRNs) -->
                <div class="lg:col-span-2 flex flex-col h-full bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-5 border-b border-gray-100 flex justify-between items-center">
                        <h4 class="text-sm font-bold text-gray-800 flex items-center gap-2">
                            <i data-lucide="file-text" class="w-4 h-4 text-gray-500"></i> Recent GRNs
                        </h4>
                    </div>
                    <div class="flex-1 overflow-auto p-0">
                        <table class="w-full text-left text-sm whitespace-nowrap">
                            <thead class="bg-gray-50 sticky top-0 border-b border-gray-200">
                                <tr>
                                    <th class="px-4 py-3 font-semibold text-gray-600">Date</th>
                                    <th class="px-4 py-3 font-semibold text-gray-600">Invoice #</th>
                                    <th class="px-4 py-3 font-semibold text-gray-600 text-right">Total (Rs)</th>
                                    <th class="px-4 py-3 font-semibold text-gray-600 text-center">Payment Status</th>
                                </tr>
                            </thead>
                            <tbody id="profile-grn-history" class="divide-y divide-gray-100">
                                <!-- GRN history populated here -->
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
const canToggleCompanyStatus = <?php echo can_access('action:status_companies') ? 'true' : 'false'; ?>;
let tableData = [];

// Pagination & Filter State
let currentPage = 1;
let perPage = 25;
let currentSort = 'name';
let currentDir = 'asc';
let searchTimer = null;

document.addEventListener('DOMContentLoaded', () => {
    if (typeof ContextMenu !== 'undefined') {
        ContextMenu.attach('#companies-tbody tr', (row) => {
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
                    label: 'Edit Company',
                    icon: 'edit',
                    action: () => openEditModal(item)
                },
                ...(canToggleCompanyStatus ? [parseInt(item.status) === 0
                    ? {
                        label: 'Activate Company',
                        icon: 'check-circle',
                        action: () => toggleCompanyStatus(item.id, 1, item.name)
                    }
                    : {
                        label: 'Inactive Company',
                        icon: 'slash',
                        danger: true,
                        action: () => toggleCompanyStatus(item.id, 0, item.name)
                    }] : [])
            ];

            if (isAdmin) {
                items.push({ separator: true });
                items.push({
                    label: 'Delete Company',
                    icon: 'trash-2',
                    danger: true,
                    action: () => deleteCompany(item.id, item.name)
                });
            }
            return items;
        });
    }

    fetchTableData();

    document.getElementById('filter-search').addEventListener('input', (e) => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            currentPage = 1;
            fetchTableData();
        }, 400);
    });

    ['filter-sort', 'filter-status', 'per-page-select'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', () => {
                if (id === 'per-page-select') perPage = parseInt(el.value);
                if (id === 'filter-sort') {
                    currentSort = el.value;
                    if(currentSort === 'rep_count' || currentSort === 'grn_count' || currentSort === 'updated_at') {
                        currentDir = 'desc';
                    } else {
                        currentDir = 'asc';
                    }
                }
                currentPage = 1;
                fetchTableData();
            });
        }
    });
});

async function fetchTableData() {
    let basePath = window.location.pathname.includes('/pages/') ? '../../../' : '../';
    const tbody = document.getElementById('companies-tbody');
    tbody.innerHTML = '<tr><td colspan="6" class="text-center py-8 text-gray-500"><i data-lucide="loader-2" class="w-6 h-6 animate-spin mx-auto mb-2"></i> Loading data...</td></tr>';
    if (typeof lucide !== 'undefined') lucide.createIcons();

    const search = document.getElementById('filter-search').value;
    const statusEl = document.getElementById('filter-status');
    const status = statusEl ? statusEl.value : '1';
    
    const params = new URLSearchParams({
        page: currentPage,
        per_page: perPage,
        sort: currentSort,
        dir: currentDir,
        search: search,
        status: status
    });

    try {
        const res = await fetch(`${basePath}api/companies/list.php?${params.toString()}`);
        const json = await res.json();
        
        if (json.success) {
            tableData = json.data;
            renderTable(json.data);
            updatePagination(json);
        } else {
            tbody.innerHTML = `<tr><td colspan="6" class="text-center py-8 text-red-500">Error loading data</td></tr>`;
        }
    } catch (e) {
        console.error(e);
        tbody.innerHTML = `<tr><td colspan="6" class="text-center py-8 text-red-500">Network error</td></tr>`;
    }
}

function renderTable(data) {
    const tbody = document.getElementById('companies-tbody');
    if (data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-8 text-gray-500">No companies found.</td></tr>';
        return;
    }

    let html = '';
    data.forEach((item, index) => {
        const isInactive = parseInt(item.status) === 0;
        const statusBadge = isInactive
            ? `<span class="px-2.5 py-1 bg-rose-50 text-rose-700 rounded-full text-xs font-bold border border-rose-200">Inactive</span>`
            : `<span class="px-2.5 py-1 bg-green-50 text-green-700 rounded-full text-xs font-bold border border-green-200">Active</span>`;
        const rowClass = isInactive
            ? 'bg-rose-50/40 hover:bg-rose-50 transition-colors cursor-context-menu group'
            : 'hover:bg-indigo-50/50 transition-colors cursor-context-menu group';
        html += `
        <tr class="${rowClass}" data-index="${index}">
            <td class="px-6 py-4">
                <div class="flex items-center gap-3">
                    <div>
                        <div class="font-bold text-gray-900 group-hover:text-indigo-700 transition-colors">${item.name}</div>
                        <div class="text-xs text-gray-500"><span class="px-1.5 py-0.5 bg-gray-100 rounded text-gray-600 font-mono tracking-wider">${item.code}</span></div>
                    </div>
                </div>
            </td>
            <td class="px-6 py-4">
                ${item.tel ? `<a href="tel:${item.tel}" class="text-indigo-600 hover:text-indigo-800 text-sm flex items-center gap-1.5"><i data-lucide="phone" class="w-3.5 h-3.5"></i> ${item.tel}</a>` : '<span class="text-gray-400 text-sm">-</span>'}
            </td>
            <td class="px-6 py-4">
                <div class="text-gray-600 text-sm truncate max-w-[200px]" title="${item.description || ''}">${item.description || '-'}</div>
            </td>
            <td class="px-6 py-4">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">${item.rep_count}</span>
                    <span class="text-gray-500 text-xs truncate max-w-[120px]" title="${item.rep_names || ''}">${item.rep_names || ''}</span>
                </div>
            </td>
            <td class="px-6 py-4 text-center">
                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">${item.grn_count}</span>
            </td>
            <td class="px-6 py-4 text-center">
                ${statusBadge}
            </td>
        </tr>`;
    });
    
    tbody.innerHTML = html;
    if (typeof lucide !== 'undefined') lucide.createIcons();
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
    // Update sort dropdown to custom
    document.getElementById('filter-sort').value = currentSort;
    currentPage = 1;
    fetchTableData();
}

function clearFilters() {
    document.getElementById('filter-search').value = '';
    document.getElementById('filter-sort').value = 'name';
    currentSort = 'name';
    currentDir = 'asc';
    currentPage = 1;
    fetchTableData();
}

// Modals
function openAddModal() {
    try {
        const form = document.getElementById('company-form');
        if (form) form.reset();
        const compId = document.getElementById('company-id');
        if (compId) compId.value = '0';
        const title = document.getElementById('company-modal-title');
        if (title) title.textContent = 'Add Company';
        
        const modal = document.getElementById('company-modal');
        const bg = document.getElementById('company-modal-bg');
        const panel = document.getElementById('company-modal-panel');
        
        modal.classList.remove('hidden');
        // Force reflow
        void modal.offsetWidth;
        
        bg.classList.remove('opacity-0');
        panel.classList.remove('opacity-0', 'scale-95');
    } catch (err) {
        console.error("Error opening add modal:", err);
    }
}

function openEditModal(item) {
    try {
        const form = document.getElementById('company-form');
        if (form) form.reset();
        if (document.getElementById('company-id')) document.getElementById('company-id').value = item.id;
        if (document.getElementById('company-code')) document.getElementById('company-code').value = item.code || '';
        if (document.getElementById('company-name')) document.getElementById('company-name').value = item.name || '';
        if (document.getElementById('company-tel')) document.getElementById('company-tel').value = item.tel || '';
        if (document.getElementById('company-description')) document.getElementById('company-description').value = item.description || '';
        
        if (document.getElementById('company-modal-title')) document.getElementById('company-modal-title').textContent = 'Edit Company';
        
        const modal = document.getElementById('company-modal');
        const bg = document.getElementById('company-modal-bg');
        const panel = document.getElementById('company-modal-panel');
        
        modal.classList.remove('hidden');
        void modal.offsetWidth;
        
        bg.classList.remove('opacity-0');
        panel.classList.remove('opacity-0', 'scale-95');
    } catch (err) {
        console.error("Error opening edit modal:", err);
    }
}

function closeCompanyModal() {
    const bg = document.getElementById('company-modal-bg');
    const panel = document.getElementById('company-modal-panel');
    
    bg.classList.add('opacity-0');
    panel.classList.add('opacity-0', 'scale-95');
    
    setTimeout(() => {
        document.getElementById('company-modal').classList.add('hidden');
    }, 300);
}

async function handleCompanySubmit(e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    
    const id = formData.get('id');
    const endpoint = id === '0' ? 'create.php' : 'edit.php';
    
    // convert form data to json
    const object = {};
    formData.forEach((value, key) => { object[key] = value });
    
    let basePath = window.location.pathname.includes('/pages/') ? '../../../' : '../';
    
    try {
        const res = await fetch(`${basePath}api/companies/${endpoint}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(object)
        });
        const json = await res.json();
        if (json.success) {
            closeCompanyModal();
            fetchTableData();
        } else {
            alert(json.error || 'Failed to save company');
        }
    } catch (err) {
        console.error(err);
        alert('Network error');
    }
}

async function deleteCompany(id, name) {
    if (!confirm(`Are you sure you want to delete ${name}? This action cannot be undone.`)) return;
    
    let basePath = window.location.pathname.includes('/pages/') ? '../../../' : '../';
    
    try {
        const res = await fetch(`${basePath}api/companies/delete.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ id: id })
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
    document.getElementById('profile-name').textContent = 'Loading...';
    document.getElementById('profile-code').textContent = '...';
    document.getElementById('profile-tel').textContent = '...';
    document.getElementById('profile-description').textContent = '-';
    document.getElementById('profile-rep-count').textContent = '0';
    document.getElementById('profile-reps-list').innerHTML = '';
    document.getElementById('profile-grn-history').innerHTML = '<tr><td colspan="4" class="text-center py-8 text-gray-500"><i data-lucide="loader-2" class="w-6 h-6 animate-spin mx-auto mb-2"></i> Fetching details...</td></tr>';
    
    const modal = document.getElementById('profile-modal');
    const bg = document.getElementById('profile-modal-bg');
    const panel = document.getElementById('profile-modal-panel');
    
    modal.classList.remove('hidden');
    void modal.offsetWidth;
    bg.classList.remove('opacity-0');
    panel.classList.remove('opacity-0', 'scale-95');
    
    if (typeof lucide !== 'undefined') lucide.createIcons();
    
    let basePath = window.location.pathname.includes('/pages/') ? '../../../' : '../';
    
    try {
        const res = await fetch(`${basePath}api/companies/view.php?id=${id}`);
        const json = await res.json();
        
        if (json.success) {
            const comp = json.company;
            document.getElementById('profile-name').textContent = comp.name;
            document.getElementById('profile-code').textContent = comp.code;
            document.getElementById('profile-tel').textContent = comp.tel || 'No phone provided';
            document.getElementById('profile-description').textContent = comp.description || '-';

            const statusBtn = document.getElementById('profile-status-btn');
            if (statusBtn) {
                if (!canToggleCompanyStatus) {
                    statusBtn.classList.add('hidden');
                } else {
                    statusBtn.classList.remove('hidden');
                    const isInactive = parseInt(comp.status) === 0;
                    const targetStatus = isInactive ? 1 : 0;
                    statusBtn.textContent = isInactive ? 'Activate Company' : 'Inactive Company';
                    statusBtn.className = isInactive
                        ? 'px-3 py-1.5 rounded-lg text-xs font-bold border transition-colors shadow-sm bg-emerald-500 border-emerald-400 text-white hover:bg-emerald-600'
                        : 'px-3 py-1.5 rounded-lg text-xs font-bold border transition-colors shadow-sm bg-rose-500/80 border-rose-400 text-white hover:bg-rose-600';
                    statusBtn.onclick = () => toggleCompanyStatus(comp.id, targetStatus, comp.name, true);
                }
            }
            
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
                        ${r.tel ? `<a href="tel:${r.tel}" class="text-indigo-600 hover:text-indigo-800 p-1 bg-indigo-50 rounded-md"><i data-lucide="phone" class="w-4 h-4"></i></a>` : ''}
                    </div>`;
                });
            } else {
                repsHtml = '<p class="text-sm text-gray-500 italic">No medical reps assigned.</p>';
            }
            document.getElementById('profile-reps-list').innerHTML = repsHtml;
            
            let grnHtml = '';
            if (json.recent_grns && json.recent_grns.length > 0) {
                json.recent_grns.forEach(g => {
                    const dateAdded = new Date(g.created_at).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
                    
                    let statusClass = "text-gray-900 bg-gray-100";
                    let statusText = g.payment_status;
                    if (g.payment_status === 'paid') {
                        statusClass = "text-green-700 bg-green-100 border-green-200";
                        statusText = "Paid";
                    } else if (g.payment_status === 'pending') {
                        statusClass = "text-yellow-700 bg-yellow-100 border-yellow-200";
                        statusText = "Pending";
                    }
                    
                    grnHtml += `
                    <tr class="hover:bg-indigo-50/50 transition-colors">
                        <td class="px-4 py-3 text-gray-600">${dateAdded}</td>
                        <td class="px-4 py-3 font-medium text-gray-800">${g.inv_number || '-'}</td>
                        <td class="px-4 py-3 text-right font-bold text-gray-900">${g.total > 0 ? parseFloat(g.total).toFixed(2) : '-'}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded text-xs font-bold border ${statusClass}">${statusText}</span>
                        </td>
                    </tr>`;
                });
            } else {
                grnHtml = '<tr><td colspan="4" class="text-center py-8 text-gray-500">No recent GRNs found.</td></tr>';
            }
            document.getElementById('profile-grn-history').innerHTML = grnHtml;
            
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

async function toggleCompanyStatus(id, targetStatus, name, refreshModal = false) {
    const label = targetStatus === 1 ? 'activate' : 'mark as inactive';
    if (!confirm(`Are you sure you want to ${label} "${name || 'this company'}"?`)) return;

    let basePath = window.location.pathname.includes('/pages/') ? '../../../' : '../';
    try {
        const res = await fetch(`${basePath}api/companies/status.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: parseInt(id), status: targetStatus })
        });
        const json = await res.json();
        if (!json.success) {
            alert(json.error || 'Failed to update company status.');
            return;
        }
        fetchTableData();
        if (refreshModal) openProfileModal(id);
    } catch (e) {
        alert('Network error while updating company status.');
    }
}

function closeProfileModal() {
    const bg = document.getElementById('profile-modal-bg');
    const panel = document.getElementById('profile-modal-panel');
    
    bg.classList.add('opacity-0');
    panel.classList.add('opacity-0', 'scale-95');
    
    setTimeout(() => {
        document.getElementById('profile-modal').classList.add('hidden');
    }, 300);
}
</script>
