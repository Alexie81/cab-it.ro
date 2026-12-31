<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/buyer-pages.php';

require_once __DIR__ . '/../cabit-cms/editorial-publication.php';
require_once __DIR__ . '/../cabit-cms/article-public-view.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit;
}

$root = dirname(__DIR__);
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
if ($path === '/agents.md') $path = '/AGENTS.md';
header('Cache-Control: public, max-age=0, must-revalidate');

try {
    require_once $root.'/cabit-cms/bootstrap.php';
    $portfolioDb=cms_db();cms_portfolio_sync($portfolioDb);
    $schedule = cabit_editorial_schedule();
    $posts = cabit_editorial_posts();
    if (preg_match('~^/blog/([a-z0-9][a-z0-9-]*)/?$~D', $path, $match) && $match[1] !== 'arhiva') {
        $slug = $match[1];
        if (!isset($posts[$slug]) && !isset(array_column($schedule,null,'slug')[$slug]) && is_file($root.'/blog/'.$slug.'/index.html')) {
            header('Content-Type: text/html; charset=UTF-8');
            if ($method !== 'HEAD') echo cabit_render_search_page(cabit_article_public_html((string)file_get_contents($root.'/blog/'.$slug.'/index.html'),null,$slug),$path);
            exit;
        }
        if (!isset($posts[$slug])) {
            http_response_code(404);
            header('Cache-Control: no-store');
            header('X-Robots-Tag: noindex');
            header('Content-Type: text/html; charset=UTF-8');
            if ($method !== 'HEAD') {
                readfile($root . '/404/index.html');
            }
            exit;
        }
        if (!str_ends_with($path, '/')) {
            header('Location: /blog/' . $slug . '/', true, 301);
            exit;
        }
        if (($posts[$slug]['indexable']??true)===false) header('X-Robots-Tag: noindex, follow');
        $file = CABIT_EDITORIAL_DIR . '/articles/' . $slug . '.html';
        if (!is_readable($file)) {
            throw new RuntimeException('Compiled article unavailable');
        }
        header('Content-Type: text/html; charset=UTF-8');
        if ($method !== 'HEAD') {
            echo cabit_render_search_page(cabit_article_public_html((string)file_get_contents($file),$posts[$slug]['record']??null),$path);
        }
        exit;
    }

    $types = [
        '/blog/arhiva/' => 'text/html',
        '/blog-search-index.json' => 'application/json',
        '/ai-knowledge-base.json' => 'application/json',
        '/sitemap-articles.xml' => 'application/xml',
        '/sitemap-projects.xml' => 'application/xml',
        '/sitemap-index.xml' => 'application/xml',
        '/sitemap.xml' => 'application/xml',
        '/feed.xml' => 'application/rss+xml',
        '/llms.txt' => 'text/plain', '/llms-full.txt' => 'text/plain', '/AGENTS.md' => 'text/plain',
    ];
    if (!isset($types[$path])) {
        http_response_code(404);
        header('X-Robots-Tag: noindex');
        exit;
    }
    header('Content-Type: ' . $types[$path] . '; charset=UTF-8');
    $file = $path === '/blog/arhiva/' ? '/blog/index.html' : ($path==='/AGENTS.md'?'/agents.md':$path);
    if (!is_readable($root . $file)) {
        throw new RuntimeException('Baseline unavailable');
    }
    if ($method === 'HEAD') {
        exit;
    }
    $baseline = (string) file_get_contents($root . $file);
    if ($path === '/ai-knowledge-base.json') {
        $knowledge=json_decode($baseline,true,512,JSON_THROW_ON_ERROR);
        $knowledge['documents']=array_values(array_filter($knowledge['documents'],static fn($d)=>!str_contains($d['url']??'', '/portofoliu/')));
        $knowledge['documents']=array_merge($knowledge['documents'],cms_portfolio_knowledge($portfolioDb));
        $knowledge['count']=count($knowledge['documents']);$baseline=json_encode($knowledge,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    }
    if ($path === '/blog/arhiva/') {
        require_once $root.'/cabit-cms/blog-pagination.php';
        $index=json_decode((string)file_get_contents($root.'/blog-search-index.json'),true,512,JSON_THROW_ON_ERROR);
        echo cabit_render_search_page(cabit_article_runtime(cabit_blog_archive_map($baseline,cabit_editorial_blog_entries($index['articles'],$posts,$schedule))),$path);
    } else {
        require_once $root.'/cabit-cms/news.php';
        require_once $root.'/cabit-cms/offers-discovery.php';
        require_once $root.'/cabit-cms/commercial-resources.php';
        require_once $root.'/cabit-cms/service-evidence.php';
        $projection = cms_news_discovery($path,cabit_editorial_project($path,$baseline,$posts,$schedule));
        echo cabit_offer_discovery($path,cabit_resource_discovery($path,$projection));
    }
} catch (Throwable $error) {
    error_log('CAB-IT editorial publication: ' . $error->getMessage());
    http_response_code(503);
    header('Retry-After: 60');
    header('Cache-Control: no-store');
    header('Content-Type: text/plain; charset=UTF-8');
    if ($method !== 'HEAD') {
        echo 'Conținutul este temporar indisponibil.';
    }
}
