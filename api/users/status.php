<?php
// api/users/status.php - Toggle active/inactive status for a user
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../../connection.php';
require_once '../../dashboard/includes/access_control.php';

if (ob_get_length()) {
    ob_clean();
}

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "error" => "Authentication required. Please log in again."]);
    exit;
}

if (!can_access('action:status_users') && !can_access('action:users_manage')) {
    http_response_code(403);
    echo json_encode(["success" => false, "error" => "Access denied. Requires Activate / Inactivate System Users permission."]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["success" => false, "error" => "Invalid JSON payload."]);
    exit();
}

$userId = intval($data['userId'] ?? 0);
$status = intval($data['status'] ?? 0); // 1 = active, 0 = inactive
$currentUserId = intval($_SESSION['user_id'] ?? 0);

if ($userId <= 0) {
    echo json_encode(["success" => false, "error" => "Invalid user ID."]);
    exit();
}

// Safety Guard 1: Cannot deactivate own account
if ($userId === $currentUserId && $status === 0) {
    echo json_encode(["success" => false, "error" => "Security Restriction: You cannot deactivate your own logged-in account."]);
    exit();
}

// Safety Guard 2: Non-admins cannot change Admin accounts; cannot deactivate the last active administrator
$checkRoleSql = "SELECT u.role_id, r.name AS role_name FROM user u JOIN role r ON r.id = u.role_id WHERE u.id = ?";
$stmtRole = $conn->prepare($checkRoleSql);
$stmtRole->bind_param("i", $userId);
$stmtRole->execute();
$roleRes = $stmtRole->get_result();
$viewerRole = strtolower($_SESSION['role_name'] ?? $_SESSION['user_level'] ?? $_SESSION['role'] ?? '');
$viewerIsAdmin = strpos($viewerRole, 'admin') !== false;

if ($roleRes && $rRow = $roleRes->fetch_assoc()) {
    if (strtolower($rRow['role_name']) === 'admin') {
        if (!$viewerIsAdmin) {
            $stmtRole->close();
            http_response_code(403);
            echo json_encode(["success" => false, "error" => "Security Restriction: Only Administrators can change an Administrator account's status."]);
            exit();
        }
        if ($status === 0) {
            $adminCountRes = $conn->query("SELECT COUNT(*) AS total FROM user u JOIN role r ON r.id = u.role_id WHERE LOWER(r.name) = 'admin' AND u.status = 1");
            if ($adminCountRes && $aRow = $adminCountRes->fetch_assoc()) {
                if ((int)$aRow['total'] <= 1) {
                    $stmtRole->close();
                    echo json_encode(["success" => false, "error" => "Security Restriction: Cannot deactivate the last active Administrator account."]);
                    exit();
                }
            }
        }
    }
}
$stmtRole->close();

$stmt = $conn->prepare("UPDATE user SET status = ? WHERE id = ?");
$stmt->bind_param("ii", $status, $userId);

if ($stmt->execute()) {
    $statusText = $status === 1 ? 'activated' : 'deactivated';
    
    include_once __DIR__ . '/../../includes/logger.php';
    log_activity('STATUS_CHANGE', 'USERS', "User account ID #$userId was $statusText", [
        'record_id' => $userId,
        'old' => ['status' => $status === 1 ? 0 : 1],
        'new' => ['status' => $status]
    ]);

    echo json_encode(["success" => true, "message" => "User account has been $statusText."]);
} else {
    echo json_encode(["success" => false, "error" => "Database update failed: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
