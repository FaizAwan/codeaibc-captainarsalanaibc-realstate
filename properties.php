<?php
require_once 'config/config.php';

$pageTitle = 'Browse Properties — EstateHub';
$pageDesc = 'Search houses, plots, apartments and commercial property for sale and rent. Filter by city, price, size and bedrooms.';

/* Build filters with AND logic, all via prepared statements */
$where = []; $params = [];
if (($_GET['city'] ?? '') !== '')      { $where[] = 'p.city = ?';            $params[] = trim($_GET['city']); }
if (($_GET['type'] ?? '') !== '')      { $where[] = 'p.type = ?';            $params[] = $_GET['type']; }
if (($_GET['purpose'] ?? '') !== '')   { $where[] = 'p.purpose = ?';         $params[] = $_GET['purpose']; }
if (($_GET['status'] ?? '') !== '')    { $where[] = 'p.status = ?';          $params[] = $_GET['status']; }
if (($_GET['beds'] ?? '') !== '')      { $where[] = 'p.bedrooms >= ?';       $params[] = (int)$_GET['beds']; }
foreach (['min_price' => 'p.price >= ?', 'max_price' => 'p.price <= ?',
          'min_size' => 'p.size >= ?', 'max_size' => 'p.size <= ?'] as $k => $cond) {
    $v = val_num($k); // reuse validation on GET numbers
    if (isset($_GET[$k]) && $_GET[$k] !== '' && $v !== null) { $where[] = $cond; $params[] = $v; }
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$perPage = 9;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare("SELECT COUNT(*) FROM properties p $whereSql");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

$stmt = db()->prepare(
    "SELECT p.*, ph.filename, u.name AS owner_name
     FROM properties p
     LEFT JOIN photos ph ON ph.property_id = p.id AND ph.is_primary = 1
     JOIN users u ON u.id = p.user_id
     $whereSql ORDER BY p.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$listings = $stmt->fetchAll();

$cities = db()->query('SELECT DISTINCT city FROM properties ORDER BY city')->fetchAll(PDO::FETCH_COLUMN);

function qs(array $overrides = []): string {
    $q = array_merge($_GET, $overrides);
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null);
    return $q ? '?' . http_build_query($q) : '';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="page">
<header class="site-header">
  <div class="container nav-row">
    <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">⌂</span> EstateHub</a>
    <button class="nav-toggle" aria-expanded="false" aria-controls="mainnav">Menu</button>
    <nav id="mainnav" class="main-nav" aria-label="Main">
      <a href="properties.php" aria-current="page">Browse</a>
      <?php if ($u = auth()): ?>
        <a href="dashboard.php">Dashboard</a>
        <?php if (in_array($u['role'], ['agent','owner'], true)): ?><a href="my_properties.php">My listings</a><?php endif; ?>
        <a href="inquiries.php">Inquiries</a>
        <a href="visits.php">Visits</a>
        <a class="btn btn-sm" href="logout.php">Log out</a>
      <?php else: ?>
        <a href="login.php">Log in</a><a class="btn btn-sm" href="register.php">Create account</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main class="container section">
  <h1>Browse properties</h1>
  <p class="muted"><?= $total ?> result<?= $total === 1 ? '' : 's' ?> found</p>

  <form class="filter-bar" method="get" action="properties.php">
    <div class="field"><label for="f-city">City</label>
      <select id="f-city" name="city"><option value="">Any</option>
      <?php foreach ($cities as $c): ?><option value="<?= e($c) ?>" <?= (($_GET['city'] ?? '') === $c) ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="f-type">Type</label>
      <select id="f-type" name="type"><option value="">Any</option>
      <?php foreach (['house'=>'House','plot'=>'Plot','apartment'=>'Apartment','commercial'=>'Commercial'] as $k=>$v): ?>
        <option value="<?= $k ?>" <?= (($_GET['type'] ?? '') === $k) ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="f-purpose">Purpose</label>
      <select id="f-purpose" name="purpose"><option value="">Any</option><option value="sale" <?= (($_GET['purpose'] ?? '') === 'sale') ? 'selected' : '' ?>>Sale</option><option value="rent" <?= (($_GET['purpose'] ?? '') === 'rent') ? 'selected' : '' ?>>Rent</option></select></div>
    <div class="field"><label for="f-minp">Min price</label><input id="f-minp" name="min_price" type="number" min="0" value="<?= e($_GET['min_price'] ?? '') ?>"></div>
    <div class="field"><label for="f-maxp">Max price</label><input id="f-maxp" name="max_price" type="number" min="0" value="<?= e($_GET['max_price'] ?? '') ?>"></div>
    <div class="field"><label for="f-mins">Min size</label><input id="f-mins" name="min_size" type="number" min="0" step="0.5" value="<?= e($_GET['min_size'] ?? '') ?>"></div>
    <div class="field"><label for="f-maxs">Max size</label><input id="f-maxs" name="max_size" type="number" min="0" step="0.5" value="<?= e($_GET['max_size'] ?? '') ?>"></div>
    <div class="field"><label for="f-beds">Min beds</label><input id="f-beds" name="beds" type="number" min="0" max="20" value="<?= e($_GET['beds'] ?? '') ?>"></div>
    <button class="btn btn-primary" type="submit">Apply filters</button>
    <a class="btn btn-ghost" href="properties.php">Reset</a>
  </form>

  <?php if (!$listings): ?>
    <div class="empty-state"><h2>No properties match your filters</h2>
    <p>Try widening the price or size range, or <a href="properties.php">reset all filters</a>.</p></div>
  <?php else: ?>
  <div class="card-grid">
    <?php foreach ($listings as $p): ?>
      <article class="prop-card">
        <a href="property.php?id=<?= (int)$p['id'] ?>" class="prop-media">
          <img src="<?= e(photo_url($p['filename'])) ?>" alt="Photo of <?= e($p['title']) ?>" width="640" height="400" loading="lazy">
          <span class="badge badge-<?= e($p['purpose']) ?>"><?= $p['purpose'] === 'sale' ? 'For sale' : 'For rent' ?></span>
        </a>
        <div class="prop-body">
          <h2 class="prop-title"><a href="property.php?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a></h2>
          <p class="prop-loc"><?= e($p['location']) ?>, <?= e($p['city']) ?></p>
          <p class="prop-price">PKR <?= number_format((float)$p['price']) ?><?= $p['purpose'] === 'rent' ? ' / month' : '' ?></p>
          <ul class="prop-meta"><li><?= e($p['bedrooms']) ?> bed</li><li><?= e($p['bathrooms']) ?> bath</li><li><?= rtrim(rtrim((string)$p['size'], '0'), '.') ?> <?= e($p['size_unit']) ?></li><li><?= e(ucfirst($p['status'])) ?></li></ul>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <?php if ($pages > 1): ?>
  <nav class="pagination" aria-label="Search result pages">
    <?php if ($page > 1): ?><a class="btn btn-sm" href="<?= e(qs(['page' => $page - 1])) ?>">← Previous</a><?php endif; ?>
    <span>Page <?= $page ?> of <?= $pages ?></span>
    <?php if ($page < $pages): ?><a class="btn btn-sm" href="<?= e(qs(['page' => $page + 1])) ?>">Next →</a><?php endif; ?>
  </nav>
  <?php endif; ?>
  <?php endif; ?>
</main>
<script src="assets/js/app.js" defer></script>
</body>
</html>