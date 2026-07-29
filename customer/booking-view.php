<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/middleware/customer_auth.php';
require_once dirname(__DIR__).'/app/helpers/i18n.php';
require_once dirname(__DIR__).'/config/database.php';

$rtl=$lang==='ar';$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
$stmt=$pdo->prepare("SELECT b.*,cb.name_ar brand_ar,cb.name_en brand_en,cm.name_ar model_ar,cm.name_en model_en,
 pb.name_ar pickup_ar,pb.name_en pickup_en,rb.name_ar return_ar,rb.name_en return_en,
 u.first_name,u.last_name,u.email user_email,u.phone user_phone,
 (SELECT id FROM reviews r WHERE r.booking_id=b.id LIMIT 1) review_id,
 (SELECT p.id FROM payments p WHERE p.booking_id=b.id AND p.payment_type='rental' ORDER BY p.id DESC LIMIT 1) payment_id,
 (SELECT p.status FROM payments p WHERE p.booking_id=b.id AND p.payment_type='rental' ORDER BY p.id DESC LIMIT 1) payment_status,
 (SELECT p.notes FROM payments p WHERE p.booking_id=b.id AND p.payment_type='rental' ORDER BY p.id DESC LIMIT 1) payment_notes,
 (SELECT image_path FROM car_images ci WHERE ci.car_id=c.id ORDER BY ci.is_primary DESC,ci.sort_order,ci.id LIMIT 1) image_path
 FROM bookings b JOIN customer_profiles cp ON cp.id=b.customer_id JOIN users u ON u.id=cp.user_id JOIN cars c ON c.id=b.car_id
 JOIN car_models cm ON cm.id=c.model_id JOIN car_brands cb ON cb.id=cm.brand_id
 JOIN branches pb ON pb.id=b.pickup_branch_id JOIN branches rb ON rb.id=b.return_branch_id
 WHERE b.id=? AND cp.user_id=? LIMIT 1");
$stmt->execute([$id,$_SESSION['customer_user_id']]);$booking=$stmt->fetch();
if(!$booking){http_response_code(404);exit($rtl?'الحجز غير موجود.':'Booking not found.');}
$statuses=['pending'=>['قيد المراجعة','Pending'],'under_review'=>['تحت المراجعة','Under review'],'confirmed'=>['مؤكد','Confirmed'],'rejected'=>['مرفوض','Rejected'],'cancelled'=>['ملغي','Cancelled'],'ready_for_pickup'=>['جاهز للاستلام','Ready for pickup'],'active'=>['نشط','Active'],'completed'=>['مكتمل','Completed'],'no_show'=>['لم يحضر','No show'],'overdue'=>['متأخر','Overdue']];
$extraStmt=$pdo->prepare('SELECT be.quantity,be.unit_price,be.total_price,e.name_ar,e.name_en FROM booking_extras be JOIN extras e ON e.id=be.extra_id WHERE be.booking_id=? ORDER BY be.id');$extraStmt->execute([$id]);$bookingExtras=$extraStmt->fetchAll();
$status=$statuses[$booking['status']]??[$booking['status'],$booking['status']];
$name=$rtl?$booking['brand_ar'].' '.$booking['model_ar']:$booking['brand_en'].' '.$booking['model_en'];
$customerName=trim((string)($booking['customer_name']??''))?:trim($booking['first_name'].' '.$booking['last_name']);
$customerEmail=trim((string)($booking['customer_email']??''))?:$booking['user_email'];
$customerPhone=trim((string)($booking['customer_phone']??''))?:$booking['user_phone'];
$siteTitle=$rtl?'تفاصيل الحجز':'Booking details';$hideSiteFooter=true;
require dirname(__DIR__).'/includes/site_header.php';
?>
<section class="booking-view-page"><div class="container"><div class="booking-view-toolbar"><a href="bookings.php" class="booking-view-back"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M11 6l-6 6 6 6"/></svg><span><?=$rtl?'العودة إلى حجوزاتي':'Back to my bookings'?></span></a><span class="booking-view-help"><?=$rtl?'تفاصيل الطلب وحالته الحالية':'Request details and current status'?></span></div>
<article class="booking-view-panel"><header class="booking-view-head"><div><span class="booking-number"><?=e($booking['booking_number'])?></span><h1><?=e($name)?></h1></div><div class="booking-view-head-side"><?php if(isset($_GET['created'])):?><span class="booking-created"><i>✓</i><?=$rtl?'تم إرسال الطلب بنجاح':'Request submitted'?></span><?php endif;?><span class="booking-status status-<?=e($booking['status'])?>"><?=e($rtl?$status[0]:$status[1])?></span></div></header>
    <div class="booking-view-layout"><aside class="booking-view-car"><?php if($booking['image_path']):?><img src="/car_rental_system/<?=e($booking['image_path'])?>" alt="<?=e($name)?>"><?php else:?><div class="booking-view-placeholder">🚗</div><?php endif;?><div class="booking-view-price"><span><?=$rtl?'إجمالي الحجز':'Booking total'?></span><strong><?=number_format((float)$booking['total_amount'],2)?> <small><?=e($booking['currency_code'])?></small></strong></div><div class="booking-view-mini"><span><?=$rtl?'المدة':'Duration'?> <strong><?=(int)$booking['rental_days']?> <?=$rtl?'يوم':'days'?></strong></span><span><?=$rtl?'التأمين المسترد':'Deposit'?> <strong><?=number_format((float)$booking['deposit_amount'],2)?> <?=e($booking['currency_code'])?></strong></span></div></aside>
        <div class="booking-view-details"><div class="booking-journey"><div><span class="journey-dot"></span><small><?=$rtl?'الاستلام':'PICKUP'?></small><strong><?=date('Y-m-d · H:i',strtotime($booking['pickup_at']))?></strong><p><?=e($rtl?$booking['pickup_ar']:$booking['pickup_en'])?></p></div><div class="journey-line"><span></span></div><div><span class="journey-dot is-return"></span><small><?=$rtl?'التسليم':'RETURN'?></small><strong><?=date('Y-m-d · H:i',strtotime($booking['return_at']))?></strong><p><?=e($rtl?$booking['return_ar']:$booking['return_en'])?></p></div></div>
            <div class="booking-view-section"><h2><?=$rtl?'بيانات المستأجر':'Renter details'?></h2><div class="booking-contact"><div><span><?=$rtl?'الاسم':'Name'?></span><strong><?=e($customerName)?></strong></div><div><span><?=$rtl?'الجوال':'Phone'?></span><strong><?=e($customerPhone?:'—')?></strong></div><div><span><?=$rtl?'البريد':'Email'?></span><strong><?=e($customerEmail?:'—')?></strong></div></div></div>
            <div class="booking-view-finance"><div><span><?=$rtl?'السعر الأساسي':'Base'?></span><strong><?=number_format((float)$booking['base_amount'],2)?></strong></div><div><span><?=$rtl?'الإضافات':'Extras'?></span><strong><?=number_format((float)$booking['extras_amount'],2)?></strong></div><div><span><?=$rtl?'الضريبة':'Tax'?></span><strong><?=number_format((float)$booking['tax_amount'],2)?></strong></div><div class="is-total"><span><?=$rtl?'الإجمالي':'Total'?></span><strong><?=number_format((float)$booking['total_amount'],2)?> <?=e($booking['currency_code'])?></strong></div></div>
            <?php if($bookingExtras):?><div class="booking-view-extras"><span><?=$rtl?'الخدمات الإضافية':'Optional extras'?></span><div><?php foreach($bookingExtras as $extra):?><small>✓ <?=e($rtl?$extra['name_ar']:$extra['name_en'])?> × <?=(int)$extra['quantity']?></small><?php endforeach;?></div></div><?php endif;?>
            <?php if($booking['customer_notes']):?><div class="booking-view-note"><span><?=$rtl?'ملاحظتك':'Your note'?></span><p><?=nl2br(e($booking['customer_notes']))?></p></div><?php endif;?>
        </div></div>
    <footer class="booking-view-actions">
        <p>
            <?php if ($booking['payment_status'] === 'paid'): ?>
                <?=$rtl?'تم اعتماد الدفعة وربطها بهذا الحجز.':'The payment was approved and linked to this booking.'?>
            <?php elseif ($booking['payment_status'] === 'pending' || (isset($_GET['payment']) && $_GET['payment'] === 'sent')): ?>
                <?=$rtl?'تم استلام سند التحويل وهو الآن قيد المراجعة.':'The transfer receipt was received and is under review.'?>
            <?php elseif ($booking['payment_status'] === 'failed'): ?>
                <?=$rtl?'تعذر اعتماد السند السابق، يمكنك إرسال سند جديد.':'The previous receipt was rejected; you can submit a new one.'?>
                <?php if ($booking['payment_notes']): ?><small><?=e($booking['payment_notes'])?></small><?php endif; ?>
            <?php elseif ($booking['status'] === 'pending'): ?>
                <?=$rtl?'طلب الحجز قيد المراجعة، ويمكنك الآن إرسال سند الدفع.':'Your booking is under review and you can submit payment now.'?>
            <?php else: ?>
                <?=$rtl?'تابع حالة الحجز والدفع من صفحة حجوزاتي.':'Track booking and payment status from My bookings.'?>
            <?php endif; ?>
        </p>
        <?php if (in_array($booking['status'], ['pending','under_review','confirmed','ready_for_pickup'], true)): ?>
            <a class="btn <?=$booking['payment_status']==='paid'?'btn-outline-success':'btn-primary'?>" href="payment.php?booking_id=<?=(int)$booking['id']?>">
                <?php if ($booking['payment_status'] === 'paid'): ?><?=$rtl?'عرض حالة الدفع':'View payment status'?>
                <?php elseif ($booking['payment_status'] === 'pending'): ?><?=$rtl?'متابعة مراجعة الدفع':'Track payment review'?>
                <?php elseif ($booking['payment_status'] === 'failed'): ?><?=$rtl?'إرسال سند جديد':'Submit a new receipt'?>
                <?php else: ?><?=$rtl?'دفع الحجز':'Pay booking'?><?php endif; ?>
            </a>
        <?php endif; ?>
    </footer>
<?php if($booking['status']==='completed' && empty($booking['review_id'])):?><div class="booking-review-cta"><a class="btn btn-primary" href="review-create.php?booking_id=<?=(int)$booking['id']?>"><?=$rtl?'قيّم السيارة الآن':'Review this car'?></a></div><?php endif;?>
</article></div></section>
<?php require dirname(__DIR__).'/includes/site_footer.php';?>
