<?php
require_once 'config/config.php';
$u = require_role('agent', 'owner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('my_properties.php');
csrf_verify();

$propertyId = (int)($_POST['property_id'] ?? 0);
$action = $_POST['action'] ?? '';

/* Ownership check: the property must belong to the logged-in user */
$stmt = db()->prepare('SELECT id FROM properties WHERE id = ? AND user_id = ?');
$stmt->execute([$propertyId, $u['id']]);
if (!$stmt->fetch()) { http_response_code(403); exit('Not allowed.'); }

if ($action === 'upload' && !empty($_FILES['photos'])) {
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $files = $_FILES['photos'];
    $saved = 0;
    foreach ($files['name'] as $i => $name) {
        if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
        if ($files['size'][$i] > 4 * 1024 * 1024) continue;
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($files['tmp_name'][$i]);
        if (!isset($allowed[$mime])) continue;
        if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0775, true);
        $filename = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($files['tmp_name'][$i], UPLOAD_DIR . '/' . $filename)) continue;

        /* Generate a thumbnail with GD (max 640px wide) */
        [$w, $h] = getimagesize(UPLOAD_DIR . '/' . $filename);
        $scale = min(1, 640 / $w);
        $tw = (int)max(1, $w * $scale); $th = (int)max(1, $h * $scale);
        $src = match ($mime) {
            'image/jpeg' => imagecreatefromjpeg(UPLOAD_DIR . '/' . $filename),
            'image/png'  => imagecreatefrompng(UPLOAD_DIR . '/' . $filename),
            default      => imagecreatefromwebp(UPLOAD_DIR . '/' . $filename),
        };
        $thumb = imagecreatetruecolor($tw, $th);
        imagecopyresampled($thumb, $src, 0, 0, 0, 0, $tw, $th, $w, $h);
        imagejpeg($thumb, UPLOAD_DIR . '/thumb_' . $filename, 82);
        imagedestroy($thumb); imagedestroy($src);

        $has = db()->prepare('SELECT COUNT(*) FROM photos WHERE property_id = ?');
        $has->execute([$propertyId]);
        db()->prepare('INSERT INTO photos (property_id, filename, is_primary) VALUES (?,?,?)')
           ->execute([$propertyId, $filename, ((int)$has->fetchColumn() === 0 && $saved === 0) ? 1 : 0]);
        $saved++;
    }
    flash_set('success', $saved . ' photo' . ($saved === 1 ? '' : 's') . ' uploaded.');
} elseif ($action === 'delete') {
    $photoId = (int)($_POST['photo_id'] ?? 0);
    $stmt = db()->prepare('SELECT ph.* FROM photos ph JOIN properties p ON p.id = ph.property_id WHERE ph.id = ? AND p.user_id = ?');
    $stmt->execute([$photoId, $u['id']]);
    if ($ph = $stmt->fetch()) {
        foreach ([$ph['filename'], 'thumb_' . $ph['filename']] as $f) {
            if (is_file(UPLOAD_DIR . '/' . $f)) @unlink(UPLOAD_DIR . '/' . $f);
        }
        db()->prepare('DELETE FROM photos WHERE id = ?')->execute([$photoId]);
        flash_set('success', 'Photo deleted.');
    }
} elseif ($action === 'primary') {
    $photoId = (int)($_POST['photo_id'] ?? 0);
    $stmt = db()->prepare('SELECT ph.property_id FROM photos ph JOIN properties p ON p.id = ph.property_id WHERE ph.id = ? AND p.user_id = ?');
    $stmt->execute([$photoId, $u['id']]);
    if ($stmt->fetch()) {
        db()->prepare('UPDATE photos SET is_primary = 0 WHERE property_id = ?')->execute([$propertyId]);
        db()->prepare('UPDATE photos SET is_primary = 1 WHERE id = ?')->execute([$photoId]);
        flash_set('success', 'Primary photo updated.');
    }
}
redirect('property_form.php?id=' . $propertyId);