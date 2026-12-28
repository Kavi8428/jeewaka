<?php
// api/reports/pharmacy-removals.php - Audit Report API for removed pharmacy billed items
session_start();
require_once __DIR__ . '/../../connection.php';
require_once __DIR__ . '/../../dashboard/includes/access_control.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!can_access('page:reports/pharmacy-removals')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied: You do not have permission to view this report.']);
    exit;
}

date_default_timezone_set('Asia/Colombo');

// Auto-bootstrap table so report works cleanly even before first removal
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

// DEEP BILL DETAIL MODE: ?serial=<medical_session_id>
if (isset($_GET['serial']) && (int)$_GET['serial'] > 0) {
    $serial = (int)$_GET['serial'];

    $removed = [];
    $stmt = $conn->prepare("
        SELECT
            pir.*,
            p.name AS patient_name,
            COALESCE(u_req.user_code, '') AS requested_by_code,
            COALESCE(u_req.name, 'Unknown') AS requested_by_name,
            COALESCE(u_app.user_code, '') AS approved_by_code,
            COALESCE(u_app.name, 'Unknown') AS approved_by_name
        FROM pharmacy_item_removals pir
        LEFT JOIN patient p ON p.id = pir.patient_id
        LEFT JOIN user u_req ON u_req.id = pir.requested_by
        LEFT JOIN user u_app ON u_app.id = pir.approved_by
        WHERE pir.medical_session_id = ?
        ORDER BY pir.removed_at ASC, pir.id ASC
    ");
    $stmt->bind_param('i', $serial);
    $stmt->execute();
    $res = $stmt->get_result();

    $patientName = '';
    $originalTotal = 0.0;
    $totalDeleted = 0.0;
    $finalAdjusted = 0.0;
    $first = true;
    $pharmacySessionId = 0;

    while ($row = $res->fetch_assoc()) {
        if ($first) {
            $patientName = $row['patient_name'] ?? '';
            $originalTotal = (float)$row['bill_total_before'];
            $pharmacySessionId = (int)$row['pharmacy_session_id'];
            $first = false;
        }
        $remVal = (float)$row['removed_value'];
        $totalDeleted += $remVal;
        $finalAdjusted = (float)$row['bill_total_after'];

        $removed[] = [
            'id' => (int)$row['id'],
            'medicine_name' => $row['medicine_name'],
            'qty_removed' => (float)$row['qty_removed'],
            'removed_value' => round($remVal / 2, 2),
            'bill_total_before' => round((float)$row['bill_total_before'] / 2, 2),
            'bill_total_after' => round((float)$row['bill_total_after'] / 2, 2),
            'stock_restored' => (int)$row['stock_restored'],
            'reason' => $row['reason'],
            'requested_by_code' => $row['requested_by_code'] ?: $row['requested_by_name'],
            'requested_by_name' => $row['requested_by_name'],
            'approved_by_code' => $row['approved_by_code'] ?: $row['approved_by_name'],
            'approved_by_name' => $row['approved_by_name'],
            'removed_at' => $row['removed_at']
        ];
    }
    $stmt->close();

    // Remaining active items on this bill
    $activeItems = [];
    if ($pharmacySessionId > 0) {
        $actStmt = $conn->prepare("
            SELECT
                pd.id,
                pd.total_qt,
                pd.cost,
                pd.discount_percent,
                pd.discounted_price,
                COALESCE(m.name, 'General Prescription Item') AS medicine_name
            FROM pharmacy_data pd
            LEFT JOIN medicine m ON m.id = pd.medicine_id
            WHERE pd.pharmacy_session_id = ?
            ORDER BY pd.id ASC
        ");
        $actStmt->bind_param('i', $pharmacySessionId);
        $actStmt->execute();
        $actRes = $actStmt->get_result();
        while ($a = $actRes->fetch_assoc()) {
            $eff = ((float)$a['discounted_price'] > 0) ? (float)$a['discounted_price'] : (float)$a['cost'];
            $activeItems[] = [
                'id' => (int)$a['id'],
                'medicine_name' => $a['medicine_name'],
                'qty' => (float)$a['total_qt'],
                'discount_percent' => (float)$a['discount_percent'],
                'line_total' => round($eff / 2, 2)
            ];
        }
        $actStmt->close();
    }

    echo json_encode([
        'success' => true,
        'serial' => $serial,
        'patient_name' => $patientName,
        'actual_bill' => round($originalTotal / 2, 2),
        'total_deleted' => round($totalDeleted / 2, 2),
        'adjusted_bill' => round($finalAdjusted / 2, 2),
        'removed_items' => $removed,
        'active_items' => $activeItems
    ]);
    $conn->close();
    exit;
}

// REPORT LIST MODE
$from = isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($_GET['from'])) ? trim($_GET['from']) : date('Y-m-01');
$to = isset($_GET['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($_GET['to'])) ? trim($_GET['to']) : date('Y-m-d');
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$approvedBy = isset($_GET['approved_by']) ? (int)$_GET['approved_by'] : 0;
$requestedBy = isset($_GET['requested_by']) ? (int)$_GET['requested_by'] : 0;

$where = ["DATE(pir.removed_at) BETWEEN ? AND ?"];
$params = [$from, $to];
$types = 'ss';

if ($approvedBy > 0) {
    $where[] = "pir.approved_by = ?";
    $params[] = $approvedBy;
    $types .= 'i';
}
if ($requestedBy > 0) {
    $where[] = "pir.requested_by = ?";
    $params[] = $requestedBy;
    $types .= 'i';
}
if ($search !== '') {
    $like = '%' . $search . '%';
    $cleanNum = ltrim($search, '#');
    if (ctype_digit($cleanNum)) {
        $where[] = "(pir.medical_session_id = ? OR p.name LIKE ? OR pir.medicine_name LIKE ? OR pir.reason LIKE ?)";
        $params[] = (int)$cleanNum;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= 'isss';
    } else {
        $where[] = "(p.name LIKE ? OR pir.medicine_name LIKE ? OR pir.reason LIKE ?)";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= 'sss';
    }
}

$whereSql = implode(' AND ', $where);

$sql = "
    SELECT
        pir.*,
        COALESCE(p.name, 'Unknown') AS patient_name,
        COALESCE(u_req.user_code, '') AS requested_by_code,
        COALESCE(u_req.name, 'Unknown') AS requested_by_name,
        COALESCE(u_app.user_code, '') AS approved_by_code,
        COALESCE(u_app.name, 'Unknown') AS approved_by_name
    FROM pharmacy_item_removals pir
    LEFT JOIN patient p ON p.id = pir.patient_id
    LEFT JOIN user u_req ON u_req.id = pir.requested_by
    LEFT JOIN user u_app ON u_app.id = pir.approved_by
    WHERE $whereSql
    ORDER BY pir.removed_at DESC, pir.id DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
$uniqueBills = [];
$totalQtyRestored = 0.0;
$totalRemovedValue = 0.0;
$statusMap = [1 => 'PAYMENT', 2 => 'QUOTATION', 3 => 'SALE PRINT'];

while ($r = $res->fetch_assoc()) {
    $serial = (int)$r['medical_session_id'];
    $uniqueBills[$serial] = true;
    $qty = (float)$r['qty_removed'];
    $remValDiv2 = (float)$r['removed_value'] / 2;

    if ((int)$r['stock_restored'] === 1) {
        $totalQtyRestored += $qty;
    }
    $totalRemovedValue += $remValDiv2;

    $rows[] = [
        'id' => (int)$r['id'],
        'serial' => $serial,
        'patient_name' => $r['patient_name'],
        'medicine_name' => $r['medicine_name'],
        'qty_removed' => $qty,
        'removed_value' => round($remValDiv2, 2),
        'bill_total_before' => round((float)$r['bill_total_before'] / 2, 2),
        'bill_total_after' => round((float)$r['bill_total_after'] / 2, 2),
        'print_status_id' => (int)$r['print_status_id'],
        'print_status_label' => $statusMap[(int)$r['print_status_id']] ?? 'SALE PRINT',
        'stock_restored' => (int)$r['stock_restored'],
        'reason' => $r['reason'],
        'requested_by' => (int)$r['requested_by'],
        'requested_by_code' => $r['requested_by_code'] ?: $r['requested_by_name'],
        'approved_by' => (int)$r['approved_by'],
        'approved_by_code' => $r['approved_by_code'] ?: $r['approved_by_name'],
        'removed_at' => $r['removed_at']
    ];
}
$stmt->close();

// Fetch filter options (admins & nurses who have appeared in removal logs)
$admins = [];
$admRes = $conn->query("SELECT DISTINCT u.id, u.user_code, u.name FROM user u LEFT JOIN role r ON r.id = u.role_id WHERE LOWER(r.name) LIKE '%admin%' ORDER BY u.user_code ASC, u.name ASC");
if ($admRes) {
    while ($u = $admRes->fetch_assoc()) {
        $admins[] = ['id' => (int)$u['id'], 'code' => $u['user_code'] ?: $u['name'], 'name' => $u['name']];
    }
}

$nurses = [];
$nRes = $conn->query("SELECT DISTINCT u.id, u.user_code, u.name FROM pharmacy_item_removals pir JOIN user u ON u.id = pir.requested_by ORDER BY u.user_code ASC, u.name ASC");
if ($nRes) {
    while ($u = $nRes->fetch_assoc()) {
        $nurses[] = ['id' => (int)$u['id'], 'code' => $u['user_code'] ?: $u['name'], 'name' => $u['name']];
    }
}

$conn->close();

echo json_encode([
    'success' => true,
    'from' => $from,
    'to' => $to,
    'summary' => [
        'total_removals' => count($rows),
        'bills_affected' => count($uniqueBills),
        'total_qty_restored' => round($totalQtyRestored, 2),
        'total_removed_value' => round($totalRemovedValue, 2)
    ],
    'filters' => [
        'admins' => $admins,
        'nurses' => $nurses
    ],
    'data' => $rows
]);
?>
