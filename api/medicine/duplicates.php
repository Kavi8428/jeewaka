<?php
// api/medicine/duplicates.php - Find and delete duplicate medicines (Admin only)
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../../connection.php';
session_start();

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
    exit;
}

$userRole = $_SESSION['role_name'] ?? $_SESSION['user_level'] ?? $_SESSION['role'] ?? '';
if (strtolower($userRole) !== 'admin') {
    echo json_encode(['success' => false, 'error' => 'Permission denied. Only admins can access this.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $action = $input['action'] ?? ($_POST['action'] ?? 'delete');

    // Action: Auto-merge & delete all duplicate auto-created medicines (exact + "<name>-<brand>" suffix matches)
    if ($action === 'merge_auto') {
        $conn->query("SET FOREIGN_KEY_CHECKS = 0");
        $conn->query("DROP TABLE IF EXISTS tmp_med_dedup");
        $conn->query("CREATE TABLE tmp_med_dedup (dup_id INT PRIMARY KEY, keep_id INT NOT NULL)");

        // Pass 1: Normalized name match (strips ', \, and spaces) — auto-created/historical duplicate -> original medicine
        $ok1 = $conn->query("
            INSERT IGNORE INTO tmp_med_dedup (dup_id, keep_id)
            SELECT m.id AS dup_id, keep.keep_id
            FROM medicine m
            JOIN (
                SELECT UPPER(REPLACE(REPLACE(REPLACE(TRIM(name), '''', ''), '\\\\', ''), ' ', '')) AS norm_name,
                       COALESCE(
                           MIN(CASE WHEN description NOT IN ('Auto-created from GRN','Auto-created from Order Forecast','Historical GRN Item','Historical Order Forecast Item') THEN id END),
                           MIN(id)
                       ) AS keep_id
                FROM medicine
                GROUP BY norm_name
                HAVING COUNT(*) > 1
            ) keep ON UPPER(REPLACE(REPLACE(REPLACE(TRIM(m.name), '''', ''), '\\\\', ''), ' ', '')) = keep.norm_name
            WHERE m.id != keep.keep_id
              AND m.description IN ('Auto-created from GRN','Auto-created from Order Forecast','Historical GRN Item','Historical Order Forecast Item')
        ");

        // Pass 2: Migration Suffix Match ("<baseName>-<brand>" auto-created -> "<baseName>" real medicine)
        $ok2 = $conn->query("
            INSERT IGNORE INTO tmp_med_dedup (dup_id, keep_id)
            SELECT m.id AS dup_id, keep.keep_id
            FROM medicine m
            JOIN (
                SELECT UPPER(REPLACE(REPLACE(REPLACE(TRIM(name), '''', ''), '\\\\', ''), ' ', '')) AS norm_name,
                       MIN(id) AS keep_id
                FROM medicine
                WHERE description NOT IN ('Auto-created from GRN','Auto-created from Order Forecast','Historical GRN Item','Historical Order Forecast Item')
                GROUP BY norm_name
            ) keep ON UPPER(REPLACE(REPLACE(REPLACE(TRIM(SUBSTRING_INDEX(m.name, '-', 1)), '''', ''), '\\\\', ''), ' ', '')) = keep.norm_name
            WHERE m.id != keep.keep_id
              AND m.name LIKE '%-%'
              AND m.description IN ('Auto-created from GRN','Auto-created from Order Forecast','Historical GRN Item','Historical Order Forecast Item')
        ");

        if (!$ok1 || !$ok2) {
            $err = $conn->error;
            $conn->query("SET FOREIGN_KEY_CHECKS = 1");
            echo json_encode(['success' => false, 'error' => 'Failed to build duplicate map: ' . $err]);
            exit;
        }

        $cntRes = $conn->query("SELECT COUNT(*) AS cnt FROM tmp_med_dedup");
        $mergedCount = ($cntRes && $row = $cntRes->fetch_assoc()) ? (int)$row['cnt'] : 0;

        if ($mergedCount > 0) {
            $conn->query("UPDATE grn_items gi JOIN tmp_med_dedup d ON gi.medi_id = d.dup_id SET gi.medi_id = d.keep_id");
            $conn->query("UPDATE stock s JOIN tmp_med_dedup d ON s.medicine_id = d.dup_id SET s.medicine_id = d.keep_id");
            $conn->query("UPDATE order_forecast o JOIN tmp_med_dedup d ON o.medicine_id = d.dup_id SET o.medicine_id = d.keep_id");
            $conn->query("UPDATE rep_item ri JOIN tmp_med_dedup d ON ri.medi_id = d.dup_id SET ri.medi_id = d.keep_id");
            $conn->query("UPDATE pharmacy_data pd JOIN tmp_med_dedup d ON pd.medicine_id = d.dup_id SET pd.medicine_id = d.keep_id");
            $conn->query("DELETE mb FROM medicine_brand mb JOIN tmp_med_dedup d ON mb.medicine_id = d.dup_id");
            $conn->query("DELETE m FROM medicine m JOIN tmp_med_dedup d ON m.id = d.dup_id");
        }

        $conn->query("DROP TABLE IF EXISTS tmp_med_dedup");
        $conn->query("SET FOREIGN_KEY_CHECKS = 1");

        $totalRes = $conn->query("SELECT COUNT(*) AS cnt FROM medicine");
        $totalAfter = ($totalRes && $row = $totalRes->fetch_assoc()) ? (int)$row['cnt'] : 0;

        echo json_encode([
            'success' => true,
            'merged_count' => $mergedCount,
            'total_medicines_after' => $totalAfter,
            'message' => $mergedCount > 0
                ? "Safely merged & deleted {$mergedCount} auto-created duplicate medicine(s). Total medicines: {$totalAfter}."
                : 'No auto-created duplicate medicines found to merge.'
        ]);
        $conn->close();
        exit;
    }

    $ids = [];
    if (isset($input['ids']) && is_array($input['ids'])) {
        $ids = array_values(array_unique(array_filter(array_map('intval', $input['ids']), fn($v) => $v > 0)));
    } else {
        $singleId = isset($input['id']) ? (int)$input['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);
        if ($singleId > 0) $ids[] = $singleId;
    }

    if (empty($ids)) {
        echo json_encode(['success' => false, 'error' => 'Invalid medicine ID(s).']);
        exit;
    }

    $deletedIds = [];
    $errors = [];
    $stmt = $conn->prepare("DELETE FROM medicine WHERE id = ?");

    foreach ($ids as $delId) {
        try {
            $stmt->bind_param("i", $delId);
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $deletedIds[] = $delId;
            } else {
                $errors[] = "ID #$delId: " . ($stmt->error ?: 'Not found or referenced by stock/GRNs/prescriptions');
            }
        } catch (Throwable $e) {
            $errors[] = "ID #$delId: Cannot delete — it is still referenced by stock, GRNs, or prescriptions.";
        }
    }
    $stmt->close();
    $conn->close();

    if (empty($deletedIds)) {
        echo json_encode(['success' => false, 'error' => implode('; ', $errors)]);
    } else {
        echo json_encode([
            'success' => true,
            'deleted_ids' => $deletedIds,
            'errors' => $errors,
            'message' => count($deletedIds) . ' duplicate medicine(s) deleted.'
        ]);
    }
    exit;
}

// GET: Fetch all medicines with stock & GRN counts, then group potential duplicates
$sql = "SELECT 
            m.id,
            m.name,
            m.description AS category,
            m.status,
            COALESCE((SELECT GROUP_CONCAT(DISTINCT mb.name SEPARATOR ', ') 
                      FROM medicine_brand m_b 
                      JOIN medi_brand mb ON m_b.brand_id = mb.id 
                      WHERE m_b.medicine_id = m.id), '-') AS brand_names,
            COALESCE((SELECT SUM(s.quantity) FROM stock s WHERE s.medicine_id = m.id), 0) AS stock_qty,
            COALESCE((SELECT COUNT(*) FROM grn_items gi WHERE gi.medi_id = m.id), 0) AS grn_count
        FROM medicine m
        WHERE m.status = 1
        ORDER BY m.name ASC, m.id ASC";

$res = $conn->query($sql);
if (!$res) {
    echo json_encode(['success' => false, 'error' => 'Query failed: ' . $conn->error]);
    exit;
}

$all = [];
while ($row = $res->fetch_assoc()) {
    $row['id'] = (int)$row['id'];
    $row['stock_qty'] = (float)$row['stock_qty'];
    $row['grn_count'] = (int)$row['grn_count'];
    $all[] = $row;
}

// Group duplicates:
// 1. Exact case-insensitive / trimmed name matches
// 2. Prefix matches where a medicine name starts with "<baseName>-" (e.g. "AQ WASH 100G" and "AQ WASH 100G-AQUEOUS CREAM 10G")
$groups = [];
$byNorm = [];

foreach ($all as $item) {
    $norm = strtoupper(trim(preg_replace('/\s+/', ' ', $item['name'])));
    $byNorm[$norm][] = $item;
}

$usedIds = [];

// First pass: exact normalized name duplicates
foreach ($byNorm as $norm => $items) {
    if (count($items) > 1) {
        $groups[] = [
            'reason' => 'Exact Name Match',
            'base_name' => $items[0]['name'],
            'items' => $items
        ];
        foreach ($items as $it) {
            $usedIds[$it['id']] = true;
        }
    }
}

// Second pass: "<baseName>-<brand>" migration duplicates
foreach ($byNorm as $norm => $items) {
    $dashPos = strpos($norm, '-');
    if ($dashPos !== false && $dashPos >= 3) {
        $prefix = trim(substr($norm, 0, $dashPos));
        if (isset($byNorm[$prefix])) {
            $combined = [];
            foreach ($byNorm[$prefix] as $it) {
                if (!isset($usedIds[$it['id']])) {
                    $combined[] = $it;
                    $usedIds[$it['id']] = true;
                }
            }
            foreach ($items as $it) {
                if (!isset($usedIds[$it['id']])) {
                    $combined[] = $it;
                    $usedIds[$it['id']] = true;
                }
            }
            if (count($combined) > 1) {
                $groups[] = [
                    'reason' => 'Migration Suffix Match',
                    'base_name' => $byNorm[$prefix][0]['name'],
                    'items' => $combined
                ];
            }
        }
    }
}

echo json_encode([
    'success' => true,
    'total_groups' => count($groups),
    'groups' => $groups
]);

$conn->close();
