<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/bootstrap/session.php';
if(empty($_SESSION['customer_user_id'])){header('Location:/car_rental_system/login.php');exit;}
require_once dirname(__DIR__,2).'/config/database.php';
$verificationStmt=$pdo->prepare("SELECT u.email,u.email_verified_at FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? AND r.name='customer' AND u.status='active' LIMIT 1");
$verificationStmt->execute([(int)$_SESSION['customer_user_id']]);
$verificationUser=$verificationStmt->fetch();
if(!$verificationUser||empty($verificationUser['email_verified_at'])){
    $pendingUserId=(int)($_SESSION['customer_user_id']??0);
    unset($_SESSION['customer_user_id'],$_SESSION['customer_name']);
    if($verificationUser){
        $_SESSION['pending_verification_user_id']=$pendingUserId;
        $_SESSION['pending_verification_email']=(string)$verificationUser['email'];
    }
    header('Location:/car_rental_system/email-verification.php?status=required');
    exit;
}
