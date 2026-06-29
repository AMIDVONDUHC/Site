<?php
// ===== BEGET HOSTING =====
define('DEBUG_MODE', false);
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}
date_default_timezone_set('Europe/Moscow');

define('DB_HOST', 'localhost');
define('DB_NAME', 'hellocm4_1');
define('DB_USER', 'hellocm4_1');
define('DB_PASS', '123456Aa');
define('DB_CHARSET', 'utf8mb4');

define('ROOT_PATH', dirname(__DIR__) . '/');
define('SITE_URL', 'http://hellocm4.beget.tech/');
define('UPLOADS_URL', SITE_URL . 'uploads/');
define('CSS_URL', SITE_URL . 'assets/css/');
define('JS_URL', SITE_URL . 'assets/js/');

define('BOOKS_PER_PAGE', 12);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
