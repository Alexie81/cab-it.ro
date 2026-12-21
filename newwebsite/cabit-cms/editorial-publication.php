<?php
declare(strict_types=1);
require_once __DIR__.'/editorial-seo.php';
require_once __DIR__.'/editorial-presentation.php';

require_once __DIR__ . '/blog-chronology.php';
require_once __DIR__ . '/content-pins.php';
require_once __DIR__ . '/article-covers.php';

const CABIT_EDITORIAL_DIR = __DIR__ . '/../storage/editorial-december-2026';

function cabit_editorial_schedule(string $directory=CABIT_EDITORIAL_DIR): array
{
    $path=$directory.'/schedule.json';
    return is_file($path)?json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR):[];
}

function cabit_editorial_visible(array $post,int $at): bool
{
    return !in_array($post['state']??'published',['draft','deleted'],true)&&(int)$post['publish_at']<=$at;
}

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
        if (cabit_editorial_visible($post,$at)) {
            if(isset($post['record'])&&empty($post['record']['cover_image'])){
                $effective=cabit_article_category_cover($post['record']);
                $post['search']['image']=$effective['cover_image']??'';
            }
            $published[$post['slug']] = cabit_public_post($post);
        }
    }
    uasort($published, static fn(array $a, array $b): int => (int)$b['publish_at'] <=> (int)$a['publish_at']);
    return $published;
}

function cabit_editorial_blog_entries(array $existing, array $posts, ?array $schedule=null): array
{
    $managed=array_column($schedule??cabit_editorial_schedule(),null,'slug');
    $combined = array_column($posts, 'search');
    foreach ($existing as $entry) {
        if (!isset($managed[$entry['slug']])&&!isset($posts[$entry['slug']])) {
            if(empty($entry['image'])&&!empty($entry['cluster'])){
                $effective=cabit_article_category_cover(['cover_image'=>'','seo_metadata'=>json_encode(['cluster'=>$entry['cluster']])]);
                $entry['image']=$effective['cover_image']??'';
            }
            $combined[] = $entry;
        }
    }
    return cms_pin_order(cabit_blog_newest_first(array_map('cabit_wide_search_entry',$combined)),cms_public_pin('articles'));
}

/** Remove every managed baseline copy before adding its current eligible version. */
function cabit_editorial_project(string $path,string $baseline,array $posts,array $schedule): string
{
    $managed=array_fill_keys(array_column($schedule,'slug'),true);
    $slugOf=static function(string $url):string{preg_match('~/blog/([a-z0-9-]+)/?~',$url,$m);return $m[1]??'';};
    $seo=array_filter($posts,static fn($p)=>($p['indexable']??true)===true);
    $ai=array_filter($seo,static fn($p)=>($p['ai_visible']??true)===true);
    if($path==='/blog-search-index.json'){
        require_once __DIR__.'/editorial-discovery.php';
        foreach ($posts as $key => $post) $posts[$key] = cabit_discovery_project($post, 'search');
        $data=json_decode($baseline,true,512,JSON_THROW_ON_ERROR);$data['articles']=cabit_editorial_blog_entries($data['articles'],$posts,$schedule);$data['count']=count($data['articles']);
        if (isset($data['version'])) $data['version'] = cabit_discovery_version($data['version'], $posts);
        return json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }
    if($path==='/ai-knowledge-base.json'){
        require_once __DIR__.'/editorial-discovery.php';
        foreach ($ai as $key => $post) $ai[$key] = cabit_discovery_project($post, 'knowledge');
        $data=json_decode($baseline,true,512,JSON_THROW_ON_ERROR);
        $data['documents']=array_values(array_filter($data['documents'],static fn($d)=>!isset($managed[$slugOf((string)($d['url']??''))])));
        $data['documents']=array_merge(array_column($ai,'knowledge'),$data['documents']);$data['count']=count($data['documents']);
        cabit_discovery_services($data['documents']);
        if (isset($data['version'])) $data['version'] = cabit_discovery_version($data['version'], $ai);
        return json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }
    if(in_array($path,['/llms.txt','/llms-full.txt','/AGENTS.md'],true)){
        $lines=explode("\n",$baseline);$lines=array_filter($lines,static fn($line)=>!isset($managed[$slugOf($line)]));
        return rtrim(implode("\n",$lines))."\n\n## Articole actualizate\n\n".implode("\n",array_column($ai,'llms'))."\n";
    }
    if($path==='/feed.xml'){
        $baseline=preg_replace_callback('~<item>.*?</item>~s',static fn($m)=>isset($managed[$slugOf($m[0])])?'':$m[0],$baseline);
        return cabit_editorial_feed($baseline,$posts);
    }
    if(in_array($path,['/sitemap.xml','/sitemap-articles.xml'],true)){
        $baseline=preg_replace_callback('~<url>.*?</url>~s',static fn($m)=>isset($managed[$slugOf($m[0])])?'':$m[0],$baseline);
        return cabit_wide_sitemap(str_replace('</urlset>',implode("\n",array_column($seo,'sitemap'))."\n</urlset>",$baseline));
    }
    if($path==='/sitemap-index.xml'&&$seo){
        // A scheduled item changes this sitemap when it becomes public, even if
        // its content was last edited days before the publication time.
        $changedAt=max(array_map(static fn($p)=>max((int)$p['publish_at'],strtotime($p['record']['updated_at']??$p['search']['date'])?:0),$seo));
        $updated=(new DateTimeImmutable('@'.$changedAt))->setTimezone(new DateTimeZone('Europe/Bucharest'))->format('c');
        return preg_replace_callback('~(<loc>https://cab-it\\.ro/sitemap-articles\\.xml</loc>\\s*<lastmod>)([^<]+)~',static fn($m)=>$m[1].(strtotime($updated)>strtotime($m[2])?$updated:$m[2]),$baseline)??$baseline;
    }
    return $baseline;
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
