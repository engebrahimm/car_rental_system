<?php
declare(strict_types=1);

$config = [
    'host' => '',
    'port' => 587,
    'username' => '',
    'password' => '',
    'encryption' => 'tls',
    'from_email' => '',
    'from_name' => 'MASARCOM | مساركم',
    'app_url' => '',
];

// Local development fallback. Keep this file out of source control.
$localConfigPath = __DIR__.'/mail.local.php';
if (is_file($localConfigPath)) {
    $localConfig = require $localConfigPath;
    if (is_array($localConfig)) {
        $config = array_replace($config, array_intersect_key($localConfig, $config));
    }
}

// Server environment variables take precedence on production hosting.
$environmentMap = [
    'CAR_RENTAL_SMTP_HOST' => 'host',
    'CAR_RENTAL_SMTP_PORT' => 'port',
    'CAR_RENTAL_SMTP_USER' => 'username',
    'CAR_RENTAL_SMTP_PASS' => 'password',
    'CAR_RENTAL_SMTP_ENCRYPTION' => 'encryption',
    'CAR_RENTAL_MAIL_FROM' => 'from_email',
    'CAR_RENTAL_MAIL_FROM_NAME' => 'from_name',
    'CAR_RENTAL_APP_URL' => 'app_url',
];
foreach ($environmentMap as $environmentName => $configKey) {
    $value = getenv($environmentName);
    if ($value !== false && trim((string)$value) !== '') {
        $config[$configKey] = $configKey === 'port' ? (int)$value : trim((string)$value);
    }
}

$config['port'] = (int)$config['port'];
$config['encryption'] = strtolower(trim((string)$config['encryption']));
$config['app_url'] = rtrim(trim((string)$config['app_url']), '/');

return $config;
