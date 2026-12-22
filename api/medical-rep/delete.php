<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../../connection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "error" => "Invalid request method"]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$id = isset($input['id']) ? (int)$input['id'] : 0;

if ($id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid ID']);
    exit;
}

$response = ['success' => true];

try {
    // 1. Check dependencies (grn_items)
    $stmtCheck = $conn->prepare("SELECT id FROM grn_items WHERE medi_rep_id = ? LIMIT 1");
    $stmtCheck->bind_param("i", $id);
    $stmtCheck->execute();
    if ($stmtCheck->get_result()->fetch_assoc()) {
        throw new Exception("Cannot delete this representative because they have associated GRN records. Consider marking them as inactive or removing their associations first.");
    }
    $stmtCheck->close();

    $conn->begin_transaction();

    // 2. Delete from rep_item
    $stmtDelItems = $conn->prepare("DELETE FROM rep_item WHERE rep_id = ?");
    $stmtDelItems->bind_param("i", $id);
    $stmtDelItems->execute();
    $stmtDelItems->close();

    // 3. Delete from medi_rep_sponsor
    $stmtDelSponsors = $conn->prepare("DELETE FROM medi_rep_sponsor WHERE rep_id = ?");
    $stmtDelSponsors->bind_param("i", $id);
    $stmtDelSponsors->execute();
    $stmtDelSponsors->close();

    // 4. Delete from medi_rep
    $stmtDel = $conn->prepare("DELETE FROM medi_rep WHERE id = ?");
    $stmtDel->bind_param("i", $id);
    if (!$stmtDel->execute()) {
        throw new Exception("Failed to delete representative.");
    }
    $stmtDel->close();

    $conn->commit();

} catch (Throwable $e) {
    if (isset($conn) && $conn->connect_errno === 0) {
        $conn->rollback();
    }
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
if (isset($conn) && $conn) {
    $conn->close();
}
?>
