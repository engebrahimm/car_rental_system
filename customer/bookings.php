<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/middleware/customer_auth.php';
require_once dirname(__DIR__) . '/app/helpers/i18n.php';
require_once dirname(__DIR__) . '/config/database.php';
$rtl = $lang === 'ar';
$stmt = $pdo->prepare("SELECT b.id,b.booking_number,b.pickup_at,b.return_at,b.rental_days,b.total_amount,b.currency_code,b.status,r.id review_id,
 (SELECT p.status FROM payments p WHERE p.booking_id=b.id AND p.payment_type='rental' ORDER BY p.id DESC LIMIT 1) payment_status,
 cb.name_ar brand_ar,cb.name_en brand_en,cm.name_ar model_ar,cm.name_en model_en,
 (SELECT image_path FROM car_images ci WHERE ci.car_id=b.car_id ORDER BY ci.is_primary DESC,ci.sort_order,ci.id LIMIT 1) image_path
 FROM bookings b JOIN customer_profiles cp ON cp.id=b.customer_id JOIN cars c ON c.id=b.car_id
 JOIN car_models cm ON cm.id=c.model_id JOIN car_brands cb ON cb.id=cm.brand_id LEFT JOIN reviews r ON r.booking_id=b.id
 WHERE cp.user_id=? ORDER BY b.id DESC");
$stmt->execute([$_SESSION['customer_user_id']]);
$bookings = $stmt->fetchAll();
$statusNames = [
 'pending'=>['قيد المراجعة','Pending'],'under_review'=>['تحت المراجعة','Under review'],'confirmed'=>['مؤكد','Confirmed'],
 'rejected'=>['مرفوض','Rejected'],'cancelled'=>['ملغي','Cancelled'],'ready_for_pickup'=>['جاهز للاستلام','Ready for pickup'],
 'active'=>['نشط','Active'],'completed'=>['مكتمل','Completed'],'no_show'=>['لم يحضر','No show'],'overdue'=>['متأخر','Overdue']
];
$siteTitle = $rtl ? 'حجوزاتي' : 'My bookings';
require dirname(__DIR__) . '/includes/site_header.php';
?>
<section class="bookings-page"><div class="container">
    <header class="bookings-head"><div><a href="dashboard.php" class="page-eyebrow text-decoration-none"><?= $rtl?'لوحة حسابي':'My dashboard' ?></a><h1 class="section-title"><?= $rtl?'حجوزاتي':'My bookings' ?></h1><p class="text-secondary mb-0"><?= $rtl?'كل رحلاتك وتفاصيلها في مكان واحد.':'All your journeys and details in one place.' ?></p></div><a class="btn btn-primary" href="../cars.php"><?= $rtl?'حجز سيارة جديدة':'Book another car' ?></a></header>
    <?php if (!$bookings): ?><div class="details-card empty-state text-center"><div class="display-4 mb-3">🛣️</div><h2 class="h4 fw-bold"><?= $rtl?'لا توجد حجوزات حتى الآن':'No bookings yet' ?></h2><p class="text-secondary"><?= $rtl?'اختر سيارتك الأولى وابدأ مسارك معنا.':'Choose your first car and start your journey.' ?></p><a class="btn btn-primary mt-2" href="../cars.php"><?= $rtl?'تصفح السيارات':'Browse cars' ?></a></div><?php endif; ?>
    <div class="row booking-grid"><?php foreach ($bookings as $booking): $name=$rtl?$booking['brand_ar'].' '.$booking['model_ar']:$booking['brand_en'].' '.$booking['model_en']; $status=$statusNames[$booking['status']]??[$booking['status'],$booking['status']]; $canPay=in_array($booking['status'],['pending','under_review','confirmed','ready_for_pickup'],true); ?><div class="col-md-6 col-xl-4"><article class="booking-tile"><div class="booking-tile-media"><?php if($booking['image_path']):?><img src="/car_rental_system/<?=e($booking['image_path'])?>" alt="<?=e($name)?>"><?php else:?><div class="booking-list-placeholder h-100">🚗</div><?php endif;?><span class="booking-status status-<?=e($booking['status'])?>"><?=e($rtl?$status[0]:$status[1])?></span></div><div class="booking-tile-body"><div class="booking-number"><?=e($booking['booking_number'])?></div><h2 class="h5 fw-bold"><?=e($name)?></h2><?php if($canPay):?><div class="booking-payment-state state-<?=e($booking['payment_status']?:'unpaid')?>"><?php if($booking['payment_status']==='paid'):?><?=$rtl?'الدفع معتمد':'Payment approved'?><?php elseif($booking['payment_status']==='pending'):?><?=$rtl?'الدفع قيد المراجعة':'Payment under review'?><?php elseif($booking['payment_status']==='failed'):?><?=$rtl?'السند مرفوض — أعد الإرسال':'Receipt rejected — resubmit'?><?php else:?><?=$rtl?'بانتظار الدفع':'Awaiting payment'?><?php endif;?></div><?php endif;?><div class="booking-dates"><div class="booking-date"><span><?=$rtl?'الاستلام':'Pickup'?></span><strong><?=date('Y-m-d H:i',strtotime($booking['pickup_at']))?></strong></div><div class="booking-date"><span><?=$rtl?'الإعادة':'Return'?></span><strong><?=date('Y-m-d H:i',strtotime($booking['return_at']))?></strong></div></div><div class="booking-tile-footer"><div class="price"><?=number_format((float)$booking['total_amount'],2)?> <small><?=e($booking['currency_code'])?></small></div><div class="d-flex gap-2"><?php if($booking['status']==='completed'&&!$booking['review_id']):?><a class="btn btn-primary btn-sm" href="review-create.php?booking_id=<?=(int)$booking['id']?>"><?=$rtl?'قيّم السيارة':'Review'?></a><?php endif;?><?php if($canPay):?><a class="btn btn-primary btn-sm" href="payment.php?booking_id=<?=(int)$booking['id']?>"><?=$booking['payment_status']==='paid'?($rtl?'الدفع':'Payment'):($rtl?'ادفع الآن':'Pay now')?></a><?php endif;?><a class="btn btn-outline-primary btn-sm" href="booking-view.php?id=<?=(int)$booking['id']?>"><?= $rtl?'التفاصيل':'Details' ?></a></div></div></div></article></div><?php endforeach;?></div>
</div></section>
<?php require dirname(__DIR__) . '/includes/site_end.php'; ?>
