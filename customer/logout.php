<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/bootstrap/session.php';unset($_SESSION['customer_user_id'],$_SESSION['customer_name']);session_regenerate_id(true);header('Location:/car_rental_system/index.php');exit;
