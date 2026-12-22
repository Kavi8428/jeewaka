<?php
// pages/system/settings/role-access.php - System Roles & Role-Department Access Matrix Management
$pageTitle = "Roles & Permissions";
$extraHead = '
  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
';
?>

<div class="space-y-6">

  <!-- Breadcrumb & Top Bar -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
      <div class="flex items-center gap-2 text-xs text-slate-400 font-semibold mb-1">
        <a href="index.php?page=system/settings" class="hover:text-blue-600 transition-colors">System Settings</a>
        <i class="fa fa-chevron-right text-[10px]"></i>
        <span class="text-slate-700">Roles & Access Control</span>
      </div>
      <h1 class="text-xl font-bold text-slate-800 leading-tight">Access Control & Role Matrix</h1>
      <p class="text-xs text-slate-500 mt-0.5">Define system user roles and configure dynamic Department & Role-Based permission matrix rules.</p>
    </div>

    <div class="flex items-center gap-2">
      <button
        onclick="openRoleModal(0)"
        class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold rounded-xl shadow-sm transition-colors flex items-center gap-1.5"
      >
        <i class="fa fa-plus text-xs"></i> Add System Role
      </button>
      <a
        href="index.php?page=system/settings"
        class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors shadow-sm"
      >
        <i class="fa fa-arrow-left text-xs"></i> Back
      </a>
    </div>
  </div>

  <!-- Navigation Tabs -->
  <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
    <button
      id="tabBtnMatrix"
      onclick="switchTab('matrix')"
      class="px-4 py-2 text-xs font-bold rounded-xl transition-all flex items-center gap-2 bg-purple-600 text-white shadow-sm"
    >
      <i class="fa fa-shield-halved"></i> Permission Matrix (Role + Dept)
    </button>
    <button
      id="tabBtnRoles"
      onclick="switchTab('roles')"
      class="px-4 py-2 text-xs font-bold rounded-xl transition-all flex items-center gap-2 bg-slate-100 text-slate-600 hover:bg-slate-200"
    >
      <i class="fa fa-users-gear"></i> System Roles List
    </button>
  </div>

  <!-- ───────────────────────────────────────────────────────────────────────── -->
  <!-- TAB 1: PERMISSION MATRIX MANAGER -->
  <!-- ───────────────────────────────────────────────────────────────────────── -->
  <div id="sectionMatrix" class="space-y-6">
    <!-- Selector Bar Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
      <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
        <!-- Role Selection -->
        <div class="md:col-span-4">
          <label class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center gap-1.5">
            <i class="fa fa-user-tag text-purple-600"></i> Select Role
          </label>
          <select id="matrixRoleSelect" onchange="loadMatrixPermissions()" class="w-full px-3.5 py-2 text-xs font-semibold rounded-xl border border-slate-200 focus:ring-2 focus:ring-purple-500 focus:outline-none bg-slate-50/50">
            <!-- Injected dynamically -->
          </select>
        </div>

        <!-- Department Selection -->
        <div class="md:col-span-4">
          <label class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center gap-1.5">
            <i class="fa fa-building-user text-blue-600"></i> Select Department
          </label>
          <select id="matrixDeptSelect" onchange="loadMatrixPermissions()" class="w-full px-3.5 py-2 text-xs font-semibold rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:outline-none bg-slate-50/50">
            <!-- Injected dynamically -->
          </select>
        </div>

        <!-- Actions -->
        <div class="md:col-span-4 flex items-center justify-start md:justify-end gap-2">
          <button
            type="button"
            onclick="resetMatrixToDefault()"
            class="px-3.5 py-2 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl transition-colors shadow-sm flex items-center gap-1.5"
            title="Reset this combination to system default policy"
          >
            <i class="fa fa-rotate-left"></i> Reset Defaults
          </button>
          <button
            type="button"
            onclick="saveMatrixPermissions()"
            id="btnSaveMatrix"
            class="px-5 py-2 text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 rounded-xl transition-colors shadow-sm flex items-center gap-1.5"
          >
            <i class="fa fa-floppy-disk"></i> Save Permissions
          </button>
        </div>
      </div>

      <!-- State Indicator Banner -->
      <div id="matrixStatusBanner" class="mt-4 hidden p-3 rounded-xl text-xs font-semibold flex items-center justify-between"></div>
    </div>

    <!-- Quick Permission Controls & Search -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
      <div class="flex items-center gap-2">
        <button onclick="toggleAllCheckboxes(true)" class="px-3 py-1.5 text-xs font-semibold text-purple-700 bg-purple-50 hover:bg-purple-100 border border-purple-200 rounded-lg transition-colors">
          <i class="fa fa-check-double mr-1"></i> Select All
        </button>
        <button onclick="toggleAllCheckboxes(false)" class="px-3 py-1.5 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors">
          <i class="fa fa-xmark mr-1"></i> Deselect All
        </button>
      </div>
      <div class="relative w-full sm:w-64">
        <i class="fa fa-search absolute left-3 top-2.5 text-slate-400 text-xs"></i>
        <input type="text" id="permFilterInput" oninput="filterPermissionCards()" placeholder="Filter permissions..." class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500">
      </div>
    </div>

    <!-- Permission Groups Grid -->
    <div id="permissionsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
      <!-- Injected via JS -->
    </div>
  </div>

  <!-- ───────────────────────────────────────────────────────────────────────── -->
  <!-- TAB 2: SYSTEM ROLES MANAGEMENT -->
  <!-- ───────────────────────────────────────────────────────────────────────── -->
  <div id="sectionRoles" class="hidden space-y-4">
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4">
      <div class="overflow-x-auto">
        <table class="w-full text-xs text-left whitespace-nowrap">
          <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[11px] border-y border-slate-200">
            <tr>
              <th class="px-4 py-3 text-center" style="width:50px;">#</th>
              <th class="px-4 py-3">Role Name</th>
              <th class="px-4 py-3">Role Description</th>
              <th class="px-4 py-3 text-center">Assigned Users</th>
              <th class="px-4 py-3 text-center" style="width:140px;">Actions</th>
            </tr>
          </thead>
          <tbody id="roleTbody" class="divide-y divide-slate-100">
            <!-- Injected via JS -->
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<!-- Role Create/Edit Modal -->
<div id="roleModal" class="fixed inset-0 z-50 hidden">
  <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" onclick="closeRoleModal()"></div>
  <div class="fixed inset-0 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden transform transition-all flex flex-col z-10">
      <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-800 m-0" id="roleModalTitle">Add System Role</h3>
        <button onclick="closeRoleModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-full hover:bg-slate-200/50 transition-colors">
          <i class="fa fa-xmark text-sm"></i>
        </button>
      </div>

      <form id="roleForm" onsubmit="handleRoleSubmit(event)" class="p-6 space-y-4">
        <input type="hidden" id="roleId" value="0">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Role Name <span class="text-rose-500">*</span></label>
          <input type="text" id="roleName" required placeholder="e.g. Lab Technician" class="w-full px-3 py-2 text-xs font-medium rounded-xl border border-slate-200 focus:ring-2 focus:ring-purple-500">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Role Description / Scope</label>
          <textarea id="roleDescription" rows="3" placeholder="Scope of access permissions..." class="w-full px-3 py-2 text-xs font-medium rounded-xl border border-slate-200 focus:ring-2 focus:ring-purple-500"></textarea>
        </div>
        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
          <button type="button" onclick="closeRoleModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl">Cancel</button>
          <button type="submit" id="btnSaveRole" class="px-5 py-2 text-xs font-bold text-white bg-purple-600 hover:bg-purple-700 rounded-xl">Save Role</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div id="toastContainer" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

<script>
let roleList = [];
let deptList = [];
let currentMatrixData = null;

function showToast(message, type = 'success') {
  const container = document.getElementById('toastContainer');
  const toast = document.createElement('div');
  const isSuccess = type === 'success';
  const bgClass = isSuccess ? 'bg-slate-900 text-white' : 'bg-rose-600 text-white';
  const iconClass = isSuccess ? 'fa-circle-check text-emerald-400' : 'fa-circle-exclamation text-white';

  toast.className = `pointer-events-auto flex items-center gap-2.5 px-4 py-3 rounded-2xl shadow-xl text-xs font-semibold transition-all transform translate-y-2 opacity-0 ${bgClass}`;
  toast.innerHTML = `<i class="fa ${iconClass} text-sm"></i> <span>${message}</span>`;
  container.appendChild(toast);

  setTimeout(() => toast.classList.remove('translate-y-2', 'opacity-0'), 50);
  setTimeout(() => {
    toast.classList.add('opacity-0', 'translate-y-2');
    setTimeout(() => toast.remove(), 300);
  }, 3500);
}

function switchTab(tab) {
  const tabBtnMatrix = document.getElementById('tabBtnMatrix');
  const tabBtnRoles = document.getElementById('tabBtnRoles');
  const secMatrix = document.getElementById('sectionMatrix');
  const secRoles = document.getElementById('sectionRoles');

  if (tab === 'matrix') {
    tabBtnMatrix.className = 'px-4 py-2 text-xs font-bold rounded-xl transition-all flex items-center gap-2 bg-purple-600 text-white shadow-sm';
    tabBtnRoles.className = 'px-4 py-2 text-xs font-bold rounded-xl transition-all flex items-center gap-2 bg-slate-100 text-slate-600 hover:bg-slate-200';
    secMatrix.classList.remove('hidden');
    secRoles.classList.add('hidden');
  } else {
    tabBtnRoles.className = 'px-4 py-2 text-xs font-bold rounded-xl transition-all flex items-center gap-2 bg-purple-600 text-white shadow-sm';
    tabBtnMatrix.className = 'px-4 py-2 text-xs font-bold rounded-xl transition-all flex items-center gap-2 bg-slate-100 text-slate-600 hover:bg-slate-200';
    secRoles.classList.remove('hidden');
    secMatrix.classList.add('hidden');
  }
}

function loadInitialData() {
  fetch('../api/settings/get.php?_t=' + Date.now())
    .then(res => res.json())
    .then(res => {
      if (!res.success) return;
      roleList = res.roles || [];
      deptList = res.departments || [];
      
      populateSelects();
      renderRoles();
      loadMatrixPermissions();
    })
    .catch(err => console.error(err));
}

function populateSelects() {
  const roleSelect = document.getElementById('matrixRoleSelect');
  const deptSelect = document.getElementById('matrixDeptSelect');

  roleSelect.innerHTML = roleList.map(r => `<option value="${r.id}">${escapeHtml(r.name)}</option>`).join('');
  deptSelect.innerHTML = deptList.map(d => `<option value="${d.id}">${escapeHtml(d.name)}</option>`).join('');
}

function loadMatrixPermissions() {
  const roleId = document.getElementById('matrixRoleSelect').value || 1;
  const deptId = document.getElementById('matrixDeptSelect').value || 1;
  const grid = document.getElementById('permissionsGrid');

  grid.innerHTML = `
    <div class="col-span-full py-12 text-center text-slate-400">
      <i class="fa fa-circle-notch fa-spin text-2xl mb-2 text-purple-600"></i>
      <p class="text-xs font-semibold">Loading permission matrix for selected role & department...</p>
    </div>
  `;

  fetch(`../api/settings/permissions.php?action=get&role_id=${roleId}&department_id=${deptId}&_t=${Date.now()}`)
    .then(res => res.json())
    .then(res => {
      if (!res.success) throw new Error(res.error || 'Failed to load permissions');
      currentMatrixData = res;
      renderMatrixPermissions();
    })
    .catch(err => {
      grid.innerHTML = `<div class="col-span-full py-8 text-center text-rose-500 font-bold text-xs">${err.message}</div>`;
    });
}

function renderMatrixPermissions() {
  if (!currentMatrixData) return;
  const { role, department, has_custom_rules, is_superuser, permissions, catalog } = currentMatrixData;
  
  // Status banner
  const banner = document.getElementById('matrixStatusBanner');
  banner.classList.remove('hidden');
  if (is_superuser) {
    banner.className = 'mt-4 p-3 rounded-xl text-xs font-semibold flex items-center justify-between bg-purple-50 text-purple-800 border border-purple-200';
    banner.innerHTML = `
      <div class="flex items-center gap-2">
        <i class="fa fa-crown text-purple-600"></i>
        <span><strong>${escapeHtml(role.name)}</strong> in <strong>${escapeHtml(department.name)}</strong> has Full Superuser Access by default.</span>
      </div>
      <span class="text-[11px] bg-purple-200/60 px-2 py-0.5 rounded font-bold">Full Access</span>
    `;
  } else if (has_custom_rules) {
    banner.className = 'mt-4 p-3 rounded-xl text-xs font-semibold flex items-center justify-between bg-amber-50 text-amber-800 border border-amber-200';
    banner.innerHTML = `
      <div class="flex items-center gap-2">
        <i class="fa fa-sliders text-amber-600"></i>
        <span>Custom database overrides are active for <strong>${escapeHtml(role.name)}</strong> in <strong>${escapeHtml(department.name)}</strong>.</span>
      </div>
      <span class="text-[11px] bg-amber-200/60 px-2 py-0.5 rounded font-bold">Custom Overrides Active</span>
    `;
  } else {
    banner.className = 'mt-4 p-3 rounded-xl text-xs font-semibold flex items-center justify-between bg-blue-50 text-blue-800 border border-blue-200';
    banner.innerHTML = `
      <div class="flex items-center gap-2">
        <i class="fa fa-info-circle text-blue-600"></i>
        <span>Using standard system policy defaults for <strong>${escapeHtml(role.name)}</strong> in <strong>${escapeHtml(department.name)}</strong>.</span>
      </div>
      <span class="text-[11px] bg-blue-200/60 px-2 py-0.5 rounded font-bold">Default Policy Active</span>
    `;
  }

  const grid = document.getElementById('permissionsGrid');
  grid.innerHTML = '';

  const groupIcons = {
    'Clinical & Dispensary Modules': 'fa-notes-medical text-emerald-500',
    'System Administration & Security': 'fa-shield-halved text-rose-500',
    'Actions & Features': 'fa-bolt text-amber-500'
  };

  for (const [groupName, items] of Object.entries(catalog)) {
    const card = document.createElement('div');
    card.className = 'perm-group-card bg-white rounded-2xl shadow-sm border border-slate-100 p-5 space-y-4 flex flex-col justify-between';

    let itemsHtml = '';
    for (const [slug, meta] of Object.entries(items)) {
      const isChecked = permissions[slug] ? permissions[slug].allowed : false;
      const isAction = slug.startsWith('action:');
      const badgeType = isAction 
        ? '<span class="text-[10px] font-bold uppercase tracking-wider bg-purple-50 text-purple-700 px-1.5 py-0.5 rounded border border-purple-100">Action</span>' 
        : '<span class="text-[10px] font-bold uppercase tracking-wider bg-blue-50 text-blue-700 px-1.5 py-0.5 rounded border border-blue-100">Page</span>';

      itemsHtml += `
        <label class="perm-item flex items-start gap-3 p-2.5 rounded-xl hover:bg-slate-50 transition-colors cursor-pointer border border-transparent hover:border-slate-100 select-none">
          <input 
            type="checkbox" 
            value="${escapeHtml(slug)}" 
            class="perm-checkbox mt-0.5 w-4 h-4 text-purple-600 rounded border-slate-300 focus:ring-purple-500 cursor-pointer" 
            ${isChecked ? 'checked' : ''}
          >
          <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between gap-2">
              <span class="text-xs font-bold text-slate-800 leading-tight">${escapeHtml(meta.name)}</span>
              ${badgeType}
            </div>
            <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-2">${escapeHtml(meta.desc)}</p>
            <div class="font-mono text-[10px] text-slate-400 mt-0.5">${escapeHtml(slug)}</div>
          </div>
        </label>
      `;
    }

    const iconClass = groupIcons[groupName] || 'fa-lock text-slate-500';

    card.innerHTML = `
      <div>
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-3">
          <div class="flex items-center gap-2">
            <i class="fa ${iconClass} text-sm"></i>
            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">${escapeHtml(groupName)}</h4>
          </div>
          <button type="button" onclick="toggleGroupCheckboxes(this)" class="text-[11px] font-semibold text-purple-600 hover:text-purple-800">Toggle</button>
        </div>
        <div class="space-y-1.5">
          ${itemsHtml}
        </div>
      </div>
    `;

    grid.appendChild(card);
  }
}

function toggleAllCheckboxes(checked) {
  document.querySelectorAll('.perm-checkbox').forEach(cb => {
    // Only toggle visible items if filtered
    const item = cb.closest('.perm-item');
    if (!item || item.style.display !== 'none') {
      cb.checked = checked;
    }
  });
}

function toggleGroupCheckboxes(btn) {
  const card = btn.closest('.perm-group-card');
  if (!card) return;
  const checkboxes = card.querySelectorAll('.perm-checkbox');
  const allChecked = Array.from(checkboxes).every(cb => cb.checked);
  checkboxes.forEach(cb => cb.checked = !allChecked);
}

function filterPermissionCards() {
  const query = (document.getElementById('permFilterInput').value || '').toLowerCase().trim();
  document.querySelectorAll('.perm-item').forEach(item => {
    const text = item.textContent.toLowerCase();
    item.style.display = text.includes(query) ? 'flex' : 'none';
  });
}

function saveMatrixPermissions() {
  const roleId = parseInt(document.getElementById('matrixRoleSelect').value, 10);
  const deptId = parseInt(document.getElementById('matrixDeptSelect').value, 10);
  const btn = document.getElementById('btnSaveMatrix');

  const selectedSlugs = [];
  document.querySelectorAll('.perm-checkbox:checked').forEach(cb => {
    selectedSlugs.push(cb.value);
  });

  btn.disabled = true;
  btn.innerHTML = `<i class="fa fa-spinner fa-spin mr-1"></i> Saving...`;

  fetch('../api/settings/permissions.php?action=save', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      role_id: roleId,
      department_id: deptId,
      permissions: selectedSlugs
    })
  })
  .then(res => res.json())
  .then(res => {
    if (!res.success) throw new Error(res.error || 'Save failed');
    showToast(res.message || 'Permissions updated successfully!', 'success');
    loadMatrixPermissions();
  })
  .catch(err => showToast(err.message, 'error'))
  .finally(() => {
    btn.disabled = false;
    btn.innerHTML = `<i class="fa fa-floppy-disk"></i> Save Permissions`;
  });
}

function resetMatrixToDefault() {
  const roleId = parseInt(document.getElementById('matrixRoleSelect').value, 10);
  const deptId = parseInt(document.getElementById('matrixDeptSelect').value, 10);
  const roleName = document.getElementById('matrixRoleSelect').selectedOptions[0]?.text || 'Role';
  const deptName = document.getElementById('matrixDeptSelect').selectedOptions[0]?.text || 'Department';

  showRoleConfirmModal(
    `Are you sure you want to reset "${roleName}" in "${deptName}" to system default permissions? Custom database overrides will be removed.`,
    'Reset Defaults',
    () => {

  fetch('../api/settings/permissions.php?action=reset', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ role_id: roleId, department_id: deptId })
  })
  .then(res => res.json())
  .then(res => {
    if (!res.success) throw new Error(res.error || 'Reset failed');
    showToast(res.message || 'Reset to default policy successfully!', 'success');
    loadMatrixPermissions();
  })
  .catch(err => showToast(err.message, 'error'));
  });
}

// ── ROLES CRUD ─────────────────────────────────────────────────────────────
function renderRoles() {
  const tbody = document.getElementById('roleTbody');
  tbody.innerHTML = '';
  if (roleList.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-8 text-slate-400">No roles found</td></tr>';
    return;
  }
  roleList.forEach((item, idx) => {
    const tr = document.createElement('tr');
    tr.className = 'hover:bg-slate-50 transition-colors';
    tr.innerHTML = `
      <td class="px-4 py-3 text-center text-slate-400 font-mono">${idx + 1}</td>
      <td class="px-4 py-3 font-bold text-purple-700">${escapeHtml(item.name)}</td>
      <td class="px-4 py-3 text-slate-500">${escapeHtml(item.description || '-')}</td>
      <td class="px-4 py-3 text-center"><span class="px-2.5 py-0.5 rounded-full bg-purple-50 text-purple-700 font-bold text-[11px] border border-purple-200">${item.user_count} users</span></td>
      <td class="px-4 py-3 text-center">
        <button onclick="configureRoleInMatrix(${item.id})" class="px-2 py-1 text-purple-600 bg-purple-50 hover:bg-purple-100 rounded-lg text-xs font-semibold mr-1" title="Configure in Matrix">
          <i class="fa fa-shield-halved"></i>
        </button>
        <button onclick="openRoleModal(${item.id})" class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg"><i class="fa fa-pen-to-square"></i></button>
        <button onclick="deleteRole(${item.id}, '${escapeQuotes(item.name)}')" class="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg ml-1"><i class="fa fa-trash-can"></i></button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

function configureRoleInMatrix(roleId) {
  document.getElementById('matrixRoleSelect').value = roleId;
  switchTab('matrix');
  loadMatrixPermissions();
}

function escapeHtml(str) {
  if (!str) return '';
  return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function escapeQuotes(str) {
  return (str || '').replace(/'/g, "\\'");
}

function openRoleModal(id = 0) {
  document.getElementById('roleId').value = id;
  const item = roleList.find(x => x.id === id);
  document.getElementById('roleModalTitle').textContent = id > 0 ? 'Edit System Role' : 'Add System Role';
  document.getElementById('roleName').value = item ? item.name : '';
  document.getElementById('roleDescription').value = item ? (item.description || '') : '';
  document.getElementById('roleModal').classList.remove('hidden');
}

function closeRoleModal() {
  document.getElementById('roleModal').classList.add('hidden');
}

function handleRoleSubmit(e) {
  e.preventDefault();
  const id = parseInt(document.getElementById('roleId').value, 10);
  const name = document.getElementById('roleName').value.trim();
  const desc = document.getElementById('roleDescription').value.trim();

  const btn = document.getElementById('btnSaveRole');
  btn.disabled = true;

  fetch('../api/settings/roles.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: id, name: name, description: desc })
  })
  .then(res => res.json())
  .then(res => {
    if (!res.success) throw new Error(res.error || 'Failed to save role.');
    showToast(res.message, 'success');
    closeRoleModal();
    loadInitialData();
  })
  .catch(err => showToast(err.message, 'error'))
  .finally(() => btn.disabled = false);
}

function showRoleConfirmModal(message, confirmText, onConfirm) {
  let modal = document.getElementById('roleConfirmModal');
  if (!modal) {
    modal = document.createElement('div');
    modal.id = 'roleConfirmModal';
    modal.className = 'fixed inset-0 z-[70] hidden';
    modal.innerHTML = `
      <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm" id="roleConfirmBackdrop"></div>
      <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden z-10 border border-slate-100">
          <div class="px-5 py-4 border-b border-slate-100 bg-rose-50/60 flex items-center gap-2.5">
            <i class="fa fa-triangle-exclamation text-rose-500"></i>
            <h3 class="text-sm font-bold text-slate-800 m-0">Confirm Action</h3>
          </div>
          <div class="p-5 text-xs text-slate-600 whitespace-pre-line" id="roleConfirmMessage"></div>
          <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
            <button type="button" id="roleConfirmCancel" class="px-3.5 py-1.5 text-xs font-semibold text-slate-600 bg-white border border-slate-200 hover:bg-slate-100 rounded-xl">Cancel</button>
            <button type="button" id="roleConfirmOk" class="px-4 py-1.5 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-xl">Confirm</button>
          </div>
        </div>
      </div>
    `;
    document.body.appendChild(modal);
  }
  document.getElementById('roleConfirmMessage').textContent = message;
  document.getElementById('roleConfirmOk').textContent = confirmText || 'Confirm';
  modal.classList.remove('hidden');

  const close = () => modal.classList.add('hidden');
  document.getElementById('roleConfirmBackdrop').onclick = close;
  document.getElementById('roleConfirmCancel').onclick = close;
  document.getElementById('roleConfirmOk').onclick = () => {
    close();
    onConfirm();
  };
}

function deleteRole(id, name) {
  showRoleConfirmModal(`Are you sure you want to delete role "${name}"?`, 'Delete Role', () => {
  fetch('../api/settings/roles.php?action=delete', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: id })
  })
  .then(res => res.json())
  .then(res => {
    if (!res.success) throw new Error(res.error || 'Delete failed.');
    showToast(res.message, 'success');
    loadInitialData();
  })
  .catch(err => showToast(err.message, 'error'));
  });
}

document.addEventListener('DOMContentLoaded', () => loadInitialData());
</script>
