<?php
require_once dirname(__DIR__).'/app/helpers/i18n.php';
require_once dirname(__DIR__).'/app/helpers/settings.php';
$siteSettings=isset($pdo)?app_settings($pdo):[];
if(($siteSettings['maintenance_mode']??'0')==='1'&&empty($_SESSION['admin_user_id'])){http_response_code(503);header('Retry-After: 3600');exit($lang==='ar'?'الموقع تحت الصيانة، نعود قريبًا.':'Site under maintenance. We will be back shortly.');}
if(empty($_SESSION['public_csrf']))$_SESSION['public_csrf']=bin2hex(random_bytes(32));
$pageTitle=$pageTitle??t('site');$dir=$lang==='ar'?'rtl':'ltr';
$compactCustomerName=trim((string)($_SESSION['customer_name']??($lang==='ar'?'حسابي':'Account')));
$compactCustomerFirst=preg_split('/\s+/u',$compactCustomerName)[0]?:($lang==='ar'?'حسابي':'Account');
$compactCustomerInitial=function_exists('mb_substr')?mb_substr($compactCustomerFirst,0,1,'UTF-8'):substr($compactCustomerFirst,0,1);
?>
<!doctype html>
<html lang="<?=e($lang)?>" dir="<?=e($dir)?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?=e($pageTitle)?> | <?=e(t('site'))?></title>
    <?php require dirname(__DIR__) . '/includes/favicon.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap<?= $lang==='ar'?'.rtl':'' ?>.min.css" rel="stylesheet">
    <link href="/car_rental_system/public/assets/css/site.css?v=3" rel="stylesheet">
    <script>document.documentElement.dataset.theme=localStorage.getItem('masarcom-theme')||'light';</script>
    <link href="/car_rental_system/public/assets/css/booking.css?v=6" rel="stylesheet">
    <link href="/car_rental_system/public/assets/css/theme-pages.css?v=2" rel="stylesheet">
    <link href="/car_rental_system/public/assets/css/account-menu.css?v=2" rel="stylesheet">
    <link href="/car_rental_system/public/assets/css/customer.css?v=2" rel="stylesheet">
    <link href="/car_rental_system/public/assets/css/car-ratings.css?v=1" rel="stylesheet">
    <script defer src="/car_rental_system/public/assets/js/theme.js"></script>
    <script defer src="/car_rental_system/public/assets/js/car-ratings.js?v=3"></script>
</head>
<body>
<nav class="site-nav compact-account-nav navbar">
    <div class="container d-flex justify-content-between align-items-center">
        <a class="masar-brand" href="/car_rental_system/index.php"><img src="/car_rental_system/public/assets/images/logo.png" alt="مساركم"><span><strong><?=$lang==='ar'?'مساركم':'MASARCOM'?></strong><small><?=$lang==='ar'?'MASARCOM':'مساركم'?></small></span></a>
        <div class="nav-utilities d-flex align-items-center gap-2">
            <a class="nav-home-icon" href="/car_rental_system/index.php" aria-label="<?=e(t('home'))?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 11 9-8 9 8v9H6v-9"/><path d="M9 20v-6h6v6"/></svg></a>
            <?php if(!empty($_SESSION['admin_user_id'])):?>
                <a class="admin-return-link" href="/car_rental_system/admin/index.php" aria-label="<?=$lang==='ar'?'العودة إلى لوحة التحكم':'Back to dashboard'?>"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg><span><?=$lang==='ar'?'لوحة التحكم':'Dashboard'?></span></a>
            <?php endif;?>
            <button class="btn theme-toggle" type="button" data-theme-toggle data-dark-label="<?=$lang==='ar'?'تفعيل الوضع الليلي':'Enable dark mode'?>" data-light-label="<?=$lang==='ar'?'تفعيل الوضع النهاري':'Enable light mode'?>" aria-label="<?=$lang==='ar'?'تفعيل الوضع الليلي':'Enable dark mode'?>"><svg class="theme-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg><svg class="theme-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.2 15.3A8.4 8.4 0 0 1 8.7 3.8 8.5 8.5 0 1 0 20.2 15.3Z"/></svg></button>
            <a class="language-compact" href="?lang=<?=$lang==='ar'?'en':'ar'?>" aria-label="<?=$lang==='ar'?'Switch to English':'التبديل إلى العربية'?>"><?=$lang==='ar'?'EN':'AR'?></a>
            <?php if(!empty($_SESSION['customer_user_id'])):?>
                <a class="account-menu-button account-menu-direct text-decoration-none" href="/car_rental_system/customer/dashboard.php"><span class="account-menu-avatar"><?=e($compactCustomerInitial)?></span><span class="account-menu-copy"><small><?=$lang==='ar'?'مرحبًا':'Welcome'?></small><strong><?=e($compactCustomerFirst)?></strong></span></a>
            <?php elseif(empty($_SESSION['admin_user_id'])):?>
                <a class="nav-login-link" href="/car_rental_system/login.php"><?=e(t('login'))?></a>
            <?php endif;?>
        </div>
    </div>
</nav>
<main class="container py-4 py-md-5">
