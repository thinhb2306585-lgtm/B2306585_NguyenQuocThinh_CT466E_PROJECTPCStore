<?php

/**
 * Application & PostgreSQL database configuration.
 */

define('APP_NAME', 'PCStore VN - Linh Kiện Máy Tính & Build PC Tự Động');
define('BASE_URL', 'http://localhost');
define('APP_DEBUG', filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN));
define('APP_STORAGE_DIR', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage');
define('APP_LOG_FILE', APP_STORAGE_DIR . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'app.log');

// PostgreSQL connection settings
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '5432');
define('DB_NAME', getenv('DB_NAME') ?: 'pcstore_db');
define('DB_USER', getenv('DB_USER') ?: 'postgres');
define('DB_PASS', getenv('DB_PASS') ?: '12345');
