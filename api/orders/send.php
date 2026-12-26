<?php
// api/orders/send.php
require_once '../../connection.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON input']);
    exit;
}

// Support either direct array of rows or { order_month: '...', items: [...] }
$rows = [];
$orderMonth = '';

if (isset($input['items']) && is_array($input['items'])) {
    $rows = $input['items'];
    $orderMonth = isset($input['order_month']) ? trim($input['order_month']) : '';
} elseif (is_array($input)) {
    $rows = $input;
}

if (empty($rows)) {
    echo json_encode(['success' => false, 'error' => 'No forecast items provided']);
    exit;
}

// If orderMonth wasn't at top level, grab from first row
if (empty($orderMonth) && !empty($rows[0]['order_month'])) {
    $orderMonth = trim($rows[0]['order_month']);
} elseif (empty($orderMonth) && !empty($rows[0]['date'])) {
    $orderMonth = trim($rows[0]['date']);
}

if (empty($orderMonth)) {
    $orderMonth = date('Y-m');
}

// Helper to look up medicine_id if needed
$medicineCache = [];
function getMedicineId($conn, $nameOrId, &$cache) {
    if (is_numeric($nameOrId) && (int)$nameOrId > 0) {
        return (int)$nameOrId;
    }
    $cleanName = trim($nameOrId);
    if (isset($cache[$cleanName])) return $cache[$cleanName];
    
    // Check if format is "Name - Something"
    $parts = explode('-', $cleanName);
    $searchName = trim($parts[0]);
    
    $stmt = $conn->prepare("SELECT id FROM medicine WHERE name = ? OR name LIKE ? LIMIT 1");
    $like = $searchName . '%';
    $stmt->bind_param("ss", $searchName, $like);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $cache[$cleanName] = (int)$row['id'];
        return (int)$row['id'];
    }
    return 1; // fallback
}

// Helper to look up rep_id
$repCache = [];
function getRepId($conn, $nameOrId, &$cache) {
    if (is_numeric($nameOrId) && (int)$nameOrId > 0) {
        return (int)$nameOrId;
    }
    $cleanName = trim($nameOrId);
    if (empty($cleanName)) return 1;
    if (isset($cache[$cleanName])) return $cache[$cleanName];
    
    $stmt = $conn->prepare("SELECT id FROM medi_rep WHERE name = ? OR name LIKE ? LIMIT 1");
    $like = '%' . $cleanName . '%';
    $stmt->bind_param("ss", $cleanName, $like);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $cache[$cleanName] = (int)$row['id'];
        return (int)$row['id'];
    }
    return 1; // fallback
}

// Wrap in transaction so editing a month replaces its forecast atomically
$conn->begin_transaction();

try {
    // Delete existing forecast rows for this month before inserting the updated list
    $delStmt = $conn->prepare("DELETE FROM order_forecast WHERE order_month = ?");
    if (!$delStmt) {
        throw new Exception('Database delete prepare failed: ' . $conn->error);
    }
    $delStmt->bind_param("s", $orderMonth);
    if (!$delStmt->execute()) {
        throw new Exception('Database delete failed: ' . $delStmt->error);
    }
    $delStmt->close();

    // Prepare statement for insertion
    $stmt = $conn->prepare("
    INSERT INTO order_forecast (
        medicine_id, 
        rep_id, 
        expire_date, 
        order_qt, 
        pack_size, 
        pack_qt, 
        total_item, 
        item_price, 
        pack_price, 
        retail_price, 
        sale_percentage, 
        bill_bonus, 
        bill_bonus_percent, 
        rep_bonus, 
        rep_bonus_percent, 
        total_received_item, 
        cost_per_item, 
        final_profit, 
        order_month,
        status
    ) VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1
    )
");

    if (!$stmt) {
        throw new Exception('Database prepare failed: ' . $conn->error);
    }

$insertedCount = 0;

foreach ($rows as $row) {
    // Extract medicine ID / name
    $rawMedi = isset($row['medicine_id']) ? $row['medicine_id'] : (isset($row['mediName']) ? $row['mediName'] : '');
    if (empty($rawMedi)) continue;
    
    $medicineId = getMedicineId($conn, $rawMedi, $medicineCache);
    
    // Extract rep ID / name
    $rawRep = isset($row['rep_id']) ? $row['rep_id'] : (isset($row['mrn']) ? $row['mrn'] : (isset($row['rep']) ? $row['rep'] : ''));
    $repId = getRepId($conn, $rawRep, $repCache);
    
    // Expiry date format
    $rawEx = isset($row['expire_date']) ? $row['expire_date'] : (isset($row['ex']) ? $row['ex'] : (isset($row['expire']) ? $row['expire'] : ''));
    $expireDate = '2099-12-31';
    if (!empty($rawEx)) {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawEx)) {
            $expireDate = $rawEx;
        } elseif (preg_match('/^(\d{1,2})\/(\d{2})$/', $rawEx, $m)) {
            $monthPart = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $yearPart = '20' . $m[2];
            $expireDate = "$yearPart-$monthPart-01";
        }
    }
    
    $orderQt = (float)(isset($row['order_qt']) ? $row['order_qt'] : (isset($row['tc']) ? $row['tc'] : (isset($row['orderQt']) ? $row['orderQt'] : 0)));
    $packSize = (float)(isset($row['pack_size']) ? $row['pack_size'] : (isset($row['pSize']) ? $row['pSize'] : 0));
    $packQt = (float)(isset($row['pack_qt']) ? $row['pack_qt'] : (isset($row['pQT']) ? $row['pQT'] : (isset($row['pQt']) ? $row['pQt'] : 0)));
    $totalItem = (float)(isset($row['total_item']) ? $row['total_item'] : (isset($row['totalI']) ? $row['totalI'] : (isset($row['tItems']) ? $row['tItems'] : 0)));
    $itemPrice = (float)(isset($row['item_price']) ? $row['item_price'] : (isset($row['pricePI']) ? $row['pricePI'] : (isset($row['iPrice']) ? $row['iPrice'] : 0)));
    $packPrice = (float)(isset($row['pack_price']) ? $row['pack_price'] : (isset($row['pricePP']) ? $row['pricePP'] : (isset($row['pPrice']) ? $row['pPrice'] : 0)));
    $retailPrice = (float)(isset($row['retail_price']) ? $row['retail_price'] : (isset($row['retailerP']) ? $row['retailerP'] : (isset($row['rPrice']) ? $row['rPrice'] : 0)));
    $salePercentage = (float)(isset($row['sale_percentage']) ? $row['sale_percentage'] : (isset($row['cBonus']) ? $row['cBonus'] : (isset($row['sPercentage']) ? $row['sPercentage'] : 0)));
    $billBonus = (float)(isset($row['bill_bonus']) ? $row['bill_bonus'] : (isset($row['bBonus']) ? $row['bBonus'] : 0));
    $billBonusPercent = (float)(isset($row['bill_bonus_percent']) ? $row['bill_bonus_percent'] : (isset($row['bBP']) ? $row['bBP'] : (isset($row['bbPercentage']) ? $row['bbPercentage'] : 0)));
    $repBonus = (float)(isset($row['rep_bonus']) ? $row['rep_bonus'] : (isset($row['mrBonus']) ? $row['mrBonus'] : 0));
    $repBonusPercent = (float)(isset($row['rep_bonus_percent']) ? $row['rep_bonus_percent'] : (isset($row['mrBP']) ? $row['mrBP'] : (isset($row['mrbPercentage']) ? $row['mrbPercentage'] : 0)));
    $totalReceivedItem = (float)(isset($row['total_received_item']) ? $row['total_received_item'] : (isset($row['totalRI']) ? $row['totalRI'] : (isset($row['trItems']) ? $row['trItems'] : 0)));
    $costPerItem = (float)(isset($row['cost_per_item']) ? $row['cost_per_item'] : (isset($row['costPI']) ? $row['costPI'] : (isset($row['cpItem']) ? $row['cpItem'] : 0)));
    $finalProfit = (float)(isset($row['final_profit']) ? $row['final_profit'] : (isset($row['profit']) ? $row['profit'] : (isset($row['fProfit']) ? $row['fProfit'] : 0)));
    
    $rowMonth = !empty($row['order_month']) ? $row['order_month'] : (!empty($row['date']) ? $row['date'] : $orderMonth);
    
    $stmt->bind_param(
        "iisddddddddddddddds",
        $medicineId,
        $repId,
        $expireDate,
        $orderQt,
        $packSize,
        $packQt,
        $totalItem,
        $itemPrice,
        $packPrice,
        $retailPrice,
        $salePercentage,
        $billBonus,
        $billBonusPercent,
        $repBonus,
        $repBonusPercent,
        $totalReceivedItem,
        $costPerItem,
        $finalProfit,
        $rowMonth
    );
    
        if (!$stmt->execute()) {
            throw new Exception('Database insert failed: ' . $stmt->error);
        }
        $insertedCount++;
    }

    $stmt->close();
    $conn->commit();
    $conn->close();

    echo json_encode([
        'success' => true,
        'message' => "Successfully saved $insertedCount forecast item(s) for $orderMonth",
        'count' => $insertedCount,
        'order_month' => $orderMonth
    ]);
} catch (Exception $e) {
    $conn->rollback();
    $conn->close();
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
