<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../../connection.php';

// GET: fetch sponsors for a rep
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rep_id = isset($_GET['rep_id']) ? (int)$_GET['rep_id'] : 0;
    if ($rep_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid ID']);
        exit;
    }

    $response = ['success' => true, 'data' => []];
    try {
        $stmt = $conn->prepare("SELECT * FROM medi_rep_sponsor WHERE rep_id = ? ORDER BY date DESC");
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

// POST: insert or update sponsor
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }
    
    $action = isset($input['action']) ? $input['action'] : 'save';

    // Toggle status of a sponsor record
    if ($action === 'toggle_status') {
        $id = isset($input['id']) ? (int)$input['id'] : 0;
        $status = isset($input['status']) ? (int)$input['status'] : 0;
        if ($id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid ID']);
            exit;
        }
        $response = ['success' => true];
        try {
            $stmt = $conn->prepare("UPDATE medi_rep_sponsor SET status = ? WHERE id = ?");
            $stmt->bind_param("ii", $status, $id);
            if (!$stmt->execute()) {
                throw new Exception("Failed to update sponsor status.");
            }
            $stmt->close();
        } catch (Throwable $e) {
            $response['success'] = false;
            $response['error'] = $e->getMessage();
        }
        echo json_encode($response);
        exit;
    }

    // Delete a sponsor record
    if ($action === 'delete') {
        $id = isset($input['id']) ? (int)$input['id'] : 0;
        if ($id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid ID']);
            exit;
        }
        $response = ['success' => true];
        try {
            $stmt = $conn->prepare("DELETE FROM medi_rep_sponsor WHERE id = ?");
            $stmt->bind_param("i", $id);
            if (!$stmt->execute()) {
                throw new Exception("Failed to delete sponsor record.");
            }
            $stmt->close();
        } catch (Throwable $e) {
            $response['success'] = false;
            $response['error'] = $e->getMessage();
        }
        echo json_encode($response);
        exit;
    }
    
    // Save (insert) a sponsor record
    if ($action === 'save') {
        $rep_id = isset($input['rep_id']) ? (int)$input['rep_id'] : 0;
        $date = isset($input['date']) ? $input['date'] : '';
        $value = isset($input['value']) ? (float)$input['value'] : 0;
        $due_date = isset($input['due_date']) ? $input['due_date'] : '';
        $description = isset($input['description']) ? trim($input['description']) : '';
        $status = isset($input['status']) ? (int)$input['status'] : 1;

        if ($rep_id <= 0 || $date === '' || $due_date === '') {
            echo json_encode(['success' => false, 'error' => 'Rep ID, date, and due date are required.']);
            exit;
        }

        $response = ['success' => true];
        try {
            $stmt = $conn->prepare("INSERT INTO medi_rep_sponsor (rep_id, date, value, due_date, status, description) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isdsis", $rep_id, $date, $value, $due_date, $status, $description);
            if ($stmt->execute()) {
                $response['id'] = $stmt->insert_id;
            } else {
                throw new Exception("Failed to insert sponsor record.");
            }
            $stmt->close();
        } catch (Throwable $e) {
            $response['success'] = false;
            $response['error'] = $e->getMessage();
        }
        echo json_encode($response);
        exit;
    }
}

echo json_encode(["success" => false, "error" => "Invalid request method"]);
?>
