<?php
include '../../connection.php';
$result = $conn->query("ALTER TABLE patient ADD COLUMN status tinyint(4) NOT NULL DEFAULT 1");
if ($result) {
    echo "Success";
} else {
    echo "Error: " . $conn->error;
}
$conn->close();
?>
