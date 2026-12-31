<?php
declare(strict_types=1);
require_once __DIR__.'/cabit-cms/buyer-pages.php';
$path = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$pages = ['/contact/','/despre-noi/','/resurse/','/resurse/cereri-duplicate-crm/',
    '/resurse/programari-cab-ai/','/resurse/reconciliere-excel/','/glosar-seo/','/termeni-si-conditii/'];
if (!in_array($path,$pages,true) || !is_file(__DIR__.$path.'index.html')) {
    http_response_code(404);
    header('X-Robots-Tag: noindex');
    exit;
}
if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET',['GET','HEAD'],true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit;
}
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: public, max-age=0, must-revalidate');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') echo cabit_render_search_page(file_get_contents(__DIR__.$path.'index.html'),$path);
