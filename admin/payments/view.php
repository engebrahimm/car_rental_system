<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/middleware/auth.php';
require_once dirname(__DIR__,2).'/config/database.php';
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
$stmt=$pdo->prepare("SELECT p.*,b.booking_number,u.first_name,u.last_name,u.email,u.phone,pm.name_ar method_name FROM payments p JOIN bookings b ON b.id=p.booking_id JOIN customer_profiles cp ON cp.id=b.customer_id JOIN users u ON u.id=cp.user_id JOIN payment_methods pm ON pm.id=p.payment_method_id WHERE p.id=?");
$stmt->execute([$id]);$payment=$stmt->fetch();
if(!$payment){http_response_code(404);exit('عملية الدفع غير موجودة.');}
$labels=['pending'=>'قيد المراجعة','paid'=>'مدفوع','failed'=>'مرفوض','refunded'=>'مسترد'];$pageTitle='تفاصيل الدفع';require dirname(__DIR__).'/includes/header.php';
?>
<?php if(!empty($_SESSION['flash'])):?><div class="alert alert-<?=h($_SESSION['flash']['type'])?>"><?=h($_SESSION['flash']['message'])?></div><?php unset($_SESSION['flash']);endif;?>
<div class="row g-4"><div class="col-lg-8"><div class="card"><div class="card-body">
<div class="d-flex justify-content-between"><h2 class="h4">تفاصيل عملية الدفع</h2><a class="btn btn-outline-secondary" href="index.php">رجوع</a></div>
<div class="row g-3 mt-1"><?php $fields=['رقم الحجز'=>$payment['booking_number'],'العميل'=>$payment['first_name'].' '.$payment['last_name'],'البريد'=>$payment['email'],'الهاتف'=>$payment['phone']?:'—','طريقة الدفع'=>$payment['method_name'],'رقم العملية'=>$payment['transaction_number']?:'—','المبلغ'=>number_format((float)$payment['amount'],2).' '.$payment['currency_code'],'الحالة'=>$labels[$payment['status']]??$payment['status']];foreach($fields as $label=>$value):?><div class="col-md-6"><div class="border rounded p-3 h-100"><div class="small text-secondary"><?=h($label)?></div><strong><?=h((string)$value)?></strong></div></div><?php endforeach;?></div>
<?php if($payment['receipt_path']):?><hr><h3 class="h5">الإيصال</h3><a class="btn btn-outline-primary" target="_blank" rel="noopener" href="../files/view.php?type=receipt&amp;id=<?=(int)$payment['id']?>">فتح الإيصال</a><?php endif;?>
</div></div></div><div class="col-lg-4"><div class="card"><div class="card-body"><h3 class="h5">مراجعة الدفع</h3><?php if($payment['status']==='pending'):?><form method="post" action="action.php"><input type="hidden" name="csrf_token" value="<?=h($_SESSION['csrf_token'])?>"><input type="hidden" name="payment_id" value="<?=(int)$payment['id']?>"><textarea class="form-control mb-3" name="notes" rows="3" maxlength="1000" placeholder="ملاحظات الإدارة"></textarea><div class="d-grid gap-2"><button class="btn btn-success" name="action" value="approve" onclick="return confirm('اعتماد عملية الدفع؟')">اعتماد الدفع</button><button class="btn btn-outline-danger" name="action" value="reject" onclick="return confirm('رفض الدفع؟')">رفض الدفع</button></div></form><?php else:?><div class="alert alert-light border mb-0">تمت مراجعة هذه العملية.</div><?php endif;?></div></div></div></div>
<?php require dirname(__DIR__).'/includes/footer.php';?>
