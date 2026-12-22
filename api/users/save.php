<?php
// api/users/save.php - Add or edit system user accounts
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

$userId       = intval($data['userId'] ?? 0);
$userCode     = trim($data['userCode'] ?? '');
$fullName     = trim($data['fullName'] ?? '');
$password     = trim($data['password'] ?? '');
$roleId       = intval($data['roleId'] ?? 0);
$departmentId = intval($data['departmentId'] ?? 1);
$status       = isset($data['status']) ? intval($data['status']) : 1;

// Validation
if (empty($userCode)) {
    echo json_encode(["success" => false, "error" => "User Code is required."]);
    exit();
}
if (empty($fullName)) {
    echo json_encode(["success" => false, "error" => "Full Name is required."]);
    exit();
}
if ($userId === 0 && empty($password)) {
    echo json_encode(["success" => false, "error" => "Password is required for new accounts."]);
    exit();
}
if ($roleId <= 0) {
    echo json_encode(["success" => false, "error" => "Please select a valid role."]);
    exit();
}

// Check duplicate user_code
$codeCheck = $conn->prepare("SELECT id FROM user WHERE user_code = ? AND id != ?");
$codeCheck->bind_param("si", $userCode, $userId);
$codeCheck->execute();
$codeCheck->store_result();
if ($codeCheck->num_rows > 0) {
    $codeCheck->close();
    echo json_encode(["success" => false, "error" => "User Code '$userCode' is already assigned to another user."]);
    exit();
}
$codeCheck->close();

// Update vs Insert
if ($userId > 0) {
    // Check if user exists
    $stmtCheck = $conn->prepare("SELECT password FROM user WHERE id = ?");
    $stmtCheck->bind_param("i", $userId);
    $stmtCheck->execute();
    $resCheck = $stmtCheck->get_result();
    
    if (!$resCheck || $resCheck->num_rows === 0) {
        $stmtCheck->close();
        echo json_encode(["success" => false, "error" => "User account not found."]);
        exit();
    }
    
    $existing = $resCheck->fetch_assoc();
    $stmtCheck->close();

    // Preserve existing password if blank
    $finalPassword = !empty($password) ? $password : $existing['password'];

    $stmtUpdate = $conn->prepare("UPDATE user SET user_code = ?, name = ?, password = ?, role_id = ?, department_id = ?, status = ? WHERE id = ?");
    $stmtUpdate->bind_param("sssiiii", $userCode, $fullName, $finalPassword, $roleId, $departmentId, $status, $userId);

    if ($stmtUpdate->execute()) {
        echo json_encode(["success" => true, "message" => "User account updated successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => "Error updating user: " . $stmtUpdate->error]);
    }
    $stmtUpdate->close();
} else {
    // Insert new user
    $stmtInsert = $conn->prepare("INSERT INTO user (user_code, name, password, role_id, department_id, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmtInsert->bind_param("sssiii", $userCode, $fullName, $password, $roleId, $departmentId, $status);

    if ($stmtInsert->execute()) {
        $newId = $stmtInsert->insert_id;
        echo json_encode(["success" => true, "message" => "New user created successfully.", "id" => $newId]);
    } else {
        echo json_encode(["success" => false, "error" => "Error creating user: " . $stmtInsert->error]);
    }
    $stmtInsert->close();
}

$conn->close();
?>
