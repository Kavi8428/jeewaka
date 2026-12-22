<?php
include_once __DIR__ . '/../includes/logger.php';
$uName = $_SESSION['userName'] ?? ($_SESSION['user_name'] ?? 'User');
log_activity('LOGOUT', 'AUTH', "User '$uName' logged out");

$_SESSION = array();
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();
header('Content-Type: application/json');
echo json_encode(["status" => "success"]);
?>
