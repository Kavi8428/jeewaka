<?php
// api/grn/delete.php
require_once '../../connection.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON input']);
    exit;
}

$id = isset($input['id']) ? (int)$input['id'] : 0;
if ($id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid ID']);
    exit;
}

$conn->begin_transaction();

try {
    // Delete associated stock batches first
    $delStock = "DELETE FROM stock WHERE grn_item_id IN (SELECT id FROM grn_items WHERE grn_id = $id)";
    if (!$conn->query($delStock)) {
        throw new Exception("Error deleting stock entries: " . $conn->error);
    }

    $delItems = "DELETE FROM grn_items WHERE grn_id = $id";
    if (!$conn->query($delItems)) {
        throw new Exception("Error deleting GRN items: " . $conn->error);
    }

    $delGrn = "DELETE FROM grn WHERE id = $id";
    if (!$conn->query($delGrn)) {
        throw new Exception("Error deleting GRN: " . $conn->error);
    }

    $conn->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
