<?php
require_once 'config/config.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT p.*, u.name AS owner_name, u.phone AS owner_phone, u.email AS owner_email, u.role AS owner_role
                       FROM properties p JOIN users u ON u.id = p.user_id WHERE p.id = ?');
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) { http_response_code(404); exit('<h1>Property not found</h1><p><a href="properties.php">Back to browse</a></p>'); }

$stmt = db()->prepare('SELECT filename, is_primary FROM photos WHERE property_id = ? ORDER BY is_primary DESC, id');
$stmt->execute([$id]);
$photos = $stmt->fetchAll();

$buyer = auth() && auth()['role'] === 'buyer' ? auth() : null;
$errors = [];

/* Inquiry: guests or logged-in users */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'inquiry') {
    $name = val_str('name', 120); $contact = val_str('contact', 120); $message = val_str('message', 2000);
    if (!$name) $errors[] = 'Please enter your name.';
    if (!$contact) $errors[] = 'Please enter a phone number or email.';
    if (!$message) $errors[] = 'Please write a short message.';
    if (!$errors) {
        db()->prepare('INSERT INTO inquiries (property_id, user_id, name, contact, message) VALUES (?,?,?,?,?)')
           ->execute([$id, auth()['id'] ?? null, $name, $contact, $message]);
        flash_set('success', 'Your inquiry has been sent. The advertiser will contact you soon.');
        redirect('property.php?id=' . $id . '#inquiry');
    }
}

/* Visit request: buyers only */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'visit') {
    if (!$buyer) { flash_set('error', 'Please log in as a buyer to request a visit.'); redirect('login.php'); }
    $date = $_POST['visit_date'] ?? ''; $time = $_POST['visit_time'] ?? '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) $errors[] = 'Please choose a valid date.';
    if (!preg_match('/^\d{2}:\d{2}$/', $time)) $errors[] = 'Please choose a valid time.';
    if (!$errors) {
        db()->prepare('INSERT INTO visits (property_id, buyer_id, visit_date, visit_time, notes) VALUES (?,?,?,?,?)')
           ->execute([$id, $buyer['id'], $date, $time, val_str('notes', 400, false)]);
        flash_set('success', 'Visit requested! The advertiser will confirm shortly.');
        redirect('property.php?id=' . $id . '#visit');
    }
}

$priceLabel = 'PKR ' . number_format((float)$p['price']) . ($p['purpose'] === 'rent' ? ' / month' : '');
$pageTitle = $p['title'] . ' — EstateHub';
$pageDesc = mb_substr($p['description'], 0, 155);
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
<script type="application/ld+json">
<?= json_encode([
  '@context' => 'https://schema.org', '@type' => 'RealEstateListing',
  'name' => $p['title'], 'description' => $pageDesc,
  'url' => 'property.php?id=' . $p['id'],
  'address' => ['@type' => 'PostalAddress', 'streetAddress' => $p['location'], 'addressLocality' => $p['city']],
  'offers' => ['@type' => 'Offer', 'price' => (float)$p['price'], 'priceCurrency' => 'PKR',
               'availability' => $p['status'] === 'available' ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut']
], JSON_UNESCAPED_SLASHES) ?>
</script>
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
        <a href="inquiries.php">Inquiries</a><a href="visits.php">Visits</a>
        <a class="btn btn-sm" href="logout.php">Log out</a>
      <?php else: ?>
        <a href="login.php">Log in</a><a class="btn btn-sm" href="register.php">Create account</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main class="container section">
  <nav class="crumbs" aria-label="Breadcrumb"><a href="index.php">Home</a> / <a href="properties.php">Properties</a> / <span><?= e($p['title']) ?></span></nav>

  <div class="detail-grid">
    <div>
      <div class="gallery" id="gallery">
        <img id="gallery-main" src="<?= e(photo_url($photos[0]['filename'] ?? null)) ?>" alt="Main photo of <?= e($p['title']) ?>" width="960" height="600">
        <?php if (count($photos) > 1): ?>
        <div class="gallery-thumbs" role="list">
          <?php foreach ($photos as $i => $ph): ?>
            <button type="button" class="thumb <?= $i === 0 ? 'active' : '' ?>" data-src="<?= e(photo_url($ph['filename'])) ?>" aria-label="View photo <?= $i + 1 ?>">
              <img src="<?= e(photo_url($ph['filename'])) ?>" alt="" width="120" height="80" loading="lazy">
            </button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <h1><?= e($p['title']) ?></h1>
      <p class="prop-loc"><?= e($p['location']) ?>, <?= e($p['city']) ?></p>
      <p class="detail-price"><?= e($priceLabel) ?></p>

      <ul class="spec-grid">
        <li><span class="spec-label">Type</span><strong><?= e(ucfirst($p['type'])) ?></strong></li>
        <li><span class="spec-label">Purpose</span><strong><?= e(ucfirst($p['purpose'])) ?></strong></li>
        <li><span class="spec-label">Size</span><strong><?= rtrim(rtrim((string)$p['size'], '0'), '.') ?> <?= e($p['size_unit']) ?></strong></li>
        <li><span class="spec-label">Bedrooms</span><strong><?= (int)$p['bedrooms'] ?></strong></li>
        <li><span class="spec-label">Bathrooms</span><strong><?= (int)$p['bathrooms'] ?></strong></li>
        <li><span class="spec-label">Status</span><strong><?= e(ucfirst($p['status'])) ?></strong></li>
      </ul>

      <h2>Description</h2>
      <p class="description"><?= nl2br(e($p['description'])) ?></p>
    </div>

    <aside class="detail-side">
      <div class="card contact-card">
        <h2>Listed by</h2>
        <p><strong><?= e($p['owner_name']) ?></strong> (<?= e($p['owner_role']) ?>)</p>
        <?php if ($p['owner_phone']): ?><p>📞 <?= e($p['owner_phone']) ?></p><?php endif; ?>

        <h3 id="inquiry">Send an inquiry</h3>
        <?php foreach ($errors as $er): ?><p class="form-error"><?= e($er) ?></p><?php endforeach; ?>
        <form method="post" action="property.php?id=<?= $id ?>#inquiry">
          <?= csrf_field() ?><input type="hidden" name="form" value="inquiry">
          <div class="field"><label for="iq-name">Your name</label><input id="iq-name" name="name" required maxlength="120" value="<?= e($_POST['name'] ?? auth()['name'] ?? '') ?>"></div>
          <div class="field"><label for="iq-contact">Phone or email</label><input id="iq-contact" name="contact" required maxlength="120" value="<?= e($_POST['contact'] ?? '') ?>"></div>
          <div class="field"><label for="iq-msg">Message</label><textarea id="iq-msg" name="message" required maxlength="2000" rows="4"><?= e($_POST['message'] ?? '') ?></textarea></div>
          <button class="btn btn-primary" type="submit">Send inquiry</button>
        </form>

        <h3 id="visit">Request a site visit</h3>
        <?php if ($buyer): ?>
        <form method="post" action="property.php?id=<?= $id ?>#visit">
          <?= csrf_field() ?><input type="hidden" name="form" value="visit">
          <div class="field"><label for="v-date">Preferred date</label><input id="v-date" name="visit_date" type="date" required></div>
          <div class="field"><label for="v-time">Preferred time</label><input id="v-time" name="visit_time" type="time" required></div>
          <div class="field"><label for="v-notes">Notes (optional)</label><input id="v-notes" name="notes" maxlength="400"></div>
          <button class="btn" type="submit">Request visit</button>
        </form>
        <?php else: ?>
        <p class="muted"><a href="login.php">Log in as a buyer</a> to request a site visit.</p>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</main>
<script src="assets/js/app.js" defer></script>
</body>
</html>