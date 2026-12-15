<?php
require_once 'config/config.php';
$u = require_role('agent', 'owner');

$search = trim($_GET['q'] ?? '');
$sql = 'SELECT p.*, ph.filename,
        (SELECT COUNT(*) FROM photos WHERE property_id = p.id) AS photo_count,
        (SELECT COUNT(*) FROM inquiries WHERE property_id = p.id) AS inq_count
        FROM properties p
        LEFT JOIN photos ph ON ph.property_id = p.id AND ph.is_primary = 1
        WHERE p.user_id = ?';
$params = [$u['id']];
if ($search !== '') { $sql .= ' AND (p.title LIKE ? OR p.city LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
$sql .= ' ORDER BY p.created_at DESC';
$stmt = db()->prepare($sql); $stmt->execute($params);
$listings = $stmt->fetchAll();

$pageTitle = 'My listings — EstateHub';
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
      <a href="my_properties.php" aria-current="page">My listings</a>
      <a href="inquiries.php">Inquiries</a><a href="visits.php">Visits</a><a href="report.php">Report</a>
      <a class="btn btn-sm" href="logout.php">Log out</a>
    </nav>
  </div>
</header>

<main class="container section">
  <div class="page-head">
    <div><h1>My listings</h1><p class="muted"><?= count($listings) ?> propert<?= count($listings) === 1 ? 'y' : 'ies' ?></p></div>
    <a class="btn btn-primary" href="property_form.php">+ Add property</a>
  </div>

  <form class="filter-bar" method="get" role="search">
    <div class="field grow"><label for="q">Search my listings</label><input id="q" name="q" value="<?= e($search) ?>" placeholder="Title or city…"></div>
    <button class="btn" type="submit">Search</button>
    <?php if ($search !== ''): ?><a class="btn btn-ghost" href="my_properties.php">Clear</a><?php endif; ?>
  </form>

  <?php if (!$listings): ?>
    <div class="empty-state"><h2>No listings yet</h2><p>Add your first property to start receiving inquiries.</p>
    <a class="btn btn-primary" href="property_form.php">Add property</a></div>
  <?php else: ?>
  <div class="table-wrap">
  <table>
    <caption class="sr-only">Your property listings</caption>
    <thead><tr><th scope="col">Property</th><th scope="col">Price</th><th scope="col">Status</th><th scope="col">Photos</th><th scope="col">Inquiries</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($listings as $p): ?>
      <tr>
        <td data-label="Property">
          <div class="cell-prop">
            <img src="<?= e(photo_url($p['filename'])) ?>" alt="" width="72" height="54" loading="lazy">
            <div><a href="property.php?id=<?= (int)$p['id'] ?>"><strong><?= e($p['title']) ?></strong></a><br><span class="muted"><?= e($p['city']) ?> · <?= e(ucfirst($p['type'])) ?></span></div>
          </div>
        </td>
        <td data-label="Price">PKR <?= number_format((float)$p['price']) ?></td>
        <td data-label="Status"><span class="badge badge-<?= e($p['status']) ?>"><?= e(ucfirst($p['status'])) ?></span></td>
        <td data-label="Photos"><?= (int)$p['photo_count'] ?></td>
        <td data-label="Inquiries"><?= (int)$p['inq_count'] ?></td>
        <td data-label="Actions" class="actions">
          <a class="btn btn-sm" href="property_form.php?id=<?= (int)$p['id'] ?>">Edit</a>
          <form method="post" action="property_delete.php" class="inline-form" data-confirm="Delete this property and all its photos, inquiries and visits?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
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