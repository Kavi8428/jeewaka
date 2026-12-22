<?php
// api/settings/get.php - Fetch all system configuration data and database telemetry
ob_start();

$connFile = __DIR__ . '/../../connection.php';
if (file_exists($connFile)) {
    include_once $connFile;
}

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!isset($conn) || !$conn || $conn->connect_error) {
    ob_clean();
    echo json_encode(["success" => false, "error" => "Database connection unavailable."]);
    exit;
}

// Ensure jmc_data table exists
$conn->query("CREATE TABLE IF NOT EXISTS jmc_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    address TEXT,
    logo_url VARCHAR(255),
    tel VARCHAR(100),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// 1. Clinic Profile (jmc_data)
$clinicInfo = [
    "id" => 1,
    "name" => "Jeewaka Medical Center",
    "address" => "No. 123, Main Street, Colombo",
    "tel" => "011-2345678",
    "logo_url" => "assets/images/logo.png",
    "updated_at" => date('Y-m-d H:i:s')
];

try {
    $clinicRes = $conn->query("SELECT * FROM jmc_data LIMIT 1");
    if ($clinicRes && $clinicRes->num_rows > 0) {
        $clinicInfo = $clinicRes->fetch_assoc();
    } else {
        $stmtInit = $conn->prepare("INSERT INTO jmc_data (name, address, logo_url, tel) VALUES (?, ?, ?, ?)");
        if ($stmtInit) {
            $stmtInit->bind_param("ssss", $clinicInfo['name'], $clinicInfo['address'], $clinicInfo['logo_url'], $clinicInfo['tel']);
            $stmtInit->execute();
            $clinicInfo['id'] = $stmtInit->insert_id;
            $stmtInit->close();
        }
    }
} catch (\Throwable $e) {
    // Ignore and fallback to default $clinicInfo
}

// 2. Departments with User Counts
$departments = [];
try {
    $deptSql = "SELECT d.id, d.name, d.description, d.created_at, COUNT(u.id) AS user_count
                FROM department d
                LEFT JOIN user u ON u.department_id = d.id
                GROUP BY d.id
                ORDER BY d.id ASC";
    $deptRes = $conn->query($deptSql);
} catch (\Throwable $e) {
    try {
        $deptRes = $conn->query("SELECT id, name, description, created_at, 0 AS user_count FROM department ORDER BY id ASC");
    } catch (\Throwable $e2) {
        $deptRes = false;
    }
}
if ($deptRes && $deptRes->num_rows > 0) {
    while ($r = $deptRes->fetch_assoc()) {
        $r['id'] = (int)$r['id'];
        $r['user_count'] = (int)($r['user_count'] ?? 0);
        $departments[] = $r;
    }
}

// 3. Payment Methods
$paymentMethods = [];
try {
    $pmSql = "SELECT pm.id, pm.name, pm.description, pm.updated_at, COUNT(c.id) AS usage_count
              FROM payment_method pm
              LEFT JOIN cashier c ON c.payment_method_id = pm.id
              GROUP BY pm.id
              ORDER BY pm.id ASC";
    $pmRes = $conn->query($pmSql);
} catch (\Throwable $e) {
    try {
        $pmRes = $conn->query("SELECT id, name, description, updated_at, 0 AS usage_count FROM payment_method ORDER BY id ASC");
    } catch (\Throwable $e2) {
        $pmRes = false;
    }
}
if ($pmRes && $pmRes->num_rows > 0) {
    while ($r = $pmRes->fetch_assoc()) {
        $r['id'] = (int)$r['id'];
        $r['usage_count'] = (int)($r['usage_count'] ?? 0);
        $paymentMethods[] = $r;
    }
}

// 4. Allergies Catalog
$allergies = [];
try {
    $algSql = "SELECT a.id, a.name, a.description, a.created_at, COUNT(pa.id) AS patient_count
               FROM allergy a
               LEFT JOIN patient_allergy pa ON pa.allergy_id = a.id
               GROUP BY a.id
               ORDER BY a.name ASC";
    $algRes = $conn->query($algSql);
} catch (\Throwable $e) {
    try {
        $algRes = $conn->query("SELECT id, name, description, created_at, 0 AS patient_count FROM allergy ORDER BY name ASC");
    } catch (\Throwable $e2) {
        $algRes = false;
    }
}
if ($algRes && $algRes->num_rows > 0) {
    while ($r = $algRes->fetch_assoc()) {
        $r['id'] = (int)$r['id'];
        $r['patient_count'] = (int)($r['patient_count'] ?? 0);
        $allergies[] = $r;
    }
}

// 5. Medical Conditions Catalog
$medicalConditions = [];
try {
    $mcSql = "SELECT mc.id, mc.name, mc.description, mc.created_at, COUNT(pmh.id) AS patient_count
              FROM medical_condition mc
              LEFT JOIN patient_medical_history pmh ON pmh.condition_id = mc.id
              GROUP BY mc.id
              ORDER BY mc.name ASC";
    $mcRes = $conn->query($mcSql);
} catch (\Throwable $e) {
    try {
        $mcRes = $conn->query("SELECT id, name, description, created_at, 0 AS patient_count FROM medical_condition ORDER BY name ASC");
    } catch (\Throwable $e2) {
        $mcRes = false;
    }
}
if ($mcRes && $mcRes->num_rows > 0) {
    while ($r = $mcRes->fetch_assoc()) {
        $r['id'] = (int)$r['id'];
        $r['patient_count'] = (int)($r['patient_count'] ?? 0);
        $medicalConditions[] = $r;
    }
}

// 6. Medicine Brands
$brands = [];
try {
    $brandSql = "SELECT id, name, description, updated_at, 0 AS medicine_count FROM medi_brand ORDER BY name ASC";
    $brandRes = $conn->query($brandSql);
} catch (\Throwable $e) {
    $brandRes = false;
}
if ($brandRes && $brandRes->num_rows > 0) {
    while ($r = $brandRes->fetch_assoc()) {
        $r['id'] = (int)$r['id'];
        $r['medicine_count'] = (int)($r['medicine_count'] ?? 0);
        $brands[] = $r;
    }
}

// 7. Roles with User Counts
$roles = [];
try {
    $roleSql = "SELECT r.id, r.name, r.description, r.created_at, COUNT(u.id) AS user_count
                FROM role r
                LEFT JOIN user u ON u.role_id = r.id
                GROUP BY r.id
                ORDER BY r.id ASC";
    $roleRes = $conn->query($roleSql);
} catch (\Throwable $e) {
    try {
        $roleRes = $conn->query("SELECT id, name, description, created_at, 0 AS user_count FROM role ORDER BY id ASC");
    } catch (\Throwable $e2) {
        $roleRes = false;
    }
}
if ($roleRes && $roleRes->num_rows > 0) {
    while ($r = $roleRes->fetch_assoc()) {
        $r['id'] = (int)$r['id'];
        $r['user_count'] = (int)($r['user_count'] ?? 0);
        $roles[] = $r;
    }
}

// 8. System Diagnostics & Telemetry
$dbName = $database ?? 'jmc';
$serverVersion = $conn->server_info ?? 'Unknown';
$phpVersion = PHP_VERSION;
$timezone = date_default_timezone_get();
$currentTime = date('Y-m-d H:i:s');

// Active sessions count
$activeSessions = 0;
try {
    $sessRes = $conn->query("SELECT COUNT(*) AS cnt FROM user_sessions WHERE TIMESTAMPDIFF(MINUTE, last_activity, CURRENT_TIMESTAMP) <= 30");
    if ($sessRes && $sRow = $sessRes->fetch_assoc()) {
        $activeSessions = (int)$sRow['cnt'];
    }
} catch (\Throwable $e) {
    $activeSessions = 0;
}

// DB Size calculation
$dbSizeMb = 0;
try {
    $sizeRes = $conn->query("SELECT SUM(data_length + index_length) / 1024 / 1024 AS size_mb FROM information_schema.tables WHERE table_schema = '$dbName'");
    if ($sizeRes && $szRow = $sizeRes->fetch_assoc()) {
        $dbSizeMb = round((float)($szRow['size_mb'] ?? 0), 2);
    }
} catch (\Throwable $e) {
    $dbSizeMb = 0;
}

// Total Tables Count
$tableCount = 0;
try {
    $tablesRes = $conn->query("SELECT COUNT(*) AS cnt FROM information_schema.tables WHERE table_schema = '$dbName'");
    if ($tablesRes && $tRow = $tablesRes->fetch_assoc()) {
        $tableCount = (int)$tRow['cnt'];
    }
} catch (\Throwable $e) {
    $tableCount = 0;
}

ob_clean();
echo json_encode([
    "success" => true,
    "clinic" => $clinicInfo,
    "departments" => $departments,
    "payment_methods" => $paymentMethods,
    "allergies" => $allergies,
    "medical_conditions" => $medicalConditions,
    "brands" => $brands,
    "roles" => $roles,
    "diagnostics" => [
        "database_name" => $dbName,
        "server_version" => $serverVersion,
        "php_version" => $phpVersion,
        "timezone" => $timezone,
        "current_time" => $currentTime,
        "db_size_mb" => $dbSizeMb,
        "table_count" => $tableCount,
        "active_sessions" => $activeSessions
    ]
]);

$conn->close();
?>
