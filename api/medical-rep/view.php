<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

include '../../connection.php';

if (!isset($conn) || $conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid ID']);
    exit;
}

$response = [
    'success' => true,
    'rep' => null,
    'company' => null,
    'medicines' => [],
    'sponsors' => [],
    'recent_grn_items' => []
];

try {
    // 1. Rep Profile and Company
    $stmt = $conn->prepare("
        SELECT mr.*, c.name as company_name, c.code as company_code
        FROM medi_rep mr 
        LEFT JOIN company c ON mr.company_id = c.id 
        WHERE mr.id = ?
    ");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $response['rep'] = $row;
        $response['company'] = [
            'id' => $row['company_id'],
            'name' => $row['company_name'],
            'code' => $row['company_code']
        ];
    } else {
        throw new Exception("Representative not found");
    }
    $stmt->close();

    // 2. Assigned Medicines
    $stmtMed = $conn->prepare("
        SELECT m.id, m.name 
        FROM rep_item ri 
        JOIN medicine m ON ri.medi_id = m.id 
        WHERE ri.rep_id = ?
          AND m.status = 1
        ORDER BY m.name ASC
    ");
    $stmtMed->bind_param("i", $id);
    $stmtMed->execute();
    $resMed = $stmtMed->get_result();
    while ($row = $resMed->fetch_assoc()) {
        $response['medicines'][] = $row;
    }
    $stmtMed->close();
    
    // 3. Sponsors
    $stmtSponsor = $conn->prepare("
        SELECT * FROM medi_rep_sponsor 
        WHERE rep_id = ?
        ORDER BY date DESC
    ");
    $stmtSponsor->bind_param("i", $id);
    $stmtSponsor->execute();
    $resSponsor = $stmtSponsor->get_result();
    while ($row = $resSponsor->fetch_assoc()) {
        $response['sponsors'][] = $row;
    }
    $stmtSponsor->close();
    
    // 4. Recent GRN Items (Bonus Data)
    $stmtGrn = $conn->prepare("
        SELECT 
            gi.id, gi.created_at, m.name as medicine_name, 
            gi.bill_bonus, gi.mr_bonus, gi.cash_bonus, g.inv_number,
            COALESCE((SELECT SUM(l.received_packs) FROM grn_mr_bonus_log l WHERE l.grn_item_id = gi.id), 0) as mr_bonus_received
        FROM grn_items gi
        JOIN grn g ON gi.grn_id = g.id
        JOIN medicine m ON gi.medi_id = m.id
        WHERE gi.medi_rep_id = ?
        ORDER BY gi.created_at DESC 
        LIMIT 10
    ");
    $stmtGrn->bind_param("i", $id);
    $stmtGrn->execute();
    $resGrn = $stmtGrn->get_result();
    while ($row = $resGrn->fetch_assoc()) {
        $response['recent_grn_items'][] = $row;
    }
    $stmtGrn->close();

} catch (Throwable $e) {
    $response['success'] = false;
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
$conn->close();
?>
