<?php
/**
 * config/config.php — shared bootstrap: env, DB, session, helpers, layout.
 */

// ---------- Environment ----------
$configDir = __DIR__;
$envFile = $configDir . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v, " \t\"'");
    }
}
$DB_HOST = $_ENV['DB_HOST'] ?? '127.0.0.1';
$DB_NAME = $_ENV['DB_NAME'] ?? 'realstate';
$DB_USER = $_ENV['DB_USER'] ?? 'root';
$DB_PASS = $_ENV['DB_PASS'] ?? '';

// ---------- Database (PDO, prepared statements only) ----------
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $host = $GLOBALS['DB_HOST']; $name = $GLOBALS['DB_NAME'];
        $user = $GLOBALS['DB_USER']; $pass = $GLOBALS['DB_PASS'];
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log('DB error: ' . $e->getMessage());
            http_response_code(500);
            exit('Database connection failed. Please try again later.');
        }
    }
    return $pdo;
}

// ---------- Session ----------
function start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}
start_session();

// ---------- Output / redirect helpers ----------
function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function redirect(string $to): never {
    header('Location: ' . $to);
    exit;
}

// ---------- Flash messages ----------
function flash_set(string $type, string $msg): void { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }
function flash_get(): ?array {
    if (!empty($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}

// ---------- CSRF ----------
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function csrf_verify(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
            http_response_code(403);
            exit('Invalid security token. Please go back and try again.');
        }
    }
}

// ---------- Auth ----------
function auth(): ?array { return $_SESSION['user'] ?? null; }

function require_login(): array {
    $u = auth();
    if (!$u) { flash_set('error', 'Please log in first.'); redirect('login.php'); }
    return $u;
}

function require_role(string ...$roles): array {
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        flash_set('error', 'You do not have permission to access that page.');
        redirect('dashboard.php');
    }
    return $u;
}

// ---------- Validation ----------
function val_str(mixed $v, int $min = 1, int $max = 255): string {
    $v = trim((string)$v);
    if (mb_strlen($v) < $min || mb_strlen($v) > $max) {
        throw new InvalidArgumentException("Value must be $min-$max characters.");
    }
    return $v;
}
function val_num(mixed $v, float $min = 0, float $max = PHP_FLOAT_MAX): float {
    if (!is_numeric($v)) throw new InvalidArgumentException('Please enter a valid number.');
    $v = (float)$v;
    if ($v < $min || $v > $max) throw new InvalidArgumentException('Number is out of range.');
    return $v;
}
function val_enum(mixed $v, array $allowed): string {
    $v = trim((string)$v);
    if (!in_array($v, $allowed, true)) throw new InvalidArgumentException('Invalid option selected.');
    return $v;
}

// ---------- Photos ----------
function photo_url(?string $path): string {
    if ($path && is_file(__DIR__ . '/../' . ltrim($path, '/'))) return e($path);
    return 'assets/img/placeholder.svg';
}

// ---------- Shared layout: header ----------
function render_header(string $title, string $active = ''): void {
    $u = auth();
    $isDash = in_array($active, ['dashboard', 'my_properties', 'inquiries', 'visits', 'report', 'property_form'], true);
    $flash = flash_get();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> | Estate Emerald</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
  <nav class="main-nav container" aria-label="Main navigation">
    <a class="brand" href="index.php">
      <span class="brand-mark" aria-hidden="true">E</span>
      <span class="brand-name">Estate <em>Emerald</em></span>
    </a>
    <button class="nav-toggle" aria-label="Toggle menu" aria-expanded="false">&#9776;</button>
    <ul class="nav-links">
      <li><a href="index.php" class="<?= $active === 'home' ? 'active' : '' ?>">Home</a></li>
      <li><a href="properties.php" class="<?= $active === 'properties' ? 'active' : '' ?>">Properties</a></li>
      <?php if ($u): ?>
        <li><a href="dashboard.php" class="<?= $active === 'dashboard' ? 'active' : '' ?>">Dashboard</a></li>
        <?php if (in_array($u['role'], ['agent', 'owner'], true)): ?>
          <li><a href="my_properties.php" class="<?= $active === 'my_properties' ? 'active' : '' ?>">My Properties</a></li>
        <?php endif; ?>
        <?php if ($u['role'] !== 'buyer'): ?>
          <li><a href="inquiries.php" class="<?= $active === 'inquiries' ? 'active' : '' ?>">Inquiries</a></li>
        <?php endif; ?>
        <li><a href="visits.php" class="<?= $active === 'visits' ? 'active' : '' ?>">Visits</a></li>
        <?php if ($u['role'] === 'agent'): ?>
          <li><a href="report.php" class="<?= $active === 'report' ? 'active' : '' ?>">Reports</a></li>
        <?php endif; ?>
      <?php endif; ?>
    </ul>
    <div class="nav-auth">
      <?php if ($u): ?>
        <span class="nav-user" title="Role: <?= e($u['role']) ?>"><?= e($u['name']) ?></span>
        <a class="btn btn-outline btn-sm" href="logout.php">Logout</a>
      <?php else: ?>
        <a class="btn btn-outline btn-sm" href="login.php">Login</a>
        <a class="btn btn-gold btn-sm" href="register.php">Get Started</a>
      <?php endif; ?>
    </div>
  </nav>
</header>
<?php if ($flash): ?>
  <div class="container"><div class="toast show <?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div></div>
<?php endif; ?>
<main class="<?= $isDash ? 'dash-layout' : '' ?>">
<?php if ($isDash && $u) { render_sidebar($active, $u); } ?>
<?php if ($isDash) { echo '<div class="dash-main">'; render_topbar($u); } ?>
<?php
}

// ---------- Dashboard sidebar + topbar ----------
function render_sidebar(string $active, array $u): void {
    $links = [
        'dashboard'     => ['Dashboard', '&#9636;'],
        'properties'    => ['Browse Properties', '&#8962;'],
    ];
    if (in_array($u['role'], ['agent', 'owner'], true)) {
        $links['my_properties'] = ['My Properties', '&#127968;'];
        $links['property_form'] = ['Add Property', '&#43;'];
    }
    if ($u['role'] !== 'buyer') $links['inquiries'] = ['Inquiries', '&#9993;'];
    $links['visits'] = ['Site Visits', '&#128197;'];
    if ($u['role'] === 'agent') $links['report'] = ['Reports', '&#128202;'];
    ?>
    <aside class="sidebar" aria-label="Dashboard menu">
      <div class="side-brand"><span class="brand-mark">E</span> Estate <em>Emerald</em></div>
      <nav><ul>
        <?php foreach ($links as $key => [$label, $icon]): ?>
          <li><a href="<?= e($key) ?>.php" class="<?= $active === $key ? 'active' : '' ?>"><span class="ico"><?= $icon ?></span><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul></nav>
      <div class="side-foot"><a href="logout.php"><span class="ico">&#8682;</span> Logout</a></div>
    </aside>
<?php
}

function render_topbar(array $u): void {
    ?>
    <div class="topbar">
      <button class="nav-toggle side-toggle" aria-label="Toggle sidebar">&#9776;</button>
      <div class="topbar-title">Welcome back, <?= e(explode(' ', $u['name'])[0]) ?></div>
      <div class="topbar-user">
        <span class="avatar" aria-hidden="true"><?= e(strtoupper(substr($u['name'], 0, 1))) ?></span>
        <span class="topbar-name"><?= e($u['name']) ?><small><?= e(ucfirst($u['role'])) ?></small></span>
      </div>
    </div>
<?php
}

// ---------- Shared layout: footer ----------
function render_footer(): void {
    $u = auth();
    if (in_array($GLOBALS['active_dash'] ?? '', ['dashboard', 'my_properties', 'inquiries', 'visits', 'report', 'property_form'], true)) {
        echo '</div></div>'; // close .dash-main and .dash-layout
    }
    ?>
</main>
<?php if (!($GLOBALS['active_dash'] ?? false)): ?>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <a class="brand" href="index.php"><span class="brand-mark">E</span> Estate <em>Emerald</em></a>
      <p class="muted">Premium property sales, rentals and investment advisory across Pakistan. Verified listings, trusted agents, transparent deals.</p>
      <div class="socials" aria-label="Social links">
        <a href="index.php" aria-label="Facebook">&#402;</a>
        <a href="index.php" aria-label="X">&#120143;</a>
        <a href="index.php" aria-label="Instagram">&#9635;</a>
        <a href="index.php" aria-label="LinkedIn">in</a>
      </div>
    </div>
    <div>
      <h4>Explore</h4>
      <ul><li><a href="properties.php">All Properties</a></li><li><a href="properties.php?purpose=sale">Buy</a></li><li><a href="properties.php?purpose=rent">Rent</a></li><li><a href="register.php">List Your Property</a></li></ul>
    </div>
    <div>
      <h4>Contact</h4>
      <ul class="contact-list">
        <li>&#9742; +92 300 1234567</li>
        <li>&#9993; info@estateemerald.pk</li>
        <li>&#9906; Office 12, Blue Area, Islamabad</li>
      </ul>
    </div>
    <div>
      <h4>Hours</h4>
      <ul><li>Mon &ndash; Sat: 9am &ndash; 7pm</li><li>Sunday: By appointment</li></ul>
      <?php if (!$u): ?><a class="btn btn-gold btn-sm" href="register.php">Create Free Account</a><?php endif; ?>
    </div>
  </div>
  <div class="footer-bar">&copy; <?= date('Y') ?> Estate Emerald. All rights reserved.</div>
</footer>
<?php endif; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
<?php
}