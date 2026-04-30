<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

if (current_user() !== null) {
    json_response(['ok' => false, 'error' => 'Already logged in.'], 400);
}

$body = read_json_body();
$name = trim((string) ($body['name'] ?? ''));
$sn = trim((string) ($body['student_number'] ?? ''));
$pw = (string) ($body['password'] ?? '');
if ($name === '' || $sn === '' || strlen($pw) < 6) {
    json_response(['ok' => false, 'error' => 'Name, student number, and password (min 6 characters) are required.'], 422);
}

$hash = password_hash($pw, PASSWORD_DEFAULT);
try {
    $stmt = db()->prepare(
        'INSERT INTO users (name, student_number, role, password) VALUES (?, ?, \'student\', ?)'
    );
    $stmt->execute([$name, $sn, $hash]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'error' => 'Registration failed (student number may already exist).'], 409);
}

$uid = (int) db()->lastInsertId();
login_user([
    'id' => $uid,
    'name' => $name,
    'student_number' => $sn,
    'role' => 'student',
]);

json_response([
    'ok' => true,
    'user' => current_user(),
    'csrf_token' => csrf_token(),
]);
