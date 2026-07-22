<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/middleware/auth.php';require_once dirname(__DIR__,2).'/config/database.php';if(session_status()!==PHP_SESSION_ACTIVE)session_start();
$carId=filter_input(INPUT_POST,'car_id',FILTER_VALIDATE_INT);$imageId=filter_input(INPUT_POST,'image_id',FILTER_VALIDATE_INT);
if($_SERVER['REQUEST_METHOD']!=='POST'||!$carId||!$imageId||!hash_equals($_SESSION['csrf_token']??'',$_POST['csrf_token']??'')){http_response_code(419);exit('طلب غير صالح.');}
$stmt=$pdo->prepare('SELECT image_path,is_primary FROM car_images WHERE id=? AND car_id=?');$stmt->execute([$imageId,$carId]);$image=$stmt->fetch();
if($image){$pdo->beginTransaction();try{$pdo->prepare('DELETE FROM car_images WHERE id=? AND car_id=?')->execute([$imageId,$carId]);if($image['is_primary'])$pdo->prepare('UPDATE car_images SET is_primary=1 WHERE car_id=? ORDER BY sort_order,id LIMIT 1')->execute([$carId]);$pdo->commit();$root=realpath(dirname(__DIR__,2));$file=realpath(dirname(__DIR__,2).'/'.$image['image_path']);$uploads=realpath(dirname(__DIR__,2).'/public/uploads/cars');if($file&&$uploads&&str_starts_with($file,$uploads.DIRECTORY_SEPARATOR))@unlink($file);$_SESSION['flash']=['type'=>'success','message'=>'تم حذف الصورة.'];}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$_SESSION['flash']=['type'=>'danger','message'=>'تعذر حذف الصورة.'];}}
header('Location:images.php?car_id='.$carId);exit;

