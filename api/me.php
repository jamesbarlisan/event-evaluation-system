<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$u = current_user();
if ($u === null) {
    json_response(['ok' => false, 'logged_in' => false], 200);
}

json_response([
    'ok' => true,
    'logged_in' => true,
    'user' => $u,
    'csrf_token' => csrf_token(),
]);
