<?php
/**
 * Database Configuration & PDO Connection
 * Ruu Arts Backend Architecture (PHP 8.0 - 8.4+ Shared Hosting Compatible)
 */

// Load non-public local/production configuration file if present
$envFile = __DIR__ . '/env.php';
$appConfig = file_exists($envFile) ? (require $envFile) : [];
if (!is_array($appConfig)) {
    $appConfig = [];
}

$cfg = static function (string $key, ?string $default = null) use ($appConfig): ?string {
    $envVal = getenv($key);
    if ($envVal !== false && $envVal !== '') {
        return $envVal;
    }
    if (array_key_exists($key, $appConfig) && $appConfig[$key] !== null) {
        return (string) $appConfig[$key];
    }
    return $default;
};

define('APP_ENV', $cfg('APP_ENV', 'production') ?: 'production');
define('DB_HOST', $cfg('DB_HOST', '') ?: '');
define('DB_PORT', $cfg('DB_PORT', '3306') ?: '3306');
define('DB_NAME', $cfg('DB_NAME', '') ?: '');
define('DB_USER', $cfg('DB_USER', '') ?: '');
define('DB_PASS', $cfg('DB_PASS', '') ?? '');
define('DB_CHARSET', 'utf8mb4');
define('SETUP_TOKEN', $cfg('SETUP_TOKEN', '') ?: '');
define('APP_URL', rtrim($cfg('APP_URL', '') ?: '', '/'));
define('ALLOWED_ORIGINS', $cfg('ALLOWED_ORIGINS', '') ?: '');
define('RESEND_API_KEY', $cfg('RESEND_API_KEY', '') ?: '');
define('NOTIFY_EMAIL', $cfg('NOTIFY_EMAIL', '') ?: '');
define('MAIL_FROM', $cfg('MAIL_FROM', '') ?: '');

// Production error handling: log privately, never display stack traces/DB secrets in browser
if (APP_ENV === 'production') {
    @ini_set('display_errors', '0');
    @ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

$logDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs';
if (is_dir($logDir) || @mkdir($logDir, 0755, true)) {
    @ini_set('log_errors', '1');
    @ini_set('error_log', $logDir . DIRECTORY_SEPARATOR . 'php_error.log');
}

/**
 * Returns a shared PDO instance
 * @return PDO
 */
function getDbConnection(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        if (DB_HOST === '' || DB_NAME === '' || DB_USER === '') {
            error_log('Database configuration incomplete: ensure backend/config/env.php or DB_* environment variables are configured.');
            throw new RuntimeException('Service temporarily unavailable. Please try again later.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        // Support UTF-8 initialization safely across PHP 8.0 - 8.4+
        if (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
            $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci";
        }

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('Database connection error [' . $e->getCode() . ']: ' . $e->getMessage());
            throw new RuntimeException('Service temporarily unavailable. Please try again later.');
        }
    }

    return $pdo;
}
