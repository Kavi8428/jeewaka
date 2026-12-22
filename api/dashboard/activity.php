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
    'monthly_summary' => [],
    'recent_activity' => []
];

try {
    // --- MONTHLY SUMMARY (Current Calendar Year) ---
    $currentYear = (int)date('Y');
    $currentMonth = (int)date('m');

    // Fetch visits grouped by month
    $monthlyVisits = [];
    $res = $conn->query("SELECT MONTH(created_at) as m, COUNT(id) as visits FROM medical_session WHERE YEAR(created_at) = $currentYear GROUP BY MONTH(created_at)");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $monthlyVisits[(int)$row['m']] = (int)$row['visits'];
        }
    }

    // Fetch service income grouped by month
    $monthlyService = [];
    $res = $conn->query("SELECT MONTH(ms.created_at) as m, SUM(c.total) as service_income FROM cashier c JOIN medical_session ms ON c.medical_session_id = ms.id WHERE YEAR(ms.created_at) = $currentYear GROUP BY MONTH(ms.created_at)");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $monthlyService[(int)$row['m']] = (float)$row['service_income'];
        }
    }

    // Fetch drug income grouped by month
    $monthlyDrug = [];
    $res = $conn->query("SELECT MONTH(created_at) as m, SUM(discounted_price) as drug_income FROM pharmacy_data WHERE YEAR(created_at) = $currentYear GROUP BY MONTH(created_at)");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $monthlyDrug[(int)$row['m']] = (float)$row['drug_income'];
        }
    }

    include_once __DIR__ . '/../../dashboard/includes/access_control.php';
    $canViewRevenue = can_access('action:view_revenue');
    $monthlyServiceIncome = $monthlyService;
    $monthlyDrugIncome = $monthlyDrug;

    for ($m = 1; $m <= $currentMonth; $m++) {
        $monthName = date('F Y', mktime(0, 0, 0, $m, 1, $currentYear));
        $visits = $monthlyVisits[$m] ?? 0;
        $sIncome = $canViewRevenue ? ($monthlyService[$m] ?? 0) : 0;
        $dIncome = $canViewRevenue ? ($monthlyDrug[$m] ?? 0) : 0;

        $response['monthly_summary'][] = [
            'month' => $monthName,
            'visits' => $visits,
            'service_income' => $sIncome,
            'drug_income' => $dIncome,
            'total_income' => $sIncome + $dIncome
        ];
    }

    // --- RECENT ACTIVITY ---
    $activity = [];

    // Recent Visits
    $res = $conn->query("SELECT ms.created_at, p.name FROM medical_session ms JOIN patient p ON ms.patient_id = p.id ORDER BY ms.created_at DESC LIMIT 5");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $activity[] = [
                'type' => 'visit',
                'label' => 'New clinical visit registered',
                'meta' => 'Patient: ' . $row['name'],
                'timestamp' => $row['created_at']
            ];
        }
    }

    // Recent Pharmacy Dispensing
    $res = $conn->query("SELECT ms.created_at, p.name FROM pharmacy_session ps JOIN medical_session ms ON ps.medical_session_id = ms.id JOIN patient p ON ms.patient_id = p.id GROUP BY ps.medical_session_id, ms.created_at, p.name ORDER BY ms.created_at DESC LIMIT 5");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $activity[] = [
                'type' => 'pharmacy',
                'label' => 'Pharmacy dispensing completed',
                'meta' => 'Patient: ' . $row['name'],
                'timestamp' => $row['created_at']
            ];
        }
    }

    // Recent GRN
    $res = $conn->query("SELECT created_at, inv_number FROM grn ORDER BY created_at DESC LIMIT 5");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $activity[] = [
                'type' => 'grn',
                'label' => 'New GRN invoice added',
                'meta' => 'Invoice: ' . ($row['inv_number'] ?? 'N/A'),
                'timestamp' => $row['created_at']
            ];
        }
    }

    usort($activity, function($a, $b) {
        return strtotime($b['timestamp']) - strtotime($a['timestamp']);
    });
    $response['recent_activity'] = array_slice($activity, 0, 10);

} catch (Throwable $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
if (isset($conn) && $conn) {
    $conn->close();
}
?>
