<?php
// pages/logs/index.php - System Audit Activity Logs & Forensic Responsibility Trail
$pageTitle = "Audit Activity Logs";
$extraHead = '
  <!-- FontAwesome & Tailwind -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <style>
    .badge-create { background-color: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .badge-update { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .badge-delete { background-color: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
    .badge-auth   { background-color: #faf5ff; color: #7e22ce; border: 1px solid #e9d5ff; }
    .badge-status { background-color: #fffbeeb; color: #b45309; border: 1px solid #fde68a; }
    .badge-system { background-color: #f8fafc; color: #475569; border: 1px solid #e2e8f0; }
    .diff-pre { background: #0f172a; color: #38bdf8; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 11px; padding: 1rem; border-radius: 0.75rem; overflow-x: auto; }
  </style>
';
?>

<div class="space-y-5">

  <!-- ── Top Header & Breadcrumb ───────────────────────────── -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
      <div class="flex items-center gap-2 text-xs text-slate-400 font-semibold mb-1">
        <a href="index.php?page=dashboard" class="hover:text-blue-600 transition-colors">Dashboard</a>
        <i class="fa fa-chevron-right text-[10px]"></i>
        <span class="text-slate-700">Activity Logs</span>
      </div>
      <h1 class="text-xl font-bold text-slate-800 leading-tight">System Audit & Activity Logs</h1>
      <p class="text-xs text-slate-500 mt-0.5">Comprehensive forensic log of all system transactions, user logins, and data modifications</p>
    </div>

    <div class="flex items-center gap-2">
      <button
        onclick="exportAuditLogs()"
        class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl shadow-sm transition-colors flex items-center gap-2"
      >
        <i class="fa fa-file-csv text-xs text-emerald-400"></i> Export CSV
      </button>
      <button
        onclick="loadLogs()"
        class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors shadow-sm"
        title="Refresh Data"
      >
        <i class="fa fa-arrows-rotate text-xs"></i>
      </button>
    </div>
  </div>

  <!-- ── Metric Cards ─────────────────────────────────────── -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
    
    <!-- Card 1: Today's Actions -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm flex items-center gap-3.5">
      <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shrink-0">
        <i class="fa-solid fa-clock-rotate-left"></i>
      </div>
      <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Today's Operations</span>
        <span class="text-xl font-extrabold text-slate-800 leading-tight" id="statToday">-</span>
      </div>
    </div>

    <!-- Card 2: Critical Actions -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm flex items-center gap-3.5">
      <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg shrink-0">
        <i class="fa-solid fa-triangle-exclamation"></i>
      </div>
      <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Critical Deletions / Updates (30D)</span>
        <span class="text-xl font-extrabold text-slate-800 leading-tight" id="statCritical">-</span>
      </div>
    </div>

    <!-- Card 3: Active Operators -->
    <div class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm flex items-center gap-3.5">
      <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
        <i class="fa-solid fa-user-shield"></i>
      </div>
      <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Active Operators (7D)</span>
        <span class="text-xl font-extrabold text-slate-800 leading-tight" id="statOperators">-</span>
      </div>
    </div>

  </div>

  <!-- ── Filter & Search Toolbar ──────────────────────────── -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 space-y-3">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3">
      
      <!-- Search Input -->
      <div class="lg:col-span-2 relative">
        <i class="fa fa-magnifying-glass absolute left-3.5 top-3 text-slate-400 text-xs"></i>
        <input
          type="text"
          id="searchInput"
          oninput="handleSearchInput()"
          placeholder="Search by keyword, operator, record title or ID..."
          class="w-full pl-9 pr-3 py-2 text-xs font-medium rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 text-slate-800"
        />
      </div>

      <!-- Module Filter -->
      <div>
        <select id="filterModule" onchange="loadLogs(1)" class="w-full px-3 py-2 text-xs font-semibold rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 text-slate-700 bg-white">
          <option value="ALL">All Modules</option>
          <option value="AUTH">Authentication / Security</option>
          <option value="USERS">User Management</option>
          <option value="PATIENTS">Patients Registry</option>
          <option value="INVENTORY">Inventory & Stock</option>
          <option value="GRN">Goods Received (GRN)</option>
          <option value="SETTINGS">System Settings</option>
          <option value="BILLING">Pharmacy & Cashier</option>
          <option value="SYSTEM">System Telemetry</option>
        </select>
      </div>

      <!-- Action Filter -->
      <div>
        <select id="filterAction" onchange="loadLogs(1)" class="w-full px-3 py-2 text-xs font-semibold rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 text-slate-700 bg-white">
          <option value="ALL">All Action Types</option>
          <option value="CREATE">CREATE (Addition)</option>
          <option value="UPDATE">UPDATE (Edit)</option>
          <option value="DELETE">DELETE (Removal)</option>
          <option value="LOGIN">LOGIN (Auth)</option>
          <option value="LOGOUT">LOGOUT (Auth)</option>
          <option value="STATUS_CHANGE">STATUS_CHANGE</option>
        </select>
      </div>

      <!-- Date Range Filter -->
      <div>
        <select id="filterRange" onchange="handleRangeChange()" class="w-full px-3 py-2 text-xs font-semibold rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 text-slate-700 bg-white">
          <option value="all">All Time</option>
          <option value="today">Today</option>
          <option value="yesterday">Yesterday</option>
          <option value="7days">Last 7 Days</option>
          <option value="month">Last 30 Days</option>
          <option value="custom">Custom Date Range</option>
        </select>
      </div>

    </div>

    <!-- Custom Date Range Row -->
    <div id="customDateRow" class="hidden pt-2 border-t border-slate-100 flex flex-wrap items-center gap-3 text-xs">
      <div class="flex items-center gap-2">
        <span class="text-slate-500 font-semibold">From:</span>
        <input type="date" id="filterFromDate" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs text-slate-700">
      </div>
      <div class="flex items-center gap-2">
        <span class="text-slate-500 font-semibold">To:</span>
        <input type="date" id="filterToDate" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs text-slate-700">
      </div>
      <button onclick="loadLogs(1)" class="px-3 py-1.5 bg-blue-600 text-white font-bold rounded-lg hover:bg-blue-700 transition-colors">
        Apply Range
      </button>
    </div>
  </div>

  <!-- ── Audit Table Card ─────────────────────────────────── -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 space-y-4">
    
    <div class="flex items-center justify-between">
      <div class="text-xs text-slate-500">
        Showing <span id="showingCount" class="font-bold text-slate-800">0</span> of <span id="totalCount" class="font-bold text-slate-800">0</span> activity records
      </div>
      
      <div class="flex items-center gap-2 text-xs">
        <span class="text-slate-400 font-semibold">Rows per page:</span>
        <select id="limitSelect" onchange="loadLogs(1)" class="px-2 py-1 rounded-lg border border-slate-200 font-semibold text-slate-700">
          <option value="25">25</option>
          <option value="50">50</option>
          <option value="100">100</option>
        </select>
      </div>
    </div>

    <div class="overflow-x-auto overflow-y-auto max-h-[58vh] rounded-xl border border-slate-200">
      <table class="w-full text-xs text-left whitespace-nowrap border-collapse">
        <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[11px] border-b border-slate-200 sticky top-0 z-10 shadow-sm">
          <tr>
            <th class="px-4 py-3 bg-slate-50" style="width: 80px;">Log ID</th>
            <th class="px-4 py-3 bg-slate-50" style="width: 170px;">Timestamp (SLST)</th>
            <th class="px-4 py-3 bg-slate-50" style="width: 180px;">Operator / Staff</th>
            <th class="px-4 py-3 bg-slate-50 text-center" style="width: 120px;">Action & Module</th>
            <th class="px-4 py-3 bg-slate-50">Narrative Description & Target Record</th>
            <th class="px-4 py-3 bg-slate-50 text-center" style="width: 130px;">IP Address</th>
            <th class="px-4 py-3 bg-slate-50 text-center" style="width: 90px;">Forensics</th>
          </tr>
        </thead>
        <tbody id="logsTbody" class="divide-y divide-slate-100 bg-white">
          <!-- Injected via JS -->
        </tbody>
      </table>
    </div>

    <!-- Pagination Controls -->
    <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3">
      <div class="text-xs text-slate-500" id="paginationInfo">
        Page 1 of 1
      </div>
      <div class="flex items-center gap-1.5" id="paginationBtns">
        <!-- Buttons injected via JS -->
      </div>
    </div>

  </div>

</div>

<!-- ── Forensic Diff Inspector Modal ────────────────────── -->
<div id="diffModal" class="fixed inset-0 z-50 hidden">
  <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity" onclick="closeDiffModal()"></div>
  <div class="fixed inset-0 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden transform transition-all flex flex-col z-10 max-h-[85vh]">
      
      <!-- Modal Header -->
      <div class="px-6 py-4 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center">
            <i class="fa fa-microscope text-sm"></i>
          </div>
          <div>
            <h3 class="text-sm font-bold text-slate-800 m-0" id="diffModalTitle">Audit Log Forensics</h3>
            <span class="text-[11px] text-slate-400 block" id="diffModalSub">Log Entry Inspection</span>
          </div>
        </div>
        <button onclick="closeDiffModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-full hover:bg-slate-200/50 transition-colors">
          <i class="fa fa-xmark text-base"></i>
        </button>
      </div>

      <!-- Modal Body -->
      <div class="p-6 overflow-y-auto space-y-4 text-xs">
        
        <!-- Summary Box -->
        <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-200/80 space-y-1.5">
          <div class="flex items-center justify-between text-slate-500 font-semibold text-[11px]">
            <span id="diffModalOperator">Operator: -</span>
            <span id="diffModalTime">Timestamp: -</span>
          </div>
          <p class="text-xs font-bold text-slate-800 m-0" id="diffModalDesc">-</p>
          <div class="text-[11px] text-slate-500 font-mono pt-1 border-t border-slate-200/60 flex items-center justify-between">
            <span id="diffModalIp">IP: -</span>
            <span id="diffModalTarget">Target: -</span>
          </div>
        </div>

        <!-- Before / After Panels -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <span class="block text-xs font-bold text-rose-600 mb-1 flex items-center gap-1.5">
              <i class="fa fa-circle-minus"></i> Before Snapshot (Old Values)
            </span>
            <pre class="diff-pre" id="diffOldPre">No previous snapshot data</pre>
          </div>
          <div>
            <span class="block text-xs font-bold text-emerald-600 mb-1 flex items-center gap-1.5">
              <i class="fa fa-circle-plus"></i> After Snapshot (New Values)
            </span>
            <pre class="diff-pre" id="diffNewPre">No new snapshot data</pre>
          </div>
        </div>

        <!-- Device User Agent -->
        <div>
          <span class="block text-xs font-bold text-slate-700 mb-1">User Agent Header</span>
          <div class="p-2.5 bg-slate-100 rounded-lg text-[11px] font-mono text-slate-600 break-all" id="diffUserAgent">-</div>
        </div>

      </div>

      <!-- Modal Footer -->
      <div class="px-6 py-3 border-t border-slate-100 bg-slate-50/70 flex justify-end">
        <button onclick="closeDiffModal()" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold rounded-xl text-xs">
          Close Inspector
        </button>
      </div>

    </div>
  </div>
</div>

<script>
let currentPage = 1;
let searchTimer = null;

function loadLogs(page = 1) {
  currentPage = page;
  const search  = document.getElementById('searchInput').value.trim();
  const module  = document.getElementById('filterModule').value;
  const action  = document.getElementById('filterAction').value;
  const range   = document.getElementById('filterRange').value;
  const from    = document.getElementById('filterFromDate').value;
  const to      = document.getElementById('filterToDate').value;
  const limit   = document.getElementById('limitSelect').value;

  const url = `../api/logs/list.php?page=${page}&limit=${limit}&search=${encodeURIComponent(search)}&module=${encodeURIComponent(module)}&action=${encodeURIComponent(action)}&range=${encodeURIComponent(range)}&from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}&_t=${Date.now()}`;

  fetch(url)
    .then(res => res.json())
    .then(res => {
      if (!res.success) throw new Error(res.error || 'Failed to fetch logs.');
      
      // Update Telemetry Stats
      document.getElementById('statToday').textContent = (res.stats.total_today || 0).toLocaleString();
      document.getElementById('statCritical').textContent = (res.stats.critical_actions || 0).toLocaleString();
      document.getElementById('statOperators').textContent = (res.stats.active_operators || 0).toLocaleString();

      // Render Table
      renderTable(res.logs || []);
      
      // Render Pagination & Counts
      document.getElementById('showingCount').textContent = (res.logs || []).length;
      document.getElementById('totalCount').textContent = (res.total || 0).toLocaleString();
      renderPagination(res.page, res.total_pages);
    })
    .catch(err => {
      console.error(err);
      document.getElementById('logsTbody').innerHTML = `<tr><td colspan="7" class="text-center py-8 text-rose-500 font-semibold"><i class="fa fa-triangle-exclamation mr-1.5"></i> ${err.message}</td></tr>`;
    });
}

function renderTable(logs) {
  const tbody = document.getElementById('logsTbody');
  tbody.innerHTML = '';

  if (logs.length === 0) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-10 text-slate-400 font-medium">No activity audit logs matching criteria</td></tr>';
    return;
  }

  logs.forEach(item => {
    const tr = document.createElement('tr');
    tr.className = 'hover:bg-slate-50/80 transition-colors';

    // Action Badge Styling
    let badgeClass = 'badge-system';
    const act = (item.action || '').toUpperCase();
    if (act.includes('CREATE') || act.includes('ADD') || act.includes('INSERT')) badgeClass = 'badge-create';
    else if (act.includes('UPDATE') || act.includes('EDIT')) badgeClass = 'badge-update';
    else if (act.includes('DELETE') || act.includes('REMOVE') || act.includes('PURGE')) badgeClass = 'badge-delete';
    else if (act.includes('LOGIN') || act.includes('LOGOUT') || act.includes('AUTH')) badgeClass = 'badge-auth';
    else if (act.includes('STATUS')) badgeClass = 'badge-status';

    // Format Relative Time & SLST
    const formattedTime = formatTimestamp(item.created_at);

    tr.innerHTML = `
      <td class="px-4 py-3 font-mono font-bold text-slate-400 text-[11px]">#${item.id}</td>
      <td class="px-4 py-3">
        <span class="text-slate-800 font-bold text-xs block">${formattedTime.relative}</span>
        <span class="text-slate-400 text-[10px] block font-mono">${formattedTime.slst}</span>
      </td>
      <td class="px-4 py-3">
        <div class="flex items-center gap-2">
          <div class="w-7 h-7 rounded-full bg-slate-100 text-slate-700 font-extrabold text-[10px] flex items-center justify-center shrink-0 border border-slate-200">
            ${getInitials(item.user_name)}
          </div>
          <div class="overflow-hidden">
            <span class="text-xs font-bold text-slate-800 block truncate">${escapeHtml(item.user_name || 'System')}</span>
            <span class="text-[10px] text-slate-400 block font-semibold">${escapeHtml(item.user_role || 'System')}</span>
          </div>
        </div>
      </td>
      <td class="px-4 py-3 text-center">
        <span class="px-2.5 py-1 rounded-full font-extrabold text-[10px] uppercase inline-block ${badgeClass}">
          ${item.action}
        </span>
        <span class="text-[10px] text-slate-400 font-mono block mt-0.5">${item.module}</span>
      </td>
      <td class="px-4 py-3">
        <p class="text-xs text-slate-800 font-medium m-0 max-w-xl whitespace-normal leading-relaxed">
          ${escapeHtml(item.description)}
        </p>
        ${item.record_title || item.record_id ? `
          <div class="mt-1 flex items-center gap-1.5 text-[10px]">
            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono font-bold border border-slate-200">
              Ref: ${escapeHtml(item.record_title || ('ID ' + item.record_id))}
            </span>
          </div>
        ` : ''}
      </td>
      <td class="px-4 py-3 text-center font-mono text-[11px] text-slate-500">
        <span class="px-2 py-0.5 rounded bg-slate-50 border border-slate-200/80">${escapeHtml(item.ip_address)}</span>
      </td>
      <td class="px-4 py-3 text-center">
        ${item.has_diff ? `
          <button onclick="inspectDiff(${item.id})" class="px-2.5 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold rounded-lg text-[11px] transition-colors border border-blue-200">
            <i class="fa fa-eye mr-1"></i> Diff
          </button>
        ` : `<span class="text-slate-300 text-[10px]">-</span>`}
      </td>
    `;
    tbody.appendChild(tr);
  });
}

function renderPagination(current, totalPages) {
  document.getElementById('paginationInfo').textContent = `Page ${current} of ${totalPages || 1}`;
  const container = document.getElementById('paginationBtns');
  container.innerHTML = '';

  if (totalPages <= 1) return;

  // Prev Button
  const prevBtn = document.createElement('button');
  prevBtn.disabled = current <= 1;
  prevBtn.className = `px-2.5 py-1.5 rounded-lg text-xs font-bold ${current <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 bg-slate-100 hover:bg-slate-200'}`;
  prevBtn.innerHTML = '<i class="fa fa-chevron-left"></i>';
  prevBtn.onclick = () => loadLogs(current - 1);
  container.appendChild(prevBtn);

  // Next Button
  const nextBtn = document.createElement('button');
  nextBtn.disabled = current >= totalPages;
  nextBtn.className = `px-2.5 py-1.5 rounded-lg text-xs font-bold ${current >= totalPages ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 bg-slate-100 hover:bg-slate-200'}`;
  nextBtn.innerHTML = '<i class="fa fa-chevron-right"></i>';
  nextBtn.onclick = () => loadLogs(current + 1);
  container.appendChild(nextBtn);
}

function inspectDiff(id) {
  fetch(`../api/logs/details.php?id=${id}`)
    .then(res => res.json())
    .then(res => {
      if (!res.success) throw new Error(res.error || 'Log details not found');
      const l = res.log;

      document.getElementById('diffModalTitle').textContent = `Audit Log #${l.id} - ${l.action} (${l.module})`;
      document.getElementById('diffModalSub').textContent = `Record ID: ${l.record_id || 'N/A'}`;
      document.getElementById('diffModalOperator').textContent = `Operator: ${l.user_name} (${l.user_role})`;
      document.getElementById('diffModalTime').textContent = `Time: ${l.created_at}`;
      document.getElementById('diffModalDesc').textContent = l.description;
      document.getElementById('diffModalIp').textContent = `IP: ${l.ip_address}`;
      document.getElementById('diffModalTarget').textContent = `Target: ${l.record_title || l.record_id || '-'}`;
      document.getElementById('diffUserAgent').textContent = l.user_agent || 'Unknown';

      document.getElementById('diffOldPre').textContent = l.old_parsed ? JSON.stringify(l.old_parsed, null, 2) : 'No previous snapshot data';
      document.getElementById('diffNewPre').textContent = l.new_parsed ? JSON.stringify(l.new_parsed, null, 2) : 'No new snapshot data';

      document.getElementById('diffModal').classList.remove('hidden');
    })
    .catch(err => alert(err.message));
}

function closeDiffModal() {
  document.getElementById('diffModal').classList.add('hidden');
}

function handleSearchInput() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => loadLogs(1), 350);
}

function handleRangeChange() {
  const val = document.getElementById('filterRange').value;
  const customRow = document.getElementById('customDateRow');
  if (val === 'custom') {
    customRow.classList.remove('hidden');
  } else {
    customRow.classList.add('hidden');
    loadLogs(1);
  }
}

function exportAuditLogs() {
  const search  = document.getElementById('searchInput').value.trim();
  const module  = document.getElementById('filterModule').value;
  const action  = document.getElementById('filterAction').value;
  const range   = document.getElementById('filterRange').value;
  const from    = document.getElementById('filterFromDate').value;
  const to      = document.getElementById('filterToDate').value;

  const url = `../api/logs/export.php?search=${encodeURIComponent(search)}&module=${encodeURIComponent(module)}&action=${encodeURIComponent(action)}&range=${encodeURIComponent(range)}&from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}`;
  window.open(url, '_blank');
}

function formatTimestamp(dateStr) {
  if (!dateStr) return { relative: '-', slst: '-' };
  const date = new Date(dateStr.replace(' ', 'T'));
  const now = new Date();
  const diffSec = Math.floor((now - date) / 1000);

  let relative = '';
  if (diffSec < 60) relative = 'Just now';
  else if (diffSec < 3600) relative = `${Math.floor(diffSec / 60)} mins ago`;
  else if (diffSec < 86400) relative = `${Math.floor(diffSec / 3600)} hrs ago`;
  else relative = `${Math.floor(diffSec / 86400)} days ago`;

  return {
    relative: relative,
    slst: dateStr
  };
}

function getInitials(name) {
  if (!name) return 'SY';
  const parts = name.trim().split(' ');
  if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
  return name.substring(0, 2).toUpperCase();
}

function escapeHtml(str) {
  if (!str) return '';
  return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

document.addEventListener('DOMContentLoaded', () => {
  loadLogs(1);
});
</script>
