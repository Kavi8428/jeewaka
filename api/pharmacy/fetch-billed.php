<?php
// api/pharmacy/fetch-billed.php - Fetch unsettled (pending Cashier) billed pharmacy prescriptions
session_start();
require_once __DIR__ . '/../../connection.php';
require_once __DIR__ . '/../../dashboard/includes/access_control.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!isset($_SESSION['user_id']) || !can_access('page:pharmacy')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied.']);
    exit;
}

date_default_timezone_set('Asia/Colombo');

// Auto-bootstrap pharmacy_item_removals table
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

// DETAIL MODE: ?serial=<medical_session_id>
if (isset($_GET['serial']) && (int)$_GET['serial'] > 0) {
    $serial = (int)$_GET['serial'];

    // Fetch session header (ONLY if NOT settled at Cashier)
    $stmt = $conn->prepare("
        SELECT
            ps.id AS pharmacy_session_id,
            ps.medical_session_id AS serial,
            ps.print_status_id,
            ps.created_at,
            p.id AS patient_id,
            p.name AS patient_name,
            p.dob AS patient_dob,
            u_pn.user_code AS pharmacy_nurse_code,
            u_pn.name AS pharmacy_nurse_name,
            c.id AS cashier_id
        FROM pharmacy_session ps
        JOIN medical_session ms ON ms.id = ps.medical_session_id
        JOIN patient p ON p.id = ms.patient_id
        LEFT JOIN user u_pn ON u_pn.id = ps.pharmacy_nurse_id
        LEFT JOIN cashier c ON c.medical_session_id = ps.medical_session_id
        WHERE ps.medical_session_id = ?
        ORDER BY ps.id DESC
        LIMIT 1
    ");
    $stmt->bind_param('i', $serial);
    $stmt->execute();
    $res = $stmt->get_result();
    $header = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$header) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => "Billed prescription #$serial not found."]);
        exit;
    }

    if (!empty($header['cashier_id'])) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'cashier_settled' => true,
            'error' => "Bill #$serial has already been settled at the Cashier and cannot be modified from Pharmacy."
        ]);
        exit;
    }

    $psId = (int)$header['pharmacy_session_id'];

    // Active items in pharmacy_data
    $items = [];
    $currentTotal = 0.0;
    $itemStmt = $conn->prepare("
        SELECT
            pd.id,
            pd.medicine_id,
            pd.morning,
            pd.afternoon,
            pd.evening,
            pd.night,
            pd.days,
            pd.total_qt,
            pd.cost,
            pd.discount_percent,
            pd.discounted_price,
            COALESCE(m.name, 'General Prescription Item') AS medicine_name,
            COALESCE((
                SELECT b2.name
                FROM medicine_brand mb2
                JOIN medi_brand b2 ON b2.id = mb2.brand_id
                WHERE mb2.medicine_id = m.id
                ORDER BY mb2.id ASC LIMIT 1
            ), '') AS brand_name
        FROM pharmacy_data pd
        LEFT JOIN medicine m ON m.id = pd.medicine_id
        WHERE pd.pharmacy_session_id = ?
        ORDER BY pd.id ASC
    ");
    $itemStmt->bind_param('i', $psId);
    $itemStmt->execute();
    $itemRes = $itemStmt->get_result();
    while ($row = $itemRes->fetch_assoc()) {
        $dPrice = (float)$row['discounted_price'];
        $origCost = (float)$row['cost'];
        $effectiveVal = $dPrice > 0 ? $dPrice : $origCost;
        $qty = (float)$row['total_qt'];
        $currentTotal += $effectiveVal;

        $displayName = $row['medicine_name'];
        if (!empty($row['brand_name'])) {
            $displayName = $row['medicine_name'] . ' (' . $row['brand_name'] . ')';
        }

        $items[] = [
            'id' => (int)$row['id'],
            'medicine_id' => (int)$row['medicine_id'],
            'medicine_name' => $row['medicine_name'],
            'brand_name' => $row['brand_name'],
            'display_name' => $displayName,
            'qty' => $qty,
            'unit_price' => $qty > 0 ? round($origCost / $qty, 2) : 0.0,
            'cost' => $origCost,
            'discount_percent' => (float)$row['discount_percent'],
            'discounted_price' => $dPrice,
            'line_total' => $effectiveVal
        ];
    }
    $itemStmt->close();

    // Previously removed items for this serial
    $removed = [];
    $remStmt = $conn->prepare("
        SELECT
            pir.*,
            COALESCE(u_req.user_code, '') AS requested_by_code,
            COALESCE(u_req.name, 'Unknown') AS requested_by_name,
            COALESCE(u_app.user_code, '') AS approved_by_code,
            COALESCE(u_app.name, 'Unknown') AS approved_by_name
        FROM pharmacy_item_removals pir
        LEFT JOIN user u_req ON u_req.id = pir.requested_by
        LEFT JOIN user u_app ON u_app.id = pir.approved_by
        WHERE pir.medical_session_id = ?
        ORDER BY pir.removed_at DESC, pir.id DESC
    ");
    $remStmt->bind_param('i', $serial);
    $remStmt->execute();
    $remRes = $remStmt->get_result();
    while ($r = $remRes->fetch_assoc()) {
        $removed[] = [
            'id' => (int)$r['id'],
            'medicine_name' => $r['medicine_name'],
            'qty_removed' => (float)$r['qty_removed'],
            'removed_value' => (float)$r['removed_value'],
            'bill_total_before' => (float)$r['bill_total_before'],
            'bill_total_after' => (float)$r['bill_total_after'],
            'stock_restored' => (int)$r['stock_restored'],
            'reason' => $r['reason'],
            'requested_by' => $r['requested_by_code'] ?: $r['requested_by_name'],
            'approved_by' => $r['approved_by_code'] ?: $r['approved_by_name'],
            'removed_at' => $r['removed_at']
        ];
    }
    $remStmt->close();

    $statusMap = [1 => 'PAYMENT', 2 => 'QUOTATION', 3 => 'SALE PRINT'];
    echo json_encode([
        'success' => true,
        'header' => [
            'pharmacy_session_id' => $psId,
            'serial' => (int)$header['serial'],
            'patient_id' => (int)$header['patient_id'],
            'patient_name' => $header['patient_name'],
            'print_status_id' => (int)$header['print_status_id'],
            'print_status_label' => $statusMap[(int)$header['print_status_id']] ?? 'SALE PRINT',
            'pharmacy_nurse_code' => $header['pharmacy_nurse_code'] ?: $header['pharmacy_nurse_name'],
            'created_at' => $header['created_at'],
            'current_total' => round($currentTotal, 2)
        ],
        'items' => $items,
        'removed_items' => $removed
    ]);
    $conn->close();
    exit;
}

// LIST MODE: ?date=YYYY-MM-DD&search=...
$date = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($_GET['date'])) ? trim($_GET['date']) : date('Y-m-d');
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$where = ["DATE(ps.created_at) = ?", "c.id IS NULL"];
$params = [$date];
$types = 's';

if ($search !== '') {
    $cleanNum = ltrim($search, '#');
    if (ctype_digit($cleanNum)) {
        $where[] = "(ps.medical_session_id = ? OR p.name LIKE ?)";
        $params[] = (int)$cleanNum;
        $params[] = '%' . $search . '%';
        $types .= 'is';
    } else {
        $where[] = "p.name LIKE ?";
        $params[] = '%' . $search . '%';
        $types .= 's';
    }
}

$whereSql = implode(' AND ', $where);

$sql = "
    SELECT
        ps.id AS pharmacy_session_id,
        ps.medical_session_id AS serial,
        ps.print_status_id,
        ps.created_at,
        p.name AS patient_name,
        (SELECT COUNT(*) FROM pharmacy_data pd WHERE pd.pharmacy_session_id = ps.id) AS item_count,
        COALESCE((
            SELECT SUM(IF(pd.discounted_price > 0, pd.discounted_price, pd.cost))
            FROM pharmacy_data pd
            WHERE pd.pharmacy_session_id = ps.id
        ), 0) AS current_total,
        (SELECT COUNT(*) FROM pharmacy_item_removals pir WHERE pir.medical_session_id = ps.medical_session_id) AS removed_count
    FROM pharmacy_session ps
    INNER JOIN (
        SELECT medical_session_id, MAX(id) AS max_ps_id
        FROM pharmacy_session
        GROUP BY medical_session_id
    ) latest_ps ON latest_ps.max_ps_id = ps.id
    JOIN medical_session ms ON ms.id = ps.medical_session_id
    JOIN patient p ON p.id = ms.patient_id
    LEFT JOIN cashier c ON c.medical_session_id = ps.medical_session_id
    WHERE $whereSql
    ORDER BY ps.medical_session_id DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$statusMap = [1 => 'PAYMENT', 2 => 'QUOTATION', 3 => 'SALE PRINT'];
$bills = [];
while ($row = $res->fetch_assoc()) {
    $psStatus = (int)$row['print_status_id'];
    $bills[] = [
        'pharmacy_session_id' => (int)$row['pharmacy_session_id'],
        'serial' => (int)$row['serial'],
        'patient_name' => $row['patient_name'],
        'print_status_id' => $psStatus,
        'print_status_label' => $statusMap[$psStatus] ?? 'SALE PRINT',
        'item_count' => (int)$row['item_count'],
        'current_total' => (float)$row['current_total'],
        'removed_count' => (int)$row['removed_count'],
        'created_at' => $row['created_at']
    ];
}
$stmt->close();
$conn->close();

echo json_encode([
    'success' => true,
    'date' => $date,
    'data' => $bills
]);
?>
