<?php
include '../../connection.php';
header('Content-Type: application/json');

$nfc_card_id = isset($_GET['nfc_card_id']) ? $_GET['nfc_card_id'] : '';

if (empty($nfc_card_id)) {
    echo json_encode(["success" => false, "message" => "No NFC card ID provided"]);
    exit;
}

// Count medical sessions for the patient matching the loyalty_card_number
$stmt = $conn->prepare("
    SELECT COUNT(ms.id) as scan_count 
    FROM medical_session ms 
    JOIN patient p ON p.id = ms.patient_id 
    WHERE p.loyalty_card_number = ?
");

if (!$stmt) {
    echo json_encode(["success" => false, "message" => "Database error: " . $conn->error]);
    exit;
}

$stmt->bind_param("s", $nfc_card_id);
$stmt->execute();
$result = $stmt->get_result();

$scan_count = 0;
if ($result && $row = $result->fetch_assoc()) {
    $scan_count = (int)$row['scan_count'];
}

$stmt->close();
$conn->close();

$current_visit = $scan_count + 1;
$is_milestone = false;

if ($current_visit == 3 || $current_visit == 5 || $current_visit == 10 || ($current_visit > 10 && $current_visit % 10 == 0)) {
    $is_milestone = true;
}

echo json_encode([
    "success" => true,
    "visit_count" => $scan_count,
    "current_visit" => $current_visit,
    "is_milestone" => $is_milestone,
    "milestone_number" => $is_milestone ? $current_visit : null
]);
?>
