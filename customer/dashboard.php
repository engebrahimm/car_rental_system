<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/middleware/customer_auth.php';
require_once dirname(__DIR__).'/app/helpers/i18n.php';
require_once dirname(__DIR__).'/config/database.php';
$uid=(int)$_SESSION['customer_user_id'];
$s=$pdo->prepare('SELECT first_name,last_name,email FROM users WHERE id=?');$s->execute([$uid]);$user=$s->fetch();
$count=$pdo->prepare('SELECT COUNT(*) FROM bookings b JOIN customer_profiles cp ON cp.id=b.customer_id WHERE cp.user_id=?');$count->execute([$uid]);$bookings=(int)$count->fetchColumn();
$unread=$pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL');$unread->execute([$uid]);$unread=(int)$unread->fetchColumn();
$rtl=$lang==='ar';$siteTitle=$rtl?'حسابي':'My account';
$initials=mb_substr((string)$user['first_name'],0,1).mb_substr((string)$user['last_name'],0,1);
$cards=[
 ['📅',$rtl?'حجوزاتي':'My bookings',$rtl?'تابع الرحلات الحالية والسابقة':'Track current and previous trips','bookings.php'],
 ['🔔',$rtl?'الإشعارات':'Notifications',$rtl?'آخر التحديثات والتنبيهات':'Latest updates and alerts','notifications.php'],
 ['👤',$rtl?'الملف الشخصي':'My profile',$rtl?'حدّث بياناتك الأساسية':'Update your personal details','profile.php'],
 ['🪪',$rtl?'الوثائق':'Documents',$rtl?'الهوية ورخصة القيادة':'ID and driving license','documents.php'],
 ['⭐',$rtl?'التقييمات':'Reviews',$rtl?'شارك رأيك في تجربتك':'Share your experience','reviews.php'],
 ['🚙',$rtl?'استكشف السيارات':'Explore cars',$rtl?'اختر سيارتك لمسارك القادم':'Choose your next ride','/car_rental_system/cars.php']
];
require dirname(__DIR__).'/includes/site_header.php';
?>
<section class="account-page"><div class="container">
    <header class="account-hero"><div class="account-person"><div class="account-avatar"><?=e($initials)?></div><div><div class="small text-white-50 mb-1"><?=$rtl?'أهلًا بك في مساركم':'Welcome to MASARCOM'?></div><h1><?=e(($rtl?'مرحبًا، ':'Hello, ').$user['first_name'])?></h1><div class="account-email"><?=e($user['email'])?></div></div></div><a class="btn btn-outline-light" href="logout.php"><?=$rtl?'تسجيل الخروج':'Logout'?></a></header>
    <div class="account-stats"><div class="account-stat"><strong><?=$bookings?></strong><div><div class="fw-bold"><?=$rtl?'إجمالي الحجوزات':'Total bookings'?></div><span><?=$rtl?'رحلاتك المسجلة':'Your registered trips'?></span></div></div><div class="account-stat"><strong><?=$unread?></strong><div><div class="fw-bold"><?=$rtl?'إشعارات جديدة':'New notifications'?></div><span><?=$rtl?'تحديثات تحتاج انتباهك':'Updates needing attention'?></span></div></div></div>
    <div class="d-flex justify-content-between align-items-end mb-3"><div><span class="page-eyebrow"><?=$rtl?'مساحتك الخاصة':'Your space'?></span><h2 class="h4 fw-bold mt-2 mb-0"><?=$rtl?'إدارة الحساب':'Account management'?></h2></div><a class="btn btn-primary btn-sm" href="/car_rental_system/cars.php"><?=$rtl?'احجز الآن':'Book now'?></a></div>
    <div class="row g-3"><?php foreach($cards as $card):?><div class="col-sm-6 col-xl-4"><article class="account-action-card"><div class="account-action-icon"><?=$card[0]?></div><h2 class="h5 fw-bold"><?=e($card[1])?></h2><p class="text-secondary mb-3"><?=e($card[2])?></p><a class="account-action-link" href="<?=e($card[3])?>"><?=$rtl?'فتح':'Open'?></a></article></div><?php endforeach;?></div>
</div></section>
<?php require dirname(__DIR__).'/includes/site_footer.php'; ?>
