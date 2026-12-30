<?php
// api/reports/grn-report.php - GRN Report API (All GRN, filter by Company, filter by Item/Medicine, Period Totals)
session_start();
require_once __DIR__ . '/../../connection.php';
require_once __DIR__ . '/../../dashboard/includes/access_control.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!can_access('page:reports/grn')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied: You do not have permission to view the GRN Report.']);
    exit;
}

date_default_timezone_set('Asia/Colombo');

$from = isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($_GET['from'])) ? trim($_GET['from']) : '';
$to = isset($_GET['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($_GET['to'])) ? trim($_GET['to']) : '';
$companyId = isset($_GET['company_id']) ? (int)$_GET['company_id'] : 0;
$medicineId = isset($_GET['medicine_id']) ? (int)$_GET['medicine_id'] : 0;
$payStatus = isset($_GET['pay_status']) && $_GET['pay_status'] !== '' ? trim($_GET['pay_status']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$mode = isset($_GET['mode']) ? trim($_GET['mode']) : 'all'; // all, company, item

// Build WHERE clause
$where = ["1=1"];
$params = [];
$types = '';

if ($from !== '') {
    $where[] = "DATE(g.created_at) >= ?";
    $params[] = $from;
    $types .= 's';
}
if ($to !== '') {
    $where[] = "DATE(g.created_at) <= ?";
    $params[] = $to;
    $types .= 's';
}
if ($companyId > 0) {
    $where[] = "g.company_id = ?";
    $params[] = $companyId;
    $types .= 'i';
}
if ($medicineId > 0) {
    $where[] = "EXISTS (SELECT 1 FROM grn_items gi_f WHERE gi_f.grn_id = g.id AND gi_f.medi_id = ?)";
    $params[] = $medicineId;
    $types .= 'i';
}
if ($payStatus === '0' || $payStatus === '1') {
    $where[] = "g.payment_status = ?";
    $params[] = (int)$payStatus;
    $types .= 'i';
}
if ($search !== '') {
    $like = '%' . $search . '%';
    $cleanNum = ltrim($search, '#');
    $grnLike = '%' . $cleanNum . '%';
    $where[] = "(CAST(g.id AS CHAR) LIKE ? OR g.inv_number LIKE ? OR c.name LIKE ?)";
    $params[] = $grnLike;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

$whereSql = implode(' AND ', $where);

// When filtering by a specific medicine, sum ONLY that medicine's tc & received items per GRN
$giJoinFilter = $medicineId > 0 ? "AND gi.medi_id = $medicineId" : "";

$sql = "
    SELECT
        g.id AS grn_id,
        g.inv_number,
        g.company_id,
        COALESCE(c.name, 'Unknown') AS company_name,
        g.mr_bonus_status,
        g.payment_status,
        DATE(g.created_at) AS grn_date,
        g.created_at,
        COALESCE((SELECT COUNT(*) FROM grn_items gi WHERE gi.grn_id = g.id $giJoinFilter), 0) AS item_count,
        COALESCE((SELECT SUM(gi.tc) FROM grn_items gi WHERE gi.grn_id = g.id $giJoinFilter), 0) AS total_cost,
        COALESCE((SELECT SUM(gi.total_received_item) FROM grn_items gi WHERE gi.grn_id = g.id $giJoinFilter), 0) AS total_units,
        COALESCE((SELECT SUM(gi.tc) FROM grn_items gi WHERE gi.grn_id = g.id), 0) AS full_grn_cost
    FROM grn g
    LEFT JOIN company c ON c.id = g.company_id
    WHERE $whereSql
    ORDER BY g.created_at DESC, g.id DESC
";

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
$totalGrns = 0;
$totalCost = 0.0;
$totalUnits = 0.0;
$paidTotal = 0.0;
$unpaidTotal = 0.0;

while ($r = $res->fetch_assoc()) {
    $cost = (float)$r['total_cost'];
    $units = (float)$r['total_units'];
    $isPaid = (int)$r['payment_status'] === 1;

    $totalGrns++;
    $totalCost += $cost;
    $totalUnits += $units;
    if ($isPaid) {
        $paidTotal += $cost;
    } else {
        $unpaidTotal += $cost;
    }

    $rows[] = [
        'grn_id' => (int)$r['grn_id'],
        'inv_number' => $r['inv_number'],
        'company_id' => (int)$r['company_id'],
        'company_name' => $r['company_name'],
        'grn_date' => $r['grn_date'],
        'item_count' => (int)$r['item_count'],
        'total_units' => $units,
        'total_cost' => round($cost, 2),
        'full_grn_cost' => round((float)$r['full_grn_cost'], 2),
        'mr_bonus_status' => (int)$r['mr_bonus_status'],
        'payment_status' => (int)$r['payment_status']
    ];
}
$stmt->close();

// Fetch filter options (companies & medicines) on demand or always
$companies = [];
$cRes = $conn->query("SELECT id, name FROM company ORDER BY name ASC");
if ($cRes) {
    while ($c = $cRes->fetch_assoc()) {
        $companies[] = ['id' => (int)$c['id'], 'name' => $c['name']];
    }
}

$medicines = [];
$mRes = $conn->query("SELECT id, name FROM medicine WHERE status = 1 ORDER BY name ASC");
if ($mRes) {
    while ($m = $mRes->fetch_assoc()) {
        $medicines[] = ['id' => (int)$m['id'], 'name' => $m['name']];
    }
}

$conn->close();

echo json_encode([
    'success' => true,
    'meta' => [
        'from' => $from,
        'to' => $to,
        'company_id' => $companyId,
        'medicine_id' => $medicineId,
        'mode' => $mode
    ],
    'summary' => [
        'total_grns' => $totalGrns,
        'total_cost' => round($totalCost, 2),
        'total_units' => round($totalUnits, 2),
        'paid_total' => round($paidTotal, 2),
        'unpaid_total' => round($unpaidTotal, 2)
    ],
    'filters' => [
        'companies' => $companies,
        'medicines' => $medicines
    ],
    'data' => $rows
]);
?>
