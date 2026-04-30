<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

require_admin();

$eventId = isset($_GET['event_id']) ? (int) $_GET['event_id'] : 0;
$dateFrom = trim((string) ($_GET['date_from'] ?? ''));
$dateTo = trim((string) ($_GET['date_to'] ?? ''));

$where = ['1=1'];
$params = [];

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
$wSql = implode(' AND ', $where);

$pdo = db();

$stmt = $pdo->prepare(
    "SELECT e.overall_rating AS r, COUNT(*) AS c
     FROM evaluations e
     WHERE $wSql
     GROUP BY e.overall_rating
     ORDER BY e.overall_rating ASC"
);
$stmt->execute($params);
$dist = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
foreach ($stmt->fetchAll() as $row) {
    $dist[(int) $row['r']] = (int) $row['c'];
}

$stmt = $pdo->prepare("SELECT COUNT(*) AS n, AVG(e.overall_rating) AS avg_overall FROM evaluations e WHERE $wSql");
$stmt->execute($params);
$summary = $stmt->fetch();
$total = (int) ($summary['n'] ?? 0);
$avgOverall = $total > 0 ? round((float) $summary['avg_overall'], 2) : 0.0;

$stmt = $pdo->prepare(
    "SELECT c.id, c.name, AVG(ecs.rating) AS avg_r
     FROM evaluation_criterion_scores ecs
     JOIN evaluations e ON e.id = ecs.evaluation_id
     JOIN criteria c ON c.id = ecs.criterion_id
     WHERE $wSql
     GROUP BY c.id, c.name
     ORDER BY c.sort_order ASC, c.id ASC"
);
$stmt->execute($params);
$criteriaAvgs = [];
foreach ($stmt->fetchAll() as $row) {
    $criteriaAvgs[] = [
        'id' => (int) $row['id'],
        'name' => $row['name'],
        'avg' => round((float) $row['avg_r'], 2),
    ];
}

json_response([
    'ok' => true,
    'total' => $total,
    'avg_overall' => $avgOverall,
    'rating_distribution' => $dist,
    'criteria_averages' => $criteriaAvgs,
]);
