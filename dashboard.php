<?php
require_once 'config/config.php';
$u = require_login();
$pdo = db();

$stats = [];
if ($u['role'] === 'buyer') {
    $q = fn($sql) => (function () use ($pdo, $sql, $u) {
        $s = $pdo->prepare($sql); $s->execute([$u['id']]); return (int)$s->fetchColumn();
    });
    $stats = [
        'Inquiries sent'    => $q('SELECT COUNT(*) FROM inquiries WHERE user_id = ?')(),
        'Visits requested'  => $q('SELECT COUNT(*) FROM visits WHERE buyer_id = ?')(),
        'Pending visits'    => $q('SELECT COUNT(*) FROM visits WHERE buyer_id = ? AND status = "pending"')(),
        'Confirmed visits'  => $q('SELECT COUNT(*) FROM visits WHERE buyer_id = ? AND status = "confirmed"')(),
    ];
    $recent = $pdo->prepare('SELECT v.*, p.title FROM visits v JOIN properties p ON p.id = v.property_id WHERE v.buyer_id = ? ORDER BY v.visit_date DESC LIMIT 5');
    $recent->execute([$u['id']]); $recentRows = $recent->fetchAll();
    $chartTitle = 'Your visit requests by status';
    $chart = $pdo->prepare('SELECT status, COUNT(*) c FROM visits WHERE buyer_id = ? GROUP BY status');
    $chart->execute([$u['id']]);
} else {
    $q = fn($sql) => (function () use ($pdo, $sql, $u) {
        $s = $pdo->prepare($sql); $s->execute([$u['id']]); return (int)$s->fetchColumn();
    });
    $stats = [
        'Total properties' => $q('SELECT COUNT(*) FROM properties WHERE user_id = ?')(),
        'Active listings'  => $q('SELECT COUNT(*) FROM properties WHERE user_id = ? AND status = "available"')(),
        'Total inquiries'  => $q('SELECT COUNT(*) FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE p.user_id = ?')(),
        'Pending visits'   => $q('SELECT COUNT(*) FROM visits v JOIN properties p ON p.id = v.property_id WHERE p.user_id = ? AND v.status = "pending"')(),
        'Total photos'     => $q('SELECT COUNT(*) FROM photos ph JOIN properties p ON p.id = ph.property_id WHERE p.user_id = ?')(),
    ];
    $recent = $pdo->prepare('SELECT i.*, p.title FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE p.user_id = ? ORDER BY i.created_at DESC LIMIT 5');
    $recent->execute([$u['id']]); $recentRows = $recent->fetchAll();
    $chartTitle = 'Inquiries by status';
    $chart = $pdo->prepare('SELECT i.status, COUNT(*) c FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE p.user_id = ? GROUP BY i.status');
    $chart->execute([$u['id']]);
}
$chartData = $chart->fetchAll(PDO::FETCH_KEY_PAIR);
$maxChart = max(1, max($chartData ?: [1]));

$pageTitle = 'Dashboard — EstateHub';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="robots" content="noindex">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="page app-body">
<header class="site-header">
  <div class="container nav-row">
    <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">⌂</span> EstateHub</a>
    <button class="nav-toggle" aria-expanded="false" aria-controls="mainnav">Menu</button>
    <nav id="mainnav" class="main-nav" aria-label="Main">
      <a href="properties.php">Browse</a>
      <a href="dashboard.php" aria-current="page">Dashboard</a>
      <?php if (in_array($u['role'], ['agent','owner'], true)): ?><a href="my_properties.php">My listings</a><?php endif; ?>
      <a href="inquiries.php">Inquiries</a><a href="visits.php">Visits</a>
      <a href="report.php">Report</a>
      <a class="btn btn-sm" href="logout.php">Log out</a>
    </nav>
  </div>
</header>

<main class="container section">
  <div class="page-head">
    <div><h1>Dashboard</h1><p class="muted">Hello, <?= e($u['name']) ?> — you are logged in as a <?= e($u['role']) ?>.</p></div>
    <?php if (in_array($u['role'], ['agent','owner'], true)): ?>
      <a class="btn btn-primary" href="property_form.php">+ Add property</a>
    <?php else: ?>
      <a class="btn btn-primary" href="properties.php">Browse properties</a>
    <?php endif; ?>
  </div>

  <div class="stat-grid">
    <?php foreach ($stats as $label => $value): ?>
      <div class="stat-card"><span class="stat-value"><?= number_format($value) ?></span><span class="stat-label"><?= e($label) ?></span></div>
    <?php endforeach; ?>
  </div>

  <div class="two-col">
    <section class="card">
      <h2><?= e($chartTitle) ?></h2>
      <?php if (!$chartData): ?><p class="muted">No data yet.</p>
      <?php else: ?>
      <div class="chart" role="img" aria-label="Bar chart: <?= e($chartTitle) ?>">
        <?php foreach ($chartData as $status => $count): ?>
          <div class="chart-row">
            <span class="chart-label"><?= e(ucfirst($status)) ?></span>
            <span class="chart-bar-wrap"><span class="chart-bar" style="width: <?= (int)round($count / $maxChart * 100) ?>%"></span></span>
            <span class="chart-value"><?= (int)$count ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>

    <section class="card">
      <h2>Recent activity</h2>
      <?php if (!$recentRows): ?><p class="muted">Nothing yet.</p>
      <?php else: ?>
      <ul class="activity-list">
        <?php foreach ($recentRows as $r): ?>
          <li>
            <strong><?= e($r['title']) ?></strong>
            <?php if (isset($r['visit_date'])): ?>
              <span class="muted">Visit on <?= e($r['visit_date']) ?> at <?= e(substr((string)$r['visit_time'], 0, 5)) ?> — <?= e($r['status']) ?></span>
            <?php else: ?>
              <span class="muted">Inquiry from <?= e($r['name']) ?> — <?= e($r['status']) ?></span>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <p><a class="link" href="<?= $u['role'] === 'buyer' ? 'visits.php' : 'inquiries.php' ?>">View all →</a></p>
    </section>
  </div>
</main>
<script src="assets/js/app.js" defer></script>
</body>
</html>