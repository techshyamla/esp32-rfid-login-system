<?php
// Signup page polls this to capture the raw UID of any card tapped in last 15 seconds.
header('Content-Type: application/json');

require_once __DIR__ . '/../db.php';
$pdo = getDB();

$row = $pdo->query(
    'SELECT uid, status, user_id FROM rfid_scans
     WHERE scanned_at >= DATE_SUB(NOW(), INTERVAL 15 SECOND)
     ORDER BY scanned_at DESC LIMIT 1'
)->fetch();

if (!$row) {
    echo json_encode(['status' => 'none']);
    exit;
}

echo json_encode([
    'status'     => $row['status'],           // "granted" or "denied"(=unregistered)
    'uid'        => $row['uid'],
    'registered' => $row['user_id'] !== null,
]);
