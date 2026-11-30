<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/article-covers.php';

/** Update only an unillustrated hero, leaving the published editorial copy intact. */
function cabit_backfill_hero(string $html, array $cover, string $root): string
{
    if (!str_contains($html, 'cabit-article-visual--hero is-fallback')) {
        return $html;
    }
    $src = $cover['image'];
    $url = 'https://cab-it.ro' . $src;
    $alt = htmlspecialchars($cover['alt'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    [$width, $height] = getimagesize($root . $src);
    $media = '<figure class="has-cover-image"><div class="cabit-article-visual cabit-article-visual--hero has-image">'
        . '<img src="' . $src . '" alt="' . $alt . '" width="' . $width . '" height="' . $height . '" fetchpriority="high" decoding="async"></div></figure>';
    $html = preg_replace('~<figure class="has-fallback-visual"><div class="cabit-article-visual cabit-article-visual--hero is-fallback\b[^>]*>.*?</figure>~s', $media, $html, 1, $changes);
    if ($changes !== 1) {
        throw new RuntimeException('Unexpected article hero format.');
    }
    if (!str_contains($html, 'property="og:image"')) {
        $meta = '<meta property="og:image" content="' . $url . '"><meta property="og:image:width" content="' . $width . '">'
            . '<meta property="og:image:height" content="' . $height . '"><meta property="og:image:alt" content="' . $alt . '">';
        $html = str_replace('</head>', $meta . '</head>', $html);
    }
    $html = str_replace('<meta name="twitter:card" content="summary">','<meta name="twitter:card" content="summary_large_image">',$html);
    return preg_replace_callback('~(<script type="application/ld\+json">)(.*?)(</script>)~s', static function ($match) use ($url) {
        $schema = json_decode($match[2], true, 512, JSON_THROW_ON_ERROR);
        foreach ($schema['@graph'] ?? [] as $i => $item) {
            if (($item['@type'] ?? '') === 'BlogPosting' && empty($item['image'])) {
                $schema['@graph'][$i]['image'] = [$url];
                return $match[1] . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR) . $match[3];
            }
        }
        return $match[0];
    }, $html);
}

function cabit_write_cover_pair(string $path, string $old, string $new): void
{
    if ($old === $new) {
        return;
    }
    $tmp = tempnam(dirname($path), '.cover-');
    $tmpGz = tempnam(dirname($path), '.cover-');
    try {
        $gz = gzencode($new, 9);
        if (file_put_contents($tmp, $new) !== strlen($new) || file_put_contents($tmpGz, $gz) !== strlen($gz)) {
            throw new RuntimeException('Could not write article cover.');
        }
        chmod($tmp, fileperms($path) & 0777);
        chmod($tmpGz, fileperms($path) & 0777);
        if (file_get_contents($path) !== $old) {
            throw new RuntimeException('Published file changed during cover update.');
        }
        if (!rename($tmpGz, $path . '.gz') || !rename($tmp, $path)) {
            throw new RuntimeException('Could not publish article cover.');
        }
    } finally {
        if (is_file($tmp)) { unlink($tmp); }
        if (is_file($tmpGz)) { unlink($tmpGz); }
    }
}

/** Existing public pages only. Read current HTML and preserve every authored cover. */
function cabit_backfill_covers(string $root, int $offset, int $limit, bool $write, bool $updateIndex, ?callable $backup = null): array
{
    $index = $root . '/blog-search-index.json';
    $raw = file_get_contents($index);
    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    $changed = [];
    $total = count($data['articles']);
    foreach (array_slice($data['articles'], $offset, $limit, true) as $i => $entry) {
        $slug = $entry['slug'];
        if (!preg_match('~^[a-z0-9][a-z0-9-]*$~D', $slug)) { continue; }
        $file = $root . '/blog/' . $slug . '/index.html';
        if (!is_file($file)) { continue; }
        $html = file_get_contents($file);
        $needsHero = str_contains($html, 'cabit-article-visual--hero is-fallback');
        $needsIndex = empty($entry['image']);
        if (!$needsHero && !$needsIndex) { continue; }
        $cover = cabit_editorial_cover($root, $slug, $entry['title']);
        if (!$needsIndex && str_starts_with($entry['image'], '/assets/') && is_file($root . $entry['image'])) {
            $cover = ['image' => $entry['image'], 'alt' => $entry['image_alt'] ?: $entry['title']];
        } elseif (!$needsHero && $needsIndex && preg_match('~<meta property="og:image" content="https://cab-it\.ro(/(?:uploads|assets)/[^"]+)">~', $html, $existing)) {
            $cover = ['image' => $existing[1], 'alt' => $entry['title']];
        }
        if (!$cover) { throw new RuntimeException('Missing asset for ' . $slug); }
        if ($needsHero && !$updateIndex) {
            $new = cabit_backfill_hero($html, $cover, $root);
            if ($write) {
                if ($backup) { $backup($file); }
                cabit_write_cover_pair($file, $html, $new);
            }
            $changed[] = $slug;
        }
        if ($needsIndex && $updateIndex) {
            $data['articles'][$i]['image'] = $cover['image'];
            $data['articles'][$i]['image_alt'] = $needsHero || !preg_match('~<div class="cabit-article-visual cabit-article-visual--hero has-image"><img [^>]*alt="([^"]*)"~', $html, $alt)
                ? $cover['alt'] : html_entity_decode($alt[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $changed[] = $slug;
        }
    }
    if ($updateIndex && $write && $changed) {
        if ($backup) { $backup($index); }
        $new = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        cabit_write_cover_pair($index, $raw, $new);
    }
    return ['total' => $total, 'changed' => count($changed)];
}

if (PHP_SAPI === 'cli' && realpath($argv[0]) === __FILE__) {
    $root = dirname(__DIR__);
    $write = in_array('--apply', $argv, true);
    foreach ([false, true] as $index) {
        $result = cabit_backfill_covers($root, 0, PHP_INT_MAX, $write, $index);
        echo ($index ? 'Archive' : 'Articles') . ': ' . $result['changed'] . PHP_EOL;
    }
}
