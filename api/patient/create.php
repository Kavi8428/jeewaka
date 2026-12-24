<?php
include '../../connection.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    $data = $_POST;
}

$name = mb_strtoupper(preg_replace('/\s+/', ' ', trim($data['name'] ?? '')), 'UTF-8');
$dob = trim($data['dob'] ?? '');
$gender = (int)($data['gender'] ?? 0);
$tel = trim($data['tel'] ?? '');
$loyalty_card_number = trim($data['loyalty_card_number'] ?? '');
$allergy_ids = $data['allergy_ids'] ?? [];
$condition_ids = $data['condition_ids'] ?? [];

if (empty($name) || empty($dob) || empty($gender) || empty($tel)) {
    echo json_encode(["success" => false, "message" => "Name, DOB, Gender, and Telephone are required"]);
    exit;
}

$conn->begin_transaction();

try {
    // Check if loyalty card already exists
    if (!empty($loyalty_card_number)) {
        $stmt_check = $conn->prepare("SELECT id FROM patient WHERE loyalty_card_number = ? AND status = 1");
        $stmt_check->bind_param("s", $loyalty_card_number);
        $stmt_check->execute();
        if ($stmt_check->get_result()->num_rows > 0) {
            throw new Exception("NFC Card Number is already assigned to another patient");
        }
        $stmt_check->close();
    }

    $stmt = $conn->prepare("INSERT INTO patient (name, dob, gender, tel, loyalty_card_number, status) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->bind_param("ssiss", $name, $dob, $gender, $tel, $loyalty_card_number);
    $stmt->execute();
    $patient_id = $stmt->insert_id;
    $stmt->close();

    // Insert allergies
    if (is_array($allergy_ids) && count($allergy_ids) > 0) {
        $stmt_a = $conn->prepare("INSERT INTO patient_allergy (patient_id, allergy_id) VALUES (?, ?)");
        foreach ($allergy_ids as $aid) {
            $aid = (int)$aid;
            if ($aid > 0) {
                $stmt_a->bind_param("ii", $patient_id, $aid);
                $stmt_a->execute();
            }
        }
        $stmt_a->close();
    }

    // Insert conditions
    if (is_array($condition_ids) && count($condition_ids) > 0) {
        $stmt_c = $conn->prepare("INSERT INTO patient_medical_history (patient_id, condition_id) VALUES (?, ?)");
        foreach ($condition_ids as $cid) {
            $cid = (int)$cid;
            if ($cid > 0) {
                $stmt_c->bind_param("ii", $patient_id, $cid);
                $stmt_c->execute();
            }
        }
        $stmt_c->close();
    }

    $conn->commit();
    echo json_encode(["success" => true, "patient_id" => $patient_id, "message" => "Patient registered successfully"]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}

$conn->close();
?>
