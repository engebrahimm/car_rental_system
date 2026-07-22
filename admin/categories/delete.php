<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/middleware/auth.php';require_once dirname(__DIR__,2).'/config/database.php';if(session_status()!==PHP_SESSION_ACTIVE)session_start();
if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals($_SESSION['csrf_token']??'',$_POST['csrf_token']??'')){http_response_code(419);exit('طلب غير صالح.');}
$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);if(!$id){header('Location:index.php');exit;}
try{$stmt=$pdo->prepare('DELETE FROM car_categories WHERE id=?');$stmt->execute([$id]);$_SESSION['flash']=['type'=>'success','message'=>'تم حذف التصنيف بنجاح.'];}catch(PDOException $e){$_SESSION['flash']=['type'=>'danger','message'=>'لا يمكن حذف التصنيف لأنه مرتبط بسيارات. يمكنك تعطيله بدلًا من ذلك.'];}
header('Location:index.php');exit;

