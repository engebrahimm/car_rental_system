<?php
declare(strict_types=1);
require_once __DIR__.'/app/helpers/i18n.php';
require_once __DIR__.'/config/database.php';

$next=trim((string)($_GET['next']??$_POST['next']??''));
if(!preg_match('/^booking\.php\?id=\d+$/',$next))$next='';
if(!empty($_SESSION['admin_user_id'])){header('Location:admin/index.php');exit;}
if(!empty($_SESSION['customer_user_id'])){header('Location:'.($next?:'index.php'));exit;}
if(empty($_SESSION['public_csrf']))$_SESSION['public_csrf']=bin2hex(random_bytes(32));
$error='';$email='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $loginScope='login:'.($_SERVER['REMOTE_ADDR']??'unknown');
    if(login_is_throttled($loginScope))$error=$lang==='ar'?'محاولات كثيرة. انتظر خمس دقائق ثم حاول مجددًا.':'Too many attempts. Try again in five minutes.';
    elseif(!hash_equals($_SESSION['public_csrf'],$_POST['csrf_token']??''))$error=t('invalid_login');
    else{
        $email=strtolower(trim($_POST['email']??''));$password=$_POST['password']??'';
        $stmt=$pdo->prepare("SELECT u.id,u.first_name,u.last_name,u.email,u.password_hash,u.status,u.email_verified_at,r.name role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.email=? LIMIT 1");
        $stmt->execute([$email]);$user=$stmt->fetch();
        if(!$user||!password_verify($password,$user['password_hash'])){$error=t('invalid_login');login_record_failure($loginScope);}
        elseif($user['status']!=='active')$error=t('account_blocked');
        elseif($user['role_name']==='customer'&&empty($user['email_verified_at'])){
            login_clear_failures($loginScope);
            $_SESSION['pending_verification_user_id']=(int)$user['id'];
            $_SESSION['pending_verification_email']=(string)$user['email'];
            $_SESSION['pending_verification_next']=$next;
            header('Location:email-verification.php?status=required');
            exit;
        }
        else{login_clear_failures($loginScope);session_regenerate_id(true);unset($_SESSION['customer_user_id'],$_SESSION['customer_name'],$_SESSION['admin_user_id'],$_SESSION['admin_name'],$_SESSION['admin_role'],$_SESSION['admin_permissions']);$pdo->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?')->execute([$user['id']]);if($user['role_name']==='customer'){$_SESSION['customer_user_id']=(int)$user['id'];$_SESSION['customer_name']=$user['first_name'].' '.$user['last_name'];header('Location:'.($next?:'index.php'));}else{$_SESSION['admin_user_id']=(int)$user['id'];$_SESSION['admin_name']=$user['first_name'].' '.$user['last_name'];$_SESSION['admin_role']=$user['role_name'];header('Location:admin/index.php');}exit;}
    }
}
$rtl=$lang==='ar';
?>
<!doctype html><html lang="<?=e($lang)?>" dir="<?=$rtl?'rtl':'ltr'?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e(t('login'))?> | <?=e(t('site'))?></title><?php require __DIR__ . '/includes/favicon.php'; ?><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap<?= $rtl?'.rtl':'' ?>.min.css" rel="stylesheet">
<style>
:root{--blue:#2f46a5;--dark:#24388d;--ink:#171b2c;--muted:#7a8194;--line:#dde2ec}*{box-sizing:border-box}body{margin:0;min-height:100vh;background:linear-gradient(135deg,#f6f8fd,#eef2fb);font-family:Tahoma,"Segoe UI",Arial,sans-serif;color:var(--ink);display:grid;place-items:center;padding:28px}.auth-shell{width:min(1060px,100%);min-height:610px;display:grid;grid-template-columns:48% 52%;direction:ltr;background:#fff;border-radius:24px;overflow:hidden;box-shadow:0 25px 70px rgba(35,54,125,.22)}.visual-panel{direction:rtl;background:linear-gradient(145deg,var(--blue),var(--dark));color:#fff;padding:46px 38px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;position:relative;overflow:hidden}.visual-panel:before,.visual-panel:after{content:"";position:absolute;border:1px solid rgba(255,255,255,.08);border-radius:50%}.visual-panel:before{width:400px;height:400px;top:-210px;left:-140px}.visual-panel:after{width:300px;height:300px;right:-170px;bottom:-150px}.icon-placeholder{position:relative;z-index:1;width:210px;height:210px;border-radius:50%;background:rgba(13,29,100,.32);display:grid;place-items:center;margin-bottom:30px;box-shadow:inset 0 0 0 12px rgba(255,255,255,.035)}.icon-inner{width:155px;height:155px;border:2px dashed rgba(255,255,255,.5);border-radius:28px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:9px;color:#dce5ff}.car-symbol{font-size:55px;line-height:1}.icon-inner small{font-size:12px}.visual-panel h2{position:relative;z-index:1;font-size:27px;font-weight:800;margin:0 0 10px}.visual-panel p{position:relative;z-index:1;color:#ccd7ff;font-size:14px;line-height:1.8;margin:0}.dots{position:relative;z-index:1;display:flex;direction:ltr;gap:8px;margin-top:32px}.dot{width:9px;height:9px;border-radius:50%;background:#1c2c75}.dot.active{background:#fff;box-shadow:0 0 0 5px rgba(255,255,255,.15)}.form-panel{direction:rtl;padding:48px 65px;position:relative;display:flex;flex-direction:column;justify-content:center}.form-panel.ltr{direction:ltr}.top-actions{position:absolute;top:28px;right:32px;left:32px;display:flex;justify-content:space-between;align-items:center}.back-button{display:grid;place-items:center;width:46px;height:46px;border-radius:50%;font-size:27px;color:#111;text-decoration:none}.back-button:hover{background:#f0f3f9}.language{font-size:13px;color:#52607a;text-decoration:none;border:1px solid var(--line);padding:7px 12px;border-radius:9px}.form-head{text-align:center;margin-bottom:34px}.form-head h1{font-size:31px;font-weight:800;margin-bottom:8px}.form-head p{font-size:13px;color:var(--muted);margin:0}.login-form{max-width:430px;width:100%;margin:0 auto}.form-label{font-size:12px;font-weight:700;color:#4b5264;margin-bottom:6px}.form-control{height:47px;border:1px solid var(--line);border-radius:9px;font-size:14px;padding:9px 13px}.form-control:focus{border-color:#7184d8;box-shadow:0 0 0 3px rgba(47,70,165,.1)}.input-wrap{position:relative}.password-toggle{position:absolute;left:12px;top:50%;transform:translateY(-50%);border:0;background:none;color:#8a91a0}.ltr .password-toggle{left:auto;right:12px}.login-button{height:47px;border:0;border-radius:24px;background:linear-gradient(90deg,var(--blue),#3e56bb);font-weight:700;box-shadow:0 9px 20px rgba(47,70,165,.22)}.divider{display:flex;align-items:center;gap:12px;color:#9ba1ae;font-size:11px;margin:21px 0}.divider:before,.divider:after{content:"";height:1px;background:#e4e7ed;flex:1}.register-button{height:45px;border-radius:23px;font-weight:700;color:var(--blue);border-color:#9aa8d9}.register-button:hover{background:#f1f4ff;color:var(--dark)}.error-box{font-size:12px;padding:9px 12px}.privacy{text-align:center;color:#9aa1af;font-size:10px;margin-top:16px}
@media(max-width:900px){body{padding:18px}.auth-shell{grid-template-columns:42% 58%}.form-panel{padding:45px 34px}.visual-panel{padding:34px 22px}.icon-placeholder{width:175px;height:175px}.icon-inner{width:130px;height:130px}}
@media(max-width:700px){body{display:block;padding:12px}.auth-shell{display:flex;flex-direction:column;min-height:calc(100vh - 24px);border-radius:18px}.visual-panel{min-height:190px;padding:22px}.icon-placeholder{width:90px;height:90px;margin-bottom:12px}.icon-inner{width:68px;height:68px;border-radius:16px}.car-symbol{font-size:30px}.icon-inner small,.visual-panel p,.dots{display:none}.visual-panel h2{font-size:19px}.form-panel{flex:1;padding:72px 24px 30px}.top-actions{top:15px;right:20px;left:20px}.form-head{margin-bottom:25px}.form-head h1{font-size:26px}}
@media(max-width:480px){.form-panel{padding-left:16px;padding-right:16px}.visual-panel{min-height:160px}.icon-placeholder{width:72px;height:72px}.icon-inner{width:55px;height:55px}.visual-panel h2{font-size:17px}}
</style><link href="/car_rental_system/public/assets/css/auth.css?v=5" rel="stylesheet"><link href="/car_rental_system/public/assets/css/auth-responsive.css?v=1" rel="stylesheet"></head><body class="auth-login">
<section class="auth-shell">
    <aside class="visual-panel">
        <div class="icon-placeholder"><div class="icon-inner"><img class="auth-logo" src="/car_rental_system/public/assets/images/logo.png" alt="مساركم | MASARCOM"></div></div>
        <h2><?=$rtl?'مرحبًا بعودتك':'Welcome back'?></h2>
        <p><?=$rtl?'سجّل دخولك واستكمل رحلتك معنا':'Sign in and continue your journey with us'?></p>
        <div class="dots"><span class="dot active"></span><span class="dot"></span><span class="dot"></span></div>
    </aside>
    <div class="form-panel <?=$rtl?'':'ltr'?>">
        <div class="top-actions"><a class="language" href="?<?=http_build_query(array_filter(['lang'=>$rtl?'en':'ar','next'=>$next]))?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.4 2.5 3.6 5.5 3.6 9S14.4 18.5 12 21M12 3C9.6 5.5 8.4 8.5 8.4 12S9.6 18.5 12 21"/></svg><span><?=$rtl?'English':'العربية'?></span><small><?=$rtl?'EN':'AR'?></small></a><a class="back-button" href="index.php" title="<?=e(t('back'))?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a></div>
        <div class="form-head"><div class="brand-signature"><img src="/car_rental_system/public/assets/images/logo.png" alt="">MASARCOM</div><h1><?=e(t('login'))?></h1><p><?=$rtl?'واجهة موحدة للعملاء وموظفي الإدارة':'One sign-in for customers and staff'?></p></div>
        <div class="login-form">
            <?php if($error):?><div class="alert alert-danger error-box"><?=e($error)?></div><?php endif;?>
            <form method="post" autocomplete="on">
                <input type="hidden" name="csrf_token" value="<?=e($_SESSION['public_csrf'])?>">
                <input type="hidden" name="next" value="<?=e($next)?>">
                <div class="mb-3"><label class="form-label"><?=e(t('email'))?></label><input class="form-control" type="email" name="email" value="<?=e($email)?>" autocomplete="email" required></div>
                <div class="mb-4"><label class="form-label"><?=e(t('password'))?></label><div class="input-wrap"><input class="form-control password-field" type="password" name="password" autocomplete="current-password" required><button class="password-toggle" type="button" aria-label="<?=$rtl?'إظهار كلمة المرور':'Show password'?>" aria-pressed="false"><svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg><svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="m4 4 16 16M10.6 6.2A10.8 10.8 0 0 1 12 6c6 0 9.5 6 9.5 6a15 15 0 0 1-2.1 2.7M6.3 7.4C3.9 9.2 2.5 12 2.5 12s3.5 6 9.5 6c1.5 0 2.8-.4 4-1"/></svg></button></div></div>
                <button class="btn btn-primary login-button w-100"><?=e(t('login'))?></button>
            </form>
            <div class="divider"><?=$rtl?'أو':'OR'?></div>
            <a class="btn btn-outline-primary register-button w-100 d-flex align-items-center justify-content-center" href="register.php<?=$next?'?next='.urlencode($next):''?>"><?=e(t('register'))?></a>
            <div class="privacy">🔒 <?=$rtl?'اتصال آمن وبيانات مشفرة':'Secure connection and encrypted data'?></div>
        </div>
    </div>
</section>
<script>document.querySelectorAll('.password-toggle').forEach(button=>button.addEventListener('click',()=>{const input=button.parentElement.querySelector('.password-field');const visible=input.type==='password';input.type=visible?'text':'password';button.classList.toggle('is-visible',visible);button.setAttribute('aria-pressed',String(visible));button.setAttribute('aria-label',visible?'<?=$rtl?'إخفاء كلمة المرور':'Hide password'?>':'<?=$rtl?'إظهار كلمة المرور':'Show password'?>')}));const cleanEmailField=()=>document.querySelectorAll('input[type="email"]').forEach(input=>{input.style.setProperty('background-image','none','important');input.style.setProperty('background-repeat','no-repeat','important');input.style.setProperty('background-size','0 0','important')});cleanEmailField();setTimeout(cleanEmailField,300);setTimeout(cleanEmailField,1200);</script>
</body></html>
