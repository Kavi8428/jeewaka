<?php
// api/users/fetch.php - Fetch all system users with role/department details and stats
ob_start();

try {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    require_once '../../connection.php';
    require_once '../../dashboard/includes/access_control.php';

    if (ob_get_length()) {
        ob_clean();
    }

    header('Content-Type: application/json');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    if (!can_access('page:users')) {
        http_response_code(403);
        echo json_encode(["success" => false, "error" => "Access denied"]);
        exit;
    }

    $can_manage_users = can_access('action:users_manage');

    if (!isset($conn) || $conn->connect_error) {
        http_response_code(500);
        echo json_encode(["success" => false, "error" => "Connection failed: " . ($conn->connect_error ?? 'DB error')]);
        exit;
    }

    $sql = "SELECT 
                u.id, 
                u.user_code AS userCode, 
                u.name AS fullName, 
                u.role_id AS roleId,
                r.name AS roleName, 
                u.department_id AS departmentId,
                d.name AS departmentName,
                IFNULL(u.status, 1) AS status,
                u.created_at AS createdAt,
                u.updated_at AS updatedAt
            FROM user u 
            LEFT JOIN role r ON r.id = u.role_id
            LEFT JOIN department d ON d.id = u.department_id
            ORDER BY u.id ASC";

    $result = $conn->query($sql);

    $users = [];
    $totalUsers = 0;
    $activeUsers = 0;
    $inactiveUsers = 0;
    $doctorsCount = 0;
    $nursesCount = 0;
    $adminsCount = 0;

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $row['id'] = (int)$row['id'];
            $row['roleId'] = (int)($row['roleId'] ?? 0);
            $row['departmentId'] = (int)($row['departmentId'] ?? 0);
            $row['status'] = (int)$row['status'];
            
            $roleLower = strtolower($row['roleName'] ?? '');

            $totalUsers++;
            if ($row['status'] === 1) {
                $activeUsers++;
            } else {
                $inactiveUsers++;
            }

            if (strpos($roleLower, 'doctor') !== false) {
                $doctorsCount++;
            } elseif (strpos($roleLower, 'nurse') !== false) {
                $nursesCount++;
            } elseif (strpos($roleLower, 'admin') !== false) {
                $adminsCount++;
            }

            $users[] = $row;
        }
    }

    echo json_encode([
        "success" => true,
        "canManageUsers" => $can_manage_users,
        "data" => $users,
        "summary" => [
            "total" => $totalUsers,
            "active" => $activeUsers,
            "inactive" => $inactiveUsers,
            "doctors" => $doctorsCount,
            "nurses" => $nursesCount,
            "admins" => $adminsCount
        ]
    ]);

    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
} catch (Throwable $e) {
    if (ob_get_length()) {
        ob_clean();
    }
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Server error: " . $e->getMessage()
    ]);
}
