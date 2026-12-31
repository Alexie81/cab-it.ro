<?php
declare(strict_types=1);
require_once __DIR__.'/editorial-seo.php';
require_once __DIR__.'/editorial-presentation.php';
require_once __DIR__.'/article-sources.php';
require_once __DIR__.'/editorial-images.php';
require_once __DIR__.'/article-commercial.php';
require_once __DIR__.'/article-purchase-evidence.php';
require_once __DIR__.'/commercial-resources.php';
function cabit_article_runtime(string $html): string
{
    $html=cabit_editorial_cover_markup(cabit_compiled_dates($html));
    $html=cabit_article_rates(cabit_wide_article($html));
    $html=cabit_article_sources_view(cabit_related_reading($html));
    $html=cabit_practical_article(cabit_article_commercial($html));
    $html=cabit_article_purchase_evidence($html);
    if(!str_contains($html,'/assets/css/content-pins.css'))$html=str_replace('</head>','<link rel="stylesheet" href="/assets/css/content-pins.css?v=20261202-3"></head>',$html);
    $html=str_replace(['article-engagement.js?v=20261202-news1','article-engagement.js?v=20261221-conversions1'],'article-engagement.js?v=20261221-conversions2',$html);
    return str_contains($html,'article-engagement.js')?$html:str_replace('</body>','<script defer src="/assets/js/article-engagement.js?v=20261221-conversions2"></script></body>',$html);
}
function cabit_article_public_html(string $html,?array $record=null,string $slug=''): string
{
    // Category covers are resolved at request time, so changing a default updates inherited covers too.
    $legacy=$record===null;
    if($legacy&&$slug!==''){
        require_once __DIR__.'/config.php';
        try{
            if(!is_file(CABIT_DATABASE_PATH))return cabit_article_runtime($html);
            $db=new PDO('sqlite:'.CABIT_DATABASE_PATH,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
            $q=$db->prepare("SELECT * FROM articles WHERE slug=? AND COALESCE(cover_image,'')='' LIMIT 1");$q->execute([$slug]);$record=$q->fetch(PDO::FETCH_ASSOC)?:null;
        }catch(PDOException $e){$record=null;}
    }
    if($record!==null&&empty($record['cover_image'])){
        require_once __DIR__.'/bootstrap.php';
        $effective=cabit_article_category_cover($record);
        if($legacy&&empty($effective['cover_image']))return cabit_article_runtime($html);
        $html=cms_article_page($effective);
        if(($record['indexable']??true)===false)$html=str_replace('content="index, follow, max-snippet:-1, max-image-preview:large"','content="noindex, follow"',$html);
    }
    return cabit_article_runtime($html);
}
