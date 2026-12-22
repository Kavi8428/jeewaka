<?php
// pages/system/settings/clinic-master.php - Clinical Master Data (Allergies & Conditions)
$pageTitle = "Clinical Master Data";
$extraHead = '
  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
';
?>

<div class="space-y-5">

  <!-- Breadcrumb & Top Bar -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
      <div class="flex items-center gap-2 text-xs text-slate-400 font-semibold mb-1">
        <a href="index.php?page=system/settings" class="hover:text-blue-600 transition-colors">System Settings</a>
        <i class="fa fa-chevron-right text-[10px]"></i>
        <span class="text-slate-700">Clinical Master Data</span>
      </div>
      <h1 class="text-xl font-bold text-slate-800 leading-tight">Clinical Master Data Catalogs</h1>
      <p class="text-xs text-slate-500 mt-0.5">Master catalogs for drug/substance allergies and chronic medical history conditions</p>
    </div>

    <div>
      <a
        href="index.php?page=system/settings"
        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors shadow-sm"
      >
        <i class="fa fa-arrow-left text-xs"></i> Back to Settings
      </a>
    </div>
  </div>

  <!-- Dual Catalogs Grid -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

    <!-- Allergies Catalog Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <div>
          <h3 class="text-base font-bold text-slate-800 m-0">Allergies Master Catalog</h3>
          <p class="text-xs text-slate-500 m-0">Drug, food, and environmental allergy definitions</p>
        </div>
        <button
          onclick="openCatalogModal('allergy', 0)"
          class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition-colors flex items-center gap-1"
        >
          <i class="fa fa-plus text-xs"></i> Add Allergy
        </button>
      </div>

      <div class="overflow-x-auto max-h-96 overflow-y-auto">
        <table class="w-full text-xs text-left whitespace-nowrap">
          <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[11px] border-y border-slate-200 sticky top-0">
            <tr>
              <th class="px-4 py-3">Allergy Name</th>
              <th class="px-4 py-3 text-center">Linked Patients</th>
              <th class="px-4 py-3 text-center" style="width:90px;">Actions</th>
            </tr>
          </thead>
          <tbody id="allergyTbody" class="divide-y divide-slate-100">
            <!-- Injected via JS -->
          </tbody>
        </table>
      </div>
    </div>

    <!-- Chronic Conditions Catalog Card -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4">
      <div class="flex items-center justify-between pb-3 border-b border-slate-100">
        <div>
          <h3 class="text-base font-bold text-slate-800 m-0">Chronic Conditions Catalog</h3>
          <p class="text-xs text-slate-500 m-0">Chronic diseases & medical history definitions</p>
        </div>
        <button
          onclick="openCatalogModal('condition', 0)"
          class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl transition-colors flex items-center gap-1"
        >
          <i class="fa fa-plus text-xs"></i> Add Condition
        </button>
      </div>

      <div class="overflow-x-auto max-h-96 overflow-y-auto">
        <table class="w-full text-xs text-left whitespace-nowrap">
          <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[11px] border-y border-slate-200 sticky top-0">
            <tr>
              <th class="px-4 py-3">Condition Name</th>
              <th class="px-4 py-3 text-center">Linked Patients</th>
              <th class="px-4 py-3 text-center" style="width:90px;">Actions</th>
            </tr>
          </thead>
          <tbody id="conditionTbody" class="divide-y divide-slate-100">
            <!-- Injected via JS -->
          </tbody>
        </table>
      </div>
    </div>

  </div>

</div>

<!-- Catalog Modal -->
<div id="catalogModal" class="fixed inset-0 z-50 hidden">
  <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" onclick="closeCatalogModal()"></div>
  <div class="fixed inset-0 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden transform transition-all flex flex-col z-10">
      <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-800 m-0" id="catalogModalTitle">Manage Catalog Item</h3>
        <button onclick="closeCatalogModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-full hover:bg-slate-200/50 transition-colors">
          <i class="fa fa-xmark text-sm"></i>
        </button>
      </div>

      <form id="catalogForm" onsubmit="handleCatalogSubmit(event)" class="p-6 space-y-4">
        <input type="hidden" id="catalogType" value="">
        <input type="hidden" id="catalogId" value="0">

        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Name <span class="text-rose-500">*</span></label>
          <input type="text" id="catalogName" required placeholder="Enter name..." class="w-full px-3 py-2 text-xs font-medium rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Description / Clinical Notes</label>
          <textarea id="catalogDescription" rows="3" placeholder="Optional description..." class="w-full px-3 py-2 text-xs font-medium rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500"></textarea>
        </div>
        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
          <button type="button" onclick="closeCatalogModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl">Cancel</button>
          <button type="submit" id="btnSaveCatalog" class="px-5 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-xl">Save Catalog Entry</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div id="toastContainer" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

<script>
let allergiesList = [];
let conditionsList = [];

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

function loadClinicalCatalogs() {
  fetch('../api/settings/get.php?_t=' + Date.now())
    .then(res => res.json())
    .then(res => {
      if (!res.success) return;
      allergiesList = res.allergies || [];
      conditionsList = res.medical_conditions || [];
      renderAllergies();
      renderConditions();
    })
    .catch(err => console.error(err));
}

function renderAllergies() {
  const tbody = document.getElementById('allergyTbody');
  tbody.innerHTML = '';
  if (allergiesList.length === 0) {
    tbody.innerHTML = '<tr><td colspan="3" class="text-center py-6 text-slate-400">No allergies in catalog</td></tr>';
    return;
  }
  allergiesList.forEach(item => {
    const tr = document.createElement('tr');
    tr.className = 'hover:bg-slate-50 transition-colors';
    tr.innerHTML = `
      <td class="px-4 py-3 font-bold text-slate-800">${item.name}</td>
      <td class="px-4 py-3 text-center"><span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 font-bold text-[11px] border border-rose-200">${item.patient_count} patients</span></td>
      <td class="px-4 py-3 text-center">
        <button onclick="openCatalogModal('allergy', ${item.id})" class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg"><i class="fa fa-pen-to-square"></i></button>
        <button onclick="deleteCatalogItem('allergy', ${item.id}, '${escapeQuotes(item.name)}')" class="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg ml-1"><i class="fa fa-trash-can"></i></button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

function renderConditions() {
  const tbody = document.getElementById('conditionTbody');
  tbody.innerHTML = '';
  if (conditionsList.length === 0) {
    tbody.innerHTML = '<tr><td colspan="3" class="text-center py-6 text-slate-400">No conditions in catalog</td></tr>';
    return;
  }
  conditionsList.forEach(item => {
    const tr = document.createElement('tr');
    tr.className = 'hover:bg-slate-50 transition-colors';
    tr.innerHTML = `
      <td class="px-4 py-3 font-bold text-slate-800">${item.name}</td>
      <td class="px-4 py-3 text-center"><span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-bold text-[11px] border border-indigo-200">${item.patient_count} patients</span></td>
      <td class="px-4 py-3 text-center">
        <button onclick="openCatalogModal('condition', ${item.id})" class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg"><i class="fa fa-pen-to-square"></i></button>
        <button onclick="deleteCatalogItem('condition', ${item.id}, '${escapeQuotes(item.name)}')" class="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg ml-1"><i class="fa fa-trash-can"></i></button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

function escapeQuotes(str) {
  return (str || '').replace(/'/g, "\\'");
}

function openCatalogModal(type, id = 0) {
  document.getElementById('catalogType').value = type;
  document.getElementById('catalogId').value = id;

  let item = null;
  if (type === 'allergy') {
    item = allergiesList.find(x => x.id === id);
    document.getElementById('catalogModalTitle').textContent = id > 0 ? 'Edit Allergy' : 'Add New Allergy';
  } else {
    item = conditionsList.find(x => x.id === id);
    document.getElementById('catalogModalTitle').textContent = id > 0 ? 'Edit Medical Condition' : 'Add New Medical Condition';
  }

  document.getElementById('catalogName').value = item ? item.name : '';
  document.getElementById('catalogDescription').value = item ? (item.description || '') : '';
  document.getElementById('catalogModal').classList.remove('hidden');
}

function closeCatalogModal() {
  document.getElementById('catalogModal').classList.add('hidden');
}

function handleCatalogSubmit(e) {
  e.preventDefault();
  const type = document.getElementById('catalogType').value;
  const id   = parseInt(document.getElementById('catalogId').value, 10);
  const name = document.getElementById('catalogName').value.trim();
  const desc = document.getElementById('catalogDescription').value.trim();

  const endpoint = type === 'allergy' ? '../api/settings/allergies.php' : '../api/settings/conditions.php';

  const btn = document.getElementById('btnSaveCatalog');
  btn.disabled = true;

  fetch(endpoint, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: id, name: name, description: desc })
  })
  .then(res => res.json())
  .then(res => {
    if (!res.success) throw new Error(res.error || 'Failed to save catalog item.');
    showToast(res.message, 'success');
    closeCatalogModal();
    loadClinicalCatalogs();
  })
  .catch(err => showToast(err.message, 'error'))
  .finally(() => btn.disabled = false);
}

function deleteCatalogItem(type, id, name) {
  if (!confirm(`Are you sure you want to delete "${name}" from catalog?`)) return;

  const endpoint = type === 'allergy' ? '../api/settings/allergies.php?action=delete' : '../api/settings/conditions.php?action=delete';

  fetch(endpoint, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: id })
  })
  .then(res => res.json())
  .then(res => {
    if (!res.success) throw new Error(res.error || 'Delete failed.');
    showToast(res.message, 'success');
    loadClinicalCatalogs();
  })
  .catch(err => showToast(err.message, 'error'));
}

document.addEventListener('DOMContentLoaded', () => loadClinicalCatalogs());
</script>
