<?php
require_once 'config/config.php';
$u = require_login();

$id = (int)($_GET['id'] ?? 0);
/* Buyers edit their own requests; agents/owners edit visits on their listings */
if ($u['role'] === 'buyer') {
    $stmt = db()->prepare('SELECT v.*, p.title FROM visits v JOIN properties p ON p.id = v.property_id WHERE v.id = ? AND v.buyer_id = ?');
    $stmt->execute([$id, $u['id']]);
} else {
    $stmt = db()->prepare('SELECT v.*, p.title FROM visits v JOIN properties p ON p.id = v.property_id WHERE v.id = ? AND p.user_id = ?');
    $stmt->execute([$id, $u['id']]);
}
$visit = $stmt->fetch();
if (!$visit) { http_response_code(403); exit('Visit not found or not yours.'); }

$statuses = ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'rescheduled' => 'Rescheduled', 'cancelled' => 'Cancelled'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $date = $_POST['visit_date'] ?? ''; $time = $_POST['visit_time'] ?? '';
    $status = val_enum('status', array_keys($statuses));
    $notes = val_str('notes', 400, false);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) $errors[] = 'Please choose a valid date.';
    if (!preg_match('/^\d{2}:\d{2}$/', $time)) $errors[] = 'Please choose a valid time.';
    if (!$status) $errors[] = 'Please choose a valid status.';
    if (!$errors) {
        db()->prepare('UPDATE visits SET visit_date = ?, visit_time = ?, status = ?, notes = ? WHERE id = ?')
           ->execute([$date, $time, $status, $notes ?: null, $id]);
        flash_set('success', 'Visit updated.');
        redirect('visits.php');
    }
}
$pageTitle = 'Edit visit — EstateHub';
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
      <?php if ($u['role'] !== 'buyer'): ?><a href="my_properties.php">My listings</a><?php endif; ?>
      <a href="inquiries.php">Inquiries</a><a href="visits.php" aria-current="page">Visits</a><a href="report.php">Report</a>
      <a class="btn btn-sm" href="logout.php">Log out</a>
    </nav>
  </div>
</header>

<main class="container section narrow">
  <h1>Edit visit</h1>
  <p class="muted">For <a href="property.php?id=<?= (int)$visit['property_id'] ?>"><?= e($visit['title']) ?></a></p>

  <?php foreach ($errors as $er): ?><p class="flash flash-error"><?= e($er) ?></p><?php endforeach; ?>

  <form class="card form-card" method="post">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="field"><label for="visit_date">Date</label>
        <input id="visit_date" name="visit_date" type="date" required value="<?= e($visit['visit_date']) ?>"></div>
      <div class="field"><label for="visit_time">Time</label>
        <input id="visit_time" name="visit_time" type="time" required value="<?= e(substr((string)$visit['visit_time'], 0, 5)) ?>"></div>
    </div>
    <div class="field"><label for="status">Status</label>
      <select id="status" name="status">
        <?php foreach ($statuses as $k => $lbl): ?>
          <option value="<?= $k ?>" <?= $visit['status'] === $k ? 'selected' : '' ?>><?= $lbl ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="field"><label for="notes">Notes</label>
      <input id="notes" name="notes" maxlength="400" value="<?= e($visit['notes'] ?? '') ?>"></div>
    <button class="btn btn-primary" type="submit">Save visit</button>
    <a class="btn btn-ghost" href="visits.php">Cancel</a>
  </form>
</main>
<script src="assets/js/app.js" defer></script>
</body>
</html>