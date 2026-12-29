<?php
// Shared start-up code: every page includes this file first, before it prints anything.
// It opens the session, connects to the database and holds the security helpers.

if (!defined('LB_ROOT')) {
    define('LB_ROOT', ''); // path from the current page to the project root; admin pages use '../'
}
const LB_IDLE_SECONDS = 600;      // sign out after 10 minutes without activity
const LB_MAX_MONEY = 2147483647;  // largest whole number the INT balance column can hold

// never show PHP or database errors to visitors; they go to the server log instead
ini_set('display_errors', '0');
ini_set('log_errors', '1');

function fail_page($status, $title, $text)
{
    if (!headers_sent()) {
        http_response_code($status);
    }
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0"><title>LaBanca</title>'
        . '<link rel="stylesheet" href="' . LB_ROOT . 'styles.css"></head><body><div class="content"><h1>'
        . e($title) . '</h1><p>' . e($text) . '</p><p><a href="' . LB_ROOT . 'index.php">Back to LaBanca</a></p>'
        . '</div></body></html>';
    exit;
}

set_exception_handler(function ($error) {
    error_log('LaBanca: ' . $error);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $error->getMessage() . "\n");
        exit(1);
    }
    fail_page(500, 'Something went wrong', 'Please try again later.');
});

// ---------- output ----------

// escape text before printing it in HTML
function e($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect($location)
{
    header('Location: ' . $location, true, 303);
    exit;
}

// keep a message for the next page, so that refreshing never repeats an action
function flash($text, $ok = true)
{
    $_SESSION['flash'] = ['text' => $text, 'ok' => $ok];
}

function show_flash()
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    echo '<p class="notice' . ($flash['ok'] ? '' : ' notice-error') . '" role="'
        . ($flash['ok'] ? 'status' : 'alert') . '">' . nl2br(e($flash['text'])) . '</p>';
}

// ---------- database ----------

// settings come from LABANCA_DB_* environment variables, or else from database.php
function db_connect()
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = null;
    if (getenv('LABANCA_DB_NAME') !== false) {
        $db_host = getenv('LABANCA_DB_HOST') ?: 'localhost';
        $db_user = getenv('LABANCA_DB_USER') ?: '';
        $db_pass = getenv('LABANCA_DB_PASS') ?: '';
        $db_name = getenv('LABANCA_DB_NAME');
    } elseif (is_file(__DIR__ . '/../database.php')) {
        ob_start(); // older copies of database.php connect by themselves and may print a warning
        include __DIR__ . '/../database.php';
        ob_end_clean();
    }
    if (!$conn instanceof mysqli) {
        if (!isset($db_host, $db_user, $db_pass, $db_name)) {
            throw new RuntimeException('No database settings: copy database.example.php to database.php and fill it in.');
        }
        $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    }
    $conn->set_charset('utf8mb4');
    // strict mode: refuse values that do not fit instead of silently changing them
    $conn->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
    return $conn;
}

// run a prepared statement; user input only ever travels in $values, never in $sql
function db_run($sql, $values = [])
{
    $statement = $GLOBALS['conn']->prepare($sql);
    if ($values) {
        $types = '';
        foreach ($values as $value) {
            $types .= is_int($value) ? 'i' : 's';
        }
        $statement->bind_param($types, ...$values);
    }
    $statement->execute();
    return $statement;
}

function db_all($sql, $values = [])
{
    return db_run($sql, $values)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function db_row($sql, $values = [])
{
    return db_run($sql, $values)->get_result()->fetch_assoc();
}

try {
    $GLOBALS['conn'] = $conn = db_connect();
} catch (Throwable $error) {
    error_log('LaBanca database: ' . $error->getMessage());
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Could not connect to the database: {$error->getMessage()}\n");
        exit(1);
    }
    fail_page(503, 'LaBanca is unavailable', 'We could not reach our records. Please try again later.');
}

// ---------- passwords ----------

// returns an error message, or null when the password is acceptable
function password_problem($password)
{
    if (!is_string($password) || strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (strlen($password) > 72 || strpos($password, "\0") !== false) {
        return 'Password must be 72 characters or fewer.'; // bcrypt ignores everything after 72 bytes
    }
    return null;
}

// a one-time password that is easy to read out: no 0/O or 1/l/I
function temporary_password()
{
    $letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $password = '';
    for ($i = 0; $i < 14; $i++) {
        $password .= $letters[random_int(0, strlen($letters) - 1)];
    }
    return $password;
}

if (PHP_SAPI === 'cli') {
    return; // the command-line tools need nothing below this line
}

// ---------- session ----------

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('labanca_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

// older versions trusted this cookie to say who was signed in; remove it
if (isset($_COOKIE['user_id'])) {
    setcookie('user_id', '', time() - 3600);
}

if (isset($_SESSION['id'])) {
    if (time() - ($_SESSION['last_seen'] ?? 0) > LB_IDLE_SECONDS) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('You were signed out after 10 minutes without activity.', false);
    } else {
        $_SESSION['last_seen'] = time();
    }
}

function start_user_session($user)
{
    session_regenerate_id(true); // a new session ID on sign-in stops session fixation
    $_SESSION = [
        'id' => (int)$user['id'],
        'password_mark' => hash('sha256', $user['password']),
        'last_seen' => time(),
    ];
}

function end_user_session()
{
    $_SESSION = [];
    session_regenerate_id(true);
}

// the signed-in user, read fresh from the database, or null
function current_user()
{
    if (empty($_SESSION['id'])) {
        return null;
    }
    $user = db_row('SELECT * FROM users WHERE id = ?', [(int)$_SESSION['id']]);
    // a changed or reset password signs out every other session of that user
    if (!$user || !hash_equals($_SESSION['password_mark'] ?? '', hash('sha256', $user['password']))) {
        end_user_session();
        return null;
    }
    check_schema($user);
    return $user;
}

function check_schema($user)
{
    if (!array_key_exists('is_admin', $user)) {
        error_log('LaBanca: the database has the old layout. Run: php tools/upgrade.php');
        fail_page(503, 'LaBanca is unavailable', 'The site is being updated. Please try again later.');
    }
}

function require_login()
{
    $user = current_user();
    if (!$user) {
        redirect(LB_ROOT . 'signin.php');
    }
    // after an admin reset, nothing else works until the user has chosen a new password
    $page = basename($_SERVER['SCRIPT_NAME']);
    if ($user['must_change_password'] && $page !== 'profile.php' && $page !== 'admin_profile.php') {
        redirect(LB_ROOT . ($user['is_admin'] ? 'admin/admin_profile.php' : 'profile.php'));
    }
    return $user;
}

function require_admin()
{
    $user = require_login();
    if (!$user['is_admin']) {
        fail_page(403, 'Not allowed', 'Only an administrator can open this page.');
    }
    return $user;
}

function profile_picture($user)
{
    $file = basename((string)$user['profile_picture']);
    if ($file === '' || !is_file(__DIR__ . '/../profile_picture_images/' . $file)) {
        $file = 'default.jpeg';
    }
    return LB_ROOT . 'profile_picture_images/' . rawurlencode($file);
}

// ---------- CSRF: every form carries a secret that other sites cannot know ----------

function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

// a text field from the submitted form ('' when missing or not text)
function post($name)
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

// passwords are used exactly as typed, spaces included
function post_password($name)
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(csrf_token(), post('csrf'))) {
    if (empty($_SESSION['id'])) {
        if (empty($_SESSION['flash'])) {
            flash('That form had expired. Please try again.', false);
        }
        redirect(LB_ROOT . 'signin.php');
    }
    fail_page(403, 'Form not accepted', 'This form has expired. Nothing was changed. Go back, reload the page and try again.');
}
