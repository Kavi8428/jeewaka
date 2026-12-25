<?php
// api/reports/sales-report.php - Pharmacy Medicine Sales & Profit Report API
ob_start();

try {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    require_once '../../connection.php';
    require_once '../../dashboard/includes/access_control.php';

    // Clear any unintended whitespace or warnings emitted during includes
    if (ob_get_length()) {
        ob_clean();
    }

    header('Content-Type: application/json');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    if (!can_access('page:reports/medicine-sales')) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'error' => 'Access denied: You do not have permission to view the Medicine Sales Report.'
        ]);
        exit;
    }

    if (!isset($conn) || $conn->connect_error) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Database connection failed: ' . ($conn->connect_error ?? 'Connection object not found')
        ]);
        exit;
    }

    date_default_timezone_set('Asia/Colombo');

    // Read parameters safely ensuring string types
    $rawFrom = isset($_GET['from']) && is_string($_GET['from']) ? trim($_GET['from']) : '';
    $rawTo = isset($_GET['to']) && is_string($_GET['to']) ? trim($_GET['to']) : '';
    
    $from = !empty($rawFrom) ? $rawFrom : date('Y-m-01');
    $to = !empty($rawTo) ? $rawTo : date('Y-m-d');
    $showAll = isset($_GET['all']) && ($_GET['all'] === '1' || $_GET['all'] === 'true');

    // Validate date formats (YYYY-MM-DD)
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Invalid date format. Expected YYYY-MM-DD.'
        ]);
        exit;
    }

$fromEsc = $conn->real_escape_string($from);
$toEsc = $conn->real_escape_string($to);

$canViewRevenue = can_access('action:view_revenue');

// Build query
$sql = "
    SELECT 
        m.id AS medicine_id,
        m.name AS generic_name,
        IFNULL((
            SELECT GROUP_CONCAT(DISTINCT mb.name ORDER BY mb.name ASC SEPARATOR ', ')
            FROM medicine_brand m_b
            JOIN medi_brand mb ON m_b.brand_id = mb.id
            WHERE m_b.medicine_id = m.id
        ), '-') AS brand_name,
        mr.name AS rep_name,
        
        -- Latest GRN pricing & margins
        gi.price_per_item AS ws_price,
        gi.retail_price AS latest_retail_price,
        gi.sp AS bill_profit_percent,
        gi.profit AS final_profit_percent,
        gi.cost_per_item AS cost_per_item,
        
        -- Aggregated sales in date range
        IFNULL(sales.total_qty, 0) AS qty_sold,
        IFNULL(sales.total_discounted_sale, 0) AS total_discounted_sale
    FROM medicine m
    LEFT JOIN (
        SELECT gi1.*
        FROM grn_items gi1
        INNER JOIN (
            SELECT medi_id, MAX(id) AS max_id
            FROM grn_items
            GROUP BY medi_id
        ) gi_max ON gi1.id = gi_max.max_id
    ) gi ON gi.medi_id = m.id
    LEFT JOIN medi_rep mr ON mr.id = gi.medi_rep_id
    LEFT JOIN (
        SELECT 
            pd.medicine_id,
            SUM(pd.total_qt) AS total_qty,
            SUM(pd.discounted_price) AS total_discounted_sale
        FROM pharmacy_data pd
        JOIN pharmacy_session ps ON ps.id = pd.pharmacy_session_id
        WHERE DATE(ps.created_at) BETWEEN '$fromEsc' AND '$toEsc'
          AND (ps.print_status_id IS NULL OR ps.print_status_id != 2)
        GROUP BY pd.medicine_id
    ) sales ON sales.medicine_id = m.id
";

if (!$showAll) {
    $sql .= " WHERE sales.total_qty > 0 ";
} else {
    $sql .= " WHERE (m.status = 1 OR sales.total_qty > 0) ";
}

$sql .= " ORDER BY qty_sold DESC, total_discounted_sale DESC, m.name ASC";

$result = $conn->query($sql);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Query error: ' . $conn->error
    ]);
    $conn->close();
    exit;
}

$items = [];
$summary = [
    'unique_products_sold' => 0,
    'total_quantity_sold' => 0,
    'total_retail_sale' => 0.0,
    'total_discounted_sale' => 0.0,
    'total_discount_amount' => 0.0,
    'total_cost' => 0.0,
    'gross_profit' => 0.0,
    'net_profit' => 0.0,
    'profit_margin_percent' => 0.0
];

while ($row = $result->fetch_assoc()) {
    $qtySold = (float)$row['qty_sold'];
    $wsPrice = ($row['ws_price'] !== null ? (float)$row['ws_price'] : 0.0) / 2;
    $retailPrice = ($row['latest_retail_price'] !== null ? (float)$row['latest_retail_price'] : 0.0) / 2;
    $billProfitP = $row['bill_profit_percent'] !== null ? (float)$row['bill_profit_percent'] : 0.0;
    $finalProfitP = $row['final_profit_percent'] !== null ? (float)$row['final_profit_percent'] : 0.0;
    $costPI = ($row['cost_per_item'] !== null ? (float)$row['cost_per_item'] : 0.0) / 2;
    
    $discountedSale = ((float)$row['total_discounted_sale']) / 2;
    $grossSale = $qtySold * $retailPrice;
    
    // If discountedSale is 0 but we have sales with retailPrice
    if ($discountedSale <= 0 && $grossSale > 0) {
        $discountedSale = $grossSale;
    }
    
    $discountAmount = max(0.0, $grossSale - $discountedSale);
    $totalCost = $qtySold * $costPI;
    $grossProfit = $grossSale - $totalCost;
    $netProfit = $discountedSale - $totalCost;
    
    $itemMargin = $discountedSale > 0 ? ($netProfit / $discountedSale) * 100 : 0.0;

    $itemData = [
        'id' => (int)$row['medicine_id'],
        'medicine_id' => (int)$row['medicine_id'],
        'brand_name' => $row['brand_name'] ?: '-',
        'generic_name' => $row['generic_name'] ?: 'Unknown Generic',
        'medi_rep' => $row['rep_name'] ?: '-',
        'ws_price' => $canViewRevenue ? $wsPrice : null,
        'retail_price' => $canViewRevenue ? $retailPrice : null,
        'bill_profit_percent' => $canViewRevenue ? $billProfitP : null,
        'final_profit_percent' => $canViewRevenue ? $finalProfitP : null,
        'cost_per_item' => $canViewRevenue ? $costPI : null,
        'qty_sold' => $qtySold,
        'total_retail_sale' => $canViewRevenue ? $grossSale : null,
        'total_discounted_sale' => $canViewRevenue ? $discountedSale : null,
        'discount_amount' => $canViewRevenue ? $discountAmount : null,
        'total_cost' => $canViewRevenue ? $totalCost : null,
        'gross_profit' => $canViewRevenue ? $grossProfit : null,
        'net_profit' => $canViewRevenue ? $netProfit : null,
        'margin_percent' => $canViewRevenue ? $itemMargin : null
    ];

    $items[] = $itemData;

    if ($qtySold > 0) {
        $summary['unique_products_sold']++;
        $summary['total_quantity_sold'] += $qtySold;
        if ($canViewRevenue) {
            $summary['total_retail_sale'] += $grossSale;
            $summary['total_discounted_sale'] += $discountedSale;
            $summary['total_discount_amount'] += $discountAmount;
            $summary['total_cost'] += $totalCost;
            $summary['gross_profit'] += $grossProfit;
            $summary['net_profit'] += $netProfit;
        }
    }
}

if ($canViewRevenue && $summary['total_discounted_sale'] > 0) {
    $summary['profit_margin_percent'] = ($summary['net_profit'] / $summary['total_discounted_sale']) * 100;
} else if (!$canViewRevenue) {
    $summary['total_retail_sale'] = null;
    $summary['total_discounted_sale'] = null;
    $summary['total_discount_amount'] = null;
    $summary['total_cost'] = null;
    $summary['gross_profit'] = null;
    $summary['net_profit'] = null;
    $summary['profit_margin_percent'] = null;
}

if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}

echo json_encode([
    'success' => true,
    'can_view_revenue' => $canViewRevenue,
    'meta' => [
        'from' => $from,
        'to' => $to,
        'show_all' => $showAll,
        'generated_at' => date('Y-m-d H:i:s'),
        'count' => count($items)
    ],
    'summary' => $summary,
    'data' => $items
]);
} catch (Throwable $e) {
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}

