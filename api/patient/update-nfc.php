<?php
include '../../connection.php';
header('Content-Type: application/json');

if (!isset($_POST['serial']) || !isset($_POST['nfc_card_id'])) {
    echo json_encode(["success" => false, "message" => "Missing required fields"]);
    exit;
}

$serial = $conn->real_escape_string($_POST['serial']);
$nfc_card_id = $conn->real_escape_string($_POST['nfc_card_id']);
$nurse = isset($_POST['nurse']) ? $conn->real_escape_string($_POST['nurse']) : 'Admin';

$conn->begin_transaction();

try {
    // If setting a new card ID, check if it's already assigned to someone else
    if ($nfc_card_id !== '') {
        $check = $conn->query("SELECT * FROM patient WHERE nfc_card_id = '$nfc_card_id' AND serial != '$serial'");
        if ($check->num_rows > 0) {
            throw new Exception("Card already assigned to another patient");
        }
    }

    // Update patient table
    $query = "UPDATE patient SET nfc_card_id = " . ($nfc_card_id === '' ? "NULL" : "'$nfc_card_id'") . ", nfc_assigned_at = CURRENT_TIMESTAMP, nfc_assigned_by = '$nurse' WHERE serial = '$serial'";
    
    if (!$conn->query($query)) {
        throw new Exception("Database update failed: " . $conn->error);
    }

    // Optional: If assigning a card, ensure it exists in loyalty tables
    if ($nfc_card_id !== '') {
        $patientData = $conn->query("SELECT name, dob FROM patient WHERE serial = '$serial'")->fetch_assoc();
        $name = $patientData['name'];
        $dob = $patientData['dob'];

        $cardCheck = $conn->query("SELECT * FROM loyalty_cards WHERE card_uid = '$nfc_card_id'");
        if ($cardCheck->num_rows == 0) {
            $conn->query("INSERT INTO loyalty_cards (card_uid, patient_name, patient_dob, issued_by) VALUES ('$nfc_card_id', '$name', '$dob', '$nurse')");
            $conn->query("INSERT INTO loyalty_points (card_uid, patient_name, points) VALUES ('$nfc_card_id', '$name', 0)");
        }
    }

    $conn->commit();
    echo json_encode(["success" => true, "message" => "Card updated successfully"]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}

$conn->close();
?>
