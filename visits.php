<?php
require_once 'config/config.php';
$u = require_login();
$isBuyer = $u['role'] === 'buyer';

$base = $isBuyer
    ? 'FROM visits v JOIN properties p ON p.id = v.property_id WHERE v.buyer_id = ?'
    : 'FROM visits v JOIN properties p ON p.id = v.property_id WHERE p.user_id = ?';
$params = [$u['id']];

$q = trim($_GET['q'] ?? ''); $status = $_GET['status'] ?? ''; $date = $_GET['date'] ?? '';
if ($q !== '')      { $base .= ' AND p.title LIKE ?'; $params[] = "%$q%"; }
if (in_array($status, ['pending','confirmed','rescheduled','cancelled'], true)) { $base .= ' AND v.status = ?'; $params[] = $status; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $base .= ' AND v.visit_date = ?'; $params[] = $date; }
$base .= ' ORDER BY v.visit_date DESC, v.visit_time DESC';

$stmt = db()->prepare('SELECT v.*, p.title, p.id AS pid ' . $base);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Site visits — EstateHub';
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
      <a href="properties.php">Browse</a><a href="dashboard.php">Dashboard</a>
      <?php if (!$isBuyer): ?><a href="my_properties.php">My listings</a><?php endif; ?>
      <a href="inquiries.php">Inquiries</a><a href="visits.php" aria-current="page">Visits</a><a href="report.php">Report</a>
      <a class="btn btn-sm" href="logout.php">Log out</a>
    </nav>
  </div>
</header>

<main class="container section">
  <div class="page-head"><div><h1><?= $isBuyer ? 'My visit requests' : 'Site visits' ?></h1>
  <p class="muted"><?= count($rows) ?> visit<?= count($rows) === 1 ? '' : 's' ?></p></div></div>

  <form class="filter-bar" method="get" role="search">
    <div class="field grow"><label for="q">Search property</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Property title…"></div>
    <div class="field"><label for="status">Status</label>
      <select id="status" name="status"><option value="">Any</option>
      <?php foreach (['pending','confirmed','rescheduled','cancelled'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="date">Date</label><input id="date" name="date" type="date" value="<?= e($date) ?>"></div>
    <button class="btn" type="submit">Search</button>
    <a class="btn btn-ghost" href="visits.php">Clear</a>
  </form>

  <?php if (!$rows): ?>
    <div class="empty-state"><h2>No visits found</h2><p><?= $isBuyer ? 'Request a visit from any property page to see it here.' : 'Buyer visit requests for your listings appear here.' ?></p></div>
  <?php else: ?>
  <div class="table-wrap">
  <table>
    <caption class="sr-only">Site visits list</caption>
    <thead><tr><th scope="col">Property</th><th scope="col">Date &amp; time</th><th scope="col">Status</th><th scope="col">Notes</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="Property"><a href="property.php?id=<?= (int)$r['pid'] ?>"><?= e($r['title']) ?></a></td>
        <td data-label="Date &amp; time"><?= e(date('D, d M Y', strtotime($r['visit_date']))) ?> at <?= e(substr((string)$r['visit_time'], 0, 5)) ?></td>
        <td data-label="Status"><span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
        <td data-label="Notes"><?= e($r['notes'] ?: '—') ?></td>
        <td data-label="Actions" class="actions">
          <a class="btn btn-sm" href="visit_form.php?id=<?= (int)$r['id'] ?>">Edit</a>
          <form method="post" action="visit_delete.php" class="inline-form" data-confirm="Delete this visit?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>
</main>
<script src="assets/js/app.js" defer></script>
</body>
</html>