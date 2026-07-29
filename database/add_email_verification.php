<?php
declare(strict_types=1);

require_once __DIR__.'/../config/database.php';

$pdo->exec("CREATE TABLE IF NOT EXISTS email_verification_tokens (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_email_verification_token_hash (token_hash),
    KEY idx_email_verification_user (user_id,used_at,created_at),
    CONSTRAINT fk_email_verification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Accounts that existed before this feature are preserved and are not locked out.
$pdo->exec("UPDATE users u
    JOIN roles r ON r.id=u.role_id
    SET u.email_verified_at=COALESCE(u.email_verified_at,NOW())
    WHERE r.name='customer'");

echo "Email verification database update completed.\n";
