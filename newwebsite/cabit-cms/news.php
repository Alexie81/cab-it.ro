<?php
declare(strict_types=1);
require_once __DIR__.'/article-writer.php';
const CABIT_NEWS_DIR=__DIR__.'/../storage/news';

/** News has its own calendar and category store; article slugs may safely be reused. */
function cms_news_db(): PDO
{
    static $db;if($db instanceof PDO)return $db;
    if(!is_dir(CABIT_NEWS_DIR.'/articles')&&!mkdir(CABIT_NEWS_DIR.'/articles',0700,true))throw new RuntimeException('Nu pot pregăti biblioteca de știri.');
    $db=new PDO('sqlite:'.CABIT_NEWS_DIR.'/news.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA busy_timeout=5000');
    $seed=!(bool)$db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='article_categories'")->fetchColumn();
    $db->exec("CREATE TABLE IF NOT EXISTS articles(id INTEGER PRIMARY KEY,slug TEXT,title TEXT,seo_title TEXT,excerpt TEXT,meta_description TEXT,cover_image TEXT,date_published TEXT,seo_metadata TEXT);
      CREATE TABLE IF NOT EXISTS article_categories(id INTEGER PRIMARY KEY AUTOINCREMENT,name TEXT NOT NULL UNIQUE,updated_at TEXT NOT NULL,default_image TEXT NOT NULL DEFAULT '');");
    if($seed){
        $q=$db->prepare('INSERT OR IGNORE INTO article_categories(name,updated_at) VALUES(?,?)');
        foreach(['Tehnologie','Inteligență artificială','Google și SEO','E-commerce','Noutăți CAB-IT'] as $name)$q->execute([$name,date('c')]);
    }
    return $db;
}
function cms_news_enrich(array $record,array $input): array
{
    $meta=cms_article_metadata($record);$meta['kind']='news';
    $name=mb_substr(trim((string)($input['author_name']??$meta['author']['name']??'Alexie Popescu')),0,120);
    if($name==='')throw new InvalidArgumentException('Completează autorul știrii.');
    $meta['author']=['name'=>$name,'role'=>'Autor CAB-IT Expert','bio'=>'Scrie despre tehnologie, inteligență artificială și prezența online a afacerilor.'];
    $sources=trim((string)($input['sources']??implode("\n",$meta['sources']??[])));$urls=[];
    foreach(array_slice(preg_split('/\R/u',$sources)?:[],0,20) as $url){$url=trim($url);if($url==='')continue;if(!filter_var($url,FILTER_VALIDATE_URL)||parse_url($url,PHP_URL_SCHEME)!=='https')throw new InvalidArgumentException('Sursele trebuie să fie adrese HTTPS, câte una pe rând.');$urls[]=$url;}
    $meta['sources']=array_values(array_unique($urls));
    $meta['show_sources']=($input['show_sources']??$meta['show_sources']??true)===true;
    $record['seo_metadata']=json_encode($meta,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    return $record;
}
function cms_news_posts(?int $now=null,string $directory=CABIT_NEWS_DIR): array
{
    $now??=time();$out=[];
    foreach(cabit_editorial_schedule($directory) as $post){
        if(!cabit_editorial_visible($post,$now))continue;
        if(isset($post['record'])){$effective=cabit_article_category_cover($post['record'],cms_news_db());$post['search']['image']=$effective['cover_image']??'';}
        $out[$post['slug']]=cabit_public_post($post);
    }
    uasort($out,static fn($a,$b)=>$b['publish_at']<=>$a['publish_at']);return $out;
}
function cms_news_discovery(string $path,string $baseline,?array $posts=null,?int $now=null): string
{
    $now??=time();$posts??=cms_news_posts($now);$seo=array_filter($posts,static fn($p)=>($p['indexable']??true)===true);$ai=array_filter($seo,static fn($p)=>($p['ai_visible']??true)===true);
    if($path==='/ai-knowledge-base.json'){$data=json_decode($baseline,true,512,JSON_THROW_ON_ERROR);$data['documents']=array_values(array_filter($data['documents'],static fn($d)=>!str_contains($d['url']??'','/stiri/')));$data['documents']=array_merge($data['documents'],array_column($ai,'knowledge'));$data['count']=count($data['documents']);return json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);}
    if(in_array($path,['/llms.txt','/llms-full.txt','/AGENTS.md'],true)){
        $baseline=implode("\n",array_filter(explode("\n",$baseline),static fn($line)=>!str_contains($line,'https://cab-it.ro/stiri/')&&trim($line)!=='## Știri CAB-IT Expert'));
        return rtrim($baseline)."\n\n## Știri CAB-IT Expert\n\n- [Toate știrile](https://cab-it.ro/stiri/)\n".implode("\n",array_column($ai,'llms'))."\n";
    }
    if($path==='/sitemap-index.xml'){
        $baseline=preg_replace('~<sitemap>\s*<loc>https://cab-it\.ro/sitemap-(?:news|stiri)\.xml</loc>.*?</sitemap>~s','',$baseline);
        return str_replace('</sitemapindex>',cms_news_map_index($posts, $now).'</sitemapindex>',$baseline);
    }
    if($path==='/sitemap.xml'){
        $baseline=preg_replace('~<url>\s*<loc>https://cab-it\.ro/stiri/[^<]*</loc>.*?</url>~s','',$baseline);
        return str_replace('</urlset>','<url><loc>https://cab-it.ro/stiri/</loc></url>'.implode("\n",array_column($seo,'sitemap')).'</urlset>',$baseline);
    }
    return $baseline;
}
/** The source calendar drives both XML feeds. Never refresh a story's age on edit. */
function cms_news_public_maps(array $posts, int $now, bool $recent): array
{
    $eligible = [];
    foreach ($posts as $post) {
        if (!cabit_editorial_visible($post, $now) || !($post['indexable'] ?? true)) continue;
        if ($recent && (int)$post['publish_at'] <= $now - 172800) continue;
        $eligible[] = $post;
    }
    usort($eligible, static fn($a, $b) => $b['publish_at'] <=> $a['publish_at']);
    return $recent ? array_slice($eligible, 0, 1000) : $eligible;
}

function cms_news_map_index(array $posts, int $now): string
{
    $archive = $rolling = 0;
    foreach (cms_news_public_maps($posts, $now, false) as $post) {
        $published = (int)$post['publish_at'];
        $edited = strtotime($post['record']['updated_at'] ?? '') ?: 0;
        $changed = $edited <= $now ? max($published, $edited) : $published;
        $archive = max($archive, $changed);
        // Expiration changes the rolling XML even when no new story is published.
        $expires = $published + 172800;
        $rolling = max($rolling, $expires <= $now ? $expires : $changed);
    }
    $links = '';
    foreach (['news'=>$rolling, 'stiri'=>$archive] as $name=>$stamp) {
        $links .= '<sitemap><loc>https://cab-it.ro/sitemap-'.$name.'.xml</loc>';
        if ($stamp) $links .= '<lastmod>'.gmdate('Y-m-d\TH:i:s\Z', $stamp).'</lastmod>';
        $links .= "</sitemap>\n";
    }
    return $links;
}

function cms_news_map_cover(array $post): string
{
    // Only an explicit, local editorial image. No default category logos or remote requests.
    $path = '/'.ltrim(trim((string)($post['record']['cover_image'] ?? '')), '/');
    if (!preg_match('~^/(?:uploads|assets|img)/[a-zA-Z0-9_./-]+\.(?:avif|gif|jpe?g|png|webp)$~iD', $path)
        || str_contains($path, '..') || !is_file(dirname(__DIR__).$path)) return '';
    return '<image:image><image:loc>https://cab-it.ro'.$path.'</image:loc></image:image>';
}

function cms_news_sitemap(bool $recent=true, ?array $posts=null, ?int $now=null): string
{
    $now ??= time();
    $posts ??= cms_news_posts($now);
    $xml = static fn($v)=>htmlspecialchars((string)$v, ENT_QUOTES|ENT_XML1|ENT_SUBSTITUTE, 'UTF-8');
    $items = [];
    if (!$recent) {
        foreach (['/stiri/','/stiri/politica-editoriala/','/politica-de-confidentialitate/'] as $path) {
            $items[] = '<url><loc>https://cab-it.ro'.$path.'</loc></url>';
        }
    }
    foreach (cms_news_public_maps($posts, $now, $recent) as $post) {
        $image = cms_news_map_cover($post);
        if (!$recent) {
            $items[] = str_replace('</url>', $image.'</url>', $post['sitemap']);
            continue;
        }
        $record = $post['record'];
        $published = $record['date_published'];
        $revision = cabit_public_revision($published, (string)($record['updated_at'] ?? ''));
        if (strtotime($revision) > $now) $revision = $published;
        $items[] = '<url><loc>'.$xml($post['search']['url']).'</loc><lastmod>'.$xml($revision).'</lastmod>'
            .'<news:news><news:publication><news:name>CAB-IT Expert</news:name><news:language>ro</news:language></news:publication>'
            .'<news:publication_date>'.$xml($published).'</news:publication_date>'
            .'<news:title>'.$xml($record['title']).'</news:title></news:news>'.$image.'</url>';
    }
    return '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"'
        .' xmlns:news="http://www.google.com/schemas/sitemap-news/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'
        .implode("\n", $items).'</urlset>';
}

function cms_news_assistant_rows(array $rows,?array $schedule=null,?int $now=null): array
{
    $now??=time();$schedule??=cabit_editorial_schedule(CABIT_NEWS_DIR);
    $rows=array_values(array_filter($rows,static fn($r)=>!str_contains($r['url']??'','/stiri/')));
    foreach($schedule as $post){if(!cabit_editorial_visible($post,$now)||!($post['indexable']??true)||!($post['ai_visible']??true))continue;$k=$post['knowledge'];$rows[]=['title'=>$k['title'],'heading'=>$k['title'],'content'=>mb_substr($k['content'],0,12000),'url'=>$k['url'],'source_type'=>'cab_it_news','priority'=>95,'rank'=>0];}return $rows;
}
function cms_news_readiness(array $item): array
{
    $effective=cabit_article_category_cover($item,cms_news_db());[$w,$h]=cms_asset_image_dimensions($effective['cover_image']??'',[0,0]);$meta=cms_article_metadata($item);
    return ['cover'=>(bool)trim($effective['cover_image']??''),'large_image'=>!empty($effective['cover_image'])&&$w>=1200,'width'=>$w,'height'=>$h,'author'=>!empty($meta['author']['name']),'sources'=>count($meta['sources']??[])];
}
