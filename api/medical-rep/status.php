<?php
// api/medical-rep/status.php - Toggle medical rep active (1) / inactive (0) status (RBAC: action:status_medical_reps)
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

if (!can_access('action:status_medical_reps')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Permission denied. Requires Activate / Inactivate Medical Reps permission.']);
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

$id = isset($input['id']) ? (int)$input['id'] : 0;
$status = isset($input['status']) ? (int)$input['status'] : -1;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid rep ID.']);
    exit;
}

if ($status !== 0 && $status !== 1) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid status. Expected 0 (inactive) or 1 (active).']);
    exit;
}

try {
    $stmt = $conn->prepare("UPDATE medi_rep SET status = ? WHERE id = ?");
    $stmt->bind_param("ii", $status, $id);
    if (!$stmt->execute()) {
        throw new Exception('Database error: ' . $stmt->error);
    }
    $stmt->close();

    if (function_exists('log_activity')) {
        $label = $status === 1 ? 'activated' : 'inactivated';
        log_activity('STATUS_CHANGE', 'MEDICAL_REP', "Medical Rep ID #$id was $label", [
            'record_id' => $id,
            'old' => ['status' => $status === 1 ? 0 : 1],
            'new' => ['status' => $status]
        ]);
    }

    echo json_encode([
        'success' => true,
        'id' => $id,
        'status' => $status,
        'message' => $status === 1 ? 'Medical Rep marked as Active.' : 'Medical Rep marked as Inactive.'
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
?>
