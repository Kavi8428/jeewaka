<?php
include '../connection.php';
header('Content-Type: application/json');

if ($conn->connect_error) {
    die(json_encode(["success" => false, "error" => "Connection failed: " . $conn->connect_error]));
}

date_default_timezone_set('Asia/Colombo');

$doctorCode = $_GET['doctor'] ?? '';

if (empty($doctorCode)) {
    echo json_encode(["success" => false, "error" => "Doctor code parameter missing"]);
    exit();
}

$sql = "SELECT COUNT(ms.id) AS patientCount 
        FROM medical_session ms
        JOIN user u ON u.id = ms.doctor_id
        WHERE (u.user_code = ? OR u.name = ?) 
          AND DATE(ms.created_at) = CURDATE()";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $doctorCode, $doctorCode);
$stmt->execute();
$result = $stmt->get_result();

$patientCount = 0;
if ($row = $result->fetch_assoc()) {
    $patientCount = intval($row['patientCount']);
}

echo json_encode(["success" => true, "patientCount" => $patientCount]);

$stmt->close();
$conn->close();
?>
