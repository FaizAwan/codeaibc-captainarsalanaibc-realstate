<?php
require_once 'config/config.php';
if (auth()) redirect('dashboard.php');

$errors = []; $old = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name  = val_str('name', 120);
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $phone = val_str('phone', 30, false);
    $role  = val_enum('role', ['agent', 'owner', 'buyer']);
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';
    $old = ['name' => $name, 'email' => $_POST['email'] ?? '', 'phone' => $phone, 'role' => $role];

    if (!$name) $errors[] = 'Please enter your full name.';
    if (!$email) $errors[] = 'Please enter a valid email address.';
    if (!$role) $errors[] = 'Please choose a role.';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists.';
        } else {
            db()->prepare('INSERT INTO users (name, email, password_hash, role, phone) VALUES (?,?,?,?,?)')
               ->execute([$name, $email, password_hash($pass, PASSWORD_BCRYPT), $role, $phone ?: null]);
            flash_set('success', 'Account created! Please log in.');
            redirect('login.php');
        }
    }
}
$pageTitle = 'Create account — EstateHub';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="Create a free EstateHub account as an agent, owner or buyer.">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="page auth-page">
<main class="auth-wrap">
  <div class="card auth-card">
    <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">⌂</span> EstateHub</a>
    <h1>Create your account</h1>
    <?php foreach ($errors as $er): ?><p class="flash flash-error"><?= e($er) ?></p><?php endforeach; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="field"><label for="name">Full name</label><input id="name" name="name" required maxlength="120" value="<?= e($old['name'] ?? '') ?>"></div>
      <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" required value="<?= e($old['email'] ?? '') ?>"></div>
      <div class="field"><label for="phone">Phone (optional)</label><input id="phone" name="phone" maxlength="30" value="<?= e($old['phone'] ?? '') ?>"></div>
      <fieldset class="field"><legend>I am a…</legend>
        <label class="radio"><input type="radio" name="role" value="buyer" <?= ($old['role'] ?? '') === 'buyer' ? 'checked' : '' ?> required> Buyer — browse and inquire</label>
        <label class="radio"><input type="radio" name="role" value="owner" <?= ($old['role'] ?? '') === 'owner' ? 'checked' : '' ?> required> Owner — list my property</label>
        <label class="radio"><input type="radio" name="role" value="agent" <?= ($old['role'] ?? '') === 'agent' ? 'checked' : '' ?> required> Agent — manage client listings</label>
      </fieldset>
      <div class="field"><label for="password">Password (min 8 characters)</label><input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></div>
      <div class="field"><label for="password2">Confirm password</label><input id="password2" name="password2" type="password" required autocomplete="new-password"></div>
      <button class="btn btn-primary btn-block" type="submit">Create account</button>
    </form>
    <p class="muted">Already registered? <a href="login.php">Log in</a></p>
  </div>
</main>
</body>
</html>