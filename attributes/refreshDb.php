<?php
// attributes/refreshDb.php - Permanently purge transactional records before a cutoff date
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once __DIR__ . '/../connection.php';
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
require_once __DIR__ . '/../dashboard/includes/access_control.php';

if (!can_access('action:system_purge')) {
    echo json_encode(['success' => false, 'message' => 'Permission denied.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$cutoff = isset($input['cutoff_date']) ? trim($input['cutoff_date']) : '';

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $cutoff)) {
    echo json_encode(['success' => false, 'message' => 'Invalid cutoff date.']);
    exit;
}

$cutoffDateTime = $cutoff . ' 00:00:00';
$tables = [
    'cashier',
    'pharmacy_data',
    'pharmacy_session',
    'medical_session',
    'grn_mr_bonus_log',
    'grn_items',
    'grn',
    'activity_logs'
];

$conn->begin_transaction();
$deleted = [];
$totalDeleted = 0;

try {
    foreach ($tables as $tbl) {
        $existsRes = $conn->query("SHOW TABLES LIKE '$tbl'");
        if (!$existsRes || $existsRes->num_rows === 0) continue;

        $colRes = $conn->query("SHOW COLUMNS FROM `$tbl` LIKE 'created_at'");
        if (!$colRes || $colRes->num_rows === 0) continue;

        $stmt = $conn->prepare("DELETE FROM `$tbl` WHERE created_at < ?");
        if (!$stmt) continue;
        $stmt->bind_param('s', $cutoffDateTime);
        if (!$stmt->execute()) {
            throw new Exception("Failed purging $tbl: " . $stmt->error);
        }
        $affected = $stmt->affected_rows;
        $deleted[$tbl] = $affected;
        $totalDeleted += $affected;
        $stmt->close();
    }

    $conn->commit();
    echo json_encode([
        'success' => true,
        'message' => "Purged $totalDeleted record(s) created before $cutoff.",
        'deleted' => $deleted
    ]);
} catch (Throwable $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
