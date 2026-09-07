<?php
/**
 * Portable database configuration loader.
 *
 * Automatically switches between localhost (XAMPP) and live hosting (InfinityFree)
 * environment credentials using .env variables or server detection.
 */

declare(strict_types=1);

/**
 * Load environment variables from a .env file into putenv() and $_ENV.
 */
function loadDotEnv(string $path): void
{
    if (!file_exists($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $parts = explode('=', $trimmed, 2);
        if (count($parts) !== 2) {
            continue;
        }

        $key = trim($parts[0]);
        $val = trim($parts[1]);

        // Strip surrounding quotes if present
        if (
            (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))
        ) {
            $val = substr($val, 1, -1);
        }

        if (getenv($key) === false) {
            putenv(sprintf('%s=%s', $key, $val));
        }

        if (!isset($_ENV[$key])) {
            $_ENV[$key] = $val;
        }
    }
}

// Attempt to load .env from project root (one directory up from /config)
loadDotEnv(__DIR__ . '/../.env');

/**
 * Safely retrieve an environment variable value.
 */
function env(string $key, mixed $default = null): mixed
{
    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }

    $value = $_ENV[$key] ?? null;
    if (is_string($value) && $value !== '') {
        return $value;
    }

    return $default;
}

/**
 * Detect whether the site is running in a local environment.
 */
function isLocalEnvironment(): bool
{
    $appEnv = strtolower((string) env('APP_ENV', ''));

    if ($appEnv === 'local' || $appEnv === 'development') {
        return true;
    }

    if ($appEnv === 'production' || $appEnv === 'live') {
        return false;
    }

    $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
    $serverName = strtolower($_SERVER['SERVER_NAME'] ?? '');
    $serverAddr = strtolower($_SERVER['SERVER_ADDR'] ?? '');
    $remoteAddr = strtolower($_SERVER['REMOTE_ADDR'] ?? '');

    $localTokens = ['localhost', '127.0.0.1', '::1'];

    foreach ([$host, $serverName, $serverAddr, $remoteAddr] as $value) {
        foreach ($localTokens as $token) {
            if ($value !== '' && strpos($value, $token) !== false) {
                return true;
            }
        }
    }

    $scriptFile = strtolower($_SERVER['SCRIPT_FILENAME'] ?? '');
    $cwd = strtolower(getcwd() ?: '');

    return str_contains($scriptFile, 'xampp') || str_contains($cwd, 'xampp');
}

/**
 * Validate database configuration before attempting a connection.
 */
function validateDatabaseConfig(array $config): void
{
    $requiredKeys = ['host', 'name', 'user'];
    $missing = [];

    foreach ($requiredKeys as $key) {
        if (!isset($config[$key]) || (trim((string) $config[$key]) === '' && $config[$key] !== '0')) {
            $missing[] = $key;
        }
    }

    if ($missing !== []) {
        $errorMessage = 'Database configuration invalid: missing required key(s) [' . implode(', ', $missing) . '].';
        error_log($errorMessage . ' Config: ' . json_encode($config));

        if (PHP_SAPI !== 'cli') {
            http_response_code(500);
            if (isLocalEnvironment()) {
                die($errorMessage);
            }
            die('The database is temporarily unavailable. Please check the server configuration.');
        }

        throw new RuntimeException($errorMessage);
    }
}

// --------------------------------------------------------------------------
// Configuration Setup
// --------------------------------------------------------------------------

$localDatabaseConfig = [
    'host'    => (string) env('DB_HOST', 'localhost'),
    'name'    => (string) env('DB_NAME', 'mywebsite'),
    'user'    => (string) env('DB_USER', 'root'),
    'pass'    => (string) env('DB_PASS', ''),
    'charset' => (string) env('DB_CHARSET', 'utf8mb4'),
    'port'    => (int) env('DB_PORT', 3306),
];

$liveDatabaseConfig = [
    'host'    => (string) env('IF_DB_HOST', env('DB_HOST', '')),
    'name'    => (string) env('IF_DB_NAME', env('DB_NAME', '')),
    'user'    => (string) env('IF_DB_USER', env('DB_USER', '')),
    'pass'    => (string) env('IF_DB_PASS', env('DB_PASS', '')),
    'charset' => (string) env('IF_DB_CHARSET', env('DB_CHARSET', 'utf8mb4')),
    'port'    => (int) env('IF_DB_PORT', env('DB_PORT', 3306)),
];

// Select database config automatically based on environment
$selectedConfig = isLocalEnvironment() ? $localDatabaseConfig : $liveDatabaseConfig;

validateDatabaseConfig($selectedConfig);

// Define global constants for backward compatibility across the application
define('DB_HOST', $selectedConfig['host']);
define('DB_NAME', $selectedConfig['name']);
define('DB_USER', $selectedConfig['user']);
define('DB_PASS', $selectedConfig['pass']);
define('DB_CHARSET', $selectedConfig['charset']);
define('DB_PORT', $selectedConfig['port']);

/**
 * Returns a shared PDO database instance.
 */
function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => false,
        ]);
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());

        if (PHP_SAPI !== 'cli') {
            http_response_code(500);

            // Display exact exception message in local/development environment for debugging
            if (isLocalEnvironment()) {
                die('Database Connection Error: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
            }

            die('The database is temporarily unavailable. Please try again later.');
        }

        throw new RuntimeException('Database connection failed: ' . $e->getMessage(), 0, $e);
    }

    return $pdo;
}