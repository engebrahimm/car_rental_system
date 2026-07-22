<?php
declare(strict_types=1);

function app_settings(PDO $pdo, bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) return $cache;

    $defaults = [
        'company_name_ar' => 'مساركم',
        'company_name_en' => 'MASARCOM',
        'default_currency' => 'USD',
        'tax_rate' => '0',
        'late_fee_per_day' => '0',
        'cancellation_hours' => '24',
        'minimum_driver_age' => '21',
        'booking_auto_confirm' => '0',
        'maintenance_mode' => '0',
    ];
    $values = [];
    foreach ($pdo->query('SELECT setting_key,setting_value FROM settings')->fetchAll() as $row) {
        $values[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
    }

    // Backwards compatibility with the original seed keys.
    $aliases = [
        'company_name_ar' => 'site_name_ar',
        'company_name_en' => 'site_name_en',
        'company_email' => 'support_email',
        'company_phone' => 'support_phone',
        'tax_rate' => 'tax_percentage',
    ];
    foreach ($aliases as $newKey => $oldKey) {
        if (!array_key_exists($newKey, $values) && array_key_exists($oldKey, $values)) {
            $values[$newKey] = $values[$oldKey];
        }
    }
    return $cache = array_merge($defaults, $values);
}

function app_setting(PDO $pdo, string $key, string $default = ''): string
{
    return (string) (app_settings($pdo)[$key] ?? $default);
}

function app_setting_bool(PDO $pdo, string $key): bool
{
    return in_array(strtolower(app_setting($pdo, $key)), ['1', 'true', 'yes', 'on'], true);
}
