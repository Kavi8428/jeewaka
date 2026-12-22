<?php
include '../../connection.php';
header('Content-Type: application/json');

$stats = [
    'activeCards' => 0,
    'scansToday' => 0,
    'totalPoints' => 0
];

$activeCardsRes = $conn->query("SELECT COUNT(*) as cnt FROM loyalty_cards WHERE status = 'active'");
if ($activeCardsRes) $stats['activeCards'] = $activeCardsRes->fetch_assoc()['cnt'];

$scansTodayRes = $conn->query("SELECT COUNT(*) as cnt FROM loyalty_scans WHERE DATE(created_at) = CURDATE()");
if ($scansTodayRes) $stats['scansToday'] = $scansTodayRes->fetch_assoc()['cnt'];

$pointsRes = $conn->query("SELECT SUM(points) as total FROM loyalty_points");
if ($pointsRes) $stats['totalPoints'] = $pointsRes->fetch_assoc()['total'];

echo json_encode($stats);
?>
