<?php
include '../connection.php';
header('Content-Type: application/json');

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

// Fetch data from the patient table joined with loyalty_points
$sql = "SELECT p.*, lp.points, lp.tier 
        FROM patient p 
        LEFT JOIN loyalty_points lp ON p.nfc_card_id = lp.card_uid";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    // Output data as JSON
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    echo json_encode($data);
} else {
    echo json_encode(["message" => "0 results"]);
}
?>
