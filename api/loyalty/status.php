<?php
// api/loyalty/status.php - Toggle NFC loyalty card status (active / inactive / lost) (RBAC: action:status_patients)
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

if (!can_access('action:status_patients')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Permission denied. Requires Activate / Inactivate Patients permission.']);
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

$cardUid = trim($input['card_uid'] ?? '');
$status = strtolower(trim($input['status'] ?? ''));

if ($cardUid === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Card UID is required.']);
    exit;
}

if (!in_array($status, ['active', 'inactive', 'lost'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid status. Expected active, inactive, or lost.']);
    exit;
}

try {
    $stmt = $conn->prepare("UPDATE loyalty_cards SET status = ? WHERE card_uid = ?");
    $stmt->bind_param("ss", $status, $cardUid);
    if (!$stmt->execute()) {
        throw new Exception('Database error: ' . $stmt->error);
    }
    $affected = $stmt->affected_rows;
    $stmt->close();

    if (function_exists('log_activity')) {
        log_activity('STATUS_CHANGE', 'LOYALTY', "Loyalty card $cardUid set to '$status'", [
            'record_id' => $cardUid,
            'new' => ['status' => $status]
        ]);
    }

    echo json_encode([
        'success' => true,
        'card_uid' => $cardUid,
        'status' => $status,
        'affected' => $affected,
        'message' => "Loyalty card status updated to '$status'."
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
?>
