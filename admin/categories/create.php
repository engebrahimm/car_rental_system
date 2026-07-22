<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/middleware/auth.php';require_once dirname(__DIR__,2).'/config/database.php';
if(session_status()!==PHP_SESSION_ACTIVE)session_start();if(empty($_SESSION['csrf_token']))$_SESSION['csrf_token']=bin2hex(random_bytes(32));
$errors=[];$nameAr=$nameEn=$descriptionAr=$descriptionEn='';$sortOrder=0;$status=1;
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf_token'],$_POST['csrf_token']??''))$errors[]='طلب غير صالح.';
 $nameAr=trim($_POST['name_ar']??'');$nameEn=trim($_POST['name_en']??'');$descriptionAr=trim($_POST['description_ar']??'');$descriptionEn=trim($_POST['description_en']??'');$sortOrder=max(0,(int)($_POST['sort_order']??0));$status=isset($_POST['status'])?1:0;
 if($nameAr==='')$errors[]='الاسم العربي مطلوب.';if($nameEn==='')$errors[]='الاسم الإنجليزي مطلوب.';
 if(!$errors){$stmt=$pdo->prepare('INSERT INTO car_categories(name_ar,name_en,description_ar,description_en,status,sort_order,created_at,updated_at) VALUES(?,?,?,?,?,?,NOW(),NOW())');$stmt->execute([$nameAr,$nameEn,$descriptionAr?:null,$descriptionEn?:null,$status,$sortOrder]);$_SESSION['flash']=['type'=>'success','message'=>'تمت إضافة التصنيف بنجاح.'];header('Location:index.php');exit;}
}
$pageTitle='إضافة تصنيف';require dirname(__DIR__).'/includes/header.php';
?>
<div class="card shadow-sm"><div class="card-body p-4"><h2 class="h4 mb-4">إضافة تصنيف جديد</h2><?php foreach($errors as $error):?><div class="alert alert-danger"><?=h($error)?></div><?php endforeach;?>
<form method="post"><input type="hidden" name="csrf_token" value="<?=h($_SESSION['csrf_token'])?>"><div class="row g-3">
<div class="col-md-6"><label class="form-label">الاسم العربي</label><input class="form-control" name="name_ar" maxlength="100" value="<?=h($nameAr)?>" required></div><div class="col-md-6"><label class="form-label">الاسم الإنجليزي</label><input class="form-control" name="name_en" maxlength="100" value="<?=h($nameEn)?>" required></div>
<div class="col-md-6"><label class="form-label">الوصف العربي</label><textarea class="form-control" name="description_ar" rows="4"><?=h($descriptionAr)?></textarea></div><div class="col-md-6"><label class="form-label">الوصف الإنجليزي</label><textarea class="form-control" name="description_en" rows="4"><?=h($descriptionEn)?></textarea></div>
<div class="col-md-4"><label class="form-label">ترتيب العرض</label><input class="form-control" type="number" min="0" name="sort_order" value="<?=$sortOrder?>"></div><div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="status" id="status" <?=$status?'checked':''?>><label class="form-check-label" for="status">تصنيف نشط</label></div></div>
<div class="col-12 d-flex gap-2"><button class="btn btn-primary">حفظ التصنيف</button><a class="btn btn-outline-secondary" href="index.php">إلغاء</a></div></div></form></div></div>
<?php require dirname(__DIR__).'/includes/footer.php';?>

