<?php
include '../connection.php';

header('Content-Type: application/json');

$sql = "SELECT id FROM medical_session ORDER BY id DESC LIMIT 1";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $serialNum = (int)$row["id"];
    echo json_encode(['success' => true, 'serial' => $serialNum, 'nextSerial' => $serialNum + 1]);
} else {
    echo json_encode(['success' => false, 'serial' => 0, 'nextSerial' => 1, 'message' => 'No records found']);
}
?>
