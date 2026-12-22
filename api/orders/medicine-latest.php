<?php
// api/orders/medicine-latest.php
require_once '../../connection.php';

header('Content-Type: application/json');

$sql = "
    SELECT 
        m.id as medicine_id,
        CONCAT(m.name, '-', GROUP_CONCAT(DISTINCT mb.name ORDER BY mb.name ASC SEPARATOR ', ')) as medicine_name,
        m.description,
        
        -- Latest GRN info
        gi.id as grn_item_id,
        gi.medi_rep_id,
        mr.name as rep_name,
        gi.expire_date,
        gi.pack_size,
        gi.pack_qt,
        gi.total_items,
        gi.price_per_item,
        gi.price_per_pack,
        gi.retail_price,
        gi.sp as sale_percentage,
        gi.bill_bonus,
        gi.bill_bonus_percent,
        gi.mr_bonus,
        gi.mr_bonus_percent,
        gi.total_received_item,
        gi.cost_per_item,
        gi.profit
    FROM medicine m
    INNER JOIN medicine_brand m_b ON m.id = m_b.medicine_id
    INNER JOIN medi_brand mb ON m_b.brand_id = mb.id
    LEFT JOIN (
        SELECT gi1.*
        FROM grn_items gi1
        INNER JOIN (
            SELECT medi_id, MAX(id) as max_id
            FROM grn_items
            GROUP BY medi_id
        ) gi_max ON gi1.id = gi_max.max_id
    ) gi ON m.id = gi.medi_id
    LEFT JOIN medi_rep mr ON gi.medi_rep_id = mr.id
    WHERE m.status = 1
    GROUP BY m.id
    ORDER BY m.name ASC
";

$result = $conn->query($sql);
$data = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $data[] = [
            'id' => (int)$row['medicine_id'],
            'name' => $row['medicine_name'],
            'rep_id' => $row['medi_rep_id'] ? (int)$row['medi_rep_id'] : 1,
            'rep_name' => $row['rep_name'] ? $row['rep_name'] : 'N/A',
            'expire_date' => $row['expire_date'] ? $row['expire_date'] : '',
            'pack_size' => $row['pack_size'] !== null ? (float)$row['pack_size'] : 1,
            'pack_qt' => $row['pack_qt'] !== null ? (float)$row['pack_qt'] : 1,
            'total_items' => $row['total_items'] !== null ? (float)$row['total_items'] : 1,
            'price_per_item' => $row['price_per_item'] !== null ? (float)$row['price_per_item'] : 0,
            'price_per_pack' => $row['price_per_pack'] !== null ? (float)$row['price_per_pack'] : 0,
            'retail_price' => $row['retail_price'] !== null ? (float)$row['retail_price'] : 0,
            'sale_percentage' => $row['sale_percentage'] !== null ? (float)$row['sale_percentage'] : 0,
            'bill_bonus' => $row['bill_bonus'] !== null ? (float)$row['bill_bonus'] : 0,
            'bill_bonus_percent' => $row['bill_bonus_percent'] !== null ? (float)$row['bill_bonus_percent'] : 0,
            'mr_bonus' => $row['mr_bonus'] !== null ? (float)$row['mr_bonus'] : 0,
            'mr_bonus_percent' => $row['mr_bonus_percent'] !== null ? (float)$row['mr_bonus_percent'] : 0,
            'total_received_item' => $row['total_received_item'] !== null ? (float)$row['total_received_item'] : 0,
            'cost_per_item' => $row['cost_per_item'] !== null ? (float)$row['cost_per_item'] : 0,
            'profit' => $row['profit'] !== null ? (float)$row['profit'] : 0
        ];
    }
}

$conn->close();

echo json_encode([
    'success' => true,
    'data' => $data
]);
?>
