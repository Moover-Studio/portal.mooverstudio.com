<?php
// includes/bootstrap.php - settings (.env), session, login, CSRF and small helpers for every page.

define('PORTAL_ROOT', dirname(__DIR__));
define('PORTAL_STORAGE', PORTAL_ROOT . '/storage');

// ---------- settings: .env (KEY=value per line, # comments; never committed) ----------
function env(string $key, string $default = ''): string {
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $file = PORTAL_ROOT . '/.env';
        foreach (is_file($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
            [$k, $v] = array_map('trim', explode('=', $line, 2));
            $vars[$k] = trim($v, "\"'");
        }
    }
    return $vars[$key] ?? $default;
}

// ---------- URLs ----------
$BASE = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

function url(string $path = ''): string {
    global $BASE;
    return $BASE . '/' . ltrim($path, '/');
}

function asset(string $path): string {
    $file = PORTAL_ROOT . '/assets/' . $path;
    return url('assets/' . $path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function redirect(string $path): void {
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)), true, 303);
    exit;
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// ---------- session ----------
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
session_name('moover_portal');
session_set_cookie_params([
    'lifetime' => !empty($_COOKIE['moover_portal_remember']) ? 60 * 60 * 24 * 30 : 0,
    'path' => $BASE . '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

function flash(string $message, string $type = 'ok'): void {
    $_SESSION['flash'][] = [$type, $message];
}

function flashes(): array {
    $list = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $list;
}

// ---------- users & login ----------
// PORTAL_USERS in .env: "email|Name|bcrypt-hash;email|Name|hash" (make a line with: php tools/make-user.php)
function portal_users(): array {
    $users = [];
    foreach (array_filter(array_map('trim', explode(';', env('PORTAL_USERS')))) as $entry) {
        $parts = explode('|', $entry);
        if (count($parts) === 3) $users[strtolower($parts[0])] = ['email' => strtolower($parts[0]), 'name' => $parts[1], 'hash' => $parts[2]];
    }
    return $users;
}

const PORTAL_IDLE = 60 * 60 * 8;   // signed out after 8 hours without activity (30 days with "remember me")

function current_user(): ?array {
    $u = $_SESSION['user'] ?? null;
    if (!$u) return null;
    $limit = !empty($_SESSION['remember']) ? 60 * 60 * 24 * 30 : PORTAL_IDLE;
    if (time() - ($_SESSION['seen'] ?? 0) > $limit || !isset(portal_users()[$u['email']])) {
        $_SESSION = [];
        return null;
    }
    $_SESSION['seen'] = time();
    return $u;
}

// Failed logins per IP: 5 failures lock the form for 15 minutes
function login_attempts(?callable $change = null): array {
    $file = PORTAL_STORAGE . '/login-attempts.json';
    if (!is_dir(PORTAL_STORAGE)) {
        @mkdir(PORTAL_STORAGE, 0755, true);
        @file_put_contents(PORTAL_STORAGE . '/.htaccess', "Require all denied\n");
    }
    $data = is_file($file) ? (json_decode((string)file_get_contents($file), true) ?: []) : [];
    $data = array_filter($data, fn($a) => ($a['until'] ?? 0) > time() || ($a['last'] ?? 0) > time() - 900);
    if ($change) {
        $data = $change($data);
        @file_put_contents($file, json_encode($data), LOCK_EX);
    }
    return $data;
}

// Returns null on success, or an error message
function try_login(string $email, string $password, bool $remember): ?string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $state = login_attempts()[$ip] ?? [];
    if (($state['until'] ?? 0) > time()) {
        return 'Terlalu banyak percobaan. Coba lagi dalam ' . ceil(($state['until'] - time()) / 60) . ' menit.';
    }
    usleep(400000);   // slows down password guessing
    $user = portal_users()[strtolower(trim($email))] ?? null;
    if (!$user || !password_verify($password, $user['hash'])) {
        login_attempts(function ($data) use ($ip) {
            $n = ($data[$ip]['n'] ?? 0) + 1;
            $data[$ip] = ['n' => $n, 'last' => time(), 'until' => $n >= 5 ? time() + 900 : 0];
            return $data;
        });
        return 'Email atau kata sandi salah.';
    }
    login_attempts(function ($data) use ($ip) { unset($data[$ip]); return $data; });
    session_regenerate_id(true);
    $_SESSION['user'] = ['email' => $user['email'], 'name' => $user['name']];
    $_SESSION['seen'] = time();
    $_SESSION['remember'] = $remember;
    global $BASE, $https;
    setcookie('moover_portal_remember', $remember ? '1' : '', ['expires' => $remember ? time() + 60 * 60 * 24 * 30 : time() - 3600, 'path' => $BASE . '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    if ($remember) setcookie(session_name(), session_id(), ['expires' => time() + 60 * 60 * 24 * 30, 'path' => $BASE . '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    return null;
}

function logout(): void {
    global $BASE;
    $_SESSION = [];
    setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $BASE . '/']);
    setcookie('moover_portal_remember', '', ['expires' => time() - 3600, 'path' => $BASE . '/']);
    session_destroy();
}

// ---------- formatting ----------
function tgl(string $date, bool $withTime = false): string {
    $t = strtotime($date);
    if (!$t) return '';
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return date('j', $t) . ' ' . $months[(int)date('n', $t) - 1] . ' ' . date('Y', $t) . ($withTime ? ', ' . date('H:i', $t) : '');
}

function rupiah(int $n): string { return 'Rp' . number_format($n, 0, ',', '.'); }

// "5 menit lalu", "kemarin", "3 hari lalu", else the date
function ago(string $date): string {
    $t = strtotime($date);
    if (!$t) return '';
    $d = time() - $t;
    if ($d < 60) return 'baru saja';
    if ($d < 3600) return floor($d / 60) . ' menit lalu';
    if ($d < 86400) return floor($d / 3600) . ' jam lalu';
    if ($d < 172800) return 'kemarin';
    if ($d < 604800) return floor($d / 86400) . ' hari lalu';
    return tgl($date);
}
