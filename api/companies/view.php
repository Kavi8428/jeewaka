<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../../connection.php';

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid ID']);
    exit;
}

$response = [
    'success' => true,
    'company' => null,
    'reps' => [],
    'recent_grns' => []
];

try {
    // 1. Company Profile
    $stmt = $conn->prepare("SELECT id, code, name, description, tel, status, updated_at FROM company WHERE id = ?");
    if (!$stmt) {
        throw new Exception($conn->error);
    }
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $response['company'] = $row;
    } else {
        throw new Exception("Company not found");
    }
    $stmt->close();

    // 2. Medical Representatives
    $stmtReps = $conn->prepare("SELECT id, name, code, tel, description FROM medi_rep WHERE company_id = ? ORDER BY name ASC");
    if ($stmtReps) {
        $stmtReps->bind_param("i", $id);
        $stmtReps->execute();
        $resReps = $stmtReps->get_result();
        while ($row = $resReps->fetch_assoc()) {
            $response['reps'][] = $row;
        }
        $stmtReps->close();
    }

    // 3. Recent GRNs (Limit 10)
    // Calculate total from grn_items table
    $stmtGrn = $conn->prepare("SELECT id, inv_number, created_at, payment_status, (SELECT SUM(tc) FROM grn_items WHERE grn_id = grn.id) as total FROM grn WHERE company_id = ? ORDER BY created_at DESC LIMIT 10");
    if ($stmtGrn) {
        $stmtGrn->bind_param("i", $id);
        $stmtGrn->execute();
        $resGrn = $stmtGrn->get_result();
        while ($row = $resGrn->fetch_assoc()) {
            $response['recent_grns'][] = $row;
        }
        $stmtGrn->close();
    }

} catch (Throwable $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
if (isset($conn) && $conn) {
    $conn->close();
}
?>
