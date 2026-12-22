<?php
// pages/system/settings/diagnostic-halth.php - System Diagnostics & Database Telemetry
$pageTitle = "System Diagnostics";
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
        <span class="text-slate-700">Diagnostics & Health</span>
      </div>
      <h1 class="text-xl font-bold text-slate-800 leading-tight">System Diagnostics & Telemetry</h1>
      <p class="text-xs text-slate-500 mt-0.5">Live database server telemetry, MySQL/PHP runtime information, and active staff sessions</p>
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

  <!-- Telemetry Cards Grid -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <!-- Card 1: MySQL Version -->
    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm flex items-center gap-3.5">
      <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg font-bold shrink-0">
        <i class="fa fa-database"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-slate-500 truncate m-0">MySQL Engine</p>
        <p class="text-sm font-bold text-slate-800 truncate m-0 mt-0.5" id="diagMysql">Loading...</p>
      </div>
    </div>

    <!-- Card 2: PHP Version -->
    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm flex items-center gap-3.5">
      <div class="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg font-bold shrink-0">
        <i class="fa fa-code"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-slate-500 truncate m-0">PHP Runtime</p>
        <p class="text-sm font-bold text-indigo-700 truncate m-0 mt-0.5" id="diagPhp">Loading...</p>
      </div>
    </div>

    <!-- Card 3: Storage Size -->
    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm flex items-center gap-3.5">
      <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg font-bold shrink-0">
        <i class="fa fa-hard-drive"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-slate-500 truncate m-0">Database Storage</p>
        <p class="text-sm font-bold text-emerald-700 truncate m-0 mt-0.5" id="diagDbSize">Loading...</p>
      </div>
    </div>

    <!-- Card 4: Active Sessions -->
    <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-sm flex items-center gap-3.5">
      <div class="w-11 h-11 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-lg font-bold shrink-0">
        <i class="fa fa-users-viewfinder"></i>
      </div>
      <div class="min-w-0">
        <p class="text-xs font-medium text-slate-500 truncate m-0">Active Sessions</p>
        <p class="text-sm font-bold text-purple-700 truncate m-0 mt-0.5" id="diagSessions">Loading...</p>
      </div>
    </div>
  </div>

  <!-- Server Environment & Timezone Details -->
  <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm space-y-4">
    <h3 class="text-base font-bold text-slate-800 m-0 pb-3 border-b border-slate-100">Server & Environment Diagnostics</h3>
    
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
      <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/70 space-y-1">
        <span class="text-slate-400 font-bold uppercase text-[10px] block">Database Name</span>
        <span class="text-slate-800 font-mono font-bold text-sm" id="diagDbName">jmc</span>
      </div>

      <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/70 space-y-1">
        <span class="text-slate-400 font-bold uppercase text-[10px] block">Default Timezone</span>
        <span class="text-slate-800 font-mono font-bold text-sm" id="diagTz">Asia/Colombo</span>
      </div>

      <div class="bg-slate-50 p-4 rounded-xl border border-slate-200/70 space-y-1">
        <span class="text-slate-400 font-bold uppercase text-[10px] block">Current Server Time</span>
        <span class="text-slate-800 font-mono font-bold text-sm" id="diagTime">-</span>
      </div>
    </div>
  </div>

  <!-- Maintenance Action Box -->
  <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex flex-col md:flex-row items-center justify-between gap-4">
    <div>
      <h3 class="text-base font-bold text-slate-800 m-0">Database Purge & Maintenance Tool</h3>
      <p class="text-xs text-slate-500 mt-1 m-0">Safely purge historical clinical records before a cutoff date to maintain system efficiency.</p>
    </div>
    <a
      href="index.php?page=system/refresh-db"
      class="px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow-sm hover:shadow transition-colors shrink-0 flex items-center gap-2"
    >
      <i class="fa fa-broom text-xs"></i>
      Open Database Purge Tool
    </a>
  </div>

</div>

<script>
function loadDiagnostics() {
  fetch('../api/settings/get.php?_t=' + Date.now())
    .then(res => res.json())
    .then(res => {
      if (!res.success) return;
      const d = res.diagnostics || {};
      document.getElementById('diagMysql').textContent = d.server_version || 'MySQL Engine';
      document.getElementById('diagPhp').textContent = 'PHP ' + (d.php_version || '-');
      document.getElementById('diagDbSize').textContent = (d.db_size_mb || 0) + ' MB (' + (d.table_count || 0) + ' tables)';
      document.getElementById('diagSessions').textContent = (d.active_sessions || 0) + ' Active Sessions';
      document.getElementById('diagDbName').textContent = d.database_name || 'jmc';
      document.getElementById('diagTz').textContent = d.timezone || 'Asia/Colombo';
      document.getElementById('diagTime').textContent = d.current_time || '-';
    })
    .catch(err => console.error(err));
}

document.addEventListener('DOMContentLoaded', () => loadDiagnostics());
</script>
