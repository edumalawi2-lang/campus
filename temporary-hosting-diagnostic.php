<?php

$expectedToken = 'c73e29bb53df763b7cfb3d8a911c32731ee250c6e062800c';
header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store, max-age=0');

$providedToken = isset($_GET['key']) ? $_GET['key'] : null;
if (!is_string($providedToken) || !hash_equals($expectedToken, $providedToken)) {
    http_response_code(404);
    exit;
}

echo 'PHP version: ', PHP_VERSION, PHP_EOL;
echo 'PHP 8.1+: ', version_compare(PHP_VERSION, '8.1.0', '>=') ? 'yes' : 'no', PHP_EOL;

$extensions = [
    'PDO' => extension_loaded('PDO'),
    'pdo_mysql' => extension_loaded('pdo_mysql'),
    'mbstring' => extension_loaded('mbstring'),
    'fileinfo' => extension_loaded('fileinfo'),
];
foreach ($extensions as $extension => $loaded) {
    echo $extension, ': ', $loaded ? 'available' : 'missing', PHP_EOL;
}

if (!$extensions['PDO'] || !$extensions['pdo_mysql']) {
    echo 'Database connection: not attempted because PDO MySQL is unavailable.', PHP_EOL;
    exit;
}

$configurationPath = __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'config.php';
if (!is_readable($configurationPath)) {
    echo 'Database config: missing or unreadable at storage/config.php.', PHP_EOL;
    exit;
}

try {
    $loadedConfiguration = require $configurationPath;
    if (!is_array($loadedConfiguration)) {
        echo 'Database config: invalid return value.', PHP_EOL;
        exit;
    }

    $configuration = isset($loadedConfiguration['database'])
        ? $loadedConfiguration['database']
        : $loadedConfiguration;
    if (!is_array($configuration)) {
        echo 'Database config: database settings are invalid.', PHP_EOL;
        exit;
    }

    $setting = static function ($environmentName, $key, $default) use ($configuration) {
        $value = getenv($environmentName);
        if ($value === false) {
            $value = isset($configuration[$key]) ? $configuration[$key] : $default;
        }
        return is_string($value) || is_numeric($value) ? (string) $value : false;
    };

    $host = $setting('DB_HOST', 'host', '127.0.0.1');
    $port = $setting('DB_PORT', 'port', '3306');
    $database = $setting('DB_NAME', 'name', 'buzz');
    $username = $setting('DB_USERNAME', 'username', 'root');
    $password = $setting('DB_PASSWORD', 'password', '');

    if ($host === false || $port === false || $database === false || $username === false || $password === false) {
        echo 'Database config: one or more settings have invalid types.', PHP_EOL;
        exit;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $database
    );
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->query('SELECT 1')->fetchColumn();
    echo 'Database connection: OK.', PHP_EOL;

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $requiredTables = [
        'users',
        'user_roles',
        'user_role_requests',
        'news_categories',
        'articles',
        'custom_pages',
    ];
    $missingTables = array_values(array_diff($requiredTables, $tables));
    echo 'Required tables: ', $missingTables === [] ? 'present' : 'missing ' . implode(', ', $missingTables), PHP_EOL;
} catch (PDOException $exception) {
    $driverCode = is_array($exception->errorInfo) && isset($exception->errorInfo[1])
        ? (string) $exception->errorInfo[1]
        : 'unavailable';
    echo 'Database check: FAILED; SQLSTATE ', $exception->getCode(),
        ', driver code ', $driverCode, '.', PHP_EOL;
} catch (Throwable $exception) {
    echo 'Diagnostic failed in PHP: ', get_class($exception), '.', PHP_EOL;
}
