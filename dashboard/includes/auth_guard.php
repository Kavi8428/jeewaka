<?php
// dashboard/includes/auth_guard.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../connection.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

$userId = (int)$_SESSION['user_id'];
$token = $_SESSION['session_token'] ?? null;

if ($token) {
    // Verify token against database user_sessions table
    $stmt = $conn->prepare("
        SELECT s.id AS session_id, s.last_activity, u.id AS user_id, u.name, u.user_code, 
               u.role_id, r.name AS role_name, 
               u.department_id, d.name AS department_name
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
        // Check timeout (30 mins = 1800s)
        if (time() - strtotime($row['last_activity']) > 1800) {
            $delStmt = $conn->prepare("DELETE FROM user_sessions WHERE session_token = ?");
            $delStmt->bind_param("s", $token);
            $delStmt->execute();
            $delStmt->close();

            session_unset();
            session_destroy();
            header('Location: ../index.php?timeout=1');
            exit();
        }

        // Update last activity timestamp
        $updateStmt = $conn->prepare("UPDATE user_sessions SET last_activity = CURRENT_TIMESTAMP WHERE session_token = ?");
        $updateStmt->bind_param("s", $token);
        $updateStmt->execute();
        $updateStmt->close();

        $currentUser        = $row;
        $fullName           = $row['name'];
        $userRole           = strtolower($row['role_name'] ?? 'user');
        $userRoleName       = $row['role_name'] ?? 'User';
        $userRoleId         = (int)($row['role_id'] ?? 1);
        $userDepartmentId   = (int)($row['department_id'] ?? 1);
        $userDepartmentName = $row['department_name'] ?? 'General Clinic';
        $userCode           = $row['user_code'];

        $_SESSION['role_id']         = $userRoleId;
        $_SESSION['department_id']   = $userDepartmentId;
        $_SESSION['role_name']       = $userRoleName;
        $_SESSION['department_name'] = $userDepartmentName;

        $stmt->close();
    } else {
        $stmt->close();
        session_unset();
        session_destroy();
        header('Location: ../index.php');
        exit();
    }
} else {
    // Fallback if session_token not present in session but user_id is (backward compatibility)
    $stmt = $conn->prepare("
        SELECT u.id AS user_id, u.name, u.user_code, 
               u.role_id, r.name AS role_name, 
               u.department_id, d.name AS department_name
        FROM user u 
        LEFT JOIN role r ON r.id = u.role_id 
        LEFT JOIN department d ON d.id = u.department_id 
        WHERE u.id = ? AND u.status = 1 
        LIMIT 1
    ");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $row = $res->fetch_assoc()) {
        $currentUser        = $row;
        $fullName           = $row['name'];
        $userRole           = strtolower($row['role_name'] ?? 'user');
        $userRoleName       = $row['role_name'] ?? 'User';
        $userRoleId         = (int)($row['role_id'] ?? 1);
        $userDepartmentId   = (int)($row['department_id'] ?? 1);
        $userDepartmentName = $row['department_name'] ?? 'General Clinic';
        $userCode           = $row['user_code'];

        $_SESSION['role_id']         = $userRoleId;
        $_SESSION['department_id']   = $userDepartmentId;
        $_SESSION['role_name']       = $userRoleName;
        $_SESSION['department_name'] = $userDepartmentName;

        $stmt->close();
    } else {
        $stmt->close();
        session_unset();
        session_destroy();
        header('Location: ../index.php');
        exit();
    }
}

// Load Access Control Engine
require_once __DIR__ . '/access_control.php';
?>
