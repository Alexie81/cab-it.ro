<?php
declare(strict_types=1);
/** Import only this authored batch through the normal CMS writer; never replace a calendar. */
if (PHP_SAPI !== 'cli' && !defined('CABIT_NEWS_DEC07_AUTHORIZED')) { http_response_code(404); exit; }
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/news.php';

function cabit_news_dec07(bool $apply = false): array
{
    $root = dirname(__DIR__);
    $items = json_decode(file_get_contents($root.'/cabit-cms/data/news-batch-2026-12-07.json'), true, 512, JSON_THROW_ON_ERROR);
    $assert = static function(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
    $assert(count($items) === 25, 'Expected exactly 25 stories');
    $scratch = sys_get_temp_dir().'/cabit-news-dec07-'.bin2hex(random_bytes(6));
    mkdir($scratch); mkdir($scratch.'/articles'); file_put_contents($scratch.'/schedule.json', '[]');
    $testDb = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $testDb->exec('CREATE TABLE articles(id INTEGER PRIMARY KEY,slug TEXT,title TEXT,seo_title TEXT,excerpt TEXT,meta_description TEXT,cover_image TEXT,date_published TEXT,seo_metadata TEXT)');
    $report = ['ok'=>false,'mode'=>$apply?'import':'isolated-validation','items'=>[]];
    try {
        $seen = []; $times = [];
        foreach ($items as $item) {
            $slug = $item['slug'];
            $assert(!isset($seen[$slug]), 'Duplicate slug: '.$slug); $seen[$slug] = true;
            $normal = cms_writer_normalize($item);
            $at = strtotime($normal['date_published']);
            $assert($normal['state'] === 'scheduled' && $at > time(), 'Publication must be in the future: '.$slug);
            $assert(!isset($times[$at]), 'Batch time collision'); $times[$at] = true;
            $assert(str_ends_with($normal['date_published'], '+02:00'), 'Bucharest winter timezone');
            $words = preg_match_all('/\b[\p{L}\p{N}-]+\b/u', cms_writer_plain($item['content']));
            $assert($words >= 650, 'Insufficient substantive content: '.$slug);
            $assert(substr_count($item['content'], '<h2>') >= 4, 'Missing useful headings: '.$slug);
            $assert(str_contains($item['content'], 'href="/servicii/'), 'Missing service connection: '.$slug);
            $assert(!preg_match('/\{source\}|TODO|Lorem ipsum/', $item['content']), 'Placeholder: '.$slug);
            $assert(mb_strlen($item['seo_title']) <= 90 && mb_strlen($item['meta_description']) <= 185, 'SEO length: '.$slug);
            preg_match_all('~(?:src|href)="(/[^"#?]*)~', $item['content'], $links);
            foreach (array_unique(array_merge($links[1], [$item['cover_image']])) as $path) {
                $assert(file_exists($root.$path), 'Missing internal page/media: '.$path);
            }
            $size = getimagesize($root.$item['cover_image']);
            $assert($size && $size[0] >= 1200 && $size[1] >= 675, 'Large cover required: '.$slug);
            $saved = cms_writer_save($testDb, $item, $scratch, 'stiri');
            $post = array_column(cabit_editorial_schedule($scratch), null, 'slug')[$slug];
            $url = 'https://cab-it.ro/stiri/'.$slug.'/';
            $assert(!cabit_editorial_visible($post, $at-1) && cabit_editorial_visible($post, $at), 'Publication boundary');
            $assert($post['search']['url'] === $url && $post['knowledge']['url'] === $url && str_contains($post['rss'], $url) && str_contains($post['llms'], $url), 'Discovery fragments');
            $beforePosts = cms_news_posts($at-1, $scratch); $afterPosts = cms_news_posts($at, $scratch);
            $assert(!isset($beforePosts[$slug]) && isset($afterPosts[$slug]), 'Public search visibility');
            $assert(!str_contains(cms_news_sitemap(false, $beforePosts, $at-1), $url) && str_contains(cms_news_sitemap(false, $afterPosts, $at), $url), 'Full sitemap boundary');
            $assert(str_contains(cms_news_sitemap(true, $afterPosts, $at), $url), 'News sitemap on publication');
            $assert(!str_contains(cms_news_sitemap(true, [$post], $at+172801), $url), 'News sitemap 48-hour window');
            $aiBefore = cms_news_discovery('/ai-knowledge-base.json', '{"documents":[]}', $beforePosts, $at-1);
            $aiAfter = cms_news_discovery('/ai-knowledge-base.json', '{"documents":[]}', $afterPosts, $at);
            $assert(!str_contains($aiBefore, $slug) && str_contains($aiAfter, $slug), 'AI discovery boundary');
            $assert(count(cms_news_assistant_rows([], [$post], $at-1)) === 0 && count(cms_news_assistant_rows([], [$post], $at)) === 1, 'Assistant boundary');
            $html = file_get_contents($scratch.'/articles/'.$slug.'.html');
            $doc = new DOMDocument(); libxml_use_internal_errors(true); $doc->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NONET); libxml_clear_errors(); $xp = new DOMXPath($doc);
            $assert($xp->query('//h1')->length === 1, 'One H1');
            $assert($xp->query('//link[@rel="canonical"]')->item(0)?->getAttribute('href') === $url, 'Canonical');
            $assert(str_contains($html, 'max-image-preview:large'), 'Large image preview');
            $news = null;
            foreach ($xp->query('//script[@type="application/ld+json"]') as $script) {
                $schema = json_decode($script->textContent, true, 512, JSON_THROW_ON_ERROR);
                foreach ($schema['@graph'] ?? [$schema] as $entry) if (($entry['@type'] ?? '') === 'NewsArticle') $news = $entry;
            }
            $assert($news !== null && strtotime($news['datePublished']) === $at, 'NewsArticle/date');
            foreach (preg_split('/\R/u', trim($item['sources'])) as $source) $assert(in_array($source, $news['citation'] ?? [], true), 'Source metadata');
            $report['items'][] = ['slug'=>$slug,'title'=>$item['title'],'date'=>$saved['date_published'],'words'=>$words,'cover'=>$item['cover_image'],'checks'=>['metadata','links','publication','search','sitemap','AI','assistant']];
            if (PHP_SAPI === 'cli') {
                $preview = $root.'/.codex-tmp/news-dec07/previews'; if (!is_dir($preview)) mkdir($preview, 0700, true);
                file_put_contents($preview.'/'.$slug.'.html', $html);
            }
        }
        if ($apply) {
            $db = cms_news_db(); $before = cabit_editorial_schedule(CABIT_NEWS_DIR); $by = array_column($before, null, 'slug'); $skip = [];
            foreach ($items as $item) {
                if (isset($by[$item['slug']])) {
                    $old = $by[$item['slug']]['record']; $normal = cms_writer_normalize($item);
                    $assert($old['title'] === $item['title'] && $old['content'] === cms_sanitize_html($item['content']) && $old['date_published'] === $normal['date_published'], 'Existing slug differs: '.$item['slug']);
                    $skip[$item['slug']] = true;
                } else {
                    $assert(cms_writer_slug_available($db, $item['slug'], '', CABIT_NEWS_DIR, 'stiri'), 'Existing address');
                    foreach ($before as $old) $assert(($old['state'] ?? '') === 'draft' || (int)$old['publish_at'] !== strtotime($item['date_published']), 'Existing schedule collision');
                }
            }
            $history = CABIT_NEWS_DIR.'/.cms-history'; if (!is_dir($history)) mkdir($history, 0700, true);
            file_put_contents($history.'/batch-dec07-before-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json', json_encode($before, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR), LOCK_EX);
            cms_writer_categories($db);
            $category = $db->prepare('INSERT OR IGNORE INTO article_categories(name,updated_at,default_image) VALUES(?,?,?)');
            foreach ($items as $item) {
                $category->execute([$item['category'], date('c'), '']);
                if (!isset($skip[$item['slug']])) cms_writer_save($db, $item, CABIT_NEWS_DIR, 'stiri');
            }
            $after = array_column(cabit_editorial_schedule(CABIT_NEWS_DIR), null, 'slug');
            foreach ($before as $old) $assert($after[$old['slug']] === $old, 'Existing content modified: '.$old['slug']);
            $report['existing_preserved'] = count($before); $report['created'] = count($items)-count($skip);
        }
        $report['count'] = count($items); $report['ok'] = true; return $report;
    } finally {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($scratch, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        rmdir($scratch);
    }
}
if (PHP_SAPI === 'cli') {
    $result = cabit_news_dec07(in_array('--apply', $argv, true));
    file_put_contents(dirname(__DIR__).'/.codex-tmp/news-dec07/'.($result['mode']==='import'?'local-import':'validation').'.json', json_encode($result, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
    echo json_encode(['ok'=>$result['ok'],'count'=>$result['count'],'mode'=>$result['mode']], JSON_UNESCAPED_UNICODE)."\n";
}
