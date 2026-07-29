<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/bootstrap/session.php';
require_once dirname(__DIR__).'/helpers/private_files.php';
if(empty($_SESSION['admin_user_id'])){header('Location:/car_rental_system/admin/login.php');exit;}
require_once dirname(__DIR__,2).'/config/database.php';
$auth=$pdo->prepare("SELECT u.status,r.id role_id,r.name role_name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=? LIMIT 1");$auth->execute([$_SESSION['admin_user_id']]);$adminAuth=$auth->fetch();
if(!$adminAuth||$adminAuth['status']!=='active'||$adminAuth['role_name']==='customer'){session_unset();session_destroy();header('Location:/car_rental_system/admin/login.php');exit;}
$_SESSION['admin_role']=$adminAuth['role_name'];
$permissionStmt=$pdo->prepare('SELECT p.name FROM role_permissions rp JOIN permissions p ON p.id=rp.permission_id WHERE rp.role_id=?');$permissionStmt->execute([$adminAuth['role_id']]);$_SESSION['admin_permissions']=$permissionStmt->fetchAll(PDO::FETCH_COLUMN);
if($adminAuth['role_name']!=='super_admin'){
 $path=str_replace('\\','/',$_SERVER['SCRIPT_NAME']??'');$file=basename($path);$module='dashboard';if(preg_match('~/admin/([^/]+)/~',$path,$m))$module=$m[1];
 $required=null;
 if($module==='dashboard'||preg_match('~/admin/index\.php$~',$path))$required='dashboard.view';
 elseif($module==='cars')$required=in_array($file,['create.php'],true)?'cars.create':(in_array($file,['edit.php','features.php','images.php','image_primary.php'],true)?'cars.update':($file==='delete.php'?'cars.delete':'cars.view'));
 elseif($module==='bookings')$required=$file==='status.php'?'bookings.approve':(in_array($file,['index.php','view.php','print-contract.php'],true)?'bookings.view':'bookings.update');
 elseif($module==='customers')$required=$file==='document_action.php'?'customers.verify':'customers.view';
 elseif($module==='payments')$required=$file==='action.php'?'payments.manage':'payments.view';
 elseif($module==='payment-methods')$required='payments.view';
 elseif($module==='maintenance')$required='maintenance.manage';
 elseif($module==='reports')$required='reports.view';
 elseif(in_array($module,['branches','brands','categories','models','features','extras'],true))$required=in_array($file,['create.php'],true)?'cars.create':(in_array($file,['edit.php','status.php'],true)?'cars.update':($file==='delete.php'?'cars.delete':'cars.view'));
 elseif($module==='inspections')$required='bookings.update';
 elseif(in_array($module,['reviews','messages'],true))$required='customers.verify';
 elseif(in_array($module,['pages','settings'],true))$required='settings.manage';
 elseif(in_array($module,['staff','roles'],true)){http_response_code(403);exit('غير مصرح لك بإدارة الموظفين والصلاحيات.');}
 if($required){$check=$pdo->prepare('SELECT COUNT(*) FROM role_permissions rp JOIN permissions p ON p.id=rp.permission_id WHERE rp.role_id=? AND p.name=?');$check->execute([$adminAuth['role_id'],$required]);if(!(int)$check->fetchColumn()){http_response_code(403);exit('ليس لديك صلاحية للوصول إلى هذه الصفحة.');}}
}
