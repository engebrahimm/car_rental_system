<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/middleware/auth.php';require_once dirname(__DIR__,2).'/config/database.php';if(session_status()!==PHP_SESSION_ACTIVE)session_start();if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals($_SESSION['csrf_token']??'',$_POST['csrf_token']??'')){http_response_code(419);exit('طلب غير صالح.');}$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);if($id)$pdo->prepare('DELETE FROM features WHERE id=?')->execute([$id]);$_SESSION['flash']=['type'=>'success','message'=>'تم حذف الميزة وروابطها.'];header('Location:index.php');exit;

