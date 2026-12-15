<?php
require_once 'config/config.php';
$u = require_role('agent', 'owner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('my_properties.php');
csrf_verify();

$id = (int)($_POST['id'] ?? 0);

/* Remove photo files first, then the row (photos cascade in DB) */
$stmt = db()->prepare('SELECT filename FROM photos WHERE property_id = ?');
$stmt->execute([$id]);
foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $f) {
    foreach ([$f, 'thumb_' . $f] as $file) {
        if (is_file(UPLOAD_DIR . '/' . $file)) @unlink(UPLOAD_DIR . '/' . $file);
    }
}
$stmt = db()->prepare('DELETE FROM properties WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $u['id']]);
flash_set($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Property deleted.' : 'Property not found or not yours.');
redirect('my_properties.php');