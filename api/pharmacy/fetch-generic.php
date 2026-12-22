<?php
require_once __DIR__ . '/../../connection.php';
header('Content-Type: application/json');

// Fetch summary pharmacy session data for reports
$date = isset($_GET['date']) && !empty($_GET['date']) ? $_GET['date'] : null;

$whereClause = "";
if ($date) {
    $escapedDate = $conn->real_escape_string($date);
    $whereClause = "WHERE DATE(COALESCE(pd.created_at, ps.created_at)) = '$escapedDate'";
}

$sql = "SELECT 
    ps.medical_session_id AS serial,
    SUM(pd.discounted_price) AS total,
    CASE 
        WHEN ps.print_status_id = 1 THEN 'PAYMENT'
        WHEN ps.print_status_id = 2 THEN 'QUOTATION'
        ELSE 'SALE PRINT'
    END AS status,
    COALESCE(p.name, 'N/A') AS name,
    COALESCE(TIMESTAMPDIFF(YEAR, p.dob, CURDATE()), 0) AS age,
    COALESCE(u.name, 'N/A') AS nurse,
    COALESCE(pd.created_at, ps.created_at) AS created_at
FROM pharmacy_session ps
JOIN pharmacy_data pd ON pd.pharmacy_session_id = ps.id
LEFT JOIN medical_session ms ON ms.id = ps.medical_session_id
LEFT JOIN patient p ON p.id = ms.patient_id
LEFT JOIN user u ON u.id = ps.pharmacy_nurse_id
$whereClause
GROUP BY ps.id
ORDER BY ps.created_at DESC";

$result = $conn->query($sql);

$data = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
}

echo json_encode($data);
$conn->close();
?>

