<?php
// =====================================================================
// Database Configuration & Central Engine
// System: Online Complaint Management System
// =====================================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Credentials (Standard Local MySQL / XAMPP / WAMP defaults)
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'complaint_system_db');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'ResolveNow - Online Complaint Management System');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB

/**
 * Returns PDO Database Instance with auto-initialization fallback
 */
function getDBConnection() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        // Auto-create database & import schema if missing
        if ($e->getCode() == 1049) {
            try {
                $rootDsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
                $rootPdo = new PDO($rootDsn, DB_USER, DB_PASS, $options);
                $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                $sqlFile = __DIR__ . '/../database.sql';
                if (file_exists($sqlFile)) {
                    $pdo->exec(file_get_contents($sqlFile));
                }
                return $pdo;
            } catch (PDOException $ex) {
                die("<div style='font-family:sans-serif;padding:30px;background:#fff1f0;border:1px solid #ffa39e;border-radius:8px;margin:20px;'>
                    <h3 style='color:#cf1322;'>Database Auto-Creation Error</h3>
                    <p>Failed to initialize MySQL database. Ensure MySQL service is running.</p>
                    <p><small>Error: " . htmlspecialchars($ex->getMessage()) . "</small></p>
                </div>");
            }
        }

        die("<div style='font-family:sans-serif;padding:30px;background:#fff1f0;border:1px solid #ffa39e;border-radius:8px;margin:20px;'>
            <h3 style='color:#cf1322;'>Database Connection Error</h3>
            <p>Unable to connect to MySQL database at <code>" . DB_HOST . ":" . DB_PORT . "</code>.</p>
            <p><strong>Remedy:</strong> Start MySQL in XAMPP / WAMP or import <code>database.sql</code> in phpMyAdmin.</p>
            <p><small>Details: " . htmlspecialchars($e->getMessage()) . "</small></p>
        </div>");
    }
}

/**
 * Input Sanitization Helper
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Authentication Guards
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function require_login() {
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to access this page.');
        header('Location: login.php');
        exit;
    }
}

function require_admin() {
    if (!is_logged_in() || !is_admin()) {
        set_flash('error', 'Access denied. Administrative authority required.');
        header('Location: login.php');
        exit;
    }
}

/**
 * Flash Notification Handling
 */
function set_flash($type, $message) {
    $_SESSION['flash_type'] = $type;
    $_SESSION['flash_message'] = $message;
}

function display_flash() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        $msg = $_SESSION['flash_message'];
        
        $class = 'alert-info';
        $icon = 'ℹ️';
        if ($type === 'success') { $class = 'alert-success'; $icon = '✅'; }
        elseif ($type === 'error' || $type === 'danger') { $class = 'alert-danger'; $icon = '❌'; }
        elseif ($type === 'warning') { $class = 'alert-warning'; $icon = '⚠️'; }

        echo "<div class='alert {$class} animated-fade'>
                <span class='alert-icon'>{$icon}</span>
                <span class='alert-text'>" . htmlspecialchars($msg) . "</span>
                <button type='button' class='alert-close' onclick='this.parentElement.remove();'>&times;</button>
              </div>";

        unset($_SESSION['flash_type'], $_SESSION['flash_message']);
    }
}

/**
 * CSRF Protection
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

/**
 * Generate Unique Complaint Ticket Number
 */
function generate_ticket_number($pdo) {
    $year = date('Y');
    $stmt = $pdo->query("SELECT COUNT(*) FROM complaints");
    $count = (int)$stmt->fetchColumn() + 1;
    return sprintf("TKT-%s-%04d", $year, $count);
}

/**
 * Format bytes to readable string
 */
function format_bytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}
?>
