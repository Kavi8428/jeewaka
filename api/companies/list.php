<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../../connection.php';

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$isAll = (isset($_GET['export']) && ($_GET['export'] == '1' || $_GET['export'] === 'true')) || 
         (isset($_GET['per_page']) && ($_GET['per_page'] === 'all' || (int)$_GET['per_page'] >= 1000));
$per_page = (isset($_GET['per_page']) && $_GET['per_page'] !== 'all') ? max(1, (int)$_GET['per_page']) : 25;
$offset = max(0, ($page - 1) * $per_page);

$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';
$dir = isset($_GET['dir']) && strtolower($_GET['dir']) === 'desc' ? 'DESC' : 'ASC';

$validSorts = ['name', 'code', 'rep_count', 'grn_count', 'updated_at'];
if (!in_array($sort, $validSorts)) {
    $sort = 'name';
}

$where = ["1=1"];
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : '1';
if ($statusFilter !== '1') {
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    require_once '../../dashboard/includes/access_control.php';
    if (!can_access('action:status_companies')) {
        $statusFilter = '1';
    }
}
if ($statusFilter === '1') {
    $where[] = "c.status = 1";
} elseif ($statusFilter === '0') {
    $where[] = "c.status = 0";
}

if ($search !== '') {
    $where[] = "(c.name LIKE '%$search%' OR c.code LIKE '%$search%' OR c.tel LIKE '%$search%' OR c.description LIKE '%$search%')";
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
    $countSql = "SELECT COUNT(DISTINCT c.id) as total FROM company c WHERE $whereClause";
    $countRes = $conn->query($countSql);
    if ($countRes && $row = $countRes->fetch_assoc()) {
        $response['total'] = (int)$row['total'];
    }
    $response['total_pages'] = $isAll ? 1 : ceil($response['total'] / $per_page);

    // Fetch data
    $orderClause = $sort === 'name' ? "c.name $dir" : 
                  ($sort === 'code' ? "c.code $dir" : 
                  ($sort === 'updated_at' ? "c.updated_at $dir" : "$sort $dir"));

    $limitClause = $isAll ? "" : "LIMIT $offset, $per_page";

    $sql = "
    SELECT 
        c.id, 
        c.code,
        c.name, 
        c.status,
        c.description, 
        c.tel,
        c.updated_at,
        (SELECT COUNT(DISTINCT mr.id) FROM medi_rep mr WHERE mr.company_id = c.id) as rep_count,
        (SELECT COUNT(DISTINCT g.id) FROM grn g WHERE g.company_id = c.id) as grn_count,
        (SELECT GROUP_CONCAT(mr.name SEPARATOR ', ') FROM medi_rep mr WHERE mr.company_id = c.id) as rep_names
    FROM company c
    WHERE $whereClause
    ORDER BY $orderClause, c.id ASC
    $limitClause
    ";

    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $response['data'][] = [
                'id' => (int)$row['id'],
                'code' => $row['code'],
                'name' => $row['name'],
                'status' => isset($row['status']) ? (int)$row['status'] : 1,
                'description' => $row['description'],
                'tel' => $row['tel'],
                'updated_at' => $row['updated_at'],
                'rep_count' => (int)$row['rep_count'],
                'grn_count' => (int)$row['grn_count'],
                'rep_names' => $row['rep_names'] ? $row['rep_names'] : ''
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
