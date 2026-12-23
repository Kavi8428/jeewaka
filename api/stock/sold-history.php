<?php
// api/stock/sold-history.php - Medicine Dispensing / Sold History (excludes Quotation-only)
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once __DIR__ . '/../../connection.php';
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
require_once __DIR__ . '/../../dashboard/includes/access_control.php';

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

$medicineId = isset($_GET['medicine_id']) ? (int)$_GET['medicine_id'] : 0;
if ($medicineId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid medicine ID']);
    exit;
}

$from = isset($_GET['from']) ? trim($_GET['from']) : '';
$to = isset($_GET['to']) ? trim($_GET['to']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPageRaw = isset($_GET['per_page']) ? $_GET['per_page'] : '50';
$isAll = ($perPageRaw === 'all');
$perPage = $isAll ? 10000 : max(1, min(500, (int)$perPageRaw));
$offset = ($page - 1) * $perPage;

$canViewRevenue = can_access('action:view_revenue');

$where = [
    "pd.medicine_id = $medicineId"
];
if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $where[] = "DATE(pd.created_at) >= '$from'";
}
if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $where[] = "DATE(pd.created_at) <= '$to'";
}
$whereSql = implode(' AND ', $where);

// Summary KPIs
$sumSql = "
    SELECT
        COUNT(pd.id) AS total_transactions,
        COALESCE(SUM(pd.total_qt), 0) AS total_qty_sold,
        COALESCE(SUM(pd.cost), 0) AS total_gross_amount,
        COALESCE(SUM(pd.discounted_price), 0) AS total_net_amount
    FROM pharmacy_data pd
    JOIN pharmacy_session ps ON ps.id = pd.pharmacy_session_id
    WHERE $whereSql
";
$sumRes = $conn->query($sumSql);
$sumRow = $sumRes ? $sumRes->fetch_assoc() : [];
$total = (int)($sumRow['total_transactions'] ?? 0);

// Data rows
$limitSql = $isAll ? "" : "LIMIT $offset, $perPage";
$sql = "
    SELECT
        pd.id,
        pd.created_at AS sold_at,
        ms.id AS serial,
        COALESCE(p.name, '-') AS patient_name,
        COALESCE(NULLIF(u_doc.user_code, ''), u_doc.name, '-') AS doc_code,
        COALESCE(NULLIF(u_nurse.user_code, ''), u_nurse.name, '-') AS pn_code,
        COALESCE(NULLIF(u_cn.user_code, ''), u_cn.name, '-') AS cn_code,
        pd.morning,
        pd.afternoon,
        pd.evening,
        pd.night,
        pd.days,
        pd.total_qt AS qty,
        pd.cost AS gross_price,
        pd.discount_percent,
        pd.discounted_price AS net_price,
        ps.print_status_id,
        COALESCE(pps.name, 'PAYMENT') AS bill_type
    FROM pharmacy_data pd
    JOIN pharmacy_session ps ON ps.id = pd.pharmacy_session_id
    LEFT JOIN pharmacy_print_status pps ON pps.id = ps.print_status_id
    LEFT JOIN medical_session ms ON ms.id = ps.medical_session_id
    LEFT JOIN patient p ON p.id = ms.patient_id
    LEFT JOIN user u_doc ON u_doc.id = ms.doctor_id
    LEFT JOIN user u_nurse ON u_nurse.id = ps.pharmacy_nurse_id
    LEFT JOIN cashier c ON c.medical_session_id = ms.id
    LEFT JOIN user u_cn ON u_cn.id = c.cashier_nurse_id
    WHERE $whereSql
    ORDER BY pd.created_at DESC, pd.id DESC
    $limitSql
";

$res = $conn->query($sql);
$data = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $m = (float)$row['morning'];
        $n = (float)$row['afternoon'];
        $e = (float)$row['evening'];
        $nt = (float)$row['night'];
        $d = (int)$row['days'];
        $dosage = "{$m}-{$n}-{$e}-{$nt}" . ($d > 0 ? " ({$d}d)" : '');

        $data[] = [
            'id' => (int)$row['id'],
            'sold_at' => $row['sold_at'],
            'serial' => $row['serial'] ? (int)$row['serial'] : null,
            'patient_name' => $row['patient_name'],
            'doc_code' => $row['doc_code'],
            'pn_code' => $row['pn_code'],
            'cn_code' => $row['cn_code'],
            'dosage' => $dosage,
            'qty' => (float)$row['qty'],
            'gross_price' => $canViewRevenue ? round((float)$row['gross_price'], 2) : null,
            'discount_percent' => (float)$row['discount_percent'],
            'net_price' => $canViewRevenue ? round((float)$row['net_price'], 2) : null,
            'print_status_id' => (int)$row['print_status_id'],
            'bill_type' => $row['bill_type']
        ];
    }
}

echo json_encode([
    'success' => true,
    'can_view_revenue' => $canViewRevenue,
    'summary' => [
        'total_transactions' => $total,
        'total_qty_sold' => round((float)($sumRow['total_qty_sold'] ?? 0), 2),
        'total_gross_amount' => $canViewRevenue ? round((float)($sumRow['total_gross_amount'] ?? 0), 2) : null,
        'total_net_amount' => $canViewRevenue ? round((float)($sumRow['total_net_amount'] ?? 0), 2) : null
    ],
    'pagination' => [
        'page' => $page,
        'per_page' => $perPage,
        'total' => $total,
        'total_pages' => $isAll ? 1 : (int)ceil($total / $perPage)
    ],
    'data' => $data
]);

$conn->close();
