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
$per_page = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 25;
$offset = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';
$sponsor_status = isset($_GET['sponsor_status']) ? trim($_GET['sponsor_status']) : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';
$dir = isset($_GET['dir']) && strtolower($_GET['dir']) === 'desc' ? 'DESC' : 'ASC';

$validSorts = ['name', 'code', 'company_name', 'medicine_count', 'total_sponsor_value', 'updated_at'];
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
    if (!can_access('action:status_medical_reps')) {
        $statusFilter = '1';
    }
}
if ($statusFilter === '1') {
    $where[] = "mr.status = 1";
} elseif ($statusFilter === '0') {
    $where[] = "mr.status = 0";
}

if ($search !== '') {
    $where[] = "(mr.name LIKE '%$search%' OR mr.code LIKE '%$search%' OR mr.tel LIKE '%$search%' OR mr.description LIKE '%$search%')";
}

if ($sponsor_status === 'pending') {
    $where[] = "EXISTS (SELECT 1 FROM medi_rep_sponsor s WHERE s.rep_id = mr.id AND s.status = 0)";
} else if ($sponsor_status === 'received') {
    $where[] = "EXISTS (SELECT 1 FROM medi_rep_sponsor s WHERE s.rep_id = mr.id AND s.status = 1) AND NOT EXISTS (SELECT 1 FROM medi_rep_sponsor s WHERE s.rep_id = mr.id AND s.status = 0)";
} else if ($sponsor_status === 'none') {
    $where[] = "NOT EXISTS (SELECT 1 FROM medi_rep_sponsor s WHERE s.rep_id = mr.id)";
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
    $countSql = "SELECT COUNT(DISTINCT mr.id) as total FROM medi_rep mr WHERE $whereClause";
    $countRes = $conn->query($countSql);
    if ($countRes && $row = $countRes->fetch_assoc()) {
        $response['total'] = (int)$row['total'];
    }
    $response['total_pages'] = ceil($response['total'] / $per_page);

    // Fetch data
    $orderClause = $sort === 'name' ? "mr.name $dir" : 
                  ($sort === 'code' ? "mr.code $dir" : 
                  ($sort === 'company_name' ? "company_name $dir" : 
                  ($sort === 'updated_at' ? "mr.updated_at $dir" : "$sort $dir")));

    $sql = "
    SELECT 
        mr.id, 
        mr.code,
        mr.name, 
        mr.status,
        mr.description, 
        mr.tel,
        mr.updated_at,
        mr.company_id,
        c.name as company_name,
        COALESCE(med_stats.medicine_count, 0) as medicine_count,
        COALESCE(sp_stats.total_sponsor_value, 0) as total_sponsor_value,
        COALESCE(sp_stats.pending_sponsor_count, 0) as pending_sponsor_count,
        sp_stats.next_due_date
    FROM medi_rep mr
    LEFT JOIN company c ON mr.company_id = c.id
    LEFT JOIN (
        SELECT rep_id, COUNT(id) as medicine_count
        FROM rep_item
        GROUP BY rep_id
    ) med_stats ON mr.id = med_stats.rep_id
    LEFT JOIN (
        SELECT 
            rep_id, 
            SUM(value) as total_sponsor_value,
            SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as pending_sponsor_count,
            MIN(CASE WHEN status = 0 AND due_date >= CURDATE() THEN due_date ELSE NULL END) as next_due_date
        FROM medi_rep_sponsor
        GROUP BY rep_id
    ) sp_stats ON mr.id = sp_stats.rep_id
    WHERE $whereClause
    ORDER BY $orderClause, mr.id ASC
    LIMIT $offset, $per_page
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
                'company_id' => (int)$row['company_id'],
                'company_name' => $row['company_name'] ? $row['company_name'] : 'N/A',
                'medicine_count' => (int)$row['medicine_count'],
                'total_sponsor_value' => (float)$row['total_sponsor_value'],
                'pending_sponsor_count' => (int)$row['pending_sponsor_count'],
                'next_due_date' => $row['next_due_date']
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
