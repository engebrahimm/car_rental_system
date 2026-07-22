<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/middleware/customer_auth.php';
require_once dirname(__DIR__).'/app/helpers/i18n.php';
require_once dirname(__DIR__).'/config/database.php';
$rtl=$lang==='ar';
$stmt=$pdo->prepare("SELECT b.id,b.booking_number,b.actual_return_at,cb.name_ar brand_ar,cb.name_en brand_en,cm.name_ar model_ar,cm.name_en model_en,r.id review_id,r.rating,r.status review_status
 FROM bookings b JOIN customer_profiles cp ON cp.id=b.customer_id JOIN cars c ON c.id=b.car_id
 JOIN car_models cm ON cm.id=c.model_id JOIN car_brands cb ON cb.id=cm.brand_id
 LEFT JOIN reviews r ON r.booking_id=b.id WHERE cp.user_id=? AND b.status='completed' ORDER BY b.id DESC");
$stmt->execute([$_SESSION['customer_user_id']]);
$items=$stmt->fetchAll();
$pendingCount=count(array_filter($items,static fn(array $item):bool=>empty($item['review_id'])));
$siteTitle=$rtl?'تقييماتي':'My reviews';
$hideSiteFooter=true;
require dirname(__DIR__).'/includes/site_header.php';
?>
<section class="customer-reviews-page"><div class="container customer-page-shell">
 <div class="customer-page-toolbar"><div class="customer-page-title"><span><?=$rtl?'آراؤك':'YOUR REVIEWS'?></span><h1><?=$rtl?'تقييم السيارات':'Car reviews'?></h1><p><?=$rtl?'يظهر زر التقييم تلقائيًا بعد اكتمال الرحلة وإعادة السيارة.':'The review button appears after a trip is completed.'?></p></div><a class="customer-page-back" href="dashboard.php">← <?=$rtl?'العودة للحساب':'Back to account'?></a></div>
 <?php if(isset($_GET['created'])):?><div class="alert alert-success py-2 small"><?=$rtl?'شكرًا لك، تم إرسال تقييمك للمراجعة.':'Thank you. Your review was submitted.'?></div><?php endif;?>
 <div class="reviews-panel"><div class="reviews-help"><div><strong><?=$pendingCount?($rtl?'لديك سيارات جاهزة للتقييم':'Cars are ready for review'):($rtl?'كيف أقيّم سيارة؟':'How do I review a car?')?></strong><p><?=$pendingCount?($rtl?'اختر «قيّم السيارة» بجانب أي رحلة مكتملة.':'Choose Review car next to a completed trip.'):($rtl?'بعد أن يغيّر الفريق حالة الحجز إلى «مكتمل» سيظهر هنا زر تقييم السيارة.':'Once staff marks a booking Completed, its review button appears here.')?></p></div><?php if($pendingCount):?><span class="document-status pending"><?=$pendingCount?> <?=$rtl?'بانتظار التقييم':'pending'?></span><?php endif;?></div>
 <div class="review-list"><?php foreach($items as $item):$name=$rtl?$item['brand_ar'].' '.$item['model_ar']:$item['brand_en'].' '.$item['model_en'];?><article class="review-card"><div><small><?=e($item['booking_number'])?></small><h2><?=e($name)?></h2><?php if($item['review_id']):?><div class="review-stars"><?=str_repeat('★',(int)$item['rating']).str_repeat('☆',5-(int)$item['rating'])?></div><span class="document-status <?=$item['review_status']==='published'?'verified':'pending'?>"><?=$rtl?($item['review_status']==='published'?'منشور':'قيد المراجعة'):ucfirst($item['review_status'])?></span><?php else:?><p class="mb-0 text-secondary small"><?=$rtl?'رحلة مكتملة وجاهزة لرأيك':'Completed and ready for your feedback'?></p><?php endif;?></div><?php if(!$item['review_id']):?><a class="btn btn-primary btn-sm" href="review-create.php?booking_id=<?=(int)$item['id']?>"><?=$rtl?'قيّم السيارة':'Review car'?></a><?php endif;?></article><?php endforeach;?><?php if(!$items):?><div class="reviews-empty" style="grid-column:1/-1"><strong class="d-block mb-2"><?=$rtl?'لا توجد رحلة مكتملة بعد':'No completed trip yet'?></strong><?=$rtl?'بعد إعادة السيارة واكتمال الحجز ستجد السيارة هنا ويمكنك تقييمها بسهولة.':'After returning a car and completing the booking, it will appear here.'?><br><a class="btn btn-outline-primary btn-sm mt-3" href="bookings.php"><?=$rtl?'عرض حجوزاتي':'View bookings'?></a></div><?php endif;?></div></div>
</div></section>
<?php require dirname(__DIR__).'/includes/site_footer.php'; ?>
