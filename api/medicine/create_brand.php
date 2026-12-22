<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../../connection.php';

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$response = ['success' => true];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    
    if (empty($name)) {
        echo json_encode(["success" => false, "error" => "Brand name is required."]);
        exit;
    }

    try {
        // Check if exists
        $checkStmt = $conn->prepare("SELECT id FROM medi_brand WHERE name = ?");
        $checkStmt->bind_param("s", $name);
        $checkStmt->execute();
        $checkRes = $checkStmt->get_result();
        
        if ($checkRes->num_rows > 0) {
            $row = $checkRes->fetch_assoc();
            $response['id'] = (int)$row['id']; // Already exists, return its ID
        } else {
            $stmt = $conn->prepare("INSERT INTO medi_brand (name) VALUES (?)");
            $stmt->bind_param("s", $name);
            if (!$stmt->execute()) {
                throw new Exception("Error creating brand: " . $stmt->error);
            }
            $response['id'] = $conn->insert_id;
            $stmt->close();
        }
        $checkStmt->close();
    } catch (Throwable $e) {
        $response['success'] = false;
        $response['error'] = $e->getMessage();
    }
} else {
    $response['success'] = false;
    $response['error'] = "Invalid request method.";
}

echo json_encode($response);
if (isset($conn) && $conn) {
    $conn->close();
}
?>
