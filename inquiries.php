<?php
require_once 'config/config.php';
$u = require_login();
$isBuyer = $u['role'] === 'buyer';

/* Buyers see inquiries they sent; agents/owners see inquiries on their own listings */
$base = $isBuyer
    ? 'FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE i.user_id = ?'
    : 'FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE p.user_id = ?';
$params = [$u['id']];

$q = trim($_GET['q'] ?? ''); $status = $_GET['status'] ?? ''; $date = $_GET['date'] ?? '';
if ($q !== '')      { $base .= ' AND (i.name LIKE ? OR p.title LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if (in_array($status, ['new','contacted','closed'], true)) { $base .= ' AND i.status = ?'; $params[] = $status; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $base .= ' AND DATE(i.created_at) = ?'; $params[] = $date; }
$base .= ' ORDER BY i.created_at DESC';

$stmt = db()->prepare('SELECT i.*, p.title, p.id AS pid ' . $base);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Inquiries — EstateHub';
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
      <a href="inquiries.php" aria-current="page">Inquiries</a><a href="visits.php">Visits</a><a href="report.php">Report</a>
      <a class="btn btn-sm" href="logout.php">Log out</a>
    </nav>
  </div>
</header>

<main class="container section">
  <div class="page-head"><div><h1><?= $isBuyer ? 'My inquiries' : 'Property inquiries' ?></h1>
  <p class="muted"><?= count($rows) ?> inquir<?= count($rows) === 1 ? 'y' : 'ies' ?></p></div></div>

  <form class="filter-bar" method="get" role="search">
    <div class="field grow"><label for="q">Search</label><input id="q" name="q" value="<?= e($q) ?>" placeholder="Property or name…"></div>
    <div class="field"><label for="status">Status</label>
      <select id="status" name="status"><option value="">Any</option>
      <?php foreach (['new','contacted','closed'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="date">Date</label><input id="date" name="date" type="date" value="<?= e($date) ?>"></div>
    <button class="btn" type="submit">Search</button>
    <a class="btn btn-ghost" href="inquiries.php">Clear</a>
  </form>

  <?php if (!$rows): ?>
    <div class="empty-state"><h2>No inquiries found</h2><p><?= $isBuyer ? 'Inquiries you send from property pages will appear here.' : 'When buyers contact you about your listings, inquiries appear here.' ?></p></div>
  <?php else: ?>
  <div class="table-wrap">
  <table>
    <caption class="sr-only">Inquiries list</caption>
    <thead><tr><th scope="col">Property</th><th scope="col">From</th><th scope="col">Message</th><th scope="col">Status</th><th scope="col">Date</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td data-label="Property"><a href="property.php?id=<?= (int)$r['pid'] ?>"><?= e($r['title']) ?></a></td>
        <td data-label="From"><?= e($r['name']) ?><br><span class="muted"><?= e($r['contact']) ?></span></td>
        <td data-label="Message" class="msg-cell"><?= e(mb_strimwidth($r['message'], 0, 80, '…')) ?></td>
        <td data-label="Status"><span class="badge badge-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
        <td data-label="Date"><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
        <td data-label="Actions" class="actions">
          <?php if (!$isBuyer): ?>
            <a class="btn btn-sm" href="inquiry_form.php?id=<?= (int)$r['id'] ?>">Edit</a>
            <form method="post" action="inquiry_delete.php" class="inline-form" data-confirm="Delete this inquiry?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit">Delete</button>
            </form>
          <?php else: ?>
            <span class="muted">—</span>
          <?php endif; ?>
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