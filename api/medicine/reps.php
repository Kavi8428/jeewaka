<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../../connection.php';

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$response = ['success' => true, 'reps' => []];

try {
    $res = $conn->query("SELECT id, name, code, tel FROM medi_rep WHERE status = 1 ORDER BY name ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $response['reps'][] = [
                'id' => (int)$row['id'],
                'name' => $row['name'],
                'code' => $row['code'],
                'tel' => $row['tel']
            ];
        }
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
