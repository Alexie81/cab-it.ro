<?php
declare(strict_types=1);

require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/news.php';
require_once __DIR__.'/../cabit-cms/article-assistant.php';

/** Read-only audit: simulate each publication boundary without changing a calendar. */
function cabit_validate_publication_discovery(?string $root=null, ?int $now=null): array
{
    $root??=dirname(__DIR__);$now??=time();$checks=0;$report=[];
    $check=static function(bool $ok,string $label)use(&$checks):void{
        $checks++;if(!$ok)throw new RuntimeException($label);
    };
    foreach(['blog'=>'storage/editorial-december-2026','stiri'=>'storage/news'] as $kind=>$relative){
        $directory=$root.'/'.$relative;$schedule=cabit_editorial_schedule($directory);
        $check(count(array_unique(array_column($schedule,'slug')))===count($schedule),"$kind: duplicate slug");
        $moments=[$now];$future=0;
        foreach($schedule as $post){
            $at=(int)$post['publish_at'];$moments[]=$at-1;$moments[]=$at;$moments[]=$at+1;
            if($at>$now&&!in_array($post['state']??'published',['draft','deleted'],true))$future++;
            foreach(['search','knowledge','sitemap','llms','rss'] as $field)$check(!empty($post[$field]),"$kind/{$post['slug']}: missing $field");
            $check(!empty($post['knowledge']['content']),"$kind/{$post['slug']}: empty assistant content");
            if(realpath($root)===realpath(dirname(__DIR__))&&($post['state']??'')!=='deleted'){
                $check(is_file($directory.'/articles/'.$post['slug'].'.html'),"$kind/{$post['slug']}: compiled publication page missing");
            }
        }
        // Include stale copies of every managed record to catch premature leaks,
        // duplicate entries and withdrawn content surviving in a static baseline.
        $staleSearch=json_encode(['articles'=>array_column($schedule,'search')],JSON_THROW_ON_ERROR);
        $staleAI=json_encode(['documents'=>array_column($schedule,'knowledge')],JSON_THROW_ON_ERROR);
        $staleXML='<urlset>'.implode('',array_column($schedule,'sitemap')).'</urlset>';
        $staleLLMS=implode("\n",array_column($schedule,'llms'));
        $staleRows=array_column($schedule,'knowledge');
        foreach(array_unique($moments) as $at){
            $posts=$kind==='blog'?cabit_editorial_posts($at,$directory):cms_news_posts($at,$directory);
            $search=$kind==='blog'
                ? json_decode(cabit_editorial_project('/blog-search-index.json',$staleSearch,$posts,$schedule),true,512,JSON_THROW_ON_ERROR)['articles']
                : array_column($posts,'search');
            $ai=json_decode($kind==='blog'?cabit_editorial_project('/ai-knowledge-base.json',$staleAI,$posts,$schedule):cms_news_discovery('/ai-knowledge-base.json',$staleAI,$posts,$at),true,512,JSON_THROW_ON_ERROR)['documents'];
            $map=$kind==='blog'?cabit_editorial_project('/sitemap-articles.xml',$staleXML,$posts,$schedule):cms_news_sitemap(false,$posts,$at);
            $combinedMap=$kind==='blog'?cabit_editorial_project('/sitemap.xml',$staleXML,$posts,$schedule):cms_news_discovery('/sitemap.xml',$staleXML,$posts,$at);
            $llms=$kind==='blog'?cabit_editorial_project('/llms.txt',$staleLLMS,$posts,$schedule):cms_news_discovery('/llms.txt',$staleLLMS,$posts,$at);
            $rows=$kind==='blog'?cabit_article_assistant_rows($staleRows,$schedule,$at):cms_news_assistant_rows($staleRows,$schedule,$at);
            $searchSlugs=array_count_values(array_column($search,'slug'));
            $aiURLs=array_count_values(array_column($ai,'url'));
            $rowURLs=array_count_values(array_column($rows,'url'));
            $check(simplexml_load_string($map)!==false,"$kind: invalid sitemap XML");
            $recent=$kind==='stiri'?cms_news_sitemap(true,$posts,$at):'';
            foreach($schedule as $post){
                $slug=$post['slug'];$url='https://cab-it.ro/'.$kind.'/'.$slug.'/';
                $visible=!in_array($post['state']??'published',['draft','deleted'],true)&&(int)$post['publish_at']<=$at;
                $seo=$visible&&($post['indexable']??true);$robot=$seo&&($post['ai_visible']??true);
                $label="$kind/$slug at $at";
                $check(($searchSlugs[$slug]??0)===($visible?1:0),"$label: site search");
                $check(($aiURLs[$url]??0)===($robot?1:0),"$label: public AI catalog");
                $check(($rowURLs[$url]??0)===($robot?1:0),"$label: actual assistant source");
                $check(substr_count($map,'<loc>'.$url.'</loc>')===($seo?1:0),"$label: archive sitemap");
                $check(substr_count($combinedMap,'<loc>'.$url.'</loc>')===($seo?1:0),"$label: combined sitemap");
                $check(str_contains($llms,$url)===$robot,"$label: llms discovery");
                if($kind==='stiri')$check(str_contains($recent,$url)===($seo&&$post['publish_at']>=$at-172800),"$label: 48-hour news sitemap");
            }
            if($kind==='blog'){
                $seo=array_filter($posts,static fn($p)=>($p['indexable']??true));
                if($seo){
                    $index=cabit_editorial_project('/sitemap-index.xml','<sitemapindex><sitemap><loc>https://cab-it.ro/sitemap-articles.xml</loc><lastmod>2000-01-01</lastmod></sitemap></sitemapindex>',$posts,$schedule);
                    $date=(string)simplexml_load_string($index)->sitemap->lastmod;
                    $check(strtotime($date)>=max(array_column($seo,'publish_at')),'Sitemap index lastmod must advance when a scheduled article is published');
                }
            }
        }
        $report[$kind]=['records'=>count($schedule),'future'=> $future,'simulated_instants'=>count(array_unique($moments))];
        $database=$root.($kind==='blog'?'/storage/cabit-cms.sqlite':'/storage/news/news.sqlite');
        if(is_file($database)){
            $db=new PDO('sqlite:'.$database,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::SQLITE_ATTR_OPEN_FLAGS=>PDO::SQLITE_OPEN_READONLY]);
            $db->exec('PRAGMA query_only=ON');$managed=array_fill_keys(array_column($schedule,'slug'),true);$unmanaged=[];
            foreach($db->query('SELECT slug,date_published FROM articles') as $row){
                if(strtotime($row['date_published'])>$now&&!isset($managed[$row['slug']]))$unmanaged[]=$row['slug'];
            }
            $check($unmanaged===[],"$kind: future CMS records outside the publication calendar: ".implode(', ',$unmanaged));
            $report[$kind]['unmanaged_scheduled_records']=count($unmanaged);
        }
    }
    return ['ok'=>true,'checked_at'=>(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Europe/Bucharest'))->format('c'),'checks'=>$checks,'calendars'=>$report];
}

if(PHP_SAPI==='cli'&&realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__){
    echo json_encode(cabit_validate_publication_discovery($argv[1]??null),JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
}
