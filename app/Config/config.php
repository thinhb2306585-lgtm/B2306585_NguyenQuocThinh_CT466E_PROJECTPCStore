<?php

/**
 * Application & PostgreSQL database configuration.
 */

define('APP_NAME', 'PCStore VN - Linh Kiện Máy Tính & Build PC Tự Động');
$detectedScheme = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443)
    || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
) ? 'https' : 'http';
$rawHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'pcstore.localhost'));
$allowedHosts = ['localhost', 'pcstore.localhost', '127.0.0.1'];
$safeHost = in_array($rawHost, $allowedHosts, true) ? $rawHost : 'pcstore.localhost';
define('BASE_URL', getenv('BASE_URL') ?: ($detectedScheme . '://' . $safeHost));
define('APP_DEBUG', filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN));
define('APP_STORAGE_DIR', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage');
define('APP_LOG_FILE', APP_STORAGE_DIR . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'app.log');

// PostgreSQL connection settings
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '5432');
define('DB_NAME', getenv('DB_NAME') ?: 'pcstore_db');
define('DB_USER', getenv('DB_USER') ?: 'postgres');
define('DB_PASS', getenv('DB_PASS') ?: '12345');
