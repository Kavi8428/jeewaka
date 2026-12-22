<?php
// api/grn/mr-bonus-update.php
require_once '../../connection.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON input']);
    exit;
}

$id = isset($input['id']) ? (int)$input['id'] : 0;
$status = isset($input['status']) ? (int)$input['status'] : 0; // 0 or 1
if ($id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid ID']);
    exit;
}

$sql = "UPDATE grn SET mr_bonus_status = $status WHERE id = $id";

if ($conn->query($sql)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}

$conn->close();
