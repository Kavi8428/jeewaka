<?php
header('Content-Type: application/json');

include '../../connection.php';

// Fetch distinct medical conditions from the 'medical_condition' table
$sql = "SELECT id, name AS medicalHistory FROM medical_condition ORDER BY name ASC";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    // Output data as JSON
    $medicalHistory = array();
    while ($row = $result->fetch_assoc()) {
        $medicalHistory[] = array(
            'id' => (int)$row['id'],
            'medicalHistory' => $row['medicalHistory']
        );
    }
    
    echo json_encode($medicalHistory);
} else {
    echo json_encode(array());
}

// Close the connection
$conn->close();
?>
