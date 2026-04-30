<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap_web.php';

$user = require_role_web('student');
$csrf = csrf_token();
$boot = [
    'base' => app_config()['base_url'],
    'csrf' => $csrf,
    'user' => $user,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My evaluations — SSC Event Evaluation</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('/assets/css/main.css')) ?>">
</head>
<body>
  <div class="layout">
    <header class="site-header">
      <div>
        <h1>SSC Event Evaluation</h1>
        <p class="muted small" style="margin:0.25rem 0 0">Signed in as <?= htmlspecialchars($user['name']) ?> <span class="badge"><?= htmlspecialchars($user['student_number']) ?></span></p>
      </div>
      <div class="row-actions">
        <a class="btn ghost" href="<?= htmlspecialchars(base_url('/index.php')) ?>">Home</a>
        <button type="button" class="btn" id="btn-logout">Log out</button>
      </div>
    </header>
    <div id="alert-mount"></div>

    <div class="panel">
      <h2>Submit evaluation</h2>
      <p class="muted small">Choose an event, rate each area, and share comments. All fields are required except comments (optional).</p>
      <form id="form-eval" class="stack" style="margin-top:1rem">
        <label class="field">
          <span>Event</span>
          <select name="event_id" id="sf-event" required></select>
        </label>
        <label class="field">
          <span>Overall rating (1–5)</span>
          <select name="overall_rating" id="sf-overall" required>
            <option value="">Select…</option>
            <option value="1">1</option>
            <option value="2">2</option>
            <option value="3">3</option>
            <option value="4">4</option>
            <option value="5">5</option>
          </select>
        </label>
        <div id="sf-criteria" class="stack"></div>
        <label class="field">
          <span>Comments / suggestions</span>
          <textarea name="comments" id="sf-comments" placeholder="Optional feedback for the SSC…"></textarea>
        </label>
        <button type="submit" class="btn primary" style="align-self:flex-start">Submit evaluation</button>
      </form>
    </div>

    <div class="panel">
      <h2>My submitted evaluations</h2>
      <div class="table-wrap" style="margin-top:1rem">
        <table>
          <thead>
            <tr>
              <th>Event</th>
              <th>Overall</th>
              <th>Submitted</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="my-eval-tbody"></tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="modal-backdrop" id="modal-root" aria-hidden="true"></div>

  <script>window.__BOOT__ = <?= json_encode($boot, JSON_UNESCAPED_UNICODE) ?>;</script>
  <script src="<?= htmlspecialchars(base_url('/assets/js/alerts.js')) ?>"></script>
  <script src="<?= htmlspecialchars(base_url('/assets/js/student-dashboard.js')) ?>"></script>
</body>
</html>
