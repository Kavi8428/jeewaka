<?php
require_once __DIR__ . '/../../connection.php';
header('Content-Type: application/json');

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

// Fetch medicines from catalog with aggregated stock quantity and latest retail selling price
$sql = "SELECT 
    m.id AS medicine_id,
    COALESCE(
        (SELECT mb_link.brand_id FROM medicine_brand mb_link 
         WHERE mb_link.medicine_id = m.id LIMIT 1), 
        0
    ) AS brand_id,
    COALESCE(
        (SELECT mb_b.name FROM medicine_brand mb_link 
         JOIN medi_brand mb_b ON mb_link.brand_id = mb_b.id 
         WHERE mb_link.medicine_id = m.id LIMIT 1), 
        'GENERAL'
    ) AS mediName,
    m.name AS name,
    IFNULL(
        (SELECT gi.retail_price FROM grn_items gi WHERE gi.medi_id = m.id ORDER BY gi.id DESC LIMIT 1), 
        IFNULL((SELECT s.cost FROM stock s WHERE s.medicine_id = m.id ORDER BY s.created_at DESC LIMIT 1), 0)
    ) AS cost,
    IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) AS qt
FROM medicine m
WHERE m.status = 1
ORDER BY m.name ASC";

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
