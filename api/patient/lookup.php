<?php
include '../../connection.php';
header('Content-Type: application/json');

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$type = isset($_GET['type']) ? trim($_GET['type']) : '';
$data = [];

if ($type === 'allergies') {
    $res = $conn->query("SELECT id, name FROM allergy ORDER BY name ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $data[] = $row;
        }
    }
} elseif ($type === 'conditions') {
    $res = $conn->query("SELECT id, name FROM medical_condition ORDER BY name ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $data[] = $row;
        }
    }
} else {
    echo json_encode(["success" => false, "message" => "Invalid lookup type"]);
    $conn->close();
    exit;
}

echo json_encode(["success" => true, "data" => $data]);
$conn->close();
?>
