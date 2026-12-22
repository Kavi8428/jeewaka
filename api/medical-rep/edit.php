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
$code = isset($input['code']) ? trim($input['code']) : '';
$name = isset($input['name']) ? trim($input['name']) : '';
$description = isset($input['description']) ? trim($input['description']) : '';
$tel = isset($input['tel']) ? trim($input['tel']) : '';
$company_id = isset($input['company_id']) ? (int)$input['company_id'] : 0;

if ($id <= 0 || $code === '' || $name === '') {
    echo json_encode(['success' => false, 'error' => 'ID, code and name are required.']);
    exit;
}

$response = ['success' => true];

try {
    // Check duplicate code excluding current rep
    $stmtCheck = $conn->prepare("SELECT id FROM medi_rep WHERE code = ? AND id != ? LIMIT 1");
    $stmtCheck->bind_param("si", $code, $id);
    $stmtCheck->execute();
    if ($stmtCheck->get_result()->fetch_assoc()) {
        throw new Exception("Another representative with this code already exists.");
    }
    $stmtCheck->close();

    // Update
    $stmt = $conn->prepare("UPDATE medi_rep SET code = ?, name = ?, description = ?, tel = ?, company_id = ? WHERE id = ?");
    $stmt->bind_param("ssssii", $code, $name, $description, $tel, $company_id, $id);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to update representative.");
    }
    $stmt->close();
    
} catch (Throwable $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
$conn->close();
?>
