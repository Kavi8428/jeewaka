<?php
// api/settings/conditions.php - Manage medical conditions master catalog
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
        echo json_encode(["success" => false, "error" => "Invalid condition ID."]);
        exit;
    }

    // Clear linked patient history records
    $conn->query("DELETE FROM patient_medical_history WHERE condition_id = $id");

    $stmt = $conn->prepare("DELETE FROM medical_condition WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Medical condition deleted from master catalog."]);
    } else {
        echo json_encode(["success" => false, "error" => "Delete failed: " . $stmt->error]);
    }
    $stmt->close();
    exit;
}

// Add or Edit Condition
$id          = intval($data['id'] ?? 0);
$name        = trim($data['name'] ?? '');
$description = trim($data['description'] ?? '');

if (empty($name)) {
    echo json_encode(["success" => false, "error" => "Condition Name is required."]);
    exit;
}

if ($id > 0) {
    $stmt = $conn->prepare("UPDATE medical_condition SET name = ?, description = ? WHERE id = ?");
    $stmt->bind_param("ssi", $name, $description, $id);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Medical condition updated successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => "Error updating condition: " . $stmt->error]);
    }
    $stmt->close();
} else {
    // Check duplicate
    $check = $conn->prepare("SELECT id FROM medical_condition WHERE LOWER(name) = LOWER(?)");
    $check->bind_param("s", $name);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        $check->close();
        echo json_encode(["success" => false, "error" => "Condition '$name' already exists in catalog."]);
        exit;
    }
    $check->close();

    $stmt = $conn->prepare("INSERT INTO medical_condition (name, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $description);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "New medical condition added to master catalog."]);
    } else {
        echo json_encode(["success" => false, "error" => "Error adding condition: " . $stmt->error]);
    }
    $stmt->close();
}

$conn->close();
?>
