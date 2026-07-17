<?php
// Establish a connection to the database
include '../connection.php';

// Gather data from the AJAX request
$docName = $_POST['docName'];
$oppointment = $_POST['oppointment'];
$dateInput = $_POST['dateInput'];
$age = $_POST['age'];
$name = $_POST['name'];
$tel = $_POST['tel'];
$nurse = $_POST['nurse'];
$sex = $_POST['sex'];
$allergies = $_POST['allergies'];
$medicalHistory = $_POST['medicalHistory'];
$status = $_POST['status'];
$nfc_card_id = isset($_POST['nfc_card_id']) && !empty($_POST['nfc_card_id']) ? $_POST['nfc_card_id'] : null;

// Start transaction
$conn->begin_transaction();

try {
    if ($nfc_card_id) {
        // Insert into patient table with NFC details
        $sql = "INSERT INTO patient (doctor, oppointment, dob, name, tel, sex, nurse, allergies, medicalHistory, lv, status, nfc_card_id, nfc_assigned_at, nfc_assigned_by) 
                VALUES ('$docName', '$oppointment', '$dateInput', '$name', '$tel', '$sex', '$nurse', '$allergies', '$medicalHistory', 0, '$status', '$nfc_card_id', CURRENT_TIMESTAMP, '$nurse')";
    } else {
        // Insert into patient table without NFC details
        $sql = "INSERT INTO patient (doctor, oppointment, dob, name, tel, sex, nurse, allergies, medicalHistory, lv, status) 
                VALUES ('$docName', '$oppointment', '$dateInput', '$name', '$tel', '$sex', '$nurse', '$allergies', '$medicalHistory', 0, '$status')";
    }

    if (!$conn->query($sql)) {
        throw new Exception("Error inserting patient: " . $conn->error);
    }

    // Handle NFC Logic if provided
    if ($nfc_card_id) {
        // Check if card exists in loyalty_cards
        $cardCheck = $conn->query("SELECT * FROM loyalty_cards WHERE card_uid = '$nfc_card_id'");
        
        if ($cardCheck->num_rows == 0) {
            // New card, add to loyalty_cards
            $conn->query("INSERT INTO loyalty_cards (card_uid, patient_name, patient_dob, issued_by) VALUES ('$nfc_card_id', '$name', '$dateInput', '$nurse')");
            // Add to loyalty_points (initial 0)
            $conn->query("INSERT INTO loyalty_points (card_uid, patient_name, points) VALUES ('$nfc_card_id', '$name', 0)");
        }
        
        // Log the scan (visit) and add points
        $points_to_add = 10;
        $conn->query("INSERT INTO loyalty_scans (card_uid, patient_name, points_earned, scanned_by, scan_note) VALUES ('$nfc_card_id', '$name', $points_to_add, '$nurse', 'Registration Visit')");
        
        // Update total points
        $conn->query("UPDATE loyalty_points SET points = points + $points_to_add WHERE card_uid = '$nfc_card_id'");
        
        // Update tier based on new points
        $pointsResult = $conn->query("SELECT points FROM loyalty_points WHERE card_uid = '$nfc_card_id'");
        $row = $pointsResult->fetch_assoc();
        $total_points = $row['points'];
        
        $new_tier = 'bronze';
        if ($total_points >= 500) $new_tier = 'platinum';
        else if ($total_points >= 250) $new_tier = 'gold';
        else if ($total_points >= 100) $new_tier = 'silver';
        
        $conn->query("UPDATE loyalty_points SET tier = '$new_tier' WHERE card_uid = '$nfc_card_id'");
    }

    $conn->commit();
    echo "Data inserted successfully";

} catch (Exception $e) {
    $conn->rollback();
    
    $errorDetails = array(
        'error' => $e->getMessage(),
        'docName' => $docName,
        'name' => $name,
        'nfc_card_id' => $nfc_card_id
    );

    // Log the detailed error information
    error_log(json_encode($errorDetails), 0);

    // Echo a generic error message back to the client
    echo "Error: Unable to insert data";
}

// Close the database connection
$conn->close();
?>
