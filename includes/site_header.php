<?php
require_once dirname(__DIR__) . '/app/helpers/i18n.php';
require_once dirname(__DIR__) . '/app/helpers/settings.php';
$siteSettings = isset($pdo) ? app_settings($pdo) : [];
if (empty($_SESSION['public_csrf'])) $_SESSION['public_csrf'] = bin2hex(random_bytes(32));
$siteName = $lang === 'ar' ? ($siteSettings['company_name_ar'] ?? t('site')) : ($siteSettings['company_name_en'] ?? t('site'));
if (($siteSettings['maintenance_mode'] ?? '0') === '1' && empty($_SESSION['admin_user_id'])) {
    http_response_code(503); header('Retry-After: 3600');
    exit('<!doctype html><html lang="'.$lang.'" dir="'.($lang==='ar'?'rtl':'ltr').'"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Maintenance</title><body style="font-family:Tahoma,Arial;text-align:center;padding:10vh 20px"><h1>'.($lang==='ar'?'الموقع تحت الصيانة':'Site under maintenance').'</h1><p>'.($lang==='ar'?'نعود للعمل قريبًا.':'We will be back shortly.').'</p></body></html>');
}
$siteTitle = $siteTitle ?? t('site');
$rtl = $lang === 'ar';
$customerName = trim((string)($_SESSION['customer_name'] ?? ($rtl?'حسابي':'Account')));
$customerFirstName = preg_split('/\s+/u', $customerName)[0] ?: ($rtl?'حسابي':'Account');
$customerInitial = function_exists('mb_substr') ? mb_substr($customerFirstName, 0, 1, 'UTF-8') : substr($customerFirstName, 0, 1);
$currentPublicPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
$myBookingsActive = str_contains($currentPublicPath, '/customer/bookings.php') || str_contains($currentPublicPath, '/customer/booking-view.php');
?>
<!doctype html>
<html lang="<?= e($lang) ?>" dir="<?= $rtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($siteTitle) ?> | <?= e($siteName) ?></title>
    <?php require dirname(__DIR__) . '/includes/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap<?= $rtl ? '.rtl' : '' ?>.min.css" rel="stylesheet">
    <link href="/car_rental_system/public/assets/css/site.css?v=5" rel="stylesheet">
    <script>document.documentElement.dataset.theme=localStorage.getItem('masarcom-theme')||'light';</script>
    <link href="/car_rental_system/public/assets/css/booking.css?v=6" rel="stylesheet">
    <link href="/car_rental_system/public/assets/css/theme-pages.css?v=4" rel="stylesheet">
    <link href="/car_rental_system/public/assets/css/account-menu.css?v=3" rel="stylesheet">
    <link href="/car_rental_system/public/assets/css/car-quick-view.css?v=3" rel="stylesheet">
    <link href="/car_rental_system/public/assets/css/publish-pages.css?v=2" rel="stylesheet">
    <link href="/car_rental_system/public/assets/css/customer.css?v=2" rel="stylesheet">
    <link href="/car_rental_system/public/assets/css/payments.css?v=1" rel="stylesheet">
    <link href="/car_rental_system/public/assets/css/car-ratings.css?v=1" rel="stylesheet">
    <?php if (!empty($guestFleetShowcase)): ?><link href="/car_rental_system/public/assets/css/guest-fleet.css?v=4" rel="stylesheet"><?php endif; ?>
    <link href="/car_rental_system/public/assets/css/responsive.css?v=1" rel="stylesheet">
    <script defer src="/car_rental_system/public/assets/js/theme.js"></script>
    <script defer src="/car_rental_system/public/assets/js/car-quick-view.js?v=2"></script>
    <script defer src="/car_rental_system/public/assets/js/car-ratings.js?v=3"></script>
</head>
<body>
<nav class="site-nav navbar navbar-expand-lg"><div class="container">
    <a class="navbar-brand masar-brand" href="/car_rental_system/index.php"><img src="/car_rental_system/public/assets/images/logo.png" alt="مساركم | MASARCOM"><span><strong><?=e($rtl?'مساركم':'MASARCOM')?></strong><small><?=e($rtl?'MASARCOM':'مساركم')?></small></span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteMenu" aria-controls="siteMenu" aria-expanded="false" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="siteMenu">
        <ul class="navbar-nav mx-auto gap-lg-2 primary-nav">
            <li class="nav-item"><a class="nav-link" href="/car_rental_system/index.php"><?= $rtl ? 'الرئيسية' : 'Home' ?></a></li>
            <li class="nav-item"><a class="nav-link" href="/car_rental_system/cars.php"><?= $rtl ? 'السيارات' : 'Cars' ?></a></li>
            <li class="nav-item"><a class="nav-link" href="/car_rental_system/branches.php"><?= $rtl ? 'الفروع' : 'Branches' ?></a></li>
            <?php if (!empty($_SESSION['customer_user_id'])): ?>
                <li class="nav-item"><a class="nav-link<?= $myBookingsActive ? ' active' : '' ?>" href="/car_rental_system/customer/bookings.php"<?= $myBookingsActive ? ' aria-current="page"' : '' ?>><?= $rtl ? 'حجوزاتي' : 'My bookings' ?></a></li>
            <?php endif; ?>
            <li class="nav-item"><a class="nav-link" href="/car_rental_system/index.php#why-us"><?= $rtl ? 'لماذا مساركم؟' : 'Why MASARCOM?' ?></a></li>
        </ul>
        <div class="nav-utilities d-flex align-items-center gap-2 mt-3 mt-lg-0">
            <?php if (!empty($_SESSION['admin_user_id'])): ?>
                <a class="admin-return-link" href="/car_rental_system/admin/index.php" aria-label="<?= $rtl?'العودة إلى لوحة التحكم':'Back to dashboard' ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg>
                    <span><?= $rtl?'لوحة التحكم':'Dashboard' ?></span>
                </a>
            <?php endif; ?>
            <button class="btn theme-toggle" type="button" data-theme-toggle data-dark-label="<?= $rtl?'تفعيل الوضع الليلي':'Enable dark mode' ?>" data-light-label="<?= $rtl?'تفعيل الوضع النهاري':'Enable light mode' ?>" aria-label="<?= $rtl?'تفعيل الوضع الليلي':'Enable dark mode' ?>"><svg class="theme-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg><svg class="theme-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.2 15.3A8.4 8.4 0 0 1 8.7 3.8 8.5 8.5 0 1 0 20.2 15.3Z"/></svg></button>
            <a class="language-compact" href="?<?= http_build_query(array_merge($_GET, ['lang' => $rtl ? 'en' : 'ar'])) ?>" aria-label="<?= $rtl?'Switch to English':'التبديل إلى العربية' ?>"><?= $rtl ? 'EN' : 'AR' ?></a>
            <?php if (!empty($_SESSION['customer_user_id'])): ?>
                <div class="dropdown account-menu">
                    <button class="account-menu-button dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= $rtl?'فتح قائمة الحساب':'Open account menu' ?>" title="<?=e($customerName)?>">
                        <svg class="account-profile-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
                        <span class="account-status-dot" aria-hidden="true"></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end account-dropdown">
                        <li class="account-dropdown-head"><span class="account-menu-avatar"><?= e($customerInitial) ?></span><span><strong><?= e($customerName) ?></strong><small><?= $rtl?'حساب عميل':'Customer account' ?></small></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="/car_rental_system/customer/dashboard.php"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg><span><?= $rtl?'نظرة عامة':'Overview' ?></span></a></li>
                        <li><a class="dropdown-item" href="/car_rental_system/customer/bookings.php"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg><span><?= $rtl?'حجوزاتي':'My bookings' ?></span></a></li>
                        <li><a class="dropdown-item" href="/car_rental_system/customer/profile.php"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span><?= $rtl?'الملف الشخصي':'Profile' ?></span></a></li>
                        <li><a class="dropdown-item" href="/car_rental_system/customer/documents.php"><svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></svg><span><?= $rtl?'الوثائق':'Documents' ?></span></a></li>
                        <li><a class="dropdown-item" href="/car_rental_system/customer/reviews.php"><svg viewBox="0 0 24 24"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/></svg><span><?= $rtl?'تقييماتي':'My reviews' ?></span></a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item account-logout-item" href="/car_rental_system/customer/logout.php"><svg viewBox="0 0 24 24"><path d="M10 17l5-5-5-5M15 12H3M14 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5"/></svg><span><?= $rtl?'تسجيل الخروج':'Logout' ?></span></a></li>
                    </ul>
                </div>
            <?php elseif (empty($_SESSION['admin_user_id'])): ?>
                <a class="nav-login-link" href="/car_rental_system/login.php"><?= e(t('login')) ?></a>
                <a class="btn btn-primary btn-sm nav-register-button" href="/car_rental_system/register.php"><?= e(t('register')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</div></nav><main>
