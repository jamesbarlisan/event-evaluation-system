<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap_web.php';

if (current_user() !== null) {
    header('Location: ' . base_url('/index.php'));
    exit;
}
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — SSC Event Evaluation System</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('/assets/css/main.css')) ?>">
</head>
<body class="auth-page">
  <div class="auth-card card">
    <h1>SSC Event Evaluation</h1>
    <p class="muted">Supreme Student Council — sign in to continue</p>
    <div id="alert-mount"></div>
    <form id="login-form" class="stack" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
      <label class="field">
        <span>Student / officer number</span>
        <input name="student_number" autocomplete="username" required>
      </label>
      <label class="field">
        <span>Password</span>
        <input name="password" type="password" autocomplete="current-password" required>
      </label>
      <button type="submit" class="btn primary wide">Log in</button>
    </form>
    <p class="center muted small">New student? <a href="<?= htmlspecialchars(base_url('/register.php')) ?>">Create an account</a></p>
    <p class="center muted small">Demo admin: <code>ADMIN001</code> / <code>Admin@123</code></p>
  </div>
  <script>window.APP_BASE = <?= json_encode(app_config()['base_url']) ?>;</script>
  <script src="<?= htmlspecialchars(base_url('/assets/js/alerts.js')) ?>"></script>
  <script src="<?= htmlspecialchars(base_url('/assets/js/auth-login.js')) ?>"></script>
</body>
</html>
