<?php
// api/users/roles.php - Fetch system roles and departments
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

    if (!isset($conn) || $conn->connect_error) {
        echo json_encode(["success" => false, "error" => "Connection failed: " . ($conn->connect_error ?? 'DB error')]);
        exit;
    }

    // Fetch roles
    $roles = [];
    $rolesRes = $conn->query("SELECT id, name, description FROM role ORDER BY id ASC");
    if ($rolesRes && $rolesRes->num_rows > 0) {
        while ($r = $rolesRes->fetch_assoc()) {
            $roles[] = $r;
        }
    } else {
        // Default fallback roles if table is empty
        $roles = [
            ["id" => 1, "name" => "Doctor", "description" => "Clinical medical practitioner"],
            ["id" => 2, "name" => "Nurse", "description" => "Nursing and patient care staff"],
            ["id" => 3, "name" => "Admin", "description" => "Full system administrator"],
            ["id" => 4, "name" => "Pharmacist", "description" => "Pharmacy inventory & sales staff"],
            ["id" => 5, "name" => "Receptionist", "description" => "Front desk & patient intake"]
        ];
    }

    // Fetch departments
    $departments = [];
    $deptRes = $conn->query("SELECT id, name FROM department ORDER BY name ASC");
    if ($deptRes && $deptRes->num_rows > 0) {
        while ($d = $deptRes->fetch_assoc()) {
            $departments[] = $d;
        }
    }

    echo json_encode([
        "success" => true,
        "roles" => $roles,
        "departments" => $departments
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
