<?php
/**
 * BlogSphere CMS - Global Configuration
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Enable Output Buffering to prevent 'headers already sent' issues on redirects
if (ob_get_level() === 0) {
    ob_start();
}

// Timezone & Error Reporting
date_default_timezone_set('UTC');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'blogsphere_db');
define('DB_PORT', '3306');

// Site Base URL & Paths
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';
$dir_name = str_replace('\\', '/', rtrim(dirname($script_name), '/\\'));
if (str_ends_with($dir_name, '/admin')) {
    $dir_name = substr($dir_name, 0, -6);
}
$base_url = $protocol . '://' . $host . ($dir_name === '' || $dir_name === '/' ? '' : $dir_name) . '/';

define('BASE_URL', $base_url);
define('SITE_ROOT', dirname(__DIR__) . '/');
define('UPLOAD_DIR', SITE_ROOT . 'assets/images/');
define('UPLOAD_URL', BASE_URL . 'assets/images/');

// Default Image Fallbacks
define('DEFAULT_AVATAR', 'default-avatar.png');
define('DEFAULT_POST_IMG', 'default-post.jpg');
define('DEFAULT_CAT_IMG', 'default-category.jpg');
