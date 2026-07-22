<?php
declare(strict_types=1);

if (!defined('APP_SESSION_BOOTSTRAPPED')) {
    define('APP_SESSION_BOOTSTRAPPED', true);

    ini_set('display_errors', '0');
    ini_set('log_errors', '1');

    if (!headers_sent()) {
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
    }

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name('car_rental_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/car_rental_system/',
            'httponly' => true,
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function csrf_token(string $key = 'public_csrf'): string
{
    if (empty($_SESSION[$key])) {
        $_SESSION[$key] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION[$key];
}

function login_is_throttled(string $scope, int $limit = 5, int $windowSeconds = 300): bool
{
    $now = time();
    $attempts = array_values(array_filter(
        $_SESSION['login_attempts'][$scope] ?? [],
        static fn($timestamp): bool => is_int($timestamp) && $timestamp > $now - $windowSeconds
    ));
    $_SESSION['login_attempts'][$scope] = $attempts;
    return count($attempts) >= $limit;
}

function login_record_failure(string $scope): void
{
    $_SESSION['login_attempts'][$scope][] = time();
}

function login_clear_failures(string $scope): void
{
    unset($_SESSION['login_attempts'][$scope]);
}
