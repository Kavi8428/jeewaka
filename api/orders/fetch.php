<?php 
// api/orders/fetch.php
require_once '../../connection.php';

header('Content-Type: application/json');

$month = isset($_GET['order_month']) ? trim($_GET['order_month']) : (isset($_GET['month']) ? trim($_GET['month']) : '');

// 1. Fetch all distinct order months
$months = [];
$monthSql = "SELECT DISTINCT order_month FROM order_forecast WHERE order_month IS NOT NULL AND order_month != '' ORDER BY order_month DESC";
$monthRes = $conn->query($monthSql);
if ($monthRes) {
    while ($m = $monthRes->fetch_assoc()) {
        $months[] = $m['order_month'];
    }
}

// 2. Fetch summary stats for all available months
$monthlySummaries = [];
$summarySql = "
    SELECT 
        order_month,
        COUNT(*) as total_items,
        SUM(order_qt) as total_order_qty,
        SUM(final_profit) as total_cost,
        MAX(created_at) as last_updated
    FROM order_forecast
    WHERE order_month IS NOT NULL AND order_month != ''
    GROUP BY order_month
    ORDER BY order_month DESC
";
$summaryRes = $conn->query($summarySql);
if ($summaryRes) {
    while ($row = $summaryRes->fetch_assoc()) {
        $monthlySummaries[] = [
            'order_month' => $row['order_month'],
            'total_items' => (int)$row['total_items'],
            'total_order_qty' => (float)$row['total_order_qty'],
            'total_cost' => (float)$row['total_cost'],
            'last_updated' => $row['last_updated']
        ];
    }
}

// If no month is selected, default to the most recent one if available
if (empty($month) && count($months) > 0) {
    $month = $months[0];
}

$data = [];
$stats = [
    'total_records' => 0,
    'total_order_qty' => 0,
    'total_cost' => 0,
    'selected_month' => $month
];

if (!empty($month)) {
    $safeMonth = $conn->real_escape_string($month);
    $sql = "
        SELECT 
            of.*,
            COALESCE(m.name, CONCAT('Item #', of.medicine_id)) as medicine_name,
            COALESCE(mr.name, CONCAT('Rep #', of.rep_id)) as rep_name
        FROM order_forecast of
        LEFT JOIN medicine m ON of.medicine_id = m.id
        LEFT JOIN medi_rep mr ON of.rep_id = mr.id
        WHERE of.order_month = '$safeMonth'
        ORDER BY of.id ASC
    ";
    
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data[] = [
                'id' => (int)$row['id'],
                'medicine_id' => (int)$row['medicine_id'],
                'medicine_name' => $row['medicine_name'],
                'rep_id' => (int)$row['rep_id'],
                'rep_name' => $row['rep_name'],
                'expire_date' => $row['expire_date'],
                'order_qt' => (float)$row['order_qt'],
                'pack_size' => (float)$row['pack_size'],
                'pack_qt' => (float)$row['pack_qt'],
                'total_item' => (float)$row['total_item'],
                'item_price' => (float)$row['item_price'],
                'pack_price' => (float)$row['pack_price'],
                'retail_price' => (float)$row['retail_price'],
                'sale_percentage' => (float)$row['sale_percentage'],
                'bill_bonus' => (float)$row['bill_bonus'],
                'bill_bonus_percent' => (float)$row['bill_bonus_percent'],
                'rep_bonus' => (float)$row['rep_bonus'],
                'rep_bonus_percent' => (float)$row['rep_bonus_percent'],
                'total_received_item' => (float)$row['total_received_item'],
                'cost_per_item' => (float)$row['cost_per_item'],
                'final_profit' => (float)$row['final_profit'],
                'order_month' => $row['order_month'],
                'created_at' => $row['created_at']
            ];
            
            $stats['total_records']++;
            $stats['total_order_qty'] += (float)$row['order_qt'];
            $stats['total_cost'] += (float)$row['final_profit'];
        }
    }
}

$conn->close();

echo json_encode([
    'success' => true,
    'months' => $months,
    'monthly_summaries' => $monthlySummaries,
    'selected_month' => $month,
    'stats' => $stats,
    'data' => $data
]);
?>
