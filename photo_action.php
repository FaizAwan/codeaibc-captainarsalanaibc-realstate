<?php
require_once __DIR__ . '/config/config.php';
require_role(['owner', 'agent']);
$u = auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    flash_set('error', 'Invalid request.');
    redirect('my_properties.php');
}

$action      = val_enum($_POST['action'] ?? '', ['upload', 'delete', 'feature']);
$propertyId  = val_num($_POST['property_id'] ?? null, 1, PHP_INT_MAX);
$photoId     = val_num($_POST['photo_id'] ?? null, 1, PHP_INT_MAX);

if ($action === null || $propertyId === null) {
    flash_set('error', 'Invalid request.');
    redirect('my_properties.php');
}

/* ownership check — prevents IDOR on every action */
$st = db()->prepare('SELECT id, owner_id FROM properties WHERE id = ?');
$st->execute([$propertyId]);
$prop = $st->fetch();
if (!$prop || ((int)$prop['owner_id'] !== (int)$u['id'] && $u['role'] !== 'agent')) {
    flash_set('error', 'You can only manage photos of your own properties.');
    redirect('my_properties.php');
}

$back = 'property_form.php?id=' . $propertyId;

if ($action === 'upload') {
    if (empty($_FILES['photos']) || !is_array($_FILES['photos']['name'])) {
        flash_set('error', 'No photos were selected.'); redirect($back);
    }
    if (!is_dir(UPLOAD_DIR)) { @mkdir(UPLOAD_DIR, 0775, true); }

    $count = 0;
    foreach ($_FILES['photos']['name'] as $i => $name) {
        if ($_FILES['photos']['error'][$i] !== UPLOAD_ERR_OK) continue;
        $tmp  = $_FILES['photos']['tmp_name'][$i];
        $size = (int)$_FILES['photos']['size'][$i];
        if ($size > MAX_IMG_BYTES) continue;

        /* real MIME check — never trust the extension */
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        if (!in_array($mime, ALLOWED_IMG_MIME, true)) continue;

        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $filename = 'p' . $propertyId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extMap[$mime];
        if (!move_uploaded_file($tmp, UPLOAD_DIR . '/' . $filename)) continue;

        /* first photo becomes featured automatically if none exists */
        $has = db()->prepare('SELECT COUNT(*) FROM photos WHERE property_id = ? AND is_featured = 1');
        $has->execute([$propertyId]);
        $featured = ((int)$has->fetchColumn() === 0 && $count === 0) ? 1 : 0;

        db()->prepare('INSERT INTO photos (property_id, filename, is_featured) VALUES (?,?,?)')
           ->execute([$propertyId, $filename, $featured]);
        $count++;
    }
    flash_set($count ? 'success' : 'error', $count ? $count . ' photo(s) uploaded.' : 'No valid photos could be uploaded (JPG/PNG/WebP, max 5 MB).');
    redirect($back);
}

if ($photoId === null) { flash_set('error', 'Missing photo.'); redirect($back); }

$st = db()->prepare('SELECT id, filename, property_id FROM photos WHERE id = ?');
$st->execute([$photoId]);
$photo = $st->fetch();
if (!$photo || (int)$photo['property_id'] !== $propertyId) {
    flash_set('error', 'Photo not found.'); redirect($back);
}

if ($action === 'delete') {
    $file = UPLOAD_DIR . '/' . basename((string)$photo['filename']);
    if (is_file($file)) @unlink($file);
    db()->prepare('DELETE FROM photos WHERE id = ?')->execute([$photoId]);
    flash_set('success', 'Photo removed.');
} elseif ($action === 'feature') {
    db()->prepare('UPDATE photos SET is_featured = 0 WHERE property_id = ?')->execute([$propertyId]);
    db()->prepare('UPDATE photos SET is_featured = 1 WHERE id = ?')->execute([$photoId]);
    flash_set('success', 'Featured photo updated.');
}

redirect($back);