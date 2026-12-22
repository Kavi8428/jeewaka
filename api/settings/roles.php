<?php
// api/settings/roles.php - Manage system roles
ob_start();
error_reporting(0);
ini_set('display_errors', '0');

include '../../connection.php';
header('Content-Type: application/json');

if (!$conn || $conn->connect_error) {
    ob_clean();
    echo json_encode(["success" => false, "error" => "Connection failed: " . ($conn ? $conn->connect_error : 'No DB handle')]);
    exit;
}

$action = $_GET['action'] ?? 'save';
$data   = json_decode(file_get_contents("php://input"), true);

if ($action === 'delete') {
    $id = intval($data['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(["success" => false, "error" => "Invalid role ID."]);
        exit;
    }

    // Check assigned users
    $checkUser = $conn->prepare("SELECT COUNT(*) AS cnt FROM user WHERE role_id = ?");
    $checkUser->bind_param("i", $id);
    $checkUser->execute();
    $uRes = $checkUser->get_result()->fetch_assoc();
    $checkUser->close();

    if ($uRes['cnt'] > 0) {
        echo json_encode(["success" => false, "error" => "Cannot delete role: {$uRes['cnt']} user(s) are assigned to this role."]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM role WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Role deleted successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => "Delete failed: " . $stmt->error]);
    }
    $stmt->close();
    exit;
}

// Add or Edit Role
$id          = intval($data['id'] ?? 0);
$name        = trim($data['name'] ?? '');
$description = trim($data['description'] ?? '');

if (empty($name)) {
    echo json_encode(["success" => false, "error" => "Role Name is required."]);
    exit;
}

if ($id > 0) {
    $stmt = $conn->prepare("UPDATE role SET name = ?, description = ? WHERE id = ?");
    $stmt->bind_param("ssi", $name, $description, $id);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "System role updated successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => "Error updating role: " . $stmt->error]);
    }
    $stmt->close();
} else {
    $stmt = $conn->prepare("INSERT INTO role (name, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $description);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "New system role added successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => "Error adding role: " . $stmt->error]);
    }
    $stmt->close();
}

$conn->close();
?>
