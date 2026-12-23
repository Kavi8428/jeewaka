<?php
// api/reports/doc-report.php - Doctor Revenue Performance Report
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

// --- Date range & doctor params ---
$from   = isset($_GET['from']) ? trim($_GET['from']) : date('Y-m-01');
$to     = isset($_GET['to'])   ? trim($_GET['to'])   : date('Y-m-d');
$doctor = isset($_GET['doctor']) ? trim($_GET['doctor']) : 'ALL';

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to))   $to   = date('Y-m-d');

// Include full end-of-day for the to-date
$toDatetime   = $to . ' 23:59:59';
$fromDatetime = $from . ' 00:00:00';

$doctorFilterSql = '';
$types = 'ss';
$params = [$fromDatetime, $toDatetime];
if ($doctor !== '' && strtoupper($doctor) !== 'ALL') {
    $doctorFilterSql = " AND COALESCE(NULLIF(u_doc.user_code, ''), u_doc.name, 'Unassigned') = ? ";
    $types .= 's';
    $params[] = $doctor;
}

$sql = "SELECT 
            DATE(ms.created_at) AS session_date,
            COALESCE(NULLIF(u_doc.user_code, ''), u_doc.name, 'Unassigned') AS doctor,
            COUNT(ms.id) AS session_count,
            SUM(IFNULL(c.pharmacy_charge, 0)) AS jd,
            SUM(IFNULL(c.service_charge,  0)) AS jmc,
            SUM(IFNULL(c.remain,          0)) AS remain,
            SUM(IFNULL(c.total,           0)) AS total
        FROM medical_session ms
        JOIN cashier c ON c.medical_session_id = ms.id
        LEFT JOIN user u_doc ON u_doc.id = ms.doctor_id
        WHERE ms.created_at BETWEEN ? AND ?
        $doctorFilterSql
        GROUP BY DATE(ms.created_at), doctor
        ORDER BY session_date ASC, doctor ASC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(["success" => false, "error" => "Prepare failed: " . $conn->error]);
    exit;
}

$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
$totalJd      = 0;
$totalJmc     = 0;
$totalRemain  = 0;
$totalRevenue = 0;
$sessionCount = 0;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $rowSessions = (int)$row['session_count'];
        $row['session_count'] = $rowSessions;

        if ($canViewRevenue) {
            $row['jd']     = (float)$row['jd'];
            $row['jmc']    = (float)$row['jmc'];
            $row['total']  = (float)$row['total'];
            $row['remain'] = (float)$row['remain'];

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

        $sessionCount += $rowSessions;
        $data[] = $row;
    }
}

echo json_encode([
    "success" => true,
    "can_view_revenue" => $canViewRevenue,
    "data"    => $data,
    "summary" => [
        "row_count"     => count($data),
        "session_count" => $sessionCount,
        "total_jd"      => $canViewRevenue ? $totalJd : null,
        "total_jmc"     => $canViewRevenue ? $totalJmc : null,
        "total_remain"  => $canViewRevenue ? $totalRemain : null,
        "total_revenue" => $canViewRevenue ? $totalRevenue : null
    ]
]);

$stmt->close();
$conn->close();
?>
