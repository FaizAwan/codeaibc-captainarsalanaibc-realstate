<?php
require_once 'config/config.php';
if (auth()) redirect('dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $pass  = $_POST['password'] ?? '';
    if ($email && $pass !== '') {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($pass, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['name'], 'role' => $user['role']];
            redirect('dashboard.php');
        }
    }
    $error = 'Invalid email or password.';
}
$pageTitle = 'Log in — EstateHub';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="Log in to your EstateHub account to manage listings, inquiries and site visits.">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="page auth-page">
<main class="auth-wrap">
  <div class="card auth-card">
    <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">⌂</span> EstateHub</a>
    <h1>Welcome back</h1>
    <?php if ($f = flash_get()): ?><p class="flash flash-<?= e($f['type']) ?>"><?= e($f['msg']) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="flash flash-error"><?= e($error) ?></p><?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" required autocomplete="email"></div>
      <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
      <button class="btn btn-primary btn-block" type="submit">Log in</button>
    </form>
    <p class="muted">New here? <a href="register.php">Create an account</a></p>
    <p class="muted small">Demo accounts (password <code>Password123!</code>): agent@estatehub.test · owner@estatehub.test · buyer@estatehub.test</p>
  </div>
</main>
</body>
</html>