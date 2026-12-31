<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__, 2).'/cabit-cms/bootstrap.php';
require_once dirname(__DIR__, 2).'/cabit-cms/news.php';

/**
 * Generate an offline patch for an exported calendar, without overwriting it.
 * php export.php path/to/schedule.json path/to/NEW-private-directory
 * Publish the assets first. Compare the entire source with the live calendar
 * before deploying the 51 page copies and finally the schedule.
 */
function archive_signature(array $record): string
{
    $meta = json_decode($record['seo_metadata'], true, 512, JSON_THROW_ON_ERROR);
    return hash('sha256', implode("\0", [
        $record['title'], $record['content'], $record['cover_image'], $meta['image_alt']
    ]));
}

function archive_update(array $post, array $change): array
{
    $r = $post['record'];
    $slug = $post['slug'];
    $metadata = json_decode($r['seo_metadata'], true, 512, JSON_THROW_ON_ERROR);
    if ($r['slug'] !== $slug || $metadata['kind'] !== 'news' || !cabit_editorial_visible($post, time())
        || !($post['indexable'] ?? true) || !($r['indexable'] ?? true)) {
        throw new RuntimeException("Unexpected publication state for $slug");
    }
    $signature = archive_signature($r);
    if ($signature === $change['after']) return $post;
    if ($signature !== $change['before']) throw new RuntimeException("Review concurrent edits to $slug");

    $r['title'] = $change['headline'] ?? $r['title'];
    $r['cover_image'] = $change['image'];
    $metadata['image_alt'] = $change['alt'];
    $r['seo_metadata'] = json_encode($metadata, JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    foreach ($change['edits'] ?? [] as [$from, $to]) {
        $r['content'] = str_replace($from, $to, $r['content'], $count);
        if ($count !== 1) throw new RuntimeException("Ambiguous content change in $slug");
    }
    $r['content'] = rtrim($r['content'])."\n".$change['credit'];
    if (archive_signature($r) !== $change['after']) throw new RuntimeException("Unexpected result for $slug");

    // Same projections as the editor, without changing publication time, ordering or embargo.
    $next = cms_editorial_updated_post($post, $r, 'stiri');
    $next['search']['image_alt'] = $metadata['image_alt'];
    [$next['search']['image_width'], $next['search']['image_height']] = cms_article_image_dimensions($r);
    if ($next['publish_at'] !== $post['publish_at'] || $next['rss_date'] !== $post['rss_date']) {
        throw new RuntimeException("Refusing to change the publication date of $slug");
    }
    return $next;
}

function archive_export(string $source, string $out): void
{
    $batch = json_decode(file_get_contents(__DIR__.'/changes.json'), true, 512, JSON_THROW_ON_ERROR);
    $calendar = json_decode(file_get_contents($source), true, 512, JSON_THROW_ON_ERROR);
    if (file_exists($out) || !array_is_list($calendar) || count($batch) !== 51) {
        throw new InvalidArgumentException('Use a new private output directory and the complete archive patch');
    }
    $pages = [];
    $updated = 0;
    $headlines = 0;
    foreach ($calendar as $index => $post) {
        $slug = $post['slug'];
        if (!isset($batch[$slug])) continue;
        if (isset($pages[$slug]) || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) {
            throw new RuntimeException("Unexpected or duplicate slug $slug");
        }
        $change = $batch[$slug];
        $next = archive_update($post, $change);
        $check = cms_news_readiness($next['record']);
        if ($check['editorial_notes'] || $check['news_sitemap']['window'] !== 'archive'
            || $check['public_cover'] !== $change['image'] || $check['width'] !== $change['width']
            || $check['height'] !== $change['height'] || $check['width']*9 !== $check['height']*16
            || $next['search']['title'] !== $next['record']['title']
            || $next['knowledge']['title'] !== $next['record']['title']
            || $next['search']['image'] !== $check['public_cover']
            || $next['search']['image_alt'] !== $change['alt']) {
            throw new RuntimeException("Failed CMS checks for $slug: ".implode(', ', $check['editorial_notes']));
        }
        $updated += (int)($next !== $post);
        $headlines += (int)($next['record']['title'] !== $post['record']['title']);
        $calendar[$index] = $next;
        $pages[$slug] = cms_article_page($next['record']);
    }
    if (array_diff_key($batch, $pages)) throw new RuntimeException('Calendar is missing one or more stories');
    if (!mkdir($out, 0700) || !mkdir($out.'/articles', 0700)) throw new RuntimeException('Cannot create export');
    foreach ($pages as $slug => $html) cms_editorial_replace($out.'/articles/'.$slug.'.html', $html);
    cms_editorial_replace($out.'/schedule.json', json_encode($calendar, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
    printf("Verified %d archived articles, %d changed records, %d changed headlines.\n", count($pages), $updated, $headlines);
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    if ($argc !== 3) throw new InvalidArgumentException('Expected source schedule and new export directory');
    archive_export($argv[1], $argv[2]);
}
