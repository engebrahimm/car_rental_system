<?php
declare(strict_types=1);

require_once dirname(__DIR__).'/app/middleware/customer_auth.php';
require_once dirname(__DIR__).'/app/helpers/i18n.php';
require_once dirname(__DIR__).'/config/database.php';

$uid = (int) $_SESSION['customer_user_id'];
$rtl = $lang === 'ar';
$userStmt = $pdo->prepare('SELECT u.first_name,u.last_name,u.email,cp.id customer_id FROM users u JOIN customer_profiles cp ON cp.user_id=u.id WHERE u.id=?');
$userStmt->execute([$uid]);
$user = $userStmt->fetch();

$statsStmt = $pdo->prepare("SELECT
    COUNT(*) bookings_count,
    SUM(b.status IN ('pending','under_review','confirmed','ready_for_pickup','active','overdue')) active_count,
    SUM(b.status='completed' AND r.id IS NULL) reviewable_count
    FROM bookings b
    JOIN customer_profiles cp ON cp.id=b.customer_id
    LEFT JOIN reviews r ON r.booking_id=b.id
    WHERE cp.user_id=?");
$statsStmt->execute([$uid]);
$stats = $statsStmt->fetch() ?: [];

$unreadStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL');
$unreadStmt->execute([$uid]);
$unread = (int) $unreadStmt->fetchColumn();

$documentsStmt = $pdo->prepare("SELECT document_type,verification_status FROM customer_documents
    WHERE customer_id=? AND expires_at>=CURDATE() AND verification_status IN ('pending','verified')
    ORDER BY (verification_status='verified') DESC,id DESC");
$documentsStmt->execute([(int)$user['customer_id']]);
$documentTypes = [];
foreach ($documentsStmt->fetchAll() as $document) $documentTypes[$document['document_type']] = $document['verification_status'];
$documentsReady = (isset($documentTypes['identity']) || isset($documentTypes['passport'])) && isset($documentTypes['driving_license']);

$name = trim((string)$user['first_name'].' '.(string)$user['last_name']);
$initials = mb_substr((string)$user['first_name'],0,1).mb_substr((string)$user['last_name'],0,1);
$siteTitle = $rtl ? 'حسابي' : 'My account';
$hideSiteFooter = true;
$actions = [
    ['bookings.php',$rtl?'حجوزاتي':'My bookings',$rtl?'تابع الطلبات والرحلات':'Track requests and trips','<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>'],
    ['profile.php',$rtl?'بياناتي الشخصية':'Personal details',$rtl?'حدّث بيانات التواصل':'Update contact details','<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>'],
    ['notifications.php',$rtl?'الإشعارات':'Notifications',$rtl?'آخر التحديثات والتنبيهات':'Updates and alerts','<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>'],
    ['reviews.php',$rtl?'تقييم السيارات':'Car reviews',$rtl?'قيّم رحلاتك المكتملة':'Review completed trips','<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/>'],
    ['/car_rental_system/cars.php',$rtl?'حجز سيارة':'Book a car',$rtl?'اختر سيارتك القادمة':'Choose your next car','<path d="m5 11 2-5h10l2 5M3 14h18v4H3z"/><circle cx="6.5" cy="18.5" r="1.5"/><circle cx="17.5" cy="18.5" r="1.5"/>'],
];
require dirname(__DIR__).'/includes/site_header.php';
?>
<section class="customer-hub"><div class="container">
    <header class="customer-hub-head">
        <div class="customer-identity"><span class="customer-identity-avatar"><?=e($initials)?></span><div><span><?=$rtl?'مساحة العميل':'CUSTOMER AREA'?></span><h1><?=e($rtl?'مرحبًا، '.$user['first_name']:'Hello, '.$user['first_name'])?></h1><p><?=e($user['email'])?></p></div></div>
        <a class="customer-logout" href="logout.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M14 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5"/></svg><?=$rtl?'تسجيل الخروج':'Logout'?></a>
    </header>

    <div class="customer-summary-grid">
        <article><span class="summary-icon is-blue"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg></span><div><small><?=$rtl?'إجمالي الحجوزات':'Total bookings'?></small><strong><?=(int)($stats['bookings_count']??0)?></strong><p><?=$rtl?'جميع رحلاتك المسجلة':'All registered trips'?></p></div></article>
        <article><span class="summary-icon is-green"><svg viewBox="0 0 24 24"><path d="M5 12l4 4L19 6"/><circle cx="12" cy="12" r="9"/></svg></span><div><small><?=$rtl?'طلبات جارية':'Current requests'?></small><strong><?=(int)($stats['active_count']??0)?></strong><p><?=$rtl?'قيد المراجعة أو التنفيذ':'Under review or in progress'?></p></div></article>
        <article><span class="summary-icon is-amber"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></span><div><small><?=$rtl?'إشعارات جديدة':'New notifications'?></small><strong><?=$unread?></strong><p><?=$rtl?'تحديثات تحتاج انتباهك':'Updates needing attention'?></p></div></article>
    </div>

    <section class="customer-readiness <?=$documentsReady?'is-ready':'needs-action'?>">
        <div class="readiness-icon"><svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></svg></div>
        <div><span><?=$rtl?'جاهزية الحجز':'Booking readiness'?></span><h2><?=$documentsReady?($rtl?'وثائقك جاهزة للحجز':'Your documents are ready'):($rtl?'أكمل وثائقك عند الحجز القادم':'Complete documents with your next booking')?></h2><p><?=$documentsReady?($rtl?'الهوية ورخصة القيادة مرفوعتان ويمكن استخدامهما في الطلبات الجديدة.':'Your ID and licence can be reused for new requests.'):($rtl?'سنطلب الهوية ورخصة القيادة داخل صفحة الحجز ولن يتم إرسال الطلب بدونهما.':'ID and licence are required inside checkout before submission.')?></p></div>
        <a href="documents.php"><?=$rtl?'عرض الوثائق':'View documents'?></a>
    </section>

    <div class="customer-section-head"><div><span><?=$rtl?'اختصارات':'QUICK ACCESS'?></span><h2><?=$rtl?'ماذا تريد أن تفعل؟':'What would you like to do?'?></h2></div><?php if((int)($stats['reviewable_count']??0)>0):?><a class="review-reminder" href="reviews.php"><?=sprintf($rtl?'لديك %d سيارة بانتظار تقييمك':'%d cars await your review',(int)$stats['reviewable_count'])?></a><?php endif;?></div>
    <div class="customer-action-grid"><?php foreach($actions as $action):?><a href="<?=e($action[0])?>"><span><svg viewBox="0 0 24 24" aria-hidden="true"><?=$action[3]?></svg></span><div><strong><?=e($action[1])?></strong><small><?=e($action[2])?></small></div><i>←</i></a><?php endforeach;?></div>
</div></section>
<?php require dirname(__DIR__).'/includes/site_footer.php'; ?>
