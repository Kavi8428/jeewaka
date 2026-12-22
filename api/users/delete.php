<?php
// api/users/delete.php - Delete system user account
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

if (!can_access('action:users_manage')) {
    http_response_code(403);
    echo json_encode(["success" => false, "error" => "Access denied"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["success" => false, "error" => "Invalid JSON payload."]);
    exit();
}

$userId = intval($data['userId'] ?? 0);
$currentUserId = intval($_SESSION['user_id'] ?? 0);

if ($userId <= 0) {
    echo json_encode(["success" => false, "error" => "Invalid user ID."]);
    exit();
}

// Guard 1: Cannot delete self
if ($userId === $currentUserId) {
    echo json_encode(["success" => false, "error" => "Security Restriction: You cannot delete your own logged-in account."]);
    exit();
}

// Guard 2: Cannot delete last active admin
$checkRoleSql = "SELECT u.role_id, r.name AS role_name FROM user u JOIN role r ON r.id = u.role_id WHERE u.id = ?";
$stmtRole = $conn->prepare($checkRoleSql);
$stmtRole->bind_param("i", $userId);
$stmtRole->execute();
$roleRes = $stmtRole->get_result();

if ($roleRes && $rRow = $roleRes->fetch_assoc()) {
    if (strtolower($rRow['role_name']) === 'admin') {
        $adminCountRes = $conn->query("SELECT COUNT(*) AS total FROM user u JOIN role r ON r.id = u.role_id WHERE LOWER(r.name) = 'admin' AND u.status = 1");
        if ($adminCountRes && $aRow = $adminCountRes->fetch_assoc()) {
            if ((int)$aRow['total'] <= 1) {
                $stmtRole->close();
                echo json_encode(["success" => false, "error" => "Security Restriction: Cannot delete the last active Administrator account."]);
                exit();
            }
        }
    }
}
$stmtRole->close();

// Check dependencies in medical_session
$sessionCheck = $conn->prepare("SELECT id FROM medical_session WHERE doctor_id = ? OR nurse_id = ? LIMIT 1");
$sessionCheck->bind_param("ii", $userId, $userId);
$sessionCheck->execute();
$sessionCheck->store_result();

if ($sessionCheck->num_rows > 0) {
    $sessionCheck->close();
    // Soft delete by deactivating user instead of hard deletion to maintain clinical record integrity
    $softDelete = $conn->prepare("UPDATE user SET status = 0 WHERE id = ?");
    $softDelete->bind_param("i", $userId);
    $softDelete->execute();
    $softDelete->close();

    echo json_encode([
        "success" => true,
        "message" => "Account has active clinical session records attached. Account has been safely deactivated instead of deleted."
    ]);
    $conn->close();
    exit();
}
$sessionCheck->close();

// Perform deletion
$stmtDelete = $conn->prepare("DELETE FROM user WHERE id = ?");
$stmtDelete->bind_param("i", $userId);

if ($stmtDelete->execute()) {
    // Delete user sessions if any
    $conn->query("DELETE FROM user_sessions WHERE user_id = $userId");
    
    include_once __DIR__ . '/../../includes/logger.php';
    log_activity('DELETE', 'USERS', "Deleted user account ID #$userId", [
        'record_id' => $userId
    ]);

    echo json_encode(["success" => true, "message" => "User account deleted successfully."]);
} else {
    echo json_encode(["success" => false, "error" => "Failed to delete user: " . $stmtDelete->error]);
}

$stmtDelete->close();
$conn->close();
?>
