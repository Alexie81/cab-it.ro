<?php
declare(strict_types=1);

require_once __DIR__ . '/blog-chronology.php';

const CABIT_EDITORIAL_DIR = __DIR__ . '/../storage/editorial-december-2026';

function cabit_editorial_posts(?int $at = null, string $directory = CABIT_EDITORIAL_DIR): array
{
    $at ??= time();
    $path = $directory . '/schedule.json';
    if (!is_file($path)) {
        return [];
    }
    $schedule = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    $published = [];
    foreach ($schedule as $post) {
        if ((int) $post['publish_at'] <= $at) {
            $published[$post['slug']] = $post;
        }
    }
    uasort($published, static fn(array $a, array $b): int => (int)$b['publish_at'] <=> (int)$a['publish_at']);
    return $published;
}

function cabit_editorial_blog_entries(array $existing, array $posts): array
{
    $combined = array_column($posts, 'search');
    foreach ($existing as $entry) {
        if (!isset($posts[$entry['slug']])) {
            $combined[] = $entry;
        }
    }
    return cabit_blog_newest_first($combined);
}

function cabit_editorial_feed(string $baseline, array $posts): string
{
    if (!$posts) {
        return $baseline;
    }
    $split = preg_split('~(?=<item>)|(?=</channel>)~', $baseline);
    $head = array_shift($split);
    $tail = array_pop($split);
    $date = reset($posts)['rss_date'];
    $head = preg_replace('~<lastBuildDate>[^<]*</lastBuildDate>~', '<lastBuildDate>' . $date . '</lastBuildDate>', $head);
    $items = array_slice(array_merge(array_column($posts, 'rss'), $split), 0, 50);
    return $head . implode("\n", $items) . "\n" . $tail;
}

function cabit_editorial_add_json(string $baseline, string $field, array $items): string
{
    if (!$items) {
        return $baseline;
    }
    $pattern = '~("' . preg_quote($field, '~') . '"\s*:\s*\[)(\s*[^\]\s])~';
    $serialized = substr(json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), 1, -1);
    $result = preg_replace_callback($pattern, static fn(array $match): string => $match[1] . $serialized . ',' . $match[2], $baseline, 1, $replaced);
    if ($replaced !== 1 || $result === null) {
        return $baseline;
    }
    return preg_replace_callback('~("count"\s*:\s*)(\d+)~', static fn(array $match): string => $match[1] . ((int) $match[2] + count($items)), $result, 1) ?? $result;
}
