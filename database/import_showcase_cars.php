<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/config/database.php';

function findOrCreateBrand(PDO $pdo,string $ar,string $en):int{
    $find=$pdo->prepare('SELECT id FROM car_brands WHERE name_en=? LIMIT 1');$find->execute([$en]);$id=$find->fetchColumn();
    if($id){$pdo->prepare('UPDATE car_brands SET name_ar=?,status=1,updated_at=NOW() WHERE id=?')->execute([$ar,$id]);return (int)$id;}
    $pdo->prepare('INSERT INTO car_brands(name_ar,name_en,status,created_at,updated_at) VALUES(?,?,1,NOW(),NOW())')->execute([$ar,$en]);return (int)$pdo->lastInsertId();
}
function findOrCreateModel(PDO $pdo,int $brandId,string $ar,string $en):int{
    $find=$pdo->prepare('SELECT id FROM car_models WHERE brand_id=? AND name_en=? LIMIT 1');$find->execute([$brandId,$en]);$id=$find->fetchColumn();
    if($id){$pdo->prepare('UPDATE car_models SET name_ar=?,status=1,updated_at=NOW() WHERE id=?')->execute([$ar,$id]);return (int)$id;}
    $pdo->prepare('INSERT INTO car_models(brand_id,name_ar,name_en,status,created_at,updated_at) VALUES(?,?,?,1,NOW(),NOW())')->execute([$brandId,$ar,$en]);return (int)$pdo->lastInsertId();
}

$pdo->beginTransaction();
try{
    $branchId=(int)$pdo->query('SELECT id FROM branches WHERE status=1 ORDER BY id LIMIT 1')->fetchColumn();
    if(!$branchId)throw new RuntimeException('No active branch found.');
    $categories=[];foreach($pdo->query('SELECT id,name_en FROM car_categories')->fetchAll() as $row)$categories[$row['name_en']]=(int)$row['id'];
    $toyota=findOrCreateBrand($pdo,'تويوتا','Toyota');
    $lexus=findOrCreateBrand($pdo,'لكزس','Lexus');
    $hyundai=findOrCreateBrand($pdo,'هيونداي','Hyundai');
    $models=[
        'gxr'=>findOrCreateModel($pdo,$toyota,'لاندكروزر GXR','Land Cruiser GXR'),
        'lx'=>findOrCreateModel($pdo,$lexus,'LX 570','LX 570'),
        'hilux'=>findOrCreateModel($pdo,$toyota,'هايلكس GR سبورت','Hilux GR Sport'),
        'vxr'=>findOrCreateModel($pdo,$toyota,'لاندكروزر VXR','Land Cruiser VXR'),
        'executive'=>findOrCreateModel($pdo,$toyota,'لاندكروزر Executive','Land Cruiser Executive'),
        'solaris'=>findOrCreateModel($pdo,$hyundai,'سولاريس','Solaris'),
    ];
    $cars=[
        ['YEM-1001','gxr','SUV',2025,'أبيض لؤلؤي','Pearl White','petrol',7,5,4,'3.5L Twin Turbo',8200,145,910,3500,500,25,1,'one.png'],
        ['YEM-2002','lx','Luxury',2022,'فضي معدني','Metallic Silver','petrol',7,5,4,'5.7L V8',28600,190,1190,4550,750,25,1,'two.png'],
        ['YEM-3003','hilux','SUV',2024,'أبيض رياضي','Sport White','diesel',5,4,3,'2.8L Turbo Diesel',17400,110,690,2650,450,23,1,'three.png'],
        ['YEM-4004','vxr','Luxury',2024,'أبيض لؤلؤي','Pearl White','petrol',7,5,4,'3.5L Twin Turbo',12100,175,1100,4200,650,25,1,'four.png'],
        ['YEM-5005','executive','Luxury',2023,'أبيض كريستالي','Crystal White','petrol',7,5,5,'3.5L Twin Turbo',23900,155,975,3750,600,25,0,'five.png'],
        ['YEM-6006','solaris','Economy',2023,'فضي','Silver','petrol',5,4,2,'1.6L',31200,45,280,1050,180,21,0,'six.png'],
    ];
    $findCar=$pdo->prepare('SELECT id FROM cars WHERE plate_number=? LIMIT 1');
    $updateCar=$pdo->prepare('UPDATE cars SET branch_id=?,category_id=?,model_id=?,year=?,color_ar=?,color_en=?,transmission=?,fuel_type=?,seats_count=?,doors_count=?,bags_count=?,engine_size=?,current_mileage=?,daily_price=?,weekly_price=?,monthly_price=?,deposit_amount=?,minimum_driver_age=?,status=\'available\',is_featured=?,updated_at=NOW() WHERE id=?');
    $insertCar=$pdo->prepare('INSERT INTO cars(branch_id,category_id,model_id,plate_number,year,color_ar,color_en,transmission,fuel_type,seats_count,doors_count,bags_count,engine_size,current_mileage,daily_price,weekly_price,monthly_price,deposit_amount,minimum_driver_age,status,is_featured,created_at,updated_at) VALUES(?,?,?,?,?,?,?,\'automatic\',?,?,?,?,?,?,?,?,?,?,?,\'available\',?,NOW(),NOW())');
    $insertImage=$pdo->prepare('INSERT INTO car_images(car_id,image_path,alt_ar,alt_en,is_primary,sort_order,created_at) VALUES(?,?,?,?,1,1,NOW())');
    $featureIds=array_map('intval',$pdo->query('SELECT id FROM features ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
    $insertFeature=$pdo->prepare('INSERT IGNORE INTO car_features(car_id,feature_id) VALUES(?,?)');
    foreach($cars as $i=>$car){
        [$plate,$modelKey,$category,$year,$colorAr,$colorEn,$fuel,$seats,$doors,$bags,$engine,$mileage,$daily,$weekly,$monthly,$deposit,$minAge,$featured,$image]=$car;
        $categoryId=$categories[$category]??0;if(!$categoryId)throw new RuntimeException("Category {$category} not found.");
        $findCar->execute([$plate]);$carId=$findCar->fetchColumn();
        if($carId){
            $updateCar->execute([$branchId,$categoryId,$models[$modelKey],$year,$colorAr,$colorEn,'automatic',$fuel,$seats,$doors,$bags,$engine,$mileage,$daily,$weekly,$monthly,$deposit,$minAge,$featured,$carId]);$carId=(int)$carId;
        }else{
            $insertCar->execute([$branchId,$categoryId,$models[$modelKey],$plate,$year,$colorAr,$colorEn,$fuel,$seats,$doors,$bags,$engine,$mileage,$daily,$weekly,$monthly,$deposit,$minAge,$featured]);$carId=(int)$pdo->lastInsertId();
        }
        $pdo->prepare('DELETE FROM car_images WHERE car_id=?')->execute([$carId]);
        $nameAr=match($modelKey){'lx'=>'لكزس LX 570','solaris'=>'هيونداي سولاريس',default=>'تويوتا '.match($modelKey){'gxr'=>'لاندكروزر GXR','hilux'=>'هايلكس GR سبورت','vxr'=>'لاندكروزر VXR','executive'=>'لاندكروزر Executive'}};
        $nameEn=match($modelKey){'lx'=>'Lexus LX 570','solaris'=>'Hyundai Solaris','gxr'=>'Toyota Land Cruiser GXR','hilux'=>'Toyota Hilux GR Sport','vxr'=>'Toyota Land Cruiser VXR','executive'=>'Toyota Land Cruiser Executive'};
        $insertImage->execute([$carId,'public/assets/images/cars/'.$image,$nameAr,$nameEn]);
        $pdo->prepare('DELETE FROM car_features WHERE car_id=?')->execute([$carId]);
        $limit=$modelKey==='solaris'?3:count($featureIds);foreach(array_slice($featureIds,0,$limit) as $featureId)$insertFeature->execute([$carId,$featureId]);
    }
    $pdo->commit();echo "Six showcase cars imported successfully.\n";
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();fwrite(STDERR,$e->getMessage()."\n");exit(1);}
