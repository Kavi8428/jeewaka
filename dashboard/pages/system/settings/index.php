<?php
// pages/system/settings/index.php - System Settings Overview Hub
$pageTitle = "System Settings";
$extraHead = '
  <!-- FontAwesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <style>
    .setting-card {
      transition: all 0.2s ease-in-out;
    }
    .setting-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 12px 24px -10px rgba(0, 0, 0, 0.08);
    }
  </style>
';
?>

<div class="space-y-6">

  <!-- ── Top Header Banner ────────────────────────────────── -->
  <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="flex items-center gap-3.5">
        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold shadow-sm shrink-0">
          <i class="fa fa-sliders text-2xl"></i>
        </div>
        <div>
          <h1 class="text-2xl font-black text-slate-800 tracking-tight leading-tight">System Settings Hub</h1>
          <p class="text-xs text-slate-500 mt-1">Manage clinic configuration, master catalogs, billing channels, staff roles & server telemetry</p>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <button
          onclick="fetchHubTelemetry()"
          class="flex items-center gap-2 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors shadow-sm"
        >
          <i class="fa fa-rotate text-xs" id="hub-refresh-icon"></i>
          Refresh Stats
        </button>
      </div>
    </div>
  </div>

  <!-- ── Settings Cards Grid (7 Categories) ────────────────── -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">

    <!-- Card 1: Clinic Profile & Branding -->
    <a href="index.php?page=system/settings/client-profile" class="setting-card bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex flex-col justify-between group">
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl font-bold group-hover:scale-105 transition-transform">
            <i class="fa fa-hospital"></i>
          </div>
          <span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 font-extrabold text-[11px] border border-blue-200">
            jmc_data
          </span>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-800 group-hover:text-blue-600 transition-colors m-0">Clinic Profile & Branding</h3>
          <p class="text-xs text-slate-500 mt-1.5 leading-relaxed m-0">Manage clinic name, physical address, hotlines, and upload brand logo stored in public assets.</p>
        </div>
      </div>

      <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
        <span class="text-slate-400 font-medium" id="stat-clinic-status">Loading profile...</span>
        <span class="font-bold text-blue-600 group-hover:translate-x-1 transition-transform flex items-center gap-1">
          Manage <i class="fa fa-arrow-right text-[10px]"></i>
        </span>
      </div>
    </a>

    <!-- Card 2: Departments -->
    <a href="index.php?page=system/settings/departments" class="setting-card bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex flex-col justify-between group">
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl font-bold group-hover:scale-105 transition-transform">
            <i class="fa fa-sitemap"></i>
          </div>
          <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 font-extrabold text-[11px] border border-indigo-200" id="badge-dept-count">
            - Depts
          </span>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-800 group-hover:text-indigo-600 transition-colors m-0">Clinic Departments</h3>
          <p class="text-xs text-slate-500 mt-1.5 leading-relaxed m-0">Configure medical & operational departments (OPD, Pharmacy, Emergency) and assigned staff.</p>
        </div>
      </div>

      <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
        <span class="text-slate-400 font-medium" id="stat-dept-info">Loading departments...</span>
        <span class="font-bold text-indigo-600 group-hover:translate-x-1 transition-transform flex items-center gap-1">
          Manage <i class="fa fa-arrow-right text-[10px]"></i>
        </span>
      </div>
    </a>

    <!-- Card 3: Payment Methods -->
    <a href="index.php?page=system/settings/payment-methods" class="setting-card bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex flex-col justify-between group">
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl font-bold group-hover:scale-105 transition-transform">
            <i class="fa fa-credit-card"></i>
          </div>
          <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-extrabold text-[11px] border border-emerald-200" id="badge-pm-count">
            - Channels
          </span>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-800 group-hover:text-emerald-600 transition-colors m-0">Payment Methods & Billing</h3>
          <p class="text-xs text-slate-500 mt-1.5 leading-relaxed m-0">Configure cashier billing settlement methods (Cash, Card, Combined, Bank Transfer, Insurance).</p>
        </div>
      </div>

      <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
        <span class="text-slate-400 font-medium" id="stat-pm-info">Loading methods...</span>
        <span class="font-bold text-emerald-600 group-hover:translate-x-1 transition-transform flex items-center gap-1">
          Manage <i class="fa fa-arrow-right text-[10px]"></i>
        </span>
      </div>
    </a>

    <!-- Card 4: Clinical Master Data -->
    <a href="index.php?page=system/settings/clinic-master" class="setting-card bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex flex-col justify-between group">
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl font-bold group-hover:scale-105 transition-transform">
            <i class="fa fa-notes-medical"></i>
          </div>
          <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 font-extrabold text-[11px] border border-rose-200" id="badge-clinical-count">
            Master Catalog
          </span>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-800 group-hover:text-rose-600 transition-colors m-0">Clinical Master Data</h3>
          <p class="text-xs text-slate-500 mt-1.5 leading-relaxed m-0">Master catalogs for drug/food allergies and chronic medical conditions used in clinical history.</p>
        </div>
      </div>

      <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
        <span class="text-slate-400 font-medium" id="stat-clinical-info">Loading catalogs...</span>
        <span class="font-bold text-rose-600 group-hover:translate-x-1 transition-transform flex items-center gap-1">
          Manage <i class="fa fa-arrow-right text-[10px]"></i>
        </span>
      </div>
    </a>

    <!-- Card 5: Medicine Brands -->
    <a href="index.php?page=system/settings/medicine-brands" class="setting-card bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex flex-col justify-between group">
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl font-bold group-hover:scale-105 transition-transform">
            <i class="fa fa-pills"></i>
          </div>
          <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 font-extrabold text-[11px] border border-amber-200" id="badge-brand-count">
            - Brands
          </span>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-800 group-hover:text-amber-600 transition-colors m-0">Medicine Brands Registry</h3>
          <p class="text-xs text-slate-500 mt-1.5 leading-relaxed m-0">Pharmaceutical manufacturer registry and brand catalog for medicine inventory classification.</p>
        </div>
      </div>

      <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
        <span class="text-slate-400 font-medium" id="stat-brand-info">Loading brands...</span>
        <span class="font-bold text-amber-600 group-hover:translate-x-1 transition-transform flex items-center gap-1">
          Manage <i class="fa fa-arrow-right text-[10px]"></i>
        </span>
      </div>
    </a>

    <!-- Card 6: Roles & Permissions -->
    <a href="index.php?page=system/settings/role-access" class="setting-card bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex flex-col justify-between group">
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl font-bold group-hover:scale-105 transition-transform">
            <i class="fa fa-user-shield"></i>
          </div>
          <span class="px-2.5 py-1 rounded-full bg-purple-50 text-purple-700 font-extrabold text-[11px] border border-purple-200" id="badge-role-count">
            - Roles
          </span>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-800 group-hover:text-purple-600 transition-colors m-0">Roles & Permission Matrix</h3>
          <p class="text-xs text-slate-500 mt-1.5 leading-relaxed m-0">Configure Role + Department access control matrix, toggle page permissions, and manage system user roles.</p>
        </div>
      </div>

      <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
        <span class="text-slate-400 font-medium" id="stat-role-info">Loading roles...</span>
        <span class="font-bold text-purple-600 group-hover:translate-x-1 transition-transform flex items-center gap-1">
          Manage <i class="fa fa-arrow-right text-[10px]"></i>
        </span>
      </div>
    </a>

    <!-- Card 7: System Diagnostics & Health -->
    <a href="index.php?page=system/settings/diagnostic-halth" class="setting-card bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex flex-col justify-between group md:col-span-2 lg:col-span-1">
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center text-xl font-bold group-hover:scale-105 transition-transform">
            <i class="fa fa-server"></i>
          </div>
          <span class="px-2.5 py-1 rounded-full bg-teal-50 text-teal-700 font-extrabold text-[11px] border border-teal-200">
            System Telemetry
          </span>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-800 group-hover:text-teal-600 transition-colors m-0">Diagnostics & Health</h3>
          <p class="text-xs text-slate-500 mt-1.5 leading-relaxed m-0">Live MySQL/PHP engine telemetry, active staff session monitors, database storage size, and purge tool.</p>
        </div>
      </div>

      <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
        <span class="text-slate-400 font-medium" id="stat-diag-info">Loading health...</span>
        <span class="font-bold text-teal-600 group-hover:translate-x-1 transition-transform flex items-center gap-1">
          View Health <i class="fa fa-arrow-right text-[10px]"></i>
        </span>
      </div>
    </a>

    <!-- Card 8: Duplicate Medicines Cleanup -->
    <a href="index.php?page=system/settings/duplicate-medicines" class="setting-card bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex flex-col justify-between group">
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl font-bold group-hover:scale-105 transition-transform">
            <i class="fa fa-clone"></i>
          </div>
          <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 font-extrabold text-[11px] border border-rose-200">
            Admin Only
          </span>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-800 group-hover:text-rose-600 transition-colors m-0">Duplicate Medicines</h3>
          <p class="text-xs text-slate-500 mt-1.5 leading-relaxed m-0">Inspect duplicated medicines from migration side-by-side and delete unwanted entries.</p>
        </div>
      </div>

      <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
        <span class="text-slate-400 font-medium">Data Cleanup</span>
        <span class="font-bold text-rose-600 group-hover:translate-x-1 transition-transform flex items-center gap-1">
          Inspect <i class="fa fa-arrow-right text-[10px]"></i>
        </span>
      </div>
    </a>

    <!-- Card 9: Refresh Database / Purge -->
    <a href="index.php?page=system/refresh-db" class="setting-card bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex flex-col justify-between group">
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center text-xl font-bold group-hover:scale-105 transition-transform">
            <i class="fa fa-database"></i>
          </div>
          <span class="px-2.5 py-1 rounded-full bg-red-50 text-red-700 font-extrabold text-[11px] border border-red-200">
            Danger Zone
          </span>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-800 group-hover:text-red-600 transition-colors m-0">Refresh Database</h3>
          <p class="text-xs text-slate-500 mt-1.5 leading-relaxed m-0">Preview and permanently purge old transactional and clinical records prior to a cutoff date.</p>
        </div>
      </div>

      <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
        <span class="text-slate-400 font-medium">Maintenance</span>
        <span class="font-bold text-red-600 group-hover:translate-x-1 transition-transform flex items-center gap-1">
          Manage <i class="fa fa-arrow-right text-[10px]"></i>
        </span>
      </div>
    </a>

    <!-- Card 10: Reset Stock -->
    <a href="index.php?page=system/settings/reset-stock" class="setting-card bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex flex-col justify-between group">
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl font-bold group-hover:scale-105 transition-transform">
            <i class="fa fa-boxes-stacked"></i>
          </div>
          <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 font-extrabold text-[11px] border border-amber-200">
            Admin Only
          </span>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-800 group-hover:text-amber-600 transition-colors m-0">Reset Stock</h3>
          <p class="text-xs text-slate-500 mt-1.5 leading-relaxed m-0">Empty all stock quantities to 0 with alerts and confirmation before physical stock counts.</p>
        </div>
      </div>

      <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
        <span class="text-slate-400 font-medium">Stock Count</span>
        <span class="font-bold text-amber-600 group-hover:translate-x-1 transition-transform flex items-center gap-1">
          Reset <i class="fa fa-arrow-right text-[10px]"></i>
        </span>
      </div>
    </a>

<?php
$hubUserRole = strtolower(trim($_SESSION['role_name'] ?? ($_SESSION['user_role'] ?? ($_SESSION['role'] ?? ''))));
$showDbMigrationCard = (strpos($hubUserRole, 'admin') !== false);
if (!$showDbMigrationCard && isset($conn) && isset($_SESSION['user_id'])) {
    $hubUid = intval($_SESSION['user_id']);
    $hubChk = $conn->query("SELECT r.name AS role_name FROM `user` u LEFT JOIN `role` r ON r.id = u.role_id WHERE u.id = $hubUid LIMIT 1");
    if ($hubChk && $hubRow = $hubChk->fetch_assoc()) {
        $showDbMigrationCard = (stripos($hubRow['role_name'] ?? '', 'admin') !== false);
    }
}
if ($showDbMigrationCard):
?>
    <!-- Card 9: Database Empty & Migration (Strictly Admin Only) -->
    <a href="index.php?page=system/settings/database-migration" class="setting-card bg-white rounded-2xl p-6 border border-red-200 shadow-sm flex flex-col justify-between group">
      <div class="space-y-3">
        <div class="flex items-center justify-between">
          <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center text-xl font-bold group-hover:scale-105 transition-transform">
            <i class="fa fa-database"></i>
          </div>
          <span class="px-2.5 py-1 rounded-full bg-red-100 text-red-700 font-extrabold text-[11px] border border-red-200">
            Admin Only
          </span>
        </div>
        <div>
          <h3 class="text-base font-bold text-slate-800 group-hover:text-red-600 transition-colors m-0">Empty DB & Migration</h3>
          <p class="text-xs text-slate-500 mt-1.5 leading-relaxed m-0">Empty operational tables and upload a legacy <code>.sql</code> dump to migrate into <code>jmc</code> directly from the UI.</p>
        </div>
      </div>

      <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
        <span class="text-red-500 font-medium">Restricted Tool</span>
        <span class="font-bold text-red-600 group-hover:translate-x-1 transition-transform flex items-center gap-1">
          Open Tool <i class="fa fa-arrow-right text-[10px]"></i>
        </span>
      </div>
    </a>
<?php endif; ?>

  </div>

</div>

<script>
function fetchHubTelemetry() {
  const icon = document.getElementById('hub-refresh-icon');
  if (icon) icon.classList.add('fa-spin');

  fetch('../api/settings/get.php?_t=' + Date.now())
    .then(res => res.json())
    .then(res => {
      if (!res.success) return;

      // Update Clinic Card
      if (res.clinic && res.clinic.name) {
        document.getElementById('stat-clinic-status').textContent = res.clinic.name;
      }

      // Update Dept Card
      const depts = res.departments || [];
      document.getElementById('badge-dept-count').textContent = depts.length + ' Depts';
      document.getElementById('stat-dept-info').textContent = depts.length + ' active departments configured';

      // Update Payment Methods Card
      const pms = res.payment_methods || [];
      document.getElementById('badge-pm-count').textContent = pms.length + ' Channels';
      document.getElementById('stat-pm-info').textContent = pms.length + ' payment methods active';

      // Update Clinical Catalogs Card
      const allergies = res.allergies || [];
      const conditions = res.medical_conditions || [];
      document.getElementById('badge-clinical-count').textContent = (allergies.length + conditions.length) + ' Items';
      document.getElementById('stat-clinical-info').textContent = `${allergies.length} allergies, ${conditions.length} conditions`;

      // Update Brands Card
      const brands = res.brands || [];
      document.getElementById('badge-brand-count').textContent = brands.length + ' Brands';
      document.getElementById('stat-brand-info').textContent = brands.length + ' medicine manufacturers';

      // Update Roles Card
      const roles = res.roles || [];
      document.getElementById('badge-role-count').textContent = roles.length + ' Roles';
      document.getElementById('stat-role-info').textContent = roles.length + ' access levels configured';

      // Update Diagnostics Card
      const diag = res.diagnostics || {};
      document.getElementById('stat-diag-info').textContent = `Storage: ${diag.db_size_mb || 0} MB (${diag.active_sessions || 0} active sessions)`;
    })
    .catch(err => console.error('Error fetching hub stats:', err))
    .finally(() => {
      if (icon) icon.classList.remove('fa-spin');
    });
}

document.addEventListener('DOMContentLoaded', () => {
  fetchHubTelemetry();
});
</script>
