<?php
// api/settings/permissions.php - Manage and configure Role + Department Permission Matrix overrides
ob_start();
error_reporting(0);
ini_set('display_errors', '0');

include_once __DIR__ . '/../../connection.php';
include_once __DIR__ . '/../../dashboard/includes/access_control.php';
include_once __DIR__ . '/../../includes/logger.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!isset($conn) || !$conn || $conn->connect_error) {
    ob_clean();
    echo json_encode(["success" => false, "error" => "Database connection unavailable."]);
    exit;
}

// Auto-bootstrap role_dept_permissions table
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

$action = $_GET['action'] ?? 'get';

// ── 1. GET PERMISSIONS FOR SPECIFIC (ROLE + DEPARTMENT) ──────────────────────
if ($action === 'get') {
    $roleId = intval($_GET['role_id'] ?? 1);
    $deptId = intval($_GET['department_id'] ?? 1);

    // Get catalog of all permissions
    $catalog = get_all_permissions_catalog();

    // Fetch names
    $roleName = 'Role';
    $deptName = 'Department';
    $rRes = $conn->query("SELECT name FROM role WHERE id = $roleId LIMIT 1");
    if ($rRes && $r = $rRes->fetch_assoc()) $roleName = $r['name'];
    $dRes = $conn->query("SELECT name FROM department WHERE id = $deptId LIMIT 1");
    if ($dRes && $d = $dRes->fetch_assoc()) $deptName = $d['name'];

    // Check if custom overrides exist in DB
    $customOverrides = [];
    $hasCustomRules = false;
    $stmt = $conn->prepare("SELECT permission_slug, is_allowed FROM role_dept_permissions WHERE role_id = ? AND department_id = ?");
    if ($stmt) {
        $stmt->bind_param("ii", $roleId, $deptId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $res->num_rows > 0) {
            $hasCustomRules = true;
            while ($row = $res->fetch_assoc()) {
                $customOverrides[$row['permission_slug']] = (int)$row['is_allowed'];
            }
        }
        $stmt->close();
    }

    // Default policy permissions
    $defaults = get_default_permissions_for($roleName, $deptName);
    $isSuper = in_array('*', $defaults, true);

    // Build permissions status map
    $resolvedPermissions = [];
    foreach ($catalog as $group => $items) {
        foreach ($items as $slug => $info) {
            if ($hasCustomRules) {
                $allowed = isset($customOverrides[$slug]) ? ($customOverrides[$slug] === 1) : false;
            } else {
                $allowed = $isSuper ? true : in_array($slug, $defaults, true);
            }
            $resolvedPermissions[$slug] = [
                'group'       => $group,
                'name'        => $info['name'],
                'description' => $info['desc'],
                'allowed'     => $allowed
            ];
        }
    }

    ob_clean();
    echo json_encode([
        "success"          => true,
        "role"             => ["id" => $roleId, "name" => $roleName],
        "department"       => ["id" => $deptId, "name" => $deptName],
        "has_custom_rules" => $hasCustomRules,
        "is_superuser"     => $isSuper && !$hasCustomRules,
        "permissions"      => $resolvedPermissions,
        "catalog"          => $catalog
    ]);
    exit;
}

// ── 2. SAVE PERMISSIONS FOR (ROLE + DEPARTMENT) ──────────────────────────────
if ($action === 'save') {
    $data = json_decode(file_get_contents("php://input"), true);
    if (!$data) {
        ob_clean();
        echo json_encode(["success" => false, "error" => "Invalid JSON payload."]);
        exit;
    }

    $roleId      = intval($data['role_id'] ?? 0);
    $deptId      = intval($data['department_id'] ?? 0);
    $permissions = $data['permissions'] ?? []; // Array of allowed slugs

    if ($roleId <= 0 || $deptId <= 0) {
        ob_clean();
        echo json_encode(["success" => false, "error" => "Role ID and Department ID are required."]);
        exit;
    }

    // Delete existing overrides for this pair
    $delStmt = $conn->prepare("DELETE FROM role_dept_permissions WHERE role_id = ? AND department_id = ?");
    if ($delStmt) {
        $delStmt->bind_param("ii", $roleId, $deptId);
        $delStmt->execute();
        $delStmt->close();
    }

    // Persist ALL catalog permissions (1 = allowed, 0 = explicitly denied)
    // so unchecked items like page:register / action:view_revenue are not re-enabled by defaults
    $allowedSet = array_flip(array_map('trim', $permissions));
    $catalog = get_all_permissions_catalog();

    $insStmt = $conn->prepare("INSERT INTO role_dept_permissions (role_id, department_id, permission_slug, is_allowed) VALUES (?, ?, ?, ?)");
    if ($insStmt) {
        foreach ($catalog as $group => $items) {
            foreach ($items as $slug => $info) {
                $isAllowed = isset($allowedSet[$slug]) ? 1 : 0;
                $insStmt->bind_param("iisi", $roleId, $deptId, $slug, $isAllowed);
                $insStmt->execute();
            }
        }
        $insStmt->close();
    }

    // Log Activity
    log_activity('UPDATE', 'SETTINGS', "Updated permission matrix rules for Role #$roleId in Department #$deptId", [
        'record_id' => "R{$roleId}_D{$deptId}",
        'new' => $permissions
    ]);

    ob_clean();
    echo json_encode([
        "success" => true,
        "message" => "Permission matrix rules updated successfully."
    ]);
    exit;
}

// ── 3. RESET TO SYSTEM DEFAULT POLICY ────────────────────────────────────────
if ($action === 'reset') {
    $data = json_decode(file_get_contents("php://input"), true);
    $roleId = intval($data['role_id'] ?? 0);
    $deptId = intval($data['department_id'] ?? 0);

    if ($roleId <= 0 || $deptId <= 0) {
        ob_clean();
        echo json_encode(["success" => false, "error" => "Role ID and Department ID are required."]);
        exit;
    }

    $delStmt = $conn->prepare("DELETE FROM role_dept_permissions WHERE role_id = ? AND department_id = ?");
    if ($delStmt) {
        $delStmt->bind_param("ii", $roleId, $deptId);
        $delStmt->execute();
        $delStmt->close();
    }

    log_activity('UPDATE', 'SETTINGS', "Reset permission matrix to default policy for Role #$roleId in Department #$deptId", [
        'record_id' => "R{$roleId}_D{$deptId}"
    ]);

    ob_clean();
    echo json_encode([
        "success" => true,
        "message" => "Permissions reset to default system policy."
    ]);
    exit;
}
