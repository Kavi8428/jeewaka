<?php
// api/medicine/status.php - Toggle medicine active (1) / inactive (0) status (RBAC: action:status_medicines)
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../connection.php';
require_once '../../dashboard/includes/access_control.php';
include_once '../../includes/logger.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required.']);
    exit;
}

if (!can_access('action:status_medicines')) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error' => 'Permission denied. Requires Activate / Inactivate Medicines permission.'
    ]);
    exit;
}

if (!isset($conn) || $conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Invalid request method. Use POST.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$medicineId = isset($input['medicine_id']) ? (int)$input['medicine_id'] : 0;
$status = isset($input['status']) ? (int)$input['status'] : -1;

if ($medicineId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid medicine_id.']);
    exit;
}

if ($status !== 0 && $status !== 1) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid status. Expected 0 (inactive) or 1 (active).']);
    exit;
}

try {
    $stmtCheck = $conn->prepare("SELECT id, name, status FROM medicine WHERE id = ? LIMIT 1");
    $stmtCheck->bind_param("i", $medicineId);
    $stmtCheck->execute();
    $resCheck = $stmtCheck->get_result();
    $med = $resCheck ? $resCheck->fetch_assoc() : null;
    $stmtCheck->close();

    if (!$med) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Medicine not found.']);
        exit;
    }

    $stmtUpdate = $conn->prepare("UPDATE medicine SET status = ? WHERE id = ?");
    $stmtUpdate->bind_param("ii", $status, $medicineId);
    if (!$stmtUpdate->execute()) {
        throw new Exception('Failed to update medicine status: ' . $stmtUpdate->error);
    }
    $stmtUpdate->close();

    $actionLabel = $status === 0 ? 'inactivated' : 'activated';
    if (function_exists('log_activity')) {
        log_activity('STATUS_CHANGE', 'MEDICINES', "Medicine \"{$med['name']}\" (#$medicineId) was $actionLabel", [
            'record_id' => $medicineId,
            'old' => ['status' => (int)$med['status']],
            'new' => ['status' => $status]
        ]);
    }

    echo json_encode([
        'success' => true,
        'medicine_id' => $medicineId,
        'name' => $med['name'],
        'status' => $status,
        'message' => "Medicine \"{$med['name']}\" has been {$actionLabel}."
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

if (isset($conn) && $conn) {
    $conn->close();
}
?>
