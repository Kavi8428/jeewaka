<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../../connection.php';

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    echo json_encode(["success" => false, "error" => "Invalid medicine ID."]);
    exit;
}

$response = [
    'success' => true,
    'medicine' => null,
    'brands' => [],
    'reps' => [],
    'stock_history' => []
];

try {
    // Medicine info
    $sqlMed = "SELECT id, name, description as category, status FROM medicine WHERE id = $id";
    $resMed = $conn->query($sqlMed);
    if ($resMed && $row = $resMed->fetch_assoc()) {
        $response['medicine'] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'category' => $row['category'],
            'status' => (int)$row['status']
        ];
    } else {
        throw new Exception("Medicine not found");
    }

    // Brands
    $sqlBrands = "SELECT mb.id, mb.name FROM medicine_brand m_b JOIN medi_brand mb ON m_b.brand_id = mb.id WHERE m_b.medicine_id = $id ORDER BY mb.name ASC";
    $resBrands = $conn->query($sqlBrands);
    if ($resBrands) {
        while ($row = $resBrands->fetch_assoc()) {
            $response['brands'][] = [
                'id' => (int)$row['id'],
                'name' => $row['name']
            ];
        }
    }

    // Reps
    $sqlReps = "SELECT mr.id, mr.name, mr.tel, mr.code FROM rep_item ri JOIN medi_rep mr ON ri.rep_id = mr.id WHERE ri.medi_id = $id ORDER BY mr.name ASC";
    $resReps = $conn->query($sqlReps);
    if ($resReps) {
        while ($row = $resReps->fetch_assoc()) {
            $response['reps'][] = [
                'id' => (int)$row['id'],
                'name' => $row['name'],
                'tel' => $row['tel'],
                'code' => $row['code']
            ];
        }
    }

    // Stock History
    $sqlStock = "
        SELECT s.id, s.cost, s.quantity, s.expire_date, s.created_at, gi.grn_id, g.inv_number
        FROM stock s
        LEFT JOIN grn_items gi ON s.grn_item_id = gi.id
        LEFT JOIN grn g ON gi.grn_id = g.id
        WHERE s.medicine_id = $id
        ORDER BY s.created_at DESC
    ";
    $resStock = $conn->query($sqlStock);
    if ($resStock) {
        while ($row = $resStock->fetch_assoc()) {
            $response['stock_history'][] = [
                'id' => (int)$row['id'],
                'grn_id' => $row['grn_id'] ? (int)$row['grn_id'] : null,
                'inv_number' => $row['inv_number'] ?? null,
                'cost' => (float)$row['cost'],
                'quantity' => (float)$row['quantity'],
                'expire_date' => $row['expire_date'],
                'created_at' => $row['created_at']
            ];
        }
    }

} catch (Throwable $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
if (isset($conn) && $conn) {
    $conn->close();
}
?>
