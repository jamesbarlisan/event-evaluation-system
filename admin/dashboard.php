<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap_web.php';

$user = require_role_web('admin');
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
  <title>Admin Dashboard — SSC Event Evaluation</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(base_url('/assets/css/main.css')) ?>">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" crossorigin="anonymous"></script>
</head>
<body>
  <div class="layout">
    <header class="site-header">
      <div>
        <h1>SSC Event Evaluation — Admin</h1>
        <p class="muted small" style="margin:0.25rem 0 0">Signed in as <?= htmlspecialchars($user['name']) ?> <span class="badge badge-admin">Admin</span></p>
      </div>
      <div class="row-actions">
        <a class="btn ghost" href="<?= htmlspecialchars(base_url('/index.php')) ?>">Home</a>
        <button type="button" class="btn" id="btn-logout">Log out</button>
      </div>
    </header>
    <div id="alert-mount"></div>

    <div class="tabs" role="tablist">
      <button type="button" class="tab active" data-tab="overview">Evaluations &amp; analytics</button>
      <button type="button" class="tab" data-tab="events">Events</button>
      <button type="button" class="tab" data-tab="criteria">Criteria</button>
      <button type="button" class="tab" data-tab="users">Users</button>
    </div>

    <div class="tab-panels">
      <section class="active" data-tab-panel="overview">
        <div class="panel">
          <h2>Filters</h2>
          <div class="toolbar">
            <label class="field">
              <span>Event</span>
              <select id="f-event"><option value="">All events</option></select>
            </label>
            <label class="field">
              <span>From date</span>
              <input type="date" id="f-from">
            </label>
            <label class="field">
              <span>To date</span>
              <input type="date" id="f-to">
            </label>
            <label class="field">
              <span>Min rating</span>
              <select id="f-minr">
                <option value="">Any</option>
                <option value="1">1</option>
                <option value="2">2</option>
                <option value="3">3</option>
                <option value="4">4</option>
                <option value="5">5</option>
              </select>
            </label>
            <label class="field">
              <span>Max rating</span>
              <select id="f-maxr">
                <option value="">Any</option>
                <option value="1">1</option>
                <option value="2">2</option>
                <option value="3">3</option>
                <option value="4">4</option>
                <option value="5">5</option>
              </select>
            </label>
            <button type="button" class="btn primary" id="f-apply">Apply filters</button>
          </div>
        </div>
        <div class="grid-2">
          <div class="panel">
            <h2>Overall rating distribution</h2>
            <div class="chart-box"><canvas id="chart-dist"></canvas></div>
          </div>
          <div class="panel">
            <h2>Average by criterion</h2>
            <div class="chart-box"><canvas id="chart-crit"></canvas></div>
          </div>
        </div>
        <div class="panel">
          <h2>Submitted evaluations <span class="muted small" id="eval-count"></span></h2>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Student</th>
                  <th>Event</th>
                  <th>Overall</th>
                  <th>Submitted</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="eval-tbody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <section data-tab-panel="events">
        <div class="panel">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
            <h2 style="margin:0">Events</h2>
            <button type="button" class="btn primary" id="btn-event-new">New event</button>
          </div>
          <div class="table-wrap" style="margin-top:1rem">
            <table>
              <thead><tr><th>Name</th><th>Date</th><th></th></tr></thead>
              <tbody id="events-tbody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <section data-tab-panel="criteria">
        <div class="panel">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
            <h2 style="margin:0">Evaluation criteria</h2>
            <button type="button" class="btn primary" id="btn-crit-new">New criterion</button>
          </div>
          <div class="table-wrap" style="margin-top:1rem">
            <table>
              <thead><tr><th>Name</th><th>Order</th><th>Active</th><th></th></tr></thead>
              <tbody id="criteria-tbody"></tbody>
            </table>
          </div>
        </div>
      </section>

      <section data-tab-panel="users">
        <div class="panel">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
            <h2 style="margin:0">Users</h2>
            <button type="button" class="btn primary" id="btn-user-new">New user</button>
          </div>
          <div class="table-wrap" style="margin-top:1rem">
            <table>
              <thead><tr><th>Name</th><th>Number</th><th>Role</th><th></th></tr></thead>
              <tbody id="users-tbody"></tbody>
            </table>
          </div>
        </div>
      </section>
    </div>
  </div>

  <div class="modal-backdrop" id="modal-root" aria-hidden="true"></div>

  <script>window.__BOOT__ = <?= json_encode($boot, JSON_UNESCAPED_UNICODE) ?>;</script>
  <script src="<?= htmlspecialchars(base_url('/assets/js/alerts.js')) ?>"></script>
  <script src="<?= htmlspecialchars(base_url('/assets/js/admin-dashboard.js')) ?>"></script>
</body>
</html>
