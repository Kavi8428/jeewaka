<?php
// api/grn/fetch-products.php
require_once '../../connection.php';

header('Content-Type: application/json');

$grnId = isset($_GET['grn_id']) ? (int)$_GET['grn_id'] : 0;

if ($grnId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid GRN ID']);
    exit;
}

$sql = "
    SELECT 
        gi.*,
        m.name as medi_name,
        mr.name as medi_rep_code,
        COALESCE((SELECT SUM(l.received_packs) FROM grn_mr_bonus_log l WHERE l.grn_item_id = gi.id), 0) as mr_bonus_received
    FROM grn_items gi
    LEFT JOIN medicine m ON gi.medi_id = m.id
    LEFT JOIN medi_rep mr ON gi.medi_rep_id = mr.id
    WHERE gi.grn_id = $grnId
";

$result = $conn->query($sql);
$data = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
}

$grnSql = "SELECT * FROM grn WHERE id = $grnId LIMIT 1";
$grnRes = $conn->query($grnSql);
$grnData = ($grnRes && $grnRes->num_rows > 0) ? $grnRes->fetch_assoc() : null;

echo json_encode([
    'success' => true,
    'grn' => $grnData,
    'data' => $data
]);
$conn->close();
