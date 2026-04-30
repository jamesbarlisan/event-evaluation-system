<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    require_login();
    $rows = db()->query('SELECT id, event_name, event_date, created_at FROM events ORDER BY event_date DESC, id DESC')->fetchAll();
    json_response(['ok' => true, 'events' => $rows]);
}

if ($method === 'POST') {
    require_admin();
    $body = read_json_body();
    require_csrf($body);
    $name = trim((string) ($body['event_name'] ?? ''));
    $date = trim((string) ($body['event_date'] ?? ''));
    if ($name === '' || $date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        json_response(['ok' => false, 'error' => 'Valid event name and date (YYYY-MM-DD) are required.'], 422);
    }
    $stmt = db()->prepare('INSERT INTO events (event_name, event_date) VALUES (?, ?)');
    $stmt->execute([$name, $date]);
    json_response(['ok' => true, 'id' => (int) db()->lastInsertId()]);
}

if ($method === 'PUT') {
    require_admin();
    $body = read_json_body();
    require_csrf($body);
    $id = (int) ($body['id'] ?? 0);
    $name = trim((string) ($body['event_name'] ?? ''));
    $date = trim((string) ($body['event_date'] ?? ''));
    if ($id < 1 || $name === '' || $date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        json_response(['ok' => false, 'error' => 'Invalid event data.'], 422);
    }
    $stmt = db()->prepare('UPDATE events SET event_name = ?, event_date = ? WHERE id = ?');
    $stmt->execute([$name, $date, $id]);
    json_response(['ok' => true, 'affected' => $stmt->rowCount()]);
}

if ($method === 'DELETE') {
    require_admin();
    $body = read_json_body();
    require_csrf($body);
    $id = (int) ($body['id'] ?? 0);
    if ($id < 1) {
        json_response(['ok' => false, 'error' => 'Invalid id.'], 422);
    }
    $stmt = db()->prepare('DELETE FROM events WHERE id = ?');
    $stmt->execute([$id]);
    json_response(['ok' => true, 'affected' => $stmt->rowCount()]);
}

json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
