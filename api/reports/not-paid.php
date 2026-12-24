<?php
// api/reports/not-paid.php - Patient Not Paid History & Ledger Report
include '../../connection.php';
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'error' => 'Connection failed: ' . $conn->connect_error]);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

include_once __DIR__ . '/../../dashboard/includes/access_control.php';
if (!can_access('page:reports/not-paid')) {
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

date_default_timezone_set('Asia/Colombo');

$view = isset($_GET['view']) ? trim($_GET['view']) : 'patients'; // patients, ledger, patient_detail
$status = isset($_GET['status']) ? trim($_GET['status']) : 'unpaid'; // unpaid, settled, all
$eventTypeFilter = isset($_GET['event_type']) ? trim($_GET['event_type']) : 'all'; // all, new_debt, partial_paid, settled, carried_forward
$from = isset($_GET['from']) ? trim($_GET['from']) : '';
$to = isset($_GET['to']) ? trim($_GET['to']) : '';
$pmId = isset($_GET['payment_method_id']) ? (int)$_GET['payment_method_id'] : 0;
$nurseId = isset($_GET['nurse_id']) ? (int)$_GET['nurse_id'] : 0;
$patientIdParam = isset($_GET['patient_id']) ? (int)$_GET['patient_id'] : 0;
$search = isset($_GET['search']) ? preg_replace('/\s+/', ' ', strtolower(trim($_GET['search']))) : '';
$sort = isset($_GET['sort']) ? trim($_GET['sort']) : ($view === 'ledger' ? 'created_at' : 'last_activity_date');
$dir = (isset($_GET['dir']) && strtolower($_GET['dir']) === 'asc') ? 'asc' : 'desc';

$where = ["(c.remain > 0 OR c.not_paid_value > 0)"];
if ($view === 'patient_detail' && $patientIdParam > 0) {
    $where[] = "ms.patient_id = $patientIdParam";
}
$whereSql = implode(' AND ', $where);

$sql = "
    SELECT
        c.id AS cashier_id,
        ms.id AS serial,
        ms.patient_id,
        p.name AS patient_name,
        p.dob,
        p.tel,
        p.status AS patient_status,
        c.created_at,
        IFNULL(c.pharmacy_charge, 0) AS jd,
        IFNULL(c.service_charge, 0) AS jmc,
        IFNULL(c.not_paid_value, 0) AS np,
        IFNULL(c.total, 0) AS bill_total,
        IFNULL(c.received, 0) AS paid_now,
        IFNULL(c.remain, 0) AS remain,
        c.payment_method_id,
        COALESCE(pm.name, 'cash') AS payment_method,
        c.cashier_nurse_id,
        COALESCE(NULLIF(u_nurse.user_code, ''), u_nurse.name, 'System') AS cashier_name,
        COALESCE(u_doc.user_code, u_doc.name, '-') AS doctor_code,
        COALESCE(c.remarks, '') AS remarks
    FROM cashier c
    JOIN medical_session ms ON ms.id = c.medical_session_id
    JOIN patient p ON p.id = ms.patient_id
    LEFT JOIN payment_method pm ON pm.id = c.payment_method_id
    LEFT JOIN user u_nurse ON u_nurse.id = c.cashier_nurse_id
    LEFT JOIN user u_doc ON u_doc.id = ms.doctor_id
    WHERE $whereSql
    ORDER BY ms.patient_id ASC, c.created_at ASC, c.id ASC
";

$res = $conn->query($sql);
if (!$res) {
    echo json_encode(['success' => false, 'error' => 'Query failed: ' . $conn->error]);
    exit;
}

$nowTs = time();
$patientsMap = [];
$allLedgerEntries = [];

while ($row = $res->fetch_assoc()) {
    $pid = (int)$row['patient_id'];
    $np = round((float)$row['np'], 2);
    $remain = round((float)$row['remain'], 2);
    $billTotal = round((float)$row['bill_total'], 2);
    $paidNow = round((float)$row['paid_now'], 2);

    $debit = max(0.0, round($remain - $np, 2));
    $credit = max(0.0, round($np - $remain, 2));

    // Classify event
    if ($np <= 0 && $remain > 0) {
        $eventType = 'new_debt';
        $eventLabel = 'Not Paid (New Debt)';
    } elseif ($np > 0 && $remain <= 0) {
        $eventType = 'settled';
        $eventLabel = 'Paid / Settled';
    } elseif ($np > 0 && $remain < $np) {
        $eventType = 'partial_paid';
        $eventLabel = 'Partially Paid';
    } elseif ($np > 0 && $remain > $np) {
        $eventType = 'new_debt';
        $eventLabel = 'Carried + New Debt';
    } else {
        $eventType = 'carried_forward';
        $eventLabel = 'Carried Forward';
    }

    if (!isset($patientsMap[$pid])) {
        $patientsMap[$pid] = [
            'patient_id' => $pid,
            'patient_name' => $row['patient_name'],
            'dob' => $row['dob'],
            'tel' => $row['tel'],
            'patient_status' => (int)$row['patient_status'],
            'total_debt' => 0.0,
            'total_settled' => 0.0,
            'current_balance' => 0.0,
            'unpaid_since' => null,
            'last_paid_date' => null,
            'last_activity_date' => $row['created_at'],
            'entry_count' => 0,
            'entries' => []
        ];
    }

    $pRef = &$patientsMap[$pid];
    $rawBal = $pRef['current_balance'] + ($remain - $np);
    $runningBal = max(0.0, round($rawBal, 2));

    // Track oldest unsettled debt date
    if ($pRef['current_balance'] <= 0 && $runningBal > 0) {
        $pRef['unpaid_since'] = $row['created_at'];
    } elseif ($runningBal <= 0) {
        $pRef['unpaid_since'] = null;
    }

    if ($credit > 0) {
        $pRef['last_paid_date'] = $row['created_at'];
    }

    $pRef['total_debt'] = round($pRef['total_debt'] + $debit, 2);
    $pRef['total_settled'] = round($pRef['total_settled'] + $credit, 2);
    $pRef['current_balance'] = $runningBal;
    $pRef['last_activity_date'] = $row['created_at'];
    $pRef['entry_count']++;

    $entry = [
        'cashier_id' => (int)$row['cashier_id'],
        'serial' => (int)$row['serial'],
        'patient_id' => $pid,
        'patient_name' => $row['patient_name'],
        'dob' => $row['dob'],
        'tel' => $row['tel'],
        'created_at' => $row['created_at'],
        'event_type' => $eventType,
        'event_label' => $eventLabel,
        'bill_total' => $billTotal,
        'paid_now' => $paidNow,
        'np' => $np,
        'remain' => $remain,
        'debit' => $debit,
        'credit' => $credit,
        'running_balance' => $runningBal,
        'payment_method_id' => (int)$row['payment_method_id'],
        'payment_method' => $row['payment_method'],
        'cashier_nurse_id' => (int)$row['cashier_nurse_id'],
        'cashier_name' => $row['cashier_name'],
        'doctor_code' => $row['doctor_code'],
        'remarks' => $row['remarks']
    ];

    $pRef['entries'][] = $entry;
    $allLedgerEntries[] = $entry;
    unset($pRef);
}

// Single-patient statement view
if ($view === 'patient_detail') {
    $detail = $patientsMap[$patientIdParam] ?? null;
    if (!$detail) {
        echo json_encode(['success' => false, 'error' => 'No not-paid history found for this patient.']);
    } else {
        echo json_encode(['success' => true, 'patient' => $detail]);
    }
    $conn->close();
    exit;
}

// Helper for date & search matching
$matchesEntryFilters = function($e) use ($from, $to, $pmId, $nurseId, $eventTypeFilter, $search) {
    $dateOnly = substr($e['created_at'], 0, 10);
    if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) && $dateOnly < $from) return false;
    if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) && $dateOnly > $to) return false;
    if ($pmId > 0 && $e['payment_method_id'] !== $pmId) return false;
    if ($nurseId > 0 && $e['cashier_nurse_id'] !== $nurseId) return false;
    if ($eventTypeFilter !== 'all' && $e['event_type'] !== $eventTypeFilter) return false;
    if ($search !== '') {
        $hay = preg_replace('/\s+/', ' ', strtolower($e['patient_name'] . ' ' . $e['tel'] . ' ' . $e['dob'] . ' ' . $e['serial']));
        if (strpos($hay, $search) === false) return false;
    }
    return true;
};

// Filter dropdown options
$paymentMethods = [];
$pmRes = $conn->query("SELECT id, name FROM payment_method ORDER BY name ASC");
if ($pmRes) {
    while ($r = $pmRes->fetch_assoc()) {
        $paymentMethods[] = ['id' => (int)$r['id'], 'name' => $r['name']];
    }
}

$nurses = [];
$nRes = $conn->query("SELECT DISTINCT u.id, COALESCE(NULLIF(u.user_code, ''), u.name) AS name FROM cashier c JOIN user u ON u.id = c.cashier_nurse_id ORDER BY name ASC");
if ($nRes) {
    while ($r = $nRes->fetch_assoc()) {
        $nurses[] = ['id' => (int)$r['id'], 'name' => $r['name']];
    }
}

// Filtered KPIs & Patient rows
$hasEntryFilter = ($from !== '' || $to !== '' || $pmId > 0 || $nurseId > 0);
$patientRows = [];
foreach ($patientsMap as $p) {
    $isUnpaid = $p['current_balance'] > 0.009;

    if ($status === 'unpaid' && !$isUnpaid) continue;
    if ($status === 'settled' && $isUnpaid) continue;

    if ($search !== '') {
        $hay = preg_replace('/\s+/', ' ', strtolower($p['patient_name'] . ' ' . $p['tel'] . ' ' . $p['dob'] . ' ' . implode(' ', array_column($p['entries'], 'serial'))));
        if (strpos($hay, $search) === false) continue;
    }

    $rowDebt = $p['total_debt'];
    $rowSettled = $p['total_settled'];
    $rowEntryCount = $p['entry_count'];
    $rowLastActivity = $p['last_activity_date'];

    if ($hasEntryFilter) {
        $matchedEntries = array_values(array_filter($p['entries'], $matchesEntryFilters));
        if (empty($matchedEntries)) continue;
        $rowDebt = 0.0;
        $rowSettled = 0.0;
        foreach ($matchedEntries as $me) {
            $rowDebt += $me['debit'];
            $rowSettled += $me['credit'];
        }
        $rowDebt = round($rowDebt, 2);
        $rowSettled = round($rowSettled, 2);
        $rowEntryCount = count($matchedEntries);
        $lastMatched = end($matchedEntries);
        $rowLastActivity = $lastMatched['created_at'];
    }

    $daysOverdue = 0;
    if ($isUnpaid && !empty($p['unpaid_since'])) {
        $daysOverdue = max(0, (int)floor(($nowTs - strtotime($p['unpaid_since'])) / 86400));
    }

    $patientRows[] = [
        'patient_id' => $p['patient_id'],
        'patient_name' => $p['patient_name'],
        'dob' => $p['dob'],
        'tel' => $p['tel'],
        'patient_status' => $p['patient_status'],
        'total_debt' => $rowDebt,
        'total_settled' => $rowSettled,
        'current_balance' => $p['current_balance'],
        'unpaid_since' => $p['unpaid_since'],
        'days_overdue' => $daysOverdue,
        'last_paid_date' => $p['last_paid_date'],
        'last_activity_date' => $rowLastActivity,
        'entry_count' => $rowEntryCount,
        'status' => $isUnpaid ? 'unpaid' : 'settled'
    ];
}

// Chronological ledger rows
$ledgerRows = array_values(array_filter($allLedgerEntries, $matchesEntryFilters));

// Compute KPIs from the active view's filtered dataset
$unpaidCount = 0;
$settledCount = 0;
$totalOutstanding = 0.0;
$totalDebtAll = 0.0;
$totalSettledAll = 0.0;

if ($view === 'ledger') {
    $seenPatients = [];
    foreach ($ledgerRows as $lr) {
        $totalDebtAll += $lr['debit'];
        $totalSettledAll += $lr['credit'];
        $lpid = $lr['patient_id'];
        if (!isset($seenPatients[$lpid])) {
            $seenPatients[$lpid] = true;
            $pBal = $patientsMap[$lpid]['current_balance'] ?? 0.0;
            if ($pBal > 0.009) {
                $unpaidCount++;
                $totalOutstanding += $pBal;
            } else {
                $settledCount++;
            }
        }
    }
} else {
    foreach ($patientRows as $pr) {
        $totalDebtAll += $pr['total_debt'];
        $totalSettledAll += $pr['total_settled'];
        if ($pr['status'] === 'unpaid') {
            $unpaidCount++;
            $totalOutstanding += $pr['current_balance'];
        } else {
            $settledCount++;
        }
    }
}

// Sorting helper
$sortRows = function(&$rows, $col, $dir) {
    usort($rows, function($a, $b) use ($col, $dir) {
        $va = $a[$col] ?? '';
        $vb = $b[$col] ?? '';
        if (is_numeric($va) && is_numeric($vb)) {
            $cmp = $va <=> $vb;
        } else {
            $cmp = strcasecmp((string)$va, (string)$vb);
        }
        return $dir === 'asc' ? $cmp : -$cmp;
    });
};

if ($view === 'ledger') {
    $validLedgerSorts = ['created_at', 'patient_name', 'debit', 'credit', 'running_balance', 'bill_total', 'serial'];
    $col = in_array($sort, $validLedgerSorts) ? $sort : 'created_at';
    $sortRows($ledgerRows, $col, $dir);
} else {
    $validPatSorts = ['current_balance', 'total_debt', 'total_settled', 'unpaid_since', 'last_activity_date', 'patient_name'];
    $col = in_array($sort, $validPatSorts) ? $sort : 'last_activity_date';
    $sortRows($patientRows, $col, $dir);
}

$recoveryRate = $totalDebtAll > 0 ? round(($totalSettledAll / $totalDebtAll) * 100, 1) : 0.0;

echo json_encode([
    'success' => true,
    'kpis' => [
        'unpaid_patients_count' => $unpaidCount,
        'settled_patients_count' => $settledCount,
        'total_outstanding_amount' => round($totalOutstanding, 2),
        'total_debt_recorded' => round($totalDebtAll, 2),
        'total_recovered_amount' => round($totalSettledAll, 2),
        'recovery_rate_percent' => $recoveryRate
    ],
    'filters' => [
        'payment_methods' => $paymentMethods,
        'nurses' => $nurses
    ],
    'data' => $view === 'ledger' ? $ledgerRows : $patientRows
]);

$conn->close();
