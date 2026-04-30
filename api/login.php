<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$body = read_json_body();
$sn = trim((string) ($body['student_number'] ?? ''));
$pw = (string) ($body['password'] ?? '');

if ($sn === '' || $pw === '') {
    json_response(['ok' => false, 'error' => 'Student number and password are required.'], 422);
}

$stmt = db()->prepare('SELECT id, name, student_number, role, password FROM users WHERE student_number = ? LIMIT 1');
$stmt->execute([$sn]);
$row = $stmt->fetch();
if (!$row || !password_verify($pw, $row['password'])) {
    json_response(['ok' => false, 'error' => 'Invalid credentials.'], 401);
}

login_user([
    'id' => $row['id'],
    'name' => $row['name'],
    'student_number' => $row['student_number'],
    'role' => $row['role'],
]);

json_response([
    'ok' => true,
    'user' => current_user(),
    'csrf_token' => csrf_token(),
]);
