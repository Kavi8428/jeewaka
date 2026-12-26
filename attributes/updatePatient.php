<?php
include '../connection.php';
header('Content-Type: application/json');

if ($conn->connect_error) {
    die(json_encode(["status" => "error", "message" => "Connection failed: " . $conn->connect_error]));
}

date_default_timezone_set('Asia/Colombo');

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

if (!$data) {
    echo json_encode(["status" => "error", "message" => "Invalid JSON payload"]);
    exit();
}

$medicalSessionId = intval($data['serialNumber'] ?? 0);
$userCode = trim($data['userCode'] ?? '');
$doctorCode = trim($data['doctor'] ?? '');

$jd = floatval($data['jdInput'] ?? 0);
$jmc = floatval($data['jmcInput'] ?? 0);
$np = floatval($data['npInput'] ?? 0);
$total = floatval($data['totalInput'] ?? 0);
$received = floatval($data['receivedInput'] ?? 0);
$remain = floatval($data['remainInput'] ?? 0);
$card = floatval($data['card'] ?? 0);
$nextVisitDate = trim($data['nextVisitDateInput'] ?? '');
$medicalProblem = trim($data['medicalProblem'] ?? '');
$remarks = trim($data['remark'] ?? '');
$paymentMethodStr = trim($data['paymentMethod'] ?? 'cash');

if ($medicalSessionId <= 0) {
    echo json_encode(["status" => "error", "message" => "Invalid Medical Session ID"]);
    exit();
}

// 1. Resolve cashier_nurse_id from userCode
$cashierNurseId = 0;
$stmtUser = $conn->prepare("SELECT id FROM user WHERE user_code = ? OR name = ? LIMIT 1");
$stmtUser->bind_param("ss", $userCode, $userCode);
$stmtUser->execute();
$resUser = $stmtUser->get_result();
if ($rowUser = $resUser->fetch_assoc()) {
    $cashierNurseId = intval($rowUser['id']);
}
$stmtUser->close();

// 2. Resolve payment_method_id
$paymentMethodId = 1; // Default to cash
$stmtPm = $conn->prepare("SELECT id FROM payment_method WHERE LOWER(name) = LOWER(?) LIMIT 1");
$stmtPm->bind_param("s", $paymentMethodStr);
$stmtPm->execute();
$resPm = $stmtPm->get_result();
if ($rowPm = $resPm->fetch_assoc()) {
    $paymentMethodId = intval($rowPm['id']);
}
$stmtPm->close();

// 3. Resolve doctor_id if provided & update medical_session
if (!empty($doctorCode)) {
    $stmtDoc = $conn->prepare("SELECT id FROM user WHERE user_code = ? LIMIT 1");
    $stmtDoc->bind_param("s", $doctorCode);
    $stmtDoc->execute();
    $resDoc = $stmtDoc->get_result();
    if ($rowDoc = $resDoc->fetch_assoc()) {
        $docId = intval($rowDoc['id']);
        $stmtUpdMs = $conn->prepare("UPDATE medical_session SET doctor_id = ? WHERE id = ?");
        $stmtUpdMs->bind_param("ii", $docId, $medicalSessionId);
        $stmtUpdMs->execute();
        $stmtUpdMs->close();
    }
    $stmtDoc->close();
}

// Format date for nextVisitDate if empty
$nvdFormatted = !empty($nextVisitDate) ? date('Y-m-d', strtotime(str_replace('/', '-', $nextVisitDate))) : date('Y-m-d');

// 3b. Safety guard: if latest pharmacy_session is Quotation-only (print_status_id = 2), force JD = 0.5 (1 / 2)
$stmtPs = $conn->prepare("SELECT print_status_id FROM pharmacy_session WHERE medical_session_id = ? ORDER BY id DESC LIMIT 1");
if ($stmtPs) {
    $stmtPs->bind_param("i", $medicalSessionId);
    $stmtPs->execute();
    $resPs = $stmtPs->get_result();
    if ($rowPs = $resPs->fetch_assoc()) {
        if (intval($rowPs['print_status_id']) === 2) {
            $jd = 0.5;
            $total = $jd + $jmc + $np;
            $remain = max(0, $total - $received);
        }
    }
    $stmtPs->close();
}

// 4. Atomic check + update/insert inside a transaction to prevent duplicate cashier rows
$conn->begin_transaction();
try {
    $stmtCheck = $conn->prepare("SELECT id FROM cashier WHERE medical_session_id = ? LIMIT 1 FOR UPDATE");
$stmtCheck->bind_param("i", $medicalSessionId);
$stmtCheck->execute();
$resCheck = $stmtCheck->get_result();

if ($rowCheck = $resCheck->fetch_assoc()) {
    // UPDATE
    $cashierId = $rowCheck['id'];
    $stmtUpd = $conn->prepare("UPDATE cashier SET 
        cashier_nurse_id = ?, 
        pharmacy_charge = ?, 
        service_charge = ?, 
        not_paid_value = ?, 
        total = ?, 
        received = ?, 
        remain = ?, 
        payment_method_id = ?, 
        card_value = ?, 
        next_visit_date = ?, 
        medical_problem = ?, 
        remarks = ?, 
        status = 1 
        WHERE id = ?");
    $stmtUpd->bind_param(
        "iddddddidsssi", 
        $cashierNurseId, 
        $jd, 
        $jmc, 
        $np, 
        $total, 
        $received, 
        $remain, 
        $paymentMethodId, 
        $card, 
        $nvdFormatted, 
        $medicalProblem, 
        $remarks, 
        $cashierId
    );
    if ($stmtUpd->execute()) {
        echo json_encode(["status" => "success", "message" => "Cashier payment updated successfully"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Update failed: " . $conn->error]);
    }
    $stmtUpd->close();
} else {
    // INSERT
    $stmtIns = $conn->prepare("INSERT INTO cashier (
        medical_session_id, 
        cashier_nurse_id, 
        pharmacy_charge, 
        service_charge, 
        not_paid_value, 
        total, 
        received, 
        remain, 
        payment_method_id, 
        card_value, 
        next_visit_date, 
        medical_problem, 
        remarks, 
        status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
    $stmtIns->bind_param(
        "iiddddddidsss", 
        $medicalSessionId, 
        $cashierNurseId, 
        $jd, 
        $jmc, 
        $np, 
        $total, 
        $received, 
        $remain, 
        $paymentMethodId, 
        $card, 
        $nvdFormatted, 
        $medicalProblem, 
        $remarks
    );
    if ($stmtIns->execute()) {
        echo json_encode(["status" => "success", "message" => "Cashier payment saved successfully"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Insert failed: " . $conn->error]);
    }
    $stmtIns->close();
}

    $stmtCheck->close();
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
$conn->close();
?>
