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
$isExport = (isset($_GET['export']) && ($_GET['export'] == '1' || $_GET['export'] === 'true')) || (isset($_GET['per_page']) && $_GET['per_page'] === 'all');
$per_page = (isset($_GET['per_page']) && $_GET['per_page'] !== 'all') ? max(1, (int)$_GET['per_page']) : 25;
$offset = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';
$stock_status = isset($_GET['stock_status']) ? $_GET['stock_status'] : 'all'; // all, in_stock, low_stock, out_stock
$expiry_filter = isset($_GET['expiry_filter']) ? $_GET['expiry_filter'] : 'all'; // all, expired, expiring_30, expiring_60, expiring_90
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';
$dir = isset($_GET['dir']) && strtolower($_GET['dir']) === 'desc' ? 'DESC' : 'ASC';

$validSorts = ['name', 'brand_names', 'category', 'total_qty', 'retail_price', 'latest_cost', 'sale_stock_value', 'cost_stock_value', 'wholesale_stock_value', 'pack_size', 'nearest_expiry'];
if (!in_array($sort, $validSorts)) {
    $sort = 'name';
}

$where = ["m.status = 1"];

if ($search !== '') {
    $where[] = "(
        m.name LIKE '%$search%' OR 
        m.description LIKE '%$search%' OR 
        EXISTS (SELECT 1 FROM medicine_brand mb_s JOIN medi_brand b_s ON mb_s.brand_id = b_s.id WHERE mb_s.medicine_id = m.id AND b_s.name LIKE '%$search%') OR
        EXISTS (SELECT 1 FROM rep_item ri_s JOIN medi_rep mr_s ON ri_s.rep_id = mr_s.id WHERE ri_s.medi_id = m.id AND mr_s.name LIKE '%$search%')
    )";
}

// Stock status filter (0 < qty < 10 is low_stock)
if ($stock_status === 'in_stock') {
    $where[] = "IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) > 0";
} elseif ($stock_status === 'low_3') {
    $where[] = "IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) > 0 AND IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) < 3";
} elseif ($stock_status === 'low_5') {
    $where[] = "IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) > 0 AND IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) < 5";
} elseif ($stock_status === 'low_stock') {
    $where[] = "IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) > 0 AND IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) < 10";
} elseif ($stock_status === 'low_100') {
    $where[] = "IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) > 0 AND IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) < 100";
} elseif ($stock_status === 'low_300') {
    $where[] = "IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) > 0 AND IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) < 300";
} elseif ($stock_status === 'low_500') {
    $where[] = "IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) > 0 AND IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) < 500";
} elseif ($stock_status === 'out_stock') {
    $where[] = "IFNULL((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) = 0";
}

// Expiry filter
if ($expiry_filter === 'expired') {
    $where[] = "EXISTS (SELECT 1 FROM stock s WHERE s.medicine_id = m.id AND s.expire_date IS NOT NULL AND s.expire_date > '1970-01-01' AND s.expire_date < CURDATE() AND s.quantity > 0)";
} elseif ($expiry_filter === 'expiring_30') {
    $where[] = "EXISTS (SELECT 1 FROM stock s WHERE s.medicine_id = m.id AND s.expire_date IS NOT NULL AND s.expire_date >= CURDATE() AND s.expire_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND s.quantity > 0)";
} elseif ($expiry_filter === 'expiring_60') {
    $where[] = "EXISTS (SELECT 1 FROM stock s WHERE s.medicine_id = m.id AND s.expire_date IS NOT NULL AND s.expire_date >= CURDATE() AND s.expire_date <= DATE_ADD(CURDATE(), INTERVAL 60 DAY) AND s.quantity > 0)";
} elseif ($expiry_filter === 'expiring_90') {
    $where[] = "EXISTS (SELECT 1 FROM stock s WHERE s.medicine_id = m.id AND s.expire_date IS NOT NULL AND s.expire_date >= CURDATE() AND s.expire_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY) AND s.quantity > 0)";
}

$whereClause = implode(' AND ', $where);

$response = [
    'success' => true,
    'data' => [],
    'total' => 0,
    'page' => $page,
    'per_page' => $per_page,
    'total_pages' => 0,
    'kpis' => [
        'total_medicines' => 0,
        'low_stock_count' => 0,
        'total_sale_stock_value' => 0,
        'total_cost_stock_value' => 0,
        'total_wholesale_stock_value' => 0
    ]
];

try {
    // 1. Calculate KPIs across matching active medicines strictly from latest GRN (MAX(id))
    $latestGrnJoin = "
        LEFT JOIN (
            SELECT gi1.*
            FROM grn_items gi1
            INNER JOIN (
                SELECT medi_id, MAX(id) AS max_id
                FROM grn_items
                GROUP BY medi_id
            ) gi_max ON gi1.id = gi_max.max_id
        ) gi_lat ON gi_lat.medi_id = m.id
        LEFT JOIN (
            SELECT medicine_id, SUM(quantity) AS total_qty
            FROM stock
            GROUP BY medicine_id
        ) st ON st.medicine_id = m.id
    ";

    $kpiSql = "
        SELECT 
            COUNT(DISTINCT m.id) AS total_medicines,
            SUM(CASE WHEN IFNULL(st.total_qty, 0) > 0 AND IFNULL(st.total_qty, 0) < 10 THEN 1 ELSE 0 END) AS low_stock_count,
            IFNULL(SUM(GREATEST(IFNULL(st.total_qty, 0), 0) * IFNULL(gi_lat.retail_price, 0)), 0) AS total_sale_stock_value,
            IFNULL(SUM(GREATEST(IFNULL(st.total_qty, 0), 0) * IFNULL(NULLIF(gi_lat.cost_per_item, 0), IFNULL(gi_lat.price_per_item, 0))), 0) AS total_cost_stock_value,
            IFNULL(SUM(GREATEST(IFNULL(st.total_qty, 0), 0) * IFNULL(gi_lat.price_per_item, 0)), 0) AS total_wholesale_stock_value
        FROM medicine m
        $latestGrnJoin
        WHERE $whereClause
    ";
    $kpiRes = $conn->query($kpiSql);
    if ($kpiRes && $kpiRow = $kpiRes->fetch_assoc()) {
        $response['kpis']['total_medicines'] = (int)$kpiRow['total_medicines'];
        $response['kpis']['low_stock_count'] = (int)$kpiRow['low_stock_count'];
        $response['kpis']['total_sale_stock_value'] = (float)$kpiRow['total_sale_stock_value'];
        $response['kpis']['total_cost_stock_value'] = (float)$kpiRow['total_cost_stock_value'];
        $response['kpis']['total_wholesale_stock_value'] = (float)$kpiRow['total_wholesale_stock_value'];
    }

    // 2. Count Total Filtered Records
    $countSql = "SELECT COUNT(DISTINCT m.id) as total FROM medicine m WHERE $whereClause";
    $countRes = $conn->query($countSql);
    if ($countRes && $row = $countRes->fetch_assoc()) {
        $response['total'] = (int)$row['total'];
    }
    $response['total_pages'] = ceil($response['total'] / $per_page);

    // 3. Construct Order Clause
    $orderMapping = [
        'name' => 'm.name',
        'category' => 'm.description',
        'brand_names' => 'brand_names',
        'total_qty' => 'total_qty',
        'retail_price' => 'latest_retail_price',
        'latest_cost' => 'latest_cost',
        'sale_stock_value' => 'sale_stock_value',
        'cost_stock_value' => 'cost_stock_value',
        'wholesale_stock_value' => 'wholesale_stock_value',
        'pack_size' => 'latest_pack_size',
        'nearest_expiry' => 'latest_expiry'
    ];
    $orderBy = isset($orderMapping[$sort]) ? $orderMapping[$sort] : 'm.name';
    $orderClause = "$orderBy $dir";

    $limitClause = $isExport ? "" : "LIMIT $offset, $per_page";

    // 4. Fetch Medicine Stock Data (strictly using latest GRN prices)
    $sql = "
    SELECT 
        m.id, 
        m.name, 
        m.description as category, 
        m.status,
        (SELECT GROUP_CONCAT(DISTINCT mb.name ORDER BY mb.name ASC SEPARATOR ', ') 
         FROM medicine_brand m_b 
         JOIN medi_brand mb ON m_b.brand_id = mb.id 
         WHERE m_b.medicine_id = m.id) as brand_names,
        (SELECT COALESCE(NULLIF(mr.code, ''), mr.name) 
         FROM rep_item ri 
         JOIN medi_rep mr ON ri.rep_id = mr.id 
         WHERE ri.medi_id = m.id LIMIT 1) as rep_name,
        IFNULL(st.total_qty, 0) as total_qty,
        IFNULL(NULLIF(gi_lat.cost_per_item, 0), IFNULL(gi_lat.price_per_item, 0)) as latest_cost,
        IFNULL(gi_lat.price_per_item, 0) as latest_wholesale,
        IFNULL(gi_lat.retail_price, 0) as latest_retail_price,
        IFNULL(gi_lat.pack_size, 1) as latest_pack_size,
        IFNULL(gi_lat.profit, 0) as latest_profit,
        (GREATEST(IFNULL(st.total_qty, 0), 0) * IFNULL(gi_lat.retail_price, 0)) as sale_stock_value,
        (GREATEST(IFNULL(st.total_qty, 0), 0) * IFNULL(NULLIF(gi_lat.cost_per_item, 0), IFNULL(gi_lat.price_per_item, 0))) as cost_stock_value,
        (GREATEST(IFNULL(st.total_qty, 0), 0) * IFNULL(gi_lat.price_per_item, 0)) as wholesale_stock_value,
        CASE
            WHEN gi_lat.expire_date IS NOT NULL AND gi_lat.expire_date > '1970-01-01' AND gi_lat.expire_date < '2099-01-01' THEN gi_lat.expire_date
            ELSE (
                SELECT s_lat.expire_date
                FROM stock s_lat
                WHERE s_lat.medicine_id = m.id
                  AND s_lat.expire_date IS NOT NULL
                  AND s_lat.expire_date > '1970-01-01'
                  AND s_lat.expire_date < '2099-01-01'
                ORDER BY s_lat.id DESC
                LIMIT 1
            )
        END as latest_expiry,
        COALESCE(
            (SELECT MIN(s.expire_date) FROM stock s WHERE s.medicine_id = m.id AND s.quantity > 0 AND s.expire_date IS NOT NULL AND s.expire_date > '1970-01-01' AND s.expire_date < '2099-01-01'),
            CASE WHEN gi_lat.expire_date IS NOT NULL AND gi_lat.expire_date > '1970-01-01' AND gi_lat.expire_date < '2099-01-01' THEN gi_lat.expire_date ELSE NULL END
        ) as nearest_expiry
    FROM medicine m
    $latestGrnJoin
    WHERE $whereClause
    ORDER BY $orderClause, m.id ASC
    $limitClause
    ";

    $res = $conn->query($sql);
    if ($res) {
        $medicineIds = [];
        $medicineList = [];

        while ($row = $res->fetch_assoc()) {
            $medId = (int)$row['id'];
            $medicineIds[] = $medId;

            $totalQty = (float)$row['total_qty'];
            $latestCost = (float)($row['latest_cost'] ?? 0);
            $latestWholesale = (float)($row['latest_wholesale'] ?? 0);
            $latestRetail = (float)($row['latest_retail_price'] ?? 0);
            $latestPackSize = (float)($row['latest_pack_size'] ?? 1);
            $latestProfit = (float)($row['latest_profit'] ?? 0);
            $saleStockValue = (float)($row['sale_stock_value'] ?? 0);
            $costStockValue = (float)($row['cost_stock_value'] ?? 0);
            $wholesaleStockValue = (float)($row['wholesale_stock_value'] ?? 0);

            // Determine stock status
            if ($totalQty <= 0) {
                $statusSlug = 'out_of_stock';
                $statusLabel = 'Out of Stock';
            } elseif ($totalQty < 10) {
                $statusSlug = 'low_stock';
                $statusLabel = 'Low Stock';
            } else {
                $statusSlug = 'in_stock';
                $statusLabel = 'In Stock';
            }

            // Determine expiry status (nearest active batch + latest GRN batch)
            $nearestExpiry = $row['nearest_expiry'];
            $latestExpiry = $row['latest_expiry'] ?: $nearestExpiry;
            $expiryStatus = 'none';
            $daysToExpiry = null;
            if ($nearestExpiry) {
                $today = new DateTime();
                $expDate = new DateTime($nearestExpiry);
                $diff = $today->diff($expDate);
                $daysToExpiry = (int)$diff->format("%r%a");

                if ($daysToExpiry < 0) {
                    $expiryStatus = 'expired';
                } elseif ($daysToExpiry <= 90) {
                    $expiryStatus = 'expiring_soon';
                } else {
                    $expiryStatus = 'valid';
                }
            }

            $latestExpiryStatus = 'none';
            $latestDaysToExpiry = null;
            if ($latestExpiry) {
                $todayLat = new DateTime();
                $latDate = new DateTime($latestExpiry);
                $latDiff = $todayLat->diff($latDate);
                $latestDaysToExpiry = (int)$latDiff->format("%r%a");
                if ($latestDaysToExpiry < 0) {
                    $latestExpiryStatus = 'expired';
                } elseif ($latestDaysToExpiry <= 90) {
                    $latestExpiryStatus = 'expiring_soon';
                } else {
                    $latestExpiryStatus = 'valid';
                }
            }

            $medicineList[$medId] = [
                'id' => $medId,
                'name' => $row['name'],
                'category' => $row['category'] ?? '',
                'brand_names' => $row['brand_names'] ?? '',
                'rep_name' => $row['rep_name'] ?? 'Unassigned',
                'pack_size' => $latestPackSize,
                'total_qty' => $totalQty,
                'latest_cost' => $latestCost,
                'latest_wholesale' => $latestWholesale,
                'retail_price' => $latestRetail,
                'sale_stock_value' => $saleStockValue,
                'cost_stock_value' => $costStockValue,
                'wholesale_stock_value' => $wholesaleStockValue,
                'profit' => $latestProfit,
                'latest_expiry' => $latestExpiry,
                'latest_days_to_expiry' => $latestDaysToExpiry,
                'latest_expiry_status' => $latestExpiryStatus,
                'nearest_expiry' => $nearestExpiry,
                'days_to_expiry' => $daysToExpiry,
                'expiry_status' => $expiryStatus,
                'stock_status' => $statusSlug,
                'status_label' => $statusLabel,
                'status' => (int)$row['status'],
                'batches' => []
            ];
        }

        // Fetch batches for these medicines
        if (!empty($medicineIds)) {
            $idsIn = implode(',', $medicineIds);
            $batchSql = "
                SELECT 
                    s.id as stock_id,
                    s.medicine_id,
                    s.cost,
                    s.quantity,
                    s.expire_date,
                    s.created_at,
                    g.id as grn_id,
                    g.inv_number,
                    DATE(g.created_at) as grn_date,
                    gi.total_received_item,
                    gi.price_per_item,
                    gi.retail_price,
                    gi.pack_size
                FROM stock s
                LEFT JOIN grn_items gi ON s.grn_item_id = gi.id
                LEFT JOIN grn g ON gi.grn_id = g.id
                WHERE s.medicine_id IN ($idsIn)
                ORDER BY s.medicine_id ASC, COALESCE(g.id, 0) DESC, s.id DESC
            ";
            $batchRes = $conn->query($batchSql);
            if ($batchRes) {
                while ($bRow = $batchRes->fetch_assoc()) {
                    $mId = (int)$bRow['medicine_id'];
                    if (isset($medicineList[$mId])) {
                        $medicineList[$mId]['batches'][] = [
                            'stock_id' => (int)$bRow['stock_id'],
                            'grn_id' => $bRow['grn_id'] ? (int)$bRow['grn_id'] : null,
                            'inv_number' => $bRow['inv_number'] ?? 'N/A',
                            'grn_date' => $bRow['grn_date'] ?? null,
                            'quantity' => (float)$bRow['quantity'],
                            'received_qty' => $bRow['total_received_item'] !== null ? (float)$bRow['total_received_item'] : (float)$bRow['quantity'],
                            'cost' => (float)$bRow['cost'],
                            'wholesale_price' => (float)($bRow['price_per_item'] ?? 0),
                            'retail_price' => (float)($bRow['retail_price'] ?? 0),
                            'pack_size' => (float)($bRow['pack_size'] ?? 1),
                            'expire_date' => $bRow['expire_date'],
                            'created_at' => $bRow['created_at']
                        ];
                    }
                }
            }
        }

        $response['data'] = array_values($medicineList);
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
