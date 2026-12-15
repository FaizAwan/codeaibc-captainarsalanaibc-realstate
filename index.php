<?php
require_once 'config/config.php';

$featured = db()->query(
    'SELECT p.*, ph.filename
     FROM properties p
     LEFT JOIN photos ph ON ph.property_id = p.id AND ph.is_primary = 1
     WHERE p.status = "available"
     ORDER BY p.created_at DESC
     LIMIT 6'
)->fetchAll();

$cities = db()->query('SELECT DISTINCT city FROM properties ORDER BY city')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'EstateHub — Find Houses, Plots & Apartments for Sale and Rent';
$pageDesc = 'Browse verified property listings across Pakistan. Search houses, plots, apartments and commercial spaces for sale or rent, and connect directly with agents and owners.';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDesc) ?>">
<meta property="og:type" content="website">
<meta name="twitter:card" content="summary_large_image">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="page">
<header class="site-header">
  <div class="container nav-row">
    <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">⌂</span> EstateHub</a>
    <button class="nav-toggle" aria-expanded="false" aria-controls="mainnav">Menu</button>
    <nav id="mainnav" class="main-nav" aria-label="Main">
      <a href="properties.php">Browse</a>
      <?php if ($u = auth()): ?>
        <a href="dashboard.php">Dashboard</a>
        <?php if (in_array($u['role'], ['agent','owner'], true)): ?><a href="my_properties.php">My listings</a><?php endif; ?>
        <a href="inquiries.php">Inquiries</a>
        <a href="visits.php">Visits</a>
        <span class="nav-user"><?= e($u['name']) ?> (<?= e($u['role']) ?>)</span>
        <a class="btn btn-sm" href="logout.php">Log out</a>
      <?php else: ?>
        <a href="login.php">Log in</a>
        <a class="btn btn-sm" href="register.php">Create account</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main>
  <section class="hero">
    <div class="container hero-inner">
      <p class="eyebrow">Pakistan's trusted property marketplace</p>
      <h1>Find a place you'll love to call home</h1>
      <p class="lead">Verified houses, plots, apartments and commercial spaces — listed directly by licensed agents and owners.</p>
      <form class="hero-search" action="properties.php" method="get" role="search">
        <div class="field">
          <label for="h-city">City</label>
          <select id="h-city" name="city"><option value="">Any city</option>
            <?php foreach ($cities as $c): ?><option value="<?= e($c) ?>"><?= e($c) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="h-purpose">Purpose</label>
          <select id="h-purpose" name="purpose"><option value="">Buy or rent</option><option value="sale">For sale</option><option value="rent">For rent</option></select>
        </div>
        <div class="field">
          <label for="h-type">Type</label>
          <select id="h-type" name="type"><option value="">Any type</option><option value="house">House</option><option value="plot">Plot</option><option value="apartment">Apartment</option><option value="commercial">Commercial</option></select>
        </div>
        <button class="btn btn-primary" type="submit">Search properties</button>
      </form>
    </div>
  </section>

  <section class="container section">
    <div class="section-head">
      <h2>Featured listings</h2>
      <a class="link" href="properties.php">View all properties →</a>
    </div>
    <?php if (!$featured): ?>
      <p class="empty">No listings yet. Agents and owners can add the first property from their dashboard.</p>
    <?php else: ?>
    <div class="card-grid">
      <?php foreach ($featured as $p): ?>
        <article class="prop-card">
          <a href="property.php?id=<?= (int)$p['id'] ?>" class="prop-media">
            <img src="<?= e(photo_url($p['filename'])) ?>" alt="Photo of <?= e($p['title']) ?>" width="640" height="400" loading="lazy">
            <span class="badge badge-<?= e($p['purpose']) ?>"><?= $p['purpose'] === 'sale' ? 'For sale' : 'For rent' ?></span>
          </a>
          <div class="prop-body">
            <h3><a href="property.php?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a></h3>
            <p class="prop-loc"><?= e($p['location']) ?>, <?= e($p['city']) ?></p>
            <p class="prop-price">PKR <?= number_format((float)$p['price']) ?><?= $p['purpose'] === 'rent' ? ' / month' : '' ?></p>
            <ul class="prop-meta">
              <li><?= e($p['bedrooms']) ?> bed</li><li><?= e($p['bathrooms']) ?> bath</li><li><?= rtrim(rtrim((string)$p['size'], '0'), '.') ?> <?= e($p['size_unit']) ?></li>
            </ul>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <section class="container section cta-band">
    <div>
      <h2>Selling or renting your property?</h2>
      <p>Create a free account, publish your listing with photos, and receive inquiries and visit requests directly.</p>
    </div>
    <a class="btn btn-primary btn-lg" href="register.php">List your property free</a>
  </section>
</main>

<footer class="site-footer">
  <div class="container footer-row">
    <p>© <?= date('Y') ?> EstateHub. Find your next home with confidence.</p>
    <nav aria-label="Footer"><a href="properties.php">Browse</a> <a href="register.php">Join</a> <a href="login.php">Log in</a></nav>
  </div>
</footer>
<script src="assets/js/app.js" defer></script>
</body>
</html>