<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../../connection.php';
include_once __DIR__ . '/../../dashboard/includes/access_control.php';
include_once __DIR__ . '/../../includes/logger.php';

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

// Ensure caller has action:stock_adjust access
if (!can_access('action:stock_adjust')) {
    echo json_encode([
        "success" => false, 
        "error" => "Forbidden: You do not have permission to adjust stock quantities."
    ]);
    exit;
}

// Get JSON data sent in request
$rawInput = file_get_contents("php://input");
$data = json_decode($rawInput, true);

if (!$data) {
    echo json_encode(["success" => false, "error" => "Invalid JSON payload received"]);
    exit;
}

try {
    // 1. Batch-level update by stock_id
    if (isset($data['stock_id'])) {
        $stockId = (int)$data['stock_id'];
        $newQty = max(0, (float)$data['quantity']);

        $stmt = $conn->prepare("UPDATE stock SET quantity = ? WHERE id = ?");
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("di", $newQty, $stockId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        echo json_encode([
            "success" => true,
            "message" => "Batch stock quantity updated successfully",
            "stock_id" => $stockId,
            "new_quantity" => $newQty
        ]);
        exit;
    }

    // 2. Retail price update by medicine_id (latest GRN batch, as read by fetch.php)
    if (isset($data['medicine_id']) && isset($data['retail_price'])) {
        $medicineId = (int)$data['medicine_id'];
        $newPrice = max(0, (float)$data['retail_price']);

        $checkStmt = $conn->prepare("SELECT id, retail_price FROM grn_items WHERE medi_id = ? ORDER BY id DESC LIMIT 1");
        $checkStmt->bind_param("i", $medicineId);
        $checkStmt->execute();
        $checkRes = $checkStmt->get_result();
        $row = $checkRes ? $checkRes->fetch_assoc() : null;
        $checkStmt->close();

        if (!$row) {
            $defaults = resolveMedicineGrnDefaults($conn, $medicineId, $newPrice);

            if (empty($data['create_grn'])) {
                echo json_encode([
                    "success" => false,
                    "needs_grn" => true,
                    "message" => "No GRN exists for this medicine.",
                    "defaults" => $defaults
                ]);
                exit;
            }

            // Create GRN + grn_items and link existing stock row(s) atomically
            $invNumber = trim((string)($data['inv_number'] ?? $defaults['inv_number']));
            if ($invNumber === '') $invNumber = $defaults['inv_number'];
            $companyId = (int)($data['company_id'] ?? $defaults['company_id']);
            $repId = (int)($data['medi_rep_id'] ?? $defaults['medi_rep_id']);
            $costPerItem = max(0, (float)($data['cost_per_item'] ?? $defaults['cost_per_item']));
            $packSize = max(1, (float)($data['pack_size'] ?? $defaults['pack_size']));
            $expireDate = trim((string)($data['expire_date'] ?? $defaults['expire_date']));
            if ($expireDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $expireDate)) {
                $expireDate = '0000-00-00';
            }

            $totalItems = max(0, (float)$defaults['total_items']);
            $packQt = $packSize > 0 ? round($totalItems / $packSize, 4) : 0;
            $pricePerPack = round($costPerItem * $packSize, 2);
            $tc = round($costPerItem * $totalItems, 2);
            $profit = $costPerItem > 0 ? round((($newPrice - $costPerItem) / $costPerItem) * 100, 2) : 0;

            $conn->begin_transaction();
            try {
                $insGrn = $conn->prepare("INSERT INTO grn (inv_number, company_id, mr_bonus_status, payment_status) VALUES (?, ?, 1, 1)");
                $insGrn->bind_param("si", $invNumber, $companyId);
                if (!$insGrn->execute()) {
                    throw new Exception("Failed to create GRN: " . $insGrn->error);
                }
                $grnId = (int)$conn->insert_id;
                $insGrn->close();

                $insItem = $conn->prepare("INSERT INTO grn_items (
                    grn_id, medi_id, medi_rep_id, expire_date, tc, pack_size, pack_qt, total_items,
                    price_per_item, price_per_pack, retail_price, sp,
                    bill_bonus, bill_bonus_percent, mr_bonus, mr_bonus_percent, cash_bonus, cash_bonus_percent,
                    total_received_item, cost_per_item, profit
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0, 0, 0, 0, ?, ?, ?)");
                $insItem->bind_param(
                    "iiisddddddddddd",
                    $grnId, $medicineId, $repId, $expireDate, $tc, $packSize, $packQt, $totalItems,
                    $costPerItem, $pricePerPack, $newPrice, $profit,
                    $totalItems, $costPerItem, $profit
                );
                if (!$insItem->execute()) {
                    throw new Exception("Failed to create GRN item: " . $insItem->error);
                }
                $grnItemId = (int)$conn->insert_id;
                $insItem->close();

                // Link existing unlinked stock rows without duplicating quantity
                $linkStmt = $conn->prepare("UPDATE stock SET grn_item_id = ? WHERE medicine_id = ? AND (grn_item_id IS NULL OR grn_item_id = 0)");
                $linkStmt->bind_param("ii", $grnItemId, $medicineId);
                $linkStmt->execute();
                $linkedRows = $linkStmt->affected_rows;
                $linkStmt->close();

                if ($linkedRows === 0) {
                    $cntStmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM stock WHERE medicine_id = ?");
                    $cntStmt->bind_param("i", $medicineId);
                    $cntStmt->execute();
                    $cntRes = $cntStmt->get_result();
                    $cntRow = $cntRes ? $cntRes->fetch_assoc() : ['cnt' => 0];
                    $cntStmt->close();
                    if ((int)$cntRow['cnt'] === 0) {
                        $insStock = $conn->prepare("INSERT INTO stock (medicine_id, cost, quantity, expire_date, grn_item_id) VALUES (?, ?, 0, ?, ?)");
                        $insStock->bind_param("idsi", $medicineId, $costPerItem, $expireDate, $grnItemId);
                        $insStock->execute();
                        $insStock->close();
                    }
                }

                $conn->commit();
            } catch (Throwable $txEx) {
                $conn->rollback();
                throw $txEx;
            }

            if (function_exists('log_activity')) {
                log_activity('CREATE', 'GRN', "Auto-created GRN #$grnId ($invNumber) for medicine #$medicineId during retail price edit (Rs. $newPrice)", [
                    'grn_id' => $grnId,
                    'grn_item_id' => $grnItemId,
                    'medicine_id' => $medicineId,
                    'retail_price' => $newPrice
                ]);
            }

            echo json_encode([
                "success" => true,
                "created_grn" => true,
                "grn_id" => $grnId,
                "grn_item_id" => $grnItemId,
                "medicine_id" => $medicineId,
                "new_retail_price" => $newPrice,
                "message" => "GRN #$grnId created and retail price updated!"
            ]);
            exit;
        }

        $grnItemId = (int)$row['id'];
        $oldPrice = (float)$row['retail_price'];
        $updStmt = $conn->prepare("UPDATE grn_items SET retail_price = ? WHERE id = ?");
        $updStmt->bind_param("di", $newPrice, $grnItemId);
        $updStmt->execute();
        $updStmt->close();

        if (function_exists('log_activity')) {
            log_activity('UPDATE', 'STOCK', "Retail price updated for medicine #$medicineId: $oldPrice -> $newPrice", [
                'medicine_id' => $medicineId,
                'grn_item_id' => $grnItemId,
                'old_retail_price' => $oldPrice,
                'new_retail_price' => $newPrice
            ]);
        }

        echo json_encode([
            "success" => true,
            "message" => "Retail price updated successfully",
            "medicine_id" => $medicineId,
            "new_retail_price" => $newPrice
        ]);
        exit;
    }

    // 3. Medicine-level quantity update by medicine_id.
    // The typed value is the medicine's TOTAL stock (what the table shows):
    // - Decreasing stock drains OLDEST / earliest-expiring batches first (FEFO),
    //   leaving remaining physical stock on the newest batches.
    // - Increasing stock adds the difference onto the latest batch.
    if (isset($data['medicine_id']) && isset($data['quantity'])) {
        $medicineId = (int)$data['medicine_id'];
        $newQty = max(0, (float)$data['quantity']);

        $totStmt = $conn->prepare("SELECT COUNT(*) AS cnt, IFNULL(SUM(quantity), 0) AS current_total FROM stock WHERE medicine_id = ?");
        $totStmt->bind_param("i", $medicineId);
        $totStmt->execute();
        $totRow = $totStmt->get_result()->fetch_assoc();
        $totStmt->close();

        $batchCount = (int)($totRow['cnt'] ?? 0);
        $currentTotal = (float)($totRow['current_total'] ?? 0);

        if ($batchCount === 0) {
            $insStmt = $conn->prepare("INSERT INTO stock (medicine_id, cost, quantity, expire_date) VALUES (?, 0, ?, '2099-12-31')");
            $insStmt->bind_param("id", $medicineId, $newQty);
            $insStmt->execute();
            $insStmt->close();
        } elseif ($newQty > $currentTotal) {
            // Increase: add difference to the newest batch
            $diff = $newQty - $currentTotal;
            $latStmt = $conn->prepare("SELECT id, quantity FROM stock WHERE medicine_id = ? ORDER BY created_at DESC, id DESC LIMIT 1");
            $latStmt->bind_param("i", $medicineId);
            $latStmt->execute();
            if ($latRow = $latStmt->get_result()->fetch_assoc()) {
                $latId = (int)$latRow['id'];
                $adjusted = (float)$latRow['quantity'] + $diff;
                $updStmt = $conn->prepare("UPDATE stock SET quantity = ? WHERE id = ?");
                $updStmt->bind_param("di", $adjusted, $latId);
                $updStmt->execute();
                $updStmt->close();
            }
            $latStmt->close();
        } elseif ($newQty < $currentTotal) {
            // Decrease: drain oldest / earliest-expiring batches first (FEFO)
            $toDeduct = $currentTotal - $newQty;
            $checkStmt = $conn->prepare("
                SELECT id, quantity
                FROM stock
                WHERE medicine_id = ? AND quantity > 0
                ORDER BY (expire_date IS NULL OR expire_date <= '1970-01-01') ASC, expire_date ASC, id ASC
            ");
            $checkStmt->bind_param("i", $medicineId);
            $checkStmt->execute();
            $checkRes = $checkStmt->get_result();
            $batches = [];
            while ($checkRes && ($row = $checkRes->fetch_assoc())) {
                $batches[] = $row;
            }
            $checkStmt->close();

            foreach ($batches as $batch) {
                if ($toDeduct <= 0.000001) break;
                $batchQty = (float)$batch['quantity'];
                $deductHere = min($batchQty, $toDeduct);
                $adjusted = max(0.0, $batchQty - $deductHere);
                $toDeduct -= $deductHere;

                $updStmt = $conn->prepare("UPDATE stock SET quantity = ? WHERE id = ?");
                $batchId = (int)$batch['id'];
                $updStmt->bind_param("di", $adjusted, $batchId);
                $updStmt->execute();
                $updStmt->close();
            }
        }

        if (function_exists('log_activity')) {
            log_activity('UPDATE', 'STOCK', "Stock quantity updated for medicine #$medicineId: $currentTotal -> $newQty", [
                'medicine_id' => $medicineId,
                'old_quantity' => $currentTotal,
                'new_quantity' => $newQty
            ]);
        }

        echo json_encode([
            "success" => true,
            "message" => "Medicine stock quantity updated successfully",
            "medicine_id" => $medicineId,
            "new_quantity" => $newQty
        ]);
        exit;
    }

    echo json_encode([
        "success" => false,
        "error" => "Missing required parameter: stock_id or medicine_id"
    ]);

} catch (Throwable $e) {
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}

if (isset($conn) && $conn) {
    $conn->close();
}

function resolveMedicineGrnDefaults($conn, $medicineId, $newPrice) {
    $defaults = [
        'medicine_id' => $medicineId,
        'inv_number' => 'AUTO-ADJ-' . date('Ymd') . '-' . $medicineId,
        'medi_rep_id' => 0,
        'rep_name' => 'Default Rep',
        'company_id' => 0,
        'company_name' => 'Default Company',
        'cost_per_item' => 0.0,
        'pack_size' => 1.0,
        'total_items' => 0.0,
        'expire_date' => '0000-00-00',
        'retail_price' => $newPrice,
        'sources' => []
    ];

    // 1. Stock totals, latest cost & expiry
    $st = $conn->prepare("SELECT IFNULL(SUM(quantity), 0) AS total_qty FROM stock WHERE medicine_id = ?");
    $st->bind_param("i", $medicineId);
    $st->execute();
    if ($r = $st->get_result()->fetch_assoc()) {
        $defaults['total_items'] = (float)$r['total_qty'];
        if ($defaults['total_items'] > 0) $defaults['sources']['total_items'] = 'stock';
    }
    $st->close();

    $st2 = $conn->prepare("SELECT cost, expire_date FROM stock WHERE medicine_id = ? ORDER BY created_at DESC, id DESC LIMIT 1");
    $st2->bind_param("i", $medicineId);
    $st2->execute();
    if ($r2 = $st2->get_result()->fetch_assoc()) {
        if ((float)$r2['cost'] > 0) {
            $defaults['cost_per_item'] = (float)$r2['cost'];
            $defaults['sources']['cost_per_item'] = 'stock';
        }
        if (!empty($r2['expire_date']) && $r2['expire_date'] > '1970-01-01') {
            $defaults['expire_date'] = $r2['expire_date'];
            $defaults['sources']['expire_date'] = 'stock';
        }
    }
    $st2->close();

    // 2. Rep & Company from rep_item
    $repStmt = $conn->prepare("SELECT mr.id AS rep_id, mr.name AS rep_name, mr.company_id, c.name AS company_name FROM rep_item ri JOIN medi_rep mr ON mr.id = ri.rep_id LEFT JOIN company c ON c.id = mr.company_id WHERE ri.medi_id = ? ORDER BY ri.id DESC LIMIT 1");
    $repStmt->bind_param("i", $medicineId);
    $repStmt->execute();
    if ($rr = $repStmt->get_result()->fetch_assoc()) {
        $defaults['medi_rep_id'] = (int)$rr['rep_id'];
        $defaults['rep_name'] = $rr['rep_name'] ?: 'Rep #' . $rr['rep_id'];
        $defaults['company_id'] = (int)$rr['company_id'];
        $defaults['company_name'] = $rr['company_name'] ?: '';
        $defaults['sources']['rep'] = 'rep_item';
    }
    $repStmt->close();

    // 3. Fallback from order_forecast
    $ofStmt = $conn->prepare("SELECT of.rep_id, mr.name AS rep_name, mr.company_id, c.name AS company_name, of.pack_size, of.cost_per_item, of.item_price, of.expire_date FROM order_forecast of LEFT JOIN medi_rep mr ON mr.id = of.rep_id LEFT JOIN company c ON c.id = mr.company_id WHERE of.medicine_id = ? ORDER BY of.id DESC LIMIT 1");
    $ofStmt->bind_param("i", $medicineId);
    $ofStmt->execute();
    if ($or = $ofStmt->get_result()->fetch_assoc()) {
        if ($defaults['medi_rep_id'] <= 0 && (int)$or['rep_id'] > 0) {
            $defaults['medi_rep_id'] = (int)$or['rep_id'];
            $defaults['rep_name'] = $or['rep_name'] ?: 'Rep #' . $or['rep_id'];
            $defaults['company_id'] = (int)$or['company_id'];
            $defaults['company_name'] = $or['company_name'] ?: '';
            $defaults['sources']['rep'] = 'order_forecast';
        }
        if ((float)$or['pack_size'] > 0) {
            $defaults['pack_size'] = (float)$or['pack_size'];
            $defaults['sources']['pack_size'] = 'order_forecast';
        }
        if ($defaults['cost_per_item'] <= 0) {
            $ofCost = (float)$or['cost_per_item'] > 0 ? (float)$or['cost_per_item'] : (float)$or['item_price'];
            if ($ofCost > 0) {
                $defaults['cost_per_item'] = $ofCost;
                $defaults['sources']['cost_per_item'] = 'order_forecast';
            }
        }
        if ($defaults['expire_date'] === '0000-00-00' && !empty($or['expire_date']) && $or['expire_date'] > '1970-01-01') {
            $defaults['expire_date'] = $or['expire_date'];
            $defaults['sources']['expire_date'] = 'order_forecast';
        }
    }
    $ofStmt->close();

    // 4. Safe defaults for medi_rep & company if still missing
    if ($defaults['medi_rep_id'] <= 0) {
        $rDef = $conn->query("SELECT mr.id, mr.name, mr.company_id, c.name AS company_name FROM medi_rep mr LEFT JOIN company c ON c.id = mr.company_id WHERE mr.status = 1 ORDER BY mr.id ASC LIMIT 1");
        if ($rDef && $rd = $rDef->fetch_assoc()) {
            $defaults['medi_rep_id'] = (int)$rd['id'];
            $defaults['rep_name'] = $rd['name'];
            if ($defaults['company_id'] <= 0) {
                $defaults['company_id'] = (int)$rd['company_id'];
                $defaults['company_name'] = $rd['company_name'] ?: '';
            }
            $defaults['sources']['rep'] = 'default';
        }
    }
    if ($defaults['company_id'] <= 0) {
        $cDef = $conn->query("SELECT id, name FROM company WHERE status = 1 ORDER BY id ASC LIMIT 1");
        if ($cDef && $cd = $cDef->fetch_assoc()) {
            $defaults['company_id'] = (int)$cd['id'];
            $defaults['company_name'] = $cd['name'];
        }
    }

    return $defaults;
}
