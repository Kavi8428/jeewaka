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
$code = isset($input['code']) ? trim($input['code']) : '';
$name = isset($input['name']) ? trim($input['name']) : '';
$description = isset($input['description']) ? trim($input['description']) : '';
$tel = isset($input['tel']) ? trim($input['tel']) : '';

if ($id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid ID']);
    exit;
}

if ($code === '' || $name === '') {
    echo json_encode(['success' => false, 'error' => 'Company code and name are required.']);
    exit;
}

$response = ['success' => true];

try {
    // Check for duplicate code or name
    $stmtCheck = $conn->prepare("SELECT id FROM company WHERE (code = ? OR name = ?) AND id != ? LIMIT 1");
    if (!$stmtCheck) {
        throw new Exception($conn->error);
    }
    $stmtCheck->bind_param("ssi", $code, $name, $id);
    $stmtCheck->execute();
    $resCheck = $stmtCheck->get_result();
    if ($resCheck->fetch_assoc()) {
        $stmtCheck->close();
        throw new Exception("Another company with this code or name already exists.");
    }
    $stmtCheck->close();

    // Update
    $stmt = $conn->prepare("UPDATE company SET code = ?, name = ?, description = ?, tel = ? WHERE id = ?");
    if (!$stmt) {
        throw new Exception($conn->error);
    }
    $stmt->bind_param("ssssi", $code, $name, $description, $tel, $id);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to update company.");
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
