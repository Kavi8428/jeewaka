<?php
include 'connection.php';
$res = $conn->query('SELECT userName, password FROM system_user');
while($row = $res->fetch_assoc()) {
    echo $row['userName'] . ":" . $row['password'] . "\n";
}
