<!-- Navbar -->
<nav class="bg-white border-b border-gray-200 fixed z-[60] w-full top-0">
  <div class="px-3 py-3 lg:px-5 lg:pl-3">
    <div class="flex items-center justify-between">
      <div class="flex items-center justify-start gap-2">
        <button id="toggleSidebarMobile" aria-expanded="true" aria-controls="sidebar" class="mr-2 text-gray-600 hover:text-gray-900 cursor-pointer p-2 hover:bg-gray-100 focus:bg-gray-100 focus:ring-2 focus:ring-gray-100 rounded transition-colors">
          <i data-lucide="menu" class="w-6 h-6"></i>
        </button>
        <a href="index.php" class="flex items-center text-gray-800 font-bold text-base tracking-wide gap-2.5">
          <div class="w-8 h-8 rounded-lg bg-blue-600 flex items-center justify-center text-white shadow-md shadow-blue-200">
            <i data-lucide="cross" class="w-5 h-5"></i>
          </div>
          <span class="self-center text-lg font-bold whitespace-nowrap text-gray-800">JEEWAKA MEDICAL</span>
        </a>
      </div>
      <!-- Quick Screen Switcher -->
      <div class="hidden md:flex items-center gap-1.5 bg-gray-50 p-1 rounded-xl border border-gray-200/80">
        <a href="../home-nfc.php" class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-gray-700 hover:text-blue-700 hover:bg-white hover:shadow-sm transition-all">
          <i data-lucide="clipboard-plus" class="w-4 h-4 text-blue-600"></i>
          <span>Registration</span>
        </a>
        <a href="../pharmacy.php" class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-gray-700 hover:text-emerald-700 hover:bg-white hover:shadow-sm transition-all">
          <i data-lucide="pill" class="w-4 h-4 text-emerald-600"></i>
          <span>Pharmacy</span>
        </a>
        <a href="../payment.php" class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-gray-700 hover:text-amber-700 hover:bg-white hover:shadow-sm transition-all">
          <i data-lucide="banknote" class="w-4 h-4 text-amber-600"></i>
          <span>Cashier</span>
        </a>
      </div>
      <div class="flex items-center gap-3">
        <div class="hidden sm:flex items-center text-sm font-medium text-gray-700 bg-gray-50 px-3 py-1.5 rounded-lg border border-gray-100">
          <i data-lucide="user" class="w-4 h-4 mr-2 text-gray-500"></i>
          <span><?php echo isset($fullName) ? htmlspecialchars($fullName) : 'User'; ?></span>
          <?php if (isset($userRole)): ?>
            <span class="ml-2 text-xs uppercase px-2 py-0.5 rounded-full font-semibold <?php echo ($userRole === 'admin') ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'; ?>">
              <?php echo htmlspecialchars($userRole); ?>
            </span>
          <?php endif; ?>
        </div>
        <a href="logout.php" class="text-gray-500 hover:text-red-600 bg-gray-50 hover:bg-red-50 p-2 rounded-lg transition-colors border border-gray-100 hover:border-red-100" title="Log Out">
          <i data-lucide="log-out" class="w-5 h-5"></i>
        </a>
      </div>
    </div>
  </div>
</nav>
