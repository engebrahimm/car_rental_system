<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2).'/app/middleware/auth.php';
require_once dirname(__DIR__, 2).'/config/database.php';
require_once dirname(__DIR__, 2).'/app/helpers/private_files.php';
$type=(string)($_GET['type']??'');$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);$side=(string)($_GET['side']??'front');$path=null;
$requiredPermission=['document'=>'customers.verify','receipt'=>'payments.view','damage'=>'bookings.update'][$type]??null;
if(($_SESSION['admin_role']??'')!=='super_admin'&&(!$requiredPermission||!in_array($requiredPermission,$_SESSION['admin_permissions']??[],true))){http_response_code(403);exit('غير مصرح.');}
if($id&&$type==='document'&&in_array($side,['front','back'],true)){$column=$side==='back'?'back_image':'front_image';$stmt=$pdo->prepare("SELECT {$column} FROM customer_documents WHERE id=?");$stmt->execute([$id]);$path=$stmt->fetchColumn();}
elseif($id&&$type==='receipt'){$stmt=$pdo->prepare('SELECT receipt_path FROM payments WHERE id=?');$stmt->execute([$id]);$path=$stmt->fetchColumn();}
elseif($id&&$type==='damage'){$stmt=$pdo->prepare('SELECT image_path FROM inspection_damages WHERE id=?');$stmt->execute([$id]);$path=$stmt->fetchColumn();}
if(!$path){http_response_code(404);exit('File not found.');}stream_private_file((string)$path,isset($_GET['download']));
