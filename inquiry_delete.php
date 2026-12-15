<?php
require_once 'config/config.php';
$u = require_role('agent', 'owner');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('inquiries.php');
csrf_verify();

$id = (int)($_POST['id'] ?? 0);
/* Ownership: only inquiries on the user's own properties */
$stmt = db()->prepare('DELETE i FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE i.id = ? AND p.user_id = ?');
$stmt->execute([$id, $u['id']]);
flash_set($stmt->rowCount() ? 'success' : 'error', $stmt->rowCount() ? 'Inquiry deleted.' : 'Inquiry not found or not yours.');
redirect('inquiries.php');