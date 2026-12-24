<?php
require_once __DIR__ . '/../../connection.php';
header('Content-Type: application/json');


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$postData = file_get_contents('php://input');
$data = json_decode($postData, true);

if (empty($data) || empty($data['generalData']) || empty($data['medicationData'])) {
    echo json_encode(['success' => false, 'message' => 'No data received.']);
    exit();
}

$conn->begin_transaction();

try {
    $general = $data['generalData'][0];
    $medicalSessionId = intval($general['serial']);
    $statusText = $general['status']; // 'PAYMENT' or 'QUOTATION' or 'QUOTATION & PAYMENT'
    $nurseUserCode = $general['nurseCode'];

    // Find nurse user id by user_code
    $nurseId = 1; // default fallback
    $nurseStmt = $conn->prepare("SELECT id FROM user WHERE user_code = ? LIMIT 1");
    if ($nurseStmt) {
        $nurseStmt->bind_param("s", $nurseUserCode);
        $nurseStmt->execute();
        $res = $nurseStmt->get_result();
        if ($row = $res->fetch_assoc()) {
            $nurseId = intval($row['id']);
        }
        $nurseStmt->close();
    }

    // Determine print_status_id:
    // 1: PAYMENT (Payment Only)
    // 2: QUOTATION (Quotation Only)
    // 3: QUOTATION & PAYMENT (Quotation and Payment / Sale Print)
    $printStatusId = 2; // Default to Quotation
    if ($statusText === 'PAYMENT') {
        $printStatusId = 1;
    } elseif ($statusText === 'QUOTATION & PAYMENT') {
        $printStatusId = 3;
    }

    // Check if pharmacy_session already exists for this medical_session_id
    $checkStmt = $conn->prepare("SELECT id FROM pharmacy_session WHERE medical_session_id = ? LIMIT 1");
    $checkStmt->bind_param("i", $medicalSessionId);
    $checkStmt->execute();
    $checkRes = $checkStmt->get_result();
    
    if ($row = $checkRes->fetch_assoc()) {
        $pharmacySessionId = intval($row['id']);
        // Update nurse & print status
        $updateSess = $conn->prepare("UPDATE pharmacy_session SET pharmacy_nurse_id = ?, print_status_id = ? WHERE id = ?");
        $updateSess->bind_param("iii", $nurseId, $printStatusId, $pharmacySessionId);
        $updateSess->execute();
        $updateSess->close();

        // Delete existing items for clean re-insertion
        $delData = $conn->prepare("DELETE FROM pharmacy_data WHERE pharmacy_session_id = ?");
        $delData->bind_param("i", $pharmacySessionId);
        $delData->execute();
        $delData->close();
    } else {
        // Insert new pharmacy_session
        $insSess = $conn->prepare("INSERT INTO pharmacy_session (medical_session_id, pharmacy_nurse_id, print_status_id) VALUES (?, ?, ?)");
        $insSess->bind_param("iii", $medicalSessionId, $nurseId, $printStatusId);
        $insSess->execute();
        $pharmacySessionId = $conn->insert_id;
        $insSess->close();
    }
    $checkStmt->close();

    $medicationData = $data['medicationData'];
    $totalPharmacyCharge = 0;

    foreach ($medicationData as $med) {
        $postedMedId = isset($med['medicine_id']) ? intval($med['medicine_id']) : 0;
        $fullNameStr = isset($med['name']) ? trim($med['name']) : '';
        $parts = explode(" - ", $fullNameStr);
        $brandOrGeneric = trim($parts[0]);
        $genericOrBrand = isset($parts[1]) ? trim($parts[1]) : '';

        // 0. Exact medicine_id match first (eliminates name/brand collisions)
        $medId = 0;
        if ($postedMedId > 0) {
            $idStmt = $conn->prepare("SELECT id FROM medicine WHERE id = ? LIMIT 1");
            $idStmt->bind_param("i", $postedMedId);
            $idStmt->execute();
            $idRes = $idStmt->get_result();
            if ($r = $idRes->fetch_assoc()) {
                $medId = intval($r['id']);
            }
            $idStmt->close();
        }

        // 1. Fallback: Exact (medicine name + brand name) match
        if ($medId === 0 && $genericOrBrand !== '') {
            $medStmt = $conn->prepare("
                SELECT m.id
                FROM medicine m
                JOIN medicine_brand mb ON mb.medicine_id = m.id
                JOIN medi_brand b ON b.id = mb.brand_id
                WHERE (m.name = ? AND b.name = ?) OR (b.name = ? AND m.name = ?)
                LIMIT 1
            ");
            $medStmt->bind_param("ssss", $brandOrGeneric, $genericOrBrand, $brandOrGeneric, $genericOrBrand);
            $medStmt->execute();
            $medRes = $medStmt->get_result();
            if ($r = $medRes->fetch_assoc()) {
                $medId = intval($r['id']);
            }
            $medStmt->close();
        }

        // 2. Fallback: exact medicine.name match
        if ($medId === 0) {
            $fbStmt = $conn->prepare("SELECT id FROM medicine WHERE name = ? OR name = ? LIMIT 1");
            $fbStmt->bind_param("ss", $brandOrGeneric, $genericOrBrand);
            $fbStmt->execute();
            $fbRes = $fbStmt->get_result();
            if ($r = $fbRes->fetch_assoc()) {
                $medId = intval($r['id']);
            }
            $fbStmt->close();
        }

        // 3. Last resort: exact brand name match
        if ($medId === 0) {
            $bStmt = $conn->prepare("SELECT mb.medicine_id AS id FROM medicine_brand mb JOIN medi_brand b ON b.id = mb.brand_id WHERE b.name = ? LIMIT 1");
            $bStmt->bind_param("s", $brandOrGeneric);
            $bStmt->execute();
            $bRes = $bStmt->get_result();
            if ($r = $bRes->fetch_assoc()) {
                $medId = intval($r['id']);
            }
            $bStmt->close();
        }

        if ($medId === 0) {
            $medId = 1; // Default fallback ID for unmapped custom items
        }

        $morning = floatval($med['morning']);
        $afternoon = floatval($med['noon']);
        $evening = floatval($med['evening']);
        $night = floatval($med['night']);
        $days = intval($med['days']);
        $totalQt = floatval($med['qty']);
        $cost = floatval($med['cost']);
        $discount = floatval($med['discount']);
        $dPrice = floatval($med['dPrice']);

        // For Quotation-only prints, store value as 1 (never reuse quotation prices)
        if ($printStatusId === 2) {
            $cost = 1.0;
            $discount = 0.0;
            $dPrice = 1.0;
        }

        $totalPharmacyCharge += $dPrice;

        // Insert into pharmacy_data
        $insData = $conn->prepare("INSERT INTO pharmacy_data (pharmacy_session_id, medicine_id, morning, afternoon, evening, night, days, total_qt, cost, discount_percent, discounted_price) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insData->bind_param("iiddddidddd", $pharmacySessionId, $medId, $morning, $afternoon, $evening, $night, $days, $totalQt, $cost, $discount, $dPrice);
        $insData->execute();
        $insData->close();

        // Atomically deduct stock quantity across batches in FEFO order (skip for QUOTATION only)
        if ($medId > 0 && $totalQt > 0 && $printStatusId !== 2) {
            $remQty = $totalQt;
            $batchStmt = $conn->prepare("SELECT id, quantity FROM stock WHERE medicine_id = ? AND quantity > 0 ORDER BY expire_date ASC, created_at ASC");
            $batchStmt->bind_param("i", $medId);
            $batchStmt->execute();
            $batchRes = $batchStmt->get_result();

            $updBatchStmt = $conn->prepare("UPDATE stock SET quantity = ? WHERE id = ?");

            while ($remQty > 0 && ($bRow = $batchRes->fetch_assoc())) {
                $bId = (int)$bRow['id'];
                $bQty = (float)$bRow['quantity'];

                if ($bQty <= $remQty) {
                    $remQty -= $bQty;
                    $newBQty = 0;
                } else {
                    $newBQty = $bQty - $remQty;
                    $remQty = 0;
                }

                $updBatchStmt->bind_param("di", $newBQty, $bId);
                $updBatchStmt->execute();
            }
            $updBatchStmt->close();
            $batchStmt->close();
        }
    }

    // Update cashier pharmacy_charge if record exists, or update medical_session
    $chkCashier = $conn->prepare("SELECT id FROM cashier WHERE medical_session_id = ? LIMIT 1");
    $chkCashier->bind_param("i", $medicalSessionId);
    $chkCashier->execute();
    $cashierRes = $chkCashier->get_result();

    if ($cashierRow = $cashierRes->fetch_assoc()) {
        $updCashier = $conn->prepare("UPDATE cashier SET pharmacy_charge = ? WHERE medical_session_id = ?");
        $updCashier->bind_param("di", $totalPharmacyCharge, $medicalSessionId);
        $updCashier->execute();
        $updCashier->close();
    }
    $chkCashier->close();

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Data saved successfully.']);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

$conn->close();
?>
