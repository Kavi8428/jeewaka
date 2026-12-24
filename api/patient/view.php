<?php
include '../../connection.php';
header('Content-Type: application/json');

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid patient ID"]);
    exit;
}

$sessions_only = isset($_GET['sessions']) && $_GET['sessions'] === 'all';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = isset($_GET['per_page']) ? max(1, min(50, (int)$_GET['per_page'])) : 5;
$offset = ($page - 1) * $per_page;

$response = ["success" => true];

if (!$sessions_only) {
    // Fetch patient profile
    $stmt = $conn->prepare("SELECT p.id, p.name, p.dob, p.gender, p.tel, p.loyalty_card_number, p.created_at, p.status, (SELECT lc.status FROM loyalty_cards lc WHERE lc.card_uid = p.loyalty_card_number LIMIT 1) as loyalty_card_status, (SELECT COUNT(ms.id) FROM medical_session ms WHERE ms.patient_id = p.id) as visit_count, (SELECT MAX(ms.created_at) FROM medical_session ms WHERE ms.patient_id = p.id) as last_visit FROM patient p WHERE p.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($res->num_rows === 0) {
        echo json_encode(["success" => false, "message" => "Patient not found"]);
        exit;
    }
    
    $patient = $res->fetch_assoc();
    $stmt->close();
    
    // Fetch allergies
    $allergies = [];
    $stmt_a = $conn->prepare("SELECT a.id, a.name FROM patient_allergy pa JOIN allergy a ON pa.allergy_id = a.id WHERE pa.patient_id = ?");
    $stmt_a->bind_param("i", $id);
    $stmt_a->execute();
    $res_a = $stmt_a->get_result();
    while ($row = $res_a->fetch_assoc()) {
        $allergies[] = $row;
    }
    $stmt_a->close();
    
    // Fetch medical conditions
    $conditions = [];
    $stmt_c = $conn->prepare("SELECT mc.id, mc.name FROM patient_medical_history pmh JOIN medical_condition mc ON pmh.condition_id = mc.id WHERE pmh.patient_id = ?");
    $stmt_c->bind_param("i", $id);
    $stmt_c->execute();
    $res_c = $stmt_c->get_result();
    while ($row = $res_c->fetch_assoc()) {
        $conditions[] = $row;
    }
    $stmt_c->close();
    
    // Fetch outstanding balance
    $stmt_b = $conn->prepare("
        SELECT IFNULL(SUM(c.remain), 0) - IFNULL(SUM(c.not_paid_value), 0) as net_outstanding
        FROM medical_session ms
        JOIN cashier c ON ms.id = c.medical_session_id
        WHERE ms.patient_id = ?
    ");
    $stmt_b->bind_param("i", $id);
    $stmt_b->execute();
    $res_b = $stmt_b->get_result();
    $balance = $res_b->fetch_assoc()['net_outstanding'] ?? 0;
    $stmt_b->close();
    
    $patient['allergies'] = $allergies;
    $patient['conditions'] = $conditions;
    $patient['net_outstanding'] = (float)$balance;
    $response['patient'] = $patient;
}

// Fetch sessions
$sessions = [];
$stmt_s = $conn->prepare("
    SELECT 
        ms.id, 
        ms.created_at, 
        ms.status, 
        u.name as doctor_name, 
        u.user_code as doctor_code,
        cn.user_code as cashier_nurse_code,
        (
            SELECT u_pn.user_code
            FROM pharmacy_session ps_pn
            LEFT JOIN user u_pn ON ps_pn.pharmacy_nurse_id = u_pn.id
            WHERE ps_pn.medical_session_id = ms.id
            ORDER BY ps_pn.id DESC
            LIMIT 1
        ) as pharmacy_nurse_code,
        (
            SELECT ps_st.print_status_id
            FROM pharmacy_session ps_st
            WHERE ps_st.medical_session_id = ms.id
            ORDER BY ps_st.id DESC
            LIMIT 1
        ) as print_status_id,
        c.id as cashier_id,
        c.medical_problem, 
        c.remarks, 
        c.next_visit_date, 
        IFNULL(c.pharmacy_charge, 0) as jd,
        IFNULL(c.service_charge, 0) as jmc,
        IFNULL(c.not_paid_value, 0) as np,
        IFNULL(c.total, 0) as total_charge
    FROM medical_session ms
    LEFT JOIN user u ON ms.doctor_id = u.id
    LEFT JOIN cashier c ON ms.id = c.medical_session_id
    LEFT JOIN user cn ON c.cashier_nurse_id = cn.id
    WHERE ms.patient_id = ?
    ORDER BY ms.id DESC
    LIMIT ?, ?
");
$stmt_s->bind_param("iii", $id, $offset, $per_page);
$stmt_s->execute();
$res_s = $stmt_s->get_result();
while ($row = $res_s->fetch_assoc()) {
    $sessions[] = $row;
}
// Fetch total session count for patient
$stmt_cnt = $conn->prepare("SELECT COUNT(*) as total FROM medical_session WHERE patient_id = ?");
$stmt_cnt->bind_param("i", $id);
$stmt_cnt->execute();
$total_sessions = (int)($stmt_cnt->get_result()->fetch_assoc()['total'] ?? 0);
$stmt_cnt->close();

$response['sessions'] = $sessions;
$response['page'] = $page;
$response['per_page'] = $per_page;
$response['total_sessions'] = $total_sessions;
$response['total_pages'] = $per_page > 0 ? ceil($total_sessions / $per_page) : 1;
$response['has_more'] = ($offset + count($sessions)) < $total_sessions;

echo json_encode($response);
$conn->close();
?>
