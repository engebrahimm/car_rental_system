<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/middleware/auth.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32));
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT); if(!$id){header('Location:index.php');exit;}
$stmt=$pdo->prepare('SELECT * FROM car_brands WHERE id=?');$stmt->execute([$id]);$brand=$stmt->fetch();if(!$brand){http_response_code(404);exit('الماركة غير موجودة.');}
$errors=[];$nameAr=$brand['name_ar'];$nameEn=$brand['name_en'];$status=(int)$brand['status'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf_token'],$_POST['csrf_token']??''))$errors[]='طلب غير صالح. حدّث الصفحة.';
 $nameAr=trim($_POST['name_ar']??'');$nameEn=trim($_POST['name_en']??'');$status=isset($_POST['status'])?1:0;
 if($nameAr==='')$errors[]='الاسم العربي مطلوب.';if($nameEn==='')$errors[]='الاسم الإنجليزي مطلوب.';
 if(!$errors){$stmt=$pdo->prepare('UPDATE car_brands SET name_ar=?,name_en=?,status=?,updated_at=NOW() WHERE id=?');$stmt->execute([$nameAr,$nameEn,$status,$id]);$_SESSION['flash']=['type'=>'success','message'=>'تم تحديث الماركة بنجاح.'];header('Location:index.php');exit;}
}
$pageTitle='تعديل ماركة';require dirname(__DIR__).'/includes/header.php';
?>
<div class="card shadow-sm"><div class="card-body p-4"><h2 class="h4 mb-4">تعديل الماركة</h2>
<?php foreach($errors as $error):?><div class="alert alert-danger"><?=h($error)?></div><?php endforeach;?>
<form method="post"><input type="hidden" name="csrf_token" value="<?=h($_SESSION['csrf_token'])?>"><div class="row g-3">
<div class="col-md-6"><label class="form-label">الاسم العربي</label><input class="form-control" name="name_ar" maxlength="100" value="<?=h($nameAr)?>" required></div>
<div class="col-md-6"><label class="form-label">الاسم الإنجليزي</label><input class="form-control" name="name_en" maxlength="100" value="<?=h($nameEn)?>" required></div>
<div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="status" id="status" <?=$status?'checked':''?>><label class="form-check-label" for="status">ماركة نشطة</label></div></div>
<div class="col-12 d-flex gap-2"><button class="btn btn-primary">حفظ التعديلات</button><a class="btn btn-outline-secondary" href="index.php">إلغاء</a></div>
</div></form></div></div>
<?php require dirname(__DIR__).'/includes/footer.php';?>

