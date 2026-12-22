<?php
// proxy.php - Central Session & Auth Proxy
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/connection.php';


/**
 * Verifies active session token against database and checks required role.
 *
 * @param string|null $requiredRole
 * @return array Current authenticated user data
 */
function verifySession($requiredRole = null) {
    global $conn;

    if (!isset($_SESSION['user_id']) || !isset($_SESSION['session_token'])) {
        header('Location: ./index.php');
        exit();
    }

    $token = $_SESSION['session_token'];
    $userId = (int)$_SESSION['user_id'];

    // Verify token against database user_sessions table
    $stmt = $conn->prepare("
        SELECT s.id AS session_id, s.last_activity, u.id AS user_id, u.name, u.user_code, 
               u.role_id, u.department_id, r.name AS role_name, d.name AS department_name 
        FROM user_sessions s
        JOIN user u ON u.id = s.user_id
        LEFT JOIN role r ON r.id = u.role_id
        LEFT JOIN department d ON d.id = u.department_id
        WHERE s.session_token = ? AND s.user_id = ? AND u.status = 1
        LIMIT 1
    ");
    $stmt->bind_param("si", $token, $userId);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $row = $res->fetch_assoc()) {
        // Sync session variables if missing
        if (!isset($_SESSION['department_name']) || empty($_SESSION['department_name'])) {
            $_SESSION['role_id']         = $row['role_id'];
            $_SESSION['role_name']       = $row['role_name'];
            $_SESSION['department_id']   = $row['department_id'];
            $_SESSION['department_name'] = $row['department_name'];
        }
        // Check timeout (30 mins = 1800s)
        if (time() - strtotime($row['last_activity']) > 1800) {
            destroyCurrentSession($token);
            header('Location: ./index.php?timeout=1');
            exit();
        }

        // Update last activity timestamp
        $updateStmt = $conn->prepare("UPDATE user_sessions SET last_activity = CURRENT_TIMESTAMP WHERE session_token = ?");
        $updateStmt->bind_param("s", $token);
        $updateStmt->execute();
        $updateStmt->close();

        // Check required role if specified
        if ($requiredRole && strtolower($row['role_name']) !== strtolower($requiredRole)) {
            header('Location: ./home-nfc.php');
            exit();
        }

        $stmt->close();
        return $row;
    } else {
        $stmt->close();
        destroyCurrentSession($token);
        header('Location: ./index.php');
        exit();
    }
}

/**
 * Destroys current session and removes session token record from DB.
 *
 * @param string|null $token
 */
function destroyCurrentSession($token = null) {
    global $conn;
    if (!$token && isset($_SESSION['session_token'])) {
        $token = $_SESSION['session_token'];
    }
    
    if ($token) {
        $stmt = $conn->prepare("DELETE FROM user_sessions WHERE session_token = ?");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $stmt->close();
    }
    
    session_unset();
    session_destroy();
}
?>
