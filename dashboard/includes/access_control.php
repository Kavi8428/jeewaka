<?php
// includes/access_control.php - Centralized Role + Department Access Control (RDAC) Engine for Jeewaka Medical Center

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

/**
 * Master catalog of all available permissions in the system.
 */
function get_all_permissions_catalog(): array {
    return [
        'Clinical & Dispensary Modules' => [
            'page:home'                  => ['name' => 'Dashboard Overview', 'desc' => 'Access main KPI dashboard and overview metrics'],
            'page:register'              => ['name' => 'Patient Registration (NFC)', 'desc' => 'Access standalone NFC patient intake & registration terminal'],
            'page:patients'              => ['name' => 'Patients Directory', 'desc' => 'Access patient directory, profiles, and NFC tag assignment'],
            'page:items'                 => ['name' => 'Medicines & Items Catalog', 'desc' => 'Browse and view medicine items and drug master lists'],
            'page:companies'             => ['name' => 'Pharma Companies', 'desc' => 'Manage pharmaceutical companies registry'],
            'page:medical-rep'           => ['name' => 'Medical Representatives', 'desc' => 'Manage medical reps and sponsorship contracts'],
            'page:inventory/grn'         => ['name' => 'GRN Invoices & Intake', 'desc' => 'Access and inspect Goods Received Notes from suppliers'],
            'page:inventory/stock'       => ['name' => 'Stock Levels & Batches', 'desc' => 'Inspect inventory stock quantities and expiry batches'],
            'page:inventory/orders'      => ['name' => 'Orders & Forecasting', 'desc' => 'Access order forecasting and supplier purchase orders'],
            'page:reports/visits'        => ['name' => 'Patient Visit Reports', 'desc' => 'View patient attendance and consultation history reports'],
            'page:reports/medicine-sales'=> ['name' => 'Medicine Sales Reports', 'desc' => 'View pharmacy dispensary and drug sales analytics'],
            'page:reports/doctor'        => ['name' => 'Doctor Activity Reports', 'desc' => 'Doctor consultation and billing reports'],
            'page:reports/pending-mr-bonus' => ['name' => 'Pending MR Bonus Report', 'desc' => 'View pending and partial medical rep bonus balances across GRNs'],
            'page:reports/not-paid'         => ['name' => 'Patient Not Paid Ledger', 'desc' => 'View patient unpaid balances, credit history, and settlement ledger'],
            'page:reports/pharmacy-removals'=> ['name' => 'Pharmacy Item Removals Report', 'desc' => 'View audit report of items removed from billed pharmacy prescriptions'],
            'page:reports/grn'              => ['name' => 'GRN Purchase Report', 'desc' => 'View and export GRN reports filtered by period, company, or item'],
            'page:pharmacy'              => ['name' => 'Pharmacy Dispensing Terminal', 'desc' => 'Access standalone pharmacy prescription dispensing UI'],
            'page:payment'               => ['name' => 'Cashier & Billing Terminal', 'desc' => 'Access standalone cashier billing and receipt settlement UI']
        ],
        'System Administration & Security' => [
            'page:users'                 => ['name' => 'System User Management', 'desc' => 'Manage staff logins, role assignments, and user accounts'],
            'page:logs'                  => ['name' => 'System Audit Logs', 'desc' => 'Inspect forensic audit trails and staff activity history'],
            'page:settings'              => ['name' => 'System Settings & Masters', 'desc' => 'Manage clinic profile, branding, gateways, and master data'],
        ],
        'Actions & Features' => [
            'action:stock_adjust'        => ['name' => 'Stock Adjustments & Corrections', 'desc' => 'Perform manual stock increases, write-offs, and batch changes'],
            'action:grn_create'          => ['name' => 'Create / Edit GRN Entries', 'desc' => 'Create new GRN supplier invoices and intake inventory batches'],
            'action:users_manage'        => ['name' => 'Create / Edit System Users', 'desc' => 'Create new staff logins, update roles, or delete users'],
            'action:settings_manage'     => ['name' => 'Modify Clinic Settings', 'desc' => 'Update clinic details, payment methods, and master catalogs'],
            'action:system_purge'        => ['name' => 'Database Refresh & Purge', 'desc' => 'Perform database purges and reset operations'],
            'action:view_revenue'        => ['name' => 'See Company Revenue Figures', 'desc' => 'Allow viewing financial earnings, revenue statistics, and monetary reports across all dashboards and reports'],
            'action:pharmacy_remove_item'=> ['name' => 'Approve Pharmacy Item Removal', 'desc' => 'Authorize removing medicines from unsettled billed prescriptions and restoring stock']
        ],
        'Entity Status Management' => [
            'action:status_patients'     => ['name' => 'Activate / Inactivate Patients', 'desc' => 'Toggle patients (and their NFC loyalty cards) between Active, Inactive, or Lost'],
            'action:status_medicines'    => ['name' => 'Activate / Inactivate Medicines', 'desc' => 'Toggle medicines/items between Active and Inactive across Stock, Pharmacy, GRN & Orders'],
            'action:status_companies'    => ['name' => 'Activate / Inactivate Companies', 'desc' => 'Toggle pharmaceutical supplier companies between Active and Inactive'],
            'action:status_medical_reps' => ['name' => 'Activate / Inactivate Medical Reps', 'desc' => 'Toggle medical representatives between Active and Inactive'],
            'action:status_users'        => ['name' => 'Activate / Inactivate System Users', 'desc' => 'Enable or disable non-admin staff accounts (cannot affect own account or Admin accounts)']
        ]
    ];
}

/**
 * Standard default permissions matrix based on (Role + Department).
 */
function get_default_permissions_for(string $role, string $department): array {
    $role = strtolower(trim($role));
    $dept = strtolower(trim($department));

    // 1. Admin in Administration Department -> Superuser (ALL permissions)
    if (strpos($role, 'admin') !== false && (strpos($dept, 'admin') !== false || empty($dept))) {
        return ['*']; // Wildcard full access
    }

    // 2. Admin in Pharmacy Department -> GRN, Pharmacy reports, read-only stock, pharmacy terminal.
    if (strpos($role, 'admin') !== false && strpos($dept, 'pharmacy') !== false) {
        return [
            'page:home',
            'page:items',
            'page:companies',
            'page:medical-rep',
            'page:inventory/grn',
            'page:inventory/stock',
            'page:inventory/orders',
            'page:reports/medicine-sales',
            'page:reports/pending-mr-bonus',
            'page:reports/pharmacy-removals',
            'page:reports/grn',
            'page:pharmacy',
            'page:register',
            'action:grn_create',
            'action:pharmacy_remove_item',
            'action:view_revenue'
        ];
    }

    // 3. Nurse permissions based on specific Department rules:
    if (strpos($role, 'nurse') !== false) {
        // A. Pharmacy Nurse: Can access Pharmacy terminal AND Registration screen. Cannot access Cashier terminal.
        if (strpos($dept, 'pharmacy') !== false) {
            return [
                'page:home',
                'page:pharmacy',
                'page:register',
                'page:items',
                'page:inventory/stock'
            ];
        }

        // B. Registration Nurse: Can access Registration screen. CANNOT access Pharmacy terminal or Cashier terminal.
        if (strpos($dept, 'register') !== false || strpos($dept, 'registration') !== false || strpos($dept, 'nfc') !== false || strpos($dept, 'front') !== false) {
            return [
                'page:home',
                'page:register',
                'page:patients',
                'page:reports/visits'
            ];
        }

        // C. Cashier Nurse / Cashier Dept: Can access Cashier terminal. CANNOT access Pharmacy terminal or Registration terminal.
        if (strpos($dept, 'cashier') !== false || strpos($dept, 'billing') !== false || strpos($dept, 'account') !== false) {
            return [
                'page:home',
                'page:payment',
                'page:patients',
                'page:reports/visits'
            ];
        }

        // D. General Clinic Nurse / OPD / All-Access Clinic: Can access ALL screens (Registration, Pharmacy, Cashier, Dashboard).
        return [
            'page:home',
            'page:register',
            'page:pharmacy',
            'page:payment',
            'page:patients',
            'page:items',
            'page:inventory/stock',
            'page:reports/visits'
        ];
    }

    // 4. Doctor in OPD / General Clinic -> Patients, Visits, Doctor report, items/stock lookup, pharmacy & registration lookup
    if (strpos($role, 'doctor') !== false) {
        return [
            'page:home',
            'page:register',
            'page:patients',
            'page:items',
            'page:inventory/stock',
            'page:reports/visits',
            'page:reports/doctor',
            'page:pharmacy',
            'action:view_revenue'
        ];
    }

    // 5. Cashier / Accounts (Non-nurse) -> Billing terminal, patient search, visit reports
    if (strpos($role, 'cashier') !== false || strpos($dept, 'cashier') !== false || strpos($dept, 'account') !== false) {
        return [
            'page:home',
            'page:payment',
            'page:patients',
            'page:reports/visits'
        ];
    }

    // 6. General fallback
    if (strpos($role, 'admin') !== false) {
        return ['*'];
    }

    return [
        'page:home',
        'page:register',
        'page:patients',
        'page:reports/visits'
    ];
}

/**
 * Fetch permissions for a specific role ID and department ID.
 * Resolves database matrix overrides with fallback to default policy.
 */
function get_effective_permissions(int $roleId, int $departmentId, ?string $roleName = null, ?string $deptName = null): array {
    global $conn;

    if (!isset($conn) || !$conn || $conn->connect_error) {
        $connFile = __DIR__ . '/../../connection.php';
        if (file_exists($connFile)) {
            include_once $connFile;
        }
    }

    // Always resolve names from DB if roleId/departmentId are valid
    if (isset($conn) && $conn) {
        $stmtR = $conn->prepare("SELECT name FROM role WHERE id = ? LIMIT 1");
        if ($stmtR) {
            $stmtR->bind_param("i", $roleId);
            $stmtR->execute();
            $resR = $stmtR->get_result();
            if ($resR && $r = $resR->fetch_assoc()) $roleName = $r['name'];
            $stmtR->close();
        }

        $stmtD = $conn->prepare("SELECT name FROM department WHERE id = ? LIMIT 1");
        if ($stmtD) {
            $stmtD->bind_param("i", $departmentId);
            $stmtD->execute();
            $resD = $stmtD->get_result();
            if ($resD && $d = $resD->fetch_assoc()) $deptName = $d['name'];
            $stmtD->close();
        }
    }

    $roleName = $roleName ?? 'Nurse';
    $deptName = $deptName ?? 'Registration';

    // Check if database overrides exist
    if (isset($conn) && $conn) {
        $conn->query("CREATE TABLE IF NOT EXISTS `role_dept_permissions` (
          `id` INT NOT NULL AUTO_INCREMENT,
          `role_id` INT NOT NULL,
          `department_id` INT NOT NULL,
          `permission_slug` VARCHAR(100) NOT NULL,
          `is_allowed` TINYINT(1) NOT NULL DEFAULT 1,
          PRIMARY KEY (`id`),
          UNIQUE KEY `idx_role_dept_perm` (`role_id`, `department_id`, `permission_slug`),
          KEY `idx_lookup` (`role_id`, `department_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $stmt = $conn->prepare("SELECT permission_slug, is_allowed FROM role_dept_permissions WHERE role_id = ? AND department_id = ?");
        if ($stmt) {
            $stmt->bind_param("ii", $roleId, $departmentId);
            $stmt->execute();
            $res = $stmt->get_result();
            
            if ($res && $res->num_rows > 0) {
                $hasExplicitRegisterRule = false;
                $hasExplicitRevenueRule = false;
                $hasExplicitRemovalsReportRule = false;
                $hasExplicitRemoveItemRule = false;
                $hasExplicitGrnReportRule = false;
                $allowed = [];
                while ($row = $res->fetch_assoc()) {
                    if ($row['permission_slug'] === 'page:register') {
                        $hasExplicitRegisterRule = true;
                    }
                    if ($row['permission_slug'] === 'action:view_revenue') {
                        $hasExplicitRevenueRule = true;
                    }
                    if ($row['permission_slug'] === 'page:reports/pharmacy-removals') {
                        $hasExplicitRemovalsReportRule = true;
                    }
                    if ($row['permission_slug'] === 'action:pharmacy_remove_item') {
                        $hasExplicitRemoveItemRule = true;
                    }
                    if ($row['permission_slug'] === 'page:reports/grn') {
                        $hasExplicitGrnReportRule = true;
                    }
                    if ((int)$row['is_allowed'] === 1) {
                        $allowed[] = $row['permission_slug'];
                    }
                }
                $stmt->close();

                $defaultRules = get_default_permissions_for($roleName, $deptName);
                
                // Fallbacks for newly cataloged items in older database override sets
                if (!$hasExplicitRegisterRule && in_array('page:register', $defaultRules, true)) {
                    $allowed[] = 'page:register';
                }
                if (!$hasExplicitRevenueRule && in_array('action:view_revenue', $defaultRules, true)) {
                    $allowed[] = 'action:view_revenue';
                }
                if (!$hasExplicitRemovalsReportRule && (in_array('*', $defaultRules, true) || in_array('page:reports/pharmacy-removals', $defaultRules, true))) {
                    $allowed[] = 'page:reports/pharmacy-removals';
                }
                if (!$hasExplicitRemoveItemRule && (in_array('*', $defaultRules, true) || in_array('action:pharmacy_remove_item', $defaultRules, true))) {
                    $allowed[] = 'action:pharmacy_remove_item';
                }
                if (!$hasExplicitGrnReportRule && (in_array('*', $defaultRules, true) || in_array('page:reports/grn', $defaultRules, true))) {
                    $allowed[] = 'page:reports/grn';
                }

                return $allowed;
            }
            $stmt->close();
        }
    }

    // Default policy fallback
    return get_default_permissions_for($roleName, $deptName);
}

/**
 * Check if the currently authenticated session user has access to a specific permission slug.
 */
function can_access(string $permissionSlug): bool {
    global $currentUser, $userRole, $userDepartmentName, $userRoleId, $userDepartmentId;

    if (!isset($_SESSION['user_id']) && !isset($currentUser)) {
        return false;
    }

    $role = strtolower($userRole ?? ($_SESSION['user_level'] ?? ($_SESSION['role_name'] ?? 'user')));
    $dept = strtolower($userDepartmentName ?? ($_SESSION['department_name'] ?? 'general clinic'));
    $rId  = (int)($userRoleId ?? ($_SESSION['role_id'] ?? 0));
    $dId  = (int)($userDepartmentId ?? ($_SESSION['department_id'] ?? 0));

    if ($rId <= 0) {
        return false;
    }

    // Admin in Administration department has global override
    if (strpos($role, 'admin') !== false && (strpos($dept, 'admin') !== false || empty($dept))) {
        return true;
    }

    $perms = get_effective_permissions($rId, $dId, $role, $dept);

    if (in_array('*', $perms, true)) {
        return true;
    }

    return in_array($permissionSlug, $perms, true);
}

/**
 * Enforce permission requirement; terminates with 403 screen if access is denied.
 */
function require_access(string $permissionSlug): void {
    if (!can_access($permissionSlug)) {
        // Log unauthorized attempt if logger available
        $loggerFile = __DIR__ . '/../../includes/logger.php';
        if (file_exists($loggerFile)) {
            include_once $loggerFile;
            log_activity('AUTH_VIOLATION', 'AUTH', "Access Denied to '$permissionSlug'", [
                'record_title' => $permissionSlug
            ]);
        }

        $error403 = __DIR__ . '/../pages/errors/403.php';
        if (file_exists($error403)) {
            $requiredPermission = $permissionSlug;
            include $error403;
            exit();
        } else {
            http_response_code(403);
            die("<h1>403 Forbidden</h1><p>Access Denied: You do not have permission for '$permissionSlug'.</p>");
        }
    }
}
