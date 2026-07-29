<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2).'/app/middleware/auth.php';
require_once dirname(__DIR__, 2).'/config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$statement = $pdo->prepare(
    "SELECT p.*,b.id booking_id,b.booking_number,
            u.first_name,u.last_name,u.email,u.phone,
            pm.name_ar method_name,pm.name_en method_name_en,pm.logo_path,
            pm.account_holder,pm.account_number
     FROM payments p
     JOIN bookings b ON b.id=p.booking_id
     JOIN customer_profiles cp ON cp.id=b.customer_id
     JOIN users u ON u.id=cp.user_id
     JOIN payment_methods pm ON pm.id=p.payment_method_id
     WHERE p.id=?"
);
$statement->execute([$id]);
$payment = $statement->fetch();
if (!$payment) {
    http_response_code(404);
    exit('عملية الدفع غير موجودة.');
}

$labels = ['pending'=>'قيد المراجعة', 'paid'=>'مدفوع', 'failed'=>'مرفوض', 'refunded'=>'مسترد'];
$canManage = ($_SESSION['admin_role'] ?? '') === 'super_admin'
    || in_array('payments.manage', $_SESSION['admin_permissions'] ?? [], true);
$pageTitle = 'تفاصيل الدفع';
require dirname(__DIR__).'/includes/header.php';
?>
<?php if (!empty($_SESSION['flash'])): ?>
    <div class="alert alert-<?=h($_SESSION['flash']['type'])?>"><?=h($_SESSION['flash']['message'])?></div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<div class="payment-review-head">
    <div>
        <span>عملية دفع #<?=(int)$payment['id']?></span>
        <h2><?=h($payment['booking_number'])?></h2>
        <p>أرسلها <?=h(trim($payment['first_name'].' '.$payment['last_name']))?> في <?=date('Y-m-d H:i',strtotime($payment['created_at']))?></p>
    </div>
    <span class="payment-state state-<?=h($payment['status'])?>"><?=h($labels[$payment['status']]??$payment['status'])?></span>
</div>

<div class="payment-review-layout">
    <section class="payment-receipt-card">
        <header><div><span>سند التحويل</span><h3>معاينة الملف المرفق</h3></div><?php if ($payment['receipt_path']): ?><a href="../files/view.php?type=receipt&amp;id=<?=(int)$payment['id']?>&amp;download=1">تنزيل السند</a><?php endif; ?></header>
        <?php if ($payment['receipt_path']): ?>
            <iframe src="../files/view.php?type=receipt&amp;id=<?=(int)$payment['id']?>" title="سند التحويل"></iframe>
        <?php else: ?>
            <div class="receipt-missing">لم يرفق العميل سند تحويل.</div>
        <?php endif; ?>
    </section>

    <aside class="payment-review-sidebar">
        <section class="payment-review-card">
            <header class="review-wallet-head">
                <div class="review-wallet-logo"><?php if ($payment['logo_path']): ?><img src="/car_rental_system/<?=h($payment['logo_path'])?>" alt=""><?php endif; ?></div>
                <div><span>المحفظة المستخدمة</span><h3><?=h($payment['method_name'])?></h3></div>
            </header>
            <dl class="payment-review-data">
                <div><dt>المبلغ</dt><dd class="review-amount"><?=number_format((float)$payment['amount'],2)?> <small><?=h($payment['currency_code'])?></small></dd></div>
                <div><dt>صاحب الحساب</dt><dd><?=h($payment['account_holder']?:'—')?></dd></div>
                <div><dt>رقم الحساب</dt><dd dir="ltr"><?=h($payment['account_number']?:'—')?></dd></div>
                <div><dt>رقم التحويل</dt><dd dir="ltr"><?=h($payment['transaction_number']?:'غير مدخل')?></dd></div>
            </dl>
        </section>

        <section class="payment-review-card">
            <h3>بيانات العميل</h3>
            <dl class="payment-review-data">
                <div><dt>الاسم</dt><dd><?=h(trim($payment['first_name'].' '.$payment['last_name']))?></dd></div>
                <div><dt>رقم الجوال</dt><dd dir="ltr"><?=h($payment['phone']?:'—')?></dd></div>
                <div><dt>البريد</dt><dd dir="ltr"><?=h($payment['email'])?></dd></div>
            </dl>
            <a class="payment-booking-link" href="../bookings/view.php?id=<?=(int)$payment['booking_id']?>">فتح تفاصيل الحجز</a>
        </section>

        <?php if ($payment['status'] === 'pending' && $canManage): ?>
            <section class="payment-review-card is-action">
                <h3>قرار المراجعة</h3>
                <p>طابق المبلغ ورقم الحساب والسند قبل اعتماد العملية.</p>
                <form method="post" action="action.php">
                    <input type="hidden" name="csrf_token" value="<?=h($_SESSION['csrf_token'])?>">
                    <input type="hidden" name="payment_id" value="<?=(int)$payment['id']?>">
                    <label for="reviewNotes">ملاحظات الإدارة <small>مطلوبة عند الرفض</small></label>
                    <textarea id="reviewNotes" name="notes" rows="3" maxlength="1000" placeholder="اكتب سبب الرفض أو ملاحظة الاعتماد"></textarea>
                    <div class="payment-decision-actions">
                        <button class="btn btn-success" name="action" value="approve" onclick="return confirm('اعتماد عملية الدفع؟')">اعتماد الدفع</button>
                        <button class="btn btn-outline-danger" name="action" value="reject" onclick="return confirm('رفض عملية الدفع؟')">رفض السند</button>
                    </div>
                </form>
            </section>
        <?php else: ?>
            <section class="payment-review-card is-reviewed">
                <h3>نتيجة المراجعة</h3>
                <p><?=$payment['status']==='paid'?'تم اعتماد هذه الدفعة وربطها بالحجز.':($payment['status']==='failed'?'تم رفض سند التحويل.':'تمت مراجعة هذه العملية.')?></p>
                <?php if ($payment['notes']): ?><blockquote><?=nl2br(h($payment['notes']))?></blockquote><?php endif; ?>
                <?php if ($payment['paid_at']): ?><span><?=date('Y-m-d H:i',strtotime($payment['paid_at']))?></span><?php endif; ?>
            </section>
        <?php endif; ?>
    </aside>
</div>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
