<?php
require_once __DIR__ . '/../../connection.php';
header('Content-Type: application/json');

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

date_default_timezone_set('Asia/Colombo');

// Fetch recent medical sessions that haven't been completed in pharmacy yet (or all recent sessions)
$sql = "SELECT 
    ms.id AS serial,
    p.name,
    p.dob,
    ms.created_at,
    c.pharmacy_charge AS jd
FROM medical_session ms
JOIN patient p ON p.id = ms.patient_id
LEFT JOIN cashier c ON c.medical_session_id = ms.id
WHERE DATE(ms.created_at) >= CURDATE() - INTERVAL 7 DAY
  AND ms.id NOT IN (
    SELECT ps.medical_session_id 
    FROM pharmacy_session ps 
    WHERE DATE(ps.created_at) >= CURDATE() - INTERVAL 7 DAY
  )
ORDER BY ms.id DESC";

$result = $conn->query($sql);

$data = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $row['serial'] = (string)$row['serial'];
        $data[] = $row;
    }
}

echo json_encode($data);

$conn->close();
?>
