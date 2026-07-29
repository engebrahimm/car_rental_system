<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2).'/app/middleware/auth.php';
require_once dirname(__DIR__, 2).'/config/database.php';

$status = (string) ($_GET['status'] ?? '');
$search = trim((string) ($_GET['search'] ?? ''));
$allowedStatuses = ['pending', 'paid', 'failed', 'refunded'];

$sql = "SELECT p.id,p.amount,p.currency_code,p.status,p.created_at,p.receipt_path,p.transaction_number,
               b.id booking_id,b.booking_number,u.first_name,u.last_name,
               pm.name_ar method_name,pm.logo_path
        FROM payments p
        JOIN bookings b ON b.id=p.booking_id
        JOIN customer_profiles cp ON cp.id=b.customer_id
        JOIN users u ON u.id=cp.user_id
        JOIN payment_methods pm ON pm.id=p.payment_method_id
        WHERE 1=1";
$params = [];
if (in_array($status, $allowedStatuses, true)) {
    $sql .= ' AND p.status=:status';
    $params['status'] = $status;
}
if ($search !== '') {
    $sql .= ' AND (b.booking_number LIKE :s1 OR u.first_name LIKE :s2 OR u.last_name LIKE :s3 OR p.transaction_number LIKE :s4)';
    $value = '%'.$search.'%';
    $params += ['s1'=>$value, 's2'=>$value, 's3'=>$value, 's4'=>$value];
}
$sql .= ' ORDER BY CASE WHEN p.status="pending" THEN 0 ELSE 1 END,p.id DESC';
$statement = $pdo->prepare($sql);
$statement->execute($params);
$payments = $statement->fetchAll();

$countRows = $pdo->query('SELECT status,COUNT(*) total FROM payments GROUP BY status')->fetchAll();
$counts = ['all'=>0, 'pending'=>0, 'paid'=>0, 'failed'=>0, 'refunded'=>0];
foreach ($countRows as $row) {
    $counts[$row['status']] = (int) $row['total'];
    $counts['all'] += (int) $row['total'];
}
$labels = ['pending'=>'قيد المراجعة', 'paid'=>'مدفوع', 'failed'=>'مرفوض', 'refunded'=>'مسترد'];
$pageTitle = 'إدارة المدفوعات';
require dirname(__DIR__).'/includes/header.php';
?>
<?php if (!empty($_SESSION['flash'])): ?>
    <div class="alert alert-<?=h($_SESSION['flash']['type'])?>"><?=h($_SESSION['flash']['message'])?></div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<div class="admin-payment-head">
    <div><span>التحويلات والسندات</span><h2>المدفوعات اليدوية</h2><p>راجع سندات التحويل واعتمد الدفعات بعد مطابقة بيانات المحفظة والحجز.</p></div>
    <a class="btn btn-outline-primary" href="../payment-methods/index.php">إدارة وسائل الدفع</a>
</div>

<div class="payment-kpi-grid">
    <a href="index.php" class="<?=$status===''?'is-active':''?>"><span>كل العمليات</span><strong><?=$counts['all']?></strong></a>
    <a href="?status=pending" class="<?=$status==='pending'?'is-active':''?>"><span>بانتظار المراجعة</span><strong><?=$counts['pending']?></strong></a>
    <a href="?status=paid" class="<?=$status==='paid'?'is-active':''?>"><span>المدفوعات المعتمدة</span><strong><?=$counts['paid']?></strong></a>
    <a href="?status=failed" class="<?=$status==='failed'?'is-active':''?>"><span>المدفوعات المرفوضة</span><strong><?=$counts['failed']?></strong></a>
</div>

<section class="admin-payment-panel">
    <form class="admin-payment-filters">
        <div class="admin-payment-search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
            <input name="search" value="<?=h($search)?>" placeholder="رقم الحجز، اسم العميل أو رقم التحويل">
        </div>
        <select name="status">
            <option value="">كل الحالات</option>
            <?php foreach ($labels as $key=>$label): ?><option value="<?=h($key)?>" <?=$status===$key?'selected':''?>><?=h($label)?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-primary">بحث</button>
        <a class="btn btn-outline-secondary" href="index.php">مسح</a>
    </form>

    <div class="table-responsive">
        <table class="table align-middle admin-payment-table">
            <thead><tr><th>الحجز والعميل</th><th>المحفظة</th><th>المبلغ</th><th>سند التحويل</th><th>وقت الإرسال</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
            <?php if (!$payments): ?>
                <tr><td colspan="7"><div class="admin-payment-empty"><span>لا توجد مدفوعات مطابقة.</span><small>ستظهر سندات التحويل المرسلة من العملاء هنا.</small></div></td></tr>
            <?php endif; ?>
            <?php foreach ($payments as $payment): ?>
                <tr>
                    <td data-label="الحجز والعميل"><div class="payment-booking-cell"><strong><?=h($payment['booking_number'])?></strong><span><?=h(trim($payment['first_name'].' '.$payment['last_name']))?></span></div></td>
                    <td data-label="المحفظة"><div class="payment-wallet-cell"><?php if ($payment['logo_path']): ?><img src="/car_rental_system/<?=h($payment['logo_path'])?>" alt=""><?php endif; ?><span><?=h($payment['method_name'])?></span></div></td>
                    <td data-label="المبلغ"><strong class="payment-table-amount"><?=number_format((float)$payment['amount'],2)?> <small><?=h($payment['currency_code'])?></small></strong></td>
                    <td data-label="سند التحويل"><?php if ($payment['receipt_path']): ?><span class="receipt-ready"><i></i>مرفق</span><?php else: ?><span class="text-danger small">غير مرفق</span><?php endif; ?></td>
                    <td data-label="وقت الإرسال"><span class="payment-table-date"><?=date('Y-m-d',strtotime($payment['created_at']))?><small><?=date('H:i',strtotime($payment['created_at']))?></small></span></td>
                    <td data-label="الحالة"><span class="payment-state state-<?=h($payment['status'])?>"><?=h($labels[$payment['status']]??$payment['status'])?></span></td>
                    <td><a class="payment-review-link" href="view.php?id=<?=(int)$payment['id']?>"><?=$payment['status']==='pending'?'مراجعة':'عرض'?><svg viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
