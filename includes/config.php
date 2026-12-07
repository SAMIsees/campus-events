<?php
declare(strict_types=1);

/**
 * CampusPulse configuration.
 * XAMPP defaults: MySQL user "root", empty password, database "campus_events".
 * Override with environment variables if your MySQL setup is different.
 */
define('APP_NAME', 'CampusPulse');
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'campus_events');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// Uploads are limited to 4 MB in the application as well as in php.ini.
define('MAX_COVER_BYTES', 4 * 1024 * 1024);

// Derive the URL path from the project location, so the folder can be renamed.
$projectRoot = str_replace('\\', '/', realpath(dirname(__DIR__)) ?: dirname(__DIR__));
$documentRoot = isset($_SERVER['DOCUMENT_ROOT'])
    ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT'])
    : '';
$basePath = '';
if ($documentRoot !== '' && str_starts_with($projectRoot, rtrim($documentRoot, '/'))) {
    $basePath = substr($projectRoot, strlen(rtrim($documentRoot, '/')));
}
define('BASE_URL', rtrim($basePath, '/'));

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Dhaka');
