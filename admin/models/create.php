<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/middleware/auth.php';require_once dirname(__DIR__,2).'/config/database.php';
if(session_status()!==PHP_SESSION_ACTIVE)session_start();if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));
$brands=$pdo->query('SELECT id,name_ar,name_en FROM car_brands WHERE status=1 ORDER BY name_ar')->fetchAll();
$errors=[];$brandId=0;$nameAr=$nameEn='';$status=1;
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf_token'],$_POST['csrf_token']??''))$errors[]='طلب غير صالح.';$brandId=(int)($_POST['brand_id']??0);$nameAr=trim($_POST['name_ar']??'');$nameEn=trim($_POST['name_en']??'');$status=isset($_POST['status'])?1:0;
 if(!$brandId)$errors[]='اختر الماركة.';if($nameAr==='')$errors[]='اسم الموديل العربي مطلوب.';if($nameEn==='')$errors[]='اسم الموديل الإنجليزي مطلوب.';
 if(!$errors){try{$stmt=$pdo->prepare('INSERT INTO car_models(brand_id,name_ar,name_en,status,created_at,updated_at) VALUES(?,?,?,?,NOW(),NOW())');$stmt->execute([$brandId,$nameAr,$nameEn,$status]);$_SESSION['flash']=['type'=>'success','message'=>'تمت إضافة الموديل بنجاح.'];header('Location:index.php');exit;}catch(PDOException $e){$errors[]=$e->getCode()==='23000'?'هذا الموديل موجود مسبقًا ضمن الماركة المختارة.':'تعذر إضافة الموديل.';}}
}
$pageTitle='إضافة موديل';require dirname(__DIR__).'/includes/header.php';
?>
<div class="card shadow-sm"><div class="card-body p-4"><h2 class="h4 mb-4">إضافة موديل جديد</h2><?php if(!$brands):?><div class="alert alert-warning">يجب إضافة ماركة نشطة أولًا.</div><?php endif;?><?php foreach($errors as $error):?><div class="alert alert-danger"><?=h($error)?></div><?php endforeach;?>
<form method="post"><input type="hidden" name="csrf_token" value="<?=h($_SESSION['csrf_token'])?>"><div class="row g-3"><div class="col-12"><label class="form-label">الماركة</label><select class="form-select" name="brand_id" required><option value="">اختر الماركة</option><?php foreach($brands as $brand):?><option value="<?=(int)$brand['id']?>" <?=$brandId===(int)$brand['id']?'selected':''?>><?=h($brand['name_ar'])?> — <?=h($brand['name_en'])?></option><?php endforeach;?></select></div><div class="col-md-6"><label class="form-label">اسم الموديل بالعربية</label><input class="form-control" name="name_ar" maxlength="100" value="<?=h($nameAr)?>" required></div><div class="col-md-6"><label class="form-label">اسم الموديل بالإنجليزية</label><input class="form-control" name="name_en" maxlength="100" value="<?=h($nameEn)?>" required></div><div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="status" id="status" <?=$status?'checked':''?>><label class="form-check-label" for="status">موديل نشط</label></div></div><div class="col-12 d-flex gap-2"><button class="btn btn-primary" <?=!$brands?'disabled':''?>>حفظ الموديل</button><a class="btn btn-outline-secondary" href="index.php">إلغاء</a></div></div></form></div></div>
<?php require dirname(__DIR__).'/includes/footer.php';?>

