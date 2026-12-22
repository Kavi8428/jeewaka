<?php
session_start();
include '../../connection.php';

// Auth check
if (!isset($_SESSION["user_id"])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$user_id = $_SESSION["user_id"];
$sql = "SELECT fullName FROM system_user WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$fullName = "";
if ($row = $result->fetch_assoc()) {
    $fullName = $row["fullName"];
}
$stmt->close();

if (trim($fullName) !== 'RAVI  NANAYAKKARA') {
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $cutoff_date = isset($data['cutoff_date']) ? $data['cutoff_date'] : '';

    if (empty($cutoff_date) || strtotime($cutoff_date) === false) {
        echo json_encode(['success' => false, 'message' => 'Invalid date']);
        exit();
    }
    
    // Ensure the date is not in the future
    if (strtotime($cutoff_date) > time()) {
        echo json_encode(['success' => false, 'message' => 'Date cannot be in the future']);
        exit();
    }

    $deletedCounts = [];
    $tables = ['pharmacy', 'pharmacygeneraldata'];
    $conn->begin_transaction();

    try {
        foreach ($tables as $table) {
            // First get the count to be deleted
            $countQuery = "SELECT COUNT(*) as count FROM $table WHERE created_at < ?";
            $stmtCount = $conn->prepare($countQuery);
            $stmtCount->bind_param("s", $cutoff_date);
            $stmtCount->execute();
            $resultCount = $stmtCount->get_result();
            $count = $resultCount->fetch_assoc()['count'];
            $stmtCount->close();

            $deletedCounts[$table] = $count;

            // Then delete
            $deleteQuery = "DELETE FROM $table WHERE created_at < ?";
            $stmtDel = $conn->prepare($deleteQuery);
            $stmtDel->bind_param("s", $cutoff_date);
            $stmtDel->execute();
            $stmtDel->close();
        }
        $conn->commit();
        echo json_encode(['success' => true, 'counts' => $deletedCounts, 'message' => 'Database refreshed successfully']);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
