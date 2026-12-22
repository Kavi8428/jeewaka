<?php
include "../../connection.php";
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["status" => "error", "message" => "Invalid data"]);
    exit();
}

$userId = intval($data['userId'] ?? 0);
$userCode = trim($data['userCode'] ?? '');
$fullName = trim($data['fullName'] ?? '');
$password = trim($data['password'] ?? '');
$levelStr = strtolower(trim($data['userLevel'] ?? ''));

// Resolve role_id from level string
$roleId = 2; // Default to nurse
if (strpos($levelStr, 'doctor') !== false) {
    $roleId = 1;
} elseif (strpos($levelStr, 'admin') !== false) {
    $roleId = 3;
}

$stmt_check = $conn->prepare("SELECT id FROM user WHERE id = ?");
$stmt_check->bind_param("i", $userId);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows > 0) {
    $stmt_check->close();
    $stmt_update = $conn->prepare("UPDATE user SET user_code = ?, name = ?, password = ?, role_id = ? WHERE id = ?");
    $stmt_update->bind_param("sssii", $userCode, $fullName, $password, $roleId, $userId);

    if ($stmt_update->execute()) {
        echo json_encode(["status" => "success", "message" => "Record updated successfully"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error updating record: " . $stmt_update->error]);
    }
    $stmt_update->close();
} else {
    $stmt_check->close();
    $stmt_insert = $conn->prepare("INSERT INTO user (user_code, name, password, role_id, department_id, status) VALUES (?, ?, ?, ?, 1, 1)");
    $stmt_insert->bind_param("sssi", $userCode, $fullName, $password, $roleId);

    if ($stmt_insert->execute()) {
        echo json_encode(["status" => "success", "message" => "New record created successfully"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Error: " . $stmt_insert->error]);
    }
    $stmt_insert->close();
}

$conn->close();
?>
