<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../../connection.php';
session_start();

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

// Check admin role
$userRole = $_SESSION['role_name'] ?? $_SESSION['user_level'] ?? $_SESSION['role'] ?? '';
if (strtolower($userRole) !== 'admin') {
    echo json_encode(["success" => false, "error" => "Permission denied. Only admins can delete."]);
    exit;
}

$response = ['success' => true];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($id <= 0) {
        echo json_encode(["success" => false, "error" => "Invalid medicine ID."]);
        exit;
    }

    try {
        $stmt = $conn->prepare("DELETE FROM medicine WHERE id = ?");
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            throw new Exception("Error deleting medicine: " . $stmt->error);
        }
        $stmt->close();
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
