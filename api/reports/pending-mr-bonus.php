<?php
// api/reports/pending-mr-bonus.php - Pending & Partial MR Bonus Report
include '../../connection.php';
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Connection failed: ' . $conn->connect_error]);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

include_once __DIR__ . '/../../dashboard/includes/access_control.php';
if (!can_access('page:reports/pending-mr-bonus')) {
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}
$canViewRevenue = can_access('action:view_revenue');

$from = isset($_GET['from']) ? trim($_GET['from']) : '';
$to = isset($_GET['to']) ? trim($_GET['to']) : '';
$companyId = isset($_GET['company_id']) ? (int)$_GET['company_id'] : 0;
$repId = isset($_GET['rep_id']) ? (int)$_GET['rep_id'] : 0;
$status = isset($_GET['status']) ? trim($_GET['status']) : 'uncompleted'; // uncompleted, pending, partial, completed, all
$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'grn_date';
$dir = (isset($_GET['dir']) && strtolower($_GET['dir']) === 'asc') ? 'ASC' : 'DESC';

$where = ["gi.mr_bonus > 0"];

if (!empty($from) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $where[] = "DATE(g.created_at) >= '$from'";
}
if (!empty($to) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $where[] = "DATE(g.created_at) <= '$to'";
}
if ($companyId > 0) {
    $where[] = "g.company_id = $companyId";
}
if ($repId > 0) {
    $where[] = "gi.medi_rep_id = $repId";
}
if ($search !== '') {
    $grnSearch = $conn->real_escape_string(ltrim(trim($_GET['search']), '#'));
    $where[] = "(CAST(g.id AS CHAR) LIKE '%$grnSearch%' OR g.inv_number LIKE '%$search%' OR m.name LIKE '%$search%' OR mr.name LIKE '%$search%' OR mr.code LIKE '%$search%' OR c.name LIKE '%$search%')";
}

$whereSql = implode(' AND ', $where);

$havingSql = "";
if ($status === 'uncompleted') {
    $havingSql = "HAVING remaining_packs > 0.0001";
} elseif ($status === 'pending') {
    $havingSql = "HAVING received_packs <= 0.0001 AND remaining_packs > 0.0001";
} elseif ($status === 'partial') {
    $havingSql = "HAVING received_packs > 0.0001 AND remaining_packs > 0.0001";
} elseif ($status === 'completed') {
    $havingSql = "HAVING remaining_packs <= 0.0001";
}

$sortMap = [
    'grn_date' => 'g.created_at',
    'inv_number' => 'g.inv_number',
    'company_name' => 'c.name',
    'rep_name' => 'mr.code',
    'medicine_name' => 'm.name',
    'promised_packs' => 'gi.mr_bonus',
    'received_packs' => 'received_packs',
    'remaining_packs' => 'remaining_packs',
    'remaining_items' => 'remaining_items',
    'remaining_value' => 'remaining_value'
];
$orderCol = $sortMap[$sort] ?? 'g.created_at';

$sql = "
    SELECT
        gi.id AS grn_item_id,
        g.id AS grn_id,
        g.inv_number,
        DATE(g.created_at) AS grn_date,
        g.created_at AS grn_created_at,
        c.id AS company_id,
        COALESCE(c.name, 'N/A') AS company_name,
        gi.medi_id,
        COALESCE(m.name, CONCAT('Item #', gi.medi_id)) AS medicine_name,
        gi.medi_rep_id,
        COALESCE(mr.code, mr.name, 'N/A') AS rep_code,
        COALESCE(mr.name, 'N/A') AS rep_name,
        gi.pack_size,
        gi.mr_bonus AS promised_packs,
        COALESCE((SELECT SUM(l.received_packs) FROM grn_mr_bonus_log l WHERE l.grn_item_id = gi.id), 0) AS received_packs,
        GREATEST(0, gi.mr_bonus - COALESCE((SELECT SUM(l.received_packs) FROM grn_mr_bonus_log l WHERE l.grn_item_id = gi.id), 0)) AS remaining_packs,
        GREATEST(0, gi.mr_bonus - COALESCE((SELECT SUM(l.received_packs) FROM grn_mr_bonus_log l WHERE l.grn_item_id = gi.id), 0)) * gi.pack_size AS remaining_items,
        GREATEST(0, gi.mr_bonus - COALESCE((SELECT SUM(l.received_packs) FROM grn_mr_bonus_log l WHERE l.grn_item_id = gi.id), 0)) * gi.pack_size * (CASE WHEN gi.cost_per_item > 0 THEN gi.cost_per_item ELSE gi.price_per_item END) AS remaining_value,
        (SELECT MAX(l.received_at) FROM grn_mr_bonus_log l WHERE l.grn_item_id = gi.id) AS last_received_at
    FROM grn_items gi
    JOIN grn g ON gi.grn_id = g.id
    LEFT JOIN company c ON g.company_id = c.id
    LEFT JOIN medicine m ON gi.medi_id = m.id
    LEFT JOIN medi_rep mr ON gi.medi_rep_id = mr.id
    WHERE $whereSql
    $havingSql
    ORDER BY $orderCol $dir, gi.id DESC
";

$res = $conn->query($sql);
$data = [];
$grnIds = [];
$totalPromised = 0.0;
$totalReceived = 0.0;
$totalRemaining = 0.0;
$totalRemainingItems = 0.0;
$totalRemainingValue = 0.0;

if ($res) {
    while ($row = $res->fetch_assoc()) {
        $prom = (float)$row['promised_packs'];
        $rec = (float)$row['received_packs'];
        $rem = (float)$row['remaining_packs'];
        $remItems = (float)$row['remaining_items'];
        $remVal = (float)$row['remaining_value'];

        $grnIds[(int)$row['grn_id']] = true;
        $totalPromised += $prom;
        $totalReceived += $rec;
        $totalRemaining += $rem;
        $totalRemainingItems += $remItems;
        $totalRemainingValue += $remVal;

        $statusLabel = 'completed';
        if ($rem > 0.0001) {
            $statusLabel = ($rec > 0.0001) ? 'partial' : 'pending';
        }

        $data[] = [
            'grn_item_id' => (int)$row['grn_item_id'],
            'grn_id' => (int)$row['grn_id'],
            'inv_number' => $row['inv_number'],
            'grn_date' => $row['grn_date'],
            'company_id' => (int)$row['company_id'],
            'company_name' => $row['company_name'],
            'medi_id' => (int)$row['medi_id'],
            'medicine_name' => $row['medicine_name'],
            'rep_id' => (int)$row['medi_rep_id'],
            'rep_code' => $row['rep_code'],
            'rep_name' => $row['rep_name'],
            'pack_size' => (float)$row['pack_size'],
            'promised_packs' => $prom,
            'received_packs' => $rec,
            'remaining_packs' => $rem,
            'remaining_items' => $remItems,
            'remaining_value' => $canViewRevenue ? round($remVal, 2) : null,
            'last_received_at' => $row['last_received_at'],
            'status' => $statusLabel
        ];
    }
}

// Filter dropdowns
$companies = [];
$cRes = $conn->query("SELECT id, name FROM company ORDER BY name ASC");
if ($cRes) {
    while ($c = $cRes->fetch_assoc()) {
        $companies[] = ['id' => (int)$c['id'], 'name' => $c['name']];
    }
}

$reps = [];
$rRes = $conn->query("SELECT id, code, name FROM medi_rep ORDER BY name ASC");
if ($rRes) {
    while ($r = $rRes->fetch_assoc()) {
        $reps[] = ['id' => (int)$r['id'], 'code' => $r['code'], 'name' => $r['name']];
    }
}

echo json_encode([
    'success' => true,
    'can_view_revenue' => $canViewRevenue,
    'kpis' => [
        'pending_line_items' => count($data),
        'pending_grns' => count($grnIds),
        'total_promised_packs' => round($totalPromised, 2),
        'total_received_packs' => round($totalReceived, 2),
        'total_remaining_packs' => round($totalRemaining, 2),
        'total_remaining_items' => round($totalRemainingItems, 2),
        'total_remaining_value' => $canViewRevenue ? round($totalRemainingValue, 2) : null
    ],
    'filters' => [
        'companies' => $companies,
        'reps' => $reps
    ],
    'data' => $data
]);

$conn->close();
