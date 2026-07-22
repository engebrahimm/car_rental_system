<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/middleware/auth.php';require_once dirname(__DIR__,2).'/config/database.php';if(session_status()!==PHP_SESSION_ACTIVE)session_start();if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals($_SESSION['csrf_token']??'',$_POST['csrf_token']??'')){http_response_code(419);exit('طلب غير صالح.');}$userId=filter_input(INPUT_POST,'user_id',FILTER_VALIDATE_INT);$status=$_POST['status']??'';if($userId&&in_array($status,['active','inactive','blocked'],true)){$pdo->prepare('UPDATE users u JOIN roles r ON r.id=u.role_id SET u.status=? WHERE u.id=? AND r.name="customer"')->execute([$status,$userId]);$_SESSION['flash']=['type'=>'success','message'=>'تم تحديث حالة العميل.'];}header('Location:view.php?id='.$userId);exit;

