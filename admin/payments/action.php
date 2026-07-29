<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2).'/app/middleware/auth.php';
require_once dirname(__DIR__, 2).'/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);
$action = (string) ($_POST['action'] ?? '');
$notes = trim((string) ($_POST['notes'] ?? ''));

if (!$id
    || !hash_equals($_SESSION['csrf_token'] ?? '', (string) ($_POST['csrf_token'] ?? ''))
    || !in_array($action, ['approve', 'reject'], true)
) {
    $_SESSION['flash'] = ['type'=>'danger', 'message'=>'الطلب غير صالح.'];
    header('Location: index.php');
    exit;
}

try {
    $pdo->beginTransaction();
    $statement = $pdo->prepare(
        "SELECT p.id,p.status,p.amount,p.currency_code,b.booking_number,cp.user_id
         FROM payments p
         JOIN bookings b ON b.id=p.booking_id
         JOIN customer_profiles cp ON cp.id=b.customer_id
         WHERE p.id=? FOR UPDATE"
    );
    $statement->execute([$id]);
    $payment = $statement->fetch();
    if (!$payment || $payment['status'] !== 'pending') {
        throw new RuntimeException('تمت مراجعة هذه العملية مسبقًا.');
    }

    $newStatus = $action === 'approve' ? 'paid' : 'failed';
    if ($newStatus === 'failed' && $notes === '') {
        throw new RuntimeException('اكتب سبب رفض سند التحويل.');
    }

    $pdo->prepare(
        "UPDATE payments
         SET status=?,paid_at=CASE WHEN ?='paid' THEN NOW() ELSE NULL END,received_by=?,notes=?
         WHERE id=?"
    )->execute([
        $newStatus,
        $newStatus,
        $_SESSION['admin_user_id'],
        $notes !== '' ? $notes : null,
        $id,
    ]);

    $approved = $newStatus === 'paid';
    $pdo->prepare(
        "INSERT INTO notifications
            (user_id,title_ar,title_en,body_ar,body_en,type,related_type,related_id,created_at)
         VALUES (?,?,?,?,?,'payment','payment',?,NOW())"
    )->execute([
        $payment['user_id'],
        $approved ? 'تم اعتماد الدفعة' : 'تم رفض سند التحويل',
        $approved ? 'Payment approved' : 'Payment rejected',
        ($approved ? 'تم اعتماد دفعة الحجز ' : 'تم رفض دفعة الحجز ')
            .$payment['booking_number'].' بقيمة '.$payment['amount'].' '.$payment['currency_code']
            .($notes !== '' ? ' — '.$notes : ''),
        ($approved ? 'Payment approved for booking ' : 'Payment rejected for booking ')
            .$payment['booking_number'].($notes !== '' ? ' — '.$notes : ''),
        $id,
    ]);

    $pdo->commit();
    $_SESSION['flash'] = [
        'type'=>'success',
        'message'=>$approved ? 'تم اعتماد الدفع بنجاح.' : 'تم رفض السند وإشعار العميل.',
    ];
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash'] = [
        'type'=>'danger',
        'message'=>$exception instanceof RuntimeException ? $exception->getMessage() : 'تعذر تحديث الدفع.',
    ];
}

header('Location: view.php?id='.(int) $id);
exit;
