<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../../connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rep_id = isset($_GET['rep_id']) ? (int)$_GET['rep_id'] : 0;
    if ($rep_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid ID']);
        exit;
    }

    $response = ['success' => true, 'data' => []];
    try {
        $stmt = $conn->prepare("SELECT medi_id, status FROM rep_item WHERE rep_id = ?");
        $stmt->bind_param("i", $rep_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $response['data'][] = $row;
        }
        $stmt->close();
    } catch (Throwable $e) {
        $response['success'] = false;
        $response['error'] = $e->getMessage();
    }
    echo json_encode($response);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }

    $rep_id = isset($input['rep_id']) ? (int)$input['rep_id'] : 0;
    $medicines = isset($input['medicines']) && is_array($input['medicines']) ? $input['medicines'] : [];

    if ($rep_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid ID']);
        exit;
    }

    $response = ['success' => true];
    try {
        $conn->begin_transaction();

        // Delete old assignments
        $stmtDel = $conn->prepare("DELETE FROM rep_item WHERE rep_id = ?");
        $stmtDel->bind_param("i", $rep_id);
        $stmtDel->execute();
        $stmtDel->close();

        // Insert new assignments
        if (!empty($medicines)) {
            $stmtInsert = $conn->prepare("INSERT INTO rep_item (rep_id, medi_id, status) VALUES (?, ?, 1)");
            foreach ($medicines as $medi_id) {
                $m_id = (int)$medi_id;
                if ($m_id > 0) {
                    $stmtInsert->bind_param("ii", $rep_id, $m_id);
                    $stmtInsert->execute();
                }
            }
            $stmtInsert->close();
        }

        $conn->commit();
    } catch (Throwable $e) {
        if (isset($conn) && $conn->connect_errno === 0) {
            $conn->rollback();
        }
        $response['success'] = false;
        $response['error'] = $e->getMessage();
    }
    echo json_encode($response);
    exit;
}

echo json_encode(["success" => false, "error" => "Invalid request method"]);
?>
