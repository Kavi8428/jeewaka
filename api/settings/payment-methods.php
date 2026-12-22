<?php
// api/settings/payment-methods.php - Manage cashier billing payment methods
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
        echo json_encode(["success" => false, "error" => "Invalid payment method ID."]);
        exit;
    }

    // Check cashier usages
    $checkUsage = $conn->prepare("SELECT COUNT(*) AS cnt FROM cashier WHERE payment_method_id = ?");
    $checkUsage->bind_param("i", $id);
    $checkUsage->execute();
    $cRes = $checkUsage->get_result()->fetch_assoc();
    $checkUsage->close();

    if ($cRes['cnt'] > 0) {
        echo json_encode(["success" => false, "error" => "Cannot delete payment method: Used in {$cRes['cnt']} billing transactions."]);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM payment_method WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Payment method deleted successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => "Delete failed: " . $stmt->error]);
    }
    $stmt->close();
    exit;
}

// Add or Edit Payment Method
$id          = intval($data['id'] ?? 0);
$name        = trim($data['name'] ?? '');
$description = trim($data['description'] ?? '');

if (empty($name)) {
    echo json_encode(["success" => false, "error" => "Payment Method Name is required."]);
    exit;
}

if ($id > 0) {
    $stmt = $conn->prepare("UPDATE payment_method SET name = ?, description = ? WHERE id = ?");
    $stmt->bind_param("ssi", $name, $description, $id);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Payment method updated successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => "Error updating payment method: " . $stmt->error]);
    }
    $stmt->close();
} else {
    $stmt = $conn->prepare("INSERT INTO payment_method (name, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $description);
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "New payment method created successfully."]);
    } else {
        echo json_encode(["success" => false, "error" => "Error creating payment method: " . $stmt->error]);
    }
    $stmt->close();
}

$conn->close();
?>
