<?php
declare(strict_types=1);

/** Promote only the existing, visible article cover. Never invent alternative images or rewrite editorial dates. */
function cabit_editorial_cover_markup(string $html): string
{
    if (!str_contains($html, 'cabit-article-visual--hero') ||
        !preg_match('~<link rel="canonical" href="(https://cab-it\.ro/(?:stiri|blog)/[a-z0-9-]+/)"~', $html, $canonical)) return $html;
    $html = preg_replace_callback('~(<(?:div|figure|picture)\b[^>]*class="[^"]*\bcabit-article-visual--hero\b[^"]*"[^>]*>\s*)(<img\b[^>]+>)~i',
        static function(array $m): string {
            $tag = $m[2];
            if (stripos($tag,'fetchpriority=') !== false || stripos($tag,'loading="lazy"') !== false) return $m[0];
            return $m[1].'<img fetchpriority="high"'.substr($tag,4);
        }, $html, 1) ?? $html;
    if (!preg_match('~<meta property="og:image" content="([^"]+)"~', $html, $cover)) return $html;
    $image = html_entity_decode($cover[1],ENT_QUOTES | ENT_HTML5,'UTF-8');
    $dimensions = [];
    foreach (['width','height'] as $side) {
        if (preg_match('~<meta property="og:image:'.$side.'" content="([1-9][0-9]{0,4})"~', $html, $size)) $dimensions[$side]=(int)$size[1];
    }
    return preg_replace_callback('~(<script type="application/ld\+json">)(.*?)(</script>)~is',
        static function(array $m) use ($image,$canonical,$dimensions): string {
            $data = json_decode($m[2], true);
            if (!is_array($data['@graph'] ?? null)) return $m[0];
            foreach ($data['@graph'] as $i=>$article) {
                if (!in_array($article['@type'] ?? '', ['NewsArticle','BlogPosting','Article'],true)
                    || ($article['url'] ?? '') !== $canonical[1] || !is_array($article['mainEntityOfPage'] ?? null)
                    || ($article['mainEntityOfPage']['@id'] ?? '') !== $canonical[1]) continue;
                // Older posts used a single URL, sometimes wrapped in a list. Preserve real galleries.
                $source = $article['image'] ?? null;
                if (($source === $image || $source === [$image]) && str_starts_with($image,'https://cab-it.ro/')) {
                    $article['image'] = ['@type'=>'ImageObject','@id'=>$canonical[1].'#primaryimage',
                        'url'=>$image,'contentUrl'=>$image] + $dimensions;
                    $data['@graph'][$i]['image'] = $article['image'];
                }
                if (($article['image']['url'] ?? '') !== $image || empty($article['image']['@id'])) continue;
                $page = $article['mainEntityOfPage'];
                $page['primaryImageOfPage'] = ['@id'=>$article['image']['@id']];
                $page['mainEntity'] = ['@id'=>$article['@id'] ?? $canonical[1].'#article'];
                $page['inLanguage'] = $article['inLanguage'] ?? 'ro-RO';
                $data['@graph'][$i]['mainEntityOfPage'] = $page;
                return $m[1].json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_THROW_ON_ERROR).$m[3];
            }
            return $m[0];
        }, $html, 1) ?? $html;
}
