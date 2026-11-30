<?php
declare(strict_types=1);

require_once __DIR__ . '/../cabit-cms/editorial-publication.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit;
}

$root = dirname(__DIR__);
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
header('Cache-Control: public, max-age=0, must-revalidate');

try {
    $posts = cabit_editorial_posts();
    if (preg_match('~^/blog/([a-z0-9][a-z0-9-]*)/?$~D', $path, $match) && $match[1] !== 'arhiva') {
        $slug = $match[1];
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
        $file = CABIT_EDITORIAL_DIR . '/articles/' . $slug . '.html';
        if (!is_readable($file)) {
            throw new RuntimeException('Compiled article unavailable');
        }
        header('Content-Type: text/html; charset=UTF-8');
        if ($method !== 'HEAD') {
            readfile($file);
        }
        exit;
    }

    $types = [
        '/blog/arhiva/' => 'text/html',
        '/blog-search-index.json' => 'application/json',
        '/ai-knowledge-base.json' => 'application/json',
        '/sitemap-articles.xml' => 'application/xml',
        '/sitemap-index.xml' => 'application/xml',
        '/sitemap.xml' => 'application/xml',
        '/feed.xml' => 'application/rss+xml',
        '/llms.txt' => 'text/plain',
    ];
    if (!isset($types[$path])) {
        http_response_code(404);
        header('X-Robots-Tag: noindex');
        exit;
    }
    header('Content-Type: ' . $types[$path] . '; charset=UTF-8');
    $file = $path === '/blog/arhiva/' ? '/blog/index.html' : $path;
    if (!is_readable($root . $file)) {
        throw new RuntimeException('Baseline unavailable');
    }
    if ($method === 'HEAD') {
        exit;
    }
    $baseline = (string) file_get_contents($root . $file);
    if (!$posts && !in_array($path, ['/blog/arhiva/', '/blog-search-index.json'], true)) {
        echo $baseline;
        exit;
    }

    switch ($path) {
        case '/blog/arhiva/':
            require_once $root . '/cabit-cms/blog-pagination.php';
            $index = json_decode((string) file_get_contents($root . '/blog-search-index.json'), true, 512, JSON_THROW_ON_ERROR);
            echo cabit_blog_archive_map($baseline, cabit_editorial_blog_entries($index['articles'], $posts));
            break;
        case '/blog-search-index.json':
            $index = json_decode($baseline, true, 512, JSON_THROW_ON_ERROR);
            $index['articles'] = cabit_editorial_blog_entries($index['articles'], $posts);
            $index['count'] = count($index['articles']);
            echo json_encode($index, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            break;
        case '/ai-knowledge-base.json':
            echo cabit_editorial_add_json($baseline, 'documents', array_column($posts, 'knowledge'));
            break;
        case '/feed.xml':
            echo cabit_editorial_feed($baseline, $posts);
            break;
        case '/sitemap-index.xml':
            $updated = reset($posts)['search']['date'];
            echo preg_replace_callback('~(<loc>https://cab-it\.ro/sitemap-articles\.xml</loc>\s*<lastmod>)([^<]+)~',
                static fn(array $match): string => $match[1] . (strtotime($updated) > strtotime($match[2]) ? $updated : $match[2]),
                $baseline, 1) ?? $baseline;
            break;
        case '/llms.txt':
            echo rtrim($baseline) . "\n\n## Ghiduri recente CAB-IT Expert\n\n" . implode("\n", array_column($posts, 'llms')) . "\n";
            break;
        default:
            echo str_replace('</urlset>', implode("\n", array_column($posts, 'sitemap')) . "\n</urlset>", $baseline);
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
