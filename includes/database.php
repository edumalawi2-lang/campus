<?php
declare(strict_types=1);

function database_connection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $configuration = [];
    $configurationPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'config.php';
    if (is_file($configurationPath)) {
        $loadedConfiguration = require $configurationPath;
        if (!is_array($loadedConfiguration)) {
            throw new RuntimeException('The storage/config.php file must return a configuration array.');
        }
        $configuration = $loadedConfiguration['database'] ?? $loadedConfiguration;
        if (!is_array($configuration)) {
            throw new RuntimeException('The database settings in storage/config.php must be an array.');
        }
    }

    $setting = static function (string $environmentName, string $key, string $default) use ($configuration): string {
        $value = getenv($environmentName);
        if ($value === false) {
            $value = $configuration[$key] ?? $default;
        }
        if (!is_string($value) && !is_numeric($value)) {
            throw new RuntimeException('Invalid database setting: ' . $key . '.');
        }
        return (string) $value;
    };

    $host = $setting('DB_HOST', 'host', '127.0.0.1');
    $port = $setting('DB_PORT', 'port', '3306');
    $database = $setting('DB_NAME', 'name', 'buzz');
    $username = $setting('DB_USERNAME', 'username', 'root');
    $password = $setting('DB_PASSWORD', 'password', '');

    if ($host === '' || $username === '' || !preg_match('/\A[a-zA-Z0-9_]+\z/', $database)) {
        throw new RuntimeException('Set a valid MySQL host, database name, and username.');
    }
    if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
        throw new RuntimeException('Set a valid MySQL port between 1 and 65535.');
    }

    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database),
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}
