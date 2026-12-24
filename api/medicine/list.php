<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../../connection.php';

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$simple = isset($_GET['simple']) && $_GET['simple'] == '1';

if ($simple) {
    $res = $conn->query("SELECT id, name FROM medicine WHERE status = 1 ORDER BY name ASC");
    $data = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $data[] = ['id' => (int)$row['id'], 'name' => $row['name']];
        }
    }
    echo json_encode(['success' => true, 'data' => $data]);
    if (isset($conn) && $conn) {
        $conn->close();
    }
    exit;
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 25;
$offset = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';
$brand_id = isset($_GET['brand_id']) ? (int)$_GET['brand_id'] : 0;
$rep_id = isset($_GET['rep_id']) ? (int)$_GET['rep_id'] : 0;
$status = isset($_GET['status']) ? $_GET['status'] : '1'; // 1 (default), 0, all
if ($status !== '1') {
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    require_once '../../dashboard/includes/access_control.php';
    if (!can_access('action:status_medicines')) {
        $status = '1';
    }
}
$stock_status = isset($_GET['stock_status']) ? $_GET['stock_status'] : 'all'; // all, in_stock, low_stock, out_stock

$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';
$dir = isset($_GET['dir']) && strtolower($_GET['dir']) === 'desc' ? 'DESC' : 'ASC';

$validSorts = ['name', 'brand_names', 'category', 'total_qty', 'latest_cost', 'status'];
if (!in_array($sort, $validSorts)) {
    $sort = 'name';
}

$where = ["1=1"];

if ($search !== '') {
    $where[] = "(m.name LIKE '%$search%' OR m.description LIKE '%$search%' OR m.id IN (SELECT medicine_id FROM medicine_brand mb2 JOIN medi_brand mb3 ON mb2.brand_id = mb3.id WHERE mb3.name LIKE '%$search%'))";
}

if ($brand_id > 0) {
    $where[] = "EXISTS (SELECT 1 FROM medicine_brand mb_f WHERE mb_f.medicine_id = m.id AND mb_f.brand_id = $brand_id)";
}

if ($rep_id > 0) {
    $where[] = "EXISTS (SELECT 1 FROM rep_item ri WHERE ri.medi_id = m.id AND ri.rep_id = $rep_id)";
}

if ($status === '1') {
    $where[] = "m.status = 1";
} elseif ($status === '0') {
    $where[] = "m.status = 0";
}

if ($stock_status === 'in_stock') {
    $where[] = "IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) > 0";
} elseif ($stock_status === 'low_stock') {
    $where[] = "IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) > 0 AND IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) < 10";
} elseif ($stock_status === 'out_stock') {
    $where[] = "IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) = 0";
}

$whereClause = implode(' AND ', $where);

$response = [
    'success' => true,
    'data' => [],
    'total' => 0,
    'page' => $page,
    'per_page' => $per_page,
    'total_pages' => 0
];

try {
    // Count total
    $countSql = "SELECT COUNT(DISTINCT m.id) as total FROM medicine m LEFT JOIN medicine_brand m_b ON m.id = m_b.medicine_id LEFT JOIN medi_brand mb ON m_b.brand_id = mb.id WHERE $whereClause";
    $countRes = $conn->query($countSql);
    if ($countRes && $row = $countRes->fetch_assoc()) {
        $response['total'] = (int)$row['total'];
    }
    $response['total_pages'] = ceil($response['total'] / $per_page);

    // Fetch data
    $orderClause = $sort === 'brand_names' ? "brand_names $dir" : ($sort === 'category' ? "m.description $dir" : "$sort $dir");

    $sql = "
    SELECT 
        m.id, 
        m.name, 
        m.description as category, 
        m.status,
        (SELECT GROUP_CONCAT(DISTINCT mb.name ORDER BY mb.name ASC SEPARATOR ', ') 
         FROM medicine_brand m_b 
         JOIN medi_brand mb ON m_b.brand_id = mb.id 
         WHERE m_b.medicine_id = m.id) as brand_names,
        (SELECT GROUP_CONCAT(DISTINCT mb.id ORDER BY mb.name ASC) 
         FROM medicine_brand m_b 
         JOIN medi_brand mb ON m_b.brand_id = mb.id 
         WHERE m_b.medicine_id = m.id) as brand_ids,
        (SELECT COALESCE(NULLIF(mr.code, ''), mr.name) 
         FROM rep_item ri 
         JOIN medi_rep mr ON ri.rep_id = mr.id 
         WHERE ri.medi_id = m.id LIMIT 1) as first_rep_name,
        (SELECT COUNT(*) FROM rep_item ri WHERE ri.medi_id = m.id) as rep_count,
        (SELECT GROUP_CONCAT(DISTINCT ri.rep_id ORDER BY ri.rep_id ASC) 
         FROM rep_item ri 
         WHERE ri.medi_id = m.id) as rep_ids,
        IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) as total_qty,
        (SELECT s.cost FROM stock s WHERE s.medicine_id = m.id ORDER BY s.created_at DESC LIMIT 1) as latest_cost,
        (SELECT gi.retail_price FROM grn_items gi WHERE gi.medi_id = m.id ORDER BY gi.id DESC LIMIT 1) as latest_retail_price
    FROM medicine m
    WHERE m.id IN (
        SELECT id FROM (
            SELECT DISTINCT m.id
            FROM medicine m
            WHERE $whereClause
        ) AS sub
    )
    ORDER BY $orderClause, m.id ASC
    LIMIT $offset, $per_page
    ";

    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $brandIdsStr = $row['brand_ids'] ? $row['brand_ids'] : '';
            $brandIdsArr = $brandIdsStr !== '' ? array_map('intval', explode(',', $brandIdsStr)) : [];
            
            $repIdsStr = $row['rep_ids'] ? $row['rep_ids'] : '';
            $repIdsArr = $repIdsStr !== '' ? array_map('intval', explode(',', $repIdsStr)) : [];
            
            $response['data'][] = [
                'id' => (int)$row['id'],
                'name' => $row['name'],
                'category' => $row['category'],
                'brand_names' => $row['brand_names'],
                'brand_ids' => $brandIdsArr,
                'first_rep_name' => $row['first_rep_name'],
                'rep_count' => (int)$row['rep_count'],
                'rep_ids' => $repIdsArr,
                'total_qty' => (float)$row['total_qty'],
                'latest_cost' => (float)$row['latest_cost'],
                'latest_retail_price' => (float)($row['latest_retail_price'] ?? 0),
                'status' => (int)$row['status']
            ];
        }
    } else {
        throw new Exception($conn->error);
    }
} catch (Throwable $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
if (isset($conn) && $conn) {
    $conn->close();
}
?>
