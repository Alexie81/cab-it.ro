<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/buyer-pages.php';

require_once __DIR__ . '/../cabit-cms/blog-pagination.php';
require_once __DIR__ . '/../cabit-cms/editorial-publication.php';

// This route reads published public files only. It never initializes the CMS or SQLite.
if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit;
}

$pageValue = $_GET['page'] ?? '1';
$sizeValue = $_GET['per_page'] ?? '10';
$query = $_GET['q'] ?? '';
$validPage = is_string($pageValue) && preg_match('/^[1-9][0-9]{0,5}$/D', $pageValue);
$validSize = is_string($sizeValue) && in_array($sizeValue, ['10', '20', '50', '100', 'all'], true);
if (!$validPage || !$validSize || !is_string($query) || strlen($query) > 1000) {
    http_response_code(404);
    header('X-Robots-Tag: noindex');
    readfile(__DIR__ . '/../404/index.html');
    exit;
}

if (str_ends_with((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/archive.php')) {
    $parameters = array_intersect_key($_GET, array_flip(['page', 'per_page', 'q']));
    header('Location: /blog/' . ($parameters ? '?' . http_build_query($parameters) : ''), true, 301);
    exit;
}

try {
    $index = json_decode((string) file_get_contents(__DIR__ . '/../blog-search-index.json'), true, 512, JSON_THROW_ON_ERROR);
    $articles = $index['articles'] ?? null;
    $template = file_get_contents(__DIR__ . '/index.html');
    if (!is_array($articles) || $template === false) {
        throw new RuntimeException('Published archive unavailable');
    }
    $articles = cabit_editorial_blog_entries($articles, cabit_editorial_posts());
    $perPage = $sizeValue === 'all' ? max(1, count($articles)) : (int) $sizeValue;
    $html = cabit_blog_render_page($template, $articles, (int) $pageValue, $perPage, trim($query) !== '');
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: public, max-age=0, must-revalidate');
    if (trim($query) !== '' || $sizeValue !== '10') {
        header('X-Robots-Tag: noindex, follow');
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
        require_once dirname(__DIR__).'/cabit-cms/article-public-view.php'; $html = cabit_article_runtime($html);
        if ((int)$pageValue === 1 && $sizeValue === '10' && trim($query) === '') $html = cabit_render_search_page($html,'/blog/');
        echo $html;
    }
} catch (OutOfRangeException $error) {
    http_response_code(404);
    header('X-Robots-Tag: noindex');
    readfile(__DIR__ . '/../404/index.html');
} catch (Throwable $error) {
    http_response_code(503);
    header('Retry-After: 60');
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Biblioteca este temporar indisponibilă. Te rugăm să încerci din nou.';
}
