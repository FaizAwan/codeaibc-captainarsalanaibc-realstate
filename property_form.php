<?php
require_once __DIR__ . '/config/config.php';
require_role(['owner', 'agent']);
$u = auth();

/* ---------- load existing property (ownership enforced) ---------- */
$id = val_num($_GET['id'] ?? null, 1, PHP_INT_MAX);
$p = null;
if ($id !== null) {
    $st = db()->prepare('SELECT * FROM properties WHERE id = ?');
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p || ((int)$p['owner_id'] !== (int)$u['id'] && $u['role'] !== 'agent')) {
        flash_set('error', 'You can only edit your own properties.');
        redirect('my_properties.php');
    }
}

$types   = ['house', 'apartment', 'penthouse', 'villa', 'commercial', 'office', 'plot'];
$old = fn(string $k) => e((string)($_POST[$k] ?? $p[$k] ?? ''));

/* ---------- handle create / update ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { flash_set('error', 'Session expired — please try again.'); redirect('property_form.php'); }

    $title = val_str($_POST['title'] ?? '', 5, 150);
    $desc  = val_str($_POST['description'] ?? '', 0, 5000) ?? '';
    $city  = val_str($_POST['city'] ?? '', 2, 60);
    $loc   = val_str($_POST['location'] ?? '', 2, 120);
    $type  = val_enum($_POST['type'] ?? '', $types);
    $purp  = val_enum($_POST['purpose'] ?? '', ['sale', 'rent']);
    $stat  = val_enum($_POST['status'] ?? '', ['active', 'sold', 'rented', 'pending']);
    $price = val_num($_POST['price'] ?? null, 1, PHP_INT_MAX);
    $size  = val_num($_POST['size'] ?? null, 1, PHP_INT_MAX);
    $beds  = val_num($_POST['beds'] ?? null, 0, 50);
    $baths = val_num($_POST['baths'] ?? null, 0, 50);

    if (!$title || !$city || !$loc || !$type || !$purp || !$stat || $price === null || $size === null || $beds === null || $baths === null) {
        flash_set('error', 'Please complete every field with valid values.');
        redirect($id !== null ? 'property_form.php?id=' . $id : 'property_form.php');
    }

    if ($id !== null) {
        db()->prepare('UPDATE properties SET title=?, description=?, type=?, purpose=?, status=?, price=?, city=?, location=?, size=?, beds=?, baths=? WHERE id=?')
           ->execute([$title, $desc, $type, $purp, $stat, $price, $city, $loc, $size, $beds, $baths, $id]);
        flash_set('success', 'Property updated.');
        redirect('property_form.php?id=' . $id);
    } else {
        db()->prepare('INSERT INTO properties (owner_id, title, description, type, purpose, status, price, city, location, size, beds, baths, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW())')
           ->execute([$u['id'], $title, $desc, $type, $purp, $stat, $price, $city, $loc, $size, $beds, $baths]);
        $newId = (int)db()->lastInsertId();
        flash_set('success', 'Property created — now add its photos below.');
        redirect('property_form.php?id=' . $newId);
    }
}

/* ---------- photos of this property ---------- */
$photos = [];
if ($id !== null) {
    $ph = db()->prepare('SELECT id, filename, is_featured FROM photos WHERE property_id = ? ORDER BY is_featured DESC, id ASC');
    $ph->execute([$id]);
    $photos = $ph->fetchAll();
}

render_header(($id !== null ? 'Edit Property' : 'Add Property') . ' — Aurum Estates');
?>
<section class="section" style="max-width:860px">
  <div class="section-head"><div><p class="eyebrow"><?= $id !== null ? 'Update listing' : 'New listing' ?></p>
    <h2><?= $id !== null ? 'Edit Property' : 'Add a Property' ?></h2></div>
    <a class="btn btn-outline" href="my_properties.php">My Properties</a></div>

  <form method="post" action="property_form.php<?= $id !== null ? '?id=' . (int)$id : '' ?>" class="search-card" style="grid-template-columns:1fr 1fr">
    <?= csrf_field() ?>
    <div class="field" style="grid-column:1/-1"><label for="p-title">Title</label>
      <input id="p-title" name="title" type="text" required maxlength="150" value="<?= $old('title') ?>" placeholder="e.g. 1 Kanal Modern Villa, DHA Phase 6"></div>
    <div class="field"><label for="p-type">Type</label>
      <select id="p-type" name="type" required>
        <?php foreach ($types as $t): ?><option value="<?= e($t) ?>" <?= (($p['type'] ?? '') === $t) ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label for="p-purpose">Purpose</label>
      <select id="p-purpose" name="purpose" required>
        <option value="sale" <?= (($p['purpose'] ?? '') === 'sale') ? 'selected' : '' ?>>For Sale</option>
        <option value="rent" <?= (($p['purpose'] ?? '') === 'rent') ? 'selected' : '' ?>>For Rent</option>
      </select></div>
    <div class="field"><label for="p-status">Status</label>
      <select id="p-status" name="status" required>
        <?php foreach (['active' => 'Active', 'sold' => 'Sold', 'rented' => 'Rented', 'pending' => 'Pending'] as $k => $lbl): ?>
          <option value="<?= e($k) ?>" <?= (($p['status'] ?? '') === $k) ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="field"><label for="p-price">Price (PKR)</label>
      <input id="p-price" name="price" type="number" min="1" required value="<?= e((string)($p['price'] ?? '')) ?>"></div>
    <div class="field"><label for="p-city">City</label>
      <input id="p-city" name="city" type="text" required maxlength="60" value="<?= $old('city') ?>"></div>
    <div class="field"><label for="p-location">Location / Area</label>
      <input id="p-location" name="location" type="text" required maxlength="120" value="<?= $old('location') ?>"></div>
    <div class="field"><label for="p-size">Size (sq ft)</label>
      <input id="p-size" name="size" type="number" min="1" required value="<?= e((string)($p['size'] ?? '')) ?>"></div>
    <div class="field"><label for="p-beds">Bedrooms</label>
      <input id="p-beds" name="beds" type="number" min="0" max="50" required value="<?= e((string)($p['beds'] ?? '')) ?>"></div>
    <div class="field"><label for="p-baths">Bathrooms</label>
      <input id="p-baths" name="baths" type="number" min="0" max="50" required value="<?= e((string)($p['baths'] ?? '')) ?>"></div>
    <div class="field" style="grid-column:1/-1"><label for="p-desc">Description</label>
      <textarea id="p-desc" name="description" rows="5" maxlength="5000" style="border:1px solid var(--border);border-radius:10px;padding:.7rem .9rem;font:inherit;background:var(--ivory)"><?= $old('description') ?></textarea></div>
    <button class="btn btn-emerald" type="submit" style="grid-column:1/-1"><?= $id !== null ? 'Save Changes' : 'Create Property' ?></button>
  </form>

  <?php if ($id !== null): ?>
    <h2 style="font-family:'Playfair Display',serif;color:var(--emerald);margin:2.4rem 0 1rem">Photo Gallery</h2>

    <?php if ($photos): ?>
      <?php foreach ($photos as $phRow): ?>
        <div class="photo-row">
          <img src="<?= e(photo_url($phRow['filename'])) ?>" alt="Property photo" width="96" height="72" loading="lazy">
          <span class="meta"><?= $phRow['is_featured'] ? '★ Featured photo' : e((string)$phRow['filename']) ?></span>
          <span style="display:flex;gap:.5rem">
            <?php if (!$phRow['is_featured']): ?>
              <form method="post" action="photo_action.php"><?= csrf_field() ?>
                <input type="hidden" name="action" value="feature"><input type="hidden" name="photo_id" value="<?= (int)$phRow['id'] ?>"><input type="hidden" name="property_id" value="<?= (int)$id ?>">
                <button class="btn btn-outline" type="submit">Set Featured</button></form>
            <?php endif; ?>
            <form method="post" action="photo_action.php"><?= csrf_field() ?>
              <input type="hidden" name="action" value="delete"><input type="hidden" name="photo_id" value="<?= (int)$phRow['id'] ?>"><input type="hidden" name="property_id" value="<?= (int)$id ?>">
              <button class="btn btn-danger" type="submit">Remove</button></form>
          </span>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="empty-state"><h3>No photos yet</h3><p>Upload high-resolution photographs below — listings with photos get far more inquiries.</p></div>
    <?php endif; ?>

    <form method="post" action="photo_action.php" enctype="multipart/form-data" style="margin-top:1.4rem">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="upload">
      <input type="hidden" name="property_id" value="<?= (int)$id ?>">
      <div class="field">
        <label for="photoInput" style="display:block;font:600 .9rem Inter,sans-serif;margin-bottom:.4rem">Add photographs (JPG, PNG or WebP — up to 5 MB each)</label>
        <input id="photoInput" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple
               style="border:1px solid var(--border);border-radius:10px;padding:.6rem .9rem;background:var(--ivory);width:100%">
      </div>
      <div id="photoPreview" class="preview-grid" aria-live="polite"></div>
      <button class="btn btn-gold" type="submit" style="margin-top:1rem">Upload Photos</button>
    </form>
  <?php endif; ?>
</section>
<?php render_footer(); ?>