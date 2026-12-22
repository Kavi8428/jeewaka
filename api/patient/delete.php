<?php
include '../../connection.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid ID"]);
    exit;
}

// Perform soft delete by setting status = 0
$stmt = $conn->prepare("UPDATE patient SET status = 0 WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Patient deleted successfully"]);
} else {
    echo json_encode(["success" => false, "message" => "Error deleting patient: " . $conn->error]);
}

$stmt->close();
$conn->close();
?>

