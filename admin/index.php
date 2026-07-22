<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/middleware/auth.php';
require_once dirname(__DIR__).'/config/database.php';
$queries=['cars'=>'SELECT COUNT(*) FROM cars','available'=>"SELECT COUNT(*) FROM cars WHERE status='available'",'rented'=>"SELECT COUNT(*) FROM cars WHERE status='rented'",'pending'=>"SELECT COUNT(*) FROM bookings WHERE status IN ('pending','under_review')",'active'=>"SELECT COUNT(*) FROM bookings WHERE status IN ('active','overdue')",'customers'=>'SELECT COUNT(*) FROM customer_profiles','month_bookings'=>"SELECT COUNT(*) FROM bookings WHERE created_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')",'revenue'=>"SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='paid' AND COALESCE(paid_at,created_at)>=DATE_FORMAT(CURDATE(),'%Y-%m-01')"];
$stats=[];foreach($queries as $key=>$sql)$stats[$key]=$pdo->query($sql)->fetchColumn();
$recent=$pdo->query("SELECT b.id,b.booking_number,b.status,b.pickup_at,b.total_amount,b.currency_code,u.first_name,u.last_name,cb.name_ar brand,cm.name_ar model FROM bookings b JOIN customer_profiles cp ON cp.id=b.customer_id JOIN users u ON u.id=cp.user_id JOIN cars c ON c.id=b.car_id JOIN car_models cm ON cm.id=c.model_id JOIN car_brands cb ON cb.id=cm.brand_id ORDER BY b.id DESC LIMIT 8")->fetchAll();
$labels=['pending'=>'قيد المراجعة','under_review'=>'تحت المراجعة','confirmed'=>'مؤكد','ready_for_pickup'=>'جاهز للاستلام','active'=>'نشط','overdue'=>'متأخر','completed'=>'مكتمل','cancelled'=>'ملغي','rejected'=>'مرفوض','no_show'=>'لم يحضر'];
$cards=[
['إجمالي السيارات',$stats['cars'],'car','#0b7df0','#edf6ff','إجمالي مركبات الأسطول'],
['السيارات المتاحة',$stats['available'],'check','#15966f','#eaf8f3','جاهزة للحجز الآن'],
['السيارات المؤجرة',$stats['rented'],'key','#8b5cf6','#f3efff','قيد الاستخدام حاليًا'],
['بانتظار المراجعة',$stats['pending'],'clock','#e58b16','#fff6e8','تحتاج إلى إجراء'],
['الحجوزات النشطة',$stats['active'],'calendar','#0875df','#edf6ff','رحلات جارية'],
['إجمالي العملاء',$stats['customers'],'users','#db4d73','#fff0f4','حسابات مسجلة'],
['حجوزات الشهر',$stats['month_bookings'],'receipt','#0c9b9a','#e9fafa','منذ بداية الشهر'],
['إيرادات الشهر',number_format((float)$stats['revenue'],2).' USD','wallet','#15966f','#eaf8f3','مدفوعات مكتملة']
];
$icons=[
'car'=>'<path d="m5 11 2-5h10l2 5M3 14h18v4H3z"/><circle cx="6.5" cy="18.5" r="1.5"/><circle cx="17.5" cy="18.5" r="1.5"/>',
'check'=>'<path d="m5 12 4 4L19 6"/><circle cx="12" cy="12" r="9"/>','key'=>'<circle cx="8" cy="15" r="4"/><path d="m11 12 8-8M15 8l2 2M17 6l2 2"/>','clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>','users'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>','receipt'=>'<path d="M6 2h12v20l-3-2-3 2-3-2-3 2V2Z"/><path d="M9 7h6M9 11h6M9 15h4"/>','wallet'=>'<path d="M20 7V5a2 2 0 0 0-2-2H5a3 3 0 0 0 0 6h16v10a2 2 0 0 1-2 2H5a3 3 0 0 1-3-3V6"/><path d="M16 14h2"/>'
];
$pageTitle='لوحة التحكم';require __DIR__.'/includes/header.php';
?>
<section class="saas-dashboard-head">
    <div><h1>مرحبًا، <?=h((string)($_SESSION['admin_name']??'المدير'))?></h1><p>هذه نظرة سريعة على أداء مساركم ونشاط التأجير الحالي.</p></div>
    <a class="btn btn-primary" href="reports/index.php"><svg viewBox="0 0 24 24"><path d="M4 19V9M10 19V5M16 19v-7M22 19H2"/></svg>التقارير التفصيلية</a>
</section>

<section class="saas-stat-grid" aria-label="مؤشرات الأداء">
<?php foreach($cards as $card):?>
    <article class="saas-stat-card" style="--stat-color:<?=h($card[3])?>;--stat-soft:<?=h($card[4])?>">
        <div class="saas-stat-top">
            <div><div class="saas-stat-label"><?=h($card[0])?></div><div class="saas-stat-value"><?=h((string)$card[1])?></div></div>
            <span class="saas-stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><?=$icons[$card[2]]??$icons['car']?></svg></span>
        </div>
        <div class="saas-stat-meta"><?=h($card[5])?></div>
    </article>
<?php endforeach;?>
</section>

<section class="card saas-panel">
    <div class="card-body">
        <div class="saas-panel-head">
            <div><h2>أحدث الحجوزات</h2><p>آخر العمليات المسجلة في النظام</p></div>
            <a class="saas-panel-link" href="bookings/index.php">عرض كل الحجوزات ←</a>
        </div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>رقم الحجز</th><th>العميل</th><th>السيارة</th><th>الاستلام</th><th>الإجمالي</th><th>الحالة</th><th></th></tr></thead>
                <tbody>
                <?php foreach($recent as $b):?>
                    <tr>
                        <td><span class="booking-number"><?=h($b['booking_number'])?></span></td>
                        <td><strong><?=h($b['first_name'].' '.$b['last_name'])?></strong></td>
                        <td><?=h($b['brand'].' '.$b['model'])?></td>
                        <td><?=date('Y-m-d',strtotime($b['pickup_at']))?></td>
                        <td><strong><?=number_format((float)$b['total_amount'],2).' '.h($b['currency_code'])?></strong></td>
                        <td><span class="status-pill"><?=h($labels[$b['status']]??$b['status'])?></span></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="bookings/view.php?id=<?=(int)$b['id']?>">التفاصيل</a></td>
                    </tr>
                <?php endforeach;if(!$recent):?><tr><td colspan="7" class="text-center py-5 text-secondary">لا توجد حجوزات حتى الآن.</td></tr><?php endif;?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php require __DIR__.'/includes/footer.php';
