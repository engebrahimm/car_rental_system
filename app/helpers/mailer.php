<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;

require_once dirname(__DIR__, 2).'/vendor/autoload.php';

function mail_config(): array
{
    static $config;
    return $config ??= require dirname(__DIR__, 2).'/config/mail.php';
}

function mail_is_configured(): bool
{
    $config = mail_config();
    return $config['host'] !== ''
        && $config['username'] !== ''
        && $config['password'] !== ''
        && $config['from_email'] !== '';
}

function application_url(string $path = ''): string
{
    $config = mail_config();
    if ($config['app_url'] !== '') {
        return $config['app_url'].'/'.ltrim($path, '/');
    }

    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $scheme = $https ? 'https' : 'http';
    $host = preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return $scheme.'://'.$host.'/car_rental_system/'.ltrim($path, '/');
}

function send_verification_email(string $email, string $customerName, string $token, string $language = 'ar'): bool
{
    if (!mail_is_configured()) {
        error_log('Email verification was not sent: SMTP is not configured.');
        return false;
    }

    $config = mail_config();
    $verifyUrl = application_url('verify-email.php?token='.rawurlencode($token));
    $rtl = $language === 'ar';
    $safeName = htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');
    $subject = $rtl ? 'تأكيد بريدك الإلكتروني في مساركم' : 'Verify your MASARCOM email';
    $title = $rtl ? 'أكد بريدك الإلكتروني' : 'Verify your email address';
    $intro = $rtl
        ? "مرحبًا {$safeName}، اضغط الزر التالي لتأكيد بريدك وتفعيل حسابك في مساركم."
        : "Hello {$safeName}, use the button below to verify your email and activate your MASARCOM account.";
    $button = $rtl ? 'تأكيد البريد الإلكتروني' : 'Verify email';
    $expiry = $rtl ? 'ينتهي هذا الرابط خلال 24 ساعة.' : 'This link expires in 24 hours.';
    $ignore = $rtl ? 'إذا لم تنشئ هذا الحساب، يمكنك تجاهل الرسالة.' : 'If you did not create this account, you can ignore this email.';

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->Port = $config['port'];
        $mail->SMTPAuth = $config['username'] !== '';
        $mail->Username = $config['username'];
        $mail->Password = $config['password'];
        $mail->Timeout = 15;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;

        if (in_array($config['encryption'], ['ssl', 'smtps'], true)) {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif (in_array($config['encryption'], ['tls', 'starttls'], true)) {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }

        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($email, $customerName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = '<!doctype html><html lang="'.($rtl ? 'ar' : 'en').'" dir="'.($rtl ? 'rtl' : 'ltr').'"><body style="margin:0;background:#f1f7fd;font-family:Tahoma,Arial,sans-serif;color:#10213a">'
            .'<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:35px 15px;background:#f1f7fd"><tr><td align="center">'
            .'<table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;overflow:hidden;border-radius:24px;background:#fff;box-shadow:0 18px 45px rgba(6,44,97,.12)">'
            .'<tr><td style="padding:28px 34px;background:linear-gradient(135deg,#062c61,#087df1);color:#fff;text-align:center"><div style="font-size:26px;font-weight:800">مساركم</div><div style="font-size:12px;letter-spacing:.22em;color:#9ed3ff">MASARCOM</div></td></tr>'
            .'<tr><td style="padding:38px 34px;text-align:'.($rtl ? 'right' : 'left').'"><h1 style="margin:0 0 16px;font-size:25px;color:#062c61">'.$title.'</h1>'
            .'<p style="margin:0 0 25px;color:#5f7187;line-height:1.9">'.$intro.'</p>'
            .'<p style="margin:0 0 25px;text-align:center"><a href="'.$safeUrl.'" style="display:inline-block;padding:13px 28px;border-radius:12px;background:#087df1;color:#fff;text-decoration:none;font-weight:700">'.$button.'</a></p>'
            .'<p style="margin:0 0 10px;color:#74869a;font-size:13px">'.$expiry.'</p><p style="margin:0;color:#8a99aa;font-size:12px">'.$ignore.'</p>'
            .'<div style="margin-top:25px;padding-top:18px;border-top:1px solid #e2ecf5;color:#8a99aa;font-size:11px;word-break:break-all">'.$safeUrl.'</div></td></tr>'
            .'</table></td></tr></table></body></html>';
        $mail->AltBody = ($rtl
            ? "مرحبًا {$customerName}\nلتأكيد بريدك افتح الرابط التالي:\n{$verifyUrl}\nينتهي الرابط خلال 24 ساعة."
            : "Hello {$customerName}\nVerify your email using this link:\n{$verifyUrl}\nThe link expires in 24 hours.");

        return $mail->send();
    } catch (MailerException $exception) {
        error_log('Verification email failed: '.$mail->ErrorInfo);
        return false;
    }
}
