<?php
// Shared helpers: session, escaping, CSRF, flash messages, redirects, DB handle.

require_once __DIR__ . '/constants.php';
require_once __DIR__ . '/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/** Shared PDO connection (one per request). */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = (new Database())->connect();
    }
    return $pdo;
}

/** HTML-escape. */
function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Redirect to an app-relative path such as "/View/login.php". */
function redirect(string $path): void {
    header("Location: " . BASE_URL . $path);
    exit;
}

/** Landing page for each role. */
function home_for(?string $role): string {
    switch ($role) {
        case 'admin':     return '/View/admin/panel.php';
        case 'moderator': return '/View/moderatorDashboard.php';
        case 'captain':   return '/View/captaindashboard.php';
        case 'member':    return '/View/memberDashboard.php';
        default:          return '/View/login.php';
    }
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every POST handler. */
function csrf_verify(): void {
    $sent = $_POST['csrf'] ?? '';
    $expected = $_SESSION['csrf'] ?? '';
    // An empty expected token (no session yet) must never validate.
    if (!is_string($sent) || $expected === '' || !hash_equals($expected, $sent)) {
        http_response_code(400);
        die("Invalid or expired form token. Go back, refresh the page and try again.");
    }
}

/** Only accept POST requests. */
function require_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        redirect(home_for($_SESSION['role'] ?? null));
    }
}

/* ---------------- Flash messages ---------------- */

function flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function render_flash(): void {
    if (empty($_SESSION['flash'])) {
        return;
    }
    foreach ($_SESSION['flash'] as $f) {
        $cls = $f['type'] === 'success' ? 'success' : 'error';
        echo '<p class="msg ' . $cls . '">' . e($f['message']) . '</p>';
    }
    unset($_SESSION['flash']);
}

/* ---------------- Misc ---------------- */

function format_money($amount): string {
    return '&#2547;' . number_format((float) $amount, 2);
}

function format_date($date, string $fmt = 'M j, Y'): string {
    $ts = strtotime((string) $date);
    return $ts ? date($fmt, $ts) : '';
}

/** Parse "13-10" into [13, 10]; returns null when the format is invalid. */
function parse_score(string $text): ?array {
    if (preg_match('/^\s*(\d{1,3})\s*[-:]\s*(\d{1,3})\s*$/', $text, $m)) {
        return [(int) $m[1], (int) $m[2]];
    }
    return null;
}
