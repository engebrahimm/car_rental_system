<?php
declare(strict_types=1);

$databaseConfig = [
    'host' => '127.0.0.1',
    'port' => '3306',
    'name' => 'car_rental_system',
    'user' => 'root',
    'password' => '',
];

// Per-server credentials stay outside source control.
$localConfigPath = __DIR__ . '/database.local.php';
if (is_file($localConfigPath)) {
    $localConfig = require $localConfigPath;
    if (is_array($localConfig)) {
        $databaseConfig = array_replace(
            $databaseConfig,
            array_intersect_key($localConfig, $databaseConfig)
        );
    }
}

// Environment variables take precedence when the host provides them.
$environmentMap = [
    'CAR_RENTAL_DB_HOST' => 'host',
    'CAR_RENTAL_DB_PORT' => 'port',
    'CAR_RENTAL_DB_NAME' => 'name',
    'CAR_RENTAL_DB_USER' => 'user',
    'CAR_RENTAL_DB_PASS' => 'password',
];
foreach ($environmentMap as $environmentName => $configKey) {
    $value = getenv($environmentName);
    if ($value !== false && ($configKey === 'password' || trim((string) $value) !== '')) {
        $databaseConfig[$configKey] = (string) $value;
    }
}

define('DB_HOST', (string) $databaseConfig['host']);
define('DB_PORT', (string) $databaseConfig['port']);
define('DB_NAME', (string) $databaseConfig['name']);
define('DB_USER', (string) $databaseConfig['user']);
define('DB_PASS', (string) $databaseConfig['password']);

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    exit('Database connection failed.');
}
