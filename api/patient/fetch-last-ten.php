<?php
header('Content-Type: application/json');
include '../../connection.php';

// SQL query to fetch the last 10 entries joining medical_session and patient
$sql = "SELECT ms.id AS serial, p.id AS patient_id, p.name, p.dob, p.tel, p.gender AS sex, ms.created_at
        FROM medical_session ms
        JOIN patient p ON p.id = ms.patient_id
        ORDER BY ms.id DESC LIMIT 10";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    // Fetch data and store it in an array
    $data = array();
    while($row = $result->fetch_assoc()) {
        $row['sex'] = (string)$row['sex'];
        $data[] = $row;
    }

    // Convert data to JSON and echo it
    echo json_encode($data);
} else {
    echo json_encode(array());
}
// Close the connection
$conn->close();
?>
