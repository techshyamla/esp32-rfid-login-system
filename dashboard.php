<?php
session_start();
if (empty($_SESSION['logged_in'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/db.php';
$pdo = getDB();

$userId = $_SESSION['user_id'];

$user = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$user->execute([$userId]);
$user = $user->fetch();

// Recent scan history
$scans = $pdo->prepare(
    'SELECT rs.uid, rs.status, rs.scanned_at, u.name
     FROM rfid_scans rs
     LEFT JOIN users u ON u.id = rs.user_id
     ORDER BY rs.scanned_at DESC LIMIT 20'
);
$scans->execute();
$scans = $scans->fetchAll();

// Stats
$stats = $pdo->query('SELECT
    COUNT(*) AS total,
    SUM(status="granted") AS granted,
    SUM(status="denied") AS denied
  FROM rfid_scans WHERE DATE(scanned_at) = CURDATE()'
)->fetch();

// All users (admin only)
$users = [];
if ($user['role'] === 'admin') {
    $users = $pdo->query('SELECT * FROM users ORDER BY name')->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard &mdash; RFID Access</title>
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #0f1923;
    color: #e0e6ed;
    min-height: 100vh;
  }

  /* ---- NAV ---- */
  nav {
    background: #16232f;
    border-bottom: 1px solid rgba(255,255,255,0.08);
    padding: 0 32px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    height: 60px;
  }
  .nav-brand { font-size: 17px; font-weight: 700; color: #e94560; letter-spacing: 0.5px; }
  .nav-user  { display: flex; align-items: center; gap: 14px; font-size: 14px; }
  .avatar {
    width: 36px; height: 36px;
    background: linear-gradient(135deg, #e94560, #0f3460);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-weight: 700; font-size: 15px;
  }
  .role-badge {
    font-size: 10px; font-weight: 700;
    padding: 2px 8px; border-radius: 10px;
    background: <?= $user['role'] === 'admin' ? 'rgba(233,69,96,0.25); color:#e94560; border:1px solid #e94560' : 'rgba(40,167,69,0.2); color:#5ce65c; border:1px solid #28a745' ?>;
  }
  .btn-logout {
    background: rgba(255,255,255,0.07);
    border: 1px solid rgba(255,255,255,0.15);
    color: #e0e6ed;
    padding: 6px 16px;
    border-radius: 6px;
    font-size: 13px;
    cursor: pointer;
    text-decoration: none;
  }
  .btn-logout:hover { background: rgba(233,69,96,0.2); border-color: #e94560; }

  /* ---- MAIN ---- */
  main { max-width: 1100px; margin: 36px auto; padding: 0 24px; }

  h2 { font-size: 20px; font-weight: 700; margin-bottom: 20px; }

  /* ---- STAT CARDS ---- */
  .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 36px; }
  .stat-card {
    background: #16232f;
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 14px;
    padding: 22px 24px;
  }
  .stat-card .label { font-size: 12px; color: rgba(255,255,255,0.45); text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 10px; }
  .stat-card .value { font-size: 36px; font-weight: 800; }
  .stat-card.green .value { color: #5ce65c; }
  .stat-card.red   .value { color: #e94560; }
  .stat-card.blue  .value { color: #4da6ff; }

  /* ---- TABLE ---- */
  .table-wrap {
    background: #16232f;
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 14px;
    overflow: hidden;
    margin-bottom: 36px;
  }
  .table-header {
    padding: 18px 24px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
    font-size: 15px;
    font-weight: 700;
  }
  table { width: 100%; border-collapse: collapse; }
  th { background: rgba(255,255,255,0.04); padding: 12px 20px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.7px; color: rgba(255,255,255,0.45); text-align: left; }
  td { padding: 13px 20px; font-size: 14px; border-top: 1px solid rgba(255,255,255,0.05); }
  tr:hover td { background: rgba(255,255,255,0.03); }

  .pill {
    display: inline-block;
    padding: 3px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
  }
  .pill-granted { background: rgba(40,167,69,0.2); color: #5ce65c; }
  .pill-denied  { background: rgba(220,53,69,0.2); color: #e94560; }

  .uid { font-family: monospace; font-size: 13px; color: #4da6ff; }

  /* ---- WELCOME BANNER ---- */
  .welcome {
    background: linear-gradient(135deg, rgba(233,69,96,0.15), rgba(15,52,96,0.3));
    border: 1px solid rgba(233,69,96,0.3);
    border-radius: 14px;
    padding: 24px 28px;
    margin-bottom: 32px;
    display: flex;
    align-items: center;
    gap: 20px;
  }
  .welcome-avatar {
    width: 56px; height: 56px;
    background: linear-gradient(135deg, #e94560, #0f3460);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 24px; font-weight: 800;
    flex-shrink: 0;
  }
  .welcome h3 { font-size: 18px; margin-bottom: 4px; }
  .welcome p  { font-size: 13px; color: rgba(255,255,255,0.55); }
</style>
</head>
<body>

<nav>
  <span class="nav-brand">&#128272; RFID Access Control</span>
  <div class="nav-user">
    <div class="avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
    <span><?= htmlspecialchars($user['name']) ?></span>
    <span class="role-badge"><?= strtoupper($user['role']) ?></span>
    <a href="logout.php" class="btn-logout">Logout</a>
  </div>
</nav>

<main>

  <div class="welcome">
    <div class="welcome-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
    <div>
      <h3>Welcome back, <?= htmlspecialchars($user['name']) ?>!</h3>
      <p>Logged in via RFID &bull; Card UID: <span class="uid"><?= htmlspecialchars($user['rfid_uid']) ?></span></p>
    </div>
  </div>

  <h2>Today's Summary</h2>
  <div class="stats">
    <div class="stat-card blue">
      <div class="label">Total Scans Today</div>
      <div class="value"><?= (int)$stats['total'] ?></div>
    </div>
    <div class="stat-card green">
      <div class="label">Access Granted</div>
      <div class="value"><?= (int)$stats['granted'] ?></div>
    </div>
    <div class="stat-card red">
      <div class="label">Access Denied</div>
      <div class="value"><?= (int)$stats['denied'] ?></div>
    </div>
  </div>

  <h2>Recent Scan History</h2>
  <div class="table-wrap">
    <div class="table-header">Last 20 Scans</div>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Card UID</th>
          <th>User</th>
          <th>Status</th>
          <th>Time</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($scans as $i => $scan): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><span class="uid"><?= htmlspecialchars($scan['uid']) ?></span></td>
          <td><?= $scan['name'] ? htmlspecialchars($scan['name']) : '<span style="color:rgba(255,255,255,0.3)">Unknown</span>' ?></td>
          <td><span class="pill pill-<?= $scan['status'] ?>"><?= strtoupper($scan['status']) ?></span></td>
          <td><?= date('d M Y, H:i:s', strtotime($scan['scanned_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($scans)): ?>
        <tr><td colspan="5" style="text-align:center;color:rgba(255,255,255,0.3);padding:32px">No scans recorded yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($user['role'] === 'admin' && !empty($users)): ?>
  <h2>Registered RFID Users</h2>
  <div class="table-wrap">
    <div class="table-header">All Users</div>
    <table>
      <thead>
        <tr><th>#</th><th>Name</th><th>Email</th><th>Card UID</th><th>Role</th><th>Registered</th></tr>
      </thead>
      <tbody>
        <?php foreach ($users as $i => $u): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= htmlspecialchars($u['name']) ?></td>
          <td><?= htmlspecialchars($u['email'] ?? '—') ?></td>
          <td><span class="uid"><?= htmlspecialchars($u['rfid_uid']) ?></span></td>
          <td><span class="pill pill-<?= $u['role'] === 'admin' ? 'denied' : 'granted' ?>"><?= strtoupper($u['role']) ?></span></td>
          <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

</main>
</body>
</html>
