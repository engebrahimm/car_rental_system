<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/middleware/auth.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$sql = 'SELECT id,name_ar,name_en,logo_path,status,created_at FROM car_brands WHERE 1=1';
$params = [];
if ($search !== '') { $sql .= ' AND (name_ar LIKE :search OR name_en LIKE :search)'; $params['search'] = "%{$search}%"; }
if ($status === '1' || $status === '0') { $sql .= ' AND status = :status'; $params['status'] = (int)$status; }
$sql .= ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql); $stmt->execute($params); $brands = $stmt->fetchAll();

$pageTitle = 'إدارة الماركات';
require dirname(__DIR__) . '/includes/header.php';
?>
<?php if (!empty($_SESSION['flash'])): ?><div class="alert alert-<?= h($_SESSION['flash']['type']) ?>"><?= h($_SESSION['flash']['message']) ?></div><?php unset($_SESSION['flash']); endif; ?>
<div class="card shadow-sm"><div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><h2 class="h4 mb-1">ماركات السيارات</h2><div class="text-secondary">عدد النتائج: <?= count($brands) ?></div></div>
        <a class="btn btn-primary" href="create.php">إضافة ماركة</a>
    </div>
    <form class="row g-2 mb-4" method="get">
        <div class="col-md-6"><input class="form-control" name="search" value="<?= h($search) ?>" placeholder="ابحث بالاسم العربي أو الإنجليزي"></div>
        <div class="col-md-3"><select class="form-select" name="status"><option value="">كل الحالات</option><option value="1" <?= $status==='1'?'selected':'' ?>>نشطة</option><option value="0" <?= $status==='0'?'selected':'' ?>>غير نشطة</option></select></div>
        <div class="col-md-3 d-flex gap-2"><button class="btn btn-dark flex-fill">بحث</button><a class="btn btn-outline-secondary" href="index.php">مسح</a></div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead class="table-light"><tr><th>#</th><th>الاسم العربي</th><th>الاسم الإنجليزي</th><th>الحالة</th><th>تاريخ الإضافة</th><th>الإجراءات</th></tr></thead>
        <tbody>
        <?php if (!$brands): ?><tr><td colspan="6" class="text-center py-5 text-secondary">لا توجد ماركات.</td></tr><?php endif; ?>
        <?php foreach ($brands as $brand): ?><tr>
            <td><?= (int)$brand['id'] ?></td><td><?= h($brand['name_ar']) ?></td><td><?= h($brand['name_en']) ?></td>
            <td><span class="badge text-bg-<?= $brand['status'] ? 'success' : 'secondary' ?>"><?= $brand['status'] ? 'نشطة' : 'غير نشطة' ?></span></td>
            <td><?= h(date('Y-m-d', strtotime($brand['created_at']))) ?></td>
            <td class="d-flex gap-2"><a class="btn btn-sm btn-outline-primary" href="edit.php?id=<?= (int)$brand['id'] ?>">تعديل</a>
            <form method="post" action="delete.php" onsubmit="return confirm('هل أنت متأكد من حذف هذه الماركة؟');"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="id" value="<?= (int)$brand['id'] ?>"><button class="btn btn-sm btn-outline-danger">حذف</button></form></td>
        </tr><?php endforeach; ?>
        </tbody>
    </table></div>
</div></div>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

