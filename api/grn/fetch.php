<?php
// api/grn/fetch.php
require_once '../../connection.php';

header('Content-Type: application/json');

$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';
$mrStatus = isset($_GET['mr_status']) ? $_GET['mr_status'] : '';
$payStatus = isset($_GET['pay_status']) ? $_GET['pay_status'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'g.id';
$dir = isset($_GET['dir']) && strtolower($_GET['dir']) === 'asc' ? 'ASC' : 'DESC';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;

if ($page < 1) $page = 1;
if ($perPage < 1) $perPage = 10;
$offset = ($page - 1) * $perPage;

$validSorts = ['g.id', 'g.inv_number', 'c.name', 'g.created_at', 'total_tc'];
if (!in_array($sort, $validSorts)) {
    $sort = 'g.id';
}

$where = ["1=1"];

if ($search !== '') {
    $grnSearch = $conn->real_escape_string(ltrim(trim($_GET['search']), '#'));
    $where[] = "(CAST(g.id AS CHAR) LIKE '%$grnSearch%' OR g.inv_number LIKE '%$search%' OR c.name LIKE '%$search%')";
}

if ($mrStatus !== '') {
    $mrStatus = (int)$mrStatus;
    $where[] = "g.mr_bonus_status = $mrStatus";
}

if ($payStatus !== '') {
    $payStatus = (int)$payStatus;
    $where[] = "g.payment_status = $payStatus";
}

$whereSql = implode(' AND ', $where);

// Base query for totals
$countSql = "SELECT COUNT(*) as total FROM grn g LEFT JOIN company c ON g.company_id = c.id WHERE $whereSql";
$countResult = $conn->query($countSql);
$totalRecords = $countResult ? $countResult->fetch_assoc()['total'] : 0;

// Main query
$sql = "
    SELECT 
        g.id, 
        g.inv_number, 
        g.company_id, 
        c.name as company_name, 
        g.mr_bonus_status, 
        g.payment_status, 
        g.created_at,
        IFNULL((SELECT SUM(tc) FROM grn_items gi WHERE gi.grn_id = g.id), 0) as total_tc,
        IFNULL((SELECT COUNT(*) FROM grn_items gi WHERE gi.grn_id = g.id), 0) as item_count,
        IFNULL((SELECT SUM(gi.mr_bonus) FROM grn_items gi WHERE gi.grn_id = g.id), 0) as total_mrb_promised,
        IFNULL((SELECT SUM(l.received_packs) FROM grn_mr_bonus_log l WHERE l.grn_id = g.id), 0) as total_mrb_received
    FROM grn g
    LEFT JOIN company c ON g.company_id = c.id
    WHERE $whereSql
    ORDER BY $sort $dir
    LIMIT $offset, $perPage
";

$result = $conn->query($sql);
$data = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
}

echo json_encode([
    'data' => $data,
    'pagination' => [
        'total' => (int)$totalRecords,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => ceil($totalRecords / $perPage)
    ]
]);

$conn->close();
