<?php
include '../../connection.php';
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
header('Content-Type: application/json');

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 20;
$offset = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$gender = isset($_GET['gender']) ? trim($_GET['gender']) : 'all';
$date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : '';
$dob_from = isset($_GET['dob_from']) ? trim($_GET['dob_from']) : '';
$dob_to = isset($_GET['dob_to']) ? trim($_GET['dob_to']) : '';
$dob = isset($_GET['dob']) ? trim($_GET['dob']) : '';
$has_visits = isset($_GET['has_visits']) ? trim($_GET['has_visits']) : 'all';
$sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'id';
$dir = isset($_GET['dir']) && strtolower(trim($_GET['dir'])) === 'desc' ? 'DESC' : 'ASC';

$allowed_sorts = ['id', 'name', 'dob', 'gender', 'tel', 'loyalty_card_number', 'created_at', 'visit_count'];
if (!in_array($sort, $allowed_sorts)) {
    $sort = 'id';
}

$userRole = $_SESSION['role_name'] ?? $_SESSION['user_level'] ?? $_SESSION['role'] ?? '';
$isAdmin = (strtolower($userRole) === 'admin');
$status = isset($_GET['status']) ? trim($_GET['status']) : '1';
if ($status !== '1') {
    require_once '../../dashboard/includes/access_control.php';
    if (!$isAdmin && !can_access('action:status_patients')) {
        $status = '1';
    }
}
if ($status === '0') {
    $where = ["p.status = 0"];
} elseif ($status === 'all') {
    $where = ["1=1"];
} else {
    $where = ["p.status = 1"];
}
$params = [];
$types = "";

if ($search !== '') {
    $where[] = "(p.name LIKE ? OR p.tel LIKE ? OR p.loyalty_card_number LIKE ? OR p.dob LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ssss";
}

if ($gender === '0' || $gender === '1') {
    $where[] = "p.gender = ?";
    $params[] = (int)$gender;
    $types .= "i";
}

if ($date_from !== '') {
    $where[] = "DATE(p.created_at) >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if ($date_to !== '') {
    $where[] = "DATE(p.created_at) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

if ($dob_from !== '') {
    $where[] = "p.dob >= ?";
    $params[] = $dob_from;
    $types .= "s";
}

if ($dob_to !== '') {
    $where[] = "p.dob <= ?";
    $params[] = $dob_to;
    $types .= "s";
}

if ($dob !== '') {
    $where[] = "p.dob LIKE ?";
    $params[] = "%$dob%";
    $types .= "s";
}

if ($has_visits === 'yes') {
    $where[] = "(SELECT COUNT(id) FROM medical_session ms WHERE ms.patient_id = p.id) > 0";
} elseif ($has_visits === 'no') {
    $where[] = "(SELECT COUNT(id) FROM medical_session ms WHERE ms.patient_id = p.id) = 0";
}

$where_clause = implode(" AND ", $where);

// Count total
$count_query = "SELECT COUNT(*) as total FROM patient p WHERE $where_clause";
$stmt_count = $conn->prepare($count_query);
if ($types !== "") {
    $stmt_count->bind_param($types, ...$params);
}
$stmt_count->execute();
$res_count = $stmt_count->get_result();
$total = $res_count->fetch_assoc()['total'];
$stmt_count->close();

// Main query
$query = "
    SELECT 
        p.id, 
        p.name, 
        p.dob, 
        p.gender, 
        p.tel, 
        p.loyalty_card_number, 
        p.status,
        p.created_at,
        (SELECT COUNT(ms.id) FROM medical_session ms WHERE ms.patient_id = p.id) as visit_count,
        (SELECT MAX(ms.created_at) FROM medical_session ms WHERE ms.patient_id = p.id) as last_visit,
        (
            SELECT IFNULL(SUM(c.remain), 0) - IFNULL(SUM(c.not_paid_value), 0)
            FROM medical_session ms
            JOIN cashier c ON ms.id = c.medical_session_id
            WHERE ms.patient_id = p.id
        ) as net_outstanding,
        (
            SELECT GROUP_CONCAT(a.name SEPARATOR ', ')
            FROM patient_allergy pa
            JOIN allergy a ON pa.allergy_id = a.id
            WHERE pa.patient_id = p.id
        ) as allergies
    FROM patient p
    WHERE $where_clause
    ORDER BY $sort $dir" . ($sort === 'created_at' ? ", p.id $dir" : "") . "
    LIMIT ?, ?
";

$stmt = $conn->prepare($query);
$limit_types = $types . "ii";
$limit_params = array_merge($params, [$offset, $per_page]);
$stmt->bind_param($limit_types, ...$limit_params);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

$stmt->close();
$conn->close();

echo json_encode([
    "success" => true,
    "total" => (int)$total,
    "page" => $page,
    "per_page" => $per_page,
    "data" => $data
]);
?>
