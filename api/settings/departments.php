<?php
// api/settings/departments.php - Manage clinic departments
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

include_once __DIR__ . '/../../includes/logger.php';

if ($action === 'delete') {
    $id = intval($data['id'] ?? 0);
    if ($id <= 0) {
        echo json_encode(["success" => false, "error" => "Invalid department ID."]);
        exit;
    }

    // Check if staff members are assigned
    $checkUser = $conn->prepare("SELECT COUNT(*) AS cnt FROM user WHERE department_id = ?");
    $checkUser->bind_param("i", $id);
    $checkUser->execute();
    $uRes = $checkUser->get_result()->fetch_assoc();
    $checkUser->close();

    if ($uRes['cnt'] > 0) {
        echo json_encode(["success" => false, "error" => "Cannot delete department: {$uRes['cnt']} staff member(s) are assigned to it."]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM department WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        log_activity('DELETE', 'SETTINGS', "Deleted department ID #$id", ['record_id' => $id]);
        echo json_encode(["success" => true, "message" => "Department deleted successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => "Delete failed: " . $stmt->error]);
    }
    $stmt->close();
    exit;
}

// Add or Edit Department
$id          = intval($data['id'] ?? 0);
$name        = trim($data['name'] ?? '');
$description = trim($data['description'] ?? '');

if (empty($name)) {
    echo json_encode(["success" => false, "error" => "Department Name is required."]);
    exit;
}

if ($id > 0) {
    $stmt = $conn->prepare("UPDATE department SET name = ?, description = ? WHERE id = ?");
    $stmt->bind_param("ssi", $name, $description, $id);
    if ($stmt->execute()) {
        log_activity('UPDATE', 'SETTINGS', "Updated department '$name' (ID #$id)", ['record_id' => $id, 'record_title' => $name, 'new' => ['name' => $name, 'description' => $description]]);
        echo json_encode(["success" => true, "message" => "Department updated successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => "Error updating department: " . $stmt->error]);
    }
    $stmt->close();
} else {
    $stmt = $conn->prepare("INSERT INTO department (name, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $description);
    if ($stmt->execute()) {
        $newId = $stmt->insert_id;
        log_activity('CREATE', 'SETTINGS', "Created new department '$name' (ID #$newId)", ['record_id' => $newId, 'record_title' => $name, 'new' => ['name' => $name, 'description' => $description]]);
        echo json_encode(["success" => true, "message" => "New department added successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => "Error adding department: " . $stmt->error]);
    }
    $stmt->close();
}


$conn->close();
?>
