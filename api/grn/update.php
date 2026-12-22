<?php
// api/grn/update.php - MR Bonus Visit Receipt & History Endpoint (only updates MR bonus stock)
require_once '../../connection.php';
session_start();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $grnItemId = isset($_GET['grn_item_id']) ? (int)$_GET['grn_item_id'] : 0;
    if ($grnItemId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid GRN item ID']);
        exit;
    }

    $stmt = $conn->prepare("
        SELECT 
            gi.id,
            gi.grn_id,
            gi.medi_id,
            gi.medi_rep_id,
            gi.pack_size,
            gi.mr_bonus,
            m.name AS medicine_name,
            mr.code AS rep_code,
            mr.name AS rep_name,
            g.inv_number
        FROM grn_items gi
        JOIN grn g ON gi.grn_id = g.id
        LEFT JOIN medicine m ON gi.medi_id = m.id
        LEFT JOIN medi_rep mr ON gi.medi_rep_id = mr.id
        WHERE gi.id = ?
        LIMIT 1
    ");
    $stmt->bind_param('i', $grnItemId);
    $stmt->execute();
    $itemRes = $stmt->get_result();
    $item = $itemRes ? $itemRes->fetch_assoc() : null;
    $stmt->close();

    if (!$item) {
        echo json_encode(['success' => false, 'error' => 'GRN item not found']);
        exit;
    }

    $logs = [];
    $receivedTotal = 0.0;
    $logStmt = $conn->prepare("
        SELECT 
            l.id,
            l.received_packs,
            l.pack_size,
            l.received_items,
            l.notes,
            l.received_at,
            COALESCE(u.name, 'System') AS received_by_name
        FROM grn_mr_bonus_log l
        LEFT JOIN user u ON l.received_by = u.id
        WHERE l.grn_item_id = ?
        ORDER BY l.received_at ASC, l.id ASC
    ");
    $logStmt->bind_param('i', $grnItemId);
    $logStmt->execute();
    $logRes = $logStmt->get_result();
    while ($row = $logRes->fetch_assoc()) {
        $packs = (float)$row['received_packs'];
        $receivedTotal += $packs;
        $logs[] = [
            'id' => (int)$row['id'],
            'received_packs' => $packs,
            'pack_size' => (float)$row['pack_size'],
            'received_items' => (float)$row['received_items'],
            'notes' => $row['notes'] ?? '',
            'received_at' => $row['received_at'],
            'received_by_name' => $row['received_by_name']
        ];
    }
    $logStmt->close();

    $promised = (float)$item['mr_bonus'];
    $remaining = max(0.0, $promised - $receivedTotal);

    echo json_encode([
        'success' => true,
        'item' => [
            'grn_item_id' => (int)$item['id'],
            'grn_id' => (int)$item['grn_id'],
            'inv_number' => $item['inv_number'],
            'medicine_name' => $item['medicine_name'] ?? 'Medicine',
            'rep_code' => $item['rep_code'] ?: ($item['rep_name'] ?: 'N/A'),
            'pack_size' => (float)$item['pack_size'],
            'promised_packs' => $promised,
            'received_packs' => $receivedTotal,
            'remaining_packs' => $remaining
        ],
        'logs' => $logs
    ]);
    $conn->close();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON input']);
    exit;
}

$grnItemId = isset($input['grn_item_id']) ? (int)$input['grn_item_id'] : 0;
$receivedPacks = isset($input['received_packs']) ? (float)$input['received_packs'] : 0.0;
$receivedAtRaw = isset($input['received_at']) ? trim($input['received_at']) : '';
$notes = isset($input['notes']) ? trim($input['notes']) : '';
$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

if ($grnItemId <= 0 || $receivedPacks <= 0) {
    echo json_encode(['success' => false, 'error' => 'Valid GRN item ID and received packs (> 0) are required.']);
    exit;
}

$receivedAt = date('Y-m-d H:i:s');
if (!empty($receivedAtRaw)) {
    $ts = strtotime(str_replace('T', ' ', $receivedAtRaw));
    if ($ts !== false) {
        $receivedAt = date('Y-m-d H:i:s', $ts);
    }
}

$conn->begin_transaction();

try {
    // 1. Lock and fetch GRN item
    $stmt = $conn->prepare("SELECT id, grn_id, medi_id, medi_rep_id, tc, pack_size, total_items, retail_price, bill_bonus, mr_bonus FROM grn_items WHERE id = ? FOR UPDATE");
    $stmt->bind_param('i', $grnItemId);
    $stmt->execute();
    $itemRes = $stmt->get_result();
    $item = $itemRes ? $itemRes->fetch_assoc() : null;
    $stmt->close();

    if (!$item) {
        throw new Exception("GRN item not found.");
    }

    $promised = (float)$item['mr_bonus'];
    if ($promised <= 0) {
        throw new Exception("This item has no promised MR bonus.");
    }

    // 2. Check already received packs
    $sumStmt = $conn->prepare("SELECT COALESCE(SUM(received_packs), 0) AS total_rec FROM grn_mr_bonus_log WHERE grn_item_id = ?");
    $sumStmt->bind_param('i', $grnItemId);
    $sumStmt->execute();
    $alreadyReceived = (float)($sumStmt->get_result()->fetch_assoc()['total_rec'] ?? 0);
    $sumStmt->close();

    $remaining = $promised - $alreadyReceived;
    if ($receivedPacks > $remaining + 0.0001) {
        throw new Exception("Cannot receive $receivedPacks pack(s). Only $remaining pack(s) remaining.");
    }

    $packSize = (float)$item['pack_size'];
    $receivedItems = $receivedPacks * $packSize;
    $grnId = (int)$item['grn_id'];
    $mediId = (int)$item['medi_id'];
    $repId = $item['medi_rep_id'] ? (int)$item['medi_rep_id'] : null;

    // 3. Insert visit log
    $logStmt = $conn->prepare("INSERT INTO grn_mr_bonus_log (grn_item_id, grn_id, medicine_id, rep_id, received_packs, pack_size, received_items, received_by, notes, received_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $logStmt->bind_param('iiiidddiss', $grnItemId, $grnId, $mediId, $repId, $receivedPacks, $packSize, $receivedItems, $userId, $notes, $receivedAt);
    if (!$logStmt->execute()) {
        throw new Exception("Error logging MR bonus receipt: " . $logStmt->error);
    }
    $logStmt->close();

    // 4. Update ONLY stock.quantity for this GRN item (do not modify cost, expire_date, or any other stock rows)
    $updStock = $conn->prepare("UPDATE stock SET quantity = quantity + ? WHERE grn_item_id = ? LIMIT 1");
    $updStock->bind_param('di', $receivedItems, $grnItemId);
    if (!$updStock->execute()) {
        throw new Exception("Error updating stock quantity: " . $updStock->error);
    }
    $updStock->close();

    // 5. Update grn_items actual received totals & cost_per_item
    $newReceivedTotal = $alreadyReceived + $receivedPacks;
    $actualTri = (float)$item['total_items'] + (((float)$item['bill_bonus'] + $newReceivedTotal) * $packSize);
    $tc = (float)$item['tc'];
    $rp = (float)$item['retail_price'];
    $actualCpi = $actualTri > 0 ? ($tc / $actualTri) : 0;
    $actualProfit = $actualCpi > 0 ? ((($rp - $actualCpi) / $actualCpi) * 100) : 0;

    $updItem = $conn->prepare("UPDATE grn_items SET total_received_item = ?, cost_per_item = ?, profit = ? WHERE id = ?");
    $updItem->bind_param('dddi', $actualTri, $actualCpi, $actualProfit, $grnItemId);
    $updItem->execute();
    $updItem->close();

    // 6. Auto-recompute grn.mr_bonus_status (0 = Pending, 2 = Partial, 1 = Completed)
    $statusSql = "
        SELECT 
            COALESCE(SUM(gi.mr_bonus), 0) AS total_promised,
            COALESCE(SUM((SELECT COALESCE(SUM(l.received_packs), 0) FROM grn_mr_bonus_log l WHERE l.grn_item_id = gi.id)), 0) AS total_received
        FROM grn_items gi
        WHERE gi.grn_id = ?
    ";
    $stStmt = $conn->prepare($statusSql);
    $stStmt->bind_param('i', $grnId);
    $stStmt->execute();
    $stRow = $stStmt->get_result()->fetch_assoc();
    $stStmt->close();

    $totProm = (float)($stRow['total_promised'] ?? 0);
    $totRec = (float)($stRow['total_received'] ?? 0);
    $newGrnStatus = 0;
    if ($totProm > 0 && $totRec >= $totProm - 0.0001) {
        $newGrnStatus = 1; // Completed
    } elseif ($totRec > 0) {
        $newGrnStatus = 2; // Partial
    }

    $updGrn = $conn->prepare("UPDATE grn SET mr_bonus_status = ? WHERE id = ?");
    $updGrn->bind_param('ii', $newGrnStatus, $grnId);
    $updGrn->execute();
    $updGrn->close();

    $conn->commit();
    echo json_encode([
        'success' => true,
        'received_packs_total' => $newReceivedTotal,
        'remaining_packs' => max(0.0, $promised - $newReceivedTotal),
        'grn_mr_bonus_status' => $newGrnStatus
    ]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
