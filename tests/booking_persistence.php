<?php
declare(strict_types=1);
require dirname(__DIR__).'/config/database.php';

$car=$pdo->query("SELECT id,branch_id,daily_price,deposit_amount FROM cars WHERE status IN ('available','reserved','rented') ORDER BY id LIMIT 1")->fetch();
$customer=$pdo->query('SELECT id FROM customer_profiles ORDER BY id LIMIT 1')->fetchColumn();
if(!$car||!$customer){echo "Skipped: seed a customer and car first.\n";exit(0);}

$pdo->beginTransaction();
try{
    $number='TEST-'.bin2hex(random_bytes(6));$pickup='2037-01-10 09:00:00';$return='2037-01-11 09:00:00';
    $stmt=$pdo->prepare("INSERT INTO bookings (booking_number,customer_id,car_id,pickup_branch_id,return_branch_id,pickup_at,return_at,pricing_type,rental_days,base_amount,extras_amount,discount_amount,tax_amount,deposit_amount,total_amount,currency_code,status,customer_notes,created_at,updated_at) VALUES (?,?,?,?,?,?,?,'daily',?,?,?,0,?,?,?,?,?,?,NOW(),NOW())");
    $stmt->execute([$number,$customer,$car['id'],$car['branch_id'],$car['branch_id'],$pickup,$return,1,$car['daily_price'],0,0,$car['deposit_amount'],$car['daily_price'],'USD','pending','integration test']);
    $id=(int)$pdo->lastInsertId();
    if(!$id)throw new RuntimeException('Booking was not inserted.');
    $overlap=$pdo->prepare("SELECT COUNT(*) FROM bookings WHERE car_id=? AND status NOT IN ('rejected','cancelled','no_show') AND pickup_at<? AND return_at>?");
    $overlap->execute([$car['id'],$return,$pickup]);
    if((int)$overlap->fetchColumn()<1)throw new RuntimeException('Overlap rule did not find the booking.');
    $pdo->rollBack();echo "Booking persistence and overlap checks passed.\n";
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,$e->getMessage()."\n");exit(1);}
