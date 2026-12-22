<?php
include '../../connection.php';
header('Content-Type: application/json');

$nfc_card_id = $_POST['nfc_card_id'];
$patient_serial = $_POST['patient_serial'];
$nurse = $_POST['nurse'];

if (!$nfc_card_id || !$patient_serial) {
    echo json_encode(["success" => false, "message" => "Missing required fields"]);
    exit;
}

$conn->begin_transaction();

try {
    // Check if card is already assigned
    $check = $conn->query("SELECT * FROM patient WHERE nfc_card_id = '$nfc_card_id' AND serial != '$patient_serial'");
    if ($check->num_rows > 0) {
        throw new Exception("Card already assigned to another patient");
    }

    // Update patient
    $conn->query("UPDATE patient SET nfc_card_id = '$nfc_card_id', nfc_assigned_at = CURRENT_TIMESTAMP, nfc_assigned_by = '$nurse' WHERE serial = '$patient_serial'");

    // Get patient details
    $patientData = $conn->query("SELECT name, dob FROM patient WHERE serial = '$patient_serial'")->fetch_assoc();
    $name = $patientData['name'];
    $dob = $patientData['dob'];

    // Update or Insert into loyalty_cards
    $cardCheck = $conn->query("SELECT * FROM loyalty_cards WHERE card_uid = '$nfc_card_id'");
    if ($cardCheck->num_rows == 0) {
        $conn->query("INSERT INTO loyalty_cards (card_uid, patient_name, patient_dob, issued_by) VALUES ('$nfc_card_id', '$name', '$dob', '$nurse')");
        $conn->query("INSERT INTO loyalty_points (card_uid, patient_name, points) VALUES ('$nfc_card_id', '$name', 0)");
    }

    $conn->commit();
    echo json_encode(["success" => true, "message" => "Card assigned successfully"]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>
