<?php
require_once 'config/config.php';
$u = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('visits.php');
csrf_verify();

$id = (int)($_POST['id'] ?? 0);
if ($u['role'] === 'buyer') {
    $stmt = db()->prepare('DELETE v FROM visits v JOIN properties p ON p.id = v.property_id WHERE v.id = ? AND v.buyer_id = ?');
    $stmt->execute([$id, $u['id']]);
} else {
    $stmt = db()->prepare('DELETE v FROM visits v JOIN properties p ON p.id = v.property_id WHERE v.id = ? AND p.user_id = ?');
    $stmt->execute([$id, $u['id']]);
}
flash_set($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Visit deleted.' : 'Visit not found or not yours.');
redirect('visits.php');