<?php
// pages/system/settings/duplicate-medicines.php - Inspect and delete duplicate medicines (Admin only)
$pageTitle = "Duplicate Medicines Cleanup";
$isAdmin = (isset($userRole) && strtolower($userRole) === 'admin');
?>

<div class="space-y-6">
  <!-- Header -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="flex items-center gap-3.5">
        <a href="index.php?page=system/settings" class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition-colors">
          <i class="fa fa-arrow-left"></i>
        </a>
        <div>
          <h1 class="text-xl font-black text-slate-800 tracking-tight">Duplicate Medicines Cleanup</h1>
          <p class="text-xs text-slate-500 mt-0.5">Inspect duplicated medicines from migration and safely delete unwanted entries.</p>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <button id="btn-auto-merge" onclick="autoMergeDuplicates()" class="flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition-colors shadow-sm">
          <i class="fa fa-code-merge text-xs"></i> Auto-Merge Migration Duplicates
        </button>
        <button onclick="loadDuplicates()" class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition-colors shadow-sm">
          <i class="fa fa-rotate text-xs"></i> Scan Duplicates
        </button>
      </div>
    </div>
  </div>

  <?php if (!$isAdmin): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 rounded-2xl p-6 text-sm font-medium">
      Permission denied. Only administrators can inspect and delete duplicate medicines.
    </div>
  <?php else: ?>
    <!-- Filter & Summary -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="text-xs text-slate-600 font-medium" id="dup-summary">Scanning database for duplicates...</div>
      <input type="text" id="dup-search" oninput="renderGroups()" placeholder="Filter by medicine name..." class="w-full sm:w-64 px-3 py-2 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none">
    </div>

    <!-- Floating Bulk Delete Button -->
    <button id="btn-delete-selected" onclick="deleteSelectedDuplicates()" disabled class="fixed bottom-6 right-6 z-50 px-4 py-2.5 bg-red-600 hover:bg-red-700 disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs font-bold rounded-xl transition-colors shadow-xl flex items-center gap-2">
      <i class="fa fa-trash-can"></i>
      <span id="btn-delete-selected-label">Delete Selected (0)</span>
    </button>

    <!-- Groups Container -->
    <div id="dup-groups-container" class="space-y-4">
      <div class="bg-white rounded-2xl border border-slate-100 p-8 text-center text-slate-400 text-sm">
        Loading duplicate groups...
      </div>
    </div>
  <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
<script>
let allGroups = [];

function escapeHtml(str) {
  if (str === null || str === undefined) return '';
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

async function loadDuplicates() {
  const container = document.getElementById('dup-groups-container');
  const summary = document.getElementById('dup-summary');
  container.innerHTML = '<div class="bg-white rounded-2xl border border-slate-100 p-8 text-center text-slate-400 text-sm">Scanning...</div>';

  try {
    const res = await fetch('/jmc/api/medicine/duplicates.php');
    const data = await res.json();
    if (!data.success) {
      container.innerHTML = `<div class="bg-red-50 border border-red-200 text-red-700 rounded-2xl p-6 text-sm">${escapeHtml(data.error || 'Failed to load duplicates')}</div>`;
      return;
    }
    allGroups = data.groups || [];
    summary.textContent = `Found ${allGroups.length} duplicate group(s).`;
    renderGroups();
  } catch (err) {
    container.innerHTML = `<div class="bg-red-50 border border-red-200 text-red-700 rounded-2xl p-6 text-sm">Error: ${escapeHtml(err.message)}</div>`;
  }
}

function renderGroups() {
  const container = document.getElementById('dup-groups-container');
  const q = (document.getElementById('dup-search').value || '').trim().toLowerCase();

  const filtered = q
    ? allGroups.filter(g => g.base_name.toLowerCase().includes(q) || g.items.some(i => i.name.toLowerCase().includes(q)))
    : allGroups;

  if (filtered.length === 0) {
    container.innerHTML = '<div class="bg-white rounded-2xl border border-slate-100 p-8 text-center text-slate-500 text-sm">No duplicate medicines found.</div>';
    return;
  }

  container.innerHTML = filtered.map((group, gIdx) => {
    const rows = group.items.map(item => `
      <tr class="border-t border-slate-100 hover:bg-slate-50/60">
        <td class="px-4 py-3 text-center">
          <input type="checkbox" class="dup-item-cb w-4 h-4 rounded border-slate-300 text-red-600 focus:ring-red-500 cursor-pointer" value="${item.id}" data-group="${gIdx}" onchange="updateBulkDeleteButton()">
        </td>
        <td class="px-4 py-3 font-mono text-xs text-slate-500">#${item.id}</td>
        <td class="px-4 py-3 text-xs font-bold text-slate-800">${escapeHtml(item.name)}</td>
        <td class="px-4 py-3 text-xs text-slate-600">${escapeHtml(item.brand_names || '-')}</td>
        <td class="px-4 py-3 text-xs text-slate-600">${escapeHtml(item.category || '-')}</td>
        <td class="px-4 py-3 text-xs text-right font-mono ${item.stock_qty > 0 ? 'text-emerald-700 font-bold' : 'text-red-500'}">${item.stock_qty}</td>
        <td class="px-4 py-3 text-xs text-right font-mono text-slate-600">${item.grn_count}</td>
        <td class="px-4 py-3 text-xs text-center">
          <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold ${item.status === 'Active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'}">
            ${escapeHtml(item.status || 'Active')}
          </span>
        </td>
        <td class="px-4 py-3 text-right">
          <button onclick="deleteDuplicate(${item.id})" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 rounded-lg text-xs font-bold transition-colors">
            <i class="fa fa-trash-can mr-1"></i> Delete
          </button>
        </td>
      </tr>
    `).join('');

    return `
      <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="text-xs font-extrabold text-slate-800">${escapeHtml(group.base_name)}</span>
            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold">${escapeHtml(group.reason)}</span>
          </div>
          <span class="text-[11px] text-slate-500 font-medium">${group.items.length} entries</span>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="text-[11px] font-bold text-slate-500 uppercase bg-white border-b border-slate-100">
                <th class="px-4 py-2.5 w-10 text-center">
                  <input type="checkbox" title="Select all in group" class="w-4 h-4 rounded border-slate-300 text-red-600 focus:ring-red-500 cursor-pointer" onchange="toggleGroupCheckboxes(${gIdx}, this.checked)">
                </th>
                <th class="px-4 py-2.5">ID</th>
                <th class="px-4 py-2.5">Medicine Name</th>
                <th class="px-4 py-2.5">Brand(s)</th>
                <th class="px-4 py-2.5">Category</th>
                <th class="px-4 py-2.5 text-right">Stock Qty</th>
                <th class="px-4 py-2.5 text-right">GRN Items</th>
                <th class="px-4 py-2.5 text-center">Status</th>
                <th class="px-4 py-2.5 text-right">Action</th>
              </tr>
            </thead>
            <tbody>${rows}</tbody>
          </table>
        </div>
      </div>
    `;
  }).join('');
  updateBulkDeleteButton();
}

function toggleGroupCheckboxes(groupIdx, checked) {
  document.querySelectorAll(`.dup-item-cb[data-group="${groupIdx}"]`).forEach(cb => {
    cb.checked = checked;
  });
  updateBulkDeleteButton();
}

function updateBulkDeleteButton() {
  const checkedCount = document.querySelectorAll('.dup-item-cb:checked').length;
  const btn = document.getElementById('btn-delete-selected');
  const label = document.getElementById('btn-delete-selected-label');
  if (btn && label) {
    btn.disabled = checkedCount === 0;
    label.textContent = `Delete Selected (${checkedCount})`;
  }
}

async function deleteSelectedDuplicates() {
  const selectedIds = Array.from(document.querySelectorAll('.dup-item-cb:checked')).map(cb => parseInt(cb.value, 10)).filter(id => id > 0);
  if (selectedIds.length === 0) return;

  if (!confirm(`Are you sure you want to permanently delete ${selectedIds.length} selected duplicate medicine(s)?`)) return;

  const btn = document.getElementById('btn-delete-selected');
  btn.disabled = true;

  try {
    const res = await fetch('/jmc/api/medicine/duplicates.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ids: selectedIds })
    });
    const data = await res.json();
    if (data.success) {
      const deletedSet = new Set((data.deleted_ids || selectedIds).map(Number));
      allGroups = allGroups
        .map(g => ({ ...g, items: g.items.filter(i => !deletedSet.has(i.id)) }))
        .filter(g => g.items.length > 1);
      document.getElementById('dup-summary').textContent = `Found ${allGroups.length} duplicate group(s).`;
      renderGroups();
      if (data.errors && data.errors.length > 0) {
        alert('Some items could not be deleted:\n' + data.errors.join('\n'));
      }
    } else {
      alert(data.error || 'Failed to delete selected medicines.');
      updateBulkDeleteButton();
    }
  } catch (err) {
    alert('Error: ' + err.message);
    updateBulkDeleteButton();
  }
}

async function deleteDuplicate(id) {
  let name = `ID #${id}`;
  for (const g of allGroups) {
    const found = g.items.find(i => i.id === id);
    if (found) { name = found.name; break; }
  }
  if (!confirm(`Are you sure you want to permanently delete "${name}" (ID #${id})?`)) return;

  try {
    const res = await fetch('/jmc/api/medicine/duplicates.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id })
    });
    const data = await res.json();
    if (data.success) {
      allGroups = allGroups
        .map(g => ({ ...g, items: g.items.filter(i => i.id !== id) }))
        .filter(g => g.items.length > 1);
      document.getElementById('dup-summary').textContent = `Found ${allGroups.length} duplicate group(s).`;
      renderGroups();
    } else {
      alert(data.error || 'Failed to delete medicine.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  }
}

async function autoMergeDuplicates() {
  if (!confirm('This will safely remap all GRN, stock, order forecast, rep item, and prescription references from duplicate "Auto-created from GRN / Order Forecast" medicines to their matching original medicine, and then delete the duplicate rows. Continue?')) {
    return;
  }

  const btn = document.getElementById('btn-auto-merge');
  const origHtml = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="fa fa-spinner fa-spin text-xs"></i> Merging...';

  try {
    const res = await fetch('/jmc/api/medicine/duplicates.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'merge_auto' })
    });
    const data = await res.json();
    if (data.success) {
      alert(data.message);
      await loadDuplicates();
    } else {
      alert(data.error || 'Auto-merge failed.');
    }
  } catch (err) {
    alert('Error: ' + err.message);
  } finally {
    btn.disabled = false;
    btn.innerHTML = origHtml;
  }
}

document.addEventListener('DOMContentLoaded', loadDuplicates);
</script>
<?php endif; ?>
