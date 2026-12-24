<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include_once __DIR__ . '/../../connection.php';

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed: " . ($conn->connect_error ?? 'No connection object')]);
    exit;
}

date_default_timezone_set('Asia/Colombo');

$response = [
    'success' => true,
    'today' => [
        'service_income' => 0,
        'drug_income' => 0,
        'total_income' => 0,
        'patient_count' => 0
    ],
    'comparison' => [
        'service_vs_yesterday' => 0,
        'drug_vs_last_week' => 0,
        'total_vs_last_month' => 0
    ],
    'totals' => [
        'total_patients' => 0,
        'total_medicines' => 0,
        'low_stock_count' => 0
    ]
];

try {
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $lastWeek = date('Y-m-d', strtotime('-1 week'));
    $lastMonth = date('Y-m-d', strtotime('-1 month'));

    // 1. Consolidated Service (JMC), Drug (JD), Outstanding (NP), and Total Income (excluding remain) from cashier (exact DB values, by payment date c.created_at)
    $resCashier = $conn->query("
        SELECT 
            SUM(CASE WHEN DATE(c.created_at) = '$today' THEN IFNULL(c.service_charge, 0) ELSE 0 END) as today_service,
            SUM(CASE WHEN DATE(c.created_at) = '$yesterday' THEN IFNULL(c.service_charge, 0) ELSE 0 END) as yesterday_service,
            SUM(CASE WHEN DATE(c.created_at) = '$lastMonth' THEN IFNULL(c.service_charge, 0) ELSE 0 END) as last_month_service,
            SUM(CASE WHEN DATE(c.created_at) = '$today' THEN IFNULL(c.pharmacy_charge, 0) ELSE 0 END) as today_drug,
            SUM(CASE WHEN DATE(c.created_at) = '$lastWeek' THEN IFNULL(c.pharmacy_charge, 0) ELSE 0 END) as last_week_drug,
            SUM(CASE WHEN DATE(c.created_at) = '$lastMonth' THEN IFNULL(c.pharmacy_charge, 0) ELSE 0 END) as last_month_drug,
            SUM(CASE WHEN DATE(c.created_at) = '$today' THEN IFNULL(c.not_paid_value, 0) ELSE 0 END) as today_outstanding,
            SUM(CASE WHEN DATE(c.created_at) = '$yesterday' THEN IFNULL(c.not_paid_value, 0) ELSE 0 END) as yesterday_outstanding,
            SUM(CASE WHEN DATE(c.created_at) = '$today' THEN GREATEST(0, IFNULL(c.total, 0) - IFNULL(c.remain, 0)) ELSE 0 END) as today_total,
            SUM(CASE WHEN DATE(c.created_at) = '$lastMonth' THEN GREATEST(0, IFNULL(c.total, 0) - IFNULL(c.remain, 0)) ELSE 0 END) as last_month_total
        FROM cashier c 
        WHERE DATE(c.created_at) IN ('$today', '$yesterday', '$lastWeek', '$lastMonth')
    ");
    
    $todayService = 0;
    $prevService = 0;
    $todayDrug = 0;
    $prevDrug = 0;
    $todayOutstanding = 0;
    $prevOutstanding = 0;
    $todayTotal = 0;
    $prevTotal = 0;
    if ($resCashier && $row = $resCashier->fetch_assoc()) {
        $todayService = (float)($row['today_service'] ?? 0);
        $prevService = (float)($row['yesterday_service'] ?? 0);
        $todayDrug = (float)($row['today_drug'] ?? 0);
        $prevDrug = (float)($row['last_week_drug'] ?? 0);
        $todayOutstanding = (float)($row['today_outstanding'] ?? 0);
        $prevOutstanding = (float)($row['yesterday_outstanding'] ?? 0);
        $todayTotal = (float)($row['today_total'] ?? 0);
        $prevTotal = (float)($row['last_month_total'] ?? 0);
    }

    $response['today']['service_income'] = $todayService;
    $response['today']['drug_income'] = $todayDrug;
    $response['today']['outstanding_income'] = $todayOutstanding;
    $response['today']['total_income'] = $todayTotal;

    // Service vs Yesterday Comparison
    if ($prevService > 0) {
        $response['comparison']['service_vs_yesterday'] = round((($todayService - $prevService) / $prevService) * 100, 1);
    } else {
        $response['comparison']['service_vs_yesterday'] = $todayService > 0 ? 100 : 0;
    }

    // Drug vs Last Week Comparison
    if ($prevDrug > 0) {
        $response['comparison']['drug_vs_last_week'] = round((($todayDrug - $prevDrug) / $prevDrug) * 100, 1);
    } else {
        $response['comparison']['drug_vs_last_week'] = $todayDrug > 0 ? 100 : 0;
    }

    // Total vs Last Month Comparison
    if ($prevTotal > 0) {
        $response['comparison']['total_vs_last_month'] = round((($response['today']['total_income'] - $prevTotal) / $prevTotal) * 100, 1);
    } else {
        $response['comparison']['total_vs_last_month'] = $response['today']['total_income'] > 0 ? 100 : 0;
    }

    // 3. Today's Patient Count (distinct visits registered OR billed today)
    $resPatient = $conn->query("
        SELECT COUNT(DISTINCT ms_id) as patient_count FROM (
            SELECT id AS ms_id FROM medical_session WHERE DATE(created_at) = '$today'
            UNION
            SELECT medical_session_id AS ms_id FROM cashier WHERE DATE(created_at) = '$today'
        ) t
    ");
    if ($resPatient && $row = $resPatient->fetch_assoc()) {
        $response['today']['patient_count'] = (int)($row['patient_count'] ?? 0);
    }

    // 4. Combined Totals Query
    $resTotals = $conn->query("
        SELECT 
            (SELECT COUNT(id) FROM patient) as total_patients,
            (SELECT COUNT(id) FROM medicine WHERE status = 1) as total_medicines,
            (
                SELECT COUNT(DISTINCT m2.id)
                FROM medicine m2
                WHERE m2.status = 1
                  AND (SELECT IFNULL(SUM(s2.quantity), 0) FROM stock s2 WHERE s2.medicine_id = m2.id) > 0
                  AND (SELECT IFNULL(SUM(s2.quantity), 0) FROM stock s2 WHERE s2.medicine_id = m2.id) < 10
            ) as low_stock_count
    ");
    if ($resTotals && $row = $resTotals->fetch_assoc()) {
        $response['totals']['total_patients'] = (int)($row['total_patients'] ?? 0);
        $response['totals']['total_medicines'] = (int)($row['total_medicines'] ?? 0);
        $response['totals']['low_stock_count'] = (int)($row['low_stock_count'] ?? 0);
    }

    // Permission check for viewing company revenue figures
    include_once __DIR__ . '/../../dashboard/includes/access_control.php';
    if (!can_access('action:view_revenue')) {
        $response['today']['service_income'] = 0;
        $response['today']['drug_income'] = 0;
        $response['today']['outstanding_income'] = 0;
        $response['today']['total_income'] = 0;
        $response['comparison']['service_vs_yesterday'] = 0;
        $response['comparison']['drug_vs_last_week'] = 0;
        $response['comparison']['total_vs_last_month'] = 0;
    }

} catch (Throwable $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
if (isset($conn) && $conn) {
    $conn->close();
}
?>
