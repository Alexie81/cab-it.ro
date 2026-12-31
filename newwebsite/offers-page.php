<?php
declare(strict_types=1);
require_once __DIR__.'/cabit-cms/buyer-pages.php';
require_once __DIR__.'/cabit-cms/offers-public.php';
require_once __DIR__.'/cabit-cms/quote-links.php';
$path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);$file=cabit_offer_page_file($path);
if(!isset(cabit_offer_manifest()[$file])||$file==='index.html'){http_response_code(404);exit;}
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: no-store, max-age=0');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='HEAD')echo cabit_render_search_page(cabit_quote_links(cabit_offer_render_page(file_get_contents(__DIR__.'/'.$file),$path),$path),$path);
