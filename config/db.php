<?php
/**
 * The Parallel Universes of Atosh (দ্য প্যারালাল ইউনিভার্স অফ অতশ)
 * Database & Application Configuration
 *
 * Easily switch between Local (XAMPP) and Production (Hostinger) below.
 */

declare(strict_types=1);

$__localCfgPath = __DIR__ . '/config.local.php';
$__localCfg = is_file($__localCfgPath) ? (array)(require $__localCfgPath) : [];
$__cfg = static function (string $key, mixed $default) use ($__localCfg): mixed {
    return array_key_exists($key, $__localCfg) ? $__localCfg[$key] : $default;
};

// =========================================================================
// 1. ENVIRONMENT SWITCH ('local' for XAMPP, 'production' for Hostinger)
// Tip: Copy config/config.local.example.php -> config/config.local.php on
//      Hostinger so secrets stay outside Git!
// =========================================================================
define('APP_ENV', (string)$__cfg('APP_ENV', 'local')); // Change to 'production' on Hostinger

if (APP_ENV === 'production') {
    define('DB_HOST', (string)$__cfg('DB_HOST', 'localhost'));
    define('DB_PORT', (string)$__cfg('DB_PORT', '3306'));
    define('DB_NAME', (string)$__cfg('DB_NAME', 'u123456789_parallel_univ'));
    define('DB_USER', (string)$__cfg('DB_USER', 'u123456789_atosh_user'));
    define('DB_PASS', (string)$__cfg('DB_PASS', 'CHANGE_THIS_STRONG_PASS'));
    define('APP_DEBUG', (bool)$__cfg('APP_DEBUG', false));
} else {
    define('DB_HOST', (string)$__cfg('DB_HOST', '127.0.0.1'));
    define('DB_PORT', (string)$__cfg('DB_PORT', '3306'));
    define('DB_NAME', (string)$__cfg('DB_NAME', 'parallel_universe_atosh'));
    define('DB_USER', (string)$__cfg('DB_USER', 'root'));
    define('DB_PASS', (string)$__cfg('DB_PASS', ''));
    define('APP_DEBUG', (bool)$__cfg('APP_DEBUG', true));
}

define('DB_CHARSET', 'utf8mb4');
define('APP_NAME_EN', 'The Parallel Universes of Atosh');
define('APP_NAME_BN', 'দ্য প্যারালাল ইউনিভার্স অফ অতশ');
define('APP_VERSION', '3.1.0');
define('FB_GROUP_URL', (string)$__cfg('FB_GROUP_URL', 'https://www.facebook.com/groups/'));
define('SITE_CANONICAL_URL', rtrim((string)$__cfg('SITE_CANONICAL_URL', ''), '/'));

// Default credentials seeded on first install (CHANGE IMMEDIATELY on Hostinger!)
define('DEFAULT_ADMIN_EMAIL', (string)$__cfg('DEFAULT_ADMIN_EMAIL', 'admin@atosh.universe'));
define('DEFAULT_ADMIN_PASS', (string)$__cfg('DEFAULT_ADMIN_PASS', 'Atosh@2026'));
define('DEFAULT_VIEWER_EMAIL', (string)$__cfg('DEFAULT_VIEWER_EMAIL', 'guest@atosh.universe'));
define('DEFAULT_VIEWER_PASS', (string)$__cfg('DEFAULT_VIEWER_PASS', 'Guest@2026'));

// Timezone (Bangladesh Standard Time)
date_default_timezone_set('Asia/Dhaka');

// Error reporting based on environment
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// =========================================================================
// 2. AUTO-DETECT BASE URL (Works in /, /parallel-universe/, or any subfolder)
// =========================================================================
if (!defined('APP_BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $baseDir = rtrim(dirname($scriptName), '/');
    // If called from /api/ajax_handlers.php, step up one directory
    if (preg_match('#/(api|modules/[^/]+)$#', $baseDir)) {
        $baseDir = rtrim(dirname($baseDir), '/');
    }
    if (preg_match('#/modules$#', $baseDir)) {
        $baseDir = rtrim(dirname($baseDir), '/');
    }
    define('APP_BASE_URL', $baseDir === '' || $baseDir === '.' ? '' : $baseDir);
}

define('APP_ROOT', dirname(__DIR__));

// =========================================================================
// 3. SECURE SESSION INITIALIZATION
// =========================================================================
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => APP_BASE_URL !== '' ? APP_BASE_URL . '/' : '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('ATOSH_UNIVERSE_SESS');
    session_start();
}

// =========================================================================
// 4. PDO CONNECTION FACTORY (Singleton)
// =========================================================================
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $initCmdAttr = class_exists('Pdo\\Mysql') && defined('Pdo\\Mysql::ATTR_INIT_COMMAND')
        ? \Pdo\Mysql::ATTR_INIT_COMMAND
        : PDO::MYSQL_ATTR_INIT_COMMAND;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        $initCmdAttr                 => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        $pdo->exec("SET time_zone = '+06:00'");
        return $pdo;
    } catch (PDOException $e) {
        if (defined('INSTALLER_MODE') && INSTALLER_MODE === true) {
            throw $e;
        }
        $msg = APP_DEBUG
            ? 'Database connection failed: ' . $e->getMessage() . ' — Please run install.php or check config/db.php.'
            : 'Database connection error. Please check server configuration.';
        http_response_code(503);
        if (defined('API_MODE') && API_MODE === true) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
            exit;
        }
        render_db_error_page($msg);
        exit;
    }
}

/**
 * Connect to MySQL server without selecting a specific database (used by install.php).
 */
function get_server_pdo(): PDO
{
    $initCmdAttr = class_exists('Pdo\\Mysql') && defined('Pdo\\Mysql::ATTR_INIT_COMMAND')
        ? \Pdo\Mysql::ATTR_INIT_COMMAND
        : PDO::MYSQL_ATTR_INIT_COMMAND;

    $dsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        $initCmdAttr                 => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ]);
}

/**
 * Friendly setup/error screen when database is not yet initialized.
 */
function render_db_error_page(string $message): void
{
    $safeMsg = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $installUrl = htmlspecialchars((APP_BASE_URL !== '' ? APP_BASE_URL : '') . '/install.php', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    header('Content-Type: text/html; charset=UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Database Setup Required — The Parallel Universes of Atosh</title>
  <style>
    body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center;
           background:radial-gradient(circle at top, #1e1b4b, #050816 65%); color:#e2e8f0;
           font-family:system-ui,-apple-system,"Segoe UI",sans-serif; padding:24px; }
    .card { max-width:560px; width:100%; background:rgba(15,23,42,.8); border:1px solid rgba(148,163,184,.25);
            border-radius:20px; padding:32px; backdrop-filter:blur(16px); box-shadow:0 24px 60px rgba(0,0,0,.45); }
    h1 { margin:0 0 8px; font-size:1.5rem; color:#fff; }
    p { line-height:1.6; color:#cbd5e1; }
    .err { background:rgba(244,63,94,.12); border:1px solid rgba(244,63,94,.35); color:#fda4af;
           padding:12px 14px; border-radius:12px; font-size:.9rem; word-break:break-word; }
    .btn { display:inline-block; margin-top:20px; padding:11px 20px; border-radius:12px;
           background:linear-gradient(135deg,#6366f1,#06b6d4); color:#fff; text-decoration:none; font-weight:600; }
    code { background:rgba(148,163,184,.15); padding:2px 6px; border-radius:6px; font-size:.88em; }
  </style>
</head>
<body>
  <div class="card">
    <h1>🌌 Parallel Universes Setup Needed</h1>
    <p>ডেটাবেস কানেকশন এখনো সেটআপ করা হয়নি। নিচের বাটনে ক্লিক করে <code>install.php</code> চালান অথবা <code>sql/schema.sql</code> ইমপোর্ট করুন।</p>
    <div class="err">{$safeMsg}</div>
    <a class="btn" href="{$installUrl}">Open Setup Wizard (install.php) →</a>
  </div>
</body>
</html>
HTML;
}
