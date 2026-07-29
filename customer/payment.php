<?php
declare(strict_types=1);

require_once dirname(__DIR__).'/app/middleware/customer_auth.php';
require_once dirname(__DIR__).'/app/helpers/i18n.php';
require_once dirname(__DIR__).'/app/helpers/private_files.php';
require_once dirname(__DIR__).'/config/database.php';

$rtl = $lang === 'ar';
$bookingId = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

$bookingStatement = $pdo->prepare(
    "SELECT b.id,b.booking_number,b.total_amount,b.currency_code,b.status,
            cb.name_ar brand_ar,cb.name_en brand_en,cm.name_ar model_ar,cm.name_en model_en
     FROM bookings b
     JOIN customer_profiles cp ON cp.id=b.customer_id
     JOIN cars c ON c.id=b.car_id
     JOIN car_models cm ON cm.id=c.model_id
     JOIN car_brands cb ON cb.id=cm.brand_id
     WHERE b.id=? AND cp.user_id=?
     LIMIT 1"
);
$bookingStatement->execute([$bookingId, $_SESSION['customer_user_id']]);
$booking = $bookingStatement->fetch();

if (!$booking) {
    http_response_code(404);
    exit($rtl ? 'الحجز غير موجود.' : 'Booking not found.');
}

$payableStatuses = ['pending', 'under_review', 'confirmed', 'ready_for_pickup'];
if (!in_array($booking['status'], $payableStatuses, true)) {
    http_response_code(409);
    exit($rtl ? 'الدفع غير متاح لهذا الحجز حاليًا.' : 'Payment is not currently available for this booking.');
}

$wallets = $pdo->query(
    "SELECT id,name_ar,name_en,code,logo_path,account_holder,account_number,
            instructions_ar,instructions_en
     FROM payment_methods
     WHERE status=1 AND is_manual_wallet=1
     ORDER BY sort_order,id"
)->fetchAll();

$existingStatement = $pdo->prepare(
    "SELECT p.id,p.status,p.notes,p.created_at,pm.name_ar,pm.name_en
     FROM payments p
     JOIN payment_methods pm ON pm.id=p.payment_method_id
     WHERE p.booking_id=? AND p.payment_type='rental'
     ORDER BY p.id DESC
     LIMIT 1"
);
$existingStatement->execute([$bookingId]);
$latestPayment = $existingStatement->fetch();
$lockedPayment = $latestPayment && in_array($latestPayment['status'], ['pending', 'paid'], true)
    ? $latestPayment
    : null;

if (empty($_SESSION['payment_csrf'])) {
    $_SESSION['payment_csrf'] = bin2hex(random_bytes(32));
}

$errors = [];
$selectedWalletId = (int) ($_POST['payment_method_id'] ?? ($wallets[0]['id'] ?? 0));
$transactionNumber = trim((string) ($_POST['transaction_number'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$lockedPayment) {
    if (!hash_equals($_SESSION['payment_csrf'], (string) ($_POST['csrf_token'] ?? ''))) {
        $errors[] = $rtl ? 'انتهت صلاحية الطلب، أعد المحاولة.' : 'The request expired. Please try again.';
    }

    $selectedWallet = null;
    foreach ($wallets as $wallet) {
        if ((int) $wallet['id'] === $selectedWalletId) {
            $selectedWallet = $wallet;
            break;
        }
    }
    if (!$selectedWallet) {
        $errors[] = $rtl ? 'اختر محفظة دفع صحيحة.' : 'Choose a valid payment wallet.';
    }

    $receiptPath = null;
    $file = $_FILES['receipt'] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $errors[] = $rtl ? 'إرفاق سند التحويل مطلوب لإرسال الدفع.' : 'A transfer receipt is required.';
    } elseif (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $errors[] = $rtl ? 'فشل رفع سند التحويل.' : 'Receipt upload failed.';
    } elseif ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        $errors[] = $rtl ? 'حجم السند يجب ألا يتجاوز 5 ميجابايت.' : 'The receipt must not exceed 5 MB.';
    } elseif (!is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
        $errors[] = $rtl ? 'ملف السند غير صالح.' : 'The receipt file is invalid.';
    } else {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ];
        if (!isset($allowedTypes[$mime])) {
            $errors[] = $rtl
                ? 'الصيغ المسموحة للسند: JPG أو PNG أو WEBP أو PDF.'
                : 'Allowed receipt formats: JPG, PNG, WEBP or PDF.';
        } else {
            $directory = private_upload_directory('receipts');
            $filename = 'receipt_'.$bookingId.'_'.bin2hex(random_bytes(12)).'.'.$allowedTypes[$mime];
            if (!move_uploaded_file($file['tmp_name'], $directory.'/'.$filename)) {
                $errors[] = $rtl ? 'تعذر حفظ سند التحويل.' : 'Could not save the receipt.';
            } else {
                $receiptPath = private_relative_path('receipts', $filename);
            }
        }
    }

    if (!$errors && $selectedWallet && $receiptPath) {
        try {
            $pdo->beginTransaction();
            $duplicateStatement = $pdo->prepare(
                "SELECT id FROM payments
                 WHERE booking_id=? AND payment_type='rental' AND status IN ('pending','paid')
                 LIMIT 1 FOR UPDATE"
            );
            $duplicateStatement->execute([$bookingId]);
            if ($duplicateStatement->fetchColumn()) {
                throw new RuntimeException(
                    $rtl ? 'تم إرسال عملية دفع لهذا الحجز مسبقًا.' : 'A payment was already submitted for this booking.'
                );
            }

            $insertStatement = $pdo->prepare(
                "INSERT INTO payments
                    (booking_id,payment_method_id,transaction_number,payment_type,amount,currency_code,
                     receipt_path,status,created_at)
                 VALUES (?,?,?,'rental',?,?,?,'pending',NOW())"
            );
            $insertStatement->execute([
                $bookingId,
                $selectedWalletId,
                $transactionNumber !== '' ? $transactionNumber : null,
                $booking['total_amount'],
                $booking['currency_code'],
                $receiptPath,
            ]);
            $pdo->commit();
            unset($_SESSION['payment_csrf']);
            header('Location: booking-view.php?id='.$bookingId.'&payment=sent');
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $absoluteReceiptPath = dirname(__DIR__).'/'.ltrim($receiptPath, '/');
            if (is_file($absoluteReceiptPath)) {
                @unlink($absoluteReceiptPath);
            }
            $errors[] = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : ($rtl ? 'تعذر إرسال عملية الدفع، حاول مرة أخرى.' : 'Could not submit the payment. Please try again.');
        }
    } elseif ($receiptPath) {
        $absoluteReceiptPath = dirname(__DIR__).'/'.ltrim($receiptPath, '/');
        if (is_file($absoluteReceiptPath)) {
            @unlink($absoluteReceiptPath);
        }
    }
}

$carName = $rtl
    ? $booking['brand_ar'].' '.$booking['model_ar']
    : $booking['brand_en'].' '.$booking['model_en'];
$siteTitle = $rtl ? 'دفع الحجز' : 'Booking payment';
$hideSiteFooter = true;
require dirname(__DIR__).'/includes/site_header.php';
?>
<section class="manual-payment-page">
    <div class="container">
        <div class="payment-toolbar">
            <a href="booking-view.php?id=<?=$bookingId?>" class="payment-back-link">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M11 6l-6 6 6 6"/></svg>
                <span><?=$rtl?'العودة إلى تفاصيل الحجز':'Back to booking details'?></span>
            </a>
            <span class="payment-booking-number"><?=e($booking['booking_number'])?></span>
        </div>

        <header class="payment-page-head">
            <div>
                <span class="payment-eyebrow"><?=$rtl?'دفع آمن بالمحفظة':'Secure wallet payment'?></span>
                <h1><?=$rtl?'اختر محفظتك وأرفق سند التحويل':'Choose a wallet and upload the receipt'?></h1>
                <p><?=$rtl?'حوّل إجمالي الحجز إلى المحفظة المناسبة، ثم أرسل السند ليتم اعتماده من الإدارة.':'Transfer the booking total, then submit the receipt for admin approval.'?></p>
            </div>
            <div class="payment-total-card">
                <span><?=$rtl?'إجمالي الحجز':'Booking total'?></span>
                <strong><?=number_format((float) $booking['total_amount'], 2)?> <small><?=e($booking['currency_code'])?></small></strong>
                <small><?=e($carName)?></small>
            </div>
        </header>

        <?php foreach (array_unique($errors) as $error): ?>
            <div class="payment-alert payment-alert-danger"><?=e($error)?></div>
        <?php endforeach; ?>

        <?php if ($lockedPayment): ?>
            <div class="payment-status-panel is-<?=$lockedPayment['status']==='paid'?'paid':'pending'?>">
                <span class="payment-status-icon">
                    <?php if ($lockedPayment['status'] === 'paid'): ?>
                        <svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg>
                    <?php else: ?>
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    <?php endif; ?>
                </span>
                <div>
                    <h2><?=$lockedPayment['status']==='paid'
                        ? ($rtl?'تم اعتماد الدفع':'Payment approved')
                        : ($rtl?'سند التحويل قيد المراجعة':'Receipt under review')?></h2>
                    <p><?=$lockedPayment['status']==='paid'
                        ? ($rtl?'تم توثيق دفعتك بنجاح وربطها بهذا الحجز.':'Your payment was verified and linked to this booking.')
                        : ($rtl?'استلمنا السند وسنُشعرك فور قبول الدفعة أو طلب تعديلها.':'We received the receipt and will notify you after review.')?></p>
                    <span><?=e($rtl?$lockedPayment['name_ar']:$lockedPayment['name_en'])?> · <?=date('Y-m-d H:i', strtotime($lockedPayment['created_at']))?></span>
                </div>
            </div>
        <?php elseif (!$wallets): ?>
            <div class="payment-alert payment-alert-warning">
                <?=$rtl?'لا توجد محافظ مفعّلة حاليًا، تواصل مع الإدارة.':'No payment wallets are currently active.'?>
            </div>
        <?php else: ?>
            <?php if ($latestPayment && $latestPayment['status'] === 'failed'): ?>
                <div class="payment-alert payment-alert-danger">
                    <strong><?=$rtl?'تعذر اعتماد السند السابق.':'The previous receipt was rejected.'?></strong>
                    <?php if ($latestPayment['notes']): ?><span><?=e($latestPayment['notes'])?></span><?php endif; ?>
                    <span><?=$rtl?'يمكنك تصحيح البيانات وإرسال سند جديد.':'You can correct the details and submit a new receipt.'?></span>
                </div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" class="payment-form" id="manualPaymentForm">
                <input type="hidden" name="csrf_token" value="<?=e($_SESSION['payment_csrf'])?>">
                <input type="hidden" name="booking_id" value="<?=$bookingId?>">

                <section class="payment-step">
                    <div class="payment-step-title"><span>01</span><div><h2><?=$rtl?'اختر وسيلة الدفع':'Choose a payment wallet'?></h2><p><?=$rtl?'اضغط على المحفظة التي ستُحوّل منها.':'Select the wallet you will use.'?></p></div></div>
                    <div class="wallet-grid" role="radiogroup" aria-label="<?=$rtl?'المحافظ المتاحة':'Available wallets'?>">
                        <?php foreach ($wallets as $wallet): $isSelected=(int)$wallet['id']===$selectedWalletId; ?>
                            <label class="wallet-option <?=$isSelected?'is-selected':''?>" data-wallet-option>
                                <input type="radio" name="payment_method_id" value="<?=(int)$wallet['id']?>" <?=$isSelected?'checked':''?> required>
                                <span class="wallet-check"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span>
                                <span class="wallet-logo">
                                    <?php if ($wallet['logo_path']): ?>
                                        <img src="/car_rental_system/<?=e($wallet['logo_path'])?>" alt="<?=e($rtl?$wallet['name_ar']:$wallet['name_en'])?>">
                                    <?php else: ?>
                                        <span><?=e(function_exists('mb_substr')?mb_substr($wallet['name_ar'],0,1,'UTF-8'):substr($wallet['name_ar'],0,1))?></span>
                                    <?php endif; ?>
                                </span>
                                <strong><?=e($rtl?$wallet['name_ar']:$wallet['name_en'])?></strong>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="payment-step">
                    <div class="payment-step-title"><span>02</span><div><h2><?=$rtl?'حوّل إلى بيانات الحساب':'Transfer to the account'?></h2><p><?=$rtl?'انسخ رقم الحساب ثم نفّذ التحويل من محفظتك.':'Copy the account number and complete the transfer.'?></p></div></div>
                    <?php foreach ($wallets as $wallet): ?>
                        <div class="wallet-details <?=(int)$wallet['id']===$selectedWalletId?'is-visible':''?>" data-wallet-details="<?=(int)$wallet['id']?>">
                            <div class="wallet-details-brand">
                                <?php if ($wallet['logo_path']): ?><img src="/car_rental_system/<?=e($wallet['logo_path'])?>" alt=""><?php endif; ?>
                                <span><small><?=$rtl?'اسم المحفظة':'Wallet'?></small><strong><?=e($rtl?$wallet['name_ar']:$wallet['name_en'])?></strong></span>
                            </div>
                            <div><small><?=$rtl?'اسم صاحب الحساب':'Account holder'?></small><strong><?=e($wallet['account_holder']?:'—')?></strong></div>
                            <div class="wallet-account-number">
                                <span><small><?=$rtl?'رقم الحساب':'Account number'?></small><strong dir="ltr"><?=e($wallet['account_number']?:'—')?></strong></span>
                                <button type="button" class="copy-account-button" data-copy="<?=e($wallet['account_number']??'')?>">
                                    <svg viewBox="0 0 24 24"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/></svg>
                                    <span data-copy-label><?=$rtl?'نسخ':'Copy'?></span>
                                </button>
                            </div>
                            <?php $instructions=$rtl?($wallet['instructions_ar']??''):($wallet['instructions_en']??''); ?>
                            <?php if ($instructions): ?><p><?=e($instructions)?></p><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </section>

                <section class="payment-step">
                    <div class="payment-step-title"><span>03</span><div><h2><?=$rtl?'أرفق سند التحويل':'Upload the transfer receipt'?></h2><p><?=$rtl?'السند مطلوب حتى تتمكن الإدارة من مطابقة الدفعة.':'The receipt is required for payment verification.'?></p></div></div>
                    <div class="payment-upload-row">
                        <label class="receipt-upload" for="paymentReceipt">
                            <input id="paymentReceipt" type="file" name="receipt" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                            <span class="receipt-upload-icon"><svg viewBox="0 0 24 24"><path d="M12 16V4M7 9l5-5 5 5"/><path d="M5 14v5h14v-5"/></svg></span>
                            <span><strong data-file-name><?=$rtl?'اختر صورة السند أو ملف PDF':'Choose a receipt image or PDF'?></strong><small>JPG, PNG, WEBP, PDF · 5 MB</small></span>
                            <span class="receipt-browse"><?=$rtl?'اختيار ملف':'Browse'?></span>
                        </label>
                        <div class="transaction-field">
                            <label for="transactionNumber"><?=$rtl?'رقم عملية التحويل':'Transfer reference'?> <small><?=$rtl?'اختياري':'Optional'?></small></label>
                            <input id="transactionNumber" name="transaction_number" maxlength="100" value="<?=e($transactionNumber)?>" placeholder="<?=$rtl?'مثال: TX-123456':'Example: TX-123456'?>" dir="ltr">
                        </div>
                    </div>
                </section>

                <div class="payment-submit-row">
                    <div><span><?=$rtl?'المبلغ المرسل':'Amount to transfer'?></span><strong><?=number_format((float)$booking['total_amount'],2)?> <?=e($booking['currency_code'])?></strong></div>
                    <button type="submit">
                        <span><?=$rtl?'إرسال السند للمراجعة':'Submit receipt for review'?></span>
                        <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>
<script>
(() => {
    const options = [...document.querySelectorAll('[data-wallet-option]')];
    const panels = [...document.querySelectorAll('[data-wallet-details]')];
    options.forEach(option => {
        option.querySelector('input')?.addEventListener('change', event => {
            const selectedId = event.target.value;
            options.forEach(item => item.classList.toggle('is-selected', item === option));
            panels.forEach(panel => panel.classList.toggle('is-visible', panel.dataset.walletDetails === selectedId));
        });
    });

    document.querySelectorAll('[data-copy]').forEach(button => {
        button.addEventListener('click', async () => {
            const value = button.dataset.copy || '';
            if (!value) return;
            try {
                await navigator.clipboard.writeText(value);
            } catch (_) {
                const field = document.createElement('textarea');
                field.value = value;
                field.style.position = 'fixed';
                field.style.opacity = '0';
                document.body.appendChild(field);
                field.select();
                document.execCommand('copy');
                field.remove();
            }
            const label = button.querySelector('[data-copy-label]');
            const original = label.textContent;
            label.textContent = document.documentElement.dir === 'rtl' ? 'تم النسخ' : 'Copied';
            button.classList.add('is-copied');
            setTimeout(() => { label.textContent = original; button.classList.remove('is-copied'); }, 1600);
        });
    });

    const receipt = document.getElementById('paymentReceipt');
    receipt?.addEventListener('change', () => {
        const name = receipt.files?.[0]?.name;
        const target = document.querySelector('[data-file-name]');
        if (name && target) target.textContent = name;
    });
})();
</script>
<?php require dirname(__DIR__).'/includes/site_footer.php'; ?>
