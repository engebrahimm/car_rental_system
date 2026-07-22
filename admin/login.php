<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/bootstrap/session.php';
if(!empty($_SESSION['admin_user_id'])){header('Location:index.php');exit;}
header('Location:/car_rental_system/login.php');
exit;
