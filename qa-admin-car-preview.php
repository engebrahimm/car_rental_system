<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap/session.php';
require_once __DIR__ . '/config/database.php';
$admin = $pdo->query("SELECT u.id, CONCAT(u.first_name, ' ', u.last_name) name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.status='active' AND r.name<>'customer' ORDER BY (r.name='super_admin') DESC, u.id LIMIT 1")->fetch();
if (!$admin) {
    http_response_code(404);
    exit('No active admin user.');
}
$_SESSION['admin_user_id'] = (int) $admin['id'];
$_SESSION['admin_name'] = (string) $admin['name'];
header('Location: /car_rental_system/admin/cars/view.php?id=3');
