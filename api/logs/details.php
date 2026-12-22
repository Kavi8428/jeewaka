<?php
// api/logs/details.php - Fetch detailed before/after diff for a specific audit log record
ob_start();
error_reporting(0);
ini_set('display_errors', '0');

include_once __DIR__ . '/../../connection.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!isset($conn) || !$conn || $conn->connect_error) {
    ob_clean();
    echo json_encode(["success" => false, "error" => "Database connection unavailable."]);
    exit;
}

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    ob_clean();
    echo json_encode(["success" => false, "error" => "Invalid audit log ID."]);
    exit;
}

try {
    $stmt = $conn->prepare("SELECT id, user_id, user_name, user_role, module, action, record_id, record_title, description, old_values, new_values, ip_address, user_agent, created_at FROM audit_logs WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $row = $res->fetch_assoc()) {
        $row['id'] = (int)$row['id'];
        $row['old_parsed'] = $row['old_values'] ? json_decode($row['old_values'], true) : null;
        $row['new_parsed'] = $row['new_values'] ? json_decode($row['new_values'], true) : null;

        ob_clean();
        echo json_encode([
            "success" => true,
            "log" => $row
        ]);
    } else {
        ob_clean();
        echo json_encode(["success" => false, "error" => "Audit log entry not found."]);
    }
    $stmt->close();
    $conn->close();
} catch (\Throwable $e) {
    ob_clean();
    echo json_encode(["success" => false, "error" => "Error loading log details: " . $e->getMessage()]);
}
