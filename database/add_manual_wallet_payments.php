<?php
declare(strict_types=1);

require_once dirname(__DIR__).'/config/database.php';

function column_exists(PDO $pdo, string $table, string $column): bool
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $statement->execute([$table, $column]);
    return (bool) $statement->fetchColumn();
}

$columns = [
    'logo_path' => "ALTER TABLE payment_methods ADD COLUMN logo_path varchar(255) DEFAULT NULL AFTER code",
    'account_holder' => "ALTER TABLE payment_methods ADD COLUMN account_holder varchar(150) DEFAULT NULL AFTER logo_path",
    'account_number' => "ALTER TABLE payment_methods ADD COLUMN account_number varchar(100) DEFAULT NULL AFTER account_holder",
    'is_manual_wallet' => "ALTER TABLE payment_methods ADD COLUMN is_manual_wallet tinyint(1) NOT NULL DEFAULT 0 AFTER account_number",
    'sort_order' => "ALTER TABLE payment_methods ADD COLUMN sort_order smallint(5) unsigned NOT NULL DEFAULT 0 AFTER is_manual_wallet",
];

foreach ($columns as $column => $sql) {
    if (!column_exists($pdo, 'payment_methods', $column)) {
        $pdo->exec($sql);
    }
}

$wallets = [
    ['جيب', 'Jabe', 'jabe', 'public/assets/images/wallets/jabe.webp', 10],
    ['فلوسك', 'Floosak', 'flosk', 'public/assets/images/wallets/flosk.jpg', 20],
    ['جوالي', 'Jawali', 'jawali', 'public/assets/images/wallets/jawali.png', 30],
    ['حاسب', 'Haseb', 'haseb', 'public/assets/images/wallets/haseb.png', 40],
];

$pdo->beginTransaction();
try {
    $pdo->exec(
        "UPDATE payment_methods
         SET status = 0
         WHERE code IN ('cash','bank_transfer','card','ewallet')"
    );

    $statement = $pdo->prepare(
        "INSERT INTO payment_methods
            (name_ar,name_en,code,logo_path,account_holder,account_number,is_manual_wallet,sort_order,
             instructions_ar,instructions_en,status,created_at,updated_at)
         VALUES
            (?,?,?,?,?,?,1,?,
             'حوّل مبلغ الحجز إلى الحساب الموضح ثم أرفق سند التحويل.',
             'Transfer the booking amount to the shown account, then upload the receipt.',
             1,NOW(),NOW())
         ON DUPLICATE KEY UPDATE
            name_ar=VALUES(name_ar),
            name_en=VALUES(name_en),
            logo_path=VALUES(logo_path),
            account_holder=VALUES(account_holder),
            account_number=VALUES(account_number),
            is_manual_wallet=1,
            sort_order=VALUES(sort_order),
            instructions_ar=VALUES(instructions_ar),
            instructions_en=VALUES(instructions_en),
            status=1,
            updated_at=NOW()"
    );

    foreach ($wallets as [$nameAr, $nameEn, $code, $logoPath, $sortOrder]) {
        $statement->execute([
            $nameAr,
            $nameEn,
            $code,
            $logoPath,
            'ابراهيم صالح',
            '782246886',
            $sortOrder,
        ]);
    }

    $pdo->commit();
    echo "Manual wallet payment methods are ready.\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}
