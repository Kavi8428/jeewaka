<?php
// api/logs/list.php - Fetch paginated, filtered audit activity logs & statistics
ob_start();
error_reporting(0);
ini_set('display_errors', '0');

include_once __DIR__ . '/../../connection.php';
include_once __DIR__ . '/../../includes/logger.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!isset($conn) || !$conn || $conn->connect_error) {
    ob_clean();
    echo json_encode(["success" => false, "error" => "Database connection unavailable."]);
    exit;
}

try {
    // 1. Ensure table exists
    log_activity('VIEW', 'SYSTEM', 'Accessed Audit Logs Dashboard', ['user_id' => $_SESSION['user_id'] ?? null]);

    // 2. Query Parameters
    $search  = trim($_GET['search'] ?? '');
    $module  = trim($_GET['module'] ?? '');
    $action  = trim($_GET['action'] ?? '');
    $user    = intval($_GET['user_id'] ?? 0);
    $range   = trim($_GET['range'] ?? 'all');
    $fromDate = trim($_GET['from'] ?? '');
    $toDate   = trim($_GET['to'] ?? '');
    $page    = max(1, intval($_GET['page'] ?? 1));
    $limit   = max(10, min(200, intval($_GET['limit'] ?? 25)));
    $offset  = ($page - 1) * $limit;

    // 3. Build WHERE Conditions
    $where = ["1=1"];
    $params = [];
    $types  = "";

    if (!empty($search)) {
        $where[] = "(l.description LIKE ? OR l.user_name LIKE ? OR l.record_title LIKE ? OR l.record_id LIKE ?)";
        $sTerm = '%' . $search . '%';
        $params[] = $sTerm;
        $params[] = $sTerm;
        $params[] = $sTerm;
        $params[] = $sTerm;
        $types .= "ssss";
    }

    if (!empty($module) && $module !== 'ALL') {
        $where[] = "l.module = ?";
        $params[] = strtoupper($module);
        $types .= "s";
    }

    if (!empty($action) && $action !== 'ALL') {
        $where[] = "l.action = ?";
        $params[] = strtoupper($action);
        $types .= "s";
    }

    if ($user > 0) {
        $where[] = "l.user_id = ?";
        $params[] = $user;
        $types .= "i";
    }

    // Date Filtering
    $today = date('Y-m-d');
    if ($range === 'today') {
        $where[] = "DATE(l.created_at) = ?";
        $params[] = $today;
        $types .= "s";
    } elseif ($range === 'yesterday') {
        $where[] = "DATE(l.created_at) = SUBDATE(?, 1)";
        $params[] = $today;
        $types .= "s";
    } elseif ($range === '7days') {
        $where[] = "l.created_at >= SUBDATE(NOW(), INTERVAL 7 DAY)";
    } elseif ($range === 'month') {
        $where[] = "l.created_at >= SUBDATE(NOW(), INTERVAL 30 DAY)";
    } elseif ($range === 'custom') {
        if (!empty($fromDate)) {
            $where[] = "DATE(l.created_at) >= ?";
            $params[] = $fromDate;
            $types .= "s";
        }
        if (!empty($toDate)) {
            $where[] = "DATE(l.created_at) <= ?";
            $params[] = $toDate;
            $types .= "s";
        }
    }

    $whereClause = implode(" AND ", $where);

    // 4. Fetch Total Count
    $countSql = "SELECT COUNT(*) AS total FROM audit_logs l WHERE $whereClause";
    $countStmt = $conn->prepare($countSql);
    if (!empty($params)) {
        $countStmt->bind_param($types, ...$params);
    }
    $countStmt->execute();
    $totalRecords = (int)($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
    $countStmt->close();

    // 5. Fetch Paginated Logs
    $sql = "SELECT l.id, l.user_id, l.user_name, l.user_role, l.module, l.action, l.record_id, l.record_title, l.description, l.ip_address, l.created_at, (l.old_values IS NOT NULL OR l.new_values IS NOT NULL) AS has_diff 
            FROM audit_logs l 
            WHERE $whereClause 
            ORDER BY l.id DESC 
            LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($sql);
    $bindTypes = $types . "ii";
    $bindParams = array_merge($params, [$limit, $offset]);
    $stmt->bind_param($bindTypes, ...$bindParams);
    $stmt->execute();
    $res = $stmt->get_result();

    $logs = [];
    if ($res && $res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            $row['id']        = (int)$row['id'];
            $row['user_id']   = $row['user_id'] ? (int)$row['user_id'] : null;
            $row['has_diff']  = (bool)$row['has_diff'];
            $logs[]           = $row;
        }
    }
    $stmt->close();

    // 6. Fetch Telemetry Stats
    $statTotalToday = 0;
    $statCritical = 0;
    $statOperators = 0;

    $sRes1 = $conn->query("SELECT COUNT(*) AS cnt FROM audit_logs WHERE DATE(created_at) = CURDATE()");
    if ($sRes1 && $r = $sRes1->fetch_assoc()) $statTotalToday = (int)$r['cnt'];

    $sRes2 = $conn->query("SELECT COUNT(*) AS cnt FROM audit_logs WHERE action IN ('DELETE', 'PURGE', 'STATUS_CHANGE') AND created_at >= SUBDATE(NOW(), INTERVAL 30 DAY)");
    if ($sRes2 && $r = $sRes2->fetch_assoc()) $statCritical = (int)$r['cnt'];

    $sRes3 = $conn->query("SELECT COUNT(DISTINCT user_id) AS cnt FROM audit_logs WHERE user_id IS NOT NULL AND created_at >= SUBDATE(NOW(), INTERVAL 7 DAY)");
    if ($sRes3 && $r = $sRes3->fetch_assoc()) $statOperators = (int)$r['cnt'];

    // 7. Distinct Operators for Filter Dropdown
    $operators = [];
    $opRes = $conn->query("SELECT DISTINCT user_id, user_name, user_role FROM audit_logs WHERE user_id IS NOT NULL ORDER BY user_name ASC");
    if ($opRes && $opRes->num_rows > 0) {
        while ($op = $opRes->fetch_assoc()) {
            $operators[] = [
                'id' => (int)$op['user_id'],
                'name' => $op['user_name'],
                'role' => $op['user_role']
            ];
        }
    }

    ob_clean();
    echo json_encode([
        "success" => true,
        "logs" => $logs,
        "total" => $totalRecords,
        "page" => $page,
        "limit" => $limit,
        "total_pages" => ceil($totalRecords / $limit),
        "stats" => [
            "total_today" => $statTotalToday,
            "critical_actions" => $statCritical,
            "active_operators" => $statOperators
        ],
        "operators" => $operators
    ]);

    $conn->close();
} catch (\Throwable $e) {
    ob_clean();
    echo json_encode([
        "success" => false,
        "error" => "Failed to load audit logs: " . $e->getMessage()
    ]);
}
