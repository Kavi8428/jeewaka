<?php
// api/stock/reset.php - Reset all stock quantities to 0 for physical stock counting (Admin only)
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../connection.php';
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
require_once __DIR__ . '/../../dashboard/includes/access_control.php';

$userRole = $_SESSION['role_name'] ?? $_SESSION['user_level'] ?? $_SESSION['role'] ?? '';
$isAdmin = (strpos(strtolower(trim($userRole)), 'admin') !== false);

if (!$isAdmin && !can_access('action:system_purge')) {
    echo json_encode(['success' => false, 'error' => 'Permission denied. Only General Admins can reset stock.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $res = $conn->query("
        SELECT
            COUNT(*) AS total_batches,
            SUM(CASE WHEN quantity > 0 THEN 1 ELSE 0 END) AS active_batches,
            COUNT(DISTINCT CASE WHEN quantity > 0 THEN medicine_id END) AS medicines_in_stock,
            COALESCE(SUM(CASE WHEN quantity > 0 THEN quantity ELSE 0 END), 0) AS total_units
        FROM stock
    ");
    $row = $res ? $res->fetch_assoc() : [];
    echo json_encode([
        'success' => true,
        'summary' => [
            'total_batches' => (int)($row['total_batches'] ?? 0),
            'active_batches' => (int)($row['active_batches'] ?? 0),
            'medicines_in_stock' => (int)($row['medicines_in_stock'] ?? 0),
            'total_units' => (float)($row['total_units'] ?? 0)
        ]
    ]);
    $conn->close();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$confirmText = isset($input['confirm_text']) ? trim($input['confirm_text']) : '';

if ($confirmText !== 'RESET STOCK') {
    echo json_encode(['success' => false, 'error' => 'Please type RESET STOCK exactly to confirm.']);
    exit;
}

$conn->begin_transaction();
try {
    $upd = $conn->query("UPDATE stock SET quantity = 0 WHERE quantity != 0");
    if (!$upd) {
        throw new Exception('Failed to reset stock: ' . $conn->error);
    }
    $affected = $conn->affected_rows;
    $conn->commit();

    echo json_encode([
        'success' => true,
        'affected_batches' => $affected,
        'message' => "Stock reset complete. $affected batch(es) set to 0."
    ]);
} catch (Throwable $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
