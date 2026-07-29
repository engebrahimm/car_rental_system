<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/middleware/auth.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/app/helpers/settings.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $pdo->prepare("SELECT b.*,u.first_name,u.last_name,u.email,u.phone,c.plate_number,c.vin_number AS vin,c.color_ar,
 cb.name_ar brand,cm.name_ar model,pb.name_ar pickup_branch,rb.name_ar return_branch,
 (SELECT ci.image_path FROM car_images ci WHERE ci.car_id=c.id ORDER BY ci.is_primary DESC,ci.sort_order,ci.id LIMIT 1) image_path
 FROM bookings b JOIN customer_profiles cp ON cp.id=b.customer_id JOIN users u ON u.id=cp.user_id
 JOIN cars c ON c.id=b.car_id JOIN car_models cm ON cm.id=c.model_id JOIN car_brands cb ON cb.id=cm.brand_id
 JOIN branches pb ON pb.id=b.pickup_branch_id JOIN branches rb ON rb.id=b.return_branch_id WHERE b.id=? LIMIT 1");
$stmt->execute([$id]);
$booking = $stmt->fetch();
if (!$booking) { http_response_code(404); exit('الحجز غير موجود.'); }

$extraStmt = $pdo->prepare('SELECT e.name_ar,be.quantity,be.total_price FROM booking_extras be JOIN extras e ON e.id=be.extra_id WHERE be.booking_id=? ORDER BY be.id');
$extraStmt->execute([$id]);
$extras = $extraStmt->fetchAll();

function contract_escape(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function contract_data_uri(string $path): string {
    if (!is_file($path)) return '';
    $mime = mime_content_type($path) ?: 'image/png';
    return 'data:' . $mime . ';base64,' . base64_encode((string)file_get_contents($path));
}
function contract_money(mixed $amount, string $currency): string { return number_format((float)$amount, 2) . ' ' . $currency; }

$settings = app_settings($pdo);
$companyAr = $settings['company_name_ar'] ?? 'مساركم';
$companyEn = $settings['company_name_en'] ?? 'MASARCOM';
$companyPhone = $settings['company_phone'] ?? '';
$companyEmail = $settings['company_email'] ?? '';
$companyAddress = $settings['company_address_ar'] ?? '';
$isPdf = ($_GET['download'] ?? '') === 'pdf';
$logoFile = $isPdf ? '/public/assets/images/pdf/logo.jpg' : '/public/assets/images/logo.png';
$logoUri = contract_data_uri(dirname(__DIR__, 2) . $logoFile);
$carUri = '';
if (!empty($booking['image_path'])) {
    $projectRoot = realpath(dirname(__DIR__, 2));
    $imagePath = (string)$booking['image_path'];
    if ($isPdf && strtolower(pathinfo($imagePath, PATHINFO_EXTENSION)) === 'png') {
        $imagePath = 'public/assets/images/cars/pdf/' . pathinfo($imagePath, PATHINFO_FILENAME) . '.jpg';
    }
    $candidate = realpath(dirname(__DIR__, 2) . '/' . ltrim($imagePath, '/\\'));
    if ($projectRoot && $candidate && str_starts_with($candidate, $projectRoot)) $carUri = contract_data_uri($candidate);
}
$currency = (string)$booking['currency_code'];

ob_start();
?><!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>عقد تأجير <?=contract_escape($booking['booking_number'])?></title>
<?php if (!$isPdf) require dirname(__DIR__, 2) . '/includes/favicon.php'; ?>
<style>
@page{size:A4 portrait;margin:10mm}*{box-sizing:border-box}body{margin:0;background:#edf3f9;color:#14233a;font-family:"DejaVu Sans",Tahoma,Arial,sans-serif;font-size:11px;line-height:1.65}.contract-toolbar{position:sticky;top:0;z-index:5;display:flex;justify-content:center;gap:9px;padding:13px;background:rgba(255,255,255,.94);border-bottom:1px solid #dce7f3;backdrop-filter:blur(10px)}.contract-toolbar a,.contract-toolbar button{border:0;border-radius:10px;padding:10px 16px;font:700 13px inherit;text-decoration:none;cursor:pointer}.primary{background:#087df1;color:#fff}.secondary{background:#fff;color:#062c61;border:1px solid #cbdbea!important}.contract-sheet{width:190mm;min-height:277mm;margin:22px auto;padding:14mm;background:#fff;box-shadow:0 18px 55px rgba(6,44,97,.14);border-radius:4px;position:relative;overflow:hidden}.contract-sheet:before{content:"";position:absolute;right:0;top:0;width:9px;height:100%;background:linear-gradient(#087df1,#00a8ff,#062c61)}.brand-header{width:100%;border-collapse:collapse;border-bottom:2px solid #087df1;padding-bottom:9px;margin-bottom:12px}.brand-header td{vertical-align:middle;padding:0 0 9px}.logo-cell{width:78px}.logo{width:64px;height:64px;object-fit:contain;padding:5px;border-radius:15px;background:#edf7ff}.company-name{font-size:20px;font-weight:800;color:#062c61;line-height:1.25}.company-name span{display:block;color:#087df1;font-size:9px;letter-spacing:3px;margin-top:3px;direction:ltr}.company-meta{text-align:left;color:#65758b;font-size:8.5px;line-height:1.75}.contract-heading{width:100%;border-collapse:collapse;margin:13px 0}.contract-heading td{vertical-align:middle}.contract-heading h1{margin:0;color:#062c61;font-size:22px}.contract-heading p{margin:2px 0 0;color:#65758b}.contract-number{text-align:left;direction:ltr}.contract-number strong{display:inline-block;padding:8px 12px;border-radius:8px;background:#eaf5ff;color:#0871db;font-size:13px}.section{margin-top:12px}.section-title{margin:0 0 7px;padding:6px 9px;border-right:4px solid #087df1;background:#f4f8fd;color:#062c61;font-size:12px;font-weight:800}.info-table,.finance-table,.signature-table{width:100%;border-collapse:separate;border-spacing:6px}.info-table td{width:50%;padding:8px 10px;border:1px solid #dce7f3;border-radius:7px;background:#fbfdff;vertical-align:top}.label{display:block;color:#728299;font-size:8px;margin-bottom:2px}.value{display:block;color:#14233a;font-size:10.5px;font-weight:700}.vehicle-wrap{width:100%;border-collapse:collapse;border:1px solid #dce7f3;background:#f8fbff}.vehicle-wrap td{padding:10px;vertical-align:middle}.vehicle-image-cell{width:145px}.vehicle-image{display:block;width:130px;height:84px;object-fit:contain;padding:7px;border-radius:9px;background:radial-gradient(circle,#fff,#e4f1fb)}.vehicle-title{font-size:15px;font-weight:800;color:#062c61}.vehicle-detail{display:inline-block;margin:6px 0 0 8px;padding:4px 7px;border-radius:6px;background:#fff;border:1px solid #dce7f3;color:#65758b}.finance-table{border-spacing:0;border:1px solid #dce7f3;border-radius:8px;overflow:hidden}.finance-table td,.finance-table th{padding:7px 9px;border-bottom:1px solid #e7edf4;text-align:right}.finance-table th{background:#f2f7fc;color:#52647a;font-size:9px}.finance-table td:last-child,.finance-table th:last-child{text-align:left}.finance-table tr:last-child td{border-bottom:0}.finance-table .grand-total td{background:#062c61;color:#fff;font-size:13px;font-weight:800}.terms{margin:0;padding:0 20px 0 0;color:#344861}.terms li{margin:3px 0}.acknowledgement{margin-top:10px;padding:9px 11px;border:1px dashed #9ebbd7;border-radius:7px;background:#f8fbff;color:#344861}.signature-table{margin-top:20px;border-spacing:10px}.signature-table td{height:70px;padding:8px;border:1px solid #cbd9e7;border-radius:7px;vertical-align:top;text-align:center;color:#52647a}.signature-line{display:block;margin:28px auto 0;border-top:1px solid #8296aa;width:80%}.contract-footer{margin-top:12px;padding-top:8px;border-top:1px solid #dce7f3;text-align:center;color:#8795a8;font-size:8px}.watermark{position:absolute;left:18mm;bottom:14mm;font-size:42px;font-weight:800;color:rgba(8,125,241,.035);transform:rotate(-18deg);direction:ltr}
@media print{body{background:#fff}.contract-toolbar{display:none}.contract-sheet{width:auto;min-height:auto;margin:0;padding:0;box-shadow:none}.contract-sheet:before{right:-10mm}.section{break-inside:avoid}}
@media(max-width:800px){.contract-sheet{width:100%;min-height:0;margin:0;padding:18px;border-radius:0}.company-meta{display:none}.info-table td{display:block;width:100%;margin-bottom:6px}.vehicle-image-cell{width:110px}.vehicle-image{width:100px;height:72px}.contract-toolbar{flex-wrap:wrap}}
</style>
<?php if($isPdf):?><style>
html,body{margin:0!important;padding:0!important;background:#fff!important;font-size:9.2px!important;line-height:1.45!important}
.contract-toolbar,.watermark{display:none!important}.contract-sheet{display:block!important;width:auto!important;min-height:0!important;height:auto!important;margin:0!important;padding:0!important;border:0!important;border-radius:0!important;box-shadow:none!important;overflow:visible!important;position:static!important}.contract-sheet:before{display:none!important}
.brand-header{margin-bottom:6px!important}.brand-header td{padding-bottom:5px!important}.logo{width:48px!important;height:48px!important}.company-name{font-size:17px!important}.contract-heading{margin:6px 0!important}.contract-heading h1{font-size:17px!important}.section{margin-top:6px!important;page-break-inside:avoid}.section-title{margin-bottom:3px!important;padding:4px 7px!important;font-size:10px!important}.info-table,.signature-table{border-spacing:3px!important}.info-table td{padding:5px 7px!important}.vehicle-wrap td{padding:6px!important}.vehicle-image{width:105px!important;height:65px!important}.vehicle-title{font-size:12px!important}.finance-table td,.finance-table th{padding:4px 7px!important}.terms li{margin:1px 0!important}.acknowledgement{margin-top:4px!important;padding:5px 7px!important}.signature-table{margin-top:8px!important}.signature-table td{height:48px!important}.signature-line{margin-top:16px!important}.contract-footer{margin-top:5px!important;padding-top:4px!important}
</style><?php endif;?>
</head><body>
<?php if(!$isPdf):?><div class="contract-toolbar"><a class="secondary" href="view.php?id=<?=(int)$booking['id']?>">العودة للحجز</a><button class="secondary" type="button" onclick="window.print()">طباعة العقد</button><a class="primary" href="?id=<?=(int)$booking['id']?>&download=pdf">تنزيل PDF</a></div><?php endif;?>
<article class="contract-sheet">
<div class="watermark">MASARCOM</div>
<table class="brand-header"><tr><td class="logo-cell"><?php if($logoUri):?><img class="logo" src="<?=$logoUri?>" alt=""><?php endif;?></td><td><div class="company-name"><?=contract_escape($companyAr)?><span><?=contract_escape($companyEn)?></span></div></td><td class="company-meta"><?php if($companyAddress):?><?=contract_escape($companyAddress)?><br><?php endif;?><?php if($companyPhone):?>هاتف: <?=contract_escape($companyPhone)?><br><?php endif;?><?php if($companyEmail):?><?=contract_escape($companyEmail)?><?php endif;?></td></tr></table>
<table class="contract-heading"><tr><td><h1>عقد تأجير مركبة</h1><p>وثيقة رسمية لتنظيم اتفاقية تأجير السيارة بين الشركة والمستأجر</p></td><td class="contract-number"><span class="label">رقم العقد</span><strong><?=contract_escape($booking['booking_number'])?></strong><span class="label" style="margin-top:5px">تاريخ الإصدار: <?=date('Y-m-d')?></span></td></tr></table>

<section class="section"><h2 class="section-title">أولاً: بيانات المستأجر</h2><table class="info-table"><tr><td><span class="label">الاسم الكامل</span><span class="value"><?=contract_escape($booking['first_name'].' '.$booking['last_name'])?></span></td><td><span class="label">رقم الهاتف</span><span class="value"><?=contract_escape($booking['phone'] ?: '—')?></span></td></tr><tr><td><span class="label">البريد الإلكتروني</span><span class="value"><?=contract_escape($booking['email'])?></span></td><td><span class="label">رقم الحجز المرجعي</span><span class="value" dir="ltr"><?=contract_escape($booking['booking_number'])?></span></td></tr></table></section>

<section class="section"><h2 class="section-title">ثانياً: بيانات المركبة</h2><table class="vehicle-wrap"><tr><?php if($carUri):?><td class="vehicle-image-cell"><img class="vehicle-image" src="<?=$carUri?>" alt=""></td><?php endif;?><td><div class="vehicle-title"><?=contract_escape($booking['brand'].' '.$booking['model'])?></div><span class="vehicle-detail">اللوحة: <?=contract_escape($booking['plate_number'])?></span><span class="vehicle-detail">VIN: <?=contract_escape($booking['vin'] ?: '—')?></span><span class="vehicle-detail">اللون: <?=contract_escape($booking['color_ar'] ?: '—')?></span></td></tr></table></section>

<section class="section"><h2 class="section-title">ثالثاً: مدة ومكان التأجير</h2><table class="info-table"><tr><td><span class="label">فرع وموعد الاستلام</span><span class="value"><?=contract_escape($booking['pickup_branch'])?> — <?=date('Y-m-d H:i',strtotime($booking['pickup_at']))?></span></td><td><span class="label">فرع وموعد الإرجاع</span><span class="value"><?=contract_escape($booking['return_branch'])?> — <?=date('Y-m-d H:i',strtotime($booking['return_at']))?></span></td></tr><tr><td><span class="label">مدة الإيجار</span><span class="value"><?=(int)$booking['rental_days']?> يوم</span></td><td><span class="label">حالة الحجز وقت الإصدار</span><span class="value"><?=contract_escape($booking['status'])?></span></td></tr></table></section>

<section class="section"><h2 class="section-title">رابعاً: البيان المالي</h2><table class="finance-table"><thead><tr><th>البيان</th><th>القيمة</th></tr></thead><tbody><tr><td>قيمة الإيجار الأساسية</td><td><?=contract_money($booking['base_amount'],$currency)?></td></tr><?php if((float)$booking['extras_amount']>0):?><tr><td>الخدمات الإضافية<?php if($extras):?> (<?=contract_escape(implode('، ',array_column($extras,'name_ar')))?>)<?php endif;?></td><td><?=contract_money($booking['extras_amount'],$currency)?></td></tr><?php endif;?><?php if((float)$booking['discount_amount']>0):?><tr><td>الخصم</td><td>- <?=contract_money($booking['discount_amount'],$currency)?></td></tr><?php endif;?><tr><td>الضريبة</td><td><?=contract_money($booking['tax_amount'],$currency)?></td></tr><tr><td>مبلغ التأمين المسترد</td><td><?=contract_money($booking['deposit_amount'],$currency)?></td></tr><tr class="grand-total"><td>إجمالي العقد</td><td><?=contract_money($booking['total_amount'],$currency)?></td></tr></tbody></table></section>

<section class="section"><h2 class="section-title">خامساً: الشروط والأحكام</h2><ol class="terms"><li>يقر المستأجر باستلام المركبة بالحالة المثبتة في نموذج فحص التسليم ويلتزم بإعادتها بالحالة نفسها، باستثناء الاستهلاك الطبيعي.</li><li>يلتزم المستأجر باستخدام المركبة استخداماً نظامياً وعدم تسليمها لأي طرف غير مصرح له أو استعمالها في أنشطة مخالفة.</li><li>يتحمل المستأجر تكاليف الأضرار والمخالفات ورسوم التأخير التي تنشأ خلال مدة الإيجار وفق سياسة الشركة.</li><li>يجب إبلاغ الشركة فور وقوع حادث أو عطل، وعدم إجراء أي إصلاح دون موافقة كتابية مسبقة.</li><li>يتم رد مبلغ التأمين بعد فحص المركبة وتسوية أي مبالغ مستحقة، ويعد هذا العقد نافذاً بعد توقيع الطرفين.</li></ol><div class="acknowledgement">أقر بأنني قرأت جميع بيانات العقد وشروطه وفهمتها ووافقت عليها، وأن المعلومات الموضحة أعلاه صحيحة.</div></section>

<table class="signature-table"><tr><td><strong>المستأجر</strong><span class="signature-line"></span>الاسم والتوقيع</td><td><strong>ممثل الشركة</strong><span class="signature-line"></span>الاسم والتوقيع والختم</td></tr></table>
<footer class="contract-footer"><?=contract_escape($companyAr.' | '.$companyEn)?> — عقد مولد إلكترونياً من منصة مساركم — <?=contract_escape($booking['booking_number'])?></footer>
</article></body></html>
<?php
$html = (string) ob_get_clean();
if ($isPdf) {
    require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
    ob_start();
    ?><!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><style>
    @page{margin:11mm}body{font-family:dejavusans;color:#14233a;font-size:9.5pt;line-height:1.45;direction:rtl}.header,.data,.vehicle,.finance,.signatures{width:100%;border-collapse:collapse}.header{border-bottom:2px solid #087df1;margin-bottom:7mm}.header td{padding:0 0 4mm;vertical-align:middle}.header .logo-pdf{width:18mm;height:18mm;object-fit:contain}.company-pdf{font-size:17pt;font-weight:bold;color:#062c61}.company-pdf small{display:block;color:#087df1;font-size:7pt;letter-spacing:2px;direction:ltr}.meta-pdf{text-align:left;color:#65758b;font-size:7pt}.title-pdf{width:100%;margin-bottom:4mm;border-collapse:collapse}.title-pdf h1{margin:0;color:#062c61;font-size:18pt}.contract-id{padding:3mm;background:#eaf5ff;color:#0871db;font-weight:bold;text-align:center;direction:ltr;border-radius:2mm}.section-pdf{margin:3mm 0 1.5mm;padding:2mm 3mm;background:#f2f7fc;border-right:1.2mm solid #087df1;color:#062c61;font-size:10pt;font-weight:bold}.data{border-spacing:2mm;border-collapse:separate}.data td{width:50%;padding:2.3mm;border:1px solid #dce7f3;background:#fbfdff;vertical-align:top}.label-pdf{display:block;color:#728299;font-size:7pt}.value-pdf{display:block;margin-top:1mm;color:#14233a;font-weight:bold}.vehicle{border:1px solid #dce7f3;background:#f8fbff}.vehicle td{padding:3mm;vertical-align:middle}.vehicle .car-pdf{width:38mm;height:24mm;object-fit:contain}.vehicle-name{font-size:13pt;font-weight:bold;color:#062c61}.tag-pdf{display:inline-block;padding:1.5mm 2mm;margin:2mm 0 0 1mm;border:1px solid #dce7f3;background:#fff;color:#65758b}.finance th,.finance td{padding:2.1mm 3mm;border-bottom:1px solid #dce7f3}.finance th{background:#edf4fb;color:#52647a}.finance td:last-child,.finance th:last-child{text-align:left}.finance .total-pdf td{background:#062c61;color:#fff;font-weight:bold;font-size:11pt}.terms-pdf{margin:0;padding-right:6mm}.terms-pdf li{margin-bottom:1.5mm}.ack-pdf{margin-top:3mm;padding:2.5mm;border:1px dashed #9ebbd7;background:#f8fbff}.signatures{margin-top:8mm;border-spacing:4mm;border-collapse:separate}.signatures td{width:50%;height:23mm;padding:3mm;border:1px solid #cbd9e7;text-align:center;vertical-align:top}.line-pdf{margin:9mm auto 1.5mm;width:75%;border-top:1px solid #8296aa}.footer-pdf{margin-top:4mm;padding-top:2mm;border-top:1px solid #dce7f3;text-align:center;color:#8795a8;font-size:7pt}
    </style><style>
    @page{margin:8mm}body{font-size:8.4pt;line-height:1.28}.header{margin-bottom:3mm}.header td{padding-bottom:2mm}.company-pdf{font-size:15pt}.title-pdf{margin-bottom:2mm}.title-pdf h1{font-size:16pt}.contract-id{padding:2mm}.section-pdf{margin:2mm 0 1mm;padding:1.4mm 2.5mm;font-size:9pt}.data{border-spacing:1mm}.data td{padding:1.6mm 2mm}.label-pdf{font-size:6.2pt}.value-pdf{margin-top:.5mm}.vehicle td{padding:2mm}.vehicle-name{font-size:11pt}.tag-pdf{padding:1mm 1.5mm;margin-top:1mm}.finance th,.finance td{padding:1.35mm 2.5mm}.terms-pdf li{margin-bottom:.7mm}.ack-pdf{margin-top:1.5mm;padding:1.8mm 2mm}.signatures{margin-top:3mm;border-spacing:2mm}.signatures td{height:17mm;padding:2mm}.line-pdf{margin:5mm auto 1mm}.footer-pdf{margin-top:2mm;padding-top:1mm;font-size:6pt}
    </style></head><body>
    <table class="header"><tr><td style="width:22mm"><?php if($logoUri):?><img class="logo-pdf" src="<?=$logoUri?>" width="58" height="58"><?php endif;?></td><td><div class="company-pdf"><?=contract_escape($companyAr)?><small><?=contract_escape($companyEn)?></small></div></td><td class="meta-pdf"><?=contract_escape($companyAddress)?><br><?=contract_escape($companyPhone)?><br><?=contract_escape($companyEmail)?></td></tr></table>
    <table class="title-pdf"><tr><td><h1>عقد تأجير مركبة</h1><div style="color:#65758b">وثيقة رسمية لتنظيم اتفاقية تأجير السيارة بين الشركة والمستأجر</div></td><td style="width:48mm"><div class="label-pdf">رقم العقد</div><div class="contract-id"><?=contract_escape($booking['booking_number'])?></div><div class="label-pdf" style="margin-top:2mm">تاريخ الإصدار: <?=date('Y-m-d')?></div></td></tr></table>
    <div class="section-pdf">أولاً: بيانات المستأجر</div><table class="data"><tr><td><span class="label-pdf">الاسم الكامل</span><span class="value-pdf"><?=contract_escape($booking['first_name'].' '.$booking['last_name'])?></span></td><td><span class="label-pdf">رقم الهاتف</span><span class="value-pdf"><?=contract_escape($booking['phone']?:'—')?></span></td></tr><tr><td><span class="label-pdf">البريد الإلكتروني</span><span class="value-pdf"><?=contract_escape($booking['email'])?></span></td><td><span class="label-pdf">رقم الحجز المرجعي</span><span class="value-pdf" dir="ltr"><?=contract_escape($booking['booking_number'])?></span></td></tr></table>
    <div class="section-pdf">ثانياً: بيانات المركبة</div><table class="vehicle"><tr><?php if($carUri):?><td style="width:43mm"><img class="car-pdf" src="<?=$carUri?>" width="130" height="82"></td><?php endif;?><td><div class="vehicle-name"><?=contract_escape($booking['brand'].' '.$booking['model'])?></div><span class="tag-pdf">اللوحة: <?=contract_escape($booking['plate_number'])?></span><span class="tag-pdf">VIN: <?=contract_escape($booking['vin']?:'—')?></span><span class="tag-pdf">اللون: <?=contract_escape($booking['color_ar']?:'—')?></span></td></tr></table>
    <div class="section-pdf">ثالثاً: مدة ومكان التأجير</div><table class="data"><tr><td><span class="label-pdf">فرع وموعد الاستلام</span><span class="value-pdf"><?=contract_escape($booking['pickup_branch'])?> — <?=date('Y-m-d H:i',strtotime($booking['pickup_at']))?></span></td><td><span class="label-pdf">فرع وموعد الإرجاع</span><span class="value-pdf"><?=contract_escape($booking['return_branch'])?> — <?=date('Y-m-d H:i',strtotime($booking['return_at']))?></span></td></tr><tr><td><span class="label-pdf">مدة الإيجار</span><span class="value-pdf"><?=(int)$booking['rental_days']?> يوم</span></td><td><span class="label-pdf">حالة الحجز</span><span class="value-pdf"><?=contract_escape($booking['status'])?></span></td></tr></table>
    <div class="section-pdf">رابعاً: البيان المالي</div><table class="finance"><thead><tr><th>البيان</th><th>القيمة</th></tr></thead><tbody><tr><td>قيمة الإيجار الأساسية</td><td><?=contract_money($booking['base_amount'],$currency)?></td></tr><?php if((float)$booking['extras_amount']>0):?><tr><td>الخدمات الإضافية</td><td><?=contract_money($booking['extras_amount'],$currency)?></td></tr><?php endif;?><?php if((float)$booking['discount_amount']>0):?><tr><td>الخصم</td><td>- <?=contract_money($booking['discount_amount'],$currency)?></td></tr><?php endif;?><tr><td>الضريبة</td><td><?=contract_money($booking['tax_amount'],$currency)?></td></tr><tr><td>التأمين المسترد</td><td><?=contract_money($booking['deposit_amount'],$currency)?></td></tr><tr class="total-pdf"><td>إجمالي العقد</td><td><?=contract_money($booking['total_amount'],$currency)?></td></tr></tbody></table>
    <div class="section-pdf">خامساً: الشروط والأحكام</div><ol class="terms-pdf"><li>يقر المستأجر باستلام المركبة بالحالة المثبتة في فحص التسليم ويلتزم بإعادتها بالحالة نفسها، باستثناء الاستهلاك الطبيعي.</li><li>يلتزم المستأجر بالاستخدام النظامي للمركبة وعدم تسليمها لأي طرف غير مصرح له.</li><li>يتحمل المستأجر الأضرار والمخالفات ورسوم التأخير التي تنشأ خلال مدة الإيجار وفق سياسة الشركة.</li><li>يجب إبلاغ الشركة فور وقوع حادث أو عطل، ولا يجوز إجراء إصلاح دون موافقة مسبقة.</li><li>يرد مبلغ التأمين بعد فحص المركبة وتسوية المبالغ المستحقة، ويصبح العقد نافذاً بتوقيع الطرفين.</li></ol><div class="ack-pdf">أقر بأنني قرأت جميع بيانات العقد وشروطه وفهمتها ووافقت عليها، وأن المعلومات الموضحة أعلاه صحيحة.</div>
    <table class="signatures"><tr><td><strong>المستأجر</strong><div class="line-pdf"></div>الاسم والتوقيع</td><td><strong>ممثل الشركة</strong><div class="line-pdf"></div>الاسم والتوقيع والختم</td></tr></table><div class="footer-pdf"><?=contract_escape($companyAr.' | '.$companyEn)?> — عقد مولد إلكترونياً — <?=contract_escape($booking['booking_number'])?></div>
    </body></html><?php
    $pdfHtml = (string)ob_get_clean();
    $tempDir = dirname(__DIR__, 2) . '/tmp/mpdf';
    if (!is_dir($tempDir)) mkdir($tempDir, 0775, true);
    $mpdf = new Mpdf\Mpdf([
        'mode' => 'utf-8',
        'format' => 'A4',
        'orientation' => 'P',
        'tempDir' => $tempDir,
        'default_font' => 'dejavusans',
        'margin_left' => 10,
        'margin_right' => 10,
        'margin_top' => 10,
        'margin_bottom' => 10,
    ]);
    $mpdf->autoScriptToLang = true;
    $mpdf->autoLangToFont = true;
    $mpdf->SetDirectionality('rtl');
    $mpdf->WriteHTML($pdfHtml);
    $mpdf->Output('MASARCOM-Contract-'.$booking['booking_number'].'.pdf', Mpdf\Output\Destination::DOWNLOAD);
    exit;
}
echo $html;
