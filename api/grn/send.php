<?php
// api/grn/send.php
require_once '../../connection.php';
session_start();

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON input']);
    exit;
}

$invNumber = isset($input['inv_number']) ? $conn->real_escape_string(trim($input['inv_number'])) : '';
$companyId = isset($input['company_id']) ? (int)$input['company_id'] : 0;
$mrBonusStatus = isset($input['mr_bonus_status']) ? (int)$input['mr_bonus_status'] : 0;
$paymentStatus = isset($input['payment_status']) ? (int)$input['payment_status'] : 0;
$grnDate = isset($input['date']) ? trim($input['date']) : '';
$items = isset($input['items']) && is_array($input['items']) ? $input['items'] : [];

if (empty($invNumber) || $companyId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invoice number and company are required']);
    exit;
}

// Enforce unique invoice number (case-insensitive, trimmed)
$rawInvNumber = trim((string)$input['inv_number']);
$dupStmt = $conn->prepare("SELECT id FROM grn WHERE LOWER(TRIM(inv_number)) = LOWER(TRIM(?)) LIMIT 1");
$dupStmt->bind_param("s", $rawInvNumber);
$dupStmt->execute();
$dupRes = $dupStmt->get_result();
if ($dupRow = $dupRes->fetch_assoc()) {
    $existingId = (int)$dupRow['id'];
    $dupStmt->close();
    echo json_encode([
        'success' => false,
        'error' => "Invoice number '$rawInvNumber' already exists in GRN #$existingId. Please enter a unique invoice number."
    ]);
    exit;
}
$dupStmt->close();

$conn->begin_transaction();

try {
    // Insert GRN
    if (!empty($grnDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $grnDate)) {
        $createdAtVal = $conn->real_escape_string($grnDate . ' ' . date('H:i:s'));
        $sql = "INSERT INTO grn (inv_number, company_id, mr_bonus_status, payment_status, created_at) VALUES ('$invNumber', $companyId, $mrBonusStatus, $paymentStatus, '$createdAtVal')";
    } else {
        $sql = "INSERT INTO grn (inv_number, company_id, mr_bonus_status, payment_status) VALUES ('$invNumber', $companyId, $mrBonusStatus, $paymentStatus)";
    }
    if (!$conn->query($sql)) {
        throw new Exception("Error inserting GRN: " . $conn->error);
    }
    $grnId = $conn->insert_id;

    // Insert GRN Items & corresponding stock batches
    if (!empty($items)) {
        $stmt = $conn->prepare("INSERT INTO grn_items (grn_id, medi_id, medi_rep_id, expire_date, tc, pack_size, pack_qt, total_items, price_per_item, price_per_pack, retail_price, sp, bill_bonus, bill_bonus_percent, mr_bonus, mr_bonus_percent, cash_bonus, cash_bonus_percent, total_received_item, cost_per_item, profit) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stockStmt = $conn->prepare("INSERT INTO stock (medicine_id, cost, quantity, expire_date, grn_item_id) VALUES (?, ?, ?, ?, ?)");

        $repStmt = $conn->prepare("INSERT IGNORE INTO rep_item (rep_id, medi_id) VALUES (?, ?)");
        $mrbLogStmt = $conn->prepare("INSERT INTO grn_mr_bonus_log (grn_item_id, grn_id, medicine_id, rep_id, received_packs, pack_size, received_items, received_by, notes, received_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
        $totalPromisedMrb = 0.0;
        $totalReceivedMrb = 0.0;

        foreach ($items as $item) {
            $mediId = (int)$item['medi_id'];
            $mediRepId = !empty($item['medi_rep_id']) ? (int)$item['medi_rep_id'] : null;
            $rawExpire = isset($item['expire_date']) ? trim((string)$item['expire_date']) : '';
            $expireDate = '1970-01-01';
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawExpire)) {
                $expireDate = $rawExpire;
            } elseif (preg_match('/^(\d{1,2})\/(\d{2})$/', $rawExpire, $m)) {
                $expMonth = (int)$m[1];
                $expYear = 2000 + (int)$m[2];
                if ($expMonth >= 1 && $expMonth <= 12) {
                    $expireDate = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $expYear, $expMonth)));
                }
            }
            $expireDate = $conn->real_escape_string($expireDate);
            $tc = (float)$item['tc'];
            $packSize = (float)$item['pack_size'];
            $packQt = (float)$item['pack_qt'];
            $totalItems = (float)$item['total_items'];
            $pricePerItem = (float)$item['price_per_item'];
            $pricePerPack = (float)$item['price_per_pack'];
            $retailPrice = (float)$item['retail_price'];
            $sp = (float)$item['sp'];
            $billBonus = (float)$item['bill_bonus'];
            $billBonusPercent = (float)$item['bill_bonus_percent'];
            $mrBonus = (float)$item['mr_bonus'];
            $mrBonusPercent = (float)$item['mr_bonus_percent'];
            $cashBonus = isset($item['cash_bonus']) ? (float)$item['cash_bonus'] : 0.0;
            $cashBonusPercent = isset($item['cash_bonus_percent']) ? (float)$item['cash_bonus_percent'] : 0.0;
            $totalReceivedItem = (float)$item['total_received_item'];
            $costPerItem = (float)$item['cost_per_item'];
            $profit = (float)$item['profit'];

            $initialReceipts = isset($item['initial_mr_receipts']) && is_array($item['initial_mr_receipts']) ? $item['initial_mr_receipts'] : [];
            $receivedMrPacks = 0.0;
            foreach ($initialReceipts as $rec) {
                $rp = isset($rec['received_packs']) ? (float)$rec['received_packs'] : 0.0;
                if ($rp > 0) $receivedMrPacks += $rp;
            }
            if ($receivedMrPacks > $mrBonus) {
                $receivedMrPacks = $mrBonus;
            }

            // Only add received MR bonus to stock (never unreceived promised MR bonus)
            $actualReceivedItems = $totalItems + (($billBonus + $receivedMrPacks) * $packSize);
            $actualCostPerItem = $actualReceivedItems > 0 ? ($tc / $actualReceivedItems) : $pricePerItem;
            $actualProfit = $actualCostPerItem > 0 ? ((($retailPrice - $actualCostPerItem) / $actualCostPerItem) * 100) : 0;

            $totalPromisedMrb += $mrBonus;
            $totalReceivedMrb += $receivedMrPacks;

            $stmt->bind_param(
                'iiisddddddddddddddddd',
                $grnId, $mediId, $mediRepId, $expireDate, $tc, $packSize, $packQt, $totalItems, 
                $pricePerItem, $pricePerPack, $retailPrice, $sp, $billBonus, $billBonusPercent, 
                $mrBonus, $mrBonusPercent, $cashBonus, $cashBonusPercent, $actualReceivedItems, $actualCostPerItem, $actualProfit
            );

            if (!$stmt->execute()) {
                throw new Exception("Error inserting GRN item: " . $stmt->error);
            }
            $grnItemId = $stmt->insert_id;

            // Log any initial MR bonus receipts staged during GRN creation
            foreach ($initialReceipts as $rec) {
                $rp = isset($rec['received_packs']) ? (float)$rec['received_packs'] : 0.0;
                if ($rp <= 0) continue;
                $recItems = $rp * $packSize;
                $recAt = !empty($rec['received_at']) ? date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $rec['received_at']))) : date('Y-m-d H:i:s');
                $recNotes = isset($rec['notes']) ? trim($rec['notes']) : '';
                $mrbLogStmt->bind_param('iiiidddiss', $grnItemId, $grnId, $mediId, $mediRepId, $rp, $packSize, $recItems, $userId, $recNotes, $recAt);
                if (!$mrbLogStmt->execute()) {
                    throw new Exception("Error logging initial MR bonus: " . $mrbLogStmt->error);
                }
            }

            // Insert into stock table (base + any received MR bonus only)
            $unitCost = $actualCostPerItem > 0 ? $actualCostPerItem : $pricePerItem;
            $stockQty = $actualReceivedItems > 0 ? $actualReceivedItems : $totalItems;
            $stockExpDate = (!empty($expireDate) && $expireDate !== '1970-01-01') ? $expireDate : '2099-12-31';

            $stockStmt->bind_param('iddsi', $mediId, $unitCost, $stockQty, $stockExpDate, $grnItemId);
            if (!$stockStmt->execute()) {
                throw new Exception("Error inserting stock batch: " . $stockStmt->error);
            }

            // Link medical rep item if provided
            if ($mediRepId && $mediRepId > 0) {
                $repStmt->bind_param('ii', $mediRepId, $mediId);
                $repStmt->execute();
            }
        }
        $stmt->close();
        $stockStmt->close();
        $repStmt->close();
        $mrbLogStmt->close();

        $computedMrStatus = 0;
        if ($totalPromisedMrb > 0 && $totalReceivedMrb >= $totalPromisedMrb - 0.0001) {
            $computedMrStatus = 1;
        } elseif ($totalReceivedMrb > 0) {
            $computedMrStatus = 2;
        }
        $conn->query("UPDATE grn SET mr_bonus_status = $computedMrStatus WHERE id = $grnId");
    }

    $conn->commit();
    echo json_encode(['success' => true, 'id' => $grnId]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
