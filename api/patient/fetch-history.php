<?php
include '../../connection.php';
header('Content-Type: application/json');

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

$patientId = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;

if ($patientId <= 0) {
    echo json_encode(["error" => "Invalid patient ID"]);
    exit;
}

// Fetch up to the latest 5 medical sessions for the given patient_id
$sql = "SELECT 
    ms.id AS serial,
    p.id AS patient_id,
    p.name,
    p.dob,
    p.tel,
    p.gender AS sex,
    ms.created_at,
    ms.appointment_time AS oppointment,
    ms.status,
    ms.doctor_id,
    u_doc.name AS doctor,
    u_doc.user_code AS doctor_code,
    ms.nurse_id,
    IFNULL(c.remain, 0) AS remain,
    c.medical_problem AS medicalProblem,
    c.next_visit_date AS nextVisitDate,
    IFNULL(c.service_charge, 0) AS jmc,
    IFNULL(c.pharmacy_charge, 0) AS jd,
    p.loyalty_card_number AS nfc_card_id,
    u_cash.name AS cashNurse,
    u_cash.user_code AS cashNurse_code,
    u_pharm.name AS pharmacyNurse,
    u_pharm.user_code AS pharmacyNurse_code,
    (SELECT GROUP_CONCAT(a.name SEPARATOR ', ') 
     FROM patient_allergy pa JOIN allergy a ON a.id = pa.allergy_id 
     WHERE pa.patient_id = p.id) AS allergies,
    (SELECT GROUP_CONCAT(CAST(pa2.allergy_id AS CHAR) SEPARATOR ',') 
     FROM patient_allergy pa2 
     WHERE pa2.patient_id = p.id) AS allergy_ids,
    (SELECT GROUP_CONCAT(mc.name SEPARATOR ', ') 
     FROM patient_medical_history pmh JOIN medical_condition mc ON mc.id = pmh.condition_id 
     WHERE pmh.patient_id = p.id) AS medicalHistory,
    (SELECT GROUP_CONCAT(CAST(pmh2.condition_id AS CHAR) SEPARATOR ',') 
     FROM patient_medical_history pmh2 
     WHERE pmh2.patient_id = p.id) AS condition_ids
FROM medical_session ms
JOIN patient p ON p.id = ms.patient_id
LEFT JOIN user u_doc ON u_doc.id = ms.doctor_id
LEFT JOIN cashier c ON c.medical_session_id = ms.id
LEFT JOIN user u_cash ON u_cash.id = c.cashier_nurse_id
LEFT JOIN pharmacy_session ps ON ps.medical_session_id = ms.id
LEFT JOIN user u_pharm ON u_pharm.id = ps.pharmacy_nurse_id
WHERE p.id = ? OR (
    p.dob = (SELECT dob FROM patient WHERE id = ? LIMIT 1)
    AND LOWER(TRIM(p.name)) = (SELECT LOWER(TRIM(name)) FROM patient WHERE id = ? LIMIT 1)
)
ORDER BY ms.created_at DESC, ms.id DESC
LIMIT 5";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die(json_encode(["error" => "SQL Prepare failed: " . $conn->error]));
}

$stmt->bind_param("iii", $patientId, $patientId, $patientId);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $row['sex'] = (string)$row['sex'];
        $row['status'] = (string)$row['status'];
        $data[] = $row;
    }
}

echo json_encode($data);

$stmt->close();
$conn->close();
?>
