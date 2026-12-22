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

    // 2. Medicine-level update by medicine_id (adjusts latest batch or creates/updates stock)
    if (isset($data['medicine_id'])) {
        $medicineId = (int)$data['medicine_id'];
        $newQty = max(0, (float)$data['quantity']);

        // Check if there is an existing stock row
        $checkStmt = $conn->prepare("SELECT id FROM stock WHERE medicine_id = ? ORDER BY created_at DESC LIMIT 1");
        $checkStmt->bind_param("i", $medicineId);
        $checkStmt->execute();
        $checkRes = $checkStmt->get_result();

        if ($checkRes && $row = $checkRes->fetch_assoc()) {
            $existingStockId = (int)$row['id'];
            $checkStmt->close();

            $updStmt = $conn->prepare("UPDATE stock SET quantity = ? WHERE id = ?");
            $updStmt->bind_param("di", $newQty, $existingStockId);
            $updStmt->execute();
            $updStmt->close();
        } else {
            $checkStmt->close();
            // Insert a new stock record for this medicine
            $insStmt = $conn->prepare("INSERT INTO stock (medicine_id, cost, quantity, expire_date) VALUES (?, 0, ?, NULL)");
            $insStmt->bind_param("id", $medicineId, $newQty);
            $insStmt->execute();
            $insStmt->close();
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
