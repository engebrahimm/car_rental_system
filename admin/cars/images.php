<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/middleware/auth.php';
require_once dirname(__DIR__,2).'/config/database.php';
if(session_status()!==PHP_SESSION_ACTIVE)session_start();
if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));

$carId=filter_input(INPUT_GET,'car_id',FILTER_VALIDATE_INT)?:filter_input(INPUT_POST,'car_id',FILTER_VALIDATE_INT);
if(!$carId){header('Location:index.php');exit;}
$stmt=$pdo->prepare('SELECT c.id,c.plate_number,cb.name_ar brand_ar,cm.name_ar model_ar FROM cars c JOIN car_models cm ON cm.id=c.model_id JOIN car_brands cb ON cb.id=cm.brand_id WHERE c.id=?');$stmt->execute([$carId]);$car=$stmt->fetch();if(!$car){http_response_code(404);exit('السيارة غير موجودة.');}
$errors=[];

if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf_token'],$_POST['csrf_token']??''))$errors[]='طلب غير صالح. حدّث الصفحة.';
 $action=$_POST['action']??'';
 if(!$errors && $action==='upload'){
  $files=$_FILES['images']??null;
  if(!$files||!is_array($files['name']))$errors[]='اختر صورة واحدة على الأقل.';
  else{
   $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];$uploadDir=dirname(__DIR__,2).'/public/uploads/cars/'.$carId;
   if(!is_dir($uploadDir)&&!mkdir($uploadDir,0755,true))$errors[]='تعذر إنشاء مجلد الصور.';
   if(!$errors){$finfo=new finfo(FILEINFO_MIME_TYPE);$uploaded=0;
    foreach($files['name'] as $i=>$originalName){
     if($files['error'][$i]===UPLOAD_ERR_NO_FILE)continue;
     if($files['error'][$i]!==UPLOAD_ERR_OK){$errors[]='فشل رفع: '.$originalName;continue;}
     if($files['size'][$i]>5*1024*1024){$errors[]='الصورة أكبر من 5MB: '.$originalName;continue;}
     $mime=$finfo->file($files['tmp_name'][$i]);if(!isset($allowed[$mime])){$errors[]='صيغة غير مسموحة: '.$originalName;continue;}
     $filename=bin2hex(random_bytes(16)).'.'.$allowed[$mime];$destination=$uploadDir.'/'.$filename;
     if(!move_uploaded_file($files['tmp_name'][$i],$destination)){$errors[]='تعذر حفظ: '.$originalName;continue;}
     $countStmt=$pdo->prepare('SELECT COUNT(*) FROM car_images WHERE car_id=?');$countStmt->execute([$carId]);$isPrimary=(int)$countStmt->fetchColumn()===0?1:0;
     $sortStmt=$pdo->prepare('SELECT COALESCE(MAX(sort_order),0)+1 FROM car_images WHERE car_id=?');$sortStmt->execute([$carId]);$sort=(int)$sortStmt->fetchColumn();
     try{$insert=$pdo->prepare('INSERT INTO car_images(car_id,image_path,alt_ar,alt_en,is_primary,sort_order,created_at) VALUES(?,?,?,?,?,?,NOW())');$insert->execute([$carId,'public/uploads/cars/'.$carId.'/'.$filename,$car['brand_ar'].' '.$car['model_ar'],$car['brand_ar'].' '.$car['model_ar'],$isPrimary,$sort]);$uploaded++;}catch(PDOException $e){@unlink($destination);$errors[]='تعذر تسجيل الصورة: '.$originalName;}
    }
    if($uploaded>0){$_SESSION['flash']=['type'=>'success','message'=>'تم رفع '.$uploaded.' صورة بنجاح.'];header('Location:images.php?car_id='.$carId);exit;}
   }
  }
 }
 if(!$errors && $action==='sort'){
  $orders=$_POST['sort_order']??[];$update=$pdo->prepare('UPDATE car_images SET sort_order=? WHERE id=? AND car_id=?');foreach($orders as $imageId=>$order)$update->execute([max(0,(int)$order),(int)$imageId,$carId]);$_SESSION['flash']=['type'=>'success','message'=>'تم حفظ ترتيب الصور.'];header('Location:images.php?car_id='.$carId);exit;
 }
}
$stmt=$pdo->prepare('SELECT * FROM car_images WHERE car_id=? ORDER BY is_primary DESC,sort_order,id');$stmt->execute([$carId]);$images=$stmt->fetchAll();
$pageTitle='صور السيارة';require dirname(__DIR__).'/includes/header.php';
?>
<?php if(!empty($_SESSION['flash'])):?><div class="alert alert-<?=h($_SESSION['flash']['type'])?>"><?=h($_SESSION['flash']['message'])?></div><?php unset($_SESSION['flash']);endif;?>
<?php foreach($errors as $error):?><div class="alert alert-danger"><?=h($error)?></div><?php endforeach;?>
<div class="d-flex justify-content-between align-items-center mb-4"><div><h2 class="h4 mb-1"><?=h($car['brand_ar'].' '.$car['model_ar'])?></h2><div class="text-secondary">اللوحة: <?=h($car['plate_number'])?></div></div><a class="btn btn-outline-secondary" href="view.php?id=<?=$carId?>">العودة للسيارة</a></div>
<div class="card shadow-sm mb-4"><div class="card-body p-4"><h3 class="h5 mb-3">رفع صور جديدة</h3><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?=h($_SESSION['csrf_token'])?>"><input type="hidden" name="car_id" value="<?=$carId?>"><input type="hidden" name="action" value="upload"><div class="row g-3 align-items-end"><div class="col-md-9"><label class="form-label">الصور (JPG, PNG, WEBP — حتى 5MB)</label><input class="form-control" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required></div><div class="col-md-3"><button class="btn btn-primary w-100">رفع الصور</button></div></div></form></div></div>
<div class="card shadow-sm"><div class="card-body p-4"><h3 class="h5 mb-4">الصور الحالية (<?=count($images)?>)</h3><?php if(!$images):?><div class="text-center text-secondary py-5">لا توجد صور لهذه السيارة.</div><?php else:?><form method="post"><input type="hidden" name="csrf_token" value="<?=h($_SESSION['csrf_token'])?>"><input type="hidden" name="car_id" value="<?=$carId?>"><input type="hidden" name="action" value="sort"><div class="row g-4"><?php foreach($images as $image):?><div class="col-sm-6 col-lg-4"><div class="card border shadow-sm h-100"><img src="/car_rental_system/<?=h($image['image_path'])?>" class="card-img-top" style="height:220px;object-fit:cover" alt="<?=h($image['alt_ar']??'صورة سيارة')?>"><div class="card-body"><?php if($image['is_primary']):?><span class="badge text-bg-success mb-3">الصورة الرئيسية</span><?php endif;?><label class="form-label">الترتيب</label><input class="form-control mb-3" type="number" min="0" name="sort_order[<?=(int)$image['id']?>]" value="<?=(int)$image['sort_order']?>"><div class="d-flex gap-2"><?php if(!$image['is_primary']):?><button class="btn btn-sm btn-outline-success" type="submit" formaction="image_primary.php" formmethod="post" name="image_id" value="<?=(int)$image['id']?>">تعيين رئيسية</button><?php endif;?><button class="btn btn-sm btn-outline-danger" type="submit" formaction="image_delete.php" formmethod="post" name="image_id" value="<?=(int)$image['id']?>" onclick="return confirm('هل تريد حذف الصورة؟')">حذف</button></div></div></div></div><?php endforeach;?></div><button class="btn btn-dark mt-4">حفظ الترتيب</button></form><?php endif;?></div></div>
<?php require dirname(__DIR__).'/includes/footer.php';?>

