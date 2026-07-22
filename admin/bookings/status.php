<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/app/middleware/auth.php';
require_once dirname(__DIR__,2).'/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location:index.php'); exit; }
$id=filter_input(INPUT_POST,'booking_id',FILTER_VALIDATE_INT);
$newStatus=(string)($_POST['status']??''); $notes=trim((string)($_POST['notes']??''));
if(!$id || !hash_equals($_SESSION['csrf_token']??'',$_POST['csrf_token']??'')){
    $_SESSION['flash']=['type'=>'danger','message'=>'الطلب غير صالح.']; header('Location:index.php'); exit;
}
$transitions=['pending'=>['under_review','confirmed','rejected','cancelled'],'under_review'=>['confirmed','rejected','cancelled'],'confirmed'=>['ready_for_pickup','cancelled','no_show'],'ready_for_pickup'=>['active','cancelled','no_show'],'active'=>['completed','overdue'],'overdue'=>['completed'],'rejected'=>[],'cancelled'=>[],'completed'=>[],'no_show'=>[]];
try{
    $pdo->beginTransaction();
    $stmt=$pdo->prepare('SELECT * FROM bookings WHERE id=? FOR UPDATE'); $stmt->execute([$id]); $booking=$stmt->fetch();
    if(!$booking) throw new RuntimeException('الحجز غير موجود.');
    if(!in_array($newStatus,$transitions[$booking['status']]??[],true)) throw new RuntimeException('لا يمكن الانتقال إلى الحالة المحددة.');
    if(in_array($newStatus,['rejected','cancelled'],true) && $notes==='') throw new RuntimeException('اكتب سبب الرفض أو الإلغاء.');
    if(in_array($newStatus,['confirmed','ready_for_pickup','active'],true)){
        $overlap=$pdo->prepare("SELECT COUNT(*) FROM bookings WHERE car_id=? AND id<>? AND status IN ('confirmed','ready_for_pickup','active','overdue') AND pickup_at<? AND return_at>?");
        $overlap->execute([$booking['car_id'],$id,$booking['return_at'],$booking['pickup_at']]);
        if((int)$overlap->fetchColumn()>0) throw new RuntimeException('يوجد حجز متعارض لهذه السيارة في الفترة نفسها.');
    }
    $sql="UPDATE bookings SET status=?,admin_notes=CASE WHEN ?<>'' THEN ? ELSE admin_notes END"; $params=[$newStatus,$notes,$notes];
    if(in_array($newStatus,['confirmed','ready_for_pickup','active','completed'],true) && empty($booking['approved_at'])){ $sql.=',approved_by=?,approved_at=NOW()'; $params[]=$_SESSION['admin_user_id']; }
    if($newStatus==='active') $sql.=',actual_pickup_at=COALESCE(actual_pickup_at,NOW())';
    if($newStatus==='completed') $sql.=',actual_return_at=COALESCE(actual_return_at,NOW())';
    if($newStatus==='cancelled') $sql.=',cancellation_reason=?';
    if($newStatus==='cancelled') $params[]=$notes;
    $sql.=' WHERE id=?'; $params[]=$id; $pdo->prepare($sql)->execute($params);
    $pdo->prepare('INSERT INTO booking_status_logs(booking_id,old_status,new_status,notes,changed_by,created_at) VALUES(?,?,?,?,?,NOW())')->execute([$id,$booking['status'],$newStatus,$notes?:null,$_SESSION['admin_user_id']]);
    $userStmt=$pdo->prepare('SELECT user_id FROM customer_profiles WHERE id=?');$userStmt->execute([$booking['customer_id']]);$customerUserId=(int)$userStmt->fetchColumn();
    if($customerUserId){$titles=['confirmed'=>'تم تأكيد حجزك','rejected'=>'تم رفض الحجز','cancelled'=>'تم إلغاء الحجز','ready_for_pickup'=>'السيارة جاهزة للاستلام','active'=>'بدأت فترة التأجير','completed'=>'اكتمل الحجز','overdue'=>'الحجز متأخر','under_review'=>'الحجز تحت المراجعة','no_show'=>'تم تسجيل عدم الحضور'];$titlesEn=['confirmed'=>'Booking confirmed','rejected'=>'Booking rejected','cancelled'=>'Booking cancelled','ready_for_pickup'=>'Car ready for pickup','active'=>'Rental started','completed'=>'Booking completed','overdue'=>'Booking overdue','under_review'=>'Booking under review','no_show'=>'No-show recorded'];$titleAr=$titles[$newStatus]??'تم تحديث حجزك';$titleEn=$titlesEn[$newStatus]??'Booking updated';$pdo->prepare("INSERT INTO notifications(user_id,title_ar,title_en,body_ar,body_en,type,related_type,related_id,created_at) VALUES(?,?,?,?,?,'booking','booking',?,NOW())")->execute([$customerUserId,$titleAr,$titleEn,'تم تحديث حالة الحجز رقم '.$booking['booking_number'].($notes?' — '.$notes:''),'The status of booking '.$booking['booking_number'].' was updated.'.($notes?' — '.$notes:''),$id]);}
    if(in_array($newStatus,['active','overdue'],true)) $pdo->prepare("UPDATE cars SET status='rented' WHERE id=?")->execute([$booking['car_id']]);
    elseif(in_array($newStatus,['completed','cancelled','rejected','no_show'],true)){
        $busy=$pdo->prepare("SELECT COUNT(*) FROM bookings WHERE car_id=? AND id<>? AND status IN ('confirmed','ready_for_pickup','active','overdue')"); $busy->execute([$booking['car_id'],$id]);
        if((int)$busy->fetchColumn()===0) $pdo->prepare("UPDATE cars SET status='available' WHERE id=? AND status IN ('reserved','rented')")->execute([$booking['car_id']]);
    }
    $pdo->commit(); $_SESSION['flash']=['type'=>'success','message'=>'تم تحديث الحجز والسيارة بنجاح.'];
}catch(Throwable $e){ if($pdo->inTransaction())$pdo->rollBack(); $_SESSION['flash']=['type'=>'danger','message'=>$e instanceof RuntimeException?$e->getMessage():'تعذر تحديث الحجز.']; }
header('Location:view.php?id='.(int)$id); exit;
