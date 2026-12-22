<?php
require_once __DIR__ . '/../../connection.php';
header('Content-Type: application/json');

// Fetch detailed pharmacy records for reports
$date = isset($_GET['date']) && !empty($_GET['date']) ? $_GET['date'] : null;

$whereClause = "";
if ($date) {
    $escapedDate = $conn->real_escape_string($date);
    $whereClause = "WHERE DATE(COALESCE(pd.created_at, ps.created_at)) = '$escapedDate'";
}

$sql = "SELECT 
    ps.medical_session_id AS serial,
    COALESCE(
        (SELECT b2.name 
         FROM medicine_brand mb2 
         JOIN medi_brand b2 ON b2.id = mb2.brand_id 
         WHERE mb2.medicine_id = m.id 
         ORDER BY mb2.id ASC LIMIT 1),
        'GENERAL'
    ) AS brand_name,
    COALESCE(m.name, 'General Prescription Item') AS medicine_name,
    CASE 
        WHEN (SELECT b2.name FROM medicine_brand mb2 JOIN medi_brand b2 ON b2.id = mb2.brand_id WHERE mb2.medicine_id = m.id ORDER BY mb2.id ASC LIMIT 1) IS NOT NULL AND m.name IS NOT NULL 
            THEN CONCAT((SELECT b2.name FROM medicine_brand mb2 JOIN medi_brand b2 ON b2.id = mb2.brand_id WHERE mb2.medicine_id = m.id ORDER BY mb2.id ASC LIMIT 1), ' - ', m.name)
        WHEN m.name IS NOT NULL AND m.id != 1 THEN m.name
        ELSE 'General Prescription Item'
    END AS itemCode,
    pd.total_qt AS qty,
    pd.discounted_price AS dprice,
    CASE 
        WHEN ps.print_status_id = 1 THEN 'PAYMENT'
        WHEN ps.print_status_id = 2 THEN 'QUOTATION'
        ELSE 'SALE PRINT'
    END AS status,
    COALESCE(pd.created_at, ps.created_at) AS created_at
FROM pharmacy_data pd
JOIN pharmacy_session ps ON ps.id = pd.pharmacy_session_id
LEFT JOIN medicine m ON m.id = pd.medicine_id AND m.id != 1
$whereClause
ORDER BY pd.created_at DESC, pd.id DESC";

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


