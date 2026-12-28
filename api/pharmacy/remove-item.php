<?php
// api/pharmacy/remove-item.php - Admin-approved removal of an item from an unsettled billed pharmacy prescription
session_start();
require_once __DIR__ . '/../../connection.php';
require_once __DIR__ . '/../../dashboard/includes/access_control.php';
require_once __DIR__ . '/../../includes/logger.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    exit;
}

if (!isset($_SESSION['user_id']) || !can_access('page:pharmacy')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON input.']);
    exit;
}

$pharmacyDataId = isset($input['pharmacy_data_id']) ? (int)$input['pharmacy_data_id'] : 0;
$reason = isset($input['reason']) ? trim((string)$input['reason']) : '';
$adminUsername = isset($input['admin_username']) ? trim((string)$input['admin_username']) : '';
$adminPassword = isset($input['admin_password']) ? trim((string)$input['admin_password']) : '';
$requestedBy = (int)$_SESSION['user_id'];

if ($pharmacyDataId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid pharmacy item selected.']);
    exit;
}
if ($reason === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Please provide a reason for removing this item.']);
    exit;
}
if ($adminUsername === '' || $adminPassword === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Admin user code/name and password are required for approval.']);
    exit;
}

// 1. Verify Admin Approval credentials (never modifies current nurse session)
$authStmt = $conn->prepare("
    SELECT u.id, u.user_code, u.name, u.role_id, u.department_id, r.name AS role_name, d.name AS dept_name
    FROM user u
    LEFT JOIN role r ON r.id = u.role_id
    LEFT JOIN department d ON d.id = u.department_id
    WHERE (u.user_code = ? OR u.name = ?) AND u.password = ? AND u.status = 1
    LIMIT 1
");
$authStmt->bind_param('sss', $adminUsername, $adminUsername, $adminPassword);
$authStmt->execute();
$authRes = $authStmt->get_result();
$approver = $authRes ? $authRes->fetch_assoc() : null;
$authStmt->close();

if (!$approver) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid Admin credentials. Approval denied.']);
    exit;
}

$approverRole = strtolower(trim($approver['role_name'] ?? ''));
$approverPerms = get_effective_permissions((int)$approver['role_id'], (int)$approver['department_id'], $approver['role_name'] ?? null, $approver['dept_name'] ?? null);
$canApprove = (
    strpos($approverRole, 'admin') !== false ||
    in_array('*', $approverPerms, true) ||
    in_array('action:pharmacy_remove_item', $approverPerms, true)
);

if (!$canApprove) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'This user does not have Admin approval permission to remove billed pharmacy items.']);
    exit;
}

$approvedBy = (int)$approver['id'];
$approverCode = $approver['user_code'] ?: $approver['name'];

// Ensure audit table exists before transaction
$conn->query("CREATE TABLE IF NOT EXISTS `pharmacy_item_removals` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `medical_session_id` INT NOT NULL,
  `pharmacy_session_id` INT NOT NULL,
  `original_pharmacy_data_id` INT NOT NULL,
  `patient_id` INT NOT NULL,
  `medicine_id` INT NOT NULL,
  `medicine_name` VARCHAR(255) NOT NULL,
  `qty_removed` DOUBLE NOT NULL,
  `original_cost` DOUBLE NOT NULL,
  `discount_percent` DOUBLE NOT NULL DEFAULT 0,
  `removed_value` DOUBLE NOT NULL,
  `bill_total_before` DOUBLE NOT NULL,
  `bill_total_after` DOUBLE NOT NULL,
  `print_status_id` INT NOT NULL,
  `stock_restored` TINYINT(1) NOT NULL DEFAULT 1,
  `restored_stock_id` INT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `requested_by` INT NOT NULL,
  `approved_by` INT NOT NULL,
  `removed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pir_removed_at` (`removed_at`),
  KEY `idx_pir_med_session` (`medical_session_id`),
  KEY `idx_pir_medicine` (`medicine_id`),
  KEY `idx_pir_approved_by` (`approved_by`),
  KEY `idx_pir_requested_by` (`requested_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

$conn->begin_transaction();

try {
    // 2. Lock and load target pharmacy_data row
    $stmt = $conn->prepare("
        SELECT
            pd.id,
            pd.pharmacy_session_id,
            pd.medicine_id,
            pd.total_qt,
            pd.cost,
            pd.discount_percent,
            pd.discounted_price,
            ps.medical_session_id,
            ps.print_status_id,
            ms.patient_id,
            COALESCE(m.name, 'General Prescription Item') AS medicine_name
        FROM pharmacy_data pd
        JOIN pharmacy_session ps ON ps.id = pd.pharmacy_session_id
        JOIN medical_session ms ON ms.id = ps.medical_session_id
        LEFT JOIN medicine m ON m.id = pd.medicine_id
        WHERE pd.id = ?
        LIMIT 1
        FOR UPDATE
    ");
    $stmt->bind_param('i', $pharmacyDataId);
    $stmt->execute();
    $res = $stmt->get_result();
    $item = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$item) {
        throw new Exception('Item not found or already removed.');
    }

    $medicalSessionId = (int)$item['medical_session_id'];
    $pharmacySessionId = (int)$item['pharmacy_session_id'];
    $printStatusId = (int)$item['print_status_id'];
    $patientId = (int)$item['patient_id'];
    $medicineId = (int)$item['medicine_id'];
    $medicineName = $item['medicine_name'];
    $qtyRemoved = (float)$item['total_qt'];
    $originalCost = (float)$item['cost'];
    $discountPercent = (float)$item['discount_percent'];
    $dPrice = (float)$item['discounted_price'];
    $removedValue = $dPrice > 0 ? $dPrice : $originalCost;

    // 3. STRICT CUTOFF: Block if Cashier has already settled this bill
    $cashChk = $conn->prepare("SELECT id FROM cashier WHERE medical_session_id = ? LIMIT 1 FOR UPDATE");
    $cashChk->bind_param('i', $medicalSessionId);
    $cashChk->execute();
    $cashRes = $cashChk->get_result();
    $isSettled = ($cashRes && $cashRes->num_rows > 0);
    $cashChk->close();

    if ($isSettled) {
        $conn->rollback();
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'cashier_settled' => true,
            'error' => "Bill #$medicalSessionId has already been settled at the Cashier. It can no longer be edited from Pharmacy."
        ]);
        $conn->close();
        exit;
    }

    // 4. Calculate bill total BEFORE removal
    $sumStmt = $conn->prepare("SELECT COALESCE(SUM(IF(discounted_price > 0, discounted_price, cost)), 0) AS total FROM pharmacy_data WHERE pharmacy_session_id = ?");
    $sumStmt->bind_param('i', $pharmacySessionId);
    $sumStmt->execute();
    $billTotalBefore = (float)($sumStmt->get_result()->fetch_assoc()['total'] ?? 0);
    $sumStmt->close();

    // 5. Restore stock quantity (skip for Quotation-only print_status_id = 2)
    $stockRestored = 0;
    $restoredStockId = null;
    if ($printStatusId !== 2 && $medicineId > 0 && $qtyRemoved > 0) {
        $findStock = $conn->prepare("
            SELECT id, quantity
            FROM stock
            WHERE medicine_id = ?
            ORDER BY (expire_date >= CURDATE()) DESC, expire_date ASC, id DESC
            LIMIT 1
            FOR UPDATE
        ");
        $findStock->bind_param('i', $medicineId);
        $findStock->execute();
        $stockRow = $findStock->get_result()->fetch_assoc();
        $findStock->close();

        if ($stockRow) {
            $restoredStockId = (int)$stockRow['id'];
            $newStockQty = (float)$stockRow['quantity'] + $qtyRemoved;
            $updStock = $conn->prepare("UPDATE stock SET quantity = ? WHERE id = ?");
            $updStock->bind_param('di', $newStockQty, $restoredStockId);
            if (!$updStock->execute()) {
                throw new Exception('Failed to restore stock quantity: ' . $updStock->error);
            }
            $updStock->close();
        } else {
            $unitCost = $qtyRemoved > 0 ? ($originalCost / $qtyRemoved) : 0.0;
            $expFallback = '2099-12-31';
            $insStock = $conn->prepare("INSERT INTO stock (medicine_id, cost, quantity, expire_date) VALUES (?, ?, ?, ?)");
            $insStock->bind_param('idds', $medicineId, $unitCost, $qtyRemoved, $expFallback);
            if (!$insStock->execute()) {
                throw new Exception('Failed to create fallback stock batch: ' . $insStock->error);
            }
            $restoredStockId = (int)$insStock->insert_id;
            $insStock->close();
        }
        $stockRestored = 1;
    }

    // 6. Delete the item from pharmacy_data
    $delStmt = $conn->prepare("DELETE FROM pharmacy_data WHERE id = ?");
    $delStmt->bind_param('i', $pharmacyDataId);
    if (!$delStmt->execute()) {
        throw new Exception('Failed to delete item from bill: ' . $delStmt->error);
    }
    $delStmt->close();

    // 7. Calculate bill total AFTER removal
    $sumAfterStmt = $conn->prepare("SELECT COALESCE(SUM(IF(discounted_price > 0, discounted_price, cost)), 0) AS total FROM pharmacy_data WHERE pharmacy_session_id = ?");
    $sumAfterStmt->bind_param('i', $pharmacySessionId);
    $sumAfterStmt->execute();
    $billTotalAfter = (float)($sumAfterStmt->get_result()->fetch_assoc()['total'] ?? 0);
    $sumAfterStmt->close();

    // 8. Record removal audit snapshot
    $insAudit = $conn->prepare("
        INSERT INTO pharmacy_item_removals (
            medical_session_id, pharmacy_session_id, original_pharmacy_data_id,
            patient_id, medicine_id, medicine_name,
            qty_removed, original_cost, discount_percent, removed_value,
            bill_total_before, bill_total_after, print_status_id,
            stock_restored, restored_stock_id, reason, requested_by, approved_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $insAudit->bind_param(
        'iiiiisddddddiiisii',
        $medicalSessionId, $pharmacySessionId, $pharmacyDataId,
        $patientId, $medicineId, $medicineName,
        $qtyRemoved, $originalCost, $discountPercent, $removedValue,
        $billTotalBefore, $billTotalAfter, $printStatusId,
        $stockRestored, $restoredStockId, $reason, $requestedBy, $approvedBy
    );
    if (!$insAudit->execute()) {
        throw new Exception('Failed to log item removal audit: ' . $insAudit->error);
    }
    $removalId = (int)$insAudit->insert_id;
    $insAudit->close();

    $conn->commit();

    // Log to centralized system audit_logs
    log_activity(
        'PHARMACY_ITEM_REMOVED',
        'PHARMACY',
        "Removed '$medicineName' (Qty: $qtyRemoved, Value: Rs. " . number_format($removedValue, 2) . ") from Bill #$medicalSessionId. Approved by $approverCode. Reason: $reason",
        [
            'record_id' => $medicalSessionId,
            'record_title' => $medicineName,
            'old' => ['bill_total' => $billTotalBefore, 'item' => $medicineName, 'qty' => $qtyRemoved, 'value' => $removedValue],
            'new' => ['bill_total' => $billTotalAfter, 'stock_restored' => (bool)$stockRestored, 'approved_by' => $approverCode]
        ]
    );

    echo json_encode([
        'success' => true,
        'removal_id' => $removalId,
        'serial' => $medicalSessionId,
        'medicine_name' => $medicineName,
        'qty_restored' => $stockRestored ? $qtyRemoved : 0,
        'stock_restored' => (bool)$stockRestored,
        'removed_value' => round($removedValue, 2),
        'bill_total_before' => round($billTotalBefore, 2),
        'bill_total_after' => round($billTotalAfter, 2),
        'approved_by' => $approverCode,
        'message' => "Removed '$medicineName' from Bill #$medicalSessionId." . ($stockRestored ? " Stock restored (+$qtyRemoved)." : " (Quotation - no stock change).")
    ]);
} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
?>
