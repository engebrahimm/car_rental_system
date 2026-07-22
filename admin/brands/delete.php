<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/middleware/auth.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    http_response_code(419); exit('طلب غير صالح.');
}
$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT); if(!$id){header('Location:index.php');exit;}
try {
    $stmt=$pdo->prepare('DELETE FROM car_brands WHERE id=?');$stmt->execute([$id]);
    $_SESSION['flash']=['type'=>'success','message'=>'تم حذف الماركة بنجاح.'];
} catch(PDOException $e) {
    $_SESSION['flash']=['type'=>'danger','message'=>'لا يمكن حذف الماركة لأنها مرتبطة بموديلات أو سيارات. يمكنك تعطيلها بدلًا من ذلك.'];
}
header('Location:index.php');exit;

