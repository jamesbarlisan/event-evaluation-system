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
  <title>Register — SSC Event Evaluation System</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('/assets/css/main.css')) ?>">
</head>
<body class="auth-page">
  <div class="auth-card card">
    <h1>Create student account</h1>
    <p class="muted">Use your official student number</p>
    <div id="alert-mount"></div>
    <form id="register-form" class="stack" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
      <label class="field">
        <span>Full name</span>
        <input name="name" required minlength="2">
      </label>
      <label class="field">
        <span>Student number</span>
        <input name="student_number" autocomplete="username" required>
      </label>
      <label class="field">
        <span>Password (min 6 characters)</span>
        <input name="password" type="password" autocomplete="new-password" required minlength="6">
      </label>
      <button type="submit" class="btn primary wide">Register &amp; continue</button>
    </form>
    <p class="center muted small">Already have an account? <a href="<?= htmlspecialchars(base_url('/login.php')) ?>">Log in</a></p>
  </div>
  <script>window.APP_BASE = <?= json_encode(app_config()['base_url']) ?>;</script>
  <script src="<?= htmlspecialchars(base_url('/assets/js/alerts.js')) ?>"></script>
  <script src="<?= htmlspecialchars(base_url('/assets/js/auth-register.js')) ?>"></script>
</body>
</html>
