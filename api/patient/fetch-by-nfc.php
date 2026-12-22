<?php
include '../../connection.php';
header('Content-Type: application/json');

$card_uid = isset($_GET['card_uid']) ? $_GET['card_uid'] : '';

if (empty($card_uid)) {
    echo json_encode(["found" => false, "message" => "No card UID provided"]);
    exit;
}

// Prepare statement to query patient by loyalty_card_number
$stmt = $conn->prepare("
    SELECT 
        p.id AS patient_id,
        p.name,
        p.dob,
        p.tel,
        p.gender AS sex,
        p.loyalty_card_number AS nfc_card_id,
        ms.status,
        ms.appointment_time AS oppointment,
        ms.doctor_id,
        (SELECT GROUP_CONCAT(a.name SEPARATOR ', ') FROM patient_allergy pa 
         JOIN allergy a ON a.id = pa.allergy_id WHERE pa.patient_id = p.id) AS allergies,
        (SELECT GROUP_CONCAT(CAST(pa2.allergy_id AS CHAR) SEPARATOR ',') 
         FROM patient_allergy pa2 WHERE pa2.patient_id = p.id) AS allergy_ids,
        (SELECT GROUP_CONCAT(mc.name SEPARATOR ', ') FROM patient_medical_history pmh 
         JOIN medical_condition mc ON mc.id = pmh.condition_id WHERE pmh.patient_id = p.id) AS medicalHistory,
        (SELECT GROUP_CONCAT(CAST(pmh2.condition_id AS CHAR) SEPARATOR ',') 
         FROM patient_medical_history pmh2 WHERE pmh2.patient_id = p.id) AS condition_ids
    FROM patient p
    LEFT JOIN medical_session ms ON ms.patient_id = p.id
    WHERE p.loyalty_card_number = ?
    ORDER BY ms.created_at DESC
    LIMIT 1
");

if (!$stmt) {
    echo json_encode(["found" => false, "message" => "Database error: " . $conn->error]);
    exit;
}

$stmt->bind_param("s", $card_uid);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $patient = $result->fetch_assoc();
    $patient['sex'] = (string)$patient['sex'];
    $patient['status'] = isset($patient['status']) ? (string)$patient['status'] : '1';
    
    // Calculate years and months for age if dob exists
    if (!empty($patient['dob']) && $patient['dob'] !== '0000-00-00') {
        $dob = new DateTime($patient['dob']);
        $now = new DateTime();
        $diff = $now->diff($dob);
        $patient['age_years'] = $diff->y;
        $patient['age_months'] = $diff->m;
    }
    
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
