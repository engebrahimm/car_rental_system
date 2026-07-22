<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/middleware/auth.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/app/helpers/settings.php';

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$status = $_GET['status'] ?? '';
$branch = (int) ($_GET['branch_id'] ?? 0);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = date('Y-m-d');

$valid = ['pending','under_review','confirmed','ready_for_pickup','active','completed','overdue','cancelled','rejected','no_show'];
if (!in_array($status, $valid, true)) $status = '';
$labels = [
    'pending'=>'قيد المراجعة','under_review'=>'تحت المراجعة','confirmed'=>'مؤكد',
    'ready_for_pickup'=>'جاهز للاستلام','active'=>'نشط','completed'=>'مكتمل',
    'overdue'=>'متأخر','cancelled'=>'ملغي','rejected'=>'مرفوض','no_show'=>'لم يحضر'
];

$where = ['DATE(b.created_at) BETWEEN ? AND ?'];
$params = [$from, $to];
if ($status) { $where[] = 'b.status=?'; $params[] = $status; }
if ($branch) { $where[] = 'b.pickup_branch_id=?'; $params[] = $branch; }

$sql = "SELECT b.id,b.booking_number,b.created_at,b.pickup_at,b.return_at,b.status,b.total_amount,b.currency_code,
 u.first_name,u.last_name,cb.name_ar brand,cm.name_ar model,br.name_ar branch
 FROM bookings b
 JOIN customer_profiles cp ON cp.id=b.customer_id JOIN users u ON u.id=cp.user_id
 JOIN cars c ON c.id=b.car_id JOIN car_models cm ON cm.id=c.model_id JOIN car_brands cb ON cb.id=cm.brand_id
 JOIN branches br ON br.id=b.pickup_branch_id
 WHERE " . implode(' AND ', $where) . " ORDER BY b.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$total = array_sum(array_column($rows, 'total_amount'));

$paidSql = "SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN bookings b ON b.id=p.booking_id WHERE p.status='paid' AND " . implode(' AND ', $where);
$paid = $pdo->prepare($paidSql);
$paid->execute($params);
$paidTotal = (float) $paid->fetchColumn();
$branches = $pdo->query('SELECT id,name_ar FROM branches WHERE status=1 ORDER BY name_ar')->fetchAll();

if (isset($_GET['export'])) {
    require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

    $book = new PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $book->getActiveSheet();
    $sheet->setTitle('تقرير الحجوزات');
    $sheet->setRightToLeft(true);
    $sheet->setShowGridlines(false);

    $navy = '062C61'; $blue = '087DF1'; $bright = '00A8FF';
    $light = 'EAF5FF'; $line = 'DCE7F3'; $ink = '10213A'; $muted = '65758B';
    $companyAr = app_setting($pdo, 'company_name_ar', 'مساركم');
    $companyEn = app_setting($pdo, 'company_name_en', 'MASARCOM');

    $sheet->mergeCells('C1:H1');
    $sheet->setCellValue('C1', $companyAr . ' | ' . $companyEn);
    $sheet->mergeCells('C2:H2');
    $sheet->setCellValue('C2', 'تقرير الحجوزات والتشغيل');
    $sheet->mergeCells('A4:H4');
    $filterText = 'الفترة: ' . $from . ' إلى ' . $to;
    if ($status) $filterText .= '  •  الحالة: ' . ($labels[$status] ?? $status);
    if ($branch) {
        foreach ($branches as $item) if ((int)$item['id'] === $branch) $filterText .= '  •  الفرع: ' . $item['name_ar'];
    }
    $sheet->setCellValue('A4', $filterText);

    $sheet->mergeCells('A5:B5'); $sheet->setCellValue('A5', 'عدد الحجوزات: ' . count($rows));
    $sheet->mergeCells('C5:E5'); $sheet->setCellValue('C5', 'إجمالي الحجوزات: ' . number_format((float)$total, 2) . ' USD');
    $sheet->mergeCells('F5:H5'); $sheet->setCellValue('F5', 'المدفوع فعلياً: ' . number_format($paidTotal, 2) . ' USD');

    $headers = ['رقم الحجز','العميل','السيارة','الفرع','الاستلام','الحالة','الإجمالي','العملة'];
    $sheet->fromArray($headers, null, 'A7');
    $rowNumber = 8;
    foreach ($rows as $row) {
        $sheet->setCellValueExplicit('A'.$rowNumber, (string)$row['booking_number'], PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValue('B'.$rowNumber, trim($row['first_name'].' '.$row['last_name']));
        $sheet->setCellValue('C'.$rowNumber, $row['brand'].' '.$row['model']);
        $sheet->setCellValue('D'.$rowNumber, $row['branch']);
        $sheet->setCellValue('E'.$rowNumber, PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new DateTime($row['pickup_at'])));
        $sheet->setCellValue('F'.$rowNumber, $labels[$row['status']] ?? $row['status']);
        $sheet->setCellValue('G'.$rowNumber, (float)$row['total_amount']);
        $sheet->setCellValue('H'.$rowNumber, $row['currency_code']);
        if ($rowNumber % 2 === 0) $sheet->getStyle('A'.$rowNumber.':H'.$rowNumber)->getFill()->setFillType('solid')->getStartColor()->setARGB('F8FBFF');
        $rowNumber++;
    }
    $lastDataRow = $rowNumber - 1;
    $sheet->mergeCells('A'.$rowNumber.':F'.$rowNumber);
    $sheet->setCellValue('A'.$rowNumber, 'الإجمالي');
    $sheet->setCellValue('G'.$rowNumber, $rows ? '=SUM(G8:G'.$lastDataRow.')' : 0);
    $sheet->setCellValue('H'.$rowNumber, 'USD');

    $sheet->getStyle('A1:H2')->getFill()->setFillType('solid')->getStartColor()->setARGB($navy);
    $sheet->getStyle('A1:H2')->getFont()->setName('Arial')->setColor(new PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
    $sheet->getStyle('C1')->getFont()->setSize(20)->setBold(true);
    $sheet->getStyle('C2')->getFont()->setSize(11)->setBold(true)->getColor()->setARGB('8FD1FF');
    $sheet->getStyle('C1:H2')->getAlignment()->setHorizontal('right')->setVertical('center');
    $sheet->getStyle('A4:H4')->getFill()->setFillType('solid')->getStartColor()->setARGB($light);
    $sheet->getStyle('A4:H4')->getFont()->setColor(new PhpOffice\PhpSpreadsheet\Style\Color($navy))->setBold(true);
    $sheet->getStyle('A4:H5')->getAlignment()->setHorizontal('center')->setVertical('center');
    $sheet->getStyle('A5:H5')->getFont()->setBold(true)->setColor(new PhpOffice\PhpSpreadsheet\Style\Color($ink));
    $sheet->getStyle('A5:H5')->getBorders()->getOutline()->setBorderStyle('thin')->getColor()->setARGB($line);
    $sheet->getStyle('A7:H7')->getFill()->setFillType('solid')->getStartColor()->setARGB($blue);
    $sheet->getStyle('A7:H7')->getFont()->setBold(true)->setColor(new PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
    $sheet->getStyle('A7:H'.$rowNumber)->getAlignment()->setVertical('center')->setHorizontal('center');
    $sheet->getStyle('A8:H'.$rowNumber)->getFont()->setName('Arial')->setSize(10)->setColor(new PhpOffice\PhpSpreadsheet\Style\Color($ink));
    $sheet->getStyle('A8:H'.$rowNumber)->getBorders()->getBottom()->setBorderStyle('hair')->getColor()->setARGB($line);
    if ($rows) $sheet->getStyle('E8:E'.$lastDataRow)->getNumberFormat()->setFormatCode('yyyy-mm-dd hh:mm');
    $sheet->getStyle('G8:G'.$rowNumber)->getNumberFormat()->setFormatCode('#,##0.00');
    $sheet->getStyle('A'.$rowNumber.':H'.$rowNumber)->getFill()->setFillType('solid')->getStartColor()->setARGB($navy);
    $sheet->getStyle('A'.$rowNumber.':H'.$rowNumber)->getFont()->setBold(true)->setColor(new PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));

    $sheet->getRowDimension(1)->setRowHeight(34); $sheet->getRowDimension(2)->setRowHeight(25);
    $sheet->getRowDimension(4)->setRowHeight(28); $sheet->getRowDimension(5)->setRowHeight(32); $sheet->getRowDimension(7)->setRowHeight(30);
    for ($r = 8; $r <= $rowNumber; $r++) $sheet->getRowDimension($r)->setRowHeight(27);
    foreach (['A'=>21,'B'=>24,'C'=>30,'D'=>24,'E'=>22,'F'=>19,'G'=>16,'H'=>12] as $col=>$width) $sheet->getColumnDimension($col)->setWidth($width);
    $sheet->freezePane('A8');
    $sheet->setAutoFilter('A7:H'.max(7, $lastDataRow));
    $sheet->getPageSetup()->setOrientation('landscape')->setPaperSize(9)->setFitToWidth(1)->setFitToHeight(0);
    $sheet->getPageMargins()->setTop(.35)->setBottom(.35)->setLeft(.3)->setRight(.3);
    $sheet->getHeaderFooter()->setOddFooter('&Rصفحة &P من &N&Cتم إنشاء التقرير في '.date('Y-m-d H:i'));

    $logoPath = dirname(__DIR__, 2) . '/public/assets/images/logo.png';
    if (is_file($logoPath)) {
        $drawing = new PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
        $drawing->setName('MASARCOM')->setDescription('MASARCOM logo')->setPath($logoPath)->setHeight(60)->setCoordinates('A1')->setOffsetX(12)->setOffsetY(7)->setWorksheet($sheet);
    }

    $filename = 'masarcom-bookings-' . $from . '-to-' . $to . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Cache-Control: max-age=0');
    header('X-Content-Type-Options: nosniff');
    (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
    $book->disconnectWorksheets();
    exit;
}

$pageTitle = 'التقارير';
require dirname(__DIR__) . '/includes/header.php';
?>
<div class="d-flex justify-content-between mb-4"><div><h1 class="h3 fw-bold mb-1">التقارير</h1><p class="text-secondary mb-0">تقارير حجوزات احترافية قابلة للتصفية والتصدير.</p></div></div>
<div class="card border-0 shadow-sm mb-4"><div class="card-body"><form class="row g-3">
<div class="col-md-3"><label class="form-label">من</label><input class="form-control" type="date" name="from" value="<?=h($from)?>"></div>
<div class="col-md-3"><label class="form-label">إلى</label><input class="form-control" type="date" name="to" value="<?=h($to)?>"></div>
<div class="col-md-3"><label class="form-label">الحالة</label><select class="form-select" name="status"><option value="">كل الحالات</option><?php foreach($valid as $v):?><option value="<?=h($v)?>" <?=$status===$v?'selected':''?>><?=h($labels[$v])?></option><?php endforeach;?></select></div>
<div class="col-md-3"><label class="form-label">الفرع</label><select class="form-select" name="branch_id"><option value="0">كل الفروع</option><?php foreach($branches as $br):?><option value="<?=(int)$br['id']?>" <?=$branch===(int)$br['id']?'selected':''?>><?=h($br['name_ar'])?></option><?php endforeach;?></select></div>
<div class="col-12 d-flex gap-2"><button class="btn btn-primary">تطبيق</button><button class="btn btn-outline-success" name="export" value="1">تصدير Excel منسق</button></div>
</form></div></div>
<div class="row g-3 mb-4"><?php foreach([['عدد الحجوزات',count($rows)],['قيمة الحجوزات',number_format((float)$total,2).' USD'],['المدفوع الفعلي',number_format($paidTotal,2).' USD']] as $item):?><div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><div class="text-secondary"><?=h($item[0])?></div><div class="h3 fw-bold"><?=h((string)$item[1])?></div></div></div></div><?php endforeach;?></div>
<div class="card border-0 shadow-sm"><div class="card-body"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>الحجز</th><th>العميل</th><th>السيارة</th><th>الفرع</th><th>الاستلام</th><th>الحالة</th><th>الإجمالي</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><a href="../bookings/view.php?id=<?=(int)$row['id']?>"><?=h($row['booking_number'])?></a></td><td><?=h($row['first_name'].' '.$row['last_name'])?></td><td><?=h($row['brand'].' '.$row['model'])?></td><td><?=h($row['branch'])?></td><td><?=date('Y-m-d',strtotime($row['pickup_at']))?></td><td><?=h($labels[$row['status']]??$row['status'])?></td><td><?=number_format((float)$row['total_amount'],2).' '.h($row['currency_code'])?></td></tr><?php endforeach;if(!$rows):?><tr><td colspan="7" class="text-center py-4 text-secondary">لا توجد نتائج.</td></tr><?php endif;?></tbody></table></div></div></div>
<?php require dirname(__DIR__) . '/includes/footer.php';
