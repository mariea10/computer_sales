<?php
declare(strict_types=1);

$localConfigFile = __DIR__ . '/database.local.php';

if (!is_file($localConfigFile)) {
    throw new RuntimeException(
        'Database configuration is missing. Copy config/database.local.example.php to config/database.local.php and set your local credentials.'
    );
}

$config = require $localConfigFile;

if (!is_array($config)) {
    throw new RuntimeException('The local database configuration must return an array.');
}

foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
    if (!array_key_exists($key, $config)) {
        throw new RuntimeException('The local database configuration is missing a required setting.');
    }
}

if (
    !is_string($config['host']) ||
    !is_int($config['port']) ||
    $config['port'] < 1 ||
    $config['port'] > 65535 ||
    !is_string($config['database']) ||
    !is_string($config['username']) ||
    !is_string($config['password'])
) {
    throw new RuntimeException('The local database configuration contains invalid settings.');
}

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['host'],
        $config['port'],
        $config['database']
    );

    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    error_log('Database connection failed. Check the local database settings.');
    throw new RuntimeException('Database connection failed. Please check the server logs.', 0);
}

return $pdo;
