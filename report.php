<?php
require_once 'config/config.php';
$u = require_login();
$isBuyer = $u['role'] === 'buyer';

$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01');
$to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'] ?? '')   ? $_GET['to']   : date('Y-m-d');

$pdo = db();
if ($isBuyer) {
    $props = [];
    $inq = $pdo->prepare('SELECT i.*, p.title FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE i.user_id = ? AND DATE(i.created_at) BETWEEN ? AND ? ORDER BY i.created_at');
    $inq->execute([$u['id'], $from, $to]); $inqRows = $inq->fetchAll();
    $vis = $pdo->prepare('SELECT v.*, p.title FROM visits v JOIN properties p ON p.id = v.property_id WHERE v.buyer_id = ? AND v.visit_date BETWEEN ? AND ? ORDER BY v.visit_date');
    $vis->execute([$u['id'], $from, $to]); $visRows = $vis->fetchAll();
} else {
    $pr = $pdo->prepare('SELECT * FROM properties WHERE user_id = ? AND DATE(created_at) BETWEEN ? AND ? ORDER BY created_at');
    $pr->execute([$u['id'], $from, $to]); $props = $pr->fetchAll();
    $inq = $pdo->prepare('SELECT i.*, p.title FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE p.user_id = ? AND DATE(i.created_at) BETWEEN ? AND ? ORDER BY i.created_at');
    $inq->execute([$u['id'], $from, $to]); $inqRows = $inq->fetchAll();
    $vis = $pdo->prepare('SELECT v.*, p.title FROM visits v JOIN properties p ON p.id = v.property_id WHERE p.user_id = ? AND v.visit_date BETWEEN ? AND ? ORDER BY v.visit_date');
    $vis->execute([$u['id'], $from, $to]); $visRows = $vis->fetchAll();
}
$pageTitle = 'Report — EstateHub';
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
<body class="page app-body report-page">
<header class="site-header no-print">
  <div class="container nav-row">
    <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">⌂</span> EstateHub</a>
    <button class="nav-toggle" aria-expanded="false" aria-controls="mainnav">Menu</button>
    <nav id="mainnav" class="main-nav" aria-label="Main">
      <a href="dashboard.php">Dashboard</a><a href="report.php" aria-current="page">Report</a>
      <a class="btn btn-sm" href="logout.php">Log out</a>
    </nav>
  </div>
</header>

<main class="container section">
  <div class="page-head no-print">
    <div><h1>Printable report</h1><p class="muted">Date range: <?= e(date('d M Y', strtotime($from))) ?> – <?= e(date('d M Y', strtotime($to))) ?></p></div>
    <button class="btn btn-primary" onclick="window.print()" type="button">Print report</button>
  </div>

  <form class="filter-bar no-print" method="get">
    <div class="field"><label for="from">From</label><input id="from" name="from" type="date" value="<?= e($from) ?>"></div>
    <div class="field"><label for="to">To</label><input id="to" name="to" type="date" value="<?= e($to) ?>"></div>
    <button class="btn" type="submit">Update report</button>
  </form>

  <p class="report-meta">Report for <strong><?= e($u['name']) ?></strong> (<?= e($u['role']) ?>) · generated <?= e(date('d M Y H:i')) ?></p>

  <?php if (!$isBuyer): ?>
  <section class="report-block">
    <h2>Properties (<?= count($props) ?>)</h2>
    <?php if (!$props): ?><p class="muted">No properties created in this period.</p>
    <?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th scope="col">Title</th><th scope="col">City</th><th scope="col">Type</th><th scope="col">Purpose</th><th scope="col">Price (PKR)</th><th scope="col">Status</th></tr></thead>
      <tbody>
      <?php foreach ($props as $p): ?>
        <tr><td><?= e($p['title']) ?></td><td><?= e($p['city']) ?></td><td><?= e(ucfirst($p['type'])) ?></td>
        <td><?= e(ucfirst($p['purpose'])) ?></td><td><?= number_format((float)$p['price']) ?></td><td><?= e(ucfirst($p['status'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <section class="report-block">
    <h2>Inquiries (<?= count($inqRows) ?>)</h2>
    <?php if (!$inqRows): ?><p class="muted">No inquiries in this period.</p>
    <?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th scope="col">Date</th><th scope="col">Property</th><th scope="col">From</th><th scope="col">Status</th></tr></thead>
      <tbody>
      <?php foreach ($inqRows as $r): ?>
        <tr><td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td><td><?= e($r['title']) ?></td><td><?= e($r['name']) ?> (<?= e($r['contact']) ?>)</td><td><?= e(ucfirst($r['status'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </section>

  <section class="report-block">
    <h2>Site visits (<?= count($visRows) ?>)</h2>
    <?php if (!$visRows): ?><p class="muted">No visits in this period.</p>
    <?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th scope="col">Date</th><th scope="col">Time</th><th scope="col">Property</th><th scope="col">Status</th><th scope="col">Notes</th></tr></thead>
      <tbody>
      <?php foreach ($visRows as $r): ?>
        <tr><td><?= e(date('d M Y', strtotime($r['visit_date']))) ?></td><td><?= e(substr((string)$r['visit_time'], 0, 5)) ?></td><td><?= e($r['title']) ?></td><td><?= e(ucfirst($r['status'])) ?></td><td><?= e($r['notes'] ?: '—') ?></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?>
  </section>
</main>
<script src="assets/js/app.js" defer></script>
</body>
</html>