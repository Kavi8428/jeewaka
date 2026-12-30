<?php
  $activePage = $currentPage ?? 'home';
?>
<!-- Sidebar -->
<aside class="fixed top-16 bottom-0 left-0 w-64 bg-white border-r border-gray-200 z-40 flex flex-col transition-transform duration-300 transform -translate-x-full xl:translate-x-0" id="sidenav-main">

  <div class="flex-1 overflow-y-auto py-4 px-3 space-y-4">
    <ul class="space-y-1">
      
      <!-- Dashboard Overview -->
      <?php if (can_access('page:home')): ?>
      <li>
        <a href="index.php" class="flex items-center p-2 rounded-lg group transition-colors <?php echo ($activePage === 'home') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-900 hover:bg-gray-100'; ?>">
          <i data-lucide="layout-dashboard" class="w-5 h-5 <?php echo ($activePage === 'home') ? 'text-blue-600' : 'text-gray-500 group-hover:text-gray-900'; ?>"></i>
          <span class="ml-3 text-sm">Dashboard</span>
        </a>
      </li>
      <?php endif; ?>

      <!-- Patients -->
      <?php if (can_access('page:patients')): ?>
      <li>
        <a href="index.php?page=patients" class="flex items-center p-2 rounded-lg group transition-colors <?php echo ($activePage === 'patients') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-900 hover:bg-gray-100'; ?>">
          <i data-lucide="users" class="w-5 h-5 <?php echo ($activePage === 'patients') ? 'text-blue-600' : 'text-gray-500 group-hover:text-gray-900'; ?>"></i>
          <span class="ml-3 text-sm">Patients</span>
        </a>
      </li>
      <?php endif; ?>

      <!-- Items / Medicines -->
      <?php if (can_access('page:items')): ?>
      <li>
        <a href="index.php?page=items" class="flex items-center p-2 rounded-lg group transition-colors <?php echo ($activePage === 'items') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-900 hover:bg-gray-100'; ?>">
          <i data-lucide="pill" class="w-5 h-5 <?php echo ($activePage === 'items') ? 'text-blue-600' : 'text-gray-500 group-hover:text-gray-900'; ?>"></i>
          <span class="ml-3 text-sm">Items & Medicines</span>
        </a>
      </li>
      <?php endif; ?>

      <!-- Companies -->
      <?php if (can_access('page:companies')): ?>
      <li>
        <a href="index.php?page=companies" class="flex items-center p-2 rounded-lg group transition-colors <?php echo ($activePage === 'companies') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-900 hover:bg-gray-100'; ?>">
          <i data-lucide="building" class="w-5 h-5 <?php echo ($activePage === 'companies') ? 'text-blue-600' : 'text-gray-500 group-hover:text-gray-900'; ?>"></i>
          <span class="ml-3 text-sm">Companies</span>
        </a>
      </li>
      <?php endif; ?>

      <!-- Medical Rep -->
      <?php if (can_access('page:medical-rep')): ?>
      <li>
        <a href="index.php?page=medical-rep" class="flex items-center p-2 rounded-lg group transition-colors <?php echo ($activePage === 'medical-rep') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-900 hover:bg-gray-100'; ?>">
          <i data-lucide="building-2" class="w-5 h-5 <?php echo ($activePage === 'medical-rep') ? 'text-blue-600' : 'text-gray-500 group-hover:text-gray-900'; ?>"></i>
          <span class="ml-3 text-sm">Medical Reps</span>
        </a>
      </li>
      <?php endif; ?>

      <!-- INVENTORY Accordion -->
      <?php 
        $hasInventoryAccess = can_access('page:inventory/grn') || can_access('page:inventory/stock') || can_access('page:inventory/orders');
        if ($hasInventoryAccess):
          $isInventoryActive = in_array($activePage, ['inventory/grn', 'inventory/grn/new', 'inventory/grn/view', 'inventory/stock', 'inventory/orders/forecast', 'inventory/orders/list']);
      ?>
      <li>
        <button type="button" class="flex items-center w-full p-2 text-base text-gray-900 rounded-lg transition duration-75 group hover:bg-gray-100 <?php echo $isInventoryActive ? 'bg-gray-50' : ''; ?>" aria-controls="dropdown-inventory" data-collapse-toggle="dropdown-inventory">
          <i data-lucide="package" class="w-5 h-5 text-gray-500 transition duration-75 group-hover:text-gray-900"></i>
          <span class="flex-1 ml-3 text-left whitespace-nowrap font-medium text-sm">Inventory</span>
          <i data-lucide="chevron-down" class="w-4 h-4 transition-transform <?php echo $isInventoryActive ? 'rotate-180' : ''; ?>"></i>
        </button>
        <ul id="dropdown-inventory" class="<?php echo $isInventoryActive ? '' : 'hidden'; ?> py-2 space-y-1">
          <?php if (can_access('page:inventory/grn')): ?>
          <li>
            <a href="index.php?page=inventory/grn" class="flex items-center w-full p-2 text-sm transition duration-75 rounded-lg pl-11 group <?php echo ($activePage === 'inventory/grn') ? 'text-blue-700 font-semibold bg-blue-50' : 'text-gray-700 hover:bg-gray-100'; ?>">
              GRN Invoices
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('page:inventory/stock')): ?>
          <li>
            <a href="index.php?page=inventory/stock" class="flex items-center w-full p-2 text-sm transition duration-75 rounded-lg pl-11 group <?php echo ($activePage === 'inventory/stock') ? 'text-blue-700 font-semibold bg-blue-50' : 'text-gray-700 hover:bg-gray-100'; ?>">
              Stock Levels
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('page:inventory/orders')): ?>
          <li>
            <a href="index.php?page=inventory/orders/list" class="flex items-center w-full p-2 text-sm transition duration-75 rounded-lg pl-11 group <?php echo ($activePage === 'inventory/orders/list') ? 'text-blue-700 font-semibold bg-blue-50' : 'text-gray-700 hover:bg-gray-100'; ?>">
              Order Forecast
            </a>
          </li>
          <?php endif; ?>
        </ul>
      </li>
      <?php endif; ?>

      <!-- REPORTS Accordion -->
      <?php 
        $hasReportsAccess = can_access('page:reports/visits') || can_access('page:reports/medicine-sales') || can_access('page:reports/doctor') || can_access('page:reports/pending-mr-bonus') || can_access('page:reports/not-paid') || can_access('page:reports/pharmacy-removals') || can_access('page:reports/grn');
        if ($hasReportsAccess):
          $isReportsActive = in_array($activePage, ['reports', 'reports/patient-visits', 'reports/medicine-sales', 'reports/sales', 'reports/doctor', 'reports/pending-mr-bonus', 'reports/not-paid', 'reports/pharmacy-removals', 'reports/grn', 'inventory/grn/view']);
      ?>
      <li>
        <button type="button" class="flex items-center w-full p-2 text-base text-gray-900 rounded-lg transition duration-75 group hover:bg-gray-100 <?php echo $isReportsActive ? 'bg-gray-50' : ''; ?>" aria-controls="dropdown-reports" data-collapse-toggle="dropdown-reports">
          <i data-lucide="receipt" class="w-5 h-5 text-gray-500 transition duration-75 group-hover:text-gray-900"></i>
          <span class="flex-1 ml-3 text-left whitespace-nowrap font-medium text-sm">Reports</span>
          <i data-lucide="chevron-down" class="w-4 h-4 transition-transform <?php echo $isReportsActive ? 'rotate-180' : ''; ?>"></i>
        </button>
        <ul id="dropdown-reports" class="<?php echo $isReportsActive ? '' : 'hidden'; ?> py-2 space-y-1">
          <?php if (can_access('page:reports/medicine-sales')): ?>
          <li>
            <a href="index.php?page=reports/medicine-sales" class="flex items-center w-full p-2 text-sm transition duration-75 rounded-lg pl-11 group <?php echo in_array($activePage, ['reports/medicine-sales', 'reports/sales']) ? 'text-blue-700 font-semibold bg-blue-50' : 'text-gray-700 hover:bg-gray-100'; ?>">
              Medicine Sale Report
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('page:reports/doctor')): ?>
          <li>
            <a href="index.php?page=reports/doctor" class="flex items-center w-full p-2 text-sm transition duration-75 rounded-lg pl-11 group <?php echo ($activePage === 'reports/doctor') ? 'text-blue-700 font-semibold bg-blue-50' : 'text-gray-700 hover:bg-gray-100'; ?>">
              Doctor Report
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('page:reports/visits')): ?>
          <li>
            <a href="index.php?page=reports/patient-visits" class="flex items-center w-full p-2 text-sm transition duration-75 rounded-lg pl-11 group <?php echo in_array($activePage, ['reports', 'reports/patient-visits']) ? 'text-blue-700 font-semibold bg-blue-50' : 'text-gray-700 hover:bg-gray-100'; ?>">
              Patient Visit Report
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('page:reports/pending-mr-bonus')): ?>
          <li>
            <a href="index.php?page=reports/pending-mr-bonus" class="flex items-center w-full p-2 text-sm transition duration-75 rounded-lg pl-11 group <?php echo ($activePage === 'reports/pending-mr-bonus') ? 'text-blue-700 font-semibold bg-blue-50' : 'text-gray-700 hover:bg-gray-100'; ?>">
              Pending MR Bonus
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('page:reports/not-paid')): ?>
          <li>
            <a href="index.php?page=reports/not-paid" class="flex items-center w-full p-2 text-sm transition duration-75 rounded-lg pl-11 group <?php echo ($activePage === 'reports/not-paid') ? 'text-blue-700 font-semibold bg-blue-50' : 'text-gray-700 hover:bg-gray-100'; ?>">
              Not Paid Ledger
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('page:reports/pharmacy-removals')): ?>
          <li>
            <a href="index.php?page=reports/pharmacy-removals" class="flex items-center w-full p-2 text-sm transition duration-75 rounded-lg pl-11 group <?php echo ($activePage === 'reports/pharmacy-removals') ? 'text-blue-700 font-semibold bg-blue-50' : 'text-gray-700 hover:bg-gray-100'; ?>">
              Pharmacy Removals
            </a>
          </li>
          <?php endif; ?>
          <?php if (can_access('page:reports/grn')): ?>
          <li>
            <a href="index.php?page=reports/grn" class="flex items-center w-full p-2 text-sm transition duration-75 rounded-lg pl-11 group <?php echo ($activePage === 'reports/grn') ? 'text-blue-700 font-semibold bg-blue-50' : 'text-gray-700 hover:bg-gray-100'; ?>">
              GRN Report
            </a>
          </li>
          <?php endif; ?>
        </ul>
      </li>
      <?php endif; ?>

      <!-- USERS -->
      <?php if (can_access('page:users')): ?>
      <li>
        <a href="index.php?page=users" class="flex items-center p-2 rounded-lg group transition-colors <?php echo ($activePage === 'users') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-900 hover:bg-gray-100'; ?>">
          <i data-lucide="user-cog" class="w-5 h-5 <?php echo ($activePage === 'users') ? 'text-blue-600' : 'text-gray-500 group-hover:text-gray-900'; ?>"></i>
          <span class="ml-3 text-sm">System Users</span>
        </a>
      </li>
      <?php endif; ?>

      <!-- LOGS -->
      <?php if (can_access('page:logs')): ?>
      <li>
        <a href="index.php?page=logs" class="flex items-center p-2 rounded-lg group transition-colors <?php echo ($activePage === 'logs') ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-900 hover:bg-gray-100'; ?>">
          <i data-lucide="clipboard-list" class="w-5 h-5 <?php echo ($activePage === 'logs') ? 'text-blue-600' : 'text-gray-500 group-hover:text-gray-900'; ?>"></i>
          <span class="ml-3 text-sm">Activity Logs</span>
        </a>
      </li>
      <?php endif; ?>

      <!-- SETTINGS & REFRESH DB -->
      <?php if (can_access('page:settings')): ?>
      <?php $isSettingsActive = (strpos($activePage, 'system/settings') === 0); ?>
      <li>
        <a href="index.php?page=system/settings" class="flex items-center p-2 rounded-lg group transition-colors <?php echo $isSettingsActive ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-gray-900 hover:bg-gray-100'; ?>">
          <i data-lucide="settings" class="w-5 h-5 <?php echo $isSettingsActive ? 'text-blue-600' : 'text-gray-500 group-hover:text-gray-900'; ?>"></i>
          <span class="ml-3 text-sm">System Settings</span>
        </a>
      </li>
      <?php endif; ?>

    </ul>
  </div>
</aside>
