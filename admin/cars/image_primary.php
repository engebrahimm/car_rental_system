<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/middleware/auth.php';require_once dirname(__DIR__,2).'/config/database.php';if(session_status()!==PHP_SESSION_ACTIVE)session_start();
$carId=filter_input(INPUT_POST,'car_id',FILTER_VALIDATE_INT);$imageId=filter_input(INPUT_POST,'image_id',FILTER_VALIDATE_INT);
if($_SERVER['REQUEST_METHOD']!=='POST'||!$carId||!$imageId||!hash_equals($_SESSION['csrf_token']??'',$_POST['csrf_token']??'')){http_response_code(419);exit('طلب غير صالح.');}
try{$pdo->beginTransaction();$pdo->prepare('UPDATE car_images SET is_primary=0 WHERE car_id=?')->execute([$carId]);$stmt=$pdo->prepare('UPDATE car_images SET is_primary=1 WHERE id=? AND car_id=?');$stmt->execute([$imageId,$carId]);if($stmt->rowCount()!==1)throw new RuntimeException('Image not found');$pdo->commit();$_SESSION['flash']=['type'=>'success','message'=>'تم تعيين الصورة الرئيسية.'];}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$_SESSION['flash']=['type'=>'danger','message'=>'تعذر تعيين الصورة الرئيسية.'];}
header('Location:images.php?car_id='.$carId);exit;

