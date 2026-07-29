<?php
declare(strict_types=1);

require_once __DIR__.'/app/helpers/i18n.php';
require_once __DIR__.'/config/database.php';
require_once __DIR__.'/app/helpers/email_verification.php';

if (!empty($_SESSION['customer_user_id'])) {
    header('Location:index.php');
    exit;
}

$rtl = $lang === 'ar';
$status = (string)($_GET['status'] ?? '');
$allowedStatuses = ['sent','required','cooldown','send_failed','not_configured','missing','verified'];
if (!in_array($status, $allowedStatuses, true)) {
    $status = 'required';
}
$pendingUserId = (int)($_SESSION['pending_verification_user_id'] ?? 0);
$pendingEmail = (string)($_SESSION['pending_verification_email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf_token(), (string)($_POST['csrf_token'] ?? ''))) {
        header('Location:email-verification.php?status=send_failed');
        exit;
    }
    if (!$pendingUserId) {
        header('Location:login.php');
        exit;
    }

    try {
        $result = verification_email_send($pdo, $pendingUserId, true);
        header('Location:email-verification.php?status='.rawurlencode((string)$result['reason']));
    } catch (Throwable $exception) {
        error_log('Verification resend failed: '.$exception->getMessage());
        header('Location:email-verification.php?status=send_failed');
    }
    exit;
}

function mask_verification_email(string $email): string
{
    if (!str_contains($email, '@')) {
        return $email;
    }
    [$local, $domain] = explode('@', $email, 2);
    $visible = mb_substr($local, 0, min(2, mb_strlen($local)));
    return $visible.str_repeat('•', max(3, mb_strlen($local) - mb_strlen($visible))).'@'.$domain;
}

$messages = [
    'sent' => $rtl ? 'أرسلنا رابط التحقق إلى بريدك. افتح الرسالة واضغط زر التأكيد.' : 'We sent a verification link to your email. Open it and select the verification button.',
    'required' => $rtl ? 'يجب تأكيد بريدك الإلكتروني قبل تسجيل الدخول أو الحجز.' : 'You need to verify your email before signing in or booking.',
    'cooldown' => $rtl ? 'تم إرسال رابط مؤخرًا. انتظر دقيقة قبل طلب رسالة أخرى.' : 'A link was sent recently. Wait one minute before requesting another.',
    'send_failed' => $rtl ? 'تعذر إرسال الرسالة الآن. تحقق من إعدادات البريد أو حاول لاحقًا.' : 'The email could not be sent. Check the mail configuration or try again later.',
    'not_configured' => $rtl ? 'لم يتم إعداد بريد الإرسال في الخادم بعد. حسابك محفوظ ويمكن إعادة الإرسال بعد ضبط SMTP.' : 'SMTP is not configured yet. Your account is saved and you can resend after configuration.',
    'missing' => $rtl ? 'تعذر العثور على طلب التحقق. سجّل الدخول مجددًا.' : 'The verification request was not found. Please sign in again.',
    'verified' => $rtl ? 'هذا البريد مؤكد بالفعل. يمكنك تسجيل الدخول.' : 'This email is already verified. You can sign in.',
];
?>
<!doctype html>
<html lang="<?= e($lang) ?>" dir="<?= $rtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= $rtl ? 'تأكيد البريد الإلكتروني' : 'Verify email' ?> | <?= e(t('site')) ?></title>
    <?php require __DIR__ . '/includes/favicon.php'; ?>
    <link href="/car_rental_system/public/assets/css/email-verification.css?v=1" rel="stylesheet">
</head>
<body>
<main class="verify-shell">
    <a class="verify-brand" href="index.php">
        <img src="/car_rental_system/public/assets/images/logo.png" alt="">
        <span><strong>مساركم</strong><small>MASARCOM</small></span>
    </a>
    <section class="verify-card">
        <span class="verify-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7 8 6 8-6"/></svg>
        </span>
        <p class="verify-eyebrow"><?= $rtl ? 'خطوة أخيرة' : 'ONE LAST STEP' ?></p>
        <h1><?= $rtl ? 'أكد بريدك الإلكتروني' : 'Verify your email' ?></h1>
        <p class="verify-message"><?= e($messages[$status]) ?></p>
        <?php if ($pendingEmail !== ''): ?>
            <div class="verify-address" dir="ltr"><?= e(mask_verification_email($pendingEmail)) ?></div>
        <?php endif; ?>
        <?php if ($pendingUserId && !in_array($status, ['verified'], true)): ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button type="submit"><?= $rtl ? 'إعادة إرسال رابط التحقق' : 'Resend verification link' ?></button>
            </form>
        <?php endif; ?>
        <a class="verify-secondary" href="login.php"><?= $rtl ? 'العودة إلى تسجيل الدخول' : 'Back to sign in' ?></a>
        <p class="verify-help"><?= $rtl ? 'افحص مجلد الرسائل غير المرغوب فيها إذا لم تجد الرسالة.' : 'Check your spam folder if you cannot find the message.' ?></p>
    </section>
</main>
</body>
</html>
