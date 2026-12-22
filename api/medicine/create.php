<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../../connection.php';

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$response = ['success' => true];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $brand_ids = isset($_POST['brand_ids']) && is_array($_POST['brand_ids']) ? $_POST['brand_ids'] : [];
    $rep_ids = isset($_POST['rep_ids']) && is_array($_POST['rep_ids']) ? $_POST['rep_ids'] : [];
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;

    if (empty($name)) {
        echo json_encode(["success" => false, "error" => "Medicine name is required."]);
        exit;
    }

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("INSERT INTO medicine (name, description, status) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $name, $description, $status);
        if (!$stmt->execute()) {
            throw new Exception("Error inserting medicine: " . $stmt->error);
        }
        $medicine_id = $conn->insert_id;
        $stmt->close();

        if (!empty($brand_ids)) {
            $stmtBrand = $conn->prepare("INSERT IGNORE INTO medicine_brand (medicine_id, brand_id) VALUES (?, ?)");
            foreach ($brand_ids as $brand_id) {
                $b_id = (int)$brand_id;
                if ($b_id > 0) {
                    $stmtBrand->bind_param("ii", $medicine_id, $b_id);
                    if (!$stmtBrand->execute()) {
                        throw new Exception("Error inserting brand link: " . $stmtBrand->error);
                    }
                }
            }
            $stmtBrand->close();
        }

        if (!empty($rep_ids)) {
            $stmtRep = $conn->prepare("INSERT IGNORE INTO rep_item (medi_id, rep_id) VALUES (?, ?)");
            foreach ($rep_ids as $rep_id) {
                $r_id = (int)$rep_id;
                if ($r_id > 0) {
                    $stmtRep->bind_param("ii", $medicine_id, $r_id);
                    if (!$stmtRep->execute()) {
                        throw new Exception("Error inserting rep link: " . $stmtRep->error);
                    }
                }
            }
            $stmtRep->close();
        }

        $conn->commit();
        $response['id'] = $medicine_id;
    } catch (Throwable $e) {
        $conn->rollback();
        $response['success'] = false;
        $response['error'] = $e->getMessage();
    }
} else {
    $response['success'] = false;
    $response['error'] = "Invalid request method.";
}

echo json_encode($response);
if (isset($conn) && $conn) {
    $conn->close();
}
?>
