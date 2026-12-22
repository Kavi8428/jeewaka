<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../../connection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "error" => "Invalid request method"]);
    exit;
}

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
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
    // Check dependencies in medi_rep
    $stmtCheckRep = $conn->prepare("SELECT COUNT(*) as cnt FROM medi_rep WHERE company_id = ?");
    if ($stmtCheckRep) {
        $stmtCheckRep->bind_param("i", $id);
        $stmtCheckRep->execute();
        $res = $stmtCheckRep->get_result();
        if ($row = $res->fetch_assoc()) {
            if ($row['cnt'] > 0) {
                throw new Exception("Cannot delete this company because it has assigned Medical Representatives. Please reassign or delete them first.");
            }
        }
        $stmtCheckRep->close();
    }

    // Check dependencies in grn
    $stmtCheckGrn = $conn->prepare("SELECT COUNT(*) as cnt FROM grn WHERE company_id = ?");
    if ($stmtCheckGrn) {
        $stmtCheckGrn->bind_param("i", $id);
        $stmtCheckGrn->execute();
        $res = $stmtCheckGrn->get_result();
        if ($row = $res->fetch_assoc()) {
            if ($row['cnt'] > 0) {
                throw new Exception("Cannot delete this company because it is associated with existing GRN records.");
            }
        }
        $stmtCheckGrn->close();
    }

    // Delete
    $stmt = $conn->prepare("DELETE FROM company WHERE id = ?");
    if (!$stmt) {
        throw new Exception($conn->error);
    }
    $stmt->bind_param("i", $id);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to delete company.");
    }
    $stmt->close();
    
} catch (Throwable $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
if (isset($conn) && $conn) {
    $conn->close();
}
?>
