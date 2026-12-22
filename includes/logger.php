<?php
// includes/logger.php - Centralized Audit Logging Utility for Jeewaka Medical Center

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

/**
 * Log a system activity or CRUD operation with full responsibility & credibility metrics.
 *
 * @param string $action Action type: 'CREATE', 'UPDATE', 'DELETE', 'LOGIN', 'LOGOUT', 'STATUS_CHANGE', etc.
 * @param string $module Subsystem module: 'AUTH', 'USERS', 'PATIENTS', 'INVENTORY', 'GRN', 'SETTINGS', 'BILLING', 'SYSTEM'
 * @param string $description Clear narrative explanation of what was done
 * @param array $context Additional context metadata:
 *                       - 'record_id': Entity primary key (e.g. Patient ID, User ID, GRN No)
 *                       - 'record_title': Entity human name (e.g. "Paracetamol", "Kasun Perera")
 *                       - 'old': Pre-update data array/object
 *                       - 'new': Post-update data array/object
 *                       - 'user_id': Custom user ID override
 *                       - 'user_name': Custom user name override
 *                       - 'user_role': Custom user role override
 * @return bool True if logged successfully, false otherwise
 */
function log_activity(string $action, string $module, string $description, array $context = []): bool {
    try {
        global $conn;

        // Auto-connect if global $conn is missing
        if (!isset($conn) || !$conn || $conn->connect_error) {
            $connFile = __DIR__ . '/../connection.php';
            if (file_exists($connFile)) {
                include_once $connFile;
            }
        }

        if (!isset($conn) || !$conn || $conn->connect_error) {
            return false;
        }

        // Auto-bootstrap audit_logs table if not exists
        $conn->query("CREATE TABLE IF NOT EXISTS `audit_logs` (
          `id` BIGINT NOT NULL AUTO_INCREMENT,
          `user_id` INT NULL,
          `user_name` VARCHAR(100) NULL,
          `user_role` VARCHAR(50) NULL,
          `module` VARCHAR(50) NOT NULL,
          `action` VARCHAR(50) NOT NULL,
          `record_id` VARCHAR(100) NULL,
          `record_title` VARCHAR(255) NULL,
          `description` TEXT NOT NULL,
          `old_values` LONGTEXT NULL,
          `new_values` LONGTEXT NULL,
          `ip_address` VARCHAR(45) NOT NULL,
          `user_agent` VARCHAR(255) NULL,
          `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `idx_audit_created_at` (`created_at`),
          KEY `idx_audit_module_action` (`module`, `action`),
          KEY `idx_audit_user_id` (`user_id`),
          KEY `idx_audit_record` (`module`, `record_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // 1. Resolve User Identity
        $userId   = $context['user_id'] ?? ($_SESSION['user_id'] ?? null);
        $userName = $context['user_name'] ?? ($_SESSION['userName'] ?? ($_SESSION['user_name'] ?? null));
        $userRole = $context['user_role'] ?? ($_SESSION['user_level'] ?? ($_SESSION['role_name'] ?? null));

        if (($userId && (!$userName || !$userRole)) || (!$userId && isset($_SESSION['user_id']))) {
            $uIdToQuery = $userId ?? $_SESSION['user_id'];
            $stmtU = $conn->prepare("SELECT u.name, u.user_code, r.name AS role_name FROM user u LEFT JOIN role r ON r.id = u.role_id WHERE u.id = ? LIMIT 1");
            if ($stmtU) {
                $stmtU->bind_param("i", $uIdToQuery);
                $stmtU->execute();
                $uRes = $stmtU->get_result();
                if ($uRes && $uRow = $uRes->fetch_assoc()) {
                    $userId   = $userId ?? $uIdToQuery;
                    $userName = $userName ?? ($uRow['name'] . ' (' . $uRow['user_code'] . ')');
                    $userRole = $userRole ?? ($uRow['role_name'] ?? 'User');
                }
                $stmtU->close();
            }
        }

        // Fallback for unauthenticated actions
        if (!$userName) {
            $userName = 'System / Visitor';
        }
        if (!$userRole) {
            $userRole = 'System';
        }

        // 2. Resolve Client IP & Device User Agent
        $ipAddress = $_SERVER['HTTP_CLIENT_IP'] ?? ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
        if (strpos($ipAddress, ',') !== false) {
            $ipAddress = trim(explode(',', $ipAddress)[0]);
        }
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

        // 3. Serialize Old & New Snapshots if provided
        $recordId    = isset($context['record_id']) ? (string)$context['record_id'] : null;
        $recordTitle = isset($context['record_title']) ? (string)$context['record_title'] : null;
        $oldValues   = isset($context['old']) ? (is_string($context['old']) ? $context['old'] : json_encode($context['old'], JSON_UNESCAPED_UNICODE)) : null;
        $newValues   = isset($context['new']) ? (is_string($context['new']) ? $context['new'] : json_encode($context['new'], JSON_UNESCAPED_UNICODE)) : null;

        $action   = strtoupper(trim($action));
        $module   = strtoupper(trim($module));
        $uIdVal   = $userId ? (int)$userId : null;

        // 4. Insert Audit Log Entry
        $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, user_name, user_role, module, action, record_id, record_title, description, old_values, new_values, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param(
            "isssssssssss",
            $uIdVal,
            $userName,
            $userRole,
            $module,
            $action,
            $recordId,
            $recordTitle,
            $description,
            $oldValues,
            $newValues,
            $ipAddress,
            $userAgent
        );

        $result = $stmt->execute();
        $stmt->close();
        return $result;
    } catch (\Throwable $e) {
        // Non-blocking fail safe: ignore logger exceptions
        return false;
    }
}
