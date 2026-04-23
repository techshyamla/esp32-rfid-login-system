<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$body  = json_decode(file_get_contents('php://input'), true);
$name  = trim($body['name']  ?? '');
$email = trim($body['email'] ?? '');
$uid   = strtoupper(trim($body['uid'] ?? ''));

if ($name === '' || $uid === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Name and card UID are required']);
    exit;
}

$pdo = getDB();

// Check UID not already registered
$exists = $pdo->prepare('SELECT id FROM users WHERE rfid_uid = ?');
$exists->execute([$uid]);
if ($exists->fetch()) {
    http_response_code(409);
    echo json_encode(['error' => 'This card is already registered']);
    exit;
}

// Check email uniqueness (if provided)
if ($email !== '') {
    $emailCheck = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $emailCheck->execute([$email]);
    if ($emailCheck->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'Email already in use']);
        exit;
    }
}

$pdo->prepare('INSERT INTO users (name, email, rfid_uid, role) VALUES (?, ?, ?, "user")')
    ->execute([$name, $email ?: null, $uid]);

$userId = $pdo->lastInsertId();

// Auto-login after signup: create session token
$token = bin2hex(random_bytes(32));
$pdo->prepare(
    'INSERT INTO sessions (token, user_id, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 60 SECOND))'
)->execute([$token, $userId]);

echo json_encode(['status' => 'ok', 'token' => $token, 'name' => $name]);
