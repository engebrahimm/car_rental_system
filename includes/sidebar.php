<?php
$currentSection=basename(dirname($_SERVER['SCRIPT_NAME']??''));
$nav=[
 ['key'=>'admin','url'=>$adminBase.'/index.php','label'=>'لوحة التحكم'],
 ['key'=>'brands','url'=>$adminBase.'/brands/index.php','label'=>'الماركات'],
 ['key'=>'categories','url'=>$adminBase.'/categories/index.php','label'=>'التصنيفات'],
 ['key'=>'models','url'=>$adminBase.'/models/index.php','label'=>'الموديلات'],
 ['key'=>'cars','url'=>$adminBase.'/cars/index.php','label'=>'السيارات'],
 ['key'=>'features','url'=>$adminBase.'/features/index.php','label'=>'المميزات'],
 ['key'=>'customers','url'=>$adminBase.'/customers/index.php','label'=>'العملاء'],
 ['key'=>'bookings','url'=>$adminBase.'/bookings/index.php','label'=>'الحجوزات']
];
?>
<aside class="sidebar" id="adminSidebar"><div class="d-flex justify-content-between align-items-center mb-4"><div class="h4 fw-bold mb-0">تأجير السيارات</div><button class="btn btn-sm btn-outline-light mobile-menu" type="button" onclick="document.getElementById('sidebarOverlay').click()">✕</button></div><?php foreach($nav as $item):?><a class="<?=$currentSection===$item['key']?'active':''?>" href="<?=h($item['url'])?>"><?=h($item['label'])?></a><?php endforeach;?></aside>
