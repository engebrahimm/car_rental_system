<?php
declare(strict_types=1);

require_once __DIR__.'/app/helpers/i18n.php';
require_once __DIR__.'/config/database.php';

$rtl = $lang === 'ar';
$branches = $pdo->query('SELECT * FROM branches WHERE status=1 ORDER BY id')->fetchAll();
$siteTitle = $rtl ? 'فروعنا' : 'Our branches';
require __DIR__.'/includes/site_header.php';
?>
<section class="public-page branches-public"><div class="container">
    <header class="public-page-hero">
        <a href="index.php" class="page-eyebrow text-decoration-none"><?= $rtl?'العودة للرئيسية':'Back home' ?></a>
        <h1><?= $rtl?'فروع أقرب إلى مسارك':'Branches closer to your journey' ?></h1>
        <p><?= $rtl?'اختر موقع الاستلام والإعادة الأنسب، وتعرّف على أوقات العمل ورقم التواصل.':'Choose the most convenient pickup and return branch, its hours and phone number.' ?></p>
    </header>

    <div class="branches-grid">
        <?php foreach ($branches as $index => $branch): $address=$rtl?$branch['address_ar']:$branch['address_en']; ?>
            <article class="public-branch-card">
                <div class="public-branch-top">
                    <span class="public-branch-number"><?= sprintf('%02d',$index+1) ?></span>
                    <span class="public-branch-status"><i></i><?= $rtl?'مفتوح للحجوزات':'Open for bookings' ?></span>
                </div>
                <h2><?= e($rtl?$branch['name_ar']:$branch['name_en']) ?></h2>
                <p class="public-branch-city"><?= e($branch['city']) ?></p>
                <div class="public-branch-info">
                    <div><span><?= $rtl?'العنوان':'Address' ?></span><strong><?= e($address) ?></strong></div>
                    <div><span><?= $rtl?'ساعات العمل':'Opening hours' ?></span><strong><?= e(substr((string)$branch['opening_time'],0,5)) ?> — <?= e(substr((string)$branch['closing_time'],0,5)) ?></strong></div>
                    <div><span><?= $rtl?'الهاتف':'Phone' ?></span><a href="tel:<?= e((string)$branch['phone']) ?>"><?= e($branch['phone']?:'—') ?></a></div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if (!$branches): ?>
        <div class="details-card empty-state text-center"><h2><?= $rtl?'سيتم الإعلان عن الفروع قريبًا':'Branches will be announced soon' ?></h2></div>
    <?php endif; ?>
</div></section>
<?php require __DIR__.'/includes/site_footer.php'; ?>
