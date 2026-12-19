<?php
declare(strict_types=1);

/**
 * DECISION ROOM — Application Configuration
 *
 * Update the database credentials below to match your local MySQL/MariaDB setup,
 * or provide them via environment variables (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS).
 */

define('APP_NAME', 'DECISION ROOM');
define('APP_TAGLINE', 'Think Clearly. Choose Wisely.');
define('APP_VERSION', '1.0.0');
define('APP_LANG', 'en'); // Prepared for future localization (e.g., 'ar')

// Base URL path (auto-detected if running at document root or in a subfolder like /decision-room)
if (!defined('APP_BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $baseDir = '';
    if (preg_match('#^(.*)/(dashboard|actions)/[^/]+$#', $scriptName, $matches)) {
        $baseDir = $matches[1];
    } else {
        $dir = dirname($scriptName);
        $baseDir = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
    }
    define('APP_BASE_URL', $baseDir);
}

// Database Configuration
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'decision_room');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

// Business Rules / Analytical Bounds
define('MIN_OPTIONS', 2);
define('MAX_OPTIONS', 5);
define('MIN_CRITERIA', 2);
define('MAX_CRITERIA', 8);
define('MIN_RATING', 1);
define('MAX_RATING', 10);
define('REQUIRED_WEIGHT_TOTAL', 100.00);
define('WEIGHT_TOLERANCE', 0.01);

// Error Handling (set APP_DEBUG to true only during local development)
define('APP_DEBUG', (bool) (getenv('APP_DEBUG') ?: false));

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

date_default_timezone_set('UTC');
