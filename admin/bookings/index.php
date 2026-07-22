<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/middleware/auth.php';
require_once dirname(__DIR__,2).'/config/database.php';

$search=trim($_GET['search']??'');
$status=$_GET['status']??'';
$dateFrom=$_GET['date_from']??'';
$dateTo=$_GET['date_to']??'';
$validStatuses=['pending','under_review','confirmed','rejected','cancelled','ready_for_pickup','active','completed','no_show','overdue'];
$sql="SELECT b.id,b.booking_number,b.pickup_at,b.return_at,b.total_amount,b.currency_code,b.status,b.created_at,
 u.first_name,u.last_name,u.phone,cb.name_ar brand_ar,cm.name_ar model_ar,c.plate_number,
 (SELECT ci.image_path FROM car_images ci WHERE ci.car_id=c.id ORDER BY ci.is_primary DESC,ci.sort_order,ci.id LIMIT 1) image_path
 FROM bookings b JOIN customer_profiles cp ON cp.id=b.customer_id JOIN users u ON u.id=cp.user_id
 JOIN cars c ON c.id=b.car_id JOIN car_models cm ON cm.id=c.model_id JOIN car_brands cb ON cb.id=cm.brand_id WHERE 1=1";
$params=[];
if($search!==''){$sql.=' AND (b.booking_number LIKE :s1 OR u.first_name LIKE :s2 OR u.last_name LIKE :s3 OR u.phone LIKE :s4 OR c.plate_number LIKE :s5)';$value="%{$search}%";foreach(['s1','s2','s3','s4','s5'] as $key)$params[$key]=$value;}
if(in_array($status,$validStatuses,true)){$sql.=' AND b.status=:status';$params['status']=$status;}
if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$dateFrom)){$sql.=' AND b.pickup_at>=:date_from';$params['date_from']=$dateFrom.' 00:00:00';}
if(preg_match('/^\d{4}-\d{2}-\d{2}$/',$dateTo)){$sql.=' AND b.pickup_at<DATE_ADD(:date_to,INTERVAL 1 DAY)';$params['date_to']=$dateTo.' 00:00:00';}
$sql.=' ORDER BY b.id DESC';$stmt=$pdo->prepare($sql);$stmt->execute($params);$bookings=$stmt->fetchAll();
$labels=['pending'=>'قيد المراجعة','under_review'=>'تحت المراجعة','confirmed'=>'مؤكد','rejected'=>'مرفوض','cancelled'=>'ملغي','ready_for_pickup'=>'جاهز للاستلام','active'=>'نشط','completed'=>'مكتمل','no_show'=>'لم يحضر','overdue'=>'متأخر'];
$colors=['pending'=>'warning','under_review'=>'info','confirmed'=>'success','rejected'=>'danger','cancelled'=>'secondary','ready_for_pickup'=>'primary','active'=>'primary','completed'=>'success','no_show'=>'dark','overdue'=>'danger'];
$pageTitle='إدارة الحجوزات';require dirname(__DIR__).'/includes/header.php';
?>
<?php if(!empty($_SESSION['flash'])):?><div class="alert alert-<?=h($_SESSION['flash']['type'])?>"><?=h($_SESSION['flash']['message'])?></div><?php unset($_SESSION['flash']);endif;?>
<div class="card shadow-sm"><div class="card-body"><div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4"><div><h2 class="h4 mb-1">الحجوزات</h2><div class="text-secondary">عدد النتائج: <?=count($bookings)?></div></div></div>
<form class="row g-2 mb-4"><div class="col-xl-4"><input class="form-control" name="search" value="<?=h($search)?>" placeholder="رقم الحجز، العميل، الهاتف أو لوحة السيارة"></div><div class="col-md-4 col-xl-2"><select class="form-select" name="status"><option value="">كل الحالات</option><?php foreach($labels as $key=>$label):?><option value="<?=h($key)?>" <?=$status===$key?'selected':''?>><?=h($label)?></option><?php endforeach;?></select></div><div class="col-md-4 col-xl-2"><input class="form-control" type="date" name="date_from" value="<?=h($dateFrom)?>" title="من تاريخ"></div><div class="col-md-4 col-xl-2"><input class="form-control" type="date" name="date_to" value="<?=h($dateTo)?>" title="إلى تاريخ"></div><div class="col-xl-2 d-flex gap-2"><button class="btn btn-dark flex-fill">بحث</button><a class="btn btn-outline-secondary" href="index.php">مسح</a></div></form>
<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>رقم الحجز</th><th>العميل</th><th>السيارة</th><th>فترة الحجز</th><th>الإجمالي</th><th>الحالة</th><th>الإجراء</th></tr></thead><tbody><?php if(!$bookings):?><tr><td colspan="7" class="text-center text-secondary py-5">لا توجد حجوزات مطابقة.</td></tr><?php endif;?><?php foreach($bookings as $booking):?><tr><td><strong><?=h($booking['booking_number'])?></strong><div class="small text-secondary"><?=date('Y-m-d',strtotime($booking['created_at']))?></div></td><td><?=h($booking['first_name'].' '.$booking['last_name'])?><div class="small text-secondary"><?=h($booking['phone']?:'—')?></div></td><td><div class="booking-car-cell"><?php if(!empty($booking['image_path'])):?><img class="booking-car-thumb" src="/car_rental_system/<?=h($booking['image_path'])?>" alt=""><?php else:?><span class="booking-car-thumb booking-car-thumb-placeholder">🚗</span><?php endif;?><div><strong><?=h($booking['brand_ar'].' '.$booking['model_ar'])?></strong><small><?=h($booking['plate_number'])?></small></div></div></td><td><div><?=date('Y-m-d H:i',strtotime($booking['pickup_at']))?></div><div class="small text-secondary"><?=date('Y-m-d H:i',strtotime($booking['return_at']))?></div></td><td><strong><?=number_format((float)$booking['total_amount'],2)?></strong> <?=h($booking['currency_code'])?></td><td><span class="badge text-bg-<?=h($colors[$booking['status']]??'secondary')?>"><?=h($labels[$booking['status']]??$booking['status'])?></span></td><td><a class="btn btn-sm btn-outline-primary" href="view.php?id=<?=(int)$booking['id']?>"><i class="bi bi-eye"></i> عرض</a></td></tr><?php endforeach;?></tbody></table></div></div></div>
<?php require dirname(__DIR__).'/includes/footer.php';?>
