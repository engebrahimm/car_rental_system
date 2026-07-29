<?php
$currentSection=basename(dirname($_SERVER['SCRIPT_NAME']??''));
$nav=[
['group'=>'overview','key'=>'admin','url'=>$adminBase.'/index.php','label'=>'لوحة التحكم','icon'=>'grid'],
['group'=>'overview','key'=>'reports','url'=>$adminBase.'/reports/index.php','label'=>'التقارير','icon'=>'chart'],
['group'=>'fleet','key'=>'branches','url'=>$adminBase.'/branches/index.php','label'=>'الفروع','icon'=>'branch'],
['group'=>'fleet','key'=>'brands','url'=>$adminBase.'/brands/index.php','label'=>'الماركات','icon'=>'tag'],
['group'=>'fleet','key'=>'categories','url'=>$adminBase.'/categories/index.php','label'=>'التصنيفات','icon'=>'layers'],
['group'=>'fleet','key'=>'models','url'=>$adminBase.'/models/index.php','label'=>'الموديلات','icon'=>'box'],
['group'=>'fleet','key'=>'cars','url'=>$adminBase.'/cars/index.php','label'=>'السيارات','icon'=>'car'],
['group'=>'fleet','key'=>'features','url'=>$adminBase.'/features/index.php','label'=>'المميزات','icon'=>'spark'],
['group'=>'fleet','key'=>'extras','url'=>$adminBase.'/extras/index.php','label'=>'الخدمات الإضافية','icon'=>'plus'],
['group'=>'fleet','key'=>'inspections','url'=>$adminBase.'/inspections/index.php','label'=>'فحوصات السيارات','icon'=>'check'],
['group'=>'fleet','key'=>'maintenance','url'=>$adminBase.'/maintenance/index.php','label'=>'الصيانة','icon'=>'tool'],
['group'=>'operations','key'=>'customers','url'=>$adminBase.'/customers/index.php','label'=>'العملاء','icon'=>'users'],
['group'=>'operations','key'=>'bookings','url'=>$adminBase.'/bookings/index.php','label'=>'الحجوزات','icon'=>'calendar'],
['group'=>'operations','key'=>'payments','url'=>$adminBase.'/payments/index.php','label'=>'المدفوعات','icon'=>'wallet'],
['group'=>'operations','key'=>'payment-methods','url'=>$adminBase.'/payment-methods/index.php','label'=>'وسائل الدفع','icon'=>'card'],
['group'=>'experience','key'=>'reviews','url'=>$adminBase.'/reviews/index.php','label'=>'التقييمات','icon'=>'star'],
['group'=>'experience','key'=>'messages','url'=>$adminBase.'/messages/index.php','label'=>'رسائل التواصل','icon'=>'message'],
['group'=>'experience','key'=>'pages','url'=>$adminBase.'/pages/index.php','label'=>'صفحات الموقع','icon'=>'file'],
['group'=>'system','key'=>'staff','url'=>$adminBase.'/staff/index.php','label'=>'الموظفون','icon'=>'badge','super'=>true],
['group'=>'system','key'=>'roles','url'=>$adminBase.'/roles/index.php','label'=>'الأدوار والصلاحيات','icon'=>'shield','super'=>true],
['group'=>'system','key'=>'settings','url'=>$adminBase.'/settings/index.php','label'=>'الإعدادات','icon'=>'settings']
];
$groups=['overview'=>'نظرة عامة','fleet'=>'إدارة الأسطول','operations'=>'العمليات','experience'=>'المحتوى والتجربة','system'=>'إدارة النظام'];
$navPermissions=['branches'=>'cars.view','brands'=>'cars.view','categories'=>'cars.view','models'=>'cars.view','cars'=>'cars.view','features'=>'cars.view','extras'=>'cars.view','customers'=>'customers.view','bookings'=>'bookings.view','payments'=>'payments.view','payment-methods'=>'payments.view','inspections'=>'bookings.update','maintenance'=>'maintenance.manage','reports'=>'reports.view','reviews'=>'customers.verify','messages'=>'customers.verify','pages'=>'settings.manage','settings'=>'settings.manage'];
$icons=[
'grid'=>'<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
'chart'=>'<path d="M4 19V9M10 19V5M16 19v-7M22 19H2"/>','branch'=>'<circle cx="12" cy="5" r="2"/><circle cx="5" cy="19" r="2"/><circle cx="19" cy="19" r="2"/><path d="M12 7v5M5 17v-2a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v2"/>',
'tag'=>'<path d="M20 13 13 20 4 11V4h7l9 9Z"/><circle cx="8.5" cy="8.5" r="1"/>','layers'=>'<path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 17l9 5 9-5"/>','box'=>'<path d="m21 8-9 5-9-5 9-5 9 5Z"/><path d="M3 8v8l9 5 9-5V8M12 13v8"/>',
'car'=>'<path d="m5 11 2-5h10l2 5M3 14h18v4H3z"/><circle cx="6.5" cy="18.5" r="1.5"/><circle cx="17.5" cy="18.5" r="1.5"/>','spark'=>'<path d="m12 3 1.6 4.4L18 9l-4.4 1.6L12 15l-1.6-4.4L6 9l4.4-1.6L12 3ZM5 16l.8 2.2L8 19l-2.2.8L5 22l-.8-2.2L2 19l2.2-.8L5 16Z"/>','plus'=>'<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
'check'=>'<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>','tool'=>'<path d="M14.7 6.3a4 4 0 0 0-5-5L12 3.6 8.6 7 6.3 4.7a4 4 0 0 0 5 5L4 17l3 3 7.7-7.7a4 4 0 0 0 5-5L17.4 9 15 6.6l-.3-.3Z"/>',
'users'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>','calendar'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>','wallet'=>'<path d="M20 7V5a2 2 0 0 0-2-2H5a3 3 0 0 0 0 6h16v10a2 2 0 0 1-2 2H5a3 3 0 0 1-3-3V6"/><path d="M16 14h2"/>',
'card'=>'<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18M7 15h4"/>',
'star'=>'<path d="m12 2 3 6 7 .9-5 4.8 1.3 6.8L12 17.2l-6.3 3.3L7 13.7 2 8.9 9 8l3-6Z"/>','message'=>'<path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v8Z"/>','file'=>'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
'badge'=>'<circle cx="12" cy="8" r="4"/><path d="M6 21v-2a6 6 0 0 1 12 0v2"/>','shield'=>'<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>','settings'=>'<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-2.8 2.8-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6v.2h-4V21a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1L4.2 17l.1-.1a1.7 1.7 0 0 0 .3-1.9A1.7 1.7 0 0 0 3 14H2.8v-4H3a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9L4.2 7 7 4.2l.1.1a1.7 1.7 0 0 0 1.9.3A1.7 1.7 0 0 0 10 3V2.8h4V3a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1L19.8 7l-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.6 1h.2v4H21a1.7 1.7 0 0 0-1.6 1Z"/>'
];
$visible=[];
foreach($nav as $item){
    if(!empty($item['super'])&&($_SESSION['admin_role']??'')!=='super_admin')continue;
    if(($_SESSION['admin_role']??'')!=='super_admin'&&isset($navPermissions[$item['key']])&&!in_array($navPermissions[$item['key']],$_SESSION['admin_permissions']??[],true))continue;
    $visible[$item['group']][]=$item;
}
?>
<aside class="sidebar" id="adminSidebar">
    <div class="admin-brand">
        <img src="/car_rental_system/public/assets/images/logo.png" alt="مساركم">
        <span><strong>مساركم</strong><small>MASARCOM</small></span>
        <button class="sidebar-close mobile-menu" type="button" onclick="document.getElementById('sidebarOverlay').click()" aria-label="إغلاق القائمة">
            <svg viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
    </div>
    <nav class="sidebar-nav" aria-label="القائمة الإدارية">
    <?php foreach($groups as $groupKey=>$groupLabel):if(empty($visible[$groupKey]))continue;$groupActive=false;foreach($visible[$groupKey] as $groupItem){if($currentSection===$groupItem['key']){$groupActive=true;break;}}?>
        <details class="nav-group <?=$groupActive?'is-current':''?>" <?=$groupActive?'open':''?>>
            <summary class="nav-group-label">
                <span><?=h($groupLabel)?></span>
                <svg class="nav-group-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </summary>
            <div class="nav-group-items">
            <?php foreach($visible[$groupKey] as $item):?>
            <a class="<?=$currentSection===$item['key']?'active':''?>" href="<?=h($item['url'])?>">
                <span class="nav-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><?=$icons[$item['icon']]?></svg></span>
                <span><?=h($item['label'])?></span>
            </a>
            <?php endforeach;?>
            </div>
        </details>
    <?php endforeach;?>
    </nav>
    <a class="sidebar-site-link" href="/car_rental_system/index.php" target="_blank">
        <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M14 3h7v7M10 14 21 3M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5"/></svg></span>
        <span>عرض الموقع</span>
    </a>
</aside>
