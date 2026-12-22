<?php
// api/logs/export.php - Stream CSV download of filtered audit logs
ob_start();
error_reporting(0);
ini_set('display_errors', '0');

include_once __DIR__ . '/../../connection.php';

if (!isset($conn) || !$conn || $conn->connect_error) {
    die("Database connection unavailable.");
}

$search   = trim($_GET['search'] ?? '');
$module   = trim($_GET['module'] ?? '');
$action   = trim($_GET['action'] ?? '');
$user     = intval($_GET['user_id'] ?? 0);
$range    = trim($_GET['range'] ?? 'all');
$fromDate = trim($_GET['from'] ?? '');
$toDate   = trim($_GET['to'] ?? '');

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

$filename = "JMC_Audit_Logs_" . date('Y-m-d_His') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

ob_clean();

$output = fopen('php://output', 'w');

// UTF-8 BOM for Excel
fputs($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'Log ID',
    'Timestamp (SLST)',
    'Operator Name',
    'Operator Role',
    'Subsystem Module',
    'Action Type',
    'Record Ref ID',
    'Record Descriptor',
    'Narrative Description',
    'IP Address',
    'Device / User Agent'
]);

$sql = "SELECT id, created_at, user_name, user_role, module, action, record_id, record_title, description, ip_address, user_agent 
        FROM audit_logs l 
        WHERE $whereClause 
        ORDER BY l.id DESC 
        LIMIT 5000";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();

if ($res && $res->num_rows > 0) {
    while ($r = $res->fetch_assoc()) {
        fputcsv($output, [
            $r['id'],
            $r['created_at'],
            $r['user_name'] ?? 'System',
            $r['user_role'] ?? 'System',
            $r['module'],
            $r['action'],
            $r['record_id'] ?? '-',
            $r['record_title'] ?? '-',
            $r['description'],
            $r['ip_address'],
            $r['user_agent'] ?? '-'
        ]);
    }
}

fclose($output);
$conn->close();
exit;
