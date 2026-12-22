<?php
include '../../connection.php';
header('Content-Type: application/json');

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

$patient_id = isset($_GET['patient_id']) ? intval($_GET['patient_id']) : 0;

$data = [];
if ($patient_id > 0) {
    // Calculate the NET outstanding balance for the patient
    // True debt = generated remainders - collected outstandings
    $sql = "SELECT 
                SUM(c.remain * 2) - SUM(c.not_paid_value * 2) AS net_remain
            FROM medical_session ms
            JOIN cashier c ON ms.id = c.medical_session_id
            WHERE ms.patient_id = ?";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $patient_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $net_remain = floatval($row['net_remain']);
        if ($net_remain > 0) {
            // Return as a single summary row for the table
            $data[] = [
                'serial' => 'TOTAL',
                'updated_at' => date('Y-m-d H:i:s'),
                'remain' => $net_remain
            ];
        }
    }
    
    $stmt->close();
}

echo json_encode($data);
$conn->close();
?>
