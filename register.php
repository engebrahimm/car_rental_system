<?php
declare(strict_types=1);
require_once __DIR__.'/app/helpers/i18n.php';
require_once __DIR__.'/config/database.php';
require_once __DIR__.'/app/helpers/email_verification.php';

if(!empty($_SESSION['admin_user_id'])){header('Location:admin/index.php');exit;}
$next=trim((string)($_GET['next']??$_POST['next']??''));
if(!preg_match('/^booking\.php\?id=\d+$/',$next))$next='';
if(!empty($_SESSION['customer_user_id'])){header('Location:'.($next?:'index.php'));exit;}
if(empty($_SESSION['public_csrf']))$_SESSION['public_csrf']=bin2hex(random_bytes(32));
$errors=[];$firstName=$lastName=$email=$phone='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!hash_equals($_SESSION['public_csrf'],$_POST['csrf_token']??''))$errors[]=t('required');
    $firstName=trim($_POST['first_name']??'');$lastName=trim($_POST['last_name']??'');
    $email=strtolower(trim($_POST['email']??''));$phone=trim($_POST['phone']??'');
    $password=$_POST['password']??'';$confirm=$_POST['password_confirmation']??'';
    if($firstName===''||$lastName===''||!filter_var($email,FILTER_VALIDATE_EMAIL))$errors[]=t('required');
    elseif(strlen($password)<8)$errors[]=t('password_length');
    elseif($password!==$confirm)$errors[]=t('password_mismatch');
    if(!$errors){$stmt=$pdo->prepare('SELECT id FROM users WHERE email=? OR (phone IS NOT NULL AND phone=?) LIMIT 1');$stmt->execute([$email,$phone]);if($stmt->fetch())$errors[]=t('email_used');}
    if(!$errors){
        try{
            $pdo->beginTransaction();
            $roleId=$pdo->query("SELECT id FROM roles WHERE name='customer' LIMIT 1")->fetchColumn();
            if(!$roleId)throw new RuntimeException('Customer role missing');
            $stmt=$pdo->prepare("INSERT INTO users(role_id,first_name,last_name,email,phone,password_hash,preferred_language,status,created_at,updated_at) VALUES(?,?,?,?,?,?,?,'active',NOW(),NOW())");
            $stmt->execute([$roleId,$firstName,$lastName,$email,$phone?:null,password_hash($password,PASSWORD_DEFAULT),$lang]);
            $userId=(int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO customer_profiles(user_id,created_at,updated_at) VALUES(?,NOW(),NOW())')->execute([$userId]);
            $pdo->commit();

            session_regenerate_id(true);
            unset($_SESSION['customer_user_id'],$_SESSION['customer_name']);
            $_SESSION['pending_verification_user_id']=$userId;
            $_SESSION['pending_verification_email']=$email;
            $_SESSION['pending_verification_next']=$next;
            $delivery=verification_email_send($pdo,$userId);
            header('Location:email-verification.php?status='.rawurlencode((string)$delivery['reason']));
            exit;
        }catch(Throwable $exception){
            if($pdo->inTransaction())$pdo->rollBack();
            $errors[]=t('email_used');
        }
    }
}
$rtl=$lang==='ar';
?>
<!doctype html><html lang="<?=e($lang)?>" dir="<?=$rtl?'rtl':'ltr'?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e(t('register'))?> | <?=e(t('site'))?></title><?php require __DIR__ . '/includes/favicon.php'; ?><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap<?= $rtl?'.rtl':'' ?>.min.css" rel="stylesheet">
<style>
:root{--blue:#2f46a5;--blue-dark:#24388d;--ink:#171b2c;--muted:#7a8194;--line:#dde2ec}*{box-sizing:border-box}body{margin:0;min-height:100vh;background:linear-gradient(135deg,#f6f8fd 0%,#eef2fb 100%);font-family:Tahoma,"Segoe UI",Arial,sans-serif;color:var(--ink);display:grid;place-items:center;padding:28px}.auth-shell{width:min(1120px,100%);min-height:650px;display:grid;grid-template-columns:46% 54%;direction:ltr;background:#fff;border-radius:24px;overflow:hidden;box-shadow:0 25px 70px rgba(35,54,125,.22);position:relative}.visual-panel{direction:rtl;background:linear-gradient(145deg,var(--blue),var(--blue-dark));color:#fff;padding:48px 42px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;position:relative;overflow:hidden}.visual-panel:before,.visual-panel:after{content:"";position:absolute;border:1px solid rgba(255,255,255,.08);border-radius:50%}.visual-panel:before{width:420px;height:420px;top:-210px;left:-150px}.visual-panel:after{width:310px;height:310px;right:-170px;bottom:-150px}.icon-placeholder{position:relative;z-index:1;width:210px;height:210px;border-radius:50%;background:rgba(13,29,100,.32);display:grid;place-items:center;margin-bottom:30px;box-shadow:inset 0 0 0 12px rgba(255,255,255,.035)}.icon-placeholder-inner{width:155px;height:155px;border:2px dashed rgba(255,255,255,.5);border-radius:28px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:9px;color:#dce5ff}.icon-placeholder .car-symbol{font-size:55px;line-height:1}.icon-placeholder small{font-size:12px}.visual-panel h2{position:relative;z-index:1;font-weight:800;font-size:27px;margin:0 0 10px}.visual-panel p{position:relative;z-index:1;margin:0;color:#ccd7ff;font-size:14px;line-height:1.8}.dots{position:relative;z-index:1;display:flex;direction:ltr;gap:8px;margin-top:32px}.dot{width:9px;height:9px;border-radius:50%;background:#1c2c75}.dot.active{background:#fff;box-shadow:0 0 0 5px rgba(255,255,255,.15)}.form-panel{direction:rtl;padding:38px 54px 30px;position:relative;display:flex;flex-direction:column;justify-content:center}.form-panel.ltr{direction:ltr}.top-actions{position:absolute;top:26px;right:30px;left:30px;display:flex;justify-content:space-between;align-items:center}.back-button{display:grid;place-items:center;width:46px;height:46px;border-radius:50%;font-size:27px;color:#111;text-decoration:none;transition:.18s}.back-button:hover{background:#f0f3f9;transform:translateX(3px)}.language{font-size:13px;color:#52607a;text-decoration:none;border:1px solid var(--line);padding:7px 12px;border-radius:9px}.form-head{text-align:center;margin:26px 0 23px}.form-head h1{font-size:29px;font-weight:800;margin-bottom:7px}.form-head p{color:var(--muted);font-size:13px;margin:0}.registration-form{max-width:500px;width:100%;margin:auto}.registration-form .row{--bs-gutter-x:12px;--bs-gutter-y:12px}.form-label{font-size:12px;font-weight:700;color:#4b5264;margin-bottom:5px}.input-wrap{position:relative}.form-control{height:43px;border:1px solid var(--line);border-radius:9px;background:#fff;padding:8px 12px;font-size:13px}.form-control:focus{border-color:#7184d8;box-shadow:0 0 0 3px rgba(47,70,165,.1)}.password-toggle{position:absolute;left:11px;top:50%;transform:translateY(-50%);border:0;background:none;color:#8a91a0;padding:3px}.ltr .password-toggle{left:auto;right:11px}.submit-button{height:46px;border:0;border-radius:23px;background:linear-gradient(90deg,var(--blue),#3e56bb);font-weight:700;font-size:14px;box-shadow:0 9px 20px rgba(47,70,165,.22)}.submit-button:hover{background:var(--blue-dark)}.login-line{text-align:center;color:#777f91;font-size:12px;margin-top:16px}.login-line a{color:var(--blue);font-weight:700;text-decoration:none}.error-box{font-size:12px;padding:8px 12px;margin-bottom:10px}.privacy{text-align:center;color:#9aa1af;font-size:10px;margin-top:10px}
@media(max-width:900px){body{padding:18px}.auth-shell{grid-template-columns:39% 61%;min-height:620px}.visual-panel{padding:35px 22px}.icon-placeholder{width:175px;height:175px}.icon-placeholder-inner{width:130px;height:130px}.form-panel{padding:36px 28px 25px}}
@media(max-width:700px){body{display:block;padding:12px}.auth-shell{display:flex;flex-direction:column;min-height:calc(100vh - 24px);border-radius:18px}.visual-panel{min-height:185px;padding:22px}.icon-placeholder{width:88px;height:88px;margin-bottom:12px}.icon-placeholder-inner{width:68px;height:68px;border-radius:16px}.icon-placeholder .car-symbol{font-size:30px}.icon-placeholder small{display:none}.visual-panel h2{font-size:19px}.visual-panel p,.dots{display:none}.form-panel{flex:1;padding:65px 20px 24px}.top-actions{top:14px;right:18px;left:18px}.form-head{margin:2px 0 18px}.form-head h1{font-size:24px}.registration-form{max-width:540px}}
@media(max-width:480px){.registration-form .row>[class*=col-]{width:100%}.form-control{height:45px}.form-panel{padding-left:15px;padding-right:15px}.visual-panel{min-height:160px}.icon-placeholder{width:72px;height:72px}.icon-placeholder-inner{width:56px;height:56px}.visual-panel h2{font-size:17px}}
</style><link href="/car_rental_system/public/assets/css/auth.css?v=5" rel="stylesheet"><link href="/car_rental_system/public/assets/css/auth-responsive.css?v=1" rel="stylesheet"></head><body class="auth-register">
<section class="auth-shell">
    <aside class="visual-panel">
        <div class="icon-placeholder">
            <div class="icon-placeholder-inner">
                <img class="auth-logo" src="/car_rental_system/public/assets/images/logo.png" alt="مساركم | MASARCOM">
            </div>
        </div>
        <h2><?=$rtl?'مرحبًا بك في رحلتك الجديدة':'Welcome to your new journey'?></h2>
        <p><?=$rtl?'أنشئ حسابك واختر السيارة المناسبة لك بسهولة':'Create your account and choose the right car with ease'?></p>
        <div class="dots"><span class="dot active"></span><span class="dot"></span><span class="dot"></span></div>
    </aside>
    <div class="form-panel <?=$rtl?'':'ltr'?>">
        <div class="top-actions"><a class="language" href="?<?=http_build_query(array_filter(['lang'=>$rtl?'en':'ar','next'=>$next]))?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.4 2.5 3.6 5.5 3.6 9S14.4 18.5 12 21M12 3C9.6 5.5 8.4 8.5 8.4 12S9.6 18.5 12 21"/></svg><span><?=$rtl?'English':'العربية'?></span><small><?=$rtl?'EN':'AR'?></small></a><a class="back-button" href="index.php" title="<?=e(t('back'))?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a></div>
        <div class="form-head"><div class="brand-signature"><img src="/car_rental_system/public/assets/images/logo.png" alt="">MASARCOM</div><h1><?=e(t('register'))?></h1><p><?=$rtl?'أنشئ حسابك وابدأ مسارك معنا':'Create your account and start your journey'?></p></div>
        <div class="registration-form">
            <?php foreach(array_unique($errors) as $error):?><div class="alert alert-danger error-box"><?=e($error)?></div><?php endforeach;?>
            <form method="post" autocomplete="on">
                <input type="hidden" name="csrf_token" value="<?=e($_SESSION['public_csrf'])?>">
                <input type="hidden" name="next" value="<?=e($next)?>">
                <div class="row">
                    <div class="col-6"><label class="form-label"><?=e(t('first_name'))?></label><input class="form-control" name="first_name" value="<?=e($firstName)?>" autocomplete="given-name" required></div>
                    <div class="col-6"><label class="form-label"><?=e(t('last_name'))?></label><input class="form-control" name="last_name" value="<?=e($lastName)?>" autocomplete="family-name" required></div>
                    <div class="col-12"><label class="form-label"><?=e(t('email'))?></label><input class="form-control" type="email" name="email" value="<?=e($email)?>" autocomplete="email" required></div>
                    <div class="col-12"><label class="form-label"><?=e(t('phone'))?></label><input class="form-control" type="tel" name="phone" value="<?=e($phone)?>" autocomplete="tel"></div>
                    <div class="col-6"><label class="form-label"><?=e(t('password'))?></label><div class="input-wrap"><input class="form-control password-field" type="password" name="password" minlength="8" autocomplete="new-password" required><button class="password-toggle" type="button" aria-label="<?=$rtl?'إظهار كلمة المرور':'Show password'?>" aria-pressed="false"><svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg><svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="m4 4 16 16M10.6 6.2A10.8 10.8 0 0 1 12 6c6 0 9.5 6 9.5 6a15 15 0 0 1-2.1 2.7M6.3 7.4C3.9 9.2 2.5 12 2.5 12s3.5 6 9.5 6c1.5 0 2.8-.4 4-1"/></svg></button></div></div>
                    <div class="col-6"><label class="form-label"><?=e(t('password_confirm'))?></label><div class="input-wrap"><input class="form-control password-field" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required><button class="password-toggle" type="button" aria-label="<?=$rtl?'إظهار كلمة المرور':'Show password'?>" aria-pressed="false"><svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg><svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="m4 4 16 16M10.6 6.2A10.8 10.8 0 0 1 12 6c6 0 9.5 6 9.5 6a15 15 0 0 1-2.1 2.7M6.3 7.4C3.9 9.2 2.5 12 2.5 12s3.5 6 9.5 6c1.5 0 2.8-.4 4-1"/></svg></button></div></div>
                    <div class="col-12 mt-1"><button class="btn btn-primary submit-button w-100"><?=e(t('create_account'))?></button></div>
                </div>
            </form>
            <div class="login-line"><?=e(t('have_account'))?> <a href="login.php<?=$next?'?next='.urlencode($next):''?>"><?=e(t('login'))?></a></div>
            <div class="privacy">🔒 <?=$rtl?'بياناتك محفوظة ومشفرة بأمان':'Your data is securely protected'?></div>
        </div>
    </div>
</section>
<script>document.querySelectorAll('.password-toggle').forEach(button=>button.addEventListener('click',()=>{const input=button.parentElement.querySelector('.password-field');const visible=input.type==='password';input.type=visible?'text':'password';button.classList.toggle('is-visible',visible);button.setAttribute('aria-pressed',String(visible));button.setAttribute('aria-label',visible?'<?=$rtl?'إخفاء كلمة المرور':'Hide password'?>':'<?=$rtl?'إظهار كلمة المرور':'Show password'?>')}));const cleanEmailField=()=>document.querySelectorAll('input[type="email"]').forEach(input=>{input.style.setProperty('background-image','none','important');input.style.setProperty('background-repeat','no-repeat','important');input.style.setProperty('background-size','0 0','important')});cleanEmailField();setTimeout(cleanEmailField,300);setTimeout(cleanEmailField,1200);</script>
</body></html>
