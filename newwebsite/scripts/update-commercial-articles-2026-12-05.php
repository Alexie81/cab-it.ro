<?php
declare(strict_types=1);

// Editorial source lives in cabit-cms/data; pages and discovery records are generated.
if (PHP_SAPI !== 'cli' && !defined('CABIT_COMMERCIAL_EDIT_AUTHORIZED')) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../cabit-cms/bootstrap.php';
require_once __DIR__ . '/../cabit-cms/article-writer.php';

function cabit_commercial_edit(bool $apply = false, string $directory = CABIT_EDITORIAL_DIR): array
{
    $source = __DIR__ . '/../cabit-cms/data/commercial-articles-2026-12-05';
    $manifest = json_decode((string) file_get_contents($source . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
    $db = new PDO('sqlite:' . CABIT_DATABASE_PATH, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $lock = fopen($directory . '/.cms-write.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Calendarul este ocupat.');
    try {
        $schedulePath = $directory . '/schedule.json';
        $before = (string) file_get_contents($schedulePath);
        $schedule = json_decode($before, true, 512, JSON_THROW_ON_ERROR);
        $original = $schedule;
        $now = (new DateTimeImmutable('now', new DateTimeZone('Europe/Bucharest')))->format('c');
        $prepared = []; $result = [];
        foreach ($manifest['articles'] as $item) {
            $slug = $item['slug'];
            if (!preg_match('/^[a-z0-9-]+$/D', $slug) || $item['content_file'] !== $slug . '.html') throw new RuntimeException('Sursă invalidă.');
            $old = cms_writer_get($db, $slug, $directory);
            if ($old['state'] !== 'published' || !$old['indexable'] || !$old['ai_visible']) throw new RuntimeException('Starea articolului s-a schimbat: ' . $slug);
            $content = (string) file_get_contents($source . '/' . $item['content_file']);
            $same = $old['content'] === $content && cms_article_metadata($old) === $item['seo_metadata'];
            foreach (['title', 'seo_title', 'meta_description', 'excerpt'] as $field) $same = $same && $old[$field] === $item[$field];
            if ($same) { $result[] = ['slug' => $slug, 'status' => 'unchanged']; continue; }
            $fingerprint = hash('sha256', implode("\0", array_map(static fn($field) => (string) ($old[$field] ?? ''), $item['baseline_fields'])));
            if (!hash_equals($item['baseline_sha256'], $fingerprint) || !hash_equals($item['baseline_content_sha256'], hash('sha256', $old['content'])) || $old['updated_at'] !== $item['baseline_updated_at'] || $old['date_published'] !== $item['baseline_date_published']) {
                throw new RuntimeException('Articol modificat între timp; revizuiește sursa înainte de publicare: ' . $slug);
            }
            $record = $old;
            unset($record['revision'], $record['editorial_slug'], $record['editorial_revision']);
            foreach (['title', 'seo_title', 'meta_description', 'excerpt'] as $field) $record[$field] = $item[$field];
            $record['content'] = $content;
            $record['seo_metadata'] = json_encode($item['seo_metadata'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $record['updated_at'] = $now;
            $current = null; $index = null;
            foreach ($schedule as $i => $p) if ($p['slug'] === $slug) { $index = $i; $current = $p; break; }
            $url = 'https://cab-it.ro/blog/' . $slug . '/';
            $post = $current ?? ['slug' => $slug, 'search' => ['slug' => $slug, 'url' => $url], 'knowledge' => ['id' => 'blog/' . $slug, 'url' => $url]];
            $effective = cabit_article_category_cover($record, $db);
            $post = cms_editorial_updated_post($post, $effective);
            $post['record'] = $record;
            $post['state'] = 'published'; $post['indexable'] = true; $post['ai_visible'] = true;
            $meta = $item['seo_metadata'];
            foreach (['search', 'knowledge'] as $field) {
                $post[$field]['cluster'] = $meta['cluster'];
                $post[$field]['keywords'] = array_values(array_filter(array_merge([$meta['primary_keyword'] ?? ''], $meta['secondary_keywords'] ?? [])));
                $post[$field]['queries'] = $meta['queries'];
            }
            $post['search']['image_alt'] = $meta['image_alt'] ?? $record['title'];
            [$post['search']['image_width'], $post['search']['image_height']] = cms_article_image_dimensions($effective);
            // Separate block boundaries for the assistant and the semantic search excerpt.
            $plain = cms_writer_plain($content);
            $post['knowledge']['content'] = $plain;
            $post['search']['search_text'] = mb_substr($plain, 0, 1600);
            $html = cms_article_page($effective);
            $doc = new DOMDocument(); $errors = libxml_use_internal_errors(true);
            $doc->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET);
            libxml_clear_errors(); libxml_use_internal_errors($errors);
            $xpath = new DOMXPath($doc);
            if ($xpath->query('//h1')->length !== 1 || $xpath->query('//link[@rel="canonical"]')->item(0)?->getAttribute('href') !== $url) throw new RuntimeException('Structură SEO invalidă: ' . $slug);
            $graph = [];
            foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
                $json = json_decode($script->textContent, true, 512, JSON_THROW_ON_ERROR);
                foreach ($json['@graph'] ?? [$json] as $entity) $graph[$entity['@type']] = $entity;
            }
            if (($graph['BlogPosting']['datePublished'] ?? '') !== $old['date_published'] || ($graph['BlogPosting']['dateModified'] ?? '') !== $now || count($graph['FAQPage']['mainEntity'] ?? []) !== count($meta['faqs'])) throw new RuntimeException('Date sau FAQ invalide: ' . $slug);
            if ($index === null) $schedule[] = $post; else $schedule[$index] = $post;
            $path = $directory . '/articles/' . $slug . '.html';
            $prepared[] = ['path' => $path, 'html' => $html, 'before_html' => is_file($path) ? file_get_contents($path) : null, 'before_record' => $old];
            $result[] = ['slug' => $slug, 'status' => $apply ? 'updated' : 'validated', 'published_at' => $record['date_published'], 'updated_at' => $now, 'word_count' => $graph['BlogPosting']['wordCount']];
        }
        $targets = array_column($manifest['articles'], 'slug');
        $untouched = static fn($posts) => array_values(array_filter($posts, static fn($p) => !in_array($p['slug'], $targets, true)));
        if ($untouched($schedule) !== $untouched($original)) throw new RuntimeException('Modificare în afara celor trei articole.');
        if ($apply && $prepared) {
            $history = $directory . '/.cms-history/commercial-20261205-' . bin2hex(random_bytes(5));
            if (!mkdir($history, 0700, true)) throw new RuntimeException('Nu pot salva istoricul.');
            if (file_put_contents($history . '/schedule.json', $before, LOCK_EX) !== strlen($before)) throw new RuntimeException('Backup incomplet.');
            foreach ($prepared as $p) {
                $backup = json_encode($p['before_record'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                if (file_put_contents($history . '/' . $p['before_record']['slug'] . '.json', $backup, LOCK_EX) !== strlen($backup)) throw new RuntimeException('Backup articol incomplet.');
            }
            try {
                foreach ($prepared as $p) cms_editorial_replace($p['path'], $p['html']);
                cms_editorial_replace($schedulePath, json_encode($schedule, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            } catch (Throwable $e) {
                foreach ($prepared as $p) {
                    if ($p['before_html'] !== null) cms_editorial_replace($p['path'], $p['before_html']);
                    elseif (is_file($p['path'])) unlink($p['path']);
                }
                cms_editorial_replace($schedulePath, $before);
                throw $e;
            }
        }
        return ['ok' => true, 'applied' => $apply, 'articles' => $result, 'unrelated_preserved' => count($untouched($original))];
    } finally { flock($lock, LOCK_UN); fclose($lock); }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try { echo json_encode(cabit_commercial_edit(in_array('--apply', $argv, true)), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL; }
    catch (Throwable $e) { fwrite(STDERR, $e->getMessage() . PHP_EOL); exit(1); }
}
