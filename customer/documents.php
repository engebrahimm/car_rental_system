<?php
declare(strict_types=1);

require_once dirname(__DIR__).'/app/middleware/customer_auth.php';
require_once dirname(__DIR__).'/app/helpers/i18n.php';
require_once dirname(__DIR__).'/app/helpers/private_files.php';
require_once dirname(__DIR__).'/config/database.php';

$rtl = $lang === 'ar';
$errors = [];
$success = '';
$profileStmt = $pdo->prepare('SELECT id FROM customer_profiles WHERE user_id=?');
$profileStmt->execute([$_SESSION['customer_user_id']]);
$customerId = (int)$profileStmt->fetchColumn();
if (!$customerId) exit('Customer profile not found.');

function saveCustomerDocumentImage(array $file,string $side,bool $rtl): string {
    if (($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) throw new RuntimeException($rtl?'اختر صورة الوثيقة.':'Choose the document image.');
    if (($file['size']??0)>5*1024*1024) throw new RuntimeException($rtl?'حجم الصورة أكبر من 5 ميجابايت.':'Image exceeds 5 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $map=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if(!isset($map[$mime])) throw new RuntimeException($rtl?'استخدم صورة JPG أو PNG أو WEBP.':'Use JPG, PNG or WEBP.');
    $directory=private_upload_directory('customer_documents');
    $name=$side.'_'.bin2hex(random_bytes(12)).'.'.$map[$mime];
    if(!move_uploaded_file($file['tmp_name'],$directory.'/'.$name)) throw new RuntimeException($rtl?'تعذر حفظ الصورة.':'Could not save image.');
    return private_relative_path('customer_documents',$name);
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        if(!hash_equals($_SESSION['public_csrf']??'',$_POST['csrf_token']??'')) throw new RuntimeException($rtl?'الطلب غير صالح.':'Invalid request.');
        $type=$_POST['document_type']??'';
        if(!in_array($type,['identity','driving_license','passport'],true)) throw new RuntimeException($rtl?'نوع الوثيقة غير صحيح.':'Invalid document type.');
        $number=trim($_POST['document_number']??'');
        $expires=$_POST['expires_at']??'';
        if($number===''||$expires===''||strtotime($expires)<=time()) throw new RuntimeException($rtl?'أدخل رقم الوثيقة وتاريخ انتهاء مستقبليًا.':'Enter a number and future expiry date.');
        $front=saveCustomerDocumentImage($_FILES['front_image']??[],'front',$rtl);
        $back=null;
        if(($_FILES['back_image']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) $back=saveCustomerDocumentImage($_FILES['back_image'],'back',$rtl);
        $pdo->prepare("INSERT INTO customer_documents(customer_id,document_type,document_number,issuing_country,issued_at,expires_at,front_image,back_image,verification_status,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,'pending',NOW(),NOW())")->execute([$customerId,$type,$number,trim($_POST['issuing_country']??'')?:null,($_POST['issued_at']??'')?:null,$expires,$front,$back]);
        $success=$rtl?'تم رفع الوثيقة وهي الآن قيد المراجعة.':'Document uploaded and pending review.';
    } catch(Throwable $exception) {
        $errors[]=$exception instanceof RuntimeException?$exception->getMessage():($rtl?'تعذر رفع الوثيقة.':'Upload failed.');
    }
}

$docsStmt=$pdo->prepare('SELECT * FROM customer_documents WHERE customer_id=? ORDER BY id DESC');
$docsStmt->execute([$customerId]);
$docs=$docsStmt->fetchAll();
$names=['identity'=>[$rtl?'هوية':'Identity'],'driving_license'=>[$rtl?'رخصة قيادة':'Driving licence'],'passport'=>[$rtl?'جواز سفر':'Passport']];
$states=['pending'=>[$rtl?'قيد المراجعة':'Pending','pending'],'verified'=>[$rtl?'معتمدة':'Verified','verified'],'rejected'=>[$rtl?'مرفوضة':'Rejected','rejected'],'expired'=>[$rtl?'منتهية':'Expired','expired']];
$latestTypes=[];
foreach($docs as $doc) if(!isset($latestTypes[$doc['document_type']])) $latestTypes[$doc['document_type']]=$doc;
$ready=(isset($latestTypes['identity'])||isset($latestTypes['passport']))&&isset($latestTypes['driving_license']);
$siteTitle=$rtl?'وثائقي':'My documents';
$hideSiteFooter=true;
require dirname(__DIR__).'/includes/site_header.php';
?>
<section class="customer-documents-page"><div class="container customer-page-shell">
    <div class="customer-page-toolbar"><div class="customer-page-title"><span><?=$rtl?'مركز الوثائق':'DOCUMENT CENTRE'?></span><h1><?=$rtl?'الهوية ورخصة القيادة':'Identity and driving licence'?></h1><p><?=$rtl?'يمكن رفع الوثائق أثناء الحجز، وهذه الصفحة لإدارتها أو استبدالها.':'Documents can be uploaded during booking; manage or replace them here.'?></p></div><a class="customer-page-back" href="dashboard.php">← <?=$rtl?'العودة للحساب':'Back to account'?></a></div>
    <?php foreach($errors as $error):?><div class="alert alert-danger py-2 small"><?=e($error)?></div><?php endforeach;?>
    <?php if($success):?><div class="alert alert-success py-2 small"><?=e($success)?></div><?php endif;?>
    <div class="documents-panel">
        <div class="document-readiness"><div><strong><?=$ready?($rtl?'الوثائق الأساسية مرفوعة':'Required documents uploaded'):($rtl?'تحتاج هوية سارية ورخصة قيادة':'A valid ID and licence are required')?></strong><span><?=$rtl?'لن تستطيع إرسال حجز جديد قبل اكتمال الوثيقتين.':'A new booking cannot be submitted without both documents.'?></span></div><span class="document-status <?=$ready?'verified':'pending'?>"><?=$ready?($rtl?'جاهز للحجز':'Ready'):($rtl?'غير مكتمل':'Incomplete')?></span></div>
        <div class="document-list"><?php foreach($latestTypes as $doc):$state=$states[$doc['verification_status']]??[$doc['verification_status'],'pending'];?><article class="document-card"><div class="document-card-head"><h3><?=e($names[$doc['document_type']][0]??$doc['document_type'])?></h3><span class="document-status <?=e($state[1])?>"><?=e($state[0])?></span></div><p><?=$rtl?'رقم الوثيقة: ':'Number: '?><?=e($doc['document_number'])?><br><?=$rtl?'صالحة حتى: ':'Valid until: '?><?=e($doc['expires_at'])?></p><?php if($doc['rejection_reason']):?><div class="alert alert-danger py-2 small mt-2 mb-0"><?=e($doc['rejection_reason'])?></div><?php endif;?></article><?php endforeach;?><?php if(!$latestTypes):?><div class="reviews-empty" style="grid-column:1/-1"><?=$rtl?'لم ترفع أي وثائق حتى الآن. يمكنك رفعها هنا أو أثناء الحجز.':'No documents yet. Upload here or during booking.'?></div><?php endif;?></div>
        <details class="document-upload-toggle"><summary class="btn btn-outline-primary btn-sm"><?=$rtl?'رفع أو استبدال وثيقة':'Upload or replace a document'?></summary><form class="document-upload-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?=e($_SESSION['public_csrf'])?>"><div class="customer-form-grid"><div class="customer-field is-third"><label><?=$rtl?'نوع الوثيقة':'Type'?></label><select class="form-select" name="document_type" required><option value="identity"><?=$rtl?'هوية':'Identity'?></option><option value="driving_license"><?=$rtl?'رخصة قيادة':'Driving licence'?></option><option value="passport"><?=$rtl?'جواز سفر':'Passport'?></option></select></div><div class="customer-field is-third"><label><?=$rtl?'رقم الوثيقة':'Number'?></label><input class="form-control" name="document_number" required></div><div class="customer-field is-third"><label><?=$rtl?'بلد الإصدار':'Issuing country'?></label><input class="form-control" name="issuing_country"></div><div class="customer-field"><label><?=$rtl?'تاريخ الإصدار':'Issued at'?></label><input class="form-control" type="date" name="issued_at"></div><div class="customer-field"><label><?=$rtl?'تاريخ الانتهاء':'Expires at'?></label><input class="form-control" type="date" name="expires_at" required></div><div class="customer-field"><label><?=$rtl?'صورة الوجه الأمامي':'Front image'?></label><input class="form-control" type="file" name="front_image" accept="image/jpeg,image/png,image/webp" required></div><div class="customer-field"><label><?=$rtl?'صورة الوجه الخلفي (اختياري)':'Back image (optional)'?></label><input class="form-control" type="file" name="back_image" accept="image/jpeg,image/png,image/webp"></div><div class="customer-form-actions"><button class="btn btn-primary" type="submit"><?=$rtl?'رفع الوثيقة':'Upload document'?></button></div></div></form></details>
    </div>
</div></section>
<?php require dirname(__DIR__).'/includes/site_footer.php'; ?>
