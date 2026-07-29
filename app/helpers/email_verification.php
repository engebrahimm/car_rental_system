<?php
declare(strict_types=1);

require_once __DIR__.'/mailer.php';

function verification_token_create(PDO $pdo, int $userId): string
{
    $plainToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $plainToken);

    $pdo->prepare('UPDATE email_verification_tokens SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')
        ->execute([$userId]);
    $pdo->prepare('INSERT INTO email_verification_tokens(user_id,token_hash,expires_at,created_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 24 HOUR),NOW())')
        ->execute([$userId, $tokenHash]);

    return $plainToken;
}

function verification_last_sent_seconds(PDO $pdo, int $userId): ?int
{
    $stmt = $pdo->prepare('SELECT TIMESTAMPDIFF(SECOND,created_at,NOW()) FROM email_verification_tokens WHERE user_id=? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$userId]);
    $seconds = $stmt->fetchColumn();
    return $seconds === false ? null : max(0, (int)$seconds);
}

function verification_email_send(PDO $pdo, int $userId, bool $enforceCooldown = false): array
{
    $stmt = $pdo->prepare("SELECT u.email,u.first_name,u.last_name,u.preferred_language,u.email_verified_at
        FROM users u JOIN roles r ON r.id=u.role_id
        WHERE u.id=? AND r.name='customer' LIMIT 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['sent' => false, 'reason' => 'missing'];
    }
    if (!empty($user['email_verified_at'])) {
        return ['sent' => false, 'reason' => 'verified'];
    }

    $seconds = verification_last_sent_seconds($pdo, $userId);
    if ($enforceCooldown && $seconds !== null && $seconds < 60) {
        return ['sent' => false, 'reason' => 'cooldown', 'retry_after' => 60 - $seconds];
    }
    if (!mail_is_configured()) {
        return ['sent' => false, 'reason' => 'not_configured'];
    }

    $pdo->beginTransaction();
    try {
        $token = verification_token_create($pdo, $userId);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    $sent = send_verification_email(
        (string)$user['email'],
        trim((string)$user['first_name'].' '.(string)$user['last_name']),
        $token,
        (string)$user['preferred_language']
    );

    return ['sent' => $sent, 'reason' => $sent ? 'sent' : 'send_failed'];
}
