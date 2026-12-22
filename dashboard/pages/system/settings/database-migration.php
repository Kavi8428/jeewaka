<?php
// pages/system/settings/database-migration.php - Admin-only Empty DB & Chunked 3-Step Migration Tool
$pageTitle = "Database Migration";
$extraHead = '
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
';

// Strict Admin-only page guard
$userRole = strtolower(trim($_SESSION['role_name'] ?? ($_SESSION['user_role'] ?? ($_SESSION['role'] ?? ''))));
$isAdminPage = (strpos($userRole, 'admin') !== false);
if (!$isAdminPage && isset($conn) && isset($_SESSION['user_id'])) {
    $uid = intval($_SESSION['user_id']);
    $chk = $conn->query("SELECT r.name AS role_name FROM `user` u LEFT JOIN `role` r ON r.id = u.role_id WHERE u.id = $uid LIMIT 1");
    if ($chk && $row = $chk->fetch_assoc()) {
        $isAdminPage = (stripos($row['role_name'] ?? '', 'admin') !== false);
    }
}
?>

<div class="space-y-6">

  <!-- Top Navigation & Header -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="flex items-center gap-3.5">
        <a href="index.php?page=system/settings" class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center transition-colors">
          <i class="fa fa-arrow-left text-sm"></i>
        </a>
        <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center font-bold shadow-sm shrink-0">
          <i class="fa fa-database text-xl"></i>
        </div>
        <div>
          <div class="flex items-center gap-2">
            <h1 class="text-2xl font-black text-slate-800 tracking-tight leading-tight">Database Empty & Migration</h1>
            <span class="px-2.5 py-0.5 rounded-full bg-red-100 text-red-700 font-extrabold text-[10px] uppercase tracking-wider border border-red-200">
              Admin Only
            </span>
          </div>
          <p class="text-xs text-slate-500 mt-1">Empty the operational <code>jmc</code> database and migrate a legacy <code>.sql</code> dump using chunked upload (no size limit).</p>
        </div>
      </div>

      <button onclick="loadDbStats()" class="flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors shadow-sm">
        <i class="fa fa-rotate text-xs" id="stats-refresh-icon"></i>
        Refresh Counts
      </button>
    </div>
  </div>

<?php if (!$isAdminPage): ?>
  <!-- Access Denied Guard for Non-Admin Users -->
  <div class="bg-red-50 border border-red-200 rounded-2xl p-8 text-center">
    <div class="w-14 h-14 mx-auto rounded-2xl bg-red-100 text-red-600 flex items-center justify-center mb-3">
      <i class="fa fa-shield-halved text-2xl"></i>
    </div>
    <h2 class="text-lg font-black text-red-800">Access Denied</h2>
    <p class="text-sm text-red-600 mt-1">Database empty and migration tools are strictly restricted to <strong>Administrators</strong> only.</p>
    <a href="index.php?page=system/settings" class="inline-flex items-center gap-2 mt-4 px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-xs font-bold rounded-xl transition-colors">
      <i class="fa fa-arrow-left text-[10px]"></i> Back to Settings
    </a>
  </div>
</div>
<?php return; endif; ?>

  <!-- Live Database Counts -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-sm font-black text-slate-800 uppercase tracking-wider">Current Database Counts (<code>jmc</code>)</h2>
      <span id="match-rate-badge" class="hidden px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-200"></span>
    </div>
    <div id="db-stats-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-3">
      <div class="col-span-full text-center text-xs text-slate-400 py-4">Loading database statistics...</div>
    </div>
  </div>

  <!-- Action Cards Grid -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- Step 1: Empty Database -->
    <div class="bg-white rounded-2xl shadow-sm border border-red-200 p-6 flex flex-col justify-between">
      <div>
        <div class="flex items-center gap-3 mb-3">
          <div class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center">
            <i class="fa fa-trash-can"></i>
          </div>
          <div>
            <h3 class="text-base font-black text-slate-800">Step 1: Empty Database</h3>
            <p class="text-[11px] text-slate-500">Truncates all clinical, pharmacy, GRN, stock & loyalty data.</p>
          </div>
        </div>

        <div class="bg-red-50 border border-red-100 rounded-xl p-3.5 text-xs text-red-700 space-y-1 mb-4">
          <p class="font-bold"><i class="fa fa-triangle-exclamation mr-1"></i> Destructive Action</p>
          <p>Clears patients, visits, cashier records, prescriptions, medicines, GRNs, stock, and logs. <strong>Users, roles, departments, and permissions are preserved.</strong></p>
        </div>

        <label class="block text-xs font-bold text-slate-700 mb-1.5">
          Type <code class="px-1.5 py-0.5 bg-red-100 text-red-700 rounded">EMPTY</code> to confirm:
        </label>
        <input
          type="text"
          id="empty-confirm-input"
          placeholder="Type EMPTY"
          oninput="toggleEmptyBtn()"
          class="w-full px-3.5 py-2.5 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-red-400 font-mono"
        />
      </div>

      <button
        id="btn-empty-db"
        onclick="emptyDatabase()"
        disabled
        class="mt-4 w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-red-600 hover:bg-red-700 disabled:bg-slate-200 disabled:text-slate-400 text-white text-sm font-bold rounded-xl transition-colors"
      >
        <i class="fa fa-trash-can text-xs"></i>
        Empty jmc Database
      </button>
    </div>

    <!-- Step 2: Upload Old SQL Dump (Chunked) OR Pick Server File -->
    <div class="bg-white rounded-2xl shadow-sm border border-blue-200 p-6 flex flex-col justify-between">
      <div>
        <div class="flex items-center gap-3 mb-3">
          <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
            <i class="fa fa-cloud-arrow-up"></i>
          </div>
          <div>
            <h3 class="text-base font-black text-slate-800">Step 2: Upload Old DB & Migrate</h3>
            <p class="text-[11px] text-slate-500">Uses 2 MB chunked upload — works for dumps of any size.</p>
          </div>
        </div>

        <div class="space-y-3 mb-4">
          <!-- Option A: Existing Server File -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Use Existing Dump in <code>schema/new/</code> (Fast)</label>
            <select id="server-file-select" onchange="onServerFileChange()" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-400">
              <option value="">-- Upload a new .sql file below --</option>
            </select>
          </div>

          <div class="flex items-center gap-2 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
            <div class="flex-1 h-px bg-slate-200"></div> OR <div class="flex-1 h-px bg-slate-200"></div>
          </div>

          <!-- Option B: Upload New .sql File -->
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Upload New Legacy SQL Dump (<code>.sql</code>)</label>
            <input
              type="file"
              id="sql-file-input"
              accept=".sql"
              onchange="onLocalFileChange()"
              class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-slate-200 rounded-xl p-1.5"
            />
          </div>

          <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer pt-1">
            <input type="checkbox" id="chk-empty-first" checked class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
            Automatically empty <code>jmc</code> operational tables before migrating
          </label>

          <div class="bg-blue-50 border border-blue-100 rounded-xl p-3 text-[11px] text-blue-800 leading-relaxed">
            <strong><i class="fa fa-shield-halved mr-1"></i> Zero-Duplicate Strict Mode Active:</strong>
            Preserves JMC's <code>'</code> naming convention, deduplicates staff-duplicated entries inside legacy <code>medicines</code>, and never auto-creates deleted/typo'd historical GRN or Order Forecast items (e.g. <code>2 MONOCAST 5MG</code>).
          </div>
        </div>
      </div>

      <button
        id="btn-migrate-db"
        onclick="startMigrationFlow()"
        class="mt-4 w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 disabled:bg-slate-200 disabled:text-slate-400 text-white text-sm font-bold rounded-xl transition-colors"
      >
        <i class="fa fa-play text-xs"></i>
        Start Migration
      </button>
    </div>

  </div>

  <!-- Progress Bar & Status Panel -->
  <div id="migration-progress-box" class="hidden bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
    <div class="flex items-center justify-between text-xs font-bold text-slate-700">
      <span id="progress-label">Preparing...</span>
      <span id="progress-percent">0%</span>
    </div>
    <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
      <div id="progress-bar" class="h-full bg-blue-600 transition-all duration-300" style="width: 0%"></div>
    </div>
    <div class="grid grid-cols-3 gap-2 text-[11px] font-semibold text-slate-500 pt-1">
      <div id="step-1-ind" class="flex items-center gap-1.5"><i class="fa fa-circle text-[8px]"></i> 1. Upload / Select</div>
      <div id="step-2-ind" class="flex items-center gap-1.5"><i class="fa fa-circle text-[8px]"></i> 2. Staging Import</div>
      <div id="step-3-ind" class="flex items-center gap-1.5"><i class="fa fa-circle text-[8px]"></i> 3. Run Migration</div>
    </div>
  </div>

  <div id="migration-status" class="hidden rounded-2xl p-5 border text-sm"></div>

</div>

<script>
const API_URL = '../api/settings/migrate-db.php';
const CHUNK_SIZE = 2 * 1024 * 1024; // 2 MB chunks

function renderStats(data) {
  const grid = document.getElementById('db-stats-grid');
  const counts = data.counts || {};
  const labels = {
    patient: 'Patients',
    medical_session: 'Visits',
    cashier: 'Cashier',
    pharmacy_session: 'Rx Sessions',
    pharmacy_data: 'Rx Items',
    medicine: 'Medicines',
    grn: 'GRNs',
    grn_items: 'GRN Items',
    stock: 'Stock Batches',
    loyalty_cards: 'Loyalty Cards',
    user: 'Users'
  };

  grid.innerHTML = Object.keys(labels).map(key => `
    <div class="bg-slate-50 border border-slate-100 rounded-xl p-3">
      <div class="text-[11px] font-semibold text-slate-500">${labels[key]}</div>
      <div class="text-lg font-black text-slate-800 mt-0.5">${Number(counts[key] || 0).toLocaleString()}</div>
    </div>
  `).join('');

  const badge = document.getElementById('match-rate-badge');
  if (data.match && counts.pharmacy_data > 0) {
    const ms = data.medicine_stats || {};
    const extra = ms.active !== undefined ? ` | Active: ${ms.active}, Archived: ${ms.inactive}, Dup Groups: ${ms.duplicate_groups}` : '';
    badge.textContent = `Medicine Match: ${data.match.match_pct}%${extra}`;
    badge.classList.remove('hidden');
  } else {
    badge.classList.add('hidden');
  }

  // Populate existing server SQL files dropdown
  if (Array.isArray(data.server_files)) {
    const sel = document.getElementById('server-file-select');
    const prev = sel.value;
    sel.innerHTML = '<option value="">-- Upload a new .sql file below --</option>' +
      data.server_files.map(f => `<option value="${f.name}">${f.name} (${f.size_mb} MB — ${f.modified})</option>`).join('');
    if (prev && data.server_files.some(f => f.name === prev)) sel.value = prev;
  }
}

function onServerFileChange() {
  if (document.getElementById('server-file-select').value) {
    document.getElementById('sql-file-input').value = '';
  }
}

function onLocalFileChange() {
  if (document.getElementById('sql-file-input').files.length > 0) {
    document.getElementById('server-file-select').value = '';
  }
}

function loadDbStats() {
  const icon = document.getElementById('stats-refresh-icon');
  if (icon) icon.classList.add('fa-spin');

  fetch(`${API_URL}?action=stats&_t=${Date.now()}`)
    .then(r => r.json())
    .then(data => {
      if (data.success) renderStats(data);
      else showStatus('error', data.error || 'Failed to load database counts.');
    })
    .catch(err => showStatus('error', 'Failed to load database counts: ' + err.message))
    .finally(() => { if (icon) icon.classList.remove('fa-spin'); });
}

function toggleEmptyBtn() {
  const val = document.getElementById('empty-confirm-input').value.trim();
  document.getElementById('btn-empty-db').disabled = (val !== 'EMPTY');
}

function setProgress(pct, label, stepNum = 0) {
  document.getElementById('migration-progress-box').classList.remove('hidden');
  document.getElementById('progress-bar').style.width = `${pct}%`;
  document.getElementById('progress-percent').textContent = `${Math.round(pct)}%`;
  document.getElementById('progress-label').textContent = label;

  [1, 2, 3].forEach(n => {
    const el = document.getElementById(`step-${n}-ind`);
    if (n < stepNum) {
      el.className = 'flex items-center gap-1.5 text-emerald-600 font-bold';
      el.querySelector('i').className = 'fa fa-circle-check text-xs';
    } else if (n === stepNum) {
      el.className = 'flex items-center gap-1.5 text-blue-600 font-bold';
      el.querySelector('i').className = 'fa fa-spinner fa-spin text-xs';
    } else {
      el.className = 'flex items-center gap-1.5 text-slate-400';
      el.querySelector('i').className = 'fa fa-circle text-[8px]';
    }
  });
}

function showStatus(type, html) {
  const el = document.getElementById('migration-status');
  el.classList.remove('hidden', 'bg-blue-50', 'border-blue-200', 'text-blue-800', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'bg-red-50', 'border-red-200', 'text-red-800');
  if (type === 'loading') el.classList.add('bg-blue-50', 'border-blue-200', 'text-blue-800');
  else if (type === 'success') el.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
  else el.classList.add('bg-red-50', 'border-red-200', 'text-red-800');
  el.innerHTML = html;
}

async function parseJsonResponse(res) {
  const text = await res.text();
  try {
    return JSON.parse(text);
  } catch (e) {
    throw new Error(`Server returned HTTP ${res.status}: ${text.slice(0, 300)}`);
  }
}

async function emptyDatabase() {
  const confirmVal = document.getElementById('empty-confirm-input').value.trim();
  if (confirmVal !== 'EMPTY') return;

  const btn = document.getElementById('btn-empty-db');
  btn.disabled = true;
  showStatus('loading', '<i class="fa fa-spinner fa-spin mr-2"></i> Emptying operational tables in <code>jmc</code>...');

  try {
    const fd = new FormData();
    fd.append('action', 'empty');
    fd.append('confirm', confirmVal);
    const data = await parseJsonResponse(await fetch(API_URL, { method: 'POST', body: fd }));
    if (data.success) {
      showStatus('success', `<i class="fa fa-circle-check mr-2"></i> <strong>${data.message}</strong>`);
      document.getElementById('empty-confirm-input').value = '';
      renderStats(data);
    } else {
      showStatus('error', `<i class="fa fa-circle-xmark mr-2"></i> ${data.error}`);
    }
  } catch (err) {
    showStatus('error', `<i class="fa fa-circle-xmark mr-2"></i> ${err.message}`);
  } finally {
    toggleEmptyBtn();
  }
}

async function uploadFileInChunks(file) {
  const totalChunks = Math.ceil(file.size / CHUNK_SIZE);
  const uploadId = 'up_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8);

  for (let i = 0; i < totalChunks; i++) {
    const start = i * CHUNK_SIZE;
    const end = Math.min(start + CHUNK_SIZE, file.size);
    const blob = file.slice(start, end);

    const fd = new FormData();
    fd.append('action', 'upload_chunk');
    fd.append('upload_id', uploadId);
    fd.append('file_name', file.name);
    fd.append('chunk_index', i);
    fd.append('total_chunks', totalChunks);
    fd.append('chunk', blob, `${file.name}.part`);

    const pct = ((i + 1) / totalChunks) * 40; // Upload = 0–40% of progress bar
    setProgress(pct, `Uploading chunk ${i + 1} / ${totalChunks} (${file.name})...`, 1);

    const data = await parseJsonResponse(await fetch(API_URL, { method: 'POST', body: fd }));
    if (!data.success) throw new Error(data.error || `Chunk ${i + 1} failed.`);
    if (data.done) return data.file_name;
  }
  throw new Error('Upload did not complete cleanly.');
}

async function startMigrationFlow() {
  const serverFile = document.getElementById('server-file-select').value;
  const fileInput = document.getElementById('sql-file-input');
  const localFile = fileInput.files && fileInput.files[0];

  if (!serverFile && !localFile) {
    showStatus('error', '<i class="fa fa-circle-exclamation mr-2"></i> Please select an existing dump or choose a <code>.sql</code> file to upload.');
    return;
  }

  const btn = document.getElementById('btn-migrate-db');
  const emptyBtn = document.getElementById('btn-empty-db');
  btn.disabled = true;
  emptyBtn.disabled = true;
  document.getElementById('migration-status').classList.add('hidden');

  try {
    // Phase 1: Upload (if local file selected)
    let fileNameToImport = serverFile;
    if (localFile) {
      if (!localFile.name.toLowerCase().endsWith('.sql')) {
        throw new Error('Only .sql files are allowed.');
      }
      fileNameToImport = await uploadFileInChunks(localFile);
    } else {
      setProgress(40, `Using server file: ${fileNameToImport}`, 1);
    }

    // Phase 2: Import into staging
    setProgress(55, `Importing ${fileNameToImport} into staging database...`, 2);
    const fdImport = new FormData();
    fdImport.append('action', 'import_staging');
    fdImport.append('file_name', fileNameToImport);
    const importRes = await parseJsonResponse(await fetch(API_URL, { method: 'POST', body: fdImport }));
    if (!importRes.success) {
      const det = importRes.details ? `<pre class="mt-2 p-2 bg-red-100 rounded text-[11px] overflow-x-auto">${importRes.details}</pre>` : '';
      throw new Error((importRes.error || 'Staging import failed.') + det);
    }

    // Phase 3: Run migration into jmc
    setProgress(80, 'Running normalized migration into jmc (typically 20–45s)...', 3);
    const fdMig = new FormData();
    fdMig.append('action', 'run_migration');
    fdMig.append('empty_first', document.getElementById('chk-empty-first').checked ? '1' : '0');
    const migRes = await parseJsonResponse(await fetch(API_URL, { method: 'POST', body: fdMig }));
    if (!migRes.success) {
      const det = migRes.details ? `<pre class="mt-2 p-2 bg-red-100 rounded text-[11px] overflow-x-auto">${migRes.details}</pre>` : '';
      throw new Error((migRes.error || 'Migration failed.') + det);
    }

    setProgress(100, 'Migration completed successfully!', 4);
    const matchText = migRes.match ? ` | Medicine match rate: <strong>${migRes.match.match_pct}%</strong>` : '';
    showStatus('success', `<i class="fa fa-circle-check mr-2"></i> <strong>${migRes.message}</strong>${matchText}`);
    renderStats(migRes);
    fileInput.value = '';
  } catch (err) {
    showStatus('error', `<i class="fa fa-circle-xmark mr-2"></i> ${err.message}`);
  } finally {
    btn.disabled = false;
    toggleEmptyBtn();
  }
}

document.addEventListener('DOMContentLoaded', loadDbStats);
</script>
