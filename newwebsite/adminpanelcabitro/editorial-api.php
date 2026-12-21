<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/editorial-api.php';
editorial_auth();

try {
    require_once __DIR__.'/../cabit-cms/bootstrap.php';
    require_once __DIR__.'/../cabit-cms/news.php';
    $section = $_GET['section'] ?? '';
    if (!in_array($section,['blog','stiri'],true)) throw new InvalidArgumentException('Alege blog sau stiri.');
    $news = $section === 'stiri';
    $db = $news ? cms_news_db() : cms_db();
    $dir = $news ? CABIT_NEWS_DIR : CABIT_EDITORIAL_DIR;
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'GET') {
        if (!isset($_GET['slug'])) editorial_reply(editorial_list($db,$dir,$_GET));
        if (!is_string($_GET['slug'])) throw new InvalidArgumentException('Slug invalid.');
        $item = cms_writer_get($db,$_GET['slug'],$dir);
    } elseif ($method === 'POST') {
        if (isset($_GET['slug'])) throw new InvalidArgumentException('Folosește original_slug și revision în JSON.');
        $item = editorial_save($db,$dir,$section,editorial_json());
    } else {
        header('Allow: GET, POST');
        editorial_reply(['error'=>'Metodă invalidă.'],405);
    }
    $result = ['item'=>editorial_fields($item,$news),'timezone'=>'Europe/Bucharest',
        'url'=>'https://cab-it.ro/'.$section.'/'.$item['slug'].'/'];
    if ($news) {
        $result['readiness'] = cms_news_readiness($item);
    } else {
        $effective = cabit_article_with_editorial_cover($item, CABIT_PUBLIC_ROOT);
        $image = $effective['cover_image'] ?? '';
        $wide = cabit_wide_cover($image);
        [$width, $height] = cms_asset_image_dimensions($wide[0] ?? $image, [0,0]);
        $result['readiness'] = ['cover'=>$image !== '', 'large_image'=>$width>=1200, 'width'=>$width, 'height'=>$height];
    }
    editorial_reply($result);
} catch (Throwable $e) {
    editorial_error($e);
}
