<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap_web.php';

$u = current_user();
if ($u === null) {
    header('Location: ' . base_url('/login.php'));
    exit;
}
if ($u['role'] === 'admin') {
    header('Location: ' . base_url('/admin/dashboard.php'));
} else {
    header('Location: ' . base_url('/student/dashboard.php'));
}
exit;
