<?php
require_once 'config/config.php';
$u = require_role('agent', 'owner');

$id = (int)($_GET['id'] ?? 0);
$editing = false; $p = null; $errors = [];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM properties WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $u['id']]);
    $p = $stmt->fetch();
    if (!$p) { http_response_code(403); exit('Property not found or not yours.'); }
    $editing = true;
}

$types = ['house' => 'House', 'plot' => 'Plot', 'apartment' => 'Apartment', 'commercial' => 'Commercial'];
$purposes = ['sale' => 'For sale', 'rent' => 'For rent'];
$statuses = ['available' => 'Available', 'sold' => 'Sold', 'rented' => 'Rented'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $data = [
        'title'       => val_str('title', 160),
        'description' => val_str('description', 5000),
        'type'        => val_enum('type', array_keys($types)),
        'purpose'     => val_enum('purpose', array_keys($purposes)),
        'city'        => val_str('city', 80),
        'location'    => val_str('location', 190),
        'price'       => val_num('price', 0),
        'size'        => val_num('size', 0),
        'size_unit'   => val_enum('size_unit', ['marla', 'sqft']),
        'bedrooms'    => max(0, (int)($_POST['bedrooms'] ?? 0)),
        'bathrooms'   => max(0, (int)($_POST['bathrooms'] ?? 0)),
        'status'      => val_enum('status', array_keys($statuses)),
    ];
    foreach (['title','description','type','purpose','city','location','price','size','size_unit','status'] as $k) {
        if ($data[$k] === null || $data[$k] === '') $errors[] = ucfirst(str_replace('_', ' ', $k)) . ' is required.';
    }
    if ($data['price'] !== null && $data['price'] > 999999999999) $errors[] = 'Price is too large.';

    if (!$errors) {
        if ($editing) {
            $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
            $params = array_values($data);
            $params[] = $id;
            db()->prepare("UPDATE properties SET $set WHERE id = ?")->execute($params);
            flash_set('success', 'Property updated.');
        } else {
            $cols = implode(',', array_keys($data));
            $marks = implode(',', array_fill(0, count($data), '?'));
            db()->prepare("INSERT INTO properties (user_id, $cols) VALUES (?, $marks)")
               ->execute(array_merge([$u['id']], array_values($data)));
            $id = (int)db()->lastInsertId();
            flash_set('success', 'Property created. You can now add photos.');
        }
        redirect('property_form.php?id=' . $id);
    }
}

$photos = [];
if ($editing) {
    $stmt = db()->prepare('SELECT * FROM photos WHERE property_id = ? ORDER BY is_primary DESC, id');
    $stmt->execute([$id]);
    $photos = $stmt->fetchAll();
}
$pageTitle = ($editing ? 'Edit property' : 'Add property') . ' — EstateHub';
$v = fn(string $k) => e($_POST[$k] ?? $p[$k] ?? '');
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

<main class="container section narrow">
  <h1><?= $editing ? 'Edit property' : 'Add a new property' ?></h1>

  <?php foreach ($errors as $er): ?><p class="flash flash-error"><?= e($er) ?></p><?php endforeach; ?>
  <?php if ($f = flash_get()): ?><p class="flash flash-<?= e($f['type']) ?>"><?= e($f['msg']) ?></p><?php endif; ?>

  <form class="card form-card" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="field"><label for="title">Title</label><input id="title" name="title" required maxlength="160" value="<?= $v('title') ?>"></div>
    <div class="field"><label for="description">Description</label><textarea id="description" name="description" required rows="5" maxlength="5000"><?= $v('description') ?></textarea></div>
    <div class="form-row">
      <div class="field"><label for="type">Type</label><select id="type" name="type">
        <?php foreach ($types as $k => $lbl): ?><option value="<?= $k ?>" <?= $v('type') === $k ? 'selected' : '' ?>><?= $lbl ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="purpose">Purpose</label><select id="purpose" name="purpose">
        <?php foreach ($purposes as $k => $lbl): ?><option value="<?= $k ?>" <?= $v('purpose') === $k ? 'selected' : '' ?>><?= $lbl ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="status">Status</label><select id="status" name="status">
        <?php foreach ($statuses as $k => $lbl): ?><option value="<?= $k ?>" <?= $v('status') === $k ? 'selected' : '' ?>><?= $lbl ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form-row">
      <div class="field"><label for="city">City</label><input id="city" name="city" required maxlength="80" value="<?= $v('city') ?>"></div>
      <div class="field"><label for="location">Location / address</label><input id="location" name="location" required maxlength="190" value="<?= $v('location') ?>"></div>
    </div>
    <div class="form-row">
      <div class="field"><label for="price">Price (PKR)</label><input id="price" name="price" type="number" min="0" required value="<?= $v('price') ?>"></div>
      <div class="field"><label for="size">Size</label><input id="size" name="size" type="number" min="0" step="0.5" required value="<?= $v('size') ?>"></div>
      <div class="field"><label for="size_unit">Unit</label><select id="size_unit" name="size_unit">
        <option value="marla" <?= $v('size_unit') === 'marla' ? 'selected' : '' ?>>Marla</option>
        <option value="sqft" <?= $v('size_unit') === 'sqft' ? 'selected' : '' ?>>Sq ft</option></select></div>
    </div>
    <div class="form-row">
      <div class="field"><label for="bedrooms">Bedrooms</label><input id="bedrooms" name="bedrooms" type="number" min="0" max="20" value="<?= $v('bedrooms') ?>"></div>
      <div class="field"><label for="bathrooms">Bathrooms</label><input id="bathrooms" name="bathrooms" type="number" min="0" max="20" value="<?= $v('bathrooms') ?>"></div>
    </div>
    <button class="btn btn-primary" type="submit"><?= $editing ? 'Save changes' : 'Create property' ?></button>
  </form>

  <?php if ($editing): ?>
  <section class="card form-card">
    <h2>Photos</h2>
    <?php if ($photos): ?>
    <ul class="photo-list">
      <?php foreach ($photos as $ph): ?>
      <li>
        <img src="<?= e(photo_url($ph['filename'])) ?>" alt="Property photo" width="120" height="90">
        <?php if ($ph['is_primary']): ?><span class="badge badge-available">Primary</span><?php endif; ?>
        <div class="photo-actions">
          <?php if (!$ph['is_primary']): ?>
          <form method="post" action="photo_action.php" class="inline-form"><?= csrf_field() ?>
            <input type="hidden" name="action" value="primary"><input type="hidden" name="photo_id" value="<?= (int)$ph['id'] ?>"><input type="hidden" name="property_id" value="<?= $id ?>">
            <button class="btn btn-sm" type="submit">Set primary</button></form>
          <?php endif; ?>
          <form method="post" action="photo_action.php" class="inline-form" data-confirm="Delete this photo?"><?= csrf_field() ?>
            <input type="hidden" name="action" value="delete"><input type="hidden" name="photo_id" value="<?= (int)$ph['id'] ?>"><input type="hidden" name="property_id" value="<?= $id ?>">
            <button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php else: ?><p class="muted">No photos yet — upload the first one below.</p><?php endif; ?>

    <form method="post" action="photo_action.php" enctype="multipart/form-data" class="upload-form">
      <?= csrf_field() ?><input type="hidden" name="action" value="upload"><input type="hidden" name="property_id" value="<?= $id ?>">
      <div class="field"><label for="photos">Add photos (JPG, PNG or WebP, max 4 MB each)</label>
      <input id="photos" name="photos[]" type="file" accept=".jpg,.jpeg,.png,.webp" multiple required></div>
      <button class="btn" type="submit">Upload photos</button>
    </form>
  </section>
  <?php endif; ?>
</main>
<script src="assets/js/app.js" defer></script>
</body>
</html>