<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/buyer-pages.php';
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/news.php';
require_once __DIR__.'/../cabit-cms/article-public-view.php';
require_once __DIR__.'/../cabit-cms/news-advertising.php';
$method=$_SERVER['REQUEST_METHOD']??'GET';if(!in_array($method,['GET','HEAD'],true)){http_response_code(405);header('Allow: GET, HEAD');exit;}
$path=(string)parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);header('Cache-Control: public, max-age=0, must-revalidate');
try{
 $posts=cms_news_posts();
 if(in_array($path,['/sitemap-news.xml','/sitemap-stiri.xml'],true)){header('Content-Type: application/xml; charset=UTF-8');if($method!=='HEAD')echo cms_news_sitemap($path==='/sitemap-news.xml',$posts);exit;}
 if($path==='/stiri/feed.xml'){header('Content-Type: application/rss+xml; charset=UTF-8');if($method!=='HEAD')echo '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>Știri CAB-IT Expert</title><link>https://cab-it.ro/stiri/</link><description>Actualitate despre tehnologie și afaceri online.</description><language>ro-ro</language>'.implode('',array_column(array_slice($posts,0,50),'rss')).'</channel></rss>';exit;}
 if($path==='/news-search-index.json'){header('Content-Type: application/json; charset=UTF-8');if($method!=='HEAD')echo json_encode(['articles'=>array_values(array_column($posts,'search')),'count'=>count($posts)],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;}
 if(preg_match('~^/stiri/([a-z0-9-]+)/?$~D',$path,$m)&&$m[1]!=='politica-editoriala'){
    $item=$posts[$m[1]]??null;if(!$item){http_response_code(404);header('Cache-Control: no-store');header('X-Robots-Tag: noindex');if($method!=='HEAD')readfile(__DIR__.'/../404/index.html');exit;}
    if(!str_ends_with($path,'/')){header('Location: /stiri/'.$m[1].'/',true,301);exit;}
    header('Content-Type: text/html; charset=UTF-8');$html=cms_article_page(cabit_article_category_cover($item['record'],cms_news_db()));
    if(!($item['indexable']??true)){header('X-Robots-Tag: noindex, follow');$html=str_replace('content="index, follow, max-snippet:-1, max-image-preview:large"','content="noindex, follow"',$html);}
    if($method!=='HEAD')echo cms_news_advertising(cabit_render_search_page(cabit_article_runtime($html),$path));exit;
 }
 if(!in_array($path,['/stiri/','/stiri','/stiri/politica-editoriala/'],true)){http_response_code(404);header('X-Robots-Tag: noindex');exit;}
 if($path==='/stiri'){header('Location: /stiri/',true,301);exit;}
 header('Content-Type: text/html; charset=UTF-8');if($method==='HEAD')exit;
 ob_start();
 try {
    require __DIR__.'/../cabit-cms/news-public-view.php';
    $html = (string) ob_get_contents();
 } finally {
    ob_end_clean();
 }
 if (!$policy && $q === '' && $topic === '' && $list['page'] === 1) $html = cabit_render_search_page($html,$path);
 echo $html;
}catch(Throwable $e){error_log('News publication: '.$e->getMessage());http_response_code(503);header('Retry-After: 60');header('Cache-Control: no-store');if($method!=='HEAD')echo 'Știrile sunt temporar indisponibile.';}
