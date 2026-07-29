<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2).'/app/middleware/auth.php';
require_once dirname(__DIR__, 2).'/config/database.php';

$canManage = ($_SESSION['admin_role'] ?? '') === 'super_admin'
    || in_array('payments.manage', $_SESSION['admin_permissions'] ?? [], true);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManage) {
        http_response_code(403);
        exit('ليس لديك صلاحية لإدارة وسائل الدفع.');
    }
    if (!hash_equals($_SESSION['csrf_token'] ?? '', (string) ($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'انتهت صلاحية الطلب، أعد المحاولة.';
    }

    $id = filter_input(INPUT_POST, 'wallet_id', FILTER_VALIDATE_INT) ?: null;
    $nameAr = trim((string) ($_POST['name_ar'] ?? ''));
    $nameEn = trim((string) ($_POST['name_en'] ?? ''));
    $code = strtolower(trim((string) ($_POST['code'] ?? '')));
    $code = preg_replace('/[^a-z0-9_-]/', '', $code) ?? '';
    $accountHolder = trim((string) ($_POST['account_holder'] ?? ''));
    $accountNumber = trim((string) ($_POST['account_number'] ?? ''));
    $instructionsAr = trim((string) ($_POST['instructions_ar'] ?? ''));
    $instructionsEn = trim((string) ($_POST['instructions_en'] ?? ''));
    $sortOrder = max(0, min(999, (int) ($_POST['sort_order'] ?? 0)));
    $status = isset($_POST['status']) ? 1 : 0;

    if ($nameAr === '' || $nameEn === '' || $code === '') {
        $errors[] = 'اسم المحفظة بالعربية والإنجليزية والرمز مطلوبة.';
    }
    if ($accountHolder === '' || $accountNumber === '') {
        $errors[] = 'اسم صاحب الحساب ورقم الحساب مطلوبان.';
    }

    $logoPath = null;
    if ($id) {
        $currentStatement = $pdo->prepare('SELECT logo_path FROM payment_methods WHERE id=? AND is_manual_wallet=1');
        $currentStatement->execute([$id]);
        $logoPath = $currentStatement->fetchColumn() ?: null;
        if (!$logoPath) {
            $errors[] = 'المحفظة المطلوبة غير موجودة.';
        }
    }

    $uploadedLogo = $_FILES['logo'] ?? null;
    if ($uploadedLogo && ($uploadedLogo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($uploadedLogo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errors[] = 'فشل رفع شعار المحفظة.';
        } elseif ((int) ($uploadedLogo['size'] ?? 0) > 2 * 1024 * 1024) {
            $errors[] = 'حجم الشعار يجب ألا يتجاوز 2 ميجابايت.';
        } elseif (!is_uploaded_file((string) ($uploadedLogo['tmp_name'] ?? ''))) {
            $errors[] = 'ملف الشعار غير صالح.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($uploadedLogo['tmp_name']);
            $types = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/webp'=>'webp'];
            if (!isset($types[$mime])) {
                $errors[] = 'صيغة الشعار يجب أن تكون JPG أو PNG أو WEBP.';
            } else {
                $directory = dirname(__DIR__, 2).'/public/assets/images/wallets';
                if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                    $errors[] = 'تعذر إنشاء مجلد شعارات المحافظ.';
                } else {
                    $filename = 'wallet_'.($code ?: 'method').'_'.bin2hex(random_bytes(5)).'.'.$types[$mime];
                    if (!move_uploaded_file($uploadedLogo['tmp_name'], $directory.'/'.$filename)) {
                        $errors[] = 'تعذر حفظ شعار المحفظة.';
                    } else {
                        $logoPath = 'public/assets/images/wallets/'.$filename;
                    }
                }
            }
        }
    }
    if (!$id && !$logoPath) {
        $errors[] = 'شعار المحفظة مطلوب عند الإضافة.';
    }

    if (!$errors) {
        try {
            if ($id) {
                $statement = $pdo->prepare(
                    "UPDATE payment_methods
                     SET name_ar=?,name_en=?,code=?,logo_path=?,account_holder=?,account_number=?,
                         instructions_ar=?,instructions_en=?,sort_order=?,status=?,is_manual_wallet=1,updated_at=NOW()
                     WHERE id=? AND is_manual_wallet=1"
                );
                $statement->execute([
                    $nameAr,$nameEn,$code,$logoPath,$accountHolder,$accountNumber,
                    $instructionsAr ?: null,$instructionsEn ?: null,$sortOrder,$status,$id,
                ]);
                $message = 'تم تحديث بيانات المحفظة.';
            } else {
                $statement = $pdo->prepare(
                    "INSERT INTO payment_methods
                        (name_ar,name_en,code,logo_path,account_holder,account_number,is_manual_wallet,
                         sort_order,instructions_ar,instructions_en,status,created_at,updated_at)
                     VALUES (?,?,?,?,?,?,1,?,?,?,?,NOW(),NOW())"
                );
                $statement->execute([
                    $nameAr,$nameEn,$code,$logoPath,$accountHolder,$accountNumber,$sortOrder,
                    $instructionsAr ?: null,$instructionsEn ?: null,$status,
                ]);
                $message = 'تمت إضافة المحفظة.';
            }
            $_SESSION['flash'] = ['type'=>'success', 'message'=>$message];
            header('Location: index.php');
            exit;
        } catch (PDOException $exception) {
            $errors[] = (string) $exception->getCode() === '23000'
                ? 'رمز المحفظة مستخدم مسبقًا.'
                : 'تعذر حفظ بيانات المحفظة.';
        }
    }
}

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editWallet = null;
if ($editId) {
    $editStatement = $pdo->prepare('SELECT * FROM payment_methods WHERE id=? AND is_manual_wallet=1');
    $editStatement->execute([$editId]);
    $editWallet = $editStatement->fetch() ?: null;
}

$wallets = $pdo->query(
    'SELECT pm.*,(SELECT COUNT(*) FROM payments p WHERE p.payment_method_id=pm.id) payment_count
     FROM payment_methods pm
     WHERE pm.is_manual_wallet=1
     ORDER BY pm.sort_order,pm.id'
)->fetchAll();

$form = [
    'id' => $editWallet['id'] ?? '',
    'name_ar' => $_POST['name_ar'] ?? ($editWallet['name_ar'] ?? ''),
    'name_en' => $_POST['name_en'] ?? ($editWallet['name_en'] ?? ''),
    'code' => $_POST['code'] ?? ($editWallet['code'] ?? ''),
    'account_holder' => $_POST['account_holder'] ?? ($editWallet['account_holder'] ?? 'ابراهيم صالح'),
    'account_number' => $_POST['account_number'] ?? ($editWallet['account_number'] ?? '782246886'),
    'instructions_ar' => $_POST['instructions_ar'] ?? ($editWallet['instructions_ar'] ?? 'حوّل مبلغ الحجز إلى الحساب الموضح ثم أرفق سند التحويل.'),
    'instructions_en' => $_POST['instructions_en'] ?? ($editWallet['instructions_en'] ?? 'Transfer the booking amount to the shown account, then upload the receipt.'),
    'sort_order' => $_POST['sort_order'] ?? ($editWallet['sort_order'] ?? ((count($wallets) + 1) * 10)),
    'status' => $_SERVER['REQUEST_METHOD'] === 'POST' ? isset($_POST['status']) : (bool) ($editWallet['status'] ?? true),
    'logo_path' => $editWallet['logo_path'] ?? '',
];

$pageTitle = 'وسائل الدفع';
require dirname(__DIR__).'/includes/header.php';
?>
<?php if (!empty($_SESSION['flash'])): ?>
    <div class="alert alert-<?=h($_SESSION['flash']['type'])?>"><?=h($_SESSION['flash']['message'])?></div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>
<?php foreach (array_unique($errors) as $error): ?><div class="alert alert-danger"><?=h($error)?></div><?php endforeach; ?>

<div class="admin-payment-head">
    <div><span>إعدادات التحويل اليدوي</span><h2>المحافظ المتاحة للعملاء</h2><p>تحكم في الشعار وبيانات الحساب وترتيب الظهور في صفحة الدفع.</p></div>
    <?php if ($editWallet): ?><a class="btn btn-outline-primary" href="index.php">إضافة محفظة جديدة</a><?php endif; ?>
</div>

<div class="admin-wallet-layout <?=$canManage?'':'is-view-only'?>">
    <section class="admin-wallet-list">
        <?php foreach ($wallets as $wallet): ?>
            <article class="admin-wallet-card">
                <div class="admin-wallet-logo">
                    <?php if ($wallet['logo_path']): ?><img src="/car_rental_system/<?=h($wallet['logo_path'])?>" alt="<?=h($wallet['name_ar'])?>"><?php endif; ?>
                </div>
                <div class="admin-wallet-copy">
                    <div><h3><?=h($wallet['name_ar'])?></h3><span><?=h($wallet['name_en'])?></span></div>
                    <span class="wallet-state <?=$wallet['status']?'is-active':'is-disabled'?>"><?=$wallet['status']?'مفعّلة':'متوقفة'?></span>
                    <dl><div><dt>صاحب الحساب</dt><dd><?=h($wallet['account_holder']?:'—')?></dd></div><div><dt>رقم الحساب</dt><dd dir="ltr"><?=h($wallet['account_number']?:'—')?></dd></div></dl>
                    <div class="admin-wallet-meta"><span><?=(int)$wallet['payment_count']?> عملية دفع</span><span>الترتيب: <?=(int)$wallet['sort_order']?></span></div>
                </div>
                <?php if ($canManage): ?><a class="admin-wallet-edit" href="?edit=<?=(int)$wallet['id']?>">تعديل</a><?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?php if (!$wallets): ?><div class="card"><div class="card-body text-center text-secondary py-5">لا توجد محافظ حتى الآن.</div></div><?php endif; ?>
    </section>

    <?php if ($canManage): ?>
        <aside class="admin-wallet-form-card">
            <div class="admin-wallet-form-head"><span><?=$editWallet?'تعديل المحفظة':'محفظة جديدة'?></span><h3><?=$editWallet?h($editWallet['name_ar']):'إضافة وسيلة دفع'?></h3></div>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?=h($_SESSION['csrf_token'])?>">
                <input type="hidden" name="wallet_id" value="<?=h((string)$form['id'])?>">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">الاسم بالعربية</label><input class="form-control" name="name_ar" value="<?=h((string)$form['name_ar'])?>" maxlength="100" required></div>
                    <div class="col-md-6"><label class="form-label">الاسم بالإنجليزية</label><input class="form-control" name="name_en" value="<?=h((string)$form['name_en'])?>" maxlength="100" required dir="ltr"></div>
                    <div class="col-md-6"><label class="form-label">رمز المحفظة</label><input class="form-control" name="code" value="<?=h((string)$form['code'])?>" pattern="[a-z0-9_-]+" maxlength="50" required dir="ltr"></div>
                    <div class="col-md-6"><label class="form-label">ترتيب الظهور</label><input class="form-control" type="number" name="sort_order" min="0" max="999" value="<?=h((string)$form['sort_order'])?>"></div>
                    <div class="col-md-6"><label class="form-label">اسم صاحب الحساب</label><input class="form-control" name="account_holder" value="<?=h((string)$form['account_holder'])?>" maxlength="150" required></div>
                    <div class="col-md-6"><label class="form-label">رقم الحساب</label><input class="form-control" name="account_number" value="<?=h((string)$form['account_number'])?>" maxlength="100" required dir="ltr"></div>
                    <div class="col-12"><label class="form-label">شعار المحفظة</label><input class="form-control" type="file" name="logo" accept="image/jpeg,image/png,image/webp" <?=$editWallet?'':'required'?>><div class="form-text">JPG أو PNG أو WEBP — بحد أقصى 2 MB</div></div>
                    <?php if ($form['logo_path']): ?><div class="col-12"><img class="admin-wallet-current-logo" src="/car_rental_system/<?=h((string)$form['logo_path'])?>" alt=""></div><?php endif; ?>
                    <div class="col-12"><label class="form-label">تعليمات الدفع بالعربية</label><textarea class="form-control" name="instructions_ar" rows="2" maxlength="1000"><?=h((string)$form['instructions_ar'])?></textarea></div>
                    <div class="col-12"><label class="form-label">تعليمات الدفع بالإنجليزية</label><textarea class="form-control" name="instructions_en" rows="2" maxlength="1000" dir="ltr"><?=h((string)$form['instructions_en'])?></textarea></div>
                    <div class="col-12"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="status" value="1" <?=$form['status']?'checked':''?>><span class="form-check-label">إظهار المحفظة للعملاء</span></label></div>
                    <div class="col-12 d-grid"><button class="btn btn-primary btn-lg"><?=$editWallet?'حفظ التعديلات':'إضافة المحفظة'?></button></div>
                </div>
            </form>
        </aside>
    <?php endif; ?>
</div>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
