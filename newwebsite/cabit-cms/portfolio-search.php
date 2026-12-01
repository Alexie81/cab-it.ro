<?php
declare(strict_types=1);

/** Supplement the card with terms already published in its case study. */
function cabit_portfolio_topics(string $slug): string
{
    if (!preg_match('/^[a-z0-9-]+$/D', $slug)) {
        return '';
    }
    $path = __DIR__ . '/../portofoliu/' . $slug . '/index.html';
    if (!is_file($path)) {
        return '';
    }
    $html = (string) file_get_contents($path);
    $topics = [];
    if (preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $schema)) {
        $graph = json_decode($schema[1], true);
        foreach ($graph['@graph'] ?? [] as $node) {
            $keywords = $node['keywords'] ?? null;
            if (is_string($keywords)) {
                $topics[] = $keywords;
            }
        }
    }
    if (preg_match('~<h2 id="case-implementation">[^<]*</h2>\s*<p>(.*?)</p>~s', $html, $example)) {
        $topics[] = html_entity_decode(strip_tags($example[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return implode(' ', array_slice(preg_split('/\s+/u', trim(implode(' ', array_unique($topics)))), 0, 160));
}
