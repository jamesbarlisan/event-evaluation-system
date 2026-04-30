<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    require_login();
    $all = isset($_GET['all']) && $_GET['all'] === '1' && current_user()['role'] === 'admin';
    if ($all) {
        $rows = db()->query('SELECT id, name, sort_order, active FROM criteria ORDER BY sort_order ASC, id ASC')->fetchAll();
    } else {
        $stmt = db()->query('SELECT id, name, sort_order FROM criteria WHERE active = 1 ORDER BY sort_order ASC, id ASC');
        $rows = $stmt->fetchAll();
    }
    json_response(['ok' => true, 'criteria' => $rows]);
}

if ($method === 'POST') {
    require_admin();
    $body = read_json_body();
    require_csrf($body);
    $name = trim((string) ($body['name'] ?? ''));
    $sort = (int) ($body['sort_order'] ?? 0);
    if ($name === '') {
        json_response(['ok' => false, 'error' => 'Criterion name is required.'], 422);
    }
    $stmt = db()->prepare('INSERT INTO criteria (name, sort_order, active) VALUES (?, ?, 1)');
    $stmt->execute([$name, $sort]);
    json_response(['ok' => true, 'id' => (int) db()->lastInsertId()]);
}

if ($method === 'PUT') {
    require_admin();
    $body = read_json_body();
    require_csrf($body);
    $id = (int) ($body['id'] ?? 0);
    $name = trim((string) ($body['name'] ?? ''));
    $sort = isset($body['sort_order']) ? (int) $body['sort_order'] : null;
    $active = isset($body['active']) ? (int) (bool) $body['active'] : null;
    if ($id < 1 || $name === '') {
        json_response(['ok' => false, 'error' => 'Invalid criterion.'], 422);
    }
    if ($sort !== null && $active !== null) {
        $stmt = db()->prepare('UPDATE criteria SET name = ?, sort_order = ?, active = ? WHERE id = ?');
        $stmt->execute([$name, $sort, $active, $id]);
    } elseif ($active !== null) {
        $stmt = db()->prepare('UPDATE criteria SET name = ?, active = ? WHERE id = ?');
        $stmt->execute([$name, $active, $id]);
    } else {
        $stmt = db()->prepare('UPDATE criteria SET name = ?, sort_order = ? WHERE id = ?');
        $stmt->execute([$name, $sort ?? 0, $id]);
    }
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
    $stmt = db()->prepare('UPDATE criteria SET active = 0 WHERE id = ?');
    $stmt->execute([$id]);
    json_response(['ok' => true, 'affected' => $stmt->rowCount()]);
}

json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
