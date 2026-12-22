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

$code = isset($input['code']) ? trim($input['code']) : '';
$name = isset($input['name']) ? trim($input['name']) : '';
$description = isset($input['description']) ? trim($input['description']) : '';
$tel = isset($input['tel']) ? trim($input['tel']) : '';

if ($code === '' || $name === '') {
    echo json_encode(['success' => false, 'error' => 'Company code and name are required.']);
    exit;
}

$response = ['success' => true];

try {
    // Check for duplicate code or name
    $stmtCheck = $conn->prepare("SELECT id FROM company WHERE code = ? OR name = ? LIMIT 1");
    if (!$stmtCheck) {
        throw new Exception($conn->error);
    }
    $stmtCheck->bind_param("ss", $code, $name);
    $stmtCheck->execute();
    $resCheck = $stmtCheck->get_result();
    if ($resCheck->fetch_assoc()) {
        $stmtCheck->close();
        throw new Exception("A company with this code or name already exists.");
    }
    $stmtCheck->close();

    // Insert
    $stmt = $conn->prepare("INSERT INTO company (code, name, description, tel) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        throw new Exception($conn->error);
    }
    $stmt->bind_param("ssss", $code, $name, $description, $tel);
    
    if ($stmt->execute()) {
        $response['id'] = $stmt->insert_id;
    } else {
        throw new Exception("Failed to create company.");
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
