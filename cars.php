<?php
declare(strict_types=1);

require_once __DIR__.'/config/database.php';
require_once __DIR__.'/app/helpers/i18n.php';

$rtl = $lang === 'ar';
$isGuest = empty($_SESSION['customer_user_id']) && empty($_SESSION['admin_user_id']);

// The moving fleet is now the shared car presentation for guests and signed-in users.
$guestFleetShowcase = true;
$search = $isGuest ? '' : trim((string)($_GET['search'] ?? ''));
$categoryId = $isGuest ? 0 : (filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT) ?: 0);
$transmission = $isGuest ? '' : (string)($_GET['transmission'] ?? '');
$fuel = $isGuest ? '' : (string)($_GET['fuel_type'] ?? '');

$sql = "SELECT
            c.id,
            c.year,
            c.transmission,
            c.fuel_type,
            c.seats_count,
            c.daily_price,
            cb.name_ar AS brand_ar,
            cb.name_en AS brand_en,
            cm.name_ar AS model_ar,
            cm.name_en AS model_en,
            cc.name_ar AS category_ar,
            cc.name_en AS category_en,
            (
                SELECT image_path
                FROM car_images ci
                WHERE ci.car_id = c.id
                ORDER BY ci.is_primary DESC, ci.sort_order
                LIMIT 1
            ) AS image_path
        FROM cars c
        JOIN car_models cm ON cm.id = c.model_id
        JOIN car_brands cb ON cb.id = cm.brand_id
        JOIN car_categories cc ON cc.id = c.category_id
        WHERE c.status = 'available'";
$params = [];

if ($search !== '') {
    $sql .= ' AND (cb.name_ar LIKE :s1 OR cb.name_en LIKE :s2 OR cm.name_ar LIKE :s3 OR cm.name_en LIKE :s4)';
    $searchValue = "%{$search}%";
    $params = ['s1' => $searchValue, 's2' => $searchValue, 's3' => $searchValue, 's4' => $searchValue];
}
if ($categoryId) {
    $sql .= ' AND c.category_id = :category_id';
    $params['category_id'] = $categoryId;
}
if (in_array($transmission, ['automatic', 'manual'], true)) {
    $sql .= ' AND c.transmission = :transmission';
    $params['transmission'] = $transmission;
}
if (in_array($fuel, ['petrol', 'diesel', 'electric', 'hybrid'], true)) {
    $sql .= ' AND c.fuel_type = :fuel_type';
    $params['fuel_type'] = $fuel;
}

$sql .= ' ORDER BY c.is_featured DESC, c.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$cars = $stmt->fetchAll();
$categories = $isGuest
    ? []
    : $pdo->query('SELECT id, name_ar, name_en FROM car_categories WHERE status = 1 ORDER BY sort_order')->fetchAll();

$siteTitle = $rtl ? 'السيارات' : 'Cars';
require __DIR__.'/includes/site_header.php';
?>

<?php if (!$isGuest): ?>
<section class="cars-page fleet-catalog-page">
    <div class="container">
        <header class="cars-intro">
            <div>
                <a href="index.php" class="page-eyebrow text-decoration-none"><?= $rtl ? 'العودة للرئيسية' : 'Back home' ?></a>
                <h1 class="section-title"><?= $rtl ? 'اختر سيارتك' : 'Choose your car' ?></h1>
                <p class="text-secondary mb-0"><?= $rtl ? 'أسطول مختار بعناية لكل طريق واحتياج.' : 'A carefully selected fleet for every road and need.' ?></p>
            </div>
            <div class="cars-count">
                <strong><?= count($cars) ?></strong>
                <span><?= $rtl ? 'سيارة متاحة' : 'cars available' ?></span>
            </div>
        </header>

        <div class="filters-panel cars-filters">
            <form class="row g-2 align-items-center">
                <div class="col-lg-3">
                    <input class="form-control" name="search" value="<?= e($search) ?>" placeholder="<?= $rtl ? 'الماركة أو الموديل' : 'Brand or model' ?>">
                </div>
                <div class="col-md-4 col-lg-2">
                    <select class="form-select" name="category_id">
                        <option value=""><?= $rtl ? 'كل التصنيفات' : 'All categories' ?></option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int)$category['id'] ?>" <?= $categoryId === (int)$category['id'] ? 'selected' : '' ?>><?= e($rtl ? $category['name_ar'] : $category['name_en']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 col-lg-2">
                    <select class="form-select" name="transmission">
                        <option value=""><?= $rtl ? 'كل النواقل' : 'All transmissions' ?></option>
                        <option value="automatic" <?= $transmission === 'automatic' ? 'selected' : '' ?>><?= $rtl ? 'أوتوماتيك' : 'Automatic' ?></option>
                        <option value="manual" <?= $transmission === 'manual' ? 'selected' : '' ?>><?= $rtl ? 'عادي' : 'Manual' ?></option>
                    </select>
                </div>
                <div class="col-md-4 col-lg-2">
                    <select class="form-select" name="fuel_type">
                        <option value=""><?= $rtl ? 'كل أنواع الوقود' : 'All fuel types' ?></option>
                        <?php foreach ([
                            'petrol' => $rtl ? 'بنزين' : 'Petrol',
                            'diesel' => $rtl ? 'ديزل' : 'Diesel',
                            'electric' => $rtl ? 'كهربائي' : 'Electric',
                            'hybrid' => $rtl ? 'هجين' : 'Hybrid',
                        ] as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $fuel === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-3 d-flex gap-2">
                    <button class="btn btn-primary flex-fill"><?= $rtl ? 'تطبيق الفلاتر' : 'Apply filters' ?></button>
                    <a class="btn btn-outline-secondary" href="cars.php"><?= $rtl ? 'مسح' : 'Clear' ?></a>
                </div>
            </form>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="guest-fleet guest-fleet-page<?= $isGuest ? '' : ' guest-fleet-results' ?>" aria-labelledby="fleet-cars-title">
    <div class="container">
        <div class="guest-fleet-head">
            <div>
                <span class="guest-fleet-kicker"><?= $rtl ? 'أسطول مساركم' : 'MASARCOM FLEET' ?></span>
                <h1 id="fleet-cars-title"><?= $rtl ? 'سيارة لكل مسار' : 'A car for every journey' ?></h1>
                <p><?= $rtl ? 'تصفّح صفَّي السيارات بانسيابية؛ ينتقل العرض أمامك تلقائيًا كل ثلاث ثوانٍ.' : 'Explore two moving rows of cars, advancing automatically every three seconds.' ?></p>
            </div>
            <?php if (count($cars) > 1): ?>
                <div class="guest-fleet-actions">
                    <button class="guest-fleet-control" type="button" data-fleet-prev aria-label="<?= $rtl ? 'السيارة السابقة' : 'Previous car' ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    </button>
                    <button class="guest-fleet-control" type="button" data-fleet-next aria-label="<?= $rtl ? 'السيارة التالية' : 'Next car' ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($cars): ?>
            <div class="guest-fleet-viewport guest-fleet-two-row-viewport" data-fleet-carousel data-fleet-rows="2">
                <div class="guest-fleet-track guest-fleet-two-row-track" data-fleet-track>
                    <?php foreach ($cars as $car):
                        $name = $rtl
                            ? $car['brand_ar'].' '.$car['model_ar']
                            : $car['brand_en'].' '.$car['model_en'];
                    ?>
                        <article class="guest-fleet-card" dir="<?= $rtl ? 'rtl' : 'ltr' ?>">
                            <a class="guest-fleet-card-link" href="car-details.php?id=<?= (int)$car['id'] ?>" aria-label="<?= e($name) ?>">
                                <div class="guest-fleet-media">
                                    <?php if ($car['image_path']): ?>
                                        <img src="/car_rental_system/<?= e($car['image_path']) ?>" alt="<?= e($name) ?>">
                                    <?php else: ?>
                                        <div class="guest-fleet-placeholder">🚗</div>
                                    <?php endif; ?>
                                    <span class="guest-fleet-year"><?= (int)$car['year'] ?></span>
                                    <span class="guest-fleet-view">
                                        <?= $rtl ? 'التفاصيل' : 'Details' ?>
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                    </span>
                                </div>
                                <div class="guest-fleet-card-body">
                                    <h2><?= e($name) ?></h2>
                                    <div class="guest-fleet-meta">
                                        <span><?= $car['transmission'] === 'automatic' ? ($rtl ? 'أوتوماتيك' : 'Automatic') : ($rtl ? 'عادي' : 'Manual') ?></span>
                                        <span><?= (int)$car['seats_count'] ?> <?= $rtl ? 'مقاعد' : 'Seats' ?></span>
                                        <span><?= e(ucfirst((string)$car['fuel_type'])) ?></span>
                                    </div>
                                    <div class="guest-fleet-price">
                                        <strong><?= number_format((float)$car['daily_price'], 2) ?></strong>
                                        <small><?= $rtl ? 'دولار / يوم' : 'USD / day' ?></small>
                                    </div>
                                </div>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="guest-fleet-bottom">
                <div class="guest-fleet-dots" data-fleet-dots aria-label="<?= $rtl ? 'مؤشرات السيارات' : 'Fleet slides' ?>"></div>
                <span class="guest-fleet-hint"><?= $rtl ? 'اضغط على أي سيارة لعرض التفاصيل داخل نافذة سريعة' : 'Select any car to preview it in a quick view' ?></span>
            </div>
        <?php else: ?>
            <div class="details-card empty-state text-center">
                <h2><?= $rtl ? 'لا توجد سيارات مطابقة' : 'No matching cars' ?></h2>
                <p class="text-secondary"><?= $rtl ? 'جرّب تغيير خيارات البحث.' : 'Try changing your search filters.' ?></p>
                <?php if (!$isGuest): ?>
                    <a class="btn btn-outline-primary" href="cars.php"><?= $rtl ? 'عرض كل السيارات' : 'Show all cars' ?></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<script defer src="/car_rental_system/public/assets/js/guest-fleet.js?v=6"></script>
<?php require __DIR__.'/includes/site_footer.php'; ?>
