<?php
include '../../connection.php';

// SQL query to fetch users with role = 'Doctor'
$sql = "SELECT u.id, u.user_code AS userCode, u.name AS fullName 
        FROM user u 
        JOIN role r ON u.role_id = r.id 
        WHERE LOWER(r.name) = 'doctor' AND u.status = 1";
$result = $conn->query($sql);

// Check if there are any results
if ($result && $result->num_rows > 0) {
    // Fetch the data and encode it as JSON
    $data = [];
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode($data);
} else {
    echo json_encode(['message' => 'No doctors found.']);
}

?>
