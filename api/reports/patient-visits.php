<?php
// api/reports/patient-visits.php - Patient Visit / Clinical Report API
include '../../connection.php';
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Connection failed: " . $conn->connect_error]);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

include_once __DIR__ . '/../../dashboard/includes/access_control.php';
$canViewRevenue = can_access('action:view_revenue');

date_default_timezone_set('Asia/Colombo');

// --- Date range params ---
$from = isset($_GET['from']) ? trim($_GET['from']) : date('Y-m-01');
$to   = isset($_GET['to'])   ? trim($_GET['to'])   : date('Y-m-d');

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to   = date('Y-m-d');

$toDatetime   = $to . ' 23:59:59';
$fromDatetime = $from . ' 00:00:00';

$sql = "SELECT 
            CAST(ms.id AS CHAR)          AS serial,
            u_doc.user_code              AS doctor,
            COALESCE(NULLIF(u_cn.user_code, ''), u_cn.name, '-') AS cn_code,
            COALESCE((
                SELECT NULLIF(u_pn.user_code, '')
                FROM pharmacy_session ps_pn
                LEFT JOIN user u_pn ON ps_pn.pharmacy_nurse_id = u_pn.id
                WHERE ps_pn.medical_session_id = ms.id
                ORDER BY ps_pn.id DESC
                LIMIT 1
            ), '-') AS pn_code,
            u_nurse.user_code            AS nurse,
            p.name                       AS patient_name,
            IFNULL(c.pharmacy_charge, 0) AS jd,
            IFNULL(c.service_charge,  0) AS jmc,
            IFNULL(c.total,           0) AS total,
            IFNULL(c.remain,          0) AS remain,
            IFNULL(c.received,        0) AS received,
            IFNULL(c.card_value,      0) AS card_value,
            pm.name                      AS payment_method,
            c.next_visit_date            AS next_visit_date,
            DATE(ms.created_at)          AS session_date,
            ms.created_at
        FROM medical_session ms
        JOIN patient p   ON p.id  = ms.patient_id
        JOIN cashier  c  ON c.medical_session_id = ms.id
        LEFT JOIN payment_method pm ON pm.id = c.payment_method_id
        LEFT JOIN user u_doc   ON u_doc.id  = ms.doctor_id
        LEFT JOIN user u_nurse ON u_nurse.id = ms.nurse_id
        LEFT JOIN user u_cn    ON u_cn.id = c.cashier_nurse_id
        WHERE ms.created_at BETWEEN ? AND ?
        ORDER BY ms.created_at DESC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(["success" => false, "error" => "Prepare failed: " . $conn->error]);
    exit;
}

$stmt->bind_param('ss', $fromDatetime, $toDatetime);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
$totalJd      = 0;
$totalJmc     = 0;
$totalRemain  = 0;
$totalRevenue = 0;
$totalCard    = 0;
$totalCash    = 0;
$totalBank    = 0;
$sessionCount = 0;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        if ($canViewRevenue) {
            $row['jd']         = (float)$row['jd'];
            $row['jmc']        = (float)$row['jmc'];
            $row['total']      = (float)$row['total'];
            $row['remain']     = (float)$row['remain'];
            $received          = (float)$row['received'];
            $cardVal           = (float)$row['card_value'];
            $pm                = strtolower(trim($row['payment_method'] ?? ''));

            if ($pm === 'cash&card' || (strpos($pm, 'cash') !== false && strpos($pm, 'card') !== false)) {
                $totalCard += $cardVal;
                $totalCash += max(0, $received - $cardVal);
            } elseif ($pm === 'card') {
                $totalCard += $received;
            } elseif ($pm === 'bank') {
                $totalBank += $received;
            } elseif ($pm === 'cash') {
                $totalCash += $received;
            }

            $totalJd      += $row['jd'];
            $totalJmc     += $row['jmc'];
            $totalRemain  += $row['remain'];
            $totalRevenue += $row['total'];
        } else {
            $row['jd']     = null;
            $row['jmc']    = null;
            $row['total']  = null;
            $row['remain'] = null;
        }

        $sessionCount++;
        $data[] = $row;
    }
}

echo json_encode([
    "success" => true,
    "can_view_revenue" => $canViewRevenue,
    "data"    => $data,
    "summary" => [
        "session_count" => $sessionCount,
        "total_jd"      => $canViewRevenue ? $totalJd : null,
        "total_jmc"     => $canViewRevenue ? $totalJmc : null,
        "total_remain"  => $canViewRevenue ? $totalRemain : null,
        "total_revenue" => $canViewRevenue ? $totalRevenue : null,
        "total_card"    => $canViewRevenue ? $totalCard : null,
        "total_cash"    => $canViewRevenue ? $totalCash : null,
        "total_bank"    => $canViewRevenue ? $totalBank : null
    ]
]);

$stmt->close();
$conn->close();
?>
