<?php
declare(strict_types=1);

require_once __DIR__ . '/app/middleware/customer_auth.php';
require_once __DIR__ . '/app/helpers/i18n.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/app/helpers/settings.php';
require_once __DIR__ . '/app/helpers/private_files.php';

$rtl = $lang === 'ar';
$carId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: filter_input(INPUT_POST, 'car_id', FILTER_VALIDATE_INT);

$carStmt = $pdo->prepare("SELECT c.*, cb.name_ar AS brand_ar, cb.name_en AS brand_en,
    cm.name_ar AS model_ar, cm.name_en AS model_en,
    b.name_ar AS branch_ar, b.name_en AS branch_en,
    (SELECT image_path FROM car_images ci WHERE ci.car_id=c.id ORDER BY ci.is_primary DESC, ci.sort_order, ci.id LIMIT 1) AS image_path
    FROM cars c
    JOIN car_models cm ON cm.id=c.model_id
    JOIN car_brands cb ON cb.id=cm.brand_id
    JOIN branches b ON b.id=c.branch_id
    WHERE c.id=? AND c.status IN ('available','reserved','rented') LIMIT 1");
$carStmt->execute([$carId]);
$car = $carStmt->fetch();
if (!$car) {
    http_response_code(404);
    exit($rtl ? 'السيارة غير موجودة أو غير متاحة.' : 'Car not found or unavailable.');
}

$profileStmt = $pdo->prepare('SELECT cp.id,cp.date_of_birth,u.first_name,u.last_name,u.email,u.phone FROM customer_profiles cp JOIN users u ON u.id=cp.user_id WHERE cp.user_id=? LIMIT 1');
$profileStmt->execute([$_SESSION['customer_user_id']]);
$profile = $profileStmt->fetch();
$customerId = (int) ($profile['id'] ?? 0);
if (!$customerId) {
    exit($rtl ? 'ملف العميل غير موجود.' : 'Customer profile not found.');
}

$documentStmt = $pdo->prepare("SELECT document_type,verification_status FROM customer_documents
    WHERE customer_id=? AND expires_at>=CURDATE() AND verification_status IN ('pending','verified')
    ORDER BY (verification_status='verified') DESC,id DESC");
$documentStmt->execute([$customerId]);
$availableDocuments = [];
foreach ($documentStmt->fetchAll() as $document) $availableDocuments[$document['document_type']] = $document['verification_status'];
$hasIdentityDocument = isset($availableDocuments['identity']) || isset($availableDocuments['passport']);
$hasLicenceDocument = isset($availableDocuments['driving_license']);
$documentsReady = $hasIdentityDocument && $hasLicenceDocument;

function saveBookingDocumentImage(array $file,string $prefix,bool $rtl): string {
    if (($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) throw new RuntimeException($rtl?'اختر صورة واضحة للوثيقة المطلوبة.':'Choose a clear image of the required document.');
    if (($file['size']??0)>5*1024*1024) throw new RuntimeException($rtl?'يجب ألا يتجاوز حجم صورة الوثيقة 5 ميجابايت.':'Document image must not exceed 5 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if(!isset($types[$mime])) throw new RuntimeException($rtl?'صيغة الوثيقة يجب أن تكون JPG أو PNG أو WEBP.':'Document must be JPG, PNG or WEBP.');
    $directory=private_upload_directory('customer_documents');
    $filename=$prefix.'_'.bin2hex(random_bytes(12)).'.'.$types[$mime];
    if(!move_uploaded_file($file['tmp_name'],$directory.'/'.$filename)) throw new RuntimeException($rtl?'تعذر حفظ صورة الوثيقة.':'Could not save document image.');
    return private_relative_path('customer_documents',$filename);
}

$branches = $pdo->query('SELECT id,name_ar,name_en FROM branches WHERE status=1 ORDER BY id')->fetchAll();
$extras = $pdo->query('SELECT id,name_ar,name_en,description_ar,description_en,price,pricing_method FROM extras WHERE status=1 ORDER BY id')->fetchAll();
$settings = app_settings($pdo);
$currency = in_array($settings['default_currency'] ?? 'USD', ['USD','SAR','YER','AED'], true) ? $settings['default_currency'] : 'USD';
$taxRate = max(0.0, min(100.0, (float) ($settings['tax_rate'] ?? 0)));
$minimumAge = max((int) $car['minimum_driver_age'], (int) ($settings['minimum_driver_age'] ?? 21));
if (empty($_SESSION['booking_csrf'])) {
    $_SESSION['booking_csrf'] = bin2hex(random_bytes(32));
}

$errors = [];
$pickupAt = $_POST['pickup_at'] ?? date('Y-m-d\TH:i', strtotime('+1 day 09:00'));
$returnAt = $_POST['return_at'] ?? date('Y-m-d\TH:i', strtotime('+2 days 09:00'));
$pickupBranchId = (int) ($_POST['pickup_branch_id'] ?? $car['branch_id']);
$returnBranchId = (int) ($_POST['return_branch_id'] ?? $car['branch_id']);
$notes = trim($_POST['customer_notes'] ?? '');
$selectedExtras = is_array($_POST['extras'] ?? null) ? $_POST['extras'] : [];
$customerFullName = trim($_POST['customer_full_name'] ?? trim(($profile['first_name']??'').' '.($profile['last_name']??'')));
$customerEmail = strtolower(trim($_POST['customer_email'] ?? ($profile['email']??'')));
$customerPhone = trim($_POST['customer_phone'] ?? ($profile['phone']??''));
$identityNumber = trim($_POST['identity_number'] ?? '');
$identityExpires = $_POST['identity_expires_at'] ?? '';
$licenceNumber = trim($_POST['licence_number'] ?? '');
$licenceExpires = $_POST['licence_expires_at'] ?? '';
$storedDocumentPaths = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['booking_csrf'], $_POST['csrf_token'] ?? '')) {
        $errors[] = $rtl ? 'انتهت صلاحية الطلب، أعد تحميل الصفحة.' : 'The request expired. Please reload the page.';
    }
    if (mb_strlen($customerFullName) < 3 || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL) || mb_strlen(preg_replace('/\D+/','',$customerPhone)) < 6) {
        $errors[] = $rtl ? 'أدخل الاسم الكامل والبريد الإلكتروني ورقم جوال صحيحًا.' : 'Enter a full name, valid email and phone number.';
    }
    if (!$hasIdentityDocument) {
        if ($identityNumber==='' || $identityExpires==='' || strtotime($identityExpires)<=time() || ($_FILES['identity_front']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) {
            $errors[] = $rtl?'ارفع هوية أو جوازًا ساريًا وأدخل رقمه وتاريخ انتهائه.':'Upload a valid ID/passport with its number and expiry.';
        }
    }
    if (!$hasLicenceDocument) {
        if ($licenceNumber==='' || $licenceExpires==='' || strtotime($licenceExpires)<=time() || ($_FILES['licence_front']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) {
            $errors[] = $rtl?'ارفع رخصة قيادة سارية وأدخل رقمها وتاريخ انتهائها.':'Upload a valid driving licence with its number and expiry.';
        }
    }

    $pickupDate = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $pickupAt) ?: null;
    $returnDate = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $returnAt) ?: null;
    if (!$pickupDate || !$returnDate || $returnDate <= $pickupDate) {
        $errors[] = $rtl ? 'تاريخ التسليم يجب أن يكون بعد تاريخ الاستلام.' : 'Return date must be after pickup date.';
    } elseif ($pickupDate < new DateTimeImmutable('now')) {
        $errors[] = $rtl ? 'لا يمكن اختيار موعد استلام في الماضي.' : 'Pickup date cannot be in the past.';
    }

    $validBranchIds = array_map(static fn(array $branch): int => (int) $branch['id'], $branches);
    if (!in_array($pickupBranchId, $validBranchIds, true) || !in_array($returnBranchId, $validBranchIds, true)) {
        $errors[] = $rtl ? 'الفرع المحدد غير صحيح.' : 'The selected branch is invalid.';
    }

    if (!$errors && $pickupDate && $returnDate && !empty($profile['date_of_birth'])) {
        $ageAtPickup = (new DateTimeImmutable($profile['date_of_birth']))->diff($pickupDate)->y;
        if ($ageAtPickup < $minimumAge) $errors[] = $rtl ? 'العمر المطلوب لاستئجار هذه السيارة هو '.$minimumAge.' سنة على الأقل.' : 'The minimum driver age for this car is '.$minimumAge.'.';
    }

    if (!$errors && $pickupDate && $returnDate) {
        $seconds = $returnDate->getTimestamp() - $pickupDate->getTimestamp();
        $rentalDays = max(1, (int) ceil($seconds / 86400));
        $baseAmount = round($rentalDays * (float) $car['daily_price'], 2);
        $depositAmount = round((float) $car['deposit_amount'], 2);
        $calculatedExtras = [];
        $extrasAmount = 0.0;
        foreach ($extras as $extra) {
            $quantity = max(0, min(10, (int) ($selectedExtras[$extra['id']] ?? 0)));
            if ($quantity === 0) continue;
            $unitPrice = (float) $extra['price'];
            $lineTotal = $extra['pricing_method'] === 'per_day'
                ? $unitPrice * $quantity * $rentalDays
                : $unitPrice * $quantity;
            $lineTotal = round($lineTotal, 2);
            $extrasAmount += $lineTotal;
            $calculatedExtras[] = ['id'=>(int)$extra['id'],'quantity'=>$quantity,'unit_price'=>$unitPrice,'total'=>$lineTotal];
        }
        $extrasAmount = round($extrasAmount, 2);
        $taxAmount = round(($baseAmount + $extrasAmount) * $taxRate / 100, 2);
        $totalAmount = round($baseAmount + $extrasAmount + $taxAmount, 2);
        $initialStatus = ($settings['booking_auto_confirm'] ?? '0') === '1' ? 'confirmed' : 'pending';

        try {
            $pdo->beginTransaction();
            $lockStmt = $pdo->prepare("SELECT id FROM cars WHERE id=? AND status IN ('available','reserved','rented') FOR UPDATE");
            $lockStmt->execute([$carId]);
            if (!$lockStmt->fetchColumn()) {
                throw new RuntimeException($rtl ? 'السيارة لم تعد متاحة.' : 'The car is no longer available.');
            }

            $overlapStmt = $pdo->prepare("SELECT COUNT(*) FROM bookings
                WHERE car_id=? AND status NOT IN ('rejected','cancelled','no_show')
                AND pickup_at < ? AND return_at > ?");
            $overlapStmt->execute([
                $carId,
                $returnDate->format('Y-m-d H:i:s'),
                $pickupDate->format('Y-m-d H:i:s')
            ]);
            if ((int) $overlapStmt->fetchColumn() > 0) {
                throw new RuntimeException($rtl ? 'السيارة محجوزة خلال الفترة المحددة، اختر موعدًا آخر.' : 'The car is already booked during this period.');
            }

            if (!$hasIdentityDocument) {
                $identityPath = saveBookingDocumentImage($_FILES['identity_front']??[],'identity',$rtl);
                $storedDocumentPaths[] = $identityPath;
                $pdo->prepare("INSERT INTO customer_documents(customer_id,document_type,document_number,expires_at,front_image,verification_status,created_at,updated_at) VALUES(?,'identity',?,?,?,'pending',NOW(),NOW())")
                    ->execute([$customerId,$identityNumber,$identityExpires,$identityPath]);
            }
            if (!$hasLicenceDocument) {
                $licencePath = saveBookingDocumentImage($_FILES['licence_front']??[],'licence',$rtl);
                $storedDocumentPaths[] = $licencePath;
                $pdo->prepare("INSERT INTO customer_documents(customer_id,document_type,document_number,expires_at,front_image,verification_status,created_at,updated_at) VALUES(?,'driving_license',?,?,?,'pending',NOW(),NOW())")
                    ->execute([$customerId,$licenceNumber,$licenceExpires,$licencePath]);
            }

            do {
                $bookingNumber = 'CR-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                $numberStmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE booking_number=?');
                $numberStmt->execute([$bookingNumber]);
            } while ((int) $numberStmt->fetchColumn() > 0);

            $insertStmt = $pdo->prepare("INSERT INTO bookings
                (booking_number,customer_id,customer_name,customer_email,customer_phone,car_id,pickup_branch_id,return_branch_id,pickup_at,return_at,
                 pricing_type,rental_days,base_amount,extras_amount,discount_amount,tax_amount,deposit_amount,
                 total_amount,currency_code,status,customer_notes,created_at,updated_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,'daily',?,?,?,0,?,?,?,?,?,?,NOW(),NOW())");
            $insertStmt->execute([
                $bookingNumber, $customerId, $customerFullName, $customerEmail, $customerPhone, $carId, $pickupBranchId, $returnBranchId,
                $pickupDate->format('Y-m-d H:i:s'), $returnDate->format('Y-m-d H:i:s'),
                $rentalDays, $baseAmount, $extrasAmount, $taxAmount, $depositAmount, $totalAmount, $currency, $initialStatus, $notes !== '' ? $notes : null
            ]);
            $bookingId = (int) $pdo->lastInsertId();
            if ($calculatedExtras) {
                $extraStmt = $pdo->prepare('INSERT INTO booking_extras(booking_id,extra_id,quantity,unit_price,total_price) VALUES(?,?,?,?,?)');
                foreach ($calculatedExtras as $selected) {
                    $extraStmt->execute([$bookingId,$selected['id'],$selected['quantity'],$selected['unit_price'],$selected['total']]);
                }
            }
            $pdo->prepare("INSERT INTO booking_status_logs (booking_id,old_status,new_status,notes,changed_by,created_at)
                VALUES (?,NULL,?,?,?,NOW())")
                ->execute([$bookingId, $initialStatus, $rtl ? 'تم إنشاء الحجز بواسطة العميل' : 'Booking created by customer', $_SESSION['customer_user_id']]);
            $pdo->commit();

            unset($_SESSION['booking_csrf']);
            header('Location: customer/payment.php?booking_id=' . $bookingId . '&created=1');
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($storedDocumentPaths as $storedPath) {
                $absolutePath = __DIR__.'/'.ltrim($storedPath,'/');
                if (is_file($absolutePath)) @unlink($absolutePath);
            }
            $errors[] = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : ($rtl ? 'تعذر إنشاء الحجز، حاول مرة أخرى.' : 'Could not create the booking. Please try again.');
        }
    }
}

$name = $rtl ? $car['brand_ar'] . ' ' . $car['model_ar'] : $car['brand_en'] . ' ' . $car['model_en'];
$siteTitle = $rtl ? 'إتمام الحجز' : 'Complete booking';
$hideSiteFooter = true;
require __DIR__ . '/includes/site_header.php';
?>
<?php if(false): // Legacy two-card layout retained only as a safe fallback during migration. ?>
<section class="py-5 booking-page">
    <div class="container">
        <a class="text-decoration-none" href="car-details.php?id=<?= (int) $car['id'] ?>">← <?= $rtl ? 'العودة لتفاصيل السيارة' : 'Back to car details' ?></a>
        <div class="row g-4 mt-2">
            <div class="col-lg-5 order-lg-2">
                <aside class="details-card booking-summary sticky-lg-top">
                    <?php if ($car['image_path']): ?>
                        <img class="booking-car-image" src="/car_rental_system/<?= e($car['image_path']) ?>" alt="<?= e($name) ?>">
                    <?php else: ?><div class="booking-car-placeholder">🚗</div><?php endif; ?>
                    <h2 class="h4 fw-bold mt-3"><?= e($name) ?></h2>
                    <div class="d-flex justify-content-between py-2 border-bottom"><span><?= $rtl ? 'السعر اليومي' : 'Daily price' ?></span><strong><span id="dailyPrice"><?= number_format((float) $car['daily_price'], 2, '.', '') ?></span> <?=e($currency)?></strong></div>
                    <div class="d-flex justify-content-between py-2 border-bottom"><span><?= $rtl ? 'عدد الأيام' : 'Rental days' ?></span><strong id="daysPreview">1</strong></div>
                    <div class="d-flex justify-content-between py-2 border-bottom"><span><?= $rtl ? 'الإضافات' : 'Extras' ?></span><strong><span id="extrasPreview">0.00</span> <?=e($currency)?></strong></div>
                    <div class="d-flex justify-content-between py-2 border-bottom"><span><?= $rtl ? 'الضريبة' : 'Tax' ?> (<?=number_format($taxRate,2)?>%)</span><strong><span id="taxPreview">0.00</span> <?=e($currency)?></strong></div>
                    <div class="d-flex justify-content-between py-3"><span class="fw-bold"><?= $rtl ? 'الإجمالي' : 'Total' ?></span><strong class="price"><span id="totalPreview"><?= number_format((float) $car['daily_price'], 2, '.', '') ?></span> <?=e($currency)?></strong></div>
                    <div class="small text-secondary"><?= $rtl ? 'مبلغ التأمين المسترد:' : 'Refundable deposit:' ?> <?= number_format((float) $car['deposit_amount'], 2) ?> <?= e($currency) ?></div>
                </aside>
            </div>
            <div class="col-lg-7 order-lg-1">
                <div class="details-card">
                    <h1 class="h3 fw-bold mb-2"><?= $rtl ? 'أكمل بيانات الحجز' : 'Complete your booking' ?></h1>
                    <p class="text-secondary mb-4"><?= $rtl ? 'راجع المواعيد والفروع قبل إرسال الطلب.' : 'Review dates and branches before submitting.' ?></p>
                    <?php foreach (array_unique($errors) as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
                    <form method="post" id="bookingForm">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['booking_csrf']) ?>">
                        <input type="hidden" name="car_id" value="<?= (int) $car['id'] ?>">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label fw-bold"><?= $rtl ? 'موعد الاستلام' : 'Pickup date and time' ?></label><input class="form-control" id="pickupAt" type="datetime-local" name="pickup_at" value="<?= e($pickupAt) ?>" required></div>
                            <div class="col-md-6"><label class="form-label fw-bold"><?= $rtl ? 'موعد التسليم' : 'Return date and time' ?></label><input class="form-control" id="returnAt" type="datetime-local" name="return_at" value="<?= e($returnAt) ?>" required></div>
                            <div class="col-md-6"><label class="form-label fw-bold"><?= $rtl ? 'فرع الاستلام' : 'Pickup branch' ?></label><select class="form-select" name="pickup_branch_id" required><?php foreach ($branches as $branch): ?><option value="<?= (int) $branch['id'] ?>" <?= $pickupBranchId === (int) $branch['id'] ? 'selected' : '' ?>><?= e($rtl ? $branch['name_ar'] : $branch['name_en']) ?></option><?php endforeach; ?></select></div>
                            <div class="col-md-6"><label class="form-label fw-bold"><?= $rtl ? 'فرع التسليم' : 'Return branch' ?></label><select class="form-select" name="return_branch_id" required><?php foreach ($branches as $branch): ?><option value="<?= (int) $branch['id'] ?>" <?= $returnBranchId === (int) $branch['id'] ? 'selected' : '' ?>><?= e($rtl ? $branch['name_ar'] : $branch['name_en']) ?></option><?php endforeach; ?></select></div>
                            <?php if ($extras): ?><div class="col-12"><hr><h2 class="h5 fw-bold mb-3"><?= $rtl ? 'خدمات إضافية — اختيارية' : 'Optional extras' ?></h2><div class="row g-3"><?php foreach ($extras as $extra): $quantity=(int)($selectedExtras[$extra['id']]??0); ?><div class="col-md-6"><div class="border rounded-3 p-3 h-100 extra-option" data-price="<?= (float)$extra['price'] ?>" data-method="<?= e($extra['pricing_method']) ?>"><div class="d-flex justify-content-between gap-2"><div><strong><?= e($rtl?$extra['name_ar']:$extra['name_en']) ?></strong><div class="small text-secondary"><?= e($rtl?($extra['description_ar']??''):($extra['description_en']??'')) ?></div></div><div class="text-primary fw-bold"><?= number_format((float)$extra['price'],2) ?></div></div><div class="d-flex align-items-center gap-2 mt-3"><label class="small"><?= $rtl?'الكمية':'Quantity' ?></label><input class="form-control extra-quantity" style="max-width:90px;min-height:38px" type="number" min="0" max="10" name="extras[<?= (int)$extra['id'] ?>]" value="<?= $quantity ?>"></div><div class="small text-secondary mt-2"><?= $extra['pricing_method']==='per_day'?($rtl?'يُحسب لكل يوم':'Charged per day'):($extra['pricing_method']==='quantity'?($rtl?'يُحسب حسب الكمية':'Charged by quantity'):($rtl?'يُحسب مرة لكل حجز':'Charged once per booking')) ?></div></div></div><?php endforeach; ?></div></div><?php endif; ?>
                            <div class="col-12"><label class="form-label fw-bold"><?= $rtl ? 'ملاحظات إضافية' : 'Additional notes' ?></label><textarea class="form-control" name="customer_notes" rows="4" maxlength="1000"><?= e($notes) ?></textarea></div>
                             <div class="col-12"><div class="alert alert-light border small mb-0"><?php if(($settings['booking_auto_confirm']??'0')==='1'):?><?= $rtl ? 'سيتم تأكيد الحجز تلقائيًا إذا كانت الفترة متاحة.' : 'The booking will be confirmed automatically when the period is available.' ?><?php else:?><?= $rtl ? 'إرسال الطلب لا يعني تأكيد الحجز. ستظهر حالته في صفحة حجوزاتي بعد مراجعته.' : 'Submitting does not confirm the booking. Track its status under My bookings.' ?><?php endif;?></div></div>
                            <div class="col-12"><button class="btn btn-primary btn-lg w-100" type="submit"><?= $rtl ? 'إرسال طلب الحجز' : 'Submit booking request' ?></button></div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>
<section class="booking-page booking-page-single"><div class="container"><div class="booking-panel">
    <header class="booking-panel-head"><div><a href="cars.php" class="booking-back">← <?=$rtl?'العودة للسيارات':'Back to cars'?></a><span class="booking-step"><?=$rtl?'إتمام الحجز':'COMPLETE BOOKING'?></span><h1><?=$rtl?'رحلتك تبدأ من هنا':'Your journey starts here'?></h1><p><?=$rtl?'راجع بياناتك وحدد تفاصيل الاستلام ثم أرسل الطلب.':'Review your details, choose pickup preferences and submit.'?></p></div><div class="booking-secure"><span>✓</span><?=$rtl?'بياناتك محمية':'Secure details'?></div></header>
    <?php foreach(array_unique($errors) as $error):?><div class="alert alert-danger booking-error"><?=e($error)?></div><?php endforeach;?>
    <form method="post" enctype="multipart/form-data" id="bookingForm"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['booking_csrf'])?>"><input type="hidden" name="car_id" value="<?=(int)$car['id']?>">
        <div class="booking-layout"><aside class="booking-vehicle"><?php if($car['image_path']):?><img class="booking-car-image" src="/car_rental_system/<?=e($car['image_path'])?>" alt="<?=e($name)?>"><?php else:?><div class="booking-car-placeholder">🚗</div><?php endif;?><div class="booking-vehicle-title"><div><span><?=$rtl?'السيارة المختارة':'Selected car'?></span><h2><?=e($name)?></h2></div><strong><span id="dailyPrice"><?=number_format((float)$car['daily_price'],2,'.','')?></span> <small><?=e($currency)?> / <?=$rtl?'يوم':'day'?></small></strong></div><div class="booking-totals"><div><span><?=$rtl?'الأيام':'Days'?></span><strong id="daysPreview">1</strong></div><div><span><?=$rtl?'الإضافات':'Extras'?></span><strong><span id="extrasPreview">0.00</span> <?=e($currency)?></strong></div><div><span><?=$rtl?'الضريبة':'Tax'?> <?=number_format($taxRate,0)?>%</span><strong><span id="taxPreview">0.00</span> <?=e($currency)?></strong></div><div class="is-total"><span><?=$rtl?'الإجمالي':'Total'?></span><strong><span id="totalPreview"><?=number_format((float)$car['daily_price'],2,'.','')?></span> <?=e($currency)?></strong></div></div><p class="booking-deposit"><?=$rtl?'تأمين مسترد':'Refundable deposit'?>: <?=number_format((float)$car['deposit_amount'],2)?> <?=e($currency)?></p></aside>
            <div class="booking-form-area"><div class="booking-section-title"><span>01</span><div><h2><?=$rtl?'بيانات المستأجر':'Renter details'?></h2><p><?=$rtl?'معبأة من حسابك ويمكنك مراجعتها قبل الإرسال.':'Prefilled from your account and ready to review.'?></p></div></div><div class="row g-2 booking-fields"><div class="col-md-5"><label class="form-label"><?=$rtl?'الاسم الكامل':'Full name'?></label><input class="form-control" name="customer_full_name" value="<?=e($customerFullName)?>" autocomplete="name" required></div><div class="col-md-4"><label class="form-label"><?=$rtl?'البريد الإلكتروني':'Email'?></label><input class="form-control" type="email" name="customer_email" value="<?=e($customerEmail)?>" autocomplete="email" required></div><div class="col-md-3"><label class="form-label"><?=$rtl?'رقم الجوال':'Phone'?></label><input class="form-control" name="customer_phone" value="<?=e($customerPhone)?>" autocomplete="tel" required></div></div>
                <div class="booking-documents <?=$documentsReady?'is-ready':''?>"><div class="booking-section-title"><span>02</span><div><h2><?=$rtl?'الوثائق المطلوبة':'Required documents'?></h2><p><?=$documentsReady?($rtl?'وثائقك محفوظة وصالحة لهذا الحجز.':'Your saved documents are valid for this booking.'):($rtl?'مطلوبة مرة واحدة، ثم نعيد استخدامها في الحجوزات القادمة.':'Required once and reused for future bookings.')?></p></div></div><?php if($documentsReady):?><div class="booking-documents-ready"><svg viewBox="0 0 24 24"><path d="M5 12l4 4L19 6"/><circle cx="12" cy="12" r="9"/></svg><span><?=$rtl?'تم العثور على الهوية ورخصة القيادة — يمكنك المتابعة.':'ID and driving licence found — you can continue.'?></span><a href="customer/documents.php"><?=$rtl?'عرض':'View'?></a></div><?php else:?><div class="booking-document-grid"><?php if(!$hasIdentityDocument):?><div class="booking-document-item"><strong><?=$rtl?'الهوية أو الجواز':'ID or passport'?></strong><div><label><?=$rtl?'رقم الوثيقة':'Document number'?></label><input class="form-control" name="identity_number" value="<?=e($identityNumber)?>" required></div><div><label><?=$rtl?'تاريخ الانتهاء':'Expiry date'?></label><input class="form-control" type="date" name="identity_expires_at" value="<?=e($identityExpires)?>" required></div><div class="is-file"><label><?=$rtl?'صورة واضحة للوجه الأمامي':'Clear front image'?></label><input class="form-control" type="file" name="identity_front" accept="image/jpeg,image/png,image/webp" required></div></div><?php endif;?><?php if(!$hasLicenceDocument):?><div class="booking-document-item"><strong><?=$rtl?'رخصة القيادة':'Driving licence'?></strong><div><label><?=$rtl?'رقم الرخصة':'Licence number'?></label><input class="form-control" name="licence_number" value="<?=e($licenceNumber)?>" required></div><div><label><?=$rtl?'تاريخ الانتهاء':'Expiry date'?></label><input class="form-control" type="date" name="licence_expires_at" value="<?=e($licenceExpires)?>" required></div><div class="is-file"><label><?=$rtl?'صورة واضحة للوجه الأمامي':'Clear front image'?></label><input class="form-control" type="file" name="licence_front" accept="image/jpeg,image/png,image/webp" required></div></div><?php endif;?></div><p class="booking-document-note">🔒 <?=$rtl?'تُحفظ الصور في مساحة خاصة ولا تظهر للعامة. الحد الأقصى 5MB للصورة.':'Images are privately stored. Maximum 5 MB per image.'?></p><?php endif;?></div>
                <div class="booking-section-title booking-section-spaced"><span>03</span><div><h2><?=$rtl?'تفاصيل الرحلة':'Trip details'?></h2></div></div><div class="row g-2 booking-fields"><div class="col-md-6"><label class="form-label"><?=$rtl?'موعد الاستلام':'Pickup date'?></label><input class="form-control" id="pickupAt" type="datetime-local" name="pickup_at" value="<?=e($pickupAt)?>" required></div><div class="col-md-6"><label class="form-label"><?=$rtl?'موعد التسليم':'Return date'?></label><input class="form-control" id="returnAt" type="datetime-local" name="return_at" value="<?=e($returnAt)?>" required></div><div class="col-md-6"><label class="form-label"><?=$rtl?'فرع الاستلام':'Pickup branch'?></label><select class="form-select" name="pickup_branch_id" required><?php foreach($branches as $branch):?><option value="<?=(int)$branch['id']?>" <?=$pickupBranchId===(int)$branch['id']?'selected':''?>><?=e($rtl?$branch['name_ar']:$branch['name_en'])?></option><?php endforeach;?></select></div><div class="col-md-6"><label class="form-label"><?=$rtl?'فرع التسليم':'Return branch'?></label><select class="form-select" name="return_branch_id" required><?php foreach($branches as $branch):?><option value="<?=(int)$branch['id']?>" <?=$returnBranchId===(int)$branch['id']?'selected':''?>><?=e($rtl?$branch['name_ar']:$branch['name_en'])?></option><?php endforeach;?></select></div></div>
                <?php if($extras):?><div class="booking-extras"><div class="booking-section-title"><span>04</span><div><h2><?=$rtl?'إضافات اختيارية':'Optional extras'?></h2></div></div><div class="booking-extras-list"><?php foreach($extras as $extra):$quantity=(int)($selectedExtras[$extra['id']]??0);?><label class="extra-option" data-price="<?=(float)$extra['price']?>" data-method="<?=e($extra['pricing_method'])?>"><span><strong><?=e($rtl?$extra['name_ar']:$extra['name_en'])?></strong><small><?=number_format((float)$extra['price'],2)?> <?=e($currency)?></small></span><input class="form-control extra-quantity" type="number" min="0" max="10" name="extras[<?=(int)$extra['id']?>]" value="<?=$quantity?>" aria-label="<?=$rtl?'الكمية':'Quantity'?>"></label><?php endforeach;?></div></div><?php endif;?>
                <div class="booking-finish"><div><label class="form-label"><?=$rtl?'ملاحظة اختيارية':'Optional note'?></label><input class="form-control" name="customer_notes" maxlength="1000" value="<?=e($notes)?>" placeholder="<?=$rtl?'مثال: وقت وصول الرحلة أو طلب خاص':'Flight arrival time or a special request'?>"></div><button class="btn btn-primary" type="submit"><?=$rtl?'إرسال طلب الحجز':'Submit booking request'?></button></div><p class="booking-policy"><?=($settings['booking_auto_confirm']??'0')==='1'?($rtl?'سيُؤكد الحجز تلقائيًا عند توفر الفترة.':'Booking confirms automatically when available.'):($rtl?'سيظهر الطلب في حجوزاتي بعد إرساله وتتم مراجعته من الفريق.':'Your request will appear in My bookings for review.')?></p>
            </div></div>
    </form>
</div></div></section>
<script>
(() => {
    const pickup = document.getElementById('pickupAt');
    const returned = document.getElementById('returnAt');
    const price = Number(document.getElementById('dailyPrice').textContent);
    const days = document.getElementById('daysPreview');
    const total = document.getElementById('totalPreview');
    const extrasTotal = document.getElementById('extrasPreview');
    const taxTotal = document.getElementById('taxPreview');
    const taxRate = <?=json_encode($taxRate, JSON_THROW_ON_ERROR)?>;
    const extraOptions = [...document.querySelectorAll('.extra-option')];
    document.querySelectorAll('.booking-document-item input[type="file"]').forEach((input, index) => {
        input.classList.add('booking-file-native');
        input.id = input.id || `bookingDocument${index + 1}`;
        const previousLabel = input.previousElementSibling;
        if (previousLabel) previousLabel.classList.add('booking-document-label');
        const picker = document.createElement('label');
        picker.className = 'booking-file-control';
        picker.htmlFor = input.id;
        picker.innerHTML = `<span class="booking-file-action"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14v4a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg><?= $rtl ? 'اختر صورة' : 'Choose image' ?></span><small><?= $rtl ? 'لم يتم اختيار صورة' : 'No image selected' ?></small>`;
        input.insertAdjacentElement('afterend', picker);
        input.addEventListener('change', () => {
            picker.querySelector('small').textContent = input.files?.[0]?.name || <?=json_encode($rtl ? 'لم يتم اختيار صورة' : 'No image selected', JSON_UNESCAPED_UNICODE)?>;
            picker.classList.toggle('has-file', Boolean(input.files?.length));
        });
    });
    const now = new Date(); now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    pickup.min = now.toISOString().slice(0, 16);
    function calculate() {
        const start = new Date(pickup.value); const end = new Date(returned.value);
        const count = Math.max(1, Math.ceil((end - start) / 86400000) || 1);
        let extras = 0;
        extraOptions.forEach(option => {
            const quantity = Math.max(0, Math.min(10, Number(option.querySelector('.extra-quantity').value) || 0));
            const line = Number(option.dataset.price) * quantity * (option.dataset.method === 'per_day' ? count : 1);
            extras += line;
        });
        days.textContent = count;
        extrasTotal.textContent = extras.toFixed(2);
        const subtotal = (count * price) + extras;
        const tax = subtotal * taxRate / 100;
        taxTotal.textContent = tax.toFixed(2);
        total.textContent = (subtotal + tax).toFixed(2);
        if (pickup.value) returned.min = pickup.value;
    }
    pickup.addEventListener('change', calculate); returned.addEventListener('change', calculate);
    document.querySelectorAll('.extra-quantity').forEach(input => input.addEventListener('input', calculate));
    calculate();
})();
</script>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
