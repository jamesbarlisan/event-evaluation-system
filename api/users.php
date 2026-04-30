<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $me = require_admin();
    $rows = db()->query('SELECT id, name, student_number, role, created_at FROM users ORDER BY id ASC')->fetchAll();
    json_response(['ok' => true, 'users' => $rows, 'self_id' => $me['id']]);
}

if ($method === 'POST') {
    $me = require_admin();
    $body = read_json_body();
    require_csrf($body);
    $name = trim((string) ($body['name'] ?? ''));
    $sn = trim((string) ($body['student_number'] ?? ''));
    $role = (string) ($body['role'] ?? 'student');
    $pw = (string) ($body['password'] ?? '');
    if ($name === '' || $sn === '' || $pw === '') {
        json_response(['ok' => false, 'error' => 'Name, student number, and password are required.'], 422);
    }
    if (!in_array($role, ['admin', 'student'], true)) {
        $role = 'student';
    }
    $hash = password_hash($pw, PASSWORD_DEFAULT);
    try {
        $stmt = db()->prepare('INSERT INTO users (name, student_number, role, password) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $sn, $role, $hash]);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => 'Could not create user (duplicate student number?).'], 409);
    }
    json_response(['ok' => true, 'id' => (int) db()->lastInsertId()]);
}

if ($method === 'PUT') {
    require_admin();
    $body = read_json_body();
    require_csrf($body);
    $id = (int) ($body['id'] ?? 0);
    $name = trim((string) ($body['name'] ?? ''));
    $sn = trim((string) ($body['student_number'] ?? ''));
    $role = (string) ($body['role'] ?? 'student');
    $pw = (string) ($body['password'] ?? '');
    if ($id < 1 || $name === '' || $sn === '') {
        json_response(['ok' => false, 'error' => 'Invalid user data.'], 422);
    }
    if (!in_array($role, ['admin', 'student'], true)) {
        $role = 'student';
    }
    try {
        if ($pw !== '') {
            $hash = password_hash($pw, PASSWORD_DEFAULT);
            $stmt = db()->prepare('UPDATE users SET name = ?, student_number = ?, role = ?, password = ? WHERE id = ?');
            $stmt->execute([$name, $sn, $role, $hash, $id]);
        } else {
            $stmt = db()->prepare('UPDATE users SET name = ?, student_number = ?, role = ? WHERE id = ?');
            $stmt->execute([$name, $sn, $role, $id]);
        }
    } catch (Throwable $e) {
        json_response(['ok' => false, 'error' => 'Could not update user.'], 409);
    }
    json_response(['ok' => true, 'affected' => $stmt->rowCount()]);
}

if ($method === 'DELETE') {
    $me = require_admin();
    $body = read_json_body();
    require_csrf($body);
    $id = (int) ($body['id'] ?? 0);
    if ($id < 1) {
        json_response(['ok' => false, 'error' => 'Invalid id.'], 422);
    }
    if ($id === $me['id']) {
        json_response(['ok' => false, 'error' => 'You cannot delete your own account.'], 422);
    }
    $stmt = db()->prepare('DELETE FROM users WHERE id = ?');
    $stmt->execute([$id]);
    json_response(['ok' => true, 'affected' => $stmt->rowCount()]);
}

json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
