<?php

// dashboard.php (fixed)
// require auth guard (should call session_start() and check user in api/auth.php)
require __DIR__ . '/api/auth.php';

$username = $_SESSION['username'] ?? 'User';
$role     = $_SESSION['role'] ?? 'VOTER';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>Dashboard · OVS</title>
  <style>
    body{margin:0;font-family:system-ui,Segoe UI,Roboto,Arial;background:#f4f7f6;color:#1b1b1b}
    header{background:#0e9f6e;color:#fff;padding:14px 20px;display:flex;justify-content:space-between;align-items:center}
    header a{color:#fff;text-decoration:none;margin-left:16px}
    .wrap{max-width:1000px;margin:24px auto;padding:0 16px}
    .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px}
    .card{background:#fff;border:1px solid #e6ece8;border-radius:14px;box-shadow:0 10px 20px rgba(0,0,0,.05);padding:16px}
    .card h3{margin:4px 0 10px}
    .muted{color:#66736b;font-size:14px}
    .btn{display:inline-block;padding:10px 14px;border-radius:10px;background:#0e9f6e;color:#fff;text-decoration:none}
    .btn.secondary{background:#2f855a}
    .brand{display:flex;align-items:center;gap:12px}
    .brand img{width:48px;height:48px;border-radius:8px;object-fit:cover}
  </style>
</head>
<body>
  <header>
    <div class="brand" style="align-items:center;">
      <!-- If you saved your illustration to assets/ovs-illustration.png, it will show here.
           Otherwise replace the src with your actual path (for example: /ovs/assets/your-image.png) -->
      <img src="assets/ovs-illustration.png" alt="OVS" onerror="this.style.display='none'"/>
      <div><strong>OVS</strong> · Dashboard</div>
    </div>

    <nav>
      <span>Hi, <?= htmlspecialchars($username) ?> (<?= htmlspecialchars($role) ?>)</span>
      <!-- Relative logout path (calls ovs/api/logout.php) -->
<!-- ব্যাবহার করো এই absolute path -->
<a href="/ovs/api/logout.php">Logout</a>
    </nav>
  </header>

  <div class="wrap">
    <?php if ($role === 'ADMIN'): ?>
      <h2>Admin Panel</h2>
      <p class="muted">Manage elections, candidates, and view results.</p>
      <div class="grid">
        <div class="card">
          <h3>Create Election</h3>
          <p class="muted">Add a new election with title & schedule.</p>
          <a class="btn" href="admin/elections-create.php">Open</a>
        </div>
        <div class="card">
          <h3>Manage Candidates</h3>
          <p class="muted">Add / edit candidates under positions.</p>
          <a class="btn" href="admin/candidates.php">Open</a>
        </div>
        <div class="card">
          <h3>Voters / Users</h3>
          <p class="muted">See user list, roles and statuses.</p>
          <a class="btn" href="admin/users.php">Open</a>
        </div>
        <div class="card">
          <h3>Results & Reports</h3>
          <p class="muted">Live count & final results.</p>
          <a class="btn" href="admin/results.php">Open</a>
        </div>
      </div>

    <?php else: ?>
      <h2>Voter Dashboard</h2>
      <p class="muted">See available elections, cast your vote and view results.</p>
      <div class="grid">
        <div class="card">
          <h3>Available Elections</h3>
          <p class="muted">Elections you can vote in right now.</p>
          <a class="btn" href="elections.php">View</a>
        </div>

        <div class="card">
          <h3>Your Votes</h3>
          <p class="muted">History of your ballots (if allowed).</p>
          <a class="btn" href="my-votes.php">Open</a>
        </div>

        <div class="card">
          <h3>Results</h3>
          <p class="muted">Published results of completed elections.</p>
          <a class="btn" href="results.php">Open</a>
        </div>

        <div class="card">
          <h3>Profile</h3>
          <p class="muted">Update your name, photo, password.</p>
          <a class="btn secondary" href="profile.php">Manage</a>
        </div>
      </div>

    <?php endif; ?>
  </div>
</body>
</html>
