<?php
/**
 * Site Configuration
 */

// Site info
define('SITE_TITLE', 'Luminary');
define('SITE_TAGLINE', 'Мысли, истории и идеи');
define('SITE_DESCRIPTION', 'Личный блог о технологиях, творчестве и жизни.');
define('SITE_AUTHOR', 'Alex Morgan');
if (php_sapi_name() !== 'cli') {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    define('SITE_URL', $protocol . $host . $dir);
} else {
    define('SITE_URL', 'http://localhost');
}

// Database Config
define('DB_HOST', 'localhost');
define('DB_NAME', 'website');
define('DB_USER', 'root');
define('DB_PASS', '');

// Paths
define('BASE_PATH', __DIR__);
define('DATA_PATH', BASE_PATH . '/data');
define('POSTS_PATH', DATA_PATH . '/posts');
define('USERS_PATH', DATA_PATH . '/users');
define('UPLOADS_PATH', BASE_PATH . '/uploads');
define('UPLOADS_URL', SITE_URL . '/uploads');

// Admin credentials
// Default password: admin123 — CHANGE THIS before deploying!
define('ADMIN_PASSWORD_HASH', password_hash('admin123', PASSWORD_DEFAULT));

// Pagination
define('POSTS_PER_PAGE', 6);

// Init Session
if (php_sapi_name() !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_start();
}
