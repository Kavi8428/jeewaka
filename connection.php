<?php


date_default_timezone_set('Asia/Colombo');

$hostname = "localhost";
$username = "root";
$password = "";
$database = "jmc";

// Create a database connection
$conn = new mysqli($hostname, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Auto-create user_sessions table if needed (runs silently)
// $tableCheckSql = "...";
