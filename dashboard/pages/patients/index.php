<?php
// pages/patients/index.php - Patients Directory
$pageTitle = "Patients Directory";
$isAdmin = (isset($userRole) && strtolower($userRole) === 'admin');
?>

<div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h2 class="text-2xl font-extrabold text-gray-900">Patients Directory</h2>
        <p class="text-gray-500 text-sm mt-1">Manage registered patients and their medical history. Right-click any row for quick actions.</p>
    </div>
    <div>
        <button onclick="openPatientModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium shadow-sm flex items-center gap-2 transition-colors">
            <i data-lucide="plus" class="w-4 h-4"></i> Add Patient
        </button>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Search</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input type="text" id="filter-search" class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500" placeholder="Name, Phone, DOB, NFC...">
            </div>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Gender</label>
            <select id="filter-gender" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500">
                <option value="all">All Genders</option>
                <option value="0">Male</option>
                <option value="1">Female</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Status</label>
            <select id="filter-status" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500">
                <option value="1" selected>Active Only</option>
                <option value="0">Inactive Only</option>
                <option value="all">All Patients</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">Has Visits</label>
            <select id="filter-visits" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500">
                <option value="all">All</option>
                <option value="yes">Yes</option>
                <option value="no">No</option>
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
                    <th class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors" onclick="toggleSort('name')">Patient <i data-lucide="arrow-up-down" class="w-3 h-3 inline-block ml-1"></i></th>
                    <th class="px-6 py-4">NFC Card</th>
                    <th class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors" onclick="toggleSort('dob')">DOB / Age <i data-lucide="arrow-up-down" class="w-3 h-3 inline-block ml-1"></i></th>
                    <th class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors" onclick="toggleSort('tel')">Contact <i data-lucide="arrow-up-down" class="w-3 h-3 inline-block ml-1"></i></th>
                    <th class="px-6 py-4 cursor-pointer hover:bg-gray-100 transition-colors" onclick="toggleSort('created_at')">Registered <i data-lucide="arrow-up-down" class="w-3 h-3 inline-block ml-1"></i></th>
                    <?php if ($isAdmin): ?>
                    <th class="px-6 py-4 text-right">Outstanding</th>
                    <?php endif; ?>
                    <th class="px-6 py-4 text-center">Status</th>
                </tr>
            </thead>
            <tbody id="patients-tbody" class="divide-y divide-gray-100">
                <!-- Rows populated by JS -->
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <div class="p-4 border-t border-gray-100 flex items-center justify-between bg-gray-50">
        <div class="text-sm text-gray-500">
            Showing <span id="page-start" class="font-bold text-gray-900">0</span> to <span id="page-end" class="font-bold text-gray-900">0</span> of <span id="total-records" class="font-bold text-gray-900">0</span> entries
        </div>
        <div class="flex gap-2">
            <button onclick="prevPage()" id="btn-prev" class="px-3 py-1 bg-white border border-gray-300 rounded text-sm text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">Previous</button>
            <button onclick="nextPage()" id="btn-next" class="px-3 py-1 bg-white border border-gray-300 rounded text-sm text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">Next</button>
        </div>
    </div>
</div>

<!-- Patient Profile Full-Screen Modal Dialog -->
<div id="profile-modal" class="fixed inset-0 z-[9999] hidden overflow-hidden" aria-labelledby="profile-modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" aria-hidden="true" onclick="closeProfileModal()"></div>
    <div class="relative z-10 flex flex-col w-screen h-screen bg-white overflow-hidden">
            <!-- Modal Header -->
            <div class="px-6 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white flex items-center justify-between shadow-md shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white font-bold text-lg border border-white/30" id="panel-avatar">P</div>
                    <div>
                        <h3 class="text-lg font-bold leading-6 text-white" id="panel-name">Patient Profile</h3>
                        <p class="text-xs text-blue-100" id="panel-id">Patient ID: #0</p>
                    </div>
                </div>
                <button type="button" class="text-blue-100 hover:text-white p-1 rounded-lg hover:bg-white/10 transition-colors focus:outline-none" onclick="closeProfileModal()">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Modal Content (Full-screen scrollable area) -->
            <div class="p-6 space-y-4 flex-1 overflow-y-auto bg-gray-50/40">
                <!-- Loading State -->
                <div id="slide-over-loading" class="flex justify-center items-center py-12">
                    <i data-lucide="loader-2" class="w-8 h-8 animate-spin text-blue-600"></i>
                </div>

                <!-- Body State -->
                <div id="slide-over-body" class="hidden space-y-4">
                    <!-- Stat Chips & Balance (Top Bar) -->
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-2 border-b border-gray-100">
                        <div class="flex items-center gap-2">
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-100 flex items-center gap-1.5" id="panel-visit-count">
                                <i data-lucide="activity" class="w-3.5 h-3.5"></i> 0 Visits
                            </span>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200 flex items-center gap-1.5" id="panel-last-visit">
                                <i data-lucide="clock" class="w-3.5 h-3.5"></i> Last: Never
                            </span>
                        </div>
                        <?php if ($isAdmin): ?>
                        <div class="flex items-center gap-2 px-3 py-1 bg-red-50 text-red-700 rounded-full border border-red-100 text-xs font-bold">
                            <span>Balance:</span>
                            <span id="panel-balance">RS 0.00</span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Details Grid -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-gray-50/80 p-3 rounded-xl border border-gray-100 text-xs">
                        <div>
                            <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Date of Birth</p>
                            <p class="font-semibold text-gray-900 mt-0.5" id="panel-dob">-</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Gender</p>
                            <p class="font-semibold text-gray-900 mt-0.5" id="panel-gender">-</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Contact</p>
                            <p class="font-semibold text-gray-900 mt-0.5" id="panel-tel">-</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">NFC Card</p>
                            <p class="font-semibold text-gray-900 mt-0.5" id="panel-nfc">-</p>
                        </div>
                    </div>

                    <!-- Allergies & Medical Conditions (Compact 2-col) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="bg-red-50/40 p-2.5 rounded-xl border border-red-100">
                            <p class="text-[11px] font-bold text-red-600 uppercase tracking-wider mb-1.5 flex items-center gap-1">
                                ⚠️ Allergies
                            </p>
                            <div class="flex flex-wrap gap-1" id="panel-allergies"></div>
                        </div>
                        <div class="bg-amber-50/40 p-2.5 rounded-xl border border-amber-100">
                            <p class="text-[11px] font-bold text-amber-600 uppercase tracking-wider mb-1.5 flex items-center gap-1">
                                📋 Medical History
                            </p>
                            <div class="flex flex-wrap gap-1" id="panel-conditions"></div>
                        </div>
                    </div>

                    <!-- Visit History Section with Dedicated Scrollable Table -->
                    <div class="border-t border-gray-100 pt-3 space-y-2">
                        <div class="flex items-center justify-between">
                            <h4 class="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                <i data-lucide="history" class="w-4 h-4 text-blue-600"></i> Visit History
                            </h4>
                            <div class="flex items-center gap-2">
                                <label for="profile-session-per-page" class="text-xs text-gray-500 font-medium">Show:</label>
                                <select id="profile-session-per-page" onchange="changeProfileSessionsPerPage(this.value)" class="text-xs border border-gray-300 rounded-md px-2 py-1 bg-white text-gray-700 focus:ring-blue-500 focus:border-blue-500 outline-none">
                                    <option value="5" selected>5 rows</option>
                                    <option value="10">10 rows</option>
                                    <option value="20">20 rows</option>
                                </select>
                            </div>
                        </div>

                        <!-- Dedicated Scrollable Table Container -->
                        <div class="border border-gray-200 rounded-xl overflow-hidden bg-white shadow-sm">
                            <div class="overflow-x-auto overflow-y-auto max-h-[calc(100vh-380px)] min-h-[220px]">
                                <table class="w-full text-left text-xs whitespace-nowrap">
                                    <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 font-bold uppercase text-[10px] tracking-wider select-none sticky top-0 z-10 shadow-sm">
                                        <tr>
                                            <th class="px-4 py-2.5 bg-gray-50">Date & Time</th>
                                            <th class="px-4 py-2.5 bg-gray-50 text-center">DR </th>
                                            <th class="px-4 py-2.5 bg-gray-50 text-center">CN </th>
                                            <th class="px-4 py-2.5 bg-gray-50 text-center">PN </th>
                                            <th class="px-4 py-2.5 bg-gray-50">Reason</th>
                                            <th class="px-4 py-2.5 bg-gray-50 text-right">JD</th>
                                            <th class="px-4 py-2.5 bg-gray-50 text-right">JMC</th>
                                            <th class="px-4 py-2.5 bg-gray-50 text-right">NP</th>
                                            <th class="px-4 py-2.5 bg-gray-50 text-center">Billing Status</th>
                                            <th class="px-4 py-2.5 bg-gray-50 text-right">Total Bill</th>
                                        </tr>
                                    </thead>
                                    <tbody id="panel-sessions-tbody" class="divide-y divide-gray-100">
                                        <!-- Populated by JS -->
                                    </tbody>
                                </table>
                            </div>

                            <!-- Table Pagination Footer -->
                            <div class="px-4 py-2 bg-gray-50 border-t border-gray-200 flex items-center justify-between text-xs text-gray-600">
                                <div>
                                    Showing <span id="session-page-start" class="font-bold text-gray-900">0</span> to <span id="session-page-end" class="font-bold text-gray-900">0</span> of <span id="session-total-records" class="font-bold text-gray-900">0</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <button onclick="prevProfileSessionsPage()" id="btn-session-prev" class="px-2.5 py-1 bg-white border border-gray-300 rounded text-xs text-gray-700 hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed">
                                        Prev
                                    </button>
                                    <button onclick="nextProfileSessionsPage()" id="btn-session-next" class="px-2.5 py-1 bg-white border border-gray-300 rounded text-xs text-gray-700 hover:bg-gray-50 disabled:opacity-40 disabled:cursor-not-allowed">
                                        Next
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-3 bg-gray-50 border-t border-gray-200 flex justify-between items-center shrink-0">
                <div class="flex items-center gap-2">
                    <button type="button" onclick="if(state.currentPatientId) editPatient(state.currentPatientId)" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                        <i data-lucide="edit-3" class="w-3.5 h-3.5 text-gray-500"></i> Edit Details
                    </button>
                    <button type="button" id="profile-status-btn" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors shadow-sm">
                        <i data-lucide="user-x" class="w-3.5 h-3.5"></i> <span>Mark Inactive</span>
                    </button>
                </div>
                <button type="button" onclick="closeProfileModal()" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg text-xs font-bold transition-colors">
                    Close
                </button>
            </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="patient-modal" class="fixed inset-0 z-[60] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closePatientModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
            <form id="patient-form" onsubmit="savePatient(event)">
                <input type="hidden" id="form-id" name="id" value="0">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="flex justify-between items-center mb-5">
                        <h3 class="text-lg leading-6 font-bold text-gray-900" id="modal-title">Add Patient</h3>
                        <button type="button" class="text-gray-400 hover:text-gray-500" onclick="closePatientModal()"><i data-lucide="x" class="w-5 h-5"></i></button>
                    </div>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                            <input type="text" id="form-name" required style="text-transform: uppercase;" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Date of Birth *</label>
                                <input type="date" id="form-dob" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Gender *</label>
                                <select id="form-gender" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Select...</option>
                                    <option value="1">Male</option>
                                    <option value="2">Female</option>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Telephone *</label>
                                <input type="text" id="form-tel" required class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">NFC Card #</label>
                                <input type="text" id="form-nfc" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Allergies</label>
                            <select id="form-allergies" multiple class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 h-24 text-sm"></select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Medical Conditions</label>
                            <select id="form-conditions" multiple class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 h-24 text-sm"></select>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse rounded-b-lg">
                    <button type="submit" id="btn-save" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm">Save</button>
                    <button type="button" onclick="closePatientModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const isAdmin = <?php echo $isAdmin ? 'true' : 'false'; ?>;
const canTogglePatientStatus = <?php echo can_access('action:status_patients') ? 'true' : 'false'; ?>;

// State
let state = {
    page: 1,
    per_page: 20,
    search: '',
    gender: 'all',
    status: '1',
    has_visits: 'all',
    sort: 'created_at',
    dir: 'desc',
    currentPatientId: null,
    sessionPage: 1
};

// Helpers
function calculateAge(dob) {
    if (!dob) return 0;
    const diff = Date.now() - new Date(dob).getTime();
    const ageDate = new Date(diff); 
    return Math.abs(ageDate.getUTCFullYear() - 1970);
}

function formatDOB(dobStr) {
    if (!dobStr) return '-';
    // Format strictly as YYYY-MM-DD
    return dobStr.substring(0, 10);
}

function formatDate(dateStr) {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('en-GB'); // dd/mm/yyyy
}

function formatDateTime(dateStr) {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    const date = d.toLocaleDateString('en-GB'); // dd/mm/yyyy
    const time = d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
    return `<div class="font-medium text-gray-900">${date}</div><div class="text-[10px] text-gray-400 font-normal">${time}</div>`;
}

function formatCurrency(amount) {
    return 'RS ' + parseFloat(amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

let profileSessionState = {
    page: 1,
    per_page: 5,
    total: 0
};

// Initial Load
document.addEventListener('DOMContentLoaded', () => {
    loadLookupData();
    loadPatients();
    
    // Debounce search
    let timeout = null;
    document.getElementById('filter-search').addEventListener('input', (e) => {
        clearTimeout(timeout);
        timeout = setTimeout(() => {
            state.search = e.target.value;
            state.page = 1;
            loadPatients();
        }, 400);
    });

    // Status filter listener
    const statusFilterEl = document.getElementById('filter-status');
    if (statusFilterEl) {
        statusFilterEl.addEventListener('change', (e) => {
            state.status = e.target.value;
            state.page = 1;
            loadPatients();
        });
    }

    // Event listeners for dropdown filters
    ['gender', 'visits'].forEach(id => {
        document.getElementById('filter-' + id).addEventListener('change', (e) => {
            state[id === 'visits' ? 'has_visits' : id] = e.target.value;
            state.page = 1;
            loadPatients();
        });
    });

    // Global right-click ContextMenu attachment for patient table rows
    ContextMenu.attach('#patients-tbody tr', (tr) => {
        const id = tr.dataset.id;
        if (!id) return [];
        const isInactive = tr.dataset.status === '0';
        const items = [
            { label: 'View Profile', icon: 'eye', action: () => viewPatient(id) },
            { label: 'Edit Patient', icon: 'edit', action: () => editPatient(id) }
        ];
        if (canTogglePatientStatus) {
            items.push(
                isInactive
                    ? { label: 'Activate Patient', icon: 'user-check', action: () => togglePatientStatus(id, 1, tr.dataset.name) }
                    : { label: 'Mark Inactive', icon: 'user-x', action: () => togglePatientStatus(id, 0, tr.dataset.name) }
            );
        }
        if (isAdmin) {
            items.push({ label: 'Delete Patient', icon: 'trash-2', danger: true, action: () => deletePatient(id) });
        }
        return items;
    });

    // Double click on row opens view profile drawer
    document.addEventListener('dblclick', (e) => {
        const tr = e.target.closest('#patients-tbody tr');
        if (tr && tr.dataset.id) {
            viewPatient(tr.dataset.id);
        }
    });
});

function toggleSort(col) {
    if (state.sort === col) {
        state.dir = state.dir === 'asc' ? 'desc' : 'asc';
    } else {
        state.sort = col;
        state.dir = 'asc';
    }
    loadPatients();
}

function clearFilters() {
    document.getElementById('filter-search').value = '';
    document.getElementById('filter-gender').value = 'all';
    document.getElementById('filter-visits').value = 'all';
    const statusEl = document.getElementById('filter-status');
    if (statusEl) statusEl.value = '1';
    
    state = { ...state, search: '', gender: 'all', status: '1', dob: '', has_visits: 'all', page: 1 };
    loadPatients();
}

function getApiBaseUrl() {
    return window.location.pathname.includes('/pages/') ? '../../../api/' : '../api/';
}

function loadPatients() {
    const tbody = document.getElementById('patients-tbody');
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-10"><i data-lucide="loader-2" class="w-8 h-8 animate-spin mx-auto text-blue-500"></i></td></tr>';
    if(typeof lucide !== 'undefined') lucide.createIcons();
    
    const params = new URLSearchParams({
        page: state.page,
        per_page: state.per_page,
        search: state.search,
        gender: state.gender,
        status: state.status,
        has_visits: state.has_visits,
        sort: state.sort,
        dir: state.dir
    });

    fetch(getApiBaseUrl() + `patient/list.php?${params.toString()}`)
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                renderTable(res.data, res.total);
            }
        });
}

function renderTable(data, total) {
    const tbody = document.getElementById('patients-tbody');
    let html = '';
    const colCount = isAdmin ? 7 : 6;
    
    if (data.length === 0) {
        html = `<tr><td colspan="${colCount}" class="text-center py-8 text-gray-500">No patients found.</td></tr>`;
    } else {
        data.forEach(p => {
            const isDeleted = isAdmin && parseInt(p.status) === 0;
            const rowClass = isDeleted ? 'bg-red-50/80 hover:bg-red-100/80' : 'hover:bg-blue-50/70';
            html += `
                <tr class="${rowClass} transition-colors cursor-pointer" data-id="${p.id}" data-status="${p.status}" data-name="${(p.name || '').toUpperCase().replace(/"/g, '&quot;')}">
                    <td class="px-6 py-4">
                        <div class="font-bold uppercase ${isDeleted ? 'text-red-800' : 'text-gray-900'}">${(p.name || '').toUpperCase()} ${isDeleted ? '<span class="ml-1.5 px-1.5 py-0.5 text-[10px] font-bold bg-red-100 text-red-700 border border-red-200 rounded">Deleted</span>' : ''}</div>
                        ${p.allergies ? `<div class="text-[10px] text-red-500 bg-red-50 px-1.5 py-0.5 rounded truncate max-w-[160px] inline-block mt-0.5 border border-red-100" title="${p.allergies}">⚠️ ${p.allergies}</div>` : ''}
                    </td>
                     <td class="px-6 py-4">
                        ${p.loyalty_card_number ? `<span class="px-2.5 py-1 inline-flex text-xs leading-4 font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/60">${p.loyalty_card_number}</span>` : '<span class="text-gray-400">-</span>'}
                    </td>
                    <td class="px-6 py-4 font-mono text-xs text-gray-700">${formatDOB(p.dob)} <span class="font-sans text-gray-400">(${calculateAge(p.dob)}y)</span></td>
                    <td class="px-6 py-4 font-medium text-gray-700">${p.tel}</td>
                    <td class="px-6 py-4 text-gray-500">${formatDate(p.created_at)}</td>
                    ${isAdmin ? `<td class="px-6 py-4 text-right font-medium ${p.net_outstanding > 0 ? 'text-red-600' : 'text-gray-900'}">${formatCurrency(p.net_outstanding)}</td>` : ''}
                    <td class="px-6 py-4 text-center">
                        ${parseInt(p.status) === 0
                            ? '<span class="px-2.5 py-1 bg-rose-50 text-rose-700 rounded-full text-xs font-bold border border-rose-200">Inactive</span>'
                            : '<span class="px-2.5 py-1 bg-green-50 text-green-700 rounded-full text-xs font-bold border border-green-200">Active</span>'}
                    </td>
                </tr>
            `;
        });
    }
    tbody.innerHTML = html;
    if(typeof lucide !== 'undefined') lucide.createIcons();

    // Update pagination
    document.getElementById('total-records').innerText = total;
    document.getElementById('page-start').innerText = total === 0 ? 0 : (state.page - 1) * state.per_page + 1;
    document.getElementById('page-end').innerText = Math.min(state.page * state.per_page, total);
    
    document.getElementById('btn-prev').disabled = state.page === 1;
    document.getElementById('btn-next').disabled = state.page * state.per_page >= total;
}

function updateLoyaltyCardStatus(cardUid, status) {
    fetch(getApiBaseUrl() + 'loyalty/status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ card_uid: cardUid, status: status })
    })
        .then(r => r.json())
        .then(res => {
            if (!res.success) {
                alert(res.error || 'Failed to update loyalty card status.');
                return;
            }
        })
        .catch(() => alert('Network error while updating loyalty card status.'));
}

function togglePatientStatus(id, targetStatus, name, refreshModal = false) {
    const label = targetStatus === 1 ? 'activate' : 'mark as inactive';
    const note = targetStatus === 0 ? '\nThey will not appear in the registration screen until activated again.' : '';
    if (!confirm(`Are you sure you want to ${label} "${name || 'this patient'}"?${note}`)) return;

    fetch(getApiBaseUrl() + 'patient/status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: parseInt(id), status: targetStatus })
    })
        .then(r => r.json())
        .then(res => {
            if (!res.success) {
                alert(res.error || 'Failed to update patient status.');
                return;
            }
            loadPatients();
            if (refreshModal) viewPatient(id);
        })
        .catch(() => alert('Network error while updating patient status.'));
}

function prevPage() {
    if (state.page > 1) {
        state.page--;
        loadPatients();
    }
}

function nextPage() {
    state.page++;
    loadPatients();
}

// Profile Modal logic (View Profile)
function viewPatient(id) {
    document.getElementById('profile-modal').classList.remove('hidden');
    document.getElementById('slide-over-loading').classList.remove('hidden');
    document.getElementById('slide-over-body').classList.add('hidden');
    
    state.currentPatientId = id;
    profileSessionState.page = 1;
    const perPageSelect = document.getElementById('profile-session-per-page');
    profileSessionState.per_page = perPageSelect ? parseInt(perPageSelect.value) || 5 : 5;

    fetch(getApiBaseUrl() + `patient/view.php?id=${id}&page=1&per_page=${profileSessionState.per_page}`)
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                const p = res.patient;
                document.getElementById('panel-name').innerText = (p.name || '').toUpperCase();
                document.getElementById('panel-id').innerText = 'Patient ID: #' + p.id;
                document.getElementById('panel-avatar').innerText = p.name ? p.name.charAt(0).toUpperCase() : 'P';
                document.getElementById('panel-dob').innerText = formatDOB(p.dob) + ` (${calculateAge(p.dob)} yrs)`;
                document.getElementById('panel-gender').innerText = p.gender == 0 ? 'Male' : (p.gender == 1 ? 'Female' : 'Unknown');
                document.getElementById('panel-tel').innerText = p.tel || '-';
                    const nfcEl = document.getElementById('panel-nfc');
                    if (p.loyalty_card_number && canTogglePatientStatus) {
                        const cardSt = (p.loyalty_card_status || 'active').toLowerCase();
                        nfcEl.innerHTML = `<div class="flex items-center gap-1.5 flex-wrap">
                            <span>${p.loyalty_card_number}</span>
                            <select onchange="updateLoyaltyCardStatus('${p.loyalty_card_number.replace(/'/g, "\\'")}', this.value)" class="text-[11px] font-bold rounded px-1.5 py-0.5 border border-gray-300 bg-white">
                                <option value="active" ${cardSt === 'active' ? 'selected' : ''}>Active</option>
                                <option value="inactive" ${cardSt === 'inactive' ? 'selected' : ''}>Inactive</option>
                                <option value="lost" ${cardSt === 'lost' ? 'selected' : ''}>Lost</option>
                            </select>
                        </div>`;
                    } else {
                        nfcEl.innerText = p.loyalty_card_number || 'N/A';
                    }
                
                // Visit count & last visit chips
                const visitCount = (p.visit_count !== undefined && p.visit_count !== null) ? parseInt(p.visit_count) : (res.total_sessions || 0);
                const lastVisit = p.last_visit || (res.sessions && res.sessions.length > 0 ? res.sessions[0].created_at : null);
                document.getElementById('panel-visit-count').innerHTML = `<i data-lucide="activity" class="w-3.5 h-3.5"></i> ${visitCount} ${visitCount === 1 ? 'Visit' : 'Visits'}`;
                document.getElementById('panel-last-visit').innerHTML = `<i data-lucide="clock" class="w-3.5 h-3.5"></i> ${lastVisit ? `Last: ${formatDate(lastVisit)}` : 'Last: Never'}`;
                
                if(isAdmin && document.getElementById('panel-balance')) {
                    document.getElementById('panel-balance').innerText = formatCurrency(p.net_outstanding);
                }
                
                const renderTags = (arr, emptyMsg, colorClass) => {
                    if (!arr || arr.length === 0) return `<span class="text-xs text-gray-400 italic">${emptyMsg}</span>`;
                    return arr.map(i => `<span class="px-2 py-0.5 bg-${colorClass}-50 text-${colorClass}-700 text-xs rounded-full border border-${colorClass}-200 font-medium">${i.name}</span>`).join('');
                };
                
                document.getElementById('panel-allergies').innerHTML = renderTags(p.allergies, 'No known allergies', 'red');
                document.getElementById('panel-conditions').innerHTML = renderTags(p.conditions, 'No medical history noted', 'amber');
                
                const statusBtn = document.getElementById('profile-status-btn');
                if (statusBtn) {
                    if (!canTogglePatientStatus) {
                        statusBtn.classList.add('hidden');
                    } else {
                        statusBtn.classList.remove('hidden');
                        const isInactive = parseInt(p.status) === 0;
                        const targetStatus = isInactive ? 1 : 0;
                        statusBtn.className = isInactive
                            ? 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100 transition-colors shadow-sm'
                            : 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border bg-amber-50 border-amber-200 text-amber-700 hover:bg-amber-100 transition-colors shadow-sm';
                        statusBtn.innerHTML = isInactive
                            ? '<i data-lucide="user-check" class="w-3.5 h-3.5"></i> <span>Activate Patient</span>'
                            : '<i data-lucide="user-x" class="w-3.5 h-3.5"></i> <span>Mark Inactive</span>';
                        statusBtn.onclick = () => togglePatientStatus(p.id, targetStatus, p.name, true);
                    }
                }

                renderProfileSessionsTable(res);
                
                document.getElementById('slide-over-loading').classList.add('hidden');
                document.getElementById('slide-over-body').classList.remove('hidden');
                if(typeof lucide !== 'undefined') lucide.createIcons();
            }
        });
}

function closeProfileModal() {
    document.getElementById('profile-modal').classList.add('hidden');
}

function closeSlideOver() {
    closeProfileModal();
}

function loadProfileSessions() {
    const tbody = document.getElementById('panel-sessions-tbody');
    tbody.innerHTML = `<tr><td colspan="10" class="text-center py-6 text-gray-400"><i data-lucide="loader-2" class="w-5 h-5 animate-spin mx-auto text-blue-500"></i></td></tr>`;
    if (typeof lucide !== 'undefined') lucide.createIcons();

    fetch(getApiBaseUrl() + `patient/view.php?id=${state.currentPatientId}&sessions=all&page=${profileSessionState.page}&per_page=${profileSessionState.per_page}`)
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                renderProfileSessionsTable(res);
            }
        });
}

function renderProfileSessionsTable(res) {
    const sessions = res.sessions || [];
    const total = typeof res.total_sessions !== 'undefined' ? res.total_sessions : (res.patient?.visit_count || sessions.length);
    profileSessionState.total = total;
    
    const tbody = document.getElementById('panel-sessions-tbody');
    let html = '';
    
    if (sessions.length === 0) {
        html = `<tr><td colspan="10" class="text-center py-6 text-gray-400 italic">No visit history found.</td></tr>`;
    } else {
        sessions.forEach(s => {
            const drCode = s.doctor_code || '-';
            const cnCode = s.cashier_nurse_code || '-';
            const pnCode = s.pharmacy_nurse_code || '-';
            const printStatus = s.print_status_id !== null && s.print_status_id !== undefined ? parseInt(s.print_status_id) : null;
            let billingBadge = `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-600 border border-gray-200">-</span>`;
            if (printStatus === 2) {
                billingBadge = `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Quotation</span>`;
            } else if (s.cashier_id || printStatus === 1 || printStatus === 3) {
                billingBadge = `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Paid</span>`;
            }
            html += `
            <tr class="hover:bg-blue-50/40 transition-colors">
                <td class="px-4 py-2">${formatDateTime(s.created_at)}</td>
                <td class="px-4 py-2 text-center font-bold text-indigo-700">${drCode}</td>
                <td class="px-4 py-2 text-center font-bold text-sky-700">${cnCode}</td>
                <td class="px-4 py-2 text-center font-bold text-emerald-700">${pnCode}</td>
                <td class="px-4 py-2 text-gray-600 max-w-[220px] truncate" title="${s.medical_problem || ''}">
                    ${s.medical_problem || '-'}
                    ${s.remarks ? `<div class="text-[10px] text-gray-400 italic truncate" title="${s.remarks}">"${s.remarks}"</div>` : ''}
                </td>
                <td class="px-4 py-2 text-right font-mono text-blue-700">${formatCurrency(s.jd)}</td>
                <td class="px-4 py-2 text-right font-mono text-emerald-700">${formatCurrency(s.jmc)}</td>
                <td class="px-4 py-2 text-right font-mono ${parseFloat(s.np || 0) > 0 ? 'text-rose-600 font-bold' : 'text-gray-500'}">${formatCurrency(s.np)}</td>
                <td class="px-4 py-2 text-center">${billingBadge}</td>
                <td class="px-4 py-2 text-right font-medium text-gray-900">
                    ${formatCurrency(s.total_charge)}
                </td>
            </tr>`;
        });
    }
    tbody.innerHTML = html;
    
    // Update pagination indicators
    document.getElementById('session-total-records').innerText = total;
    const start = total === 0 ? 0 : (profileSessionState.page - 1) * profileSessionState.per_page + 1;
    const end = Math.min(profileSessionState.page * profileSessionState.per_page, total);
    document.getElementById('session-page-start').innerText = start;
    document.getElementById('session-page-end').innerText = end;
    
    document.getElementById('btn-session-prev').disabled = profileSessionState.page <= 1;
    document.getElementById('btn-session-next').disabled = profileSessionState.page * profileSessionState.per_page >= total;
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

function changeProfileSessionsPerPage(perPage) {
    profileSessionState.per_page = parseInt(perPage) || 5;
    profileSessionState.page = 1;
    loadProfileSessions();
}

function prevProfileSessionsPage() {
    if (profileSessionState.page > 1) {
        profileSessionState.page--;
        loadProfileSessions();
    }
}

function nextProfileSessionsPage() {
    if (profileSessionState.page * profileSessionState.per_page < profileSessionState.total) {
        profileSessionState.page++;
        loadProfileSessions();
    }
}

// Modal logic (Create/Edit)
function loadLookupData() {
    fetch(getApiBaseUrl() + 'patient/lookup.php?type=allergies')
        .then(r => r.json()).then(r => {
            let html = '';
            r.data.forEach(a => html += `<option value="${a.id}">${a.name}</option>`);
            document.getElementById('form-allergies').innerHTML = html;
        });
    fetch(getApiBaseUrl() + 'patient/lookup.php?type=conditions')
        .then(r => r.json()).then(r => {
            let html = '';
            r.data.forEach(c => html += `<option value="${c.id}">${c.name}</option>`);
            document.getElementById('form-conditions').innerHTML = html;
        });
}

function openPatientModal() {
    document.getElementById('patient-form').reset();
    document.getElementById('form-id').value = 0;
    document.getElementById('modal-title').innerText = 'Add Patient';
    
    // Clear multi-selects manually just in case
    Array.from(document.getElementById('form-allergies').options).forEach(o => o.selected = false);
    Array.from(document.getElementById('form-conditions').options).forEach(o => o.selected = false);
    
    document.getElementById('patient-modal').classList.remove('hidden');
}

function closePatientModal() {
    document.getElementById('patient-modal').classList.add('hidden');
}

function editPatient(id) {
    closeProfileModal();
    openPatientModal();
    document.getElementById('modal-title').innerText = 'Edit Patient';
    document.getElementById('form-id').value = id;
    
    fetch(getApiBaseUrl() + `patient/view.php?id=${id}`)
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                const p = res.patient;
                document.getElementById('form-name').value = (p.name || '').toUpperCase();
                document.getElementById('form-dob').value = p.dob;
                document.getElementById('form-gender').value = p.gender;
                document.getElementById('form-tel').value = p.tel;
                document.getElementById('form-nfc').value = p.loyalty_card_number;
                
                const algSelect = document.getElementById('form-allergies');
                const pAlgIds = (p.allergies || []).map(a => a.id.toString());
                Array.from(algSelect.options).forEach(o => o.selected = pAlgIds.includes(o.value));
                
                const conSelect = document.getElementById('form-conditions');
                const pConIds = (p.conditions || []).map(c => c.id.toString());
                Array.from(conSelect.options).forEach(o => o.selected = pConIds.includes(o.value));
            }
        });
}

function savePatient(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-save');
    btn.disabled = true;
    btn.innerText = 'Saving...';
    
    const id = parseInt(document.getElementById('form-id').value);
    const payload = {
        id: id,
        name: document.getElementById('form-name').value,
        dob: document.getElementById('form-dob').value,
        gender: document.getElementById('form-gender').value,
        tel: document.getElementById('form-tel').value,
        loyalty_card_number: document.getElementById('form-nfc').value,
        allergy_ids: Array.from(document.getElementById('form-allergies').selectedOptions).map(o => o.value),
        condition_ids: Array.from(document.getElementById('form-conditions').selectedOptions).map(o => o.value)
    };
    
    const endpoint = id === 0 ? 'create.php' : 'update.php';
    
    fetch(getApiBaseUrl() + 'patient/' + endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            closePatientModal();
            loadPatients();
            alert(res.message);
        } else {
            alert(res.message || 'An error occurred');
        }
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerText = 'Save';
    });
}

function deletePatient(id) {
    if (confirm('Are you sure you want to delete this patient? This action cannot be fully undone.')) {
        fetch(getApiBaseUrl() + 'patient/delete.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id=${id}`
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                loadPatients();
            } else {
                alert(res.message || 'Delete failed');
            }
        });
    }
}
</script>
