<?php
// ============================================================
// includes/config.php – Database & App Configuration
// ============================================================

// ── Database ────────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_USER',    'root');       // Change for production
define('DB_PASS',    '');           // Change for production
define('DB_NAME',    'smart_health_insurance');
define('DB_CHARSET', 'utf8mb4');

// ── App URL: auto-detect (works for XAMPP and PHP built-in server)
$_protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_dir      = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/\\');
// If project is in htdocs root subfolder, include folder name
$_baseDir  = '';
if (strpos($_SERVER['SCRIPT_FILENAME'] ?? '', 'SmartHealthInsurance') !== false) {
    // XAMPP mode: include /SmartHealthInsurance in path
    if ($_dir === '' || $_dir === '/') {
        $_baseDir = '/SmartHealthInsurance';
    } else {
        // Already has the folder
        $_baseDir = $_dir;
    }
}
define('APP_URL', $_protocol . '://' . $_host . $_baseDir);

// ── Paths ────────────────────────────────────────────────────
define('UPLOAD_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);
define('UPLOAD_URL',  APP_URL . '/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB

// ── Business Rules ────────────────────────────────────────────
define('HIGH_CLAIM_THRESHOLD', 200000); // PKR – fraud flag if above this

// ── App Info ──────────────────────────────────────────────────
define('APP_NAME',    'SmartHealth Insurance');
define('APP_VERSION', '1.0.0');

// ── Session ───────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    session_start();
}

// ── Error display (set to 0 in production) ───────────────────
ini_set('display_errors', 1);
error_reporting(E_ALL);

// ── Ensure uploads directory exists ──────────────────────────
if (!is_dir(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
}
