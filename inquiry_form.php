<?php
require_once 'config/config.php';
$u = require_role('agent', 'owner');

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT i.*, p.title, p.user_id FROM inquiries i JOIN properties p ON p.id = i.property_id WHERE i.id = ? AND p.user_id = ?');
$stmt->execute([$id, $u['id']]);
$inq = $stmt->fetch();
if (!$inq) { http_response_code(403); exit('Inquiry not found or not yours.'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $status = val_enum('status', ['new', 'contacted', 'closed']);
    $message = val_str('message', 2000);
    if (!$status) $errors[] = 'Please choose a valid status.';
    if (!$message) $errors[] = 'Message cannot be empty.';
    if (!$errors) {
        db()->prepare('UPDATE inquiries SET status = ?, message = ? WHERE id = ?')->execute([$status, $message, $id]);
        flash_set('success', 'Inquiry updated.');
        redirect('inquiries.php');
    }
}
$pageTitle = 'Edit inquiry — EstateHub';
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
      <a href="my_properties.php">My listings</a>
      <a href="inquiries.php" aria-current="page">Inquiries</a><a href="visits.php">Visits</a><a href="report.php">Report</a>
      <a class="btn btn-sm" href="logout.php">Log out</a>
    </nav>
  </div>
</header>

<main class="container section narrow">
  <h1>Edit inquiry</h1>
  <p class="muted">About <a href="property.php?id=<?= (int)$inq['property_id'] ?>"><?= e($inq['title']) ?></a> · from <?= e($inq['name']) ?> (<?= e($inq['contact']) ?>)</p>

  <?php foreach ($errors as $er): ?><p class="flash flash-error"><?= e($er) ?></p><?php endforeach; ?>

  <form class="card form-card" method="post">
    <?= csrf_field() ?>
    <div class="field"><label for="status">Status</label>
      <select id="status" name="status">
        <?php foreach (['new','contacted','closed'] as $s): ?>
          <option value="<?= $s ?>" <?= ($inq['status'] === $s) ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="field"><label for="message">Message</label>
      <textarea id="message" name="message" rows="5" maxlength="2000"><?= e($inq['message']) ?></textarea></div>
    <button class="btn btn-primary" type="submit">Save inquiry</button>
    <a class="btn btn-ghost" href="inquiries.php">Cancel</a>
  </form>
</main>
<script src="assets/js/app.js" defer></script>
</body>
</html>