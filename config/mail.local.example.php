<?php
declare(strict_types=1);

/*
 * Copy this file to config/mail.local.php and replace the example values.
 * mail.local.php is ignored by Git so SMTP credentials are not published.
 */
return [
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'username' => 'sender@example.com',
    'password' => 'app-password-or-smtp-password',
    'encryption' => 'tls',
    'from_email' => 'sender@example.com',
    'from_name' => 'MASARCOM | مساركم',
    'app_url' => 'http://localhost/car_rental_system',
];
