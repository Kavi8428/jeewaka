<?php
include '../../connection.php';
header('Content-Type: application/json');

// Gather data from POST request
$doctorId = isset($_POST['doctorId']) ? (int)$_POST['doctorId'] : (isset($_POST['docName']) ? (int)$_POST['docName'] : 0);
$oppointment = isset($_POST['oppointment']) ? $_POST['oppointment'] : null;
$dateInput = isset($_POST['dateInput']) ? $_POST['dateInput'] : '';
$name = isset($_POST['name']) ? mb_strtoupper(preg_replace('/\s+/', ' ', trim($_POST['name'])), 'UTF-8') : '';
$tel = isset($_POST['tel']) ? trim($_POST['tel']) : '';
$nurseCode = isset($_POST['nurse']) ? trim($_POST['nurse']) : '';
$sex = isset($_POST['sex']) ? $_POST['sex'] : '0'; // '0' or 'M' = 0, '1' or 'F' = 1
$status = isset($_POST['status']) ? (int)$_POST['status'] : 1;
$nfc_card_id = isset($_POST['nfc_card_id']) && !empty($_POST['nfc_card_id']) ? trim($_POST['nfc_card_id']) : null;

// Map gender string ('M'/'F') to int (0/1) if passed as letters
$gender = ($sex === 'M' || $sex === '0' || $sex === 0) ? 0 : 1;

// Parse allergies and medical history (can be JSON string array or comma-separated string)
$allergies = isset($_POST['allergies']) ? $_POST['allergies'] : '';
$medicalHistory = isset($_POST['medicalHistory']) ? $_POST['medicalHistory'] : '';

$allergyList = [];
if (!empty($allergies)) {
    if (is_string($allergies) && (strpos($allergies, '[') === 0 || strpos($allergies, '{') === 0)) {
        $allergyList = json_decode($allergies, true) ?: [];
    } else if (is_array($allergies)) {
        $allergyList = $allergies;
    } else if (is_string($allergies)) {
        $allergyList = array_map('trim', explode(',', $allergies));
    }
}

$historyList = [];
if (!empty($medicalHistory)) {
    if (is_string($medicalHistory) && (strpos($medicalHistory, '[') === 0 || strpos($medicalHistory, '{') === 0)) {
        $historyList = json_decode($medicalHistory, true) ?: [];
    } else if (is_array($medicalHistory)) {
        $historyList = $medicalHistory;
    } else if (is_string($medicalHistory)) {
        $historyList = array_map('trim', explode(',', $medicalHistory));
    }
}

// Start transaction
$conn->begin_transaction();

try {
    // 1. Resolve Nurse ID
    $nurseId = 1; // Default
    if (!empty($nurseCode)) {
        $stmtNurse = $conn->prepare("SELECT id FROM user WHERE user_code = ? OR name = ? LIMIT 1");
        $stmtNurse->bind_param("ss", $nurseCode, $nurseCode);
        $stmtNurse->execute();
        $resNurse = $stmtNurse->get_result();
        if ($rowNurse = $resNurse->fetch_assoc()) {
            $nurseId = (int)$rowNurse['id'];
        }
        $stmtNurse->close();
    }

    // 2. Find or Create Patient (Deduplication Logic)
    $patientId = null;
    if ($nfc_card_id) {
        $stmtP = $conn->prepare("SELECT id FROM patient WHERE loyalty_card_number = ? LIMIT 1");
        $stmtP->bind_param("s", $nfc_card_id);
        $stmtP->execute();
        $resP = $stmtP->get_result();
        if ($rowP = $resP->fetch_assoc()) {
            $patientId = (int)$rowP['id'];
        }
        $stmtP->close();
    }

    if (!$patientId && !empty($name)) {
        $stmtP = $conn->prepare("SELECT id FROM patient WHERE LOWER(TRIM(name)) = LOWER(?) AND tel = ? LIMIT 1");
        $stmtP->bind_param("ss", $name, $tel);
        $stmtP->execute();
        $resP = $stmtP->get_result();
        if ($rowP = $resP->fetch_assoc()) {
            $patientId = (int)$rowP['id'];
        }
        $stmtP->close();
    }

    if ($patientId) {
        // Patient exists - Update gender and loyalty card number if provided
        if ($nfc_card_id) {
            $stmtUp = $conn->prepare("UPDATE patient SET gender = ?, loyalty_card_number = ? WHERE id = ?");
            $stmtUp->bind_param("isi", $gender, $nfc_card_id, $patientId);
        } else {
            $stmtUp = $conn->prepare("UPDATE patient SET gender = ? WHERE id = ?");
            $stmtUp->bind_param("ii", $gender, $patientId);
        }
        $stmtUp->execute();
        $stmtUp->close();
        // Normalize the stored name to uppercase for returning patients
        if (!empty($name)) {
            $stmtName = $conn->prepare("UPDATE patient SET name = ? WHERE id = ?");
            $stmtName->bind_param("si", $name, $patientId);
            $stmtName->execute();
            $stmtName->close();
        }
    } else {
        // Create new patient
        $dobVal = (!empty($dateInput) && $dateInput !== '0000-00-00') ? $dateInput : '1900-01-01';
        $stmtNewP = $conn->prepare("INSERT INTO patient (name, dob, tel, gender, loyalty_card_number) VALUES (?, ?, ?, ?, ?)");
        $stmtNewP->bind_param("sssis", $name, $dobVal, $tel, $gender, $nfc_card_id);
        if (!$stmtNewP->execute()) {
            throw new Exception("Failed to insert patient: " . $stmtNewP->error);
        }
        $patientId = $stmtNewP->insert_id;
        $stmtNewP->close();
    }

    // 3. Create Medical Session
    $appointmentTime = !empty($oppointment) ? date('Y-m-d') . ' ' . $oppointment : date('Y-m-d H:i:s');
    $stmtSession = $conn->prepare("INSERT INTO medical_session (patient_id, doctor_id, nurse_id, appointment_time, status) VALUES (?, ?, ?, ?, ?)");
    $stmtSession->bind_param("iiisi", $patientId, $doctorId, $nurseId, $appointmentTime, $status);
    if (!$stmtSession->execute()) {
        throw new Exception("Failed to insert medical session: " . $stmtSession->error);
    }
    $sessionId = $stmtSession->insert_id;
    $stmtSession->close();

    // 4. Upsert Patient Allergies (by ID or Name)
    foreach ($allergyList as $allergyItem) {
        if (empty($allergyItem)) continue;
        $allergyId = null;
        if (is_numeric($allergyItem)) {
            $allergyId = (int)$allergyItem;
        } else {
            // Text allergy - find or insert in allergy table
            $allergyName = trim($allergyItem);
            $stmtA = $conn->prepare("SELECT id FROM allergy WHERE LOWER(name) = LOWER(?) LIMIT 1");
            $stmtA->bind_param("s", $allergyName);
            $stmtA->execute();
            $resA = $stmtA->get_result();
            if ($rowA = $resA->fetch_assoc()) {
                $allergyId = (int)$rowA['id'];
            } else {
                $stmtNewA = $conn->prepare("INSERT INTO allergy (name) VALUES (?)");
                $stmtNewA->bind_param("s", $allergyName);
                if ($stmtNewA->execute()) {
                    $allergyId = $stmtNewA->insert_id;
                }
                $stmtNewA->close();
            }
            $stmtA->close();
        }

        if ($allergyId) {
            $stmtLinkA = $conn->prepare("INSERT IGNORE INTO patient_allergy (patient_id, allergy_id) VALUES (?, ?)");
            $stmtLinkA->bind_param("ii", $patientId, $allergyId);
            $stmtLinkA->execute();
            $stmtLinkA->close();
        }
    }

    // 5. Upsert Patient Medical History (by ID or Name)
    foreach ($historyList as $historyItem) {
        if (empty($historyItem)) continue;
        $conditionId = null;
        if (is_numeric($historyItem)) {
            $conditionId = (int)$historyItem;
        } else {
            // Text condition - find or insert in medical_condition table
            $condName = trim($historyItem);
            $stmtC = $conn->prepare("SELECT id FROM medical_condition WHERE LOWER(name) = LOWER(?) LIMIT 1");
            $stmtC->bind_param("s", $condName);
            $stmtC->execute();
            $resC = $stmtC->get_result();
            if ($rowC = $resC->fetch_assoc()) {
                $conditionId = (int)$rowC['id'];
            } else {
                $stmtNewC = $conn->prepare("INSERT INTO medical_condition (name) VALUES (?)");
                $stmtNewC->bind_param("s", $condName);
                if ($stmtNewC->execute()) {
                    $conditionId = $stmtNewC->insert_id;
                }
                $stmtNewC->close();
            }
            $stmtC->close();
        }

        if ($conditionId) {
            $stmtLinkC = $conn->prepare("INSERT IGNORE INTO patient_medical_history (patient_id, condition_id) VALUES (?, ?)");
            $stmtLinkC->bind_param("ii", $patientId, $conditionId);
            $stmtLinkC->execute();
            $stmtLinkC->close();
        }
    }

    $conn->commit();
    echo json_encode(["success" => true, "message" => "Patient Saved successfully", "session_id" => $sessionId, "patient_id" => $patientId]);

} catch (Exception $e) {
    $conn->rollback();
    error_log("send-nfc Error: " . $e->getMessage());
    echo json_encode(["success" => false, "error" => $e->getMessage()]);
}

$conn->close();
?>
