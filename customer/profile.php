<?php
declare(strict_types=1);

require_once dirname(__DIR__).'/app/middleware/customer_auth.php';
require_once dirname(__DIR__).'/app/helpers/i18n.php';
require_once dirname(__DIR__).'/config/database.php';

$uid = (int)$_SESSION['customer_user_id'];
$rtl = $lang === 'ar';
$errors = [];
$success = '';
$stmt = $pdo->prepare('SELECT u.first_name,u.last_name,u.email,u.phone,u.preferred_language,cp.* FROM users u JOIN customer_profiles cp ON cp.user_id=u.id WHERE u.id=?');
$stmt->execute([$uid]);
$data = $stmt->fetch();
if (!$data) exit($rtl?'ملف العميل غير موجود.':'Customer profile not found.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['public_csrf']??'', $_POST['csrf_token']??'')) $errors[] = $rtl?'الطلب غير صالح.':'Invalid request.';
    $first = trim($_POST['first_name']??'');
    $last = trim($_POST['last_name']??'');
    $phone = trim($_POST['phone']??'');
    $dob = ($_POST['date_of_birth']??'') ?: null;
    $gender = $_POST['gender']??'';
    if ($first==='' || $last==='') $errors[] = $rtl?'الاسم مطلوب.':'Name is required.';
    if ($gender!=='' && !in_array($gender,['male','female'],true)) $errors[] = $rtl?'الجنس غير صحيح.':'Invalid gender.';
    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE users SET first_name=?,last_name=?,phone=NULLIF(?,''),preferred_language=?,updated_at=NOW() WHERE id=?")->execute([$first,$last,$phone,$lang,$uid]);
            $pdo->prepare("UPDATE customer_profiles SET date_of_birth=?,nationality=NULLIF(?,''),gender=NULLIF(?,''),address=NULLIF(?,''),city=NULLIF(?,''),emergency_name=NULLIF(?,''),emergency_phone=NULLIF(?,''),updated_at=NOW() WHERE user_id=?")->execute([$dob,trim($_POST['nationality']??''),$gender,trim($_POST['address']??''),trim($_POST['city']??''),trim($_POST['emergency_name']??''),trim($_POST['emergency_phone']??''),$uid]);
            $pdo->commit();
            $_SESSION['customer_name'] = trim($first.' '.$last);
            $success = $rtl?'تم حفظ بياناتك بنجاح.':'Your details were saved.';
            $stmt->execute([$uid]);
            $data = $stmt->fetch();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $rtl?'رقم الهاتف مستخدم أو تعذر الحفظ.':'Phone is used or save failed.';
        }
    }
}

$initials = mb_substr((string)$data['first_name'],0,1).mb_substr((string)$data['last_name'],0,1);
$siteTitle = $rtl?'الملف الشخصي':'My profile';
$hideSiteFooter = true;
require dirname(__DIR__).'/includes/site_header.php';
?>
<section class="customer-form-page"><div class="container customer-page-shell">
    <div class="customer-page-toolbar"><div class="customer-page-title"><span><?=$rtl?'إعدادات الحساب':'ACCOUNT SETTINGS'?></span><h1><?=$rtl?'بياناتي الشخصية':'Personal details'?></h1><p><?=$rtl?'حافظ على بياناتك محدثة لتسريع مراجعة الحجوزات.':'Keep your details current to speed up booking reviews.'?></p></div><a class="customer-page-back" href="dashboard.php">← <?=$rtl?'العودة للحساب':'Back to account'?></a></div>
    <?php foreach($errors as $error):?><div class="alert alert-danger py-2 small"><?=e($error)?></div><?php endforeach;?>
    <?php if($success):?><div class="alert alert-success py-2 small"><?=e($success)?></div><?php endif;?>
    <div class="customer-form-card">
        <aside class="customer-form-aside"><span class="aside-avatar"><?=e($initials)?></span><div><h2><?=e(trim($data['first_name'].' '.$data['last_name']))?></h2><p><?=e($data['email'])?></p></div><ul><li>✓ <?=$rtl?'تستخدم بياناتك في تعبئة الحجز تلقائيًا.':'Used to prefill bookings.'?></li><li>✓ <?=$rtl?'لن يظهر بريدك للعملاء الآخرين.':'Your email stays private.'?></li><li>✓ <?=$rtl?'يمكن تحديث رقم الطوارئ في أي وقت.':'Emergency contact can be changed.'?></li></ul></aside>
        <form class="customer-form-body" method="post"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['public_csrf'])?>"><div class="customer-form-grid">
            <h2 class="customer-form-section-title is-full"><?=$rtl?'المعلومات الأساسية':'Basic information'?></h2>
            <div class="customer-field is-quarter"><label><?=$rtl?'الاسم الأول':'First name'?></label><input class="form-control" name="first_name" value="<?=e($data['first_name'])?>" required></div>
            <div class="customer-field is-quarter"><label><?=$rtl?'اسم العائلة':'Last name'?></label><input class="form-control" name="last_name" value="<?=e($data['last_name'])?>" required></div>
            <div class="customer-field is-quarter"><label><?=$rtl?'البريد الإلكتروني':'Email'?></label><input class="form-control" value="<?=e($data['email'])?>" disabled></div>
            <div class="customer-field is-quarter"><label><?=$rtl?'رقم الهاتف':'Phone'?></label><input class="form-control" name="phone" value="<?=e($data['phone']??'')?>" autocomplete="tel"></div>
            <div class="customer-field is-third"><label><?=$rtl?'تاريخ الميلاد':'Birth date'?></label><input class="form-control" type="date" name="date_of_birth" value="<?=e($data['date_of_birth']??'')?>"></div>
            <div class="customer-field is-third"><label><?=$rtl?'الجنسية':'Nationality'?></label><input class="form-control" name="nationality" value="<?=e($data['nationality']??'')?>"></div>
            <div class="customer-field is-third"><label><?=$rtl?'الجنس':'Gender'?></label><select class="form-select" name="gender"><option value=""><?=$rtl?'اختر':'Select'?></option><option value="male" <?=$data['gender']==='male'?'selected':''?>><?=$rtl?'ذكر':'Male'?></option><option value="female" <?=$data['gender']==='female'?'selected':''?>><?=$rtl?'أنثى':'Female'?></option></select></div>
            <div class="customer-form-divider"></div><h2 class="customer-form-section-title is-full"><?=$rtl?'العنوان والطوارئ':'Address and emergency'?></h2>
            <div class="customer-field is-quarter"><label><?=$rtl?'المدينة':'City'?></label><input class="form-control" name="city" value="<?=e($data['city']??'')?>"></div>
            <div class="customer-field is-quarter"><label><?=$rtl?'العنوان':'Address'?></label><input class="form-control" name="address" value="<?=e($data['address']??'')?>"></div>
            <div class="customer-field is-quarter"><label><?=$rtl?'اسم جهة اتصال الطوارئ':'Emergency contact'?></label><input class="form-control" name="emergency_name" value="<?=e($data['emergency_name']??'')?>"></div>
            <div class="customer-field is-quarter"><label><?=$rtl?'هاتف الطوارئ':'Emergency phone'?></label><input class="form-control" name="emergency_phone" value="<?=e($data['emergency_phone']??'')?>"></div>
            <div class="customer-form-actions"><button class="btn btn-primary" type="submit"><?=$rtl?'حفظ التغييرات':'Save changes'?></button></div>
        </div></form>
    </div>
</div></section>
<?php require dirname(__DIR__).'/includes/site_footer.php'; ?>
