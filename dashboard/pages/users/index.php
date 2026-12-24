<?php
// pages/users/index.php - System User Accounts Management (Enterprise Grade)
require_access('page:users');
$canManageUsers = can_access('action:users_manage');
$canToggleUserStatus = can_access('action:status_users') || $canManageUsers;
$pageTitle = "User Management";
$extraHead = '
  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <!-- SheetJS (Excel export) -->
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <!-- jsPDF & AutoTable (PDF export) -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
  <style>
    /* Custom Scrollbar for Table */
    .user-table-scroll {
      max-height: calc(100vh - 350px);
      min-height: 380px;
      overflow-y: auto;
      overflow-x: auto;
    }
    
    /* Sticky Header */
    .user-table-scroll table thead th {
      position: sticky;
      top: 0;
      z-index: 20;
      background: #f8fafc;
      border-bottom: 2px solid #cbd5e1;
      font-size: 0.72rem;
      font-weight: 700;
      color: #334155;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      white-space: nowrap;
      user-select: none;
    }

    /* Skeleton Loading Animation */
    .skeleton-bar {
      background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
      background-size: 200% 100%;
      animation: skeleton-pulse 1.5s infinite;
      border-radius: 6px;
    }
    @keyframes skeleton-pulse {
      0% { background-position: 200% 0; }
      100% { background-position: -200% 0; }
    }

    /* Status Switch Toggle Styling */
    .toggle-switch {
      position: relative;
      display: inline-block;
      width: 38px;
      height: 20px;
    }
    .toggle-switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }
    .toggle-slider {
      position: absolute;
      cursor: pointer;
      top: 0; left: 0; right: 0; bottom: 0;
      background-color: #cbd5e1;
      transition: .2s;
      border-radius: 20px;
    }
    .toggle-slider:before {
      position: absolute;
      content: "";
      height: 14px;
      width: 14px;
      left: 3px;
      bottom: 3px;
      background-color: white;
      transition: .2s;
      border-radius: 50%;
      box-shadow: 0 1px 2px rgba(0,0,0,0.2);
    }
    input:checked + .toggle-slider {
      background-color: #10b981;
    }
    input:checked + .toggle-slider:before {
      transform: translateX(18px);
    }

    /* Avatar Gradient Ring */
    .avatar-ring-admin { border: 2px solid #8b5cf6; }
    .avatar-ring-doctor { border: 2px solid #0284c7; }
    .avatar-ring-nurse { border: 2px solid #10b981; }
    .avatar-ring-pharmacist { border: 2px solid #f59e0b; }
    .avatar-ring-receptionist { border: 2px solid #64748b; }
  </style>
';
?>

<div class="space-y-4">

  <!-- ── Top Banner & Actions ─────────────────────────────── -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">

      <!-- Title & Icon -->
      <div class="flex items-center gap-3">
        <div class="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold shadow-sm shrink-0">
          <i class="fa fa-user-gear text-xl"></i>
        </div>
        <div>
          <h1 class="text-xl font-bold text-slate-800 leading-tight">System User Accounts</h1>
          <p class="text-xs text-slate-500 mt-0.5">Manage medical staff, user credentials, access levels & permissions</p>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="flex flex-wrap items-center gap-2">
        <?php if ($canManageUsers): ?>
        <button
          onclick="openAddUserModal()"
          class="flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm hover:shadow transition-all"
        >
          <i class="fa fa-user-plus text-xs"></i>
          Add New User
        </button>
        <?php endif; ?>

        <button
          onclick="exportExcel()"
          class="flex items-center gap-1.5 px-3 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold rounded-xl border border-emerald-200 transition-colors shadow-sm"
        >
          <i class="fa fa-file-excel text-emerald-600"></i>
          Excel
        </button>

        <button
          onclick="exportPDF()"
          class="flex items-center gap-1.5 px-3 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold rounded-xl border border-rose-200 transition-colors shadow-sm"
        >
          <i class="fa fa-file-pdf text-rose-600"></i>
          PDF
        </button>

        <button
          onclick="loadUsers()"
          class="p-2 text-slate-500 hover:text-slate-800 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors"
          title="Refresh List"
        >
          <i class="fa fa-rotate text-xs" id="refresh-spinner"></i>
        </button>
      </div>

    </div>

    <!-- Filters & Search Bar -->
    <div class="mt-4 pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-3 items-center">
      
      <!-- Search Input -->
      <div class="lg:col-span-2 relative">
        <i class="fa fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input
          type="text"
          id="searchInput"
          placeholder="Search by name, user code, username..."
          class="w-full pl-9 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-slate-50/50"
          oninput="applyFilters()"
        />
      </div>

      <!-- Role Filter -->
      <div>
        <select
          id="roleFilter"
          class="w-full text-xs py-1.5 px-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white font-medium text-slate-700"
          onchange="applyFilters()"
        >
          <option value="ALL">All Roles</option>
        </select>
      </div>

      <!-- Status Filter -->
      <div>
        <select
          id="statusFilter"
          class="w-full text-xs py-1.5 px-3 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white font-medium text-slate-700"
          onchange="applyFilters()"
        >
          <option value="ALL">All Statuses</option>
          <option value="1">Active Only</option>
          <option value="0">Inactive Only</option>
        </select>
      </div>

      <!-- Reset Filter Button -->
      <div>
        <button
          onclick="resetFilters()"
          class="w-full py-1.5 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors"
        >
          <i class="fa fa-filter-circle-xmark mr-1"></i> Reset Filters
        </button>
      </div>

    </div>
  </div>

  <!-- ── KPI Summary Cards ────────────────────────────────── -->
  <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">

    <!-- Card 1: Total Users -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 font-bold">
        <i class="fa fa-users text-sm"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-slate-500 truncate">Total Users</p>
        <p class="text-lg font-bold text-slate-800 leading-tight" id="kpiTotal">-</p>
      </div>
    </div>

    <!-- Card 2: Active Accounts -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0 font-bold">
        <i class="fa fa-user-check text-sm"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-slate-500 truncate">Active Accounts</p>
        <p class="text-lg font-bold text-emerald-700 leading-tight" id="kpiActive">-</p>
      </div>
    </div>

    <!-- Card 3: Doctors -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0 font-bold">
        <i class="fa fa-user-doctor text-sm"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-slate-500 truncate">Doctors</p>
        <p class="text-lg font-bold text-sky-700 leading-tight" id="kpiDoctors">-</p>
      </div>
    </div>

    <!-- Card 4: Nurses -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0 font-bold">
        <i class="fa fa-user-nurse text-sm"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-slate-500 truncate">Nurses</p>
        <p class="text-lg font-bold text-teal-700 leading-tight" id="kpiNurses">-</p>
      </div>
    </div>

    <!-- Card 5: Administrators -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm flex items-center gap-3 col-span-2 sm:col-span-1">
      <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0 font-bold">
        <i class="fa fa-user-shield text-sm"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-slate-500 truncate">Admins</p>
        <p class="text-lg font-bold text-purple-700 leading-tight" id="kpiAdmins">-</p>
      </div>
    </div>

  </div>

  <!-- ── Table Container ──────────────────────────────────── -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden flex flex-col">
    <div class="user-table-scroll">
      <table class="w-full whitespace-nowrap text-left text-xs" id="userTable">
        <thead>
          <tr>
            <th class="px-4 py-3 text-center" style="width:45px;">#</th>
            <th class="px-4 py-3">Staff Member</th>
            <th class="px-4 py-3">User Code</th>
            <th class="px-4 py-3">Role / Level</th>
            <th class="px-4 py-3">Department</th>
            <?php if ($canManageUsers): ?>
            <th class="px-4 py-3 text-center">Status</th>
            <th class="px-4 py-3 text-center" style="width:130px;">Actions</th>
            <?php endif; ?>
          </tr>
        </thead>
        <tbody id="userTbody" class="divide-y divide-slate-100">
          <!-- Rows injected dynamically via JS -->
        </tbody>
      </table>
    </div>

    <!-- Pagination Footer -->
    <div class="bg-slate-50 px-5 py-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs select-none">
      <div class="flex items-center gap-2 text-slate-500">
        <span>Show</span>
        <select id="pageSizeSelect" class="border border-slate-200 rounded-lg px-2 py-1 bg-white font-medium focus:outline-none" onchange="onPageSizeChange()">
          <option value="10">10</option>
          <option value="25" selected>25</option>
          <option value="50">50</option>
          <option value="100">100</option>
        </select>
        <span>entries</span>
      </div>

      <div class="flex items-center gap-4">
        <span class="text-slate-600 font-medium" id="pageInfoText">Showing 0 to 0 of 0</span>
        <div class="flex items-center gap-1">
          <button id="btnPrev" onclick="changePage(currentPage - 1)" class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed">
            <i class="fa fa-chevron-left text-xs"></i>
          </button>
          <span id="pageIndicator" class="px-3 py-1 bg-indigo-50 border border-indigo-200 text-indigo-700 font-bold rounded-lg">1</span>
          <button id="btnNext" onclick="changePage(currentPage + 1)" class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed">
            <i class="fa fa-chevron-right text-xs"></i>
          </button>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- ── Add / Edit User Modal ─────────────────────────────── -->
<div id="userModal" class="fixed inset-0 z-50 hidden">
  <!-- Backdrop -->
  <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" onclick="closeUserModal()"></div>

  <!-- Modal Dialog -->
  <div class="fixed inset-0 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden transform transition-all flex flex-col max-h-[90vh] z-10">
      
      <!-- Header -->
      <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold">
            <i class="fa fa-user-pen text-sm"></i>
          </div>
          <div>
            <h3 class="text-base font-bold text-slate-800 m-0" id="userModalTitle">Add New System User</h3>
            <p class="text-xs text-slate-500 m-0">Provide user profile information and access role</p>
          </div>
        </div>
        <button onclick="closeUserModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-full hover:bg-slate-200/50 transition-colors">
          <i class="fa fa-xmark text-sm"></i>
        </button>
      </div>

      <!-- Form Body -->
      <form id="userForm" onsubmit="handleUserSubmit(event)" class="p-6 space-y-4 overflow-y-auto">
        <input type="hidden" id="modalUserId" value="0">

        <!-- User Code & Auto Generate -->
        <div>
          <div class="flex items-center justify-between mb-1">
            <label class="block text-xs font-bold text-slate-700">User Code <span class="text-rose-500">*</span></label>
            <button type="button" onclick="autoGenerateCode()" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-800">
              <i class="fa fa-wand-magic-sparkles mr-1"></i> Auto Generate
            </button>
          </div>
          <input
            type="text"
            id="modalUserCode"
            required
            placeholder="e.g. DOC-001 or NUR-002"
            class="w-full px-3 py-2 text-xs font-mono rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 uppercase"
          />
        </div>

        <!-- Full Name -->
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Full Name <span class="text-rose-500">*</span></label>
          <input
            type="text"
            id="modalFullName"
            required
            placeholder="e.g. Dr. John Doe"
            class="w-full px-3 py-2 text-xs font-medium rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
          />
        </div>

        <!-- Role & Department -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Role / User Level <span class="text-rose-500">*</span></label>
            <select
              id="modalRole"
              required
              class="w-full px-3 py-2 text-xs font-semibold rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500"
              onchange="onRoleSelectChange()"
            >
              <!-- Populated dynamically -->
            </select>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Department</label>
            <select
              id="modalDepartment"
              class="w-full px-3 py-2 text-xs font-medium rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500"
            >
              <!-- Populated dynamically -->
            </select>
          </div>
        </div>

        <!-- Password Field (Optional on Edit) -->
        <div>
          <div class="flex items-center justify-between mb-1">
            <label class="block text-xs font-bold text-slate-700" id="modalPasswordLabel">
              Password <span class="text-rose-500" id="passwordReqAsterisk">*</span>
            </label>
            <button type="button" onclick="generateRandomPassword()" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-800">
              <i class="fa fa-key mr-1"></i> Generate Password
            </button>
          </div>
          <div class="relative">
            <input
              type="password"
              id="modalPassword"
              placeholder="Enter secure password"
              class="w-full pl-3 pr-10 py-2 text-xs font-mono rounded-xl border border-slate-200 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
            />
            <button type="button" onclick="togglePasswordVisibility('modalPassword', 'modalPassIcon')" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
              <i class="fa fa-eye text-xs" id="modalPassIcon"></i>
            </button>
          </div>
          <p class="text-[11px] text-slate-400 mt-1" id="modalPasswordHelp">Leave blank if you do not wish to change the password.</p>
        </div>

        <!-- Account Status Toggle -->
        <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-100">
          <div>
            <span class="block text-xs font-bold text-slate-800">Account Access Status</span>
            <span class="block text-[11px] text-slate-500" id="statusHelpText">Allow user to log into the medical system</span>
          </div>
          <label class="toggle-switch">
            <input type="checkbox" id="modalStatus" checked />
            <span class="toggle-slider"></span>
          </label>
        </div>

        <!-- Footer Buttons -->
        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
          <button type="button" onclick="closeUserModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors">
            Cancel
          </button>
          <button type="submit" id="btnSaveUser" class="px-5 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-sm hover:shadow transition-colors">
            Save User
          </button>
        </div>

      </form>

    </div>
  </div>
</div>

<!-- ── Toast Notifications Container ─────────────────────── -->
<div id="toastContainer" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

<script>
// ── Global State ───────────────────────────────────────────
const currentUserId = <?php echo json_encode($_SESSION['user_id'] ?? 0); ?>;
const currentUserRole = <?php echo json_encode(strtolower($userRole ?? 'user')); ?>;
const canManageUsers = <?php echo json_encode($canManageUsers); ?>;

let allUsers = [];
let filteredUsers = [];
let allRoles = [];
let allDepartments = [];

let currentPage = 1;
let pageSize = 25;

// ── Toast Alert Utility ────────────────────────────────────
function showToast(message, type = 'success') {
  const container = document.getElementById('toastContainer');
  const toast = document.createElement('div');
  
  const isSuccess = type === 'success';
  const bgClass = isSuccess ? 'bg-slate-900 text-white' : 'bg-rose-600 text-white';
  const iconClass = isSuccess ? 'fa-circle-check text-emerald-400' : 'fa-circle-exclamation text-white';

  toast.className = `pointer-events-auto flex items-center gap-2.5 px-4 py-3 rounded-2xl shadow-xl text-xs font-semibold transition-all transform translate-y-2 opacity-0 ${bgClass}`;
  toast.innerHTML = `<i class="fa ${iconClass} text-sm"></i> <span>${message}</span>`;
  
  container.appendChild(toast);

  setTimeout(() => {
    toast.classList.remove('translate-y-2', 'opacity-0');
  }, 50);

  setTimeout(() => {
    toast.classList.add('opacity-0', 'translate-y-2');
    setTimeout(() => toast.remove(), 300);
  }, 3500);
}

// ── Load System Roles & Departments ───────────────────────
function loadRolesAndDepartments() {
  fetch('../api/users/roles.php')
    .then(async res => {
      const rawText = await res.text();
      let data;
      try {
        data = JSON.parse(rawText);
      } catch (e) {
        throw new Error('Server returned invalid response');
      }
      return data;
    })
    .then(res => {
      if (!res.success) return;
      allRoles = res.roles || [];
      allDepartments = res.departments || [];

      // Populate Role Filter dropdown
      const roleFilter = document.getElementById('roleFilter');
      roleFilter.innerHTML = '<option value="ALL">All Roles</option>';
      allRoles.forEach(r => {
        const opt = document.createElement('option');
        opt.value = r.name;
        opt.textContent = r.name;
        roleFilter.appendChild(opt);
      });

      // Populate Modal Role dropdown
      const modalRole = document.getElementById('modalRole');
      modalRole.innerHTML = '';
      allRoles.forEach(r => {
        const opt = document.createElement('option');
        opt.value = r.id;
        opt.textContent = r.name;
        modalRole.appendChild(opt);
      });

      // Populate Modal Department dropdown
      const modalDept = document.getElementById('modalDepartment');
      modalDept.innerHTML = '<option value="1">General Clinical</option>';
      allDepartments.forEach(d => {
        if (d.id != 1) {
          const opt = document.createElement('option');
          opt.value = d.id;
          opt.textContent = d.name;
          modalDept.appendChild(opt);
        }
      });
    })
    .catch(err => console.error('Error loading roles:', err));
}

// ── Load User Accounts ─────────────────────────────────────
function loadUsers() {
  const spinner = document.getElementById('refresh-spinner');
  if (spinner) spinner.classList.add('fa-spin');

  renderSkeleton();

  fetch('../api/users/fetch.php?_t=' + Date.now())
    .then(async res => {
      const rawText = await res.text();
      let data;
      try {
        data = JSON.parse(rawText);
      } catch (e) {
        throw new Error('Server returned invalid response. Check server logs.');
      }
      return data;
    })
    .then(res => {
      if (!res.success) throw new Error(res.error || 'Failed to load user accounts.');

      allUsers = res.data || [];
      const summary = res.summary || {};

      // Update KPI metrics
      document.getElementById('kpiTotal').textContent = (summary.total || 0).toLocaleString();
      document.getElementById('kpiActive').textContent = (summary.active || 0).toLocaleString();
      document.getElementById('kpiDoctors').textContent = (summary.doctors || 0).toLocaleString();
      document.getElementById('kpiNurses').textContent = (summary.nurses || 0).toLocaleString();
      document.getElementById('kpiAdmins').textContent = (summary.admins || 0).toLocaleString();

      applyFilters();
    })
    .catch(err => {
      console.error(err);
      showToast(err.message, 'error');
      const tbody = document.getElementById('userTbody');
      tbody.innerHTML = `
        <tr>
          <td colspan="8" class="text-center py-12 text-rose-500 font-medium">
            <i class="fa fa-circle-exclamation text-xl block mb-2"></i>
            ${err.message}
          </td>
        </tr>
      `;
    })
    .finally(() => {
      if (spinner) spinner.classList.remove('fa-spin');
    });
}

// ── Skeleton Loader ────────────────────────────────────────
function renderSkeleton() {
  const tbody = document.getElementById('userTbody');
  tbody.innerHTML = '';
  for (let i = 0; i < 6; i++) {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td class="px-4 py-3 text-center"><div class="skeleton-bar h-4 w-6 mx-auto"></div></td>
      <td class="px-4 py-3"><div class="flex items-center gap-3"><div class="skeleton-bar h-9 w-9 rounded-full"></div><div class="space-y-1"><div class="skeleton-bar h-4 w-32"></div><div class="skeleton-bar h-3 w-20"></div></div></div></td>
      <td class="px-4 py-3"><div class="skeleton-bar h-5 w-20 rounded-lg"></div></td>
      <td class="px-4 py-3"><div class="skeleton-bar h-5 w-24 rounded-full"></div></td>
      <td class="px-4 py-3"><div class="skeleton-bar h-4 w-24"></div></td>
      ${canManageUsers ? `
      <td class="px-4 py-3 text-center"><div class="skeleton-bar h-5 w-10 mx-auto rounded-full"></div></td>
      <td class="px-4 py-3 text-center"><div class="skeleton-bar h-6 w-20 mx-auto rounded-lg"></div></td>
      ` : ''}
    `;
    tbody.appendChild(tr);
  }
}

// ── Filtering & Pagination Logic ───────────────────────────
function applyFilters() {
  const query = (document.getElementById('searchInput').value || '').trim().toLowerCase();
  const roleVal = document.getElementById('roleFilter').value;
  const statusVal = document.getElementById('statusFilter').value;

  filteredUsers = allUsers.filter(u => {
    const matchQuery = !query ||
      (u.fullName && u.fullName.toLowerCase().includes(query)) ||
      (u.userCode && u.userCode.toLowerCase().includes(query)) ||
      (u.roleName && u.roleName.toLowerCase().includes(query));

    const matchRole = roleVal === 'ALL' || (u.roleName && u.roleName.toLowerCase() === roleVal.toLowerCase());
    const matchStatus = statusVal === 'ALL' || u.status.toString() === statusVal;

    return matchQuery && matchRole && matchStatus;
  });

  currentPage = 1;
  renderTable();
}

function resetFilters() {
  document.getElementById('searchInput').value = '';
  document.getElementById('roleFilter').value = 'ALL';
  document.getElementById('statusFilter').value = 'ALL';
  applyFilters();
}

function onPageSizeChange() {
  pageSize = parseInt(document.getElementById('pageSizeSelect').value, 10);
  currentPage = 1;
  renderTable();
}

function changePage(page) {
  const totalPages = Math.ceil(filteredUsers.length / pageSize) || 1;
  if (page < 1 || page > totalPages) return;
  currentPage = page;
  renderTable();
}

// ── Render User Table Rows ─────────────────────────────────
function renderTable() {
  const tbody = document.getElementById('userTbody');
  tbody.innerHTML = '';

  const total = filteredUsers.length;
  if (total === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="8" class="text-center py-12 text-slate-400">
          <i class="fa fa-user-slash text-3xl mb-2 text-slate-300 block"></i>
          <p class="font-bold text-sm text-slate-600 m-0">No user accounts found</p>
          <p class="text-xs text-slate-400 m-0">Try clearing or adjusting your search filters.</p>
        </td>
      </tr>
    `;
    document.getElementById('pageInfoText').textContent = 'Showing 0 to 0 of 0';
    document.getElementById('pageIndicator').textContent = '1';
    document.getElementById('btnPrev').disabled = true;
    document.getElementById('btnNext').disabled = true;
    return;
  }

  const startIdx = (currentPage - 1) * pageSize;
  const endIdx = Math.min(startIdx + pageSize, total);
  const pageItems = filteredUsers.slice(startIdx, endIdx);

  pageItems.forEach((u, i) => {
    const rowIdx = startIdx + i + 1;
    const roleLower = (u.roleName || '').toLowerCase();
    
    // Initials & Avatar Styling
    const initials = (u.fullName || 'User')
      .split(' ')
      .filter(n => n.length > 0)
      .slice(0, 2)
      .map(n => n[0].toUpperCase())
      .join('');

    let ringClass = 'avatar-ring-receptionist';
    let roleBadgeClass = 'bg-slate-100 text-slate-700 border-slate-200';

    if (roleLower.includes('admin')) {
      ringClass = 'avatar-ring-admin';
      roleBadgeClass = 'bg-purple-50 text-purple-700 border-purple-200';
    } else if (roleLower.includes('doctor')) {
      ringClass = 'avatar-ring-doctor';
      roleBadgeClass = 'bg-sky-50 text-sky-700 border-sky-200';
    } else if (roleLower.includes('nurse')) {
      ringClass = 'avatar-ring-nurse';
      roleBadgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
    } else if (roleLower.includes('pharmacist')) {
      ringClass = 'avatar-ring-pharmacist';
      roleBadgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
    }

    const tr = document.createElement('tr');
    tr.className = 'hover:bg-slate-50/80 transition-colors';

    tr.innerHTML = `
      <td class="px-4 py-3 text-center text-slate-400 font-mono text-[11px]">${rowIdx}</td>
      <td class="px-4 py-3">
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 rounded-full bg-slate-100 text-slate-700 font-extrabold text-xs flex items-center justify-center shadow-sm shrink-0 ${ringClass}">
            ${initials}
          </div>
          <div>
            <div class="font-bold text-slate-800 text-xs">${u.fullName || '-'}</div>
            <div class="text-[11px] text-slate-400">ID: #${u.id}</div>
          </div>
        </div>
      </td>
      <td class="px-4 py-3">
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-mono font-bold text-[11px] border border-slate-200">
          ${u.userCode || '-'}
        </span>
      </td>
      <td class="px-4 py-3">
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-bold text-[11px] border ${roleBadgeClass}">
          ${u.roleName || 'User'}
        </span>
      </td>
      <td class="px-4 py-3 text-slate-600 font-medium">
        ${u.departmentName || 'General Clinical'}
      </td>
      ${canManageUsers ? `
      <td class="px-4 py-3 text-center">
        <label class="toggle-switch" title="${u.status === 1 ? 'Click to deactivate' : 'Click to activate'}">
          <input type="checkbox" ${u.status === 1 ? 'checked' : ''} onchange="toggleUserStatus(${u.id}, this.checked)" />
          <span class="toggle-slider"></span>
        </label>
      </td>
      <td class="px-4 py-3 text-center">
        <div class="flex items-center justify-center gap-1.5">
          <button
            onclick="openEditUserModal(${u.id})"
            class="p-1.5 text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors"
            title="Edit User Details"
          >
            <i class="fa fa-pen-to-square text-xs"></i>
          </button>

          <button
            onclick="confirmDeleteUser(${u.id}, '${escapeQuotes(u.fullName)}')"
            class="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg transition-colors"
            title="Delete Account"
          >
            <i class="fa fa-trash-can text-xs"></i>
          </button>
        </div>
      </td>
      ` : ''}
    `;
    tbody.appendChild(tr);
  });

  // Update Pagination Controls
  const totalPages = Math.ceil(total / pageSize) || 1;
  document.getElementById('pageInfoText').textContent = `Showing ${startIdx + 1} to ${endIdx} of ${total}`;
  document.getElementById('pageIndicator').textContent = `${currentPage} / ${totalPages}`;
  document.getElementById('btnPrev').disabled = currentPage <= 1;
  document.getElementById('btnNext').disabled = currentPage >= totalPages;
}

function escapeQuotes(str) {
  return (str || '').replace(/'/g, "\\'");
}

// ── Password Visibility Toggle ─────────────────────────────
function toggleViewPassword(id, password) {
  const mask = document.getElementById(`passMask_${id}`);
  const eye = document.getElementById(`passEye_${id}`);
  if (!mask || !eye) return;

  if (mask.textContent === '••••••••') {
    mask.textContent = password || '(empty)';
    mask.className = 'font-mono text-indigo-700 font-bold text-xs';
    eye.className = 'fa fa-eye-slash text-[11px] text-indigo-600';
  } else {
    mask.textContent = '••••••••';
    mask.className = 'font-mono text-slate-400 text-xs';
    eye.className = 'fa fa-eye text-[11px]';
  }
}

function togglePasswordVisibility(inputId, iconId) {
  const input = document.getElementById(inputId);
  const icon = document.getElementById(iconId);
  if (!input || !icon) return;

  if (input.type === 'password') {
    input.type = 'text';
    icon.className = 'fa fa-eye-slash text-xs text-indigo-600';
  } else {
    input.type = 'password';
    icon.className = 'fa fa-eye text-xs text-slate-400';
  }
}

// ── Toggle User Active/Inactive Status ─────────────────────
function toggleUserStatus(userId, isChecked) {
  const newStatus = isChecked ? 1 : 0;

  fetch('../api/users/status.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ userId: userId, status: newStatus })
  })
  .then(res => res.json())
  .then(res => {
    if (!res.success) {
      showToast(res.error || 'Failed to update status.', 'error');
      loadUsers(); // Revert toggle visually
      return;
    }
    showToast(res.message, 'success');
    loadUsers();
  })
  .catch(err => {
    showToast('Network error updating status.', 'error');
    loadUsers();
  });
}

// ── Auto Code & Password Generators ────────────────────────
function autoGenerateCode() {
  const roleSelect = document.getElementById('modalRole');
  const roleId = roleSelect.value;
  const roleObj = allRoles.find(r => r.id == roleId);
  const roleName = (roleObj ? roleObj.name : 'USR').toLowerCase();

  let prefix = 'USR';
  if (roleName.includes('doctor')) prefix = 'DOC';
  else if (roleName.includes('nurse')) prefix = 'NUR';
  else if (roleName.includes('admin')) prefix = 'ADM';
  else if (roleName.includes('pharmacist')) prefix = 'PHM';
  else if (roleName.includes('receptionist')) prefix = 'REC';

  const randomNum = Math.floor(100 + Math.random() * 900);
  document.getElementById('modalUserCode').value = `${prefix}-${randomNum}`;
}

function generateRandomPassword() {
  const chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%";
  let pass = "";
  for (let i = 0; i < 10; i++) {
    pass += chars.charAt(Math.floor(Math.random() * chars.length));
  }
  const input = document.getElementById('modalPassword');
  input.type = 'text';
  input.value = pass;
  document.getElementById('modalPassIcon').className = 'fa fa-eye-slash text-xs text-indigo-600';
  showToast('Random password generated!');
}

function onRoleSelectChange() {
  const codeInput = document.getElementById('modalUserCode');
  if (!codeInput.value.trim()) {
    autoGenerateCode();
  }
}

// ── Open / Close User Modal ────────────────────────────────
function openAddUserModal() {
  document.getElementById('modalUserId').value = '0';
  document.getElementById('modalUserCode').value = '';
  document.getElementById('modalFullName').value = '';
  document.getElementById('modalPassword').value = '';
  document.getElementById('modalPassword').required = true;
  document.getElementById('passwordReqAsterisk').style.display = 'inline';
  document.getElementById('modalPasswordHelp').style.display = 'none';
  document.getElementById('modalStatus').checked = true;

  document.getElementById('userModalTitle').textContent = 'Add New System User';
  
  autoGenerateCode();
  document.getElementById('userModal').classList.remove('hidden');
}

function openEditUserModal(userId) {
  const user = allUsers.find(u => u.id === userId);
  if (!user) return;

  document.getElementById('modalUserId').value = user.id;
  document.getElementById('modalUserCode').value = user.userCode || '';
  document.getElementById('modalFullName').value = user.fullName || '';
  document.getElementById('modalPassword').value = '';
  document.getElementById('modalPassword').required = false;
  document.getElementById('passwordReqAsterisk').style.display = 'none';
  document.getElementById('modalPasswordHelp').style.display = 'block';
  document.getElementById('modalStatus').checked = user.status === 1;

  if (user.roleId) {
    document.getElementById('modalRole').value = user.roleId;
  }
  if (user.departmentId) {
    document.getElementById('modalDepartment').value = user.departmentId;
  }

  document.getElementById('userModalTitle').textContent = `Edit User: ${user.fullName} (#${user.id})`;
  document.getElementById('userModal').classList.remove('hidden');
}

function closeUserModal() {
  document.getElementById('userModal').classList.add('hidden');
}

// ── Submit User Form ───────────────────────────────────────
function handleUserSubmit(e) {
  e.preventDefault();

  const userId = parseInt(document.getElementById('modalUserId').value, 10);
  const payload = {
    userId: userId,
    userCode: document.getElementById('modalUserCode').value.trim(),
    fullName: document.getElementById('modalFullName').value.trim(),
    password: document.getElementById('modalPassword').value.trim(),
    roleId: parseInt(document.getElementById('modalRole').value, 10),
    departmentId: parseInt(document.getElementById('modalDepartment').value, 10),
    status: document.getElementById('modalStatus').checked ? 1 : 0
  };

  const btn = document.getElementById('btnSaveUser');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa fa-circle-notch fa-spin mr-1"></i> Saving...';

  fetch('../api/users/save.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  })
  .then(res => res.json())
  .then(res => {
    if (!res.success) throw new Error(res.error || 'Failed to save user account.');
    showToast(res.message, 'success');
    closeUserModal();
    loadUsers();
  })
  .catch(err => {
    showToast(err.message, 'error');
  })
  .finally(() => {
    btn.disabled = false;
    btn.textContent = 'Save User';
  });
}

// ── Custom Confirm Modal Helper ────────────────────────────
function showUserConfirmModal(message, onConfirm) {
  let modal = document.getElementById('userConfirmModal');
  if (!modal) {
    modal = document.createElement('div');
    modal.id = 'userConfirmModal';
    modal.className = 'fixed inset-0 z-[70] hidden';
    modal.innerHTML = `
      <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm" id="userConfirmBackdrop"></div>
      <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden z-10 border border-slate-100">
          <div class="px-5 py-4 border-b border-slate-100 bg-rose-50/60 flex items-center gap-2.5">
            <i class="fa fa-triangle-exclamation text-rose-500"></i>
            <h3 class="text-sm font-bold text-slate-800 m-0">Confirm Action</h3>
          </div>
          <div class="p-5 text-xs text-slate-600 whitespace-pre-line" id="userConfirmMessage"></div>
          <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
            <button type="button" id="userConfirmCancel" class="px-3.5 py-1.5 text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 rounded-xl">Cancel</button>
            <button type="button" id="userConfirmOk" class="px-4 py-1.5 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl">Confirm Delete</button>
          </div>
        </div>
      </div>
    `;
    document.body.appendChild(modal);
  }
  document.getElementById('userConfirmMessage').textContent = message;
  modal.classList.remove('hidden');

  const close = () => modal.classList.add('hidden');
  document.getElementById('userConfirmBackdrop').onclick = close;
  document.getElementById('userConfirmCancel').onclick = close;
  document.getElementById('userConfirmOk').onclick = () => {
    close();
    onConfirm();
  };
}

// ── Delete User Account ────────────────────────────────────
function confirmDeleteUser(userId, fullName) {
  showUserConfirmModal(
    `Are you sure you want to delete user account "${fullName}"?\n\nThis action will revoke all system access.`,
    () => executeDeleteUser(userId)
  );
}

function executeDeleteUser(userId) {

  fetch('../api/users/delete.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ userId: userId })
  })
  .then(res => res.json())
  .then(res => {
    if (!res.success) throw new Error(res.error || 'Failed to delete user.');
    showToast(res.message, 'success');
    loadUsers();
  })
  .catch(err => {
    showToast(err.message, 'error');
  });
}

// ── Export: Excel ──────────────────────────────────────────
function exportExcel() {
  if (filteredUsers.length === 0) {
    showToast('No users available for export.', 'error');
    return;
  }

  const exportRows = filteredUsers.map((u, i) => ({
    '#': i + 1,
    'User ID': u.id,
    'User Code': u.userCode || '',
    'Full Name': u.fullName || '',
    'Role': u.roleName || '',
    'Department': u.departmentName || '',
    'Status': u.status === 1 ? 'Active' : 'Inactive',
    'Created At': u.createdAt || ''
  }));

  const worksheet = XLSX.utils.json_to_sheet(exportRows);
  const workbook = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(workbook, worksheet, 'Users');

  XLSX.writeFile(workbook, `Jeewaka_User_Accounts_${new Date().toISOString().split('T')[0]}.xlsx`);
  showToast('Excel report downloaded!');
}

// ── Export: PDF ────────────────────────────────────────────
function exportPDF() {
  if (filteredUsers.length === 0) {
    showToast('No users available for export.', 'error');
    return;
  }

  const { jsPDF } = window.jspdf;
  const doc = new jsPDF('p', 'mm', 'a4');

  doc.setFontSize(14);
  doc.setTextColor(30, 41, 59);
  doc.text('Jeewaka Medical Center - System User Accounts', 14, 15);

  doc.setFontSize(9);
  doc.setTextColor(100, 116, 139);
  doc.text(`Generated on: ${new Date().toLocaleString()} | Total Users: ${filteredUsers.length}`, 14, 21);

  const tableData = filteredUsers.map((u, i) => [
    i + 1,
    u.userCode || '',
    u.fullName || '',
    u.roleName || '',
    u.departmentName || 'General Clinical',
    u.status === 1 ? 'Active' : 'Inactive',
    u.createdAt || ''
  ]);

  doc.autoTable({
    startY: 26,
    head: [['#', 'Code', 'Full Name', 'Role', 'Department', 'Status', 'Created At']],
    body: tableData,
    theme: 'grid',
    headStyles: { fillColor: [79, 70, 229], textColor: [255, 255, 255], fontSize: 8 },
    bodyStyles: { fontSize: 7.5 },
    alternateRowStyles: { fillColor: [248, 250, 252] }
  });

  doc.save(`Jeewaka_User_Accounts_${new Date().toISOString().split('T')[0]}.pdf`);
  showToast('PDF report downloaded!');
}

// ── Initial Setup ──────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  loadRolesAndDepartments();
  loadUsers();
});
</script>
