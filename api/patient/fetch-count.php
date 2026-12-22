<?php
include '../../connection.php';
header('Content-Type: application/json');

// Doctor ID parameter
$doctorId = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : (isset($_GET['doctor']) ? (int)$_GET['doctor'] : 0);

if ($doctorId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid doctor ID']);
    exit;
}

// SQL query to fetch patient count for today where doctor_id matches
$stmt = $conn->prepare("SELECT COUNT(*) AS patientCount FROM medical_session WHERE DATE(created_at) = CURDATE() AND doctor_id = ?");
$stmt->bind_param("i", $doctorId);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $row = $result->fetch_assoc()) {
    echo json_encode([
        'success' => true,
        'patientCount' => (int)$row['patientCount']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Error fetching patient count'
    ]);
}

$stmt->close();
$conn->close();
?>
