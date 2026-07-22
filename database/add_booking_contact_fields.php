<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/config/database.php';

$columns=[];
$stmt=$pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='bookings'");
foreach($stmt->fetchAll(PDO::FETCH_COLUMN) as $column)$columns[$column]=true;
$definitions=[
    'customer_name'=>"VARCHAR(201) NULL AFTER customer_id",
    'customer_email'=>"VARCHAR(190) NULL AFTER customer_name",
    'customer_phone'=>"VARCHAR(30) NULL AFTER customer_email",
];
foreach($definitions as $name=>$definition){
    if(!isset($columns[$name]))$pdo->exec("ALTER TABLE bookings ADD COLUMN {$name} {$definition}");
}
echo "Booking contact fields are ready.\n";
