<?php
declare(strict_types=1);

require_once __DIR__ . '/init.php';
require_once __DIR__ . '/auth.php';

/** @return array{base_url: string} */
function app_config(): array
{
    static $c = null;
    if ($c === null) {
        $c = require dirname(__DIR__) . '/config/app.php';
    }
    return $c;
}

function base_url(string $path = ''): string
{
    $base = rtrim(app_config()['base_url'], '/');
    if ($path === '' || $path[0] !== '/') {
        $path = '/' . ltrim($path, '/');
    }
    return $base . $path;
}

function require_role_web(string $role): array
{
    $u = current_user();
    if ($u === null) {
        header('Location: ' . base_url('/login.php'));
        exit;
    }
    if ($u['role'] !== $role) {
        header('Location: ' . base_url($role === 'admin' ? '/student/dashboard.php' : '/admin/dashboard.php'));
        exit;
    }
    return $u;
}

function require_login_web(): array
{
    $u = current_user();
    if ($u === null) {
        header('Location: ' . base_url('/login.php'));
        exit;
    }
    return $u;
}
