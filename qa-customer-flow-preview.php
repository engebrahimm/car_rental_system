<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap/session.php';
require_once __DIR__.'/config/database.php';
$customer=$pdo->query("SELECT u.id,CONCAT(u.first_name,' ',u.last_name) name FROM users u JOIN roles r ON r.id=u.role_id JOIN customer_profiles cp ON cp.user_id=u.id LEFT JOIN customer_documents d ON d.customer_id=cp.id AND d.expires_at>=CURDATE() AND d.verification_status IN ('pending','verified') WHERE u.status='active' AND r.name='customer' GROUP BY u.id ORDER BY COUNT(d.id),u.id LIMIT 1")->fetch();
if(!$customer){http_response_code(404);exit('No active customer.');}
$_SESSION['customer_user_id']=(int)$customer['id'];
$_SESSION['customer_name']=(string)$customer['name'];
header('Location:/car_rental_system/customer/dashboard.php');
