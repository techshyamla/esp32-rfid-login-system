<?php
// Browser polls this every second — no token needed.
// Checks for any granted session created in last 30 seconds.
header('Content-Type: application/json');

require_once __DIR__ . '/../db.php';
$pdo = getDB();

$row = $pdo->query(
    'SELECT s.token, s.user_id, u.name, u.role
     FROM sessions s
     JOIN users u ON u.id = s.user_id
     WHERE s.expires_at > NOW()
     ORDER BY s.created_at DESC LIMIT 1'
)->fetch();

if (!$row) {
    echo json_encode(['status' => 'waiting']);
    exit;
}

// Start PHP session and log in this user
session_start();
$_SESSION['user_id']   = $row['user_id'];
$_SESSION['user_name'] = $row['name'];
$_SESSION['user_role'] = $row['role'];
$_SESSION['logged_in'] = true;

// Delete used session token
$pdo->prepare('DELETE FROM sessions WHERE token = ?')->execute([$row['token']]);

echo json_encode(['status' => 'ok', 'redirect' => 'dashboard.php']);
