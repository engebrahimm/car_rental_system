<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/middleware/customer_auth.php';
require_once dirname(__DIR__).'/config/database.php';
require_once dirname(__DIR__).'/app/helpers/private_files.php';
$type=(string)($_GET['type']??'');$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);$side=(string)($_GET['side']??'front');$path=null;
if($id&&$type==='document'&&in_array($side,['front','back'],true)){$column=$side==='back'?'back_image':'front_image';$stmt=$pdo->prepare("SELECT d.{$column} FROM customer_documents d JOIN customer_profiles cp ON cp.id=d.customer_id WHERE d.id=? AND cp.user_id=?");$stmt->execute([$id,$_SESSION['customer_user_id']]);$path=$stmt->fetchColumn();}
elseif($id&&$type==='receipt'){$stmt=$pdo->prepare('SELECT p.receipt_path FROM payments p JOIN bookings b ON b.id=p.booking_id JOIN customer_profiles cp ON cp.id=b.customer_id WHERE p.id=? AND cp.user_id=?');$stmt->execute([$id,$_SESSION['customer_user_id']]);$path=$stmt->fetchColumn();}
if(!$path){http_response_code(404);exit('File not found.');}stream_private_file((string)$path,isset($_GET['download']));
