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

$code = isset($input['code']) ? trim($input['code']) : '';
$name = isset($input['name']) ? trim($input['name']) : '';
$description = isset($input['description']) ? trim($input['description']) : '';
$tel = isset($input['tel']) ? trim($input['tel']) : '';
$company_id = isset($input['company_id']) ? (int)$input['company_id'] : 0;

if ($code === '' || $name === '') {
    echo json_encode(['success' => false, 'error' => 'Code and name are required.']);
    exit;
}

$response = ['success' => true];

try {
    // Check duplicate code
    $stmtCheck = $conn->prepare("SELECT id FROM medi_rep WHERE code = ? LIMIT 1");
    $stmtCheck->bind_param("s", $code);
    $stmtCheck->execute();
    if ($stmtCheck->get_result()->fetch_assoc()) {
        throw new Exception("A representative with this code already exists.");
    }
    $stmtCheck->close();

    // Insert
    $stmt = $conn->prepare("INSERT INTO medi_rep (code, name, description, tel, company_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $code, $name, $description, $tel, $company_id);
    
    if ($stmt->execute()) {
        $response['id'] = $stmt->insert_id;
    } else {
        throw new Exception("Failed to create representative.");
    }
    $stmt->close();
    
} catch (Throwable $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
$conn->close();
?>
