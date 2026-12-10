<?php

/**
 * Application, PostgreSQL & Google OAuth 2.0 configuration (supports .env).
 */

$envPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
if (is_file($envPath) && is_readable($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (is_array($lines)) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
                continue;
            }
            [$envKey, $envVal] = explode('=', $trimmed, 2);
            $envKey = trim($envKey);
            $envVal = trim($envVal);
            if ($envKey === '') {
                continue;
            }
            if (
                strlen($envVal) >= 2
                && (
                    ($envVal[0] === '"' && $envVal[strlen($envVal) - 1] === '"')
                    || ($envVal[0] === "'" && $envVal[strlen($envVal) - 1] === "'")
                )
            ) {
                $envVal = substr($envVal, 1, -1);
            }
            if (getenv($envKey) === false) {
                putenv($envKey . '=' . $envVal);
                $_ENV[$envKey] = $envVal;
            }
        }
    }
}

define('APP_NAME', 'PCStore VN - Linh Kiện Máy Tính & Build PC Tự Động');

$detectedScheme = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443)
    || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
) ? 'https' : 'http';
$rawHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$allowedHosts = ['localhost', 'pcstore.localhost', '127.0.0.1'];
if ($rawHost !== '' && in_array($rawHost, $allowedHosts, true)) {
    define('BASE_URL', $detectedScheme . '://' . $rawHost);
} else {
    define('BASE_URL', getenv('BASE_URL') ?: 'https://pcstore.localhost');
}

define('APP_DEBUG', filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN));
define('APP_STORAGE_DIR', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage');
define('APP_LOG_FILE', APP_STORAGE_DIR . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'app.log');

// PostgreSQL connection settings
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '5432');
define('DB_NAME', getenv('DB_NAME') ?: 'pcstore_db');
define('DB_USER', getenv('DB_USER') ?: 'postgres');
define('DB_PASS', getenv('DB_PASS') ?: '12345');

// Google OAuth 2.0 settings
define('GOOGLE_CLIENT_ID', trim((string) (getenv('GOOGLE_CLIENT_ID') ?: '')));
define('GOOGLE_CLIENT_SECRET', trim((string) (getenv('GOOGLE_CLIENT_SECRET') ?: '')));
define('GOOGLE_REDIRECT_URI', trim((string) (getenv('GOOGLE_REDIRECT_URI') ?: (BASE_URL . '/?page=auth&action=google_callback'))));
