<?php
header('Content-Type: application/json'); // Set the content type to JSON

include '../../connection.php';

// Fetch allergies from the 'allergy' table
$sql = "SELECT id, name AS allergies FROM allergy ORDER BY name ASC";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    // Output data as JSON
    $allergies = array();
    while ($row = $result->fetch_assoc()) {
        $allergies[] = array(
            'id' => (int)$row['id'],
            'allergies' => $row['allergies']
        );
    }
    
    echo json_encode($allergies);
} else {
    echo json_encode(array()); // Return an empty JSON array if no allergies found
}

// Close the connection
$conn->close();
?>
