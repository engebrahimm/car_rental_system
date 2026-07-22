<?php
declare(strict_types=1);
require_once __DIR__.'/config/database.php';
require_once __DIR__.'/app/helpers/i18n.php';

$rtl=$lang==='ar';
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
$stmt=$pdo->prepare("SELECT c.*,cb.name_ar brand_ar,cb.name_en brand_en,cm.name_ar model_ar,cm.name_en model_en,cc.name_ar category_ar,cc.name_en category_en,b.name_ar branch_ar,b.name_en branch_en FROM cars c JOIN car_models cm ON cm.id=c.model_id JOIN car_brands cb ON cb.id=cm.brand_id JOIN car_categories cc ON cc.id=c.category_id JOIN branches b ON b.id=c.branch_id WHERE c.id=? AND c.status='available'");
$stmt->execute([$id]);$car=$stmt->fetch();
if(!$car){http_response_code(404);exit($rtl?'السيارة غير متاحة حاليًا.':'This car is currently unavailable.');}
$stmt=$pdo->prepare('SELECT * FROM car_images WHERE car_id=? ORDER BY is_primary DESC,sort_order,id');$stmt->execute([$id]);$images=$stmt->fetchAll();
$stmt=$pdo->prepare('SELECT f.name_ar,f.name_en FROM features f JOIN car_features cf ON cf.feature_id=f.id WHERE cf.car_id=? ORDER BY f.name_ar');$stmt->execute([$id]);$features=$stmt->fetchAll();
$name=$rtl?$car['brand_ar'].' '.$car['model_ar']:$car['brand_en'].' '.$car['model_en'];

if(($_GET['quick']??'')==='1'){
    header('Content-Type: text/html; charset=UTF-8');
    $bookingUrl=empty($_SESSION['customer_user_id'])?'register.php?next='.urlencode('booking.php?id='.(int)$car['id']):'booking.php?id='.(int)$car['id'];
    $specs=[[$rtl?'السنة':'Year',$car['year']],[$rtl?'المقاعد':'Seats',$car['seats_count'].' '.($rtl?'مقاعد':'seats')],[$rtl?'ناقل الحركة':'Transmission',$car['transmission']==='automatic'?($rtl?'أوتوماتيك':'Automatic'):($rtl?'عادي':'Manual')],[$rtl?'الوقود':'Fuel',ucfirst((string)$car['fuel_type'])],[$rtl?'اللون':'Color',$rtl?$car['color_ar']:$car['color_en']],[$rtl?'الفرع':'Branch',$rtl?$car['branch_ar']:$car['branch_en']]];
    $imageUrls=array_map(static fn(array $image):string=>'/car_rental_system/'.$image['image_path'],$images);
    ?>
    <div class="car-quick-view" data-quick-title="<?=e($name)?>">
        <div class="car-quick-media">
            <?php if($images):?><img class="car-quick-main-image" data-quick-main-image data-quick-images="<?=e(json_encode($imageUrls,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE))?>" src="<?=e($imageUrls[0])?>" alt="<?=e($name)?>"><?php else:?><div class="car-quick-placeholder">🚗</div><?php endif;?>
            <div class="car-quick-media-shade"></div>
            <div class="car-quick-badges"><span><?=e($rtl?$car['category_ar']:$car['category_en'])?></span><span class="is-available"><?=$rtl?'متاحة للحجز':'Available'?></span></div>
            <?php if(count($images)>1):?><div class="car-quick-image-progress" aria-hidden="true"><?php foreach($images as $index=>$image):?><span class="<?=$index===0?'active':''?>"></span><?php endforeach;?></div><?php endif;?>
        </div>
        <div class="car-quick-content">
            <div class="car-quick-title-row"><div><span class="car-quick-eyebrow"><?=$rtl?'تفاصيل السيارة':'CAR DETAILS'?></span><h2><?=e($name)?></h2></div><div class="car-quick-price"><strong><?=number_format((float)$car['daily_price'],2)?></strong><span><?=$rtl?'دولار / يوم':'USD / day'?></span></div></div>
            <div class="car-quick-specs"><?php foreach($specs as $spec):?><div class="car-quick-spec"><span><?=e((string)$spec[0])?></span><strong><?=e((string)$spec[1])?></strong></div><?php endforeach;?></div>
            <?php if($features):?><div class="car-quick-features"><span class="car-quick-section-label"><?=$rtl?'المميزات':'Features'?></span><div><?php foreach($features as $feature):?><span>✓ <?=e($rtl?$feature['name_ar']:$feature['name_en'])?></span><?php endforeach;?></div></div><?php endif;?>
            <div class="car-quick-actions"><a class="btn btn-primary car-quick-book" href="<?=e($bookingUrl)?>"><?=$rtl?'احجز هذه السيارة':'Book this car'?></a></div>
            <?php if(empty($_SESSION['customer_user_id'])):?><p class="car-quick-note"><?=$rtl?'سيُطلب منك إنشاء حساب عند بدء الحجز.':'You will be asked to create an account when booking.'?></p><?php endif;?>
        </div>
    </div>
    <?php exit;
}

$siteTitle=$name;require __DIR__.'/includes/site_header.php';
?>
<section class="py-5"><div class="container"><a href="cars.php" class="text-decoration-none">→ <?=$rtl?'العودة للسيارات':'Back to cars'?></a><div class="row g-4 mt-1"><div class="col-lg-7"><?php if($images):?><img id="mainCarImage" class="details-gallery-main" src="/car_rental_system/<?=e($images[0]['image_path'])?>" alt="<?=e($name)?>"><div class="d-flex gap-2 mt-3 overflow-auto"><?php foreach($images as $image):?><img class="thumb" src="/car_rental_system/<?=e($image['image_path'])?>" onclick="document.getElementById('mainCarImage').src=this.src" alt=""><?php endforeach;?></div><?php else:?><div class="details-gallery-main d-grid place-items-center" style="place-items:center;font-size:110px">🚗</div><?php endif;?></div><div class="col-lg-5"><div class="details-card"><div class="text-primary fw-bold mb-2"><?=e($rtl?$car['category_ar']:$car['category_en'])?></div><h1 class="h2 fw-bold"><?=e($name)?></h1><div class="price my-3"><?=number_format((float)$car['daily_price'],2)?> <small><?=$rtl?' / يوم':' / day'?></small></div><div class="row g-2 mb-4"><?php foreach([[$rtl?'السنة':'Year',$car['year']],[$rtl?'المقاعد':'Seats',$car['seats_count']],[$rtl?'ناقل الحركة':'Transmission',$car['transmission']],[$rtl?'الوقود':'Fuel',$car['fuel_type']],[$rtl?'اللون':'Color',$rtl?$car['color_ar']:$car['color_en']],[$rtl?'الفرع':'Branch',$rtl?$car['branch_ar']:$car['branch_en']]] as $item):?><div class="col-6"><div class="meta-chip h-100"><div class="small text-secondary"><?=e($item[0])?></div><strong><?=e((string)$item[1])?></strong></div></div><?php endforeach;?></div><a class="btn btn-primary btn-lg w-100" href="<?=empty($_SESSION['customer_user_id'])?'register.php?next='.urlencode('booking.php?id='.(int)$car['id']):'booking.php?id='.(int)$car['id']?>"><?=$rtl?'احجز الآن':'Book now'?></a><?php if(empty($_SESSION['customer_user_id'])):?><div class="small text-secondary text-center mt-3"><?=$rtl?'التصفح متاح للجميع، ويلزم إنشاء حساب عند الحجز فقط.':'Browse freely. An account is only required when booking.'?></div><?php endif;?></div></div></div><?php if($features):?><div class="details-card mt-4"><h2 class="h4 fw-bold mb-3"><?=$rtl?'مميزات السيارة':'Car features'?></h2><div class="row g-3"><?php foreach($features as $feature):?><div class="col-sm-6 col-md-4"><div class="meta-chip">✓ <?=e($rtl?$feature['name_ar']:$feature['name_en'])?></div></div><?php endforeach;?></div></div><?php endif;?></div></section>
<?php require __DIR__.'/includes/site_footer.php';?>
