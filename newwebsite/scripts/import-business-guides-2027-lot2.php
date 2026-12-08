<?php
declare(strict_types=1);
// CLI by default. A one-use authenticated deployment wrapper may include this file.
if(PHP_SAPI!=='cli'&&!defined('CABIT_EDITORIAL_BATCH_AUTHORIZED')){http_response_code(404);exit;}
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/news.php';

function cabit_business_guides_2027_lot2(bool $apply=false): array
{
    $root=dirname(__DIR__);$report=['mode'=>$apply?'import':'isolated-validation','items'=>[],'existing_preserved'=>[]];
    $sets=[['blog','business-guides-2027-lot2.json',CABIT_EDITORIAL_DIR]];
    $prepared=[];$scratch=[];
    $assert=static function(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);};
    try{
        foreach($sets as [$namespace,$file,$liveDir]){
            $input=json_decode(file_get_contents($root.'/cabit-cms/data/'.$file),true,512,JSON_THROW_ON_ERROR);
            $assert(count($input)===25,'Expected 25 items in '.$file);
            if($apply){
                $db=$namespace==='stiri'?cms_news_db():new PDO('sqlite:'.CABIT_DATABASE_PATH,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
                $directory=$liveDir;
            }else{
                $directory=sys_get_temp_dir().'/cabit-editorial-'.bin2hex(random_bytes(6));mkdir($directory);mkdir($directory.'/articles');file_put_contents($directory.'/schedule.json','[]');$scratch[]=$directory;
                $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
                $db->exec('CREATE TABLE articles(id INTEGER PRIMARY KEY,slug TEXT,title TEXT,seo_title TEXT,excerpt TEXT,meta_description TEXT,cover_image TEXT,date_published TEXT,seo_metadata TEXT)');
            }
            $before=cabit_editorial_schedule($directory);$indexed=array_column($before,null,'slug');$skip=[];$seen=[];
            foreach($input as $item){
                $slug=$item['slug'];$assert(!isset($seen[$slug]),'Duplicate batch slug');$seen[$slug]=true;
                $normal=cms_writer_normalize($item);
                $assert($normal['state']==='scheduled','All items must be scheduled');
                $assert(str_ends_with($normal['date_published'],'+02:00'),'Romania winter timezone');
                $assert(preg_match_all('/\b[\p{L}\p{N}-]+\b/u',cms_writer_plain($normal['content']))>1500,'Over 1500 words after sanitization: '.$slug);
                $assert(substr_count($item['content'],'<h2>')>=5,'Useful subheadings: '.$slug);
                $assert(str_contains($item['content'],'href="/servicii/'),'Relevant service link: '.$slug);
                $assert(!preg_match('/\{source\}|TODO|Lorem ipsum/', $item['content']),'No placeholders');
                $assert(mb_strlen($item['seo_title'])<=100&&mb_strlen($item['meta_description'])<=200,'SEO fields within CMS limits');
                preg_match_all('~(?:src|href)="(/[^"#?]*)~',$item['content'],$links);
                foreach(array_unique(array_merge($links[1],[$item['cover_image']])) as $path){
                    $local=$root.$path;
                    $assert(file_exists($local)||$path==='/contact/'||$path==='/portofoliu/'||(str_starts_with($path,'/blog/')&&in_array(trim(substr($path,6),'/'),array_column($input,'slug'),true)),'Local media/link missing: '.$path);
                }
                $dimensions=getimagesize($root.$item['cover_image']);$assert($dimensions[0]>=1200&&$dimensions[1]>=675,'Large cover image');
                if(isset($indexed[$slug])){
                    $old=$indexed[$slug]['record']??[];
                    $assert(($old['title']??'')===$item['title']&&($old['content']??'')===cms_sanitize_html($item['content'])&&($old['date_published']??'')===$normal['date_published'],'Existing content differs; refuse overwrite: '.$slug);
                    $skip[$slug]=true;
                }else {
                    $assert(cms_writer_slug_available($db,$slug,'',$directory,$namespace),'Address already used: '.$slug);
                    foreach($before as $old)$assert(($old['state']??'')==='draft'||(int)$old['publish_at']!==strtotime($normal['date_published']),'Existing schedule collision: '.$slug);
                }
            }
            $prepared[]=[$namespace,$input,$db,$directory,$before,$skip];
        }
        // All 25 inputs and assets pass before the calendar is modified.
        foreach($prepared as [$namespace,$input,$db,$directory,$before,$skip]){
            if($apply){
                $backup=$directory.'/.cms-history/business-guides-2027-lot2-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
                if(!is_dir(dirname($backup)))mkdir(dirname($backup),0700,true);
                file_put_contents($backup.'.json',json_encode($before,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),LOCK_EX);
            }
            cms_writer_categories($db);
            $category=$db->prepare('INSERT OR IGNORE INTO article_categories(name,updated_at,default_image) VALUES(?,?,?)');
            foreach($input as $item){
                $category->execute([$item['category'],date('c'),'']);
                if(!isset($skip[$item['slug']]))cms_writer_save($db,$item,$directory,$namespace);
            }
            $after=cabit_editorial_schedule($directory);$bySlug=array_column($after,null,'slug');
            foreach($before as $old)$assert(isset($bySlug[$old['slug']])&&$bySlug[$old['slug']]===$old,'Existing record changed: '.$old['slug']);
            $report['existing_preserved'][$namespace]=count($before);
            foreach($input as $item){
                $post=$bySlug[$item['slug']];$at=$post['publish_at'];$url='https://cab-it.ro/'.$namespace.'/'.$item['slug'].'/';
                $assert(!cabit_editorial_visible($post,time())&&!cabit_editorial_visible($post,$at-1)&&cabit_editorial_visible($post,$at),'Publication boundary: '.$url);
                $assert($post['search']['url']===$url&&$post['knowledge']['url']===$url&&str_contains($post['rss'],$url)&&str_contains($post['sitemap'],$url)&&str_contains($post['llms'],$url),'Discovery consistency: '.$url);
                $beforePosts=cabit_editorial_posts($at-1,$directory);$afterPosts=cabit_editorial_posts($at,$directory);
                $baselines=['/blog-search-index.json'=>'{"articles":[]}', '/ai-knowledge-base.json'=>'{"documents":[]}', '/sitemap-articles.xml'=>'<urlset></urlset>', '/llms.txt'=>'# Content', '/feed.xml'=>'<rss><channel><lastBuildDate></lastBuildDate></channel></rss>'];
                foreach($baselines as $path=>$baseline){
                    $projectBefore=cabit_editorial_project($path,$baseline,$beforePosts,$after);
                    $projectAfter=cabit_editorial_project($path,$baseline,$afterPosts,$after);
                    $assert(!str_contains($projectBefore,$item['slug'])&&str_contains($projectAfter,$item['slug']),'Full discovery publication boundary: '.$path.' '.$item['slug']);
                }
                $page=file_get_contents($directory.'/articles/'.$item['slug'].'.html');
                $doc=new DOMDocument();libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="utf-8" ?>'.$page,LIBXML_NONET);libxml_clear_errors();$xp=new DOMXPath($doc);
                $assert($xp->query('//link[@rel="canonical"]')->item(0)?->getAttribute('href')===$url,'Canonical URL');
                $assert(str_contains($page,'max-image-preview:large')&&str_contains($page,$item['cover_image']),'Discover cover markup');
                foreach($xp->query('//h2') as $heading)$assert(mb_strlen($heading->textContent)<180,'Paragraph incorrectly rendered as heading');
                $schemaFound=false;$type='';
                foreach($xp->query('//script[@type="application/ld+json"]') as $script){
                    $schema=json_decode($script->textContent,true,512,JSON_THROW_ON_ERROR);
                    foreach($schema['@graph']??[$schema] as $entry){
                        if(in_array($entry['@type']??'',['Article','BlogPosting','NewsArticle'],true)){
                            $schemaFound=true;$type=$entry['@type'];
                            $assert(strtotime($entry['datePublished'])===$at,'Structured publication date');
                            if($namespace==='stiri')$assert($type==='NewsArticle'&&in_array($item['sources'],$entry['citation']??[],true),'News type and citation');
                        }
                    }
                }
                $assert($schemaFound&&in_array($type,['Article','BlogPosting'],true),'Missing blog article schema');
                if(!$apply){
                    $preview=$root.'/.codex-tmp/articles25-dec08/preview-'.$item['slug'].'.html';file_put_contents($preview,$page);
                }
                $report['items'][]=['type'=>$namespace,'slug'=>$item['slug'],'date'=>$post['record']['date_published'],'schema'=>$type,'cover'=>$item['cover_image'],'words'=>preg_match_all('/\b[\p{L}\p{N}-]+\b/u',cms_writer_plain($post['record']['content'])),'already_present'=>isset($skip[$item['slug']])];
            }
        }
        $report['count']=count($report['items']);$report['ok']=true;return $report;
    }finally{
        foreach($scratch as $dir){
            $resolved=realpath($dir);$temporaryRoot=realpath(sys_get_temp_dir());
            if($resolved===false||$temporaryRoot===false||!str_starts_with(strtolower($resolved),strtolower($temporaryRoot.DIRECTORY_SEPARATOR))||!str_starts_with(basename($resolved),'cabit-editorial-'))throw new RuntimeException('Unsafe temporary cleanup path');
            foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST) as $f)$f->isDir()?rmdir($f->getPathname()):unlink($f->getPathname());rmdir($dir);
        }
    }
}
if(PHP_SAPI==='cli'){
    $report=cabit_business_guides_2027_lot2(in_array('--apply',$argv,true));
    $target=dirname(__DIR__).'/.codex-tmp/business-guides-2027-lot2-'.($report['mode']==='import'?'local-import':'validation').'.json';
    file_put_contents($target,json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    echo json_encode(['ok'=>$report['ok'],'count'=>$report['count'],'mode'=>$report['mode'],'preserved'=>$report['existing_preserved']],JSON_UNESCAPED_UNICODE)."\n";
}
