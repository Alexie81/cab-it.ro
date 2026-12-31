<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/export.php';
require_once dirname(__DIR__, 2).'/cabit-cms/indexnow.php';

function check_archive(bool $ok, string $test): void
{
    if (!$ok) throw new RuntimeException($test);
}

$changes = json_decode(file_get_contents(__DIR__.'/changes.json'), true, 512, JSON_THROW_ON_ERROR);
check_archive(count($changes) === 51 && count(array_column($changes, 'headline')) === 13, 'Unexpected scope');
$hashes = [];
foreach ($changes as $slug => $change) {
    $file = dirname(__DIR__, 2).$change['image'];
    [$w, $h, $type] = getimagesize($file);
    $hash = hash_file('sha256', $file);
    check_archive($w >= 1200 && $w*9 === $h*16 && $type === IMAGETYPE_WEBP, $slug);
    check_archive($w === $change['width'] && $h === $change['height'], 'Unexpected dimensions');
    check_archive(!isset($hashes[$hash]) && basename($file) === $slug.'-'.substr($hash, 0, 10).'.webp', $slug);
    check_archive(str_starts_with($change['source'], 'https://') && trim($change['alt']) !== '', 'Missing credit or alt');
    $hashes[$hash] = true;
}

if ($argc === 1) {
    echo "PASS: 51 unique, credited, wide WebP covers. Supply the original and updated calendars for integration checks.\n";
    exit;
}
if ($argc !== 3) throw new InvalidArgumentException('Expected original and updated calendars');
$read = static fn(string $path) => json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
$old = $read($argv[1]);
$new = $read($argv[2]);
$now = time();
check_archive(array_column($old,'slug') === array_column($new,'slug'), 'Calendar order changed');
$seen = [];
foreach ($old as $i => $p) {
    $slug = $p['slug'];
    $q = $new[$i];
    if (!isset($changes[$slug])) {
        check_archive($p === $q, "Unrelated change to $slug");
        continue;
    }
    $seen[$slug] = true;
    $patch = $changes[$slug];
    check_archive(archive_update($p, $patch) === $q && archive_update($q, $patch) === $q, 'Not idempotent');
    $stale = $p;
    $stale['record']['content'] .= '<p>Later revision</p>';
    $rejected = false;
    try { archive_update($stale, $patch); } catch (RuntimeException $e) {
        $rejected = str_contains($e->getMessage(), 'concurrent edits');
    }
    check_archive($rejected, 'An intervening revision must not be overwritten');
    foreach (['publish_at','rss_date','state','indexable','ai_visible'] as $key) {
        check_archive($q[$key] === $p[$key], "$slug $key");
    }
    foreach (['date_published','created_at','updated_at','slug','seo_title','excerpt','meta_description'] as $key) {
        check_archive($p['record'][$key] === $q['record'][$key], "$slug $key");
    }
    $r = $q['record'];
    $m = json_decode($p['record']['seo_metadata'], true, 512, JSON_THROW_ON_ERROR);
    $m['image_alt'] = $patch['alt'];
    check_archive(json_decode($r['seo_metadata'], true, 512, JSON_THROW_ON_ERROR) === $m, 'Unexpected metadata change');
    check_archive(!cms_news_readiness($r, $now)['editorial_notes'] && $q['publish_at'] <= $now-172800, $slug);
    check_archive($q['knowledge']['title'] === $r['title'] && $q['search']['title'] === $r['title']
        && $q['search']['image'] === $r['cover_image'] && str_contains($q['llms'], $r['title']), 'Stale editorial indexes');
    check_archive(substr_count($r['content'], $patch['credit']) === 1, 'Expected one image credit');
}
check_archive(count($seen) === count($changes), 'Incomplete export');
$diff = cabit_indexnow_diff(cabit_indexnow_posts($old, 'stiri', $now), cabit_indexnow_posts($new, 'stiri', $now));
$urls = array_map(fn($slug) => '/stiri/'.$slug.'/', array_keys($changes));
check_archive(count($diff) === count($urls) && !array_diff($urls,array_keys($diff)), 'IndexNow changes differ from archive');
echo "PASS: 51 archived stories, safe replay, edit conflicts, dates, credits, visibility and IndexNow scope.\n";
