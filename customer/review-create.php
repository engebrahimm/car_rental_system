<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/middleware/customer_auth.php';
require_once dirname(__DIR__).'/app/helpers/i18n.php';
require_once dirname(__DIR__).'/config/database.php';
$rtl=$lang==='ar';
$bookingId=filter_input(INPUT_GET,'booking_id',FILTER_VALIDATE_INT)?:filter_input(INPUT_POST,'booking_id',FILTER_VALIDATE_INT);
$stmt=$pdo->prepare("SELECT b.id,b.booking_number,b.customer_id,b.car_id,cb.name_ar brand_ar,cb.name_en brand_en,cm.name_ar model_ar,cm.name_en model_en FROM bookings b JOIN customer_profiles cp ON cp.id=b.customer_id JOIN cars c ON c.id=b.car_id JOIN car_models cm ON cm.id=c.model_id JOIN car_brands cb ON cb.id=cm.brand_id LEFT JOIN reviews r ON r.booking_id=b.id WHERE b.id=? AND cp.user_id=? AND b.status='completed' AND r.id IS NULL");
$stmt->execute([$bookingId,$_SESSION['customer_user_id']]);
$booking=$stmt->fetch();
if(!$booking){http_response_code(404);exit($rtl?'الحجز غير متاح للتقييم. يمكنك التقييم بعد اكتمال الرحلة فقط.':'Booking is not available for review.');}
$errors=[];
if(empty($_SESSION['review_csrf']))$_SESSION['review_csrf']=bin2hex(random_bytes(32));
$rating=(int)($_POST['rating']??0);$comment=trim($_POST['comment']??'');
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['review_csrf'],$_POST['csrf_token']??''))$errors[]=$rtl?'طلب غير صالح.':'Invalid request.';
 if($rating<1||$rating>5)$errors[]=$rtl?'اختر عدد النجوم من 1 إلى 5.':'Choose 1 to 5 stars.';
 if(mb_strlen($comment)>2000)$errors[]=$rtl?'التعليق طويل جدًا.':'Comment is too long.';
 if(!$errors){$pdo->prepare("INSERT INTO reviews(booking_id,customer_id,car_id,rating,comment,status,created_at,updated_at) VALUES(?,?,?,?,?,'pending',NOW(),NOW())")->execute([$bookingId,$booking['customer_id'],$booking['car_id'],$rating,$comment?:null]);unset($_SESSION['review_csrf']);header('Location:reviews.php?created=1');exit;}
}
$name=$rtl?$booking['brand_ar'].' '.$booking['model_ar']:$booking['brand_en'].' '.$booking['model_en'];
$siteTitle=$rtl?'تقييم السيارة':'Review car';$hideSiteFooter=true;require dirname(__DIR__).'/includes/site_header.php';
?>
<section class="customer-reviews-page"><div class="container" style="max-width:760px"><div class="customer-page-toolbar"><div class="customer-page-title"><span><?=e($booking['booking_number'])?></span><h1><?=$rtl?'شاركنا رأيك في '.e($name):'Review '.e($name)?></h1><p><?=$rtl?'اختر النجوم واكتب ملاحظتك عن تجربة السيارة.':'Choose stars and tell us about the vehicle.'?></p></div><a class="customer-page-back" href="reviews.php">← <?=$rtl?'رجوع':'Back'?></a></div><?php foreach($errors as $error):?><div class="alert alert-danger py-2 small"><?=e($error)?></div><?php endforeach;?><form class="reviews-panel" method="post"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['review_csrf'])?>"><input type="hidden" name="booking_id" value="<?=(int)$bookingId?>"><label class="d-block fw-bold small mb-2"><?=$rtl?'تقييمك':'Your rating'?></label><div class="star-rating" aria-label="<?=$rtl?'اختر التقييم':'Choose rating'?>"><?php for($i=5;$i>=1;$i--):?><input type="radio" id="rating<?=$i?>" name="rating" value="<?=$i?>" <?=$rating===$i?'checked':''?> required><label for="rating<?=$i?>" title="<?=$i?>">★</label><?php endfor;?></div><label class="d-block fw-bold small mt-3 mb-2"><?=$rtl?'تعليقك (اختياري)':'Comment (optional)'?></label><textarea class="form-control" name="comment" rows="4" maxlength="2000" placeholder="<?=$rtl?'ما الذي أعجبك؟ وهل لديك اقتراح؟':'What did you like? Any suggestion?'?>"><?=e($comment)?></textarea><button class="btn btn-primary w-100 mt-3" type="submit"><?=$rtl?'إرسال التقييم':'Submit review'?></button></form></div></section>
<?php require dirname(__DIR__).'/includes/site_footer.php'; ?>
