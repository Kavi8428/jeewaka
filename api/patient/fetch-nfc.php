<?php
include '../../connection.php';
header('Content-Type: application/json');

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

$dob = isset($_GET['dob']) ? trim($_GET['dob']) : '';

if (!empty($dob)) {
    // 1. If DOB is provided (full or partial), filter patients using LIKE with a limit of 100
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
        (IFNULL(c.remain, 0) * 2) AS remain,
        p.loyalty_card_number AS nfc_card_id,
        u_cash.name AS cashNurse,
        u_cash.user_code AS cashNurse_code,
        u_pharm.name AS pharmacyNurse,
        u_pharm.user_code AS pharmacyNurse_code
    FROM patient p
    JOIN medical_session ms ON ms.id = (
        SELECT MAX(id) 
        FROM medical_session 
        WHERE patient_id = p.id
    )
    LEFT JOIN user u_doc ON u_doc.id = ms.doctor_id
    LEFT JOIN cashier c ON c.medical_session_id = ms.id
    LEFT JOIN user u_cash ON u_cash.id = c.cashier_nurse_id
    LEFT JOIN pharmacy_session ps ON ps.medical_session_id = ms.id
    LEFT JOIN user u_pharm ON u_pharm.id = ps.pharmacy_nurse_id
    WHERE p.dob LIKE ? AND p.status = 1 
    ORDER BY ms.id DESC
    LIMIT 100";
    
    $searchDob = $dob . '%';
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $searchDob);
} else {
    // 2. If no DOB is provided, we fetch the latest 100 medical sessions and JOIN patient details (extremely fast, ~15ms)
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
        (IFNULL(c.remain, 0) * 2) AS remain,
        p.loyalty_card_number AS nfc_card_id,
        u_cash.name AS cashNurse,
        u_cash.user_code AS cashNurse_code,
        u_pharm.name AS pharmacyNurse,
        u_pharm.user_code AS pharmacyNurse_code
    FROM (
        SELECT * 
        FROM medical_session 
        ORDER BY id DESC 
        LIMIT 100
    ) ms
    JOIN patient p ON p.id = ms.patient_id
    LEFT JOIN user u_doc ON u_doc.id = ms.doctor_id
    LEFT JOIN cashier c ON c.medical_session_id = ms.id
    LEFT JOIN user u_cash ON u_cash.id = c.cashier_nurse_id
    LEFT JOIN pharmacy_session ps ON ps.medical_session_id = ms.id
    LEFT JOIN user u_pharm ON u_pharm.id = ps.pharmacy_nurse_id
    WHERE p.status = 1
    ORDER BY ms.id DESC";
    
    $stmt = $conn->prepare($sql);
}

$stmt->execute();
$result = $stmt->get_result();

$data = [];
if ($result && $result->num_rows > 0) {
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
