<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/bootstrap/session.php';
if(empty($_SESSION['customer_user_id'])){header('Location:/car_rental_system/login.php');exit;}
