<?php
// Admin session security: secure cookie, idle timeout and CSRF tokens.

$__isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $__isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/upload.php';

// Admin UI language switch (?admin_lang=en|si|ta)
if (isset($_GET['admin_lang'])) {
    $__reqLang = strtolower(trim((string)$_GET['admin_lang']));
    if (in_array($__reqLang, ['en', 'si', 'ta'], true)) {
        $_SESSION['admin_lang'] = $__reqLang;
        $__params = $_GET;
        unset($__params['admin_lang']);
        $__path = strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '?') ?: 'dashboard.php';
        $__q = http_build_query($__params);
        header('Location: ' . $__path . ($__q !== '' ? '?' . $__q : ''), true, 302);
        exit();
    }
}
if (!defined('ADMIN_LANG')) {
    $__al = $_SESSION['admin_lang'] ?? 'en';
    define('ADMIN_LANG', in_array($__al, ['en', 'si', 'ta'], true) ? $__al : 'en');
}
function adminLangUrl(string $lang): string {
    $p = $_GET;
    $p['admin_lang'] = in_array($lang, ['en', 'si', 'ta'], true) ? $lang : 'en';
    $path = strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '?') ?: 'dashboard.php';
    return $path . '?' . http_build_query($p);
}

// Log out idle sessions after 8 hours.
if (isset($_SESSION['admin_id']) && isset($_SESSION['last_activity'])
    && (time() - (int)$_SESSION['last_activity']) > 8 * 60 * 60) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

function isLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function logout() {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: login.php');
    exit();
}

// ── CSRF protection ─────────────────────────────────────
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): void {
    echo '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_verify($token = null): bool {
    $token = $token ?? ($_POST['csrf_token'] ?? '');
    return is_string($token) && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_fail(): void {
    http_response_code(403);
    exit('Security check failed. Please reload the page and try again.');
}
