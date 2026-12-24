<?php
include '../connection.php';
header('Content-Type: application/json');

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

date_default_timezone_set('Asia/Colombo');

$whereClauses = [];
if ((isset($_GET['unbilled_today']) && $_GET['unbilled_today'] == '1') || (isset($_GET['unbilled_30days']) && $_GET['unbilled_30days'] == '1')) {
    $whereClauses[] = "ms.created_at >= NOW() - INTERVAL 30 DAY";
    $whereClauses[] = "c.id IS NULL";
} elseif (isset($_GET['quotations_today']) && $_GET['quotations_today'] == '1') {
    $whereClauses[] = "DATE(latest_ps.created_at) = CURDATE()";
    $whereClauses[] = "latest_ps.print_status_id = 2";
} elseif (isset($_GET['from']) && isset($_GET['to'])) {
    $from = $conn->real_escape_string($_GET['from']);
    $to = $conn->real_escape_string($_GET['to']);
    $whereClauses[] = "c.id IS NOT NULL";
    if (isset($_GET['date_by']) && $_GET['date_by'] === 'cashier') {
        $whereClauses[] = "DATE(c.created_at) BETWEEN '$from' AND '$to'";
    } elseif (isset($_GET['doc']) && !empty($_GET['doc'])) {
        $whereClauses[] = "DATE(ms.created_at) BETWEEN '$from' AND '$to'";
        if ($_GET['doc'] !== 'ALL') {
            $doc = $conn->real_escape_string($_GET['doc']);
            $whereClauses[] = "u_doc.user_code = '$doc'";
        }
    } else {
        $whereClauses[] = "DATE(c.created_at) BETWEEN '$from' AND '$to'";
    }
}

$whereSql = count($whereClauses) > 0 ? " WHERE " . implode(" AND ", $whereClauses) . " " : "";

// Query medical_sessions and join with patient, cashier, payment_method, pharmacy_session, and users
$sql = "SELECT 
    ms.id AS serial_id,
    CAST(ms.id AS CHAR) AS serial,
    p.id AS patient_id,
    p.name,
    p.dob,
    ms.created_at,
    ms.updated_at,
    c.id AS cashier_id,
    c.cashier_nurse_id,
    c.created_at AS cashier_date,
    IF(c.id IS NOT NULL, IFNULL(c.pharmacy_charge, 0), IF(latest_ps.print_status_id = 2, 1, COALESCE((
        SELECT SUM(IF(pd.discounted_price > 0, pd.discounted_price, pd.cost))
        FROM pharmacy_data pd
        WHERE pd.pharmacy_session_id = latest_ps.id AND DATE(pd.created_at) = DATE(latest_ps.created_at)
    ), 0))) AS jd,
    IFNULL(c.service_charge, 0) AS jmc,
    IFNULL(c.not_paid_value, 0) AS np,
    IFNULL(c.remain, 0) AS remain,
    IFNULL(c.received, 0) AS received,
    IFNULL(c.card_value, 0) AS card,
    IF(c.id IS NOT NULL, IFNULL(c.total, 0), IF(latest_ps.print_status_id = 2, 1, COALESCE((
        SELECT SUM(IF(pd.discounted_price > 0, pd.discounted_price, pd.cost))
        FROM pharmacy_data pd
        WHERE pd.pharmacy_session_id = latest_ps.id AND DATE(pd.created_at) = DATE(latest_ps.created_at)
    ), 0))) AS total,
    COALESCE((
        SELECT SUM(IF(pd.discounted_price > 0, pd.discounted_price, pd.cost))
        FROM pharmacy_data pd
        WHERE pd.pharmacy_session_id = latest_ps.id AND DATE(pd.created_at) = DATE(latest_ps.created_at)
    ), 0) AS quoted_amount,
    c.medical_problem AS medicalHistory,
    c.remarks AS remark,
    pm.name AS paymentMethod,
    u_doc.user_code AS doctor,
    u_nurse.name AS nurse,
    u_cnurse.name AS cashNurse,
    CASE WHEN c.id IS NOT NULL THEN '1' ELSE '0' END AS lv,
    latest_ps.print_status_id AS print_status_id,
    latest_ps.created_at AS quotation_date,
    pps.name AS jmcStatus,
    GROUP_CONCAT(DISTINCT a.name SEPARATOR ', ') AS allergies,
    GROUP_CONCAT(DISTINCT mc.name SEPARATOR ', ') AS medicalHistory,
    c.medical_problem AS medicalProblem
FROM medical_session ms
JOIN patient p ON p.id = ms.patient_id
LEFT JOIN cashier c ON c.medical_session_id = ms.id
LEFT JOIN payment_method pm ON pm.id = c.payment_method_id
LEFT JOIN user u_doc ON u_doc.id = ms.doctor_id
LEFT JOIN user u_nurse ON u_nurse.id = ms.nurse_id
LEFT JOIN user u_cnurse ON u_cnurse.id = c.cashier_nurse_id
LEFT JOIN (
    SELECT medical_session_id, MAX(id) AS max_ps_id
    FROM pharmacy_session
    GROUP BY medical_session_id
) latest_ps_id ON latest_ps_id.medical_session_id = ms.id
LEFT JOIN pharmacy_session latest_ps ON latest_ps.id = latest_ps_id.max_ps_id
LEFT JOIN pharmacy_print_status pps ON pps.id = latest_ps.print_status_id
LEFT JOIN patient_allergy pa ON pa.patient_id = p.id
LEFT JOIN allergy a ON a.id = pa.allergy_id
LEFT JOIN patient_medical_history pmh ON pmh.patient_id = p.id
LEFT JOIN medical_condition mc ON mc.id = pmh.condition_id
{$whereSql}
GROUP BY ms.id
ORDER BY ms.id DESC";

$result = $conn->query($sql);

$data = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $row['jd'] = (float)$row['jd'];
        $row['jmc'] = (float)$row['jmc'];
        $row['np'] = (float)$row['np'];
        $row['remain'] = (float)$row['remain'];
        $row['received'] = (float)$row['received'];
        $row['card'] = (float)$row['card'];
        $row['total'] = (float)$row['total'];
        $row['quoted_amount'] = (float)$row['quoted_amount'];
        $row['allergies'] = $row['allergies'] ?? '';
        $row['medicalHistory'] = $row['medicalHistory'] ?? '';
        $row['medicalProblem'] = $row['medicalProblem'] ?? '';
        $data[] = $row;
    }
}

echo json_encode($data);

$conn->close();
?>
