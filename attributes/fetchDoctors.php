<?php
include '../connection.php';
header('Content-Type: application/json');

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

// Fetch users with role = Doctor (role_id = 1 or role.name = 'Doctor')
$sql = "SELECT u.user_code AS userCode, u.name AS fullName 
        FROM user u 
        LEFT JOIN role r ON r.id = u.role_id 
        WHERE (u.role_id = 1 OR LOWER(r.name) = 'doctor')
          AND u.status = 1
        ORDER BY u.user_code ASC";

$result = $conn->query($sql);

$data = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
}

echo json_encode($data);

$conn->close();
?>
