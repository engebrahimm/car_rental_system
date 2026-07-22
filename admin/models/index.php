<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/middleware/auth.php';
require_once dirname(__DIR__,2).'/config/database.php';

$search=trim($_GET['search']??'');$brandId=filter_input(INPUT_GET,'brand_id',FILTER_VALIDATE_INT)?:0;$status=$_GET['status']??'';
$brands=$pdo->query('SELECT id,name_ar,name_en FROM car_brands ORDER BY name_ar')->fetchAll();
$sql='SELECT m.id,m.name_ar,m.name_en,m.status,m.created_at,b.name_ar brand_ar,b.name_en brand_en FROM car_models m JOIN car_brands b ON b.id=m.brand_id WHERE 1=1';$params=[];
if($search!==''){$sql.=' AND (m.name_ar LIKE :search OR m.name_en LIKE :search OR b.name_ar LIKE :search OR b.name_en LIKE :search)';$params['search']="%{$search}%";}
if($brandId){$sql.=' AND m.brand_id=:brand_id';$params['brand_id']=$brandId;}
if($status==='1'||$status==='0'){$sql.=' AND m.status=:status';$params['status']=(int)$status;}
$sql.=' ORDER BY b.name_ar,m.name_ar';$stmt=$pdo->prepare($sql);$stmt->execute($params);$models=$stmt->fetchAll();
$pageTitle='إدارة الموديلات';require dirname(__DIR__).'/includes/header.php';
?>
<?php if(!empty($_SESSION['flash'])):?><div class="alert alert-<?=h($_SESSION['flash']['type'])?>"><?=h($_SESSION['flash']['message'])?></div><?php unset($_SESSION['flash']);endif;?>
<div class="card shadow-sm"><div class="card-body p-4">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"><div><h2 class="h4 mb-1">موديلات السيارات</h2><div class="text-secondary">عدد النتائج: <?=count($models)?></div></div><a class="btn btn-primary" href="create.php">إضافة موديل</a></div>
<form class="row g-2 mb-4" method="get"><div class="col-lg-4"><input class="form-control" name="search" value="<?=h($search)?>" placeholder="ابحث عن موديل أو ماركة"></div><div class="col-lg-3"><select class="form-select" name="brand_id"><option value="">كل الماركات</option><?php foreach($brands as $brand):?><option value="<?=(int)$brand['id']?>" <?=$brandId===(int)$brand['id']?'selected':''?>><?=h($brand['name_ar'])?> — <?=h($brand['name_en'])?></option><?php endforeach;?></select></div><div class="col-lg-2"><select class="form-select" name="status"><option value="">كل الحالات</option><option value="1" <?=$status==='1'?'selected':''?>>نشط</option><option value="0" <?=$status==='0'?'selected':''?>>غير نشط</option></select></div><div class="col-lg-3 d-flex gap-2"><button class="btn btn-dark flex-fill">بحث</button><a class="btn btn-outline-secondary" href="index.php">مسح</a></div></form>
<div class="table-responsive"><table class="table table-hover align-middle"><thead class="table-light"><tr><th>#</th><th>الماركة</th><th>اسم الموديل بالعربية</th><th>اسم الموديل بالإنجليزية</th><th>الحالة</th><th>الإجراءات</th></tr></thead><tbody>
<?php if(!$models):?><tr><td colspan="6" class="text-center py-5 text-secondary">لا توجد موديلات.</td></tr><?php endif;?>
<?php foreach($models as $model):?><tr><td><?=(int)$model['id']?></td><td><strong><?=h($model['brand_ar'])?></strong><div class="small text-secondary"><?=h($model['brand_en'])?></div></td><td><?=h($model['name_ar'])?></td><td><?=h($model['name_en'])?></td><td><span class="badge text-bg-<?=$model['status']?'success':'secondary'?>"><?=$model['status']?'نشط':'غير نشط'?></span></td><td class="d-flex gap-2"><a class="btn btn-sm btn-outline-primary" href="edit.php?id=<?=(int)$model['id']?>">تعديل</a><form method="post" action="delete.php" onsubmit="return confirm('هل تريد حذف هذا الموديل؟');"><input type="hidden" name="csrf_token" value="<?=h($_SESSION['csrf_token'])?>"><input type="hidden" name="id" value="<?=(int)$model['id']?>"><button class="btn btn-sm btn-outline-danger">حذف</button></form></td></tr><?php endforeach;?>
</tbody></table></div></div></div>
<?php require dirname(__DIR__).'/includes/footer.php';?>

