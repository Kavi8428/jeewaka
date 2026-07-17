<?php
include '../connection.php';
header('Content-Type: application/json');

$card_uid = isset($_GET['card_uid']) ? $_GET['card_uid'] : '';

if (empty($card_uid)) {
    echo json_encode(["found" => false, "message" => "No card UID provided"]);
    exit;
}

// Prepare the statement to prevent SQL injection
$stmt = $conn->prepare("
    SELECT p.*, lp.points, lp.tier 
    FROM patient p 
    LEFT JOIN loyalty_points lp ON p.nfc_card_id = lp.card_uid
    WHERE p.nfc_card_id = ?
    ORDER BY p.created_at DESC
    LIMIT 1
");

if (!$stmt) {
    echo json_encode(["found" => false, "message" => "Database error: " . $conn->error]);
    exit;
}

$stmt->bind_param("s", $card_uid);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $patient = $result->fetch_assoc();
    
    // Calculate years and months for age
    $dob = new DateTime($patient['dob']);
    $now = new DateTime();
    $diff = $now->diff($dob);
    $patient['age_years'] = $diff->y;
    $patient['age_months'] = $diff->m;
    
    echo json_encode([
        "found" => true,
        "patient" => $patient
    ]);
} else {
    echo json_encode([
        "found" => false,
        "message" => "Card not registered"
    ]);
}

$stmt->close();
$conn->close();
?>
