<?php
// api/grn/next-id.php
require_once '../../connection.php';

header('Content-Type: application/json');

try {
    $nextId = null;
    $res = $conn->query("SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'grn'");
    if ($res && $row = $res->fetch_assoc()) {
        $nextId = $row['AUTO_INCREMENT'] ? (int)$row['AUTO_INCREMENT'] : null;
    }
    
    if (!$nextId) {
        $res = $conn->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_id FROM grn");
        if ($res && $row = $res->fetch_assoc()) {
            $nextId = (int)$row['next_id'];
        }
    }

    echo json_encode(['success' => true, 'next_id' => $nextId ?? 1]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

$conn->close();
