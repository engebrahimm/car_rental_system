<?php
declare(strict_types=1);
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));
$pageTitle=$pageTitle??'لوحة التحكم';
$adminBase='/car_rental_system/admin';
$currentFile=basename($_SERVER['SCRIPT_NAME']??'index.php');
$currentSection=basename(dirname($_SERVER['SCRIPT_NAME']??''));
$backUrl=null;
if($currentSection!=='admin'&&$currentFile!=='index.php'){
    $backUrl=$adminBase.'/'.$currentSection.'/index.php';
}
if($currentSection==='cars'&&$currentFile==='images.php'&&!empty($_GET['car_id'])){
    $backUrl=$adminBase.'/cars/view.php?id='.(int)$_GET['car_id'];
}
if($currentSection==='inspections'&&$currentFile==='create.php'&&!empty($_GET['booking_id'])){
    $backUrl=$adminBase.'/bookings/view.php?id='.(int)$_GET['booking_id'];
}
$adminName=(string)($_SESSION['admin_name']??'المدير');
$adminInitial=function_exists('mb_substr')?mb_substr($adminName,0,1,'UTF-8'):substr($adminName,0,1);
if(!function_exists('h')){function h(string $value):string{return htmlspecialchars($value,ENT_QUOTES,'UTF-8');}}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?=h($pageTitle)?> | مساركم</title>
<?php require dirname(__DIR__, 2) . '/includes/favicon.php'; ?>
<script>document.documentElement.dataset.adminTheme=localStorage.getItem('masarcom-admin-theme')||'light';</script>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
<link href="/car_rental_system/public/assets/css/admin.css" rel="stylesheet">
<link href="/car_rental_system/public/assets/css/admin-saas.css?v=15" rel="stylesheet">
<link href="/car_rental_system/public/assets/css/admin-payments.css?v=1" rel="stylesheet">
<link href="/car_rental_system/public/assets/css/admin-responsive.css?v=2" rel="stylesheet">
</head>
<body class="admin-section-<?=h($currentSection)?> admin-page-<?=h(pathinfo($currentFile,PATHINFO_FILENAME))?>">
<div class="admin-shell">
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<?php require __DIR__.'/sidebar.php';?>
<div class="main">
<header class="topbar">
    <div class="topbar-context">
        <button class="topbar-icon-button mobile-menu" id="menuButton" type="button" aria-label="فتح القائمة">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <?php if($backUrl):?>
        <a class="topbar-back" href="<?=h($backUrl)?>" aria-label="الرجوع">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg><span>رجوع</span>
        </a>
        <?php endif;?>
        <div class="topbar-title">
            <span>مساحة الإدارة</span>
            <h1><?=h($pageTitle)?></h1>
        </div>
    </div>
    <div class="topbar-user">
        <button class="topbar-icon-button admin-theme-toggle" id="adminThemeToggle" type="button" aria-label="تفعيل الوضع الليلي" title="تبديل المظهر">
            <svg class="admin-theme-sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            <svg class="admin-theme-moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.2 15.3A8.4 8.4 0 0 1 8.7 3.8 8.5 8.5 0 1 0 20.2 15.3Z"/></svg>
        </button>
        <div class="admin-profile">
            <span class="admin-avatar"><?=h($adminInitial)?></span>
            <span class="admin-profile-copy"><strong><?=h($adminName)?></strong><small>حساب إداري</small></span>
        </div>
        <span class="topbar-divider" aria-hidden="true"></span>
        <a class="logout-button" href="<?=h($adminBase)?>/logout.php" aria-label="تسجيل الخروج">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M14 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5"/></svg><span>تسجيل الخروج</span>
        </a>
    </div>
</header>
<main class="content">
