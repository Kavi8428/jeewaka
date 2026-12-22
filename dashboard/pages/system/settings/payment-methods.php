<?php
// pages/system/settings/payment-methods.php - Payment Methods & Billing Channels
$pageTitle = "Payment Methods";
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
        <span class="text-slate-700">Payment Methods</span>
      </div>
      <h1 class="text-xl font-bold text-slate-800 leading-tight">Payment Methods & Billing Channels</h1>
      <p class="text-xs text-slate-500 mt-0.5">Configure cashier billing settlement channels (Cash, Card, Combined, Bank Transfer, Insurance)</p>
    </div>

    <div class="flex items-center gap-2">
      <button
        onclick="openPmModal(0)"
        class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition-colors flex items-center gap-1.5"
      >
        <i class="fa fa-plus text-xs"></i> Add Payment Channel
      </button>
      <a
        href="index.php?page=system/settings"
        class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors shadow-sm"
      >
        <i class="fa fa-arrow-left text-xs"></i> Back
      </a>
    </div>
  </div>

  <!-- Table Card -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4">
    <div class="overflow-x-auto">
      <table class="w-full text-xs text-left whitespace-nowrap">
        <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[11px] border-y border-slate-200">
          <tr>
            <th class="px-4 py-3 text-center" style="width:50px;">#</th>
            <th class="px-4 py-3">Channel Name</th>
            <th class="px-4 py-3">Description</th>
            <th class="px-4 py-3 text-center">Billing Transactions</th>
            <th class="px-4 py-3 text-center" style="width:110px;">Actions</th>
          </tr>
        </thead>
        <tbody id="pmTbody" class="divide-y divide-slate-100">
          <!-- Injected via JS -->
        </tbody>
      </table>
    </div>
  </div>

</div>

<!-- Modal -->
<div id="pmModal" class="fixed inset-0 z-50 hidden">
  <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" onclick="closePmModal()"></div>
  <div class="fixed inset-0 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden transform transition-all flex flex-col z-10">
      <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-800 m-0" id="pmModalTitle">Add Payment Channel</h3>
        <button onclick="closePmModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-full hover:bg-slate-200/50 transition-colors">
          <i class="fa fa-xmark text-sm"></i>
        </button>
      </div>

      <form id="pmForm" onsubmit="handlePmSubmit(event)" class="p-6 space-y-4">
        <input type="hidden" id="pmId" value="0">
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Method Name <span class="text-rose-500">*</span></label>
          <input type="text" id="pmName" required placeholder="e.g. Card Payment or Bank Transfer" class="w-full px-3 py-2 text-xs font-medium rounded-xl border border-slate-200 focus:ring-2 focus:ring-emerald-500">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-700 mb-1">Description</label>
          <textarea id="pmDescription" rows="3" placeholder="Payment channel details..." class="w-full px-3 py-2 text-xs font-medium rounded-xl border border-slate-200 focus:ring-2 focus:ring-emerald-500"></textarea>
        </div>
        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
          <button type="button" onclick="closePmModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-xl">Cancel</button>
          <button type="submit" id="btnSavePm" class="px-5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl">Save Channel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div id="toastContainer" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

<script>
let pmList = [];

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

function loadPaymentMethods() {
  fetch('../api/settings/get.php?_t=' + Date.now())
    .then(res => res.json())
    .then(res => {
      if (!res.success) return;
      pmList = res.payment_methods || [];
      renderPaymentMethods();
    })
    .catch(err => console.error(err));
}

function renderPaymentMethods() {
  const tbody = document.getElementById('pmTbody');
  tbody.innerHTML = '';
  if (pmList.length === 0) {
    tbody.innerHTML = '<tr><td colspan="5" class="text-center py-8 text-slate-400">No payment methods found</td></tr>';
    return;
  }
  pmList.forEach((item, idx) => {
    const tr = document.createElement('tr');
    tr.className = 'hover:bg-slate-50 transition-colors';
    tr.innerHTML = `
      <td class="px-4 py-3 text-center text-slate-400 font-mono">${idx + 1}</td>
      <td class="px-4 py-3 font-bold text-slate-800 uppercase">${item.name}</td>
      <td class="px-4 py-3 text-slate-500">${item.description || '-'}</td>
      <td class="px-4 py-3 text-center"><span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[11px] border border-emerald-200">${item.usage_count} bills</span></td>
      <td class="px-4 py-3 text-center">
        <button onclick="openPmModal(${item.id})" class="p-1.5 text-blue-600 hover:bg-blue-50 rounded-lg"><i class="fa fa-pen-to-square"></i></button>
        <button onclick="deletePm(${item.id}, '${escapeQuotes(item.name)}')" class="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg ml-1"><i class="fa fa-trash-can"></i></button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

function escapeQuotes(str) {
  return (str || '').replace(/'/g, "\\'");
}

function openPmModal(id = 0) {
  document.getElementById('pmId').value = id;
  const item = pmList.find(x => x.id === id);
  document.getElementById('pmModalTitle').textContent = id > 0 ? 'Edit Payment Channel' : 'Add Payment Channel';
  document.getElementById('pmName').value = item ? item.name : '';
  document.getElementById('pmDescription').value = item ? (item.description || '') : '';
  document.getElementById('pmModal').classList.remove('hidden');
}

function closePmModal() {
  document.getElementById('pmModal').classList.add('hidden');
}

function handlePmSubmit(e) {
  e.preventDefault();
  const id = parseInt(document.getElementById('pmId').value, 10);
  const name = document.getElementById('pmName').value.trim();
  const desc = document.getElementById('pmDescription').value.trim();

  const btn = document.getElementById('btnSavePm');
  btn.disabled = true;

  fetch('../api/settings/payment-methods.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: id, name: name, description: desc })
  })
  .then(res => res.json())
  .then(res => {
    if (!res.success) throw new Error(res.error || 'Failed to save payment method.');
    showToast(res.message, 'success');
    closePmModal();
    loadPaymentMethods();
  })
  .catch(err => showToast(err.message, 'error'))
  .finally(() => btn.disabled = false);
}

function deletePm(id, name) {
  if (!confirm(`Are you sure you want to delete payment method "${name}"?`)) return;
  fetch('../api/settings/payment-methods.php?action=delete', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: id })
  })
  .then(res => res.json())
  .then(res => {
    if (!res.success) throw new Error(res.error || 'Delete failed.');
    showToast(res.message, 'success');
    loadPaymentMethods();
  })
  .catch(err => showToast(err.message, 'error'));
}

document.addEventListener('DOMContentLoaded', () => loadPaymentMethods());
</script>
