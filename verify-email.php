<?php
declare(strict_types=1);

require_once __DIR__.'/app/helpers/i18n.php';
require_once __DIR__.'/config/database.php';

$rtl = $lang === 'ar';
$token = strtolower(trim((string)($_GET['token'] ?? '')));
$result = 'invalid';
$verifiedEmail = '';

if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $tokenHash = hash('sha256', $token);
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT evt.id,evt.user_id,evt.expires_at,evt.used_at,u.email,u.email_verified_at
            FROM email_verification_tokens evt
            JOIN users u ON u.id=evt.user_id
            WHERE evt.token_hash=? LIMIT 1 FOR UPDATE");
        $stmt->execute([$tokenHash]);
        $record = $stmt->fetch();

        if (!$record) {
            $result = 'invalid';
        } elseif (!empty($record['email_verified_at'])) {
            $result = 'success';
            $verifiedEmail = (string)$record['email'];
        } elseif (!empty($record['used_at'])) {
            $result = 'invalid';
        } elseif (strtotime((string)$record['expires_at']) < time()) {
            $result = 'expired';
        } else {
            $pdo->prepare('UPDATE users SET email_verified_at=NOW(),updated_at=NOW() WHERE id=?')
                ->execute([(int)$record['user_id']]);
            $pdo->prepare('UPDATE email_verification_tokens SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')
                ->execute([(int)$record['user_id']]);
            $result = 'success';
            $verifiedEmail = (string)$record['email'];
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Email verification failed: '.$exception->getMessage());
        $result = 'invalid';
    }
}

if ($result === 'success') {
    unset(
        $_SESSION['pending_verification_user_id'],
        $_SESSION['pending_verification_email'],
        $_SESSION['pending_verification_next']
    );
}

$content = [
    'success' => [
        $rtl ? 'تم تأكيد بريدك بنجاح' : 'Email verified successfully',
        $rtl ? 'أصبح حسابك جاهزًا. يمكنك الآن تسجيل الدخول والحجز.' : 'Your account is ready. You can now sign in and book.',
    ],
    'expired' => [
        $rtl ? 'انتهت صلاحية الرابط' : 'This link has expired',
        $rtl ? 'سجّل الدخول واطلب رابط تحقق جديدًا.' : 'Sign in and request a new verification link.',
    ],
    'invalid' => [
        $rtl ? 'رابط التحقق غير صالح' : 'Invalid verification link',
        $rtl ? 'قد يكون الرابط مستخدمًا أو غير مكتمل. اطلب رسالة جديدة.' : 'The link may have been used or is incomplete. Request a new email.',
    ],
][$result];
?>
<!doctype html>
<html lang="<?= e($lang) ?>" dir="<?= $rtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($content[0]) ?> | <?= e(t('site')) ?></title>
    <?php require __DIR__ . '/includes/favicon.php'; ?>
    <link href="/car_rental_system/public/assets/css/email-verification.css?v=1" rel="stylesheet">
</head>
<body>
<main class="verify-shell">
    <a class="verify-brand" href="index.php">
        <img src="/car_rental_system/public/assets/images/logo.png" alt="">
        <span><strong>مساركم</strong><small>MASARCOM</small></span>
    </a>
    <section class="verify-card <?= $result === 'success' ? 'is-success' : 'is-error' ?>">
        <span class="verify-icon" aria-hidden="true">
            <?php if ($result === 'success'): ?>
                <svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>
            <?php else: ?>
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 17h.01"/></svg>
            <?php endif; ?>
        </span>
        <p class="verify-eyebrow"><?= $result === 'success' ? ($rtl ? 'اكتمل التحقق' : 'VERIFICATION COMPLETE') : ($rtl ? 'تعذر التحقق' : 'VERIFICATION ISSUE') ?></p>
        <h1><?= e($content[0]) ?></h1>
        <p class="verify-message"><?= e($content[1]) ?></p>
        <?php if ($verifiedEmail !== ''): ?><div class="verify-address" dir="ltr"><?= e($verifiedEmail) ?></div><?php endif; ?>
        <?php if ($result === 'success'): ?>
            <a class="verify-primary" href="login.php"><?= $rtl ? 'تسجيل الدخول' : 'Sign in' ?></a>
        <?php else: ?>
            <a class="verify-primary" href="login.php"><?= $rtl ? 'طلب رابط جديد' : 'Request a new link' ?></a>
        <?php endif; ?>
        <a class="verify-secondary" href="index.php"><?= $rtl ? 'العودة إلى الرئيسية' : 'Back home' ?></a>
    </section>
</main>
</body>
</html>
