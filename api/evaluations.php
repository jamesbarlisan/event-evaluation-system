<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

function assert_rating_1_5(mixed $v, string $label): int
{
    $r = (int) $v;
    if ($r < 1 || $r > 5) {
        json_response(['ok' => false, 'error' => $label . ' must be between 1 and 5.'], 422);
    }
    return $r;
}

function active_criterion_ids(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id FROM criteria WHERE active = 1 ORDER BY sort_order ASC, id ASC');
    return array_map('intval', array_column($stmt->fetchAll(), 'id'));
}

function load_criterion_scores(PDO $pdo, int $evaluationId): array
{
    $stmt = $pdo->prepare(
        'SELECT ecs.criterion_id, ecs.rating, c.name
         FROM evaluation_criterion_scores ecs
         JOIN criteria c ON c.id = ecs.criterion_id
         WHERE ecs.evaluation_id = ?'
    );
    $stmt->execute([$evaluationId]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[(int) $row['criterion_id']] = [
            'rating' => (int) $row['rating'],
            'name' => $row['name'],
        ];
    }
    return $out;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $u = require_login();
    $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

    if ($id > 0) {
        $stmt = db()->prepare(
            'SELECT e.*, ev.event_name, ev.event_date, u.name AS user_name, u.student_number
             FROM evaluations e
             JOIN events ev ON ev.id = e.event_id
             JOIN users u ON u.id = e.user_id
             WHERE e.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            json_response(['ok' => false, 'error' => 'Not found.'], 404);
        }
        if ($u['role'] !== 'admin' && (int) $row['user_id'] !== $u['id']) {
            json_response(['ok' => false, 'error' => 'Forbidden.'], 403);
        }
        $row['criterion_scores'] = load_criterion_scores(db(), $id);
        json_response(['ok' => true, 'evaluation' => $row]);
    }

    $eventId = isset($_GET['event_id']) ? (int) $_GET['event_id'] : 0;
    $dateFrom = trim((string) ($_GET['date_from'] ?? ''));
    $dateTo = trim((string) ($_GET['date_to'] ?? ''));
    $minRating = isset($_GET['min_rating']) ? (int) $_GET['min_rating'] : 0;
    $maxRating = isset($_GET['max_rating']) ? (int) $_GET['max_rating'] : 0;

    $sql = 'SELECT e.id, e.user_id, e.event_id, e.overall_rating, e.comments, e.created_at, e.updated_at,
                   ev.event_name, ev.event_date, u.name AS user_name, u.student_number
            FROM evaluations e
            JOIN events ev ON ev.id = e.event_id
            JOIN users u ON u.id = e.user_id';
    $where = [];
    $params = [];

    if ($u['role'] !== 'admin') {
        $where[] = 'e.user_id = ?';
        $params[] = $u['id'];
    } else {
        if ($eventId > 0) {
            $where[] = 'e.event_id = ?';
            $params[] = $eventId;
        }
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $where[] = 'DATE(e.created_at) >= ?';
            $params[] = $dateFrom;
        }
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $where[] = 'DATE(e.created_at) <= ?';
            $params[] = $dateTo;
        }
        if ($minRating >= 1 && $minRating <= 5) {
            $where[] = 'e.overall_rating >= ?';
            $params[] = $minRating;
        }
        if ($maxRating >= 1 && $maxRating <= 5) {
            $where[] = 'e.overall_rating <= ?';
            $params[] = $maxRating;
        }
    }

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY e.created_at DESC, e.id DESC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    json_response(['ok' => true, 'evaluations' => $stmt->fetchAll()]);
}

if ($method === 'POST') {
    $u = require_login();
    $body = read_json_body();
    require_csrf($body);
    $eventId = (int) ($body['event_id'] ?? 0);
    $overall = assert_rating_1_5($body['overall_rating'] ?? 0, 'Overall rating');
    $comments = trim((string) ($body['comments'] ?? ''));
    $scoresIn = $body['criterion_scores'] ?? [];
    if (!is_array($scoresIn)) {
        json_response(['ok' => false, 'error' => 'criterion_scores must be an object map.'], 422);
    }
    if ($eventId < 1) {
        json_response(['ok' => false, 'error' => 'Select an event.'], 422);
    }

    $critIds = active_criterion_ids(db());
    if ($critIds === []) {
        json_response(['ok' => false, 'error' => 'No active criteria configured.'], 422);
    }
    foreach ($critIds as $cid) {
        if (!array_key_exists((string) $cid, $scoresIn) && !array_key_exists($cid, $scoresIn)) {
            json_response(['ok' => false, 'error' => 'All criteria must be rated.'], 422);
        }
    }

    $chk = db()->prepare('SELECT id FROM events WHERE id = ? LIMIT 1');
    $chk->execute([$eventId]);
    if (!$chk->fetch()) {
        json_response(['ok' => false, 'error' => 'Invalid event.'], 422);
    }

    $perCriterion = [];
    foreach ($critIds as $cid) {
        $raw = $scoresIn[(string) $cid] ?? $scoresIn[$cid] ?? null;
        $perCriterion[$cid] = assert_rating_1_5($raw, 'Criterion rating');
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO evaluations (user_id, event_id, overall_rating, comments) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$u['id'], $eventId, $overall, $comments === '' ? null : $comments]);
        $eid = (int) $pdo->lastInsertId();
        $ins = $pdo->prepare(
            'INSERT INTO evaluation_criterion_scores (evaluation_id, criterion_id, rating) VALUES (?, ?, ?)'
        );
        foreach ($perCriterion as $cid => $r) {
            $ins->execute([$eid, $cid, $r]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['ok' => false, 'error' => 'Could not save evaluation.'], 500);
    }
    json_response(['ok' => true, 'id' => $eid]);
}

if ($method === 'PUT') {
    $u = require_login();
    $body = read_json_body();
    require_csrf($body);
    $id = (int) ($body['id'] ?? 0);
    if ($id < 1) {
        json_response(['ok' => false, 'error' => 'Invalid evaluation id.'], 422);
    }

    $stmt = db()->prepare('SELECT * FROM evaluations WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        json_response(['ok' => false, 'error' => 'Not found.'], 404);
    }
    if ($u['role'] !== 'admin' && (int) $existing['user_id'] !== $u['id']) {
        json_response(['ok' => false, 'error' => 'You can only edit your own evaluations.'], 403);
    }

    $eventId = (int) ($body['event_id'] ?? (int) $existing['event_id']);
    $overall = assert_rating_1_5($body['overall_rating'] ?? $existing['overall_rating'], 'Overall rating');
    $comments = array_key_exists('comments', $body) ? trim((string) $body['comments']) : (string) $existing['comments'];
    $scoresIn = $body['criterion_scores'] ?? null;

    $chk = db()->prepare('SELECT id FROM events WHERE id = ? LIMIT 1');
    $chk->execute([$eventId]);
    if (!$chk->fetch()) {
        json_response(['ok' => false, 'error' => 'Invalid event.'], 422);
    }

    $critIds = active_criterion_ids(db());
    $perCriterion = null;
    if (is_array($scoresIn)) {
        $perCriterion = [];
        foreach ($critIds as $cid) {
            if (!array_key_exists((string) $cid, $scoresIn) && !array_key_exists($cid, $scoresIn)) {
                json_response(['ok' => false, 'error' => 'All criteria must be rated when updating scores.'], 422);
            }
        }
        foreach ($critIds as $cid) {
            $raw = $scoresIn[(string) $cid] ?? $scoresIn[$cid] ?? null;
            $perCriterion[$cid] = assert_rating_1_5($raw, 'Criterion rating');
        }
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'UPDATE evaluations SET event_id = ?, overall_rating = ?, comments = ? WHERE id = ?'
        );
        $stmt->execute([$eventId, $overall, $comments === '' ? null : $comments, $id]);

        if (is_array($perCriterion)) {
            $del = $pdo->prepare('DELETE FROM evaluation_criterion_scores WHERE evaluation_id = ?');
            $del->execute([$id]);
            $ins = $pdo->prepare(
                'INSERT INTO evaluation_criterion_scores (evaluation_id, criterion_id, rating) VALUES (?, ?, ?)'
            );
            foreach ($perCriterion as $cid => $r) {
                $ins->execute([$id, $cid, $r]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['ok' => false, 'error' => 'Could not update evaluation.'], 500);
    }
    json_response(['ok' => true, 'affected' => 1]);
}

if ($method === 'DELETE') {
    $u = require_login();
    $body = read_json_body();
    require_csrf($body);
    $id = (int) ($body['id'] ?? 0);
    if ($id < 1) {
        json_response(['ok' => false, 'error' => 'Invalid id.'], 422);
    }
    $stmt = db()->prepare('SELECT user_id FROM evaluations WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        json_response(['ok' => false, 'error' => 'Not found.'], 404);
    }
    if ($u['role'] !== 'admin' && (int) $row['user_id'] !== $u['id']) {
        json_response(['ok' => false, 'error' => 'Forbidden.'], 403);
    }
    $del = db()->prepare('DELETE FROM evaluations WHERE id = ?');
    $del->execute([$id]);
    json_response(['ok' => true, 'affected' => $del->rowCount()]);
}

json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
