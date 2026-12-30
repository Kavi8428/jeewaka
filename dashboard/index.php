<?php
// dashboard/index.php - Central Dashboard Router
require_once __DIR__ . '/includes/auth_guard.php';

// Sanitize requested page parameter
$page = isset($_GET['page']) ? trim($_GET['page']) : 'home';
$page = preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $page);

// Define allowed routes map
$routes = [
    'home'                      => 'pages/home/index.php',
    'users'                     => 'pages/users/index.php',
    'patients'                  => 'pages/patients/index.php',
    'items'                     => 'pages/items/index.php',
    'companies'                 => 'pages/companies/index.php',
    'medical-rep'               => 'pages/medical-rep/index.php',
    'inventory/grn'             => 'pages/inventory/grn/index.php',
    'inventory/grn/new'         => 'pages/inventory/grn/index.php',
    'inventory/grn/view'        => 'pages/inventory/grn/view.php',
    'inventory/stock'           => 'pages/inventory/stock/index.php',
    'inventory/orders/forecast' => 'pages/inventory/orders/forecast.php',
    'inventory/orders/list'     => 'pages/inventory/orders/list.php',
    'reports'                   => 'pages/reports/patient-visits.php',
    'reports/patient-visits'    => 'pages/reports/patient-visits.php',
    'reports/medicine-sales'    => 'pages/reports/medicine-sales.php',
    'reports/sales'             => 'pages/reports/medicine-sales.php',
    'reports/doctor'            => 'pages/reports/doctor.php',
    'reports/pending-mr-bonus'  => 'pages/reports/pending-mr-bonus.php',
    'reports/not-paid'          => 'pages/reports/not-paid.php',
    'reports/pharmacy-removals' => 'pages/reports/pharmacy-removals.php',
    'reports/grn'               => 'pages/reports/grn.php',
    'reports/medicine'          => 'pages/inventory/stock/index.php',
    'logs'                              => 'pages/logs/index.php',
    'system/settings'                   => 'pages/system/settings/index.php',
    'system/settings/client-profile'   => 'pages/system/settings/client-profile.php',
    'system/settings/clinic-profile'   => 'pages/system/settings/client-profile.php',
    'system/settings/departments'      => 'pages/system/settings/departments.php',
    'system/settings/payment-methods'  => 'pages/system/settings/payment-methods.php',
    'system/settings/clinic-master'     => 'pages/system/settings/clinic-master.php',
    'system/settings/medicine-brands'     => 'pages/system/settings/medicine-brands.php',
    'system/settings/duplicate-medicines' => 'pages/system/settings/duplicate-medicines.php',
    'system/settings/reset-stock'         => 'pages/system/settings/reset-stock.php',
    'system/settings/database-migration'  => 'pages/system/settings/database-migration.php',
    'system/settings/role-access'       => 'pages/system/settings/role-access.php',
    'system/settings/diagnostic-halth'  => 'pages/system/settings/diagnostic-halth.php',
    'system/settings/diagnostic-health' => 'pages/system/settings/diagnostic-halth.php',
    'system/refresh-db'                 => 'pages/system/refresh-db.php',
];

// Route Permissions Mapping
$routePermissions = [
    'home'                              => 'page:home',
    'users'                             => 'page:users',
    'patients'                          => 'page:patients',
    'items'                             => 'page:items',
    'companies'                         => 'page:companies',
    'medical-rep'                       => 'page:medical-rep',
    'inventory/grn'                     => 'page:inventory/grn',
    'inventory/grn/new'                 => 'page:inventory/grn',
    'inventory/grn/view'                => 'page:inventory/grn',
    'inventory/stock'                   => 'page:inventory/stock',
    'inventory/orders/forecast'         => 'page:inventory/orders',
    'inventory/orders/list'             => 'page:inventory/orders',
    'reports'                           => 'page:reports/visits',
    'reports/patient-visits'            => 'page:reports/visits',
    'reports/medicine-sales'            => 'page:reports/medicine-sales',
    'reports/sales'                     => 'page:reports/medicine-sales',
    'reports/doctor'                    => 'page:reports/doctor',
    'reports/pending-mr-bonus'          => 'page:reports/pending-mr-bonus',
    'reports/not-paid'                  => 'page:reports/not-paid',
    'reports/pharmacy-removals'         => 'page:reports/pharmacy-removals',
    'reports/grn'                       => 'page:reports/grn',
    'reports/medicine'                  => 'page:inventory/stock',
    'logs'                              => 'page:logs',
    'system/settings'                   => 'page:settings',
    'system/settings/client-profile'   => 'page:settings',
    'system/settings/clinic-profile'   => 'page:settings',
    'system/settings/departments'      => 'page:settings',
    'system/settings/payment-methods'  => 'page:settings',
    'system/settings/clinic-master'     => 'page:settings',
    'system/settings/medicine-brands'     => 'page:settings',
    'system/settings/duplicate-medicines' => 'page:settings',
    'system/settings/reset-stock'         => 'page:settings',
    'system/settings/database-migration'  => 'action:system_purge',
    'system/settings/role-access'       => 'page:settings',
    'system/settings/diagnostic-halth'  => 'page:settings',
    'system/settings/diagnostic-health' => 'page:settings',
    'system/refresh-db'                 => 'action:system_purge',
];

// Resolve target file from routes map
if (isset($routes[$page]) && file_exists(__DIR__ . '/' . $routes[$page])) {
    $targetFile = __DIR__ . '/' . $routes[$page];
} else {
    // Check if 404 page exists, otherwise fallback to home
    $targetFile = file_exists(__DIR__ . '/pages/errors/404.php')
        ? __DIR__ . '/pages/errors/404.php'
        : __DIR__ . '/pages/home/index.php';
}

// Verify permission for requested route
$requiredPermission = $routePermissions[$page] ?? 'page:home';

if (!can_access($requiredPermission)) {
    // Log violation
    if (function_exists('log_activity')) {
        log_activity('AUTH_VIOLATION', 'AUTH', "Unauthorized route access attempt to '$page' (Permission required: '$requiredPermission')", [
            'record_title' => $page
        ]);
    }
    $targetFile = __DIR__ . '/pages/errors/403.php';
}

$currentPage = $page;
$pageTitle = 'Dashboard';
$extraHead = '';

// Capture page content into buffer so variables like $pageTitle and $extraHead can be set inside the page file
ob_start();
include $targetFile;
$pageContent = ob_get_clean();

// Render modular layout wrappers
include __DIR__ . '/includes/layout_open.php';
echo $pageContent;
include __DIR__ . '/includes/layout_close.php';
?>
