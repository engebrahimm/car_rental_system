<?php
declare(strict_types=1);

// Environment variables take precedence; XAMPP values remain safe local defaults.
define('DB_HOST', getenv('CAR_RENTAL_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('CAR_RENTAL_DB_PORT') ?: '3306');
define('DB_NAME', getenv('CAR_RENTAL_DB_NAME') ?: 'car_rental_system');
define('DB_USER', getenv('CAR_RENTAL_DB_USER') ?: 'root');
define('DB_PASS', getenv('CAR_RENTAL_DB_PASS') !== false ? getenv('CAR_RENTAL_DB_PASS') : '');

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
