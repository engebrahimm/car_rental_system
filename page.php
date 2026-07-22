<?php
declare(strict_types=1);
require_once __DIR__.'/app/helpers/i18n.php';
require_once __DIR__.'/config/database.php';

$slug=preg_replace('/[^a-z0-9_-]/','',strtolower($_GET['slug']??''));
$stmt=$pdo->prepare('SELECT * FROM pages WHERE slug=? AND status=1 LIMIT 1');
$stmt->execute([$slug]);
$page=$stmt->fetch();
if(!$page){http_response_code(404);exit($lang==='ar'?'الصفحة غير موجودة.':'Page not found.');}
$rtl=$lang==='ar';
$siteTitle=$rtl?$page['title_ar']:$page['title_en'];
$rawContent=trim((string)($rtl?$page['content_ar']:$page['content_en']));
$intros=[
    'about'=>$rtl?'تعرف على الرؤية والقيم التي تقود تجربة مساركم.':'Discover the vision and values behind MASARCOM.',
    'faq'=>$rtl?'إجابات واضحة عن الحجز والاستلام والدفع والاستخدام.':'Clear answers about booking, pickup, payment and vehicle use.',
    'privacy'=>$rtl?'كيف نحمي بياناتك ونستخدمها بمسؤولية.':'How we protect and responsibly use your information.',
    'terms'=>$rtl?'القواعد التي تنظم استخدام المنصة وخدمة التأجير.':'The rules governing platform use and rental services.',
];

function renderStructuredContent(string $content): string {
    $lines=preg_split('/\R/u',$content)?:[];$html='';$inList=false;
    foreach($lines as $line){$line=trim($line);if($line===''){if($inList){$html.='</ul>';$inList=false;}continue;}
        if(str_starts_with($line,'## ')){if($inList){$html.='</ul>';$inList=false;}$html.='<h2>'.e(substr($line,3)).'</h2>';continue;}
        if(str_starts_with($line,'- ')){if(!$inList){$html.='<ul>';$inList=true;}$html.='<li>'.e(substr($line,2)).'</li>';continue;}
        if($inList){$html.='</ul>';$inList=false;}$html.='<p>'.e($line).'</p>';
    }
    if($inList)$html.='</ul>';return $html;
}

function renderFaq(string $content): string {
    $parts=preg_split('/(?=^## )/mu',$content,-1,PREG_SPLIT_NO_EMPTY)?:[];$html='<div class="faq-list">';
    foreach($parts as $index=>$part){$lines=preg_split('/\R/u',trim($part))?:[];$question=trim((string)array_shift($lines));$question=preg_replace('/^##\s*/u','',$question);$answer=trim(implode("\n",$lines));if($question==='')continue;$html.='<details class="faq-item"'.($index===0?' open':'').'><summary>'.e($question).'<span aria-hidden="true">+</span></summary><div><p>'.nl2br(e($answer)).'</p></div></details>';}
    return $html.'</div>';
}

require __DIR__.'/includes/site_header.php';
?>
<section class="public-page"><div class="container public-page-container"><header class="public-page-hero"><a href="index.php" class="page-eyebrow text-decoration-none"><?=$rtl?'العودة للرئيسية':'Back home'?></a><h1><?=e($siteTitle)?></h1><p><?=e($intros[$slug]??($rtl?'معلومات مهمة من مساركم.':'Important information from MASARCOM.'))?></p></header><article class="public-content public-content-<?=e($slug)?>"><?=$slug==='faq'?renderFaq($rawContent):renderStructuredContent($rawContent)?></article><aside class="public-page-cta"><div><strong><?=$rtl?'ما زال لديك سؤال؟':'Still have a question?'?></strong><span><?=$rtl?'فريق مساركم جاهز لمساعدتك.':'The MASARCOM team is ready to help.'?></span></div><a class="btn btn-primary" href="contact.php"><?=$rtl?'تواصل معنا':'Contact us'?></a></aside></div></section>
<?php require __DIR__.'/includes/site_footer.php';
