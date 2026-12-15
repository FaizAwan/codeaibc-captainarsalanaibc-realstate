<?php
declare(strict_types=1);

/* config/config.php — single bootstrap for the whole application.
   DB connection, validation helpers, CSRF, auth guards, image URL helper
   and the shared layout (header / sidebar / topbar / footer) used by every page.
   All links and asset paths are RELATIVE because every page lives in the project root. */

define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_DIR', APP_ROOT . '/uploads');
define('UPLOAD_URL', 'uploads');
define('MAX_IMG_BYTES', 5 * 1024 * 1024); /* 5 MB per photo */
const  ALLOWED_IMG_MIME = ['image/jpeg', 'image/png', 'image/webp'];

/* Licensed architectural photography (Unsplash CDN) used as elegant fallbacks
   and for hero/city imagery. Varied per property so cards never look identical. */
const FALLBACK_PHOTOS = [
    'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1600585152220-90363fe7e115?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1600607688969-a5bfcd646154?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1600121848594-d8644e57abab?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=1200&q=80',
    'https://images.unsplash.com/photo-1560448204-e02f00c336c4?auto=format&fit=crop&w=1200&q=80',
];
const HERO_PHOTO = 'https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=2000&q=80';

/* ---------- environment: read config/.env once, never hard-code credentials ---------- */
$APP_ENV = [];
$envPath = __DIR__ . '/.env';
if (is_file($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $APP_ENV[trim($k)] = trim($v, " \t\"'");
    }
}
$env = static function (string $key, string $default = '') use ($APP_ENV): string {
    return $APP_ENV[$key] ?? ((getenv($key) !== false) ? (string)getenv($key) : $default);
};

/* ---------- database ---------- */
function db(): PDO
{
    static $pdo = null;
    global $env;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $env('DB_HOST', '127.0.0.1'), $env('DB_PORT', '3306'), $env('DB_NAME', 'realstate'));
        $pdo = new PDO($dsn, $env('DB_USER', 'root'), $env('DB_PASS', ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/* ---------- session / flash / csrf ---------- */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => (($_SERVER['HTTPS'] ?? '') === 'on'),
    ]);
    session_name('aurum_session');
    session_start();
}
start_session();

function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function redirect(string $to): void { header('Location: ' . $to); exit; }

function flash_set(string $type, string $msg): void { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }

function flash_get(): ?array
{
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}
function csrf_verify(?string $token = null): bool
{
    $token = $token ?? ($_POST['csrf'] ?? '');
    return is_string($token) && $token !== '' && hash_equals($_SESSION['csrf'] ?? '', $token);
}

/* ---------- auth / guards ---------- */
function auth(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $st = db()->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
            $st->execute([$_SESSION['user_id']]);
            $user = $st->fetch() ?: null;
        }
    }
    return $user;
}

function require_login(): void
{
    if (!auth()) { flash_set('error', 'Please log in to continue.'); redirect('login.php'); }
}

function require_role(array|string $roles): void
{
    require_login();
    if (!in_array(auth()['role'], (array)$roles, true)) {
        flash_set('error', 'You are not authorised to view that page.');
        redirect('dashboard.php');
    }
}

/* ---------- validation (return the clean value, or null when invalid) ---------- */
function val_str(null|string|array $v, int $min = 1, int $max = 255): ?string
{
    if (!is_string($v)) return null;
    $v = trim($v);
    $len = mb_strlen($v);
    return ($len >= $min && $len <= $max) ? $v : null;
}

function val_num(null|string|array $v, float $min = 0, float $max = PHP_FLOAT_MAX): ?int
{
    if (!is_string($v) && !is_numeric($v)) return null;
    $v = trim((string)$v);
    if ($v === '' || !is_numeric($v)) return null;
    $n = (int)$v;
    return ($n >= $min && $n <= $max) ? $n : null;
}

function val_enum(null|string|array $v, array $allowed): ?string
{
    if (!is_string($v)) return null;
    return in_array($v, $allowed, true) ? $v : null;
}

/* ---------- images ---------- */
function photo_url(?string $filename = null): string
{
    if ($filename !== null && $filename !== '' && is_file(UPLOAD_DIR . '/' . $filename)) {
        return UPLOAD_URL . '/' . rawurlencode($filename);
    }
    return FALLBACK_PHOTOS[crc32((string)$filename) % count(FALLBACK_PHOTOS)];
}

function pkr(float|int $n): string { return 'PKR ' . number_format((float)$n); }

/* ---------- reusable property card ---------- */
function property_card(array $p): string
{
    $purpose  = ($p['purpose'] ?? 'sale') === 'rent' ? 'For Rent' : 'For Sale';
    $status   = ucfirst((string)($p['status'] ?? 'active'));
    $img      = photo_url($p['filename'] ?? null);
    $title    = (string)($p['title'] ?? 'Property');
    $city     = (string)($p['city'] ?? '');
    $loc      = (string)($p['location'] ?? '');
    $beds     = (int)($p['beds'] ?? 0);
    $baths    = (int)($p['baths'] ?? 0);
    $size     = (int)($p['size'] ?? 0);
    $price    = pkr((float)($p['price'] ?? 0)) . (($p['purpose'] ?? '') === 'rent' ? ' / mo' : '');
    $pid      = (int)($p['id'] ?? 0);

    return '<article class="card property-card">'
        . '<a class="card-img" href="property.php?id=' . $pid . '" aria-label="' . e($title) . '">'
        . '<img src="' . e($img) . '" alt="' . e($title) . ' — ' . e($city) . '" loading="lazy" width="600" height="400">'
        . '<span class="badge badge-gold">' . e($purpose) . '</span>'
        . '<span class="badge badge-status">' . e($status) . '</span>'
        . '</a>'
        . '<div class="card-body">'
        . '<p class="price">' . e($price) . '</p>'
        . '<h3 class="card-title"><a href="property.php?id=' . $pid . '">' . e($title) . '</a></h3>'
        . '<p class="meta">' . e($loc !== '' ? $loc : $city) . ', ' . e($city) . '</p>'
        . '<ul class="specs"><li>' . $beds . ' Beds</li><li>' . $baths . ' Baths</li><li>' . $size . ' sq ft</li></ul>'
        . '<a class="btn btn-outline" href="property.php?id=' . $pid . '">View Details</a>'
        . '</div></article>';
}

/* ---------- shared layout ---------- */
function render_header(string $title = 'Aurum Estates — Find Your Perfect Property'): void
{
    $u = auth();
    $flash = flash_get();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Aurum Estates — premium property listings in Pakistan. Buy, rent and sell homes with trusted agents.">
<title><?= e($title) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/photos.css">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <nav class="navbar" aria-label="Main navigation">
    <a class="brand" href="index.php" aria-label="Aurum Estates home">
      <svg width="30" height="30" viewBox="0 0 30 30" aria-hidden="true"><rect width="30" height="30" rx="7" fill="#102B27"/><path d="M8 20V12l7-5 7 5v8h-5v-5h-4v5z" fill="#C6A56B"/></svg>
      <span>Aurum <em>Estates</em></span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="mainNav" aria-label="Toggle menu">
      <span></span><span></span><span></span>
    </button>
    <ul class="main-nav" id="mainNav">
      <li><a href="index.php">Home</a></li>
      <li><a href="properties.php?purpose=sale">Buy</a></li>
      <li><a href="properties.php?purpose=rent">Rent</a></li>
      <li><a href="properties.php">Properties</a></li>
      <?php if ($u): ?>
        <li><a href="dashboard.php">Dashboard</a></li>
        <?php if (in_array($u['role'], ['owner', 'agent'], true)): ?>
          <li><a href="property_form.php">Add Property</a></li>
        <?php endif; ?>
        <li class="nav-cta"><a class="btn btn-gold" href="logout.php">Logout</a></li>
      <?php else: ?>
        <li><a href="login.php">Login</a></li>
        <li class="nav-cta"><a class="btn btn-gold" href="register.php">Get Started</a></li>
      <?php endif; ?>
    </ul>
  </nav>
</header>
<?php if ($flash): ?>
  <div class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></div>
<?php endif; ?>
<main id="main" class="page">
<?php
}

function render_sidebar(string $active = ''): void
{
    $GLOBALS['appLayout'] = 'app';
    $u = auth();
    $links = [
        'dashboard'      => ['dashboard.php', 'Dashboard'],
        'properties'     => ['properties.php', 'Browse Properties'],
    ];
    if ($u && in_array($u['role'], ['owner', 'agent'], true)) {
        $links['my_properties'] = ['my_properties.php', 'My Properties'];
    }
    $links['inquiries'] = ['inquiries.php', 'Inquiries'];
    $links['visits']    = ['visits.php', 'Site Visits'];
    $links['report']    = ['report.php', 'Reports'];
    echo '</main><div class="app-shell">';
    echo '<aside class="sidebar" id="sidebar"><nav aria-label="Dashboard navigation"><ul>';
    foreach ($links as $key => [$href, $label]) {
        $cls = $key === $active ? ' class="active" aria-current="page"' : '';
        echo '<li><a href="' . e($href) . '"' . $cls . '>' . e($label) . '</a></li>';
    }
    echo '<li><a href="logout.php">Logout</a></li>';
    echo '</ul></nav></aside>';
    echo '<div class="app-main">';
}

function render_topbar(string $title = ''): void
{
    $u = auth();
    $initials = '';
    foreach (explode(' ', trim((string)($u['name'] ?? 'U'))) as $w) {
        if ($w !== '') $initials .= mb_strtoupper($w[0]);
        if (strlen($initials) >= 2) break;
    }
    echo '<header class="topbar">';
    echo '<button class="sidebar-toggle" type="button" aria-expanded="false" aria-controls="sidebar" aria-label="Toggle sidebar"><span></span><span></span><span></span></button>';
    echo '<h1 class="topbar-title">' . e($title) . '</h1>';
    echo '<div class="topbar-actions">';
    echo '<a class="icon-btn" href="inquiries.php" aria-label="Notifications"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg></a>';
    echo '<a class="user-chip" href="dashboard.php"><span class="avatar">' . e($initials ?: 'U') . '</span><span><strong>' . e($u['name'] ?? '') . '</strong><small>' . e($u['role'] ?? '') . '</small></span></a>';
    echo '</div></header>';
    echo '<div class="app-content">';
}

function render_footer(): void
{
    if (($GLOBALS['appLayout'] ?? 'public') === 'app') {
        echo '</div></div></div>'; /* app-content, app-main, app-shell */
    } else {
        echo '</main>';
    }
    ?>
<footer class="site-footer">
  <div class="footer-grid">
    <div>
      <h3>Aurum Estates</h3>
      <p>Premium real estate in Pakistan. Verified listings, trusted agents, effortless site visits.</p>
    </div>
    <div>
      <h4>Explore</h4>
      <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="properties.php?purpose=sale">Buy</a></li>
        <li><a href="properties.php?purpose=rent">Rent</a></li>
        <li><a href="properties.php">All Properties</a></li>
      </ul>
    </div>
    <div>
      <h4>Contact</h4>
      <ul>
        <li><a href="tel:+923001234567">+92 300 123 4567</a></li>
        <li><a href="mailto:hello@aurumestates.pk">hello@aurumestates.pk</a></li>
        <li>Gulberg III, Lahore</li>
      </ul>
    </div>
    <div>
      <h4>Follow</h4>
      <ul class="social">
        <li><a href="https://facebook.com" rel="noopener" target="_blank">Facebook</a></li>
        <li><a href="https://instagram.com" rel="noopener" target="_blank">Instagram</a></li>
        <li><a href="https://linkedin.com" rel="noopener" target="_blank">LinkedIn</a></li>
      </ul>
    </div>
  </div>
  <p class="copyright">&copy; <?= date('Y') ?> Aurum Estates. All rights reserved.</p>
</footer>
<script src="assets/js/app.js" defer></script>
<script src="assets/js/gallery.js" defer></script>
</body>
</html>
<?php
}