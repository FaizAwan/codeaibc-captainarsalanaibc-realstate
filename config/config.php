<?php
declare(strict_types=1);

/* ---------- Environment ---------- */
$envPath = __DIR__ . '/.env';
if (is_file($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_contains($line, '=')) {
            [$k, $v] = explode('=', $line, 2);
            $_ENV[trim($k)] = trim($v);
        }
    }
}
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'estatehub');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads');
define('BASE_URL', ''); // relative links only

/* ---------- Database (PDO, prepared statements everywhere) ---------- */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER, DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                 PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                 PDO::ATTR_EMULATE_PREPARES => false]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Database connection failed. Please check config/.env and import database/schema.sql.');
        }
    }
    return $pdo;
}

/* ---------- Session hardening ---------- */
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true,
        'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } elseif (time() - $_SESSION['created'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}
start_session();

/* ---------- Helpers ---------- */
function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function redirect(string $to): never {
    header('Location: ' . $to);
    exit;
}

function flash_set(string $type, string $msg): void { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }
function flash_get(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Invalid CSRF token. Please go back and try again.');
    }
}

/* ---------- Auth / RBAC ---------- */
function auth(): ?array { return $_SESSION['user'] ?? null; }

function require_login(): array {
    $u = auth();
    if (!$u) { flash_set('error', 'Please log in to continue.'); redirect('login.php'); }
    return $u;
}
function require_role(string ...$roles): array {
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        exit('<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Access denied</title><link rel="stylesheet" href="assets/css/style.css"></head><body class="page"><main class="container" style="padding:4rem 1rem;text-align:center"><h1>Access denied</h1><p>You do not have permission to view this page.</p><p><a class="btn" href="index.php">Back to home</a></p></main></body></html>');
    }
    return $u;
}

/* ---------- Validation helpers ---------- */
function val_str(string $key, int $max = 190, bool $required = true): ?string {
    $v = trim((string)($_POST[$key] ?? ''));
    if ($v === '') return $required ? null : '';
    return mb_substr($v, 0, $max);
}
function val_num(string $key, float $min = 0, float $max = PHP_FLOAT_MAX): ?float {
    if (!isset($_POST[$key]) || $_POST[$key] === '') return null;
    $v = filter_var($_POST[$key], FILTER_VALIDATE_FLOAT);
    if ($v === false || $v < $min || $v > $max) return null;
    return $v;
}
function val_enum(string $key, array $allowed): ?string {
    $v = $_POST[$key] ?? '';
    return in_array($v, $allowed, true) ? $v : null;
}

/* ---------- Photo helper ---------- */
function photo_url(?string $filename): string {
    if ($filename && is_file(UPLOAD_DIR . '/' . $filename)) return 'uploads/' . rawurlencode($filename);
    return 'uploads/placeholder.svg';
}