<?php
// api/settings/migrate-db.php - Admin-only Database Empty, Chunked Upload & 3-Step Migration API
ob_start();
error_reporting(0);
ini_set('display_errors', '0');

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

@set_time_limit(600);
@ini_set('memory_limit', '512M');

include_once __DIR__ . '/../../connection.php';
include_once __DIR__ . '/../../includes/logger.php';

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
mysqli_report(MYSQLI_REPORT_OFF);

function json_out(array $payload, int $status = 200): void {
    http_response_code($status);
    ob_clean();
    echo json_encode($payload);
    exit;
}

if (!isset($conn) || !$conn || $conn->connect_error) {
    json_out(['success' => false, 'error' => 'Database connection unavailable.'], 500);
}

// ── STRICT ADMIN-ONLY AUTH CHECK ─────────────────────────────────────────────
$userId = isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : 0;
if ($userId <= 0) {
    json_out(['success' => false, 'error' => 'Unauthorized: Please log in as an Administrator.'], 401);
}

$isAdmin = false;
$stmt = $conn->prepare("
    SELECT r.name AS role_name
    FROM `user` u
    LEFT JOIN `role` r ON r.id = u.role_id
    WHERE u.id = ?
    LIMIT 1
");
if ($stmt) {
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        if (stripos(trim($row['role_name'] ?? ''), 'admin') !== false) {
            $isAdmin = true;
        }
    }
    $stmt->close();
}

if (!$isAdmin) {
    json_out(['success' => false, 'error' => 'Forbidden: This action is strictly restricted to Administrators only.'], 403);
}

// ── PATHS & HELPERS ──────────────────────────────────────────────────────────
function get_upload_dir(): string {
    $dir = realpath(__DIR__ . '/../../schema') . DIRECTORY_SEPARATOR . 'new';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir;
}

function get_active_db(mysqli $conn): string {
    if (!empty($GLOBALS['database'])) {
        return $GLOBALS['database'];
    }
    $res = $conn->query("SELECT DATABASE() AS db");
    if ($res && $row = $res->fetch_assoc() && !empty($row['db'])) {
        return $row['db'];
    }
    return 'jmc';
}

function get_mysql_exe(): string {
    $exe = 'C:\\xampp\\mysql\\bin\\mysql.exe';
    return file_exists($exe) ? $exe : 'mysql';
}

function can_use_windows_mysql_cli(): bool {
    return stripos(PHP_OS_FAMILY, 'Windows') === 0
        && file_exists('C:\\xampp\\mysql\\bin\\mysql.exe')
        && function_exists('exec');
}

function execute_sql_file_php(mysqli $conn, string $filePath): array {
    $handle = @fopen($filePath, 'rb');
    if (!$handle) {
        return ['executed' => 0, 'errors' => ["Cannot open SQL file: $filePath"]];
    }

    $conn->query("SET FOREIGN_KEY_CHECKS = 0");
    $buffer = '';
    $executed = 0;
    $errors = [];

    while (($line = fgets($handle)) !== false) {
        $trimmed = trim($line);
        if ($trimmed === '' || strpos($trimmed, '--') === 0 || strpos($trimmed, '#') === 0) {
            continue;
        }
        $buffer .= $line;
        if (substr(rtrim($trimmed), -1) === ';') {
            if (@$conn->query($buffer)) {
                $executed++;
            } else {
                if (count($errors) < 15) {
                    $errors[] = $conn->error;
                }
            }
            $buffer = '';
        }
    }

    if (trim($buffer) !== '') {
        if (@$conn->query($buffer)) {
            $executed++;
        } elseif (count($errors) < 15) {
            $errors[] = $conn->error;
        }
    }

    fclose($handle);
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
    return ['executed' => $executed, 'errors' => $errors];
}

function get_mysql_auth(): string {
    $dbUser = $GLOBALS['username'] ?? 'root';
    $dbPass = $GLOBALS['password'] ?? '';
    $auth = '-u ' . escapeshellarg($dbUser);
    if ($dbPass !== '') {
        $auth .= ' -p' . escapeshellarg($dbPass);
    }
    return $auth;
}

function list_server_sql_files(): array {
    $dir = get_upload_dir();
    $files = [];
    foreach (glob($dir . DIRECTORY_SEPARATOR . '*.sql') ?: [] as $path) {
        $files[] = [
            'name' => basename($path),
            'size_mb' => round(filesize($path) / (1024 * 1024), 2),
            'modified' => date('Y-m-d H:i', filemtime($path))
        ];
    }
    usort($files, fn($a, $b) => strcmp($b['modified'], $a['modified']));
    return $files;
}

function get_jmc_stats(mysqli $conn): array {
    $activeDb = get_active_db($conn);
    $tables = [
        'patient', 'medical_session', 'cashier',
        'pharmacy_session', 'pharmacy_data', 'medicine',
        'grn', 'grn_items', 'stock', 'loyalty_cards', 'user'
    ];
    $counts = [];
    foreach ($tables as $t) {
        $res = $conn->query("SELECT COUNT(*) AS cnt FROM `$activeDb`.`$t`");
        $counts[$t] = ($res && $row = $res->fetch_assoc()) ? intval($row['cnt']) : 0;
    }

    $match = ['matched' => 0, 'unmapped' => 0, 'match_pct' => 0];
    if ($counts['pharmacy_data'] > 0) {
        $mRes = $conn->query("
            SELECT 
                SUM(CASE WHEN medicine_id != 1 THEN 1 ELSE 0 END) AS matched,
                SUM(CASE WHEN medicine_id = 1 THEN 1 ELSE 0 END) AS unmapped
            FROM `$activeDb`.`pharmacy_data`
        ");
        if ($mRes && $mRow = $mRes->fetch_assoc()) {
            $match['matched'] = intval($mRow['matched']);
            $match['unmapped'] = intval($mRow['unmapped']);
            $match['match_pct'] = round(($match['matched'] / $counts['pharmacy_data']) * 100, 2);
        }
    }

    // Medicine quality breakdown (active vs archived historical vs normalized duplicate groups)
    $medStats = ['active' => 0, 'inactive' => 0, 'duplicate_groups' => 0];
    $msRes = $conn->query("
        SELECT
            SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) AS active_cnt,
            SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) AS inactive_cnt
        FROM `jmc`.`medicine`
    ");
    if ($msRes && $msRow = $msRes->fetch_assoc()) {
        $medStats['active'] = intval($msRow['active_cnt']);
        $medStats['inactive'] = intval($msRow['inactive_cnt']);
    }
    $dupRes = $conn->query("
        SELECT COUNT(*) AS dup_groups
        FROM (
            SELECT UPPER(REPLACE(REPLACE(REPLACE(TRIM(name), '''', ''), '\\\\', ''), ' ', '')) AS nk
            FROM `jmc`.`medicine`
            GROUP BY nk
            HAVING COUNT(*) > 1
        ) t
    ");
    if ($dupRes && $dupRow = $dupRes->fetch_assoc()) {
        $medStats['duplicate_groups'] = intval($dupRow['dup_groups']);
    }

    return [
        'counts' => $counts,
        'match' => $match,
        'medicine_stats' => $medStats,
        'server_files' => list_server_sql_files()
    ];
}

function empty_jmc_database(mysqli $conn): array {
    $activeDb = get_active_db($conn);
    $tablesToTruncate = [
        'cashier', 'pharmacy_data', 'pharmacy_session', 'medical_session',
        'patient_allergy', 'patient_medical_history', 'allergy', 'medical_condition',
        'patient', 'stock', 'grn_items', 'grn', 'order_forecast',
        'rep_item', 'medi_rep_sponsor', 'medi_rep', 'company',
        'medicine_brand', 'medi_brand', 'medicine',
        'loyalty_scans', 'loyalty_points', 'loyalty_cards', 'loyalty_promotions',
        'legacy_log', 'audit_logs', 'user_sessions'
    ];

    $conn->query("SET FOREIGN_KEY_CHECKS = 0");
    $truncated = [];
    foreach ($tablesToTruncate as $tbl) {
        $check = $conn->query("SHOW TABLES FROM `$activeDb` LIKE '$tbl'");
        if ($check && $check->num_rows > 0) {
            if ($conn->query("TRUNCATE TABLE `$activeDb`.`$tbl`")) {
                $truncated[] = $tbl;
            }
        }
    }
    $conn->query("DROP TABLE IF EXISTS `$activeDb`.`tmp_serial_patient`");
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");

    return $truncated;
}

$action = $_POST['action'] ?? ($_GET['action'] ?? 'stats');

// ── 1. GET STATS & SERVER FILES ──────────────────────────────────────────────
if ($action === 'stats') {
    json_out(['success' => true] + get_jmc_stats($conn));
}

// ── 2. EMPTY DATABASE ────────────────────────────────────────────────────────
if ($action === 'empty') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_out(['success' => false, 'error' => 'Invalid request method.'], 405);
    }

    if (trim($_POST['confirm'] ?? '') !== 'EMPTY') {
        json_out(['success' => false, 'error' => 'Confirmation text must be exactly EMPTY.'], 400);
    }

    $truncated = empty_jmc_database($conn);

    if (function_exists('log_activity')) {
        @log_activity('DELETE', 'SETTINGS', 'Admin cleared ' . count($truncated) . ' operational tables in jmc.', [
            'record_id' => 'jmc',
            'record_title' => 'Empty Database'
        ]);
    }

    json_out([
        'success' => true,
        'message' => 'Database emptied successfully (' . count($truncated) . ' tables cleared). Users and permissions were preserved.',
        'truncated_tables' => $truncated
    ] + get_jmc_stats($conn));
}

// ── 3. CHUNKED UPLOAD (2 MB CHUNKS) ──────────────────────────────────────────
if ($action === 'upload_chunk') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_out(['success' => false, 'error' => 'Invalid request method.'], 405);
    }

    $uploadId = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['upload_id'] ?? '');
    $fileName = basename($_POST['file_name'] ?? '');
    $chunkIndex = intval($_POST['chunk_index'] ?? -1);
    $totalChunks = intval($_POST['total_chunks'] ?? 0);

    if ($uploadId === '' || $fileName === '' || $chunkIndex < 0 || $totalChunks <= 0) {
        json_out(['success' => false, 'error' => 'Invalid chunk upload parameters.'], 400);
    }

    if (strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) !== 'sql') {
        json_out(['success' => false, 'error' => 'Only .sql files are allowed.'], 400);
    }

    if (!isset($_FILES['chunk']) || $_FILES['chunk']['error'] !== UPLOAD_ERR_OK) {
        $errCode = $_FILES['chunk']['error'] ?? -1;
        json_out(['success' => false, 'error' => "Chunk #$chunkIndex upload failed (PHP error code: $errCode)."], 400);
    }

    $uploadDir = get_upload_dir();
    $partPath = $uploadDir . DIRECTORY_SEPARATOR . $uploadId . '.part';

    if ($chunkIndex === 0 && file_exists($partPath)) {
        @unlink($partPath);
    }

    $in = fopen($_FILES['chunk']['tmp_name'], 'rb');
    $out = fopen($partPath, 'ab');
    if (!$in || !$out) {
        json_out(['success' => false, 'error' => 'Failed to open upload stream on server.'], 500);
    }
    while ($buff = fread($in, 8192)) {
        fwrite($out, $buff);
    }
    fclose($in);
    fclose($out);

    $done = ($chunkIndex === $totalChunks - 1);
    if ($done) {
        $safeFinalName = 'upload_' . date('Ymd_His') . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $fileName);
        $finalPath = $uploadDir . DIRECTORY_SEPARATOR . $safeFinalName;
        if (!rename($partPath, $finalPath)) {
            json_out(['success' => false, 'error' => 'Failed to finalize uploaded SQL file.'], 500);
        }
        json_out([
            'success' => true,
            'done' => true,
            'file_name' => $safeFinalName,
            'size_mb' => round(filesize($finalPath) / (1024 * 1024), 2)
        ]);
    }

    json_out(['success' => true, 'done' => false, 'chunk_index' => $chunkIndex]);
}

// ── 4. PHASE 2: IMPORT SQL DUMP INTO STAGING ─────────────────────────────────
if ($action === 'import_staging') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_out(['success' => false, 'error' => 'Invalid request method.'], 405);
    }

    $fileName = basename($_POST['file_name'] ?? '');
    if ($fileName === '' || strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) !== 'sql') {
        json_out(['success' => false, 'error' => 'Invalid .sql filename specified.'], 400);
    }

    $filePath = get_upload_dir() . DIRECTORY_SEPARATOR . $fileName;
    if (!file_exists($filePath)) {
        json_out(['success' => false, 'error' => "SQL file not found on server: $fileName"], 404);
    }

    $stagingDb = 'medical_centre_new_staging';
    @$conn->query("DROP DATABASE IF EXISTS `$stagingDb`");
    if (!@$conn->query("CREATE DATABASE `$stagingDb` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci")) {
        json_out([
            'success' => false,
            'error' => 'Cannot create staging database on this host (' . $conn->error . '). Run this migration locally in XAMPP, then export & import the migrated SQL into phpMyAdmin.'
        ], 500);
    }

    $start = microtime(true);
    $output = [];
    if (can_use_windows_mysql_cli()) {
        $cmd = sprintf(
            'cmd /c ""%s" %s --force --max_allowed_packet=512M %s < "%s" 2>&1"',
            get_mysql_exe(),
            get_mysql_auth(),
            escapeshellarg($stagingDb),
            $filePath
        );
        $exitCode = 0;
        exec($cmd, $output, $exitCode);
    } else {
        $conn->select_db($stagingDb);
        $res = execute_sql_file_php($conn, $filePath);
        $output = $res['errors'];
        $conn->select_db(get_active_db($conn));
    }
    $elapsed = round(microtime(true) - $start, 1);

    // Quick sanity check that core staging tables exist
    $chk = $conn->query("SHOW TABLES FROM `$stagingDb` LIKE 'patient'");
    if (!$chk || $chk->num_rows === 0) {
        json_out([
            'success' => false,
            'error' => 'Staging import did not create expected tables.',
            'details' => implode("\n", array_slice($output, -15))
        ], 500);
    }

    json_out([
        'success' => true,
        'message' => "Imported $fileName into staging in {$elapsed}s.",
        'elapsed_seconds' => $elapsed,
        'notes' => implode("\n", array_slice($output, -5))
    ]);
}

// ── 5. PHASE 3: EMPTY (OPTIONAL) & RUN MIGRATION INTO JMC ────────────────────
if ($action === 'run_migration') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_out(['success' => false, 'error' => 'Invalid request method.'], 405);
    }

    $migrationSql = realpath(__DIR__ . '/../../schema/new_migration_plan_2026_11_24.sql');
    if (!$migrationSql || !file_exists($migrationSql)) {
        json_out(['success' => false, 'error' => 'Migration script not found: schema/new_migration_plan_2026_11_24.sql'], 500);
    }

    $dbName = get_active_db($conn);
    $emptyFirst = ($_POST['empty_first'] ?? '1') === '1';
    if ($emptyFirst) {
        empty_jmc_database($conn);
    }

    $start = microtime(true);
    $output = [];
    $exitCode = 0;
    if (can_use_windows_mysql_cli()) {
        $cmd = sprintf(
            'cmd /c ""%s" %s --max_allowed_packet=512M %s < "%s" 2>&1"',
            get_mysql_exe(),
            get_mysql_auth(),
            escapeshellarg($dbName),
            $migrationSql
        );
        exec($cmd, $output, $exitCode);
    } else {
        $res = execute_sql_file_php($conn, $migrationSql);
        $output = $res['errors'];
        $exitCode = empty($res['errors']) ? 0 : 1;
    }
    $elapsed = round(microtime(true) - $start, 1);

    if ($exitCode !== 0) {
        json_out([
            'success' => false,
            'error' => "Migration script failed (exit code $exitCode).",
            'details' => implode("\n", array_slice($output, -20)),
            'elapsed_seconds' => $elapsed
        ], 500);
    }

    if (function_exists('log_activity')) {
        @log_activity('CREATE', 'SETTINGS', "Completed legacy SQL migration into $dbName in {$elapsed}s.", [
            'record_id' => $dbName,
            'record_title' => 'Legacy SQL Migration'
        ]);
    }

    json_out([
        'success' => true,
        'message' => "Migration completed successfully in {$elapsed} seconds!",
        'elapsed_seconds' => $elapsed
    ] + get_jmc_stats($conn));
}

json_out(['success' => false, 'error' => 'Unknown action.'], 400);
