<?php
// ESP32 posts here: POST {"uid": "XX XX XX XX"}
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
$uid  = isset($body['uid']) ? strtoupper(trim($body['uid'])) : '';

if ($uid === '') {
    http_response_code(400);
    echo json_encode(['error' => 'UID required']);
    exit;
}

$ip  = $_SERVER['REMOTE_ADDR'] ?? '';
$pdo = getDB();

$stmt = $pdo->prepare('SELECT id, name, role FROM users WHERE rfid_uid = ?');
$stmt->execute([$uid]);
$user = $stmt->fetch();

if ($user) {
    $token = bin2hex(random_bytes(32));
    $pdo->prepare(
        'INSERT INTO sessions (token, user_id, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 SECOND))'
    )->execute([$token, $user['id']]);

    $pdo->prepare(
        'INSERT INTO rfid_scans (uid, user_id, status, ip_address) VALUES (?, ?, "granted", ?)'
    )->execute([$uid, $user['id'], $ip]);

    echo json_encode([
        'status' => 'granted',
        'name'   => $user['name'],
        'role'   => $user['role'],
        'token'  => $token,
    ]);
} else {
    // Store unregistered scan so signup page can pick up the UID
    $pdo->prepare(
        'INSERT INTO rfid_scans (uid, user_id, status, ip_address) VALUES (?, NULL, "denied", ?)'
    )->execute([$uid, $ip]);

    http_response_code(403);
    echo json_encode(['status' => 'unregistered', 'uid' => $uid]);
}
