<?php
// api/settings/brands.php - Manage medicine brands master catalog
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
        echo json_encode(["success" => false, "error" => "Invalid brand ID."]);
        exit;
    }

    // Check linked medicines
    $checkMed = $conn->prepare("SELECT COUNT(*) AS cnt FROM medicine_brand WHERE brand_id = ?");
    $checkMed->bind_param("i", $id);
    $checkMed->execute();
    $mRes = $checkMed->get_result()->fetch_assoc();
    $checkMed->close();

    if ($mRes['cnt'] > 0) {
        echo json_encode(["success" => false, "error" => "Cannot delete brand: {$mRes['cnt']} medicine(s) are registered under this brand."]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM medi_brand WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Medicine brand deleted successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => "Delete failed: " . $stmt->error]);
    }
    $stmt->close();
    exit;
}

// Add or Edit Brand
$id          = intval($data['id'] ?? 0);
$name        = trim($data['name'] ?? '');
$description = trim($data['description'] ?? '');

if (empty($name)) {
    echo json_encode(["success" => false, "error" => "Brand Name is required."]);
    exit;
}

if ($id > 0) {
    $stmt = $conn->prepare("UPDATE medi_brand SET name = ?, description = ? WHERE id = ?");
    $stmt->bind_param("ssi", $name, $description, $id);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Medicine brand updated successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => "Error updating brand: " . $stmt->error]);
    }
    $stmt->close();
} else {
    $stmt = $conn->prepare("INSERT INTO medi_brand (name, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $description);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "New medicine brand added successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => "Error adding brand: " . $stmt->error]);
    }
    $stmt->close();
}

$conn->close();
?>
