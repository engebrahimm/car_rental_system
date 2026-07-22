<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/middleware/auth.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $pdo->prepare(
    'SELECT c.*, b.name_ar branch_ar, cc.name_ar category_ar,
            cb.name_ar brand_ar, cm.name_ar model_ar
     FROM cars c
     JOIN branches b ON b.id = c.branch_id
     JOIN car_categories cc ON cc.id = c.category_id
     JOIN car_models cm ON cm.id = c.model_id
     JOIN car_brands cb ON cb.id = cm.brand_id
     WHERE c.id = ?'
);
$stmt->execute([$id]);
$car = $stmt->fetch();

if (!$car) {
    http_response_code(404);
    exit('السيارة غير موجودة.');
}

$imageStmt = $pdo->prepare(
    'SELECT image_path
     FROM car_images
     WHERE car_id = ?
     ORDER BY is_primary DESC, sort_order, id'
);
$imageStmt->execute([$id]);
$carImages = $imageStmt->fetchAll(PDO::FETCH_COLUMN);

$featureStmt = $pdo->prepare(
    'SELECT f.name_ar
     FROM features f
     JOIN car_features cf ON cf.feature_id = f.id
     WHERE cf.car_id = ?
     ORDER BY f.name_ar'
);
$featureStmt->execute([$id]);
$carFeatures = $featureStmt->fetchAll(PDO::FETCH_COLUMN);

$statusLabels = [
    'available' => 'متاحة',
    'rented' => 'مؤجرة',
    'maintenance' => 'في الصيانة',
    'inactive' => 'غير نشطة',
];
$status = (string) $car['status'];
$statusLabel = $statusLabels[$status] ?? $status;
$carName = trim($car['brand_ar'] . ' ' . $car['model_ar']);

$specs = [
    'التصنيف' => $car['category_ar'],
    'الفرع' => $car['branch_ar'],
    'رقم اللوحة' => $car['plate_number'],
    'رقم الهيكل' => $car['vin_number'] ?: '—',
    'السنة' => $car['year'],
    'اللون' => $car['color_ar'],
    'المقاعد' => $car['seats_count'] . ' مقاعد',
    'قراءة العداد' => number_format((float) $car['current_mileage']) . ' كم',
];
$prices = [
    'يومي' => number_format((float) $car['daily_price'], 2),
    'أسبوعي' => $car['weekly_price'] ? number_format((float) $car['weekly_price'], 2) : '—',
    'شهري' => $car['monthly_price'] ? number_format((float) $car['monthly_price'], 2) : '—',
    'التأمين' => number_format((float) $car['deposit_amount'], 2),
];

$pageTitle = 'تفاصيل السيارة';
require dirname(__DIR__) . '/includes/header.php';
?>

<?php if (!empty($_SESSION['flash'])): ?>
    <div class="alert alert-<?= h($_SESSION['flash']['type']) ?>">
        <?= h($_SESSION['flash']['message']) ?>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<section class="car-view-panel" aria-labelledby="carViewTitle">
    <header class="car-view-head">
        <div class="car-view-heading">
            <div class="car-view-title-row">
                <h2 id="carViewTitle"><?= h($carName) ?></h2>
                <span class="car-status car-status-<?= h($status) ?>"><?= h($statusLabel) ?></span>
            </div>
            <p><?= h((string) $car['category_ar']) ?> · <?= h((string) $car['year']) ?> · <?= h((string) $car['plate_number']) ?></p>
        </div>
        <nav class="car-view-actions" aria-label="إجراءات السيارة">
            <a class="car-action car-action-primary" href="edit.php?id=<?= $id ?>">تعديل البيانات</a>
            <a class="car-action" href="images.php?car_id=<?= $id ?>">إدارة الصور</a>
            <a class="car-action" href="features.php?car_id=<?= $id ?>">المميزات</a>
        </nav>
    </header>

    <div class="car-view-layout">
        <div class="car-gallery">
            <div class="car-gallery-stage">
                <?php if ($carImages): ?>
                    <img id="carGalleryMain"
                         src="/car_rental_system/<?= h((string) $carImages[0]) ?>"
                         alt="<?= h('صورة ' . $carName) ?>">
                <?php else: ?>
                    <div class="car-gallery-empty">لا توجد صورة مضافة لهذه السيارة</div>
                <?php endif; ?>
            </div>
            <?php if (count($carImages) > 1): ?>
                <div class="car-gallery-thumbs" aria-label="صور السيارة">
                    <?php foreach ($carImages as $index => $imagePath): ?>
                        <button class="car-gallery-thumb<?= $index === 0 ? ' is-active' : '' ?>"
                                type="button"
                                data-image="/car_rental_system/<?= h((string) $imagePath) ?>"
                                aria-label="عرض الصورة <?= $index + 1 ?>">
                            <img src="/car_rental_system/<?= h((string) $imagePath) ?>" alt="">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="car-view-details">
            <section class="car-info-section" aria-labelledby="vehicleInfoTitle">
                <div class="car-section-title">
                    <h3 id="vehicleInfoTitle">بيانات المركبة</h3>
                    <span>المعلومات الأساسية والتشغيلية</span>
                </div>
                <dl class="car-spec-grid">
                    <?php foreach ($specs as $label => $value): ?>
                        <div class="car-spec-item">
                            <dt><?= h($label) ?></dt>
                            <dd><?= h((string) $value) ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>

            <section class="car-info-section car-pricing-section" aria-labelledby="pricingTitle">
                <div class="car-section-title">
                    <h3 id="pricingTitle">الأسعار والتأمين</h3>
                    <span>جميع القيم بالدولار</span>
                </div>
                <dl class="car-price-grid">
                    <?php foreach ($prices as $label => $value): ?>
                        <div>
                            <dt><?= h($label) ?></dt>
                            <dd><?= h($value) ?><small><?= $value !== '—' ? ' USD' : '' ?></small></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>

            <section class="car-info-section car-features-section" aria-labelledby="featuresTitle">
                <div class="car-section-title">
                    <h3 id="featuresTitle">المميزات</h3>
                    <span><?= count($carFeatures) ?> ميزة مسجلة</span>
                </div>
                <?php if ($carFeatures): ?>
                    <div class="car-feature-list">
                        <?php foreach ($carFeatures as $feature): ?>
                            <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 12 3 3 7-7"/></svg><?= h($feature) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="car-features-empty">لم تحدد مميزات لهذه السيارة بعد.</p>
                <?php endif; ?>
            </section>
        </div>
    </div>
</section>

<?php if (count($carImages) > 1): ?>
<script>
document.querySelectorAll('.car-gallery-thumb').forEach(function (thumb) {
    thumb.addEventListener('click', function () {
        var main = document.getElementById('carGalleryMain');
        if (!main) return;
        main.src = thumb.dataset.image;
        document.querySelectorAll('.car-gallery-thumb').forEach(function (item) {
            item.classList.toggle('is-active', item === thumb);
        });
    });
});
</script>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
