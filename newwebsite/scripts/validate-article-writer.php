<?php
declare(strict_types=1);
require __DIR__.'/../cabit-cms/bootstrap.php';
require __DIR__.'/../cabit-cms/article-writer.php';
require __DIR__.'/../cabit-cms/articles-list.php';
require __DIR__.'/../cabit-cms/article-assistant.php';
require __DIR__.'/../cabit-cms/article-statistics.php';
function writer_check(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "PASS: $label\n";}
$dir=sys_get_temp_dir().'/cabit-writer-'.bin2hex(random_bytes(6));mkdir($dir);mkdir($dir.'/articles');file_put_contents($dir.'/schedule.json','[]');
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('CREATE TABLE articles(id INTEGER PRIMARY KEY,title TEXT,seo_title TEXT,meta_description TEXT,slug TEXT,excerpt TEXT,content TEXT,cover_image TEXT,date_published TEXT,created_at TEXT,updated_at TEXT,seo_metadata TEXT)');
$input=['title'=>'Articol de verificare izolat','slug'=>'writer-fixture-'.bin2hex(random_bytes(4)),'content'=>'<h2>Un titlu intermediar</h2><p>Un articol de verificare cu suficiente informații pentru un rezumat automat și o descriere corectă.</p><p><span style="color:#1769e8;background-color:#fff0ad;position:fixed">Text colorat</span></p><img src="/assets/img/brand/cab-it-c-symbol-app-v7.png" data-size="50" style="width:50%;background:url(javascript:bad)" onerror="bad()" alt="Simbol CAB-IT"><table><tbody><tr><th>Titlu</th><td>Valoare</td></tr></tbody></table>','state'=>'draft','category'=>'SEO','cover_image'=>'','auto_seo_title'=>true,'auto_meta_description'=>true,'indexable'=>true,'ai_visible'=>true];
try{
    $item=cms_writer_save($db,$input,$dir);$slug=$item['slug'];$url='https://cab-it.ro/blog/'.$slug.'/';
    writer_check(!cms_writer_slug_available($db,$slug,'',$dir)&&cms_writer_slug_available($db,$slug,$slug,$dir)&&!cms_writer_slug_available($db,'arhiva','',$dir)&&!cms_writer_slug_available($db,'not valid','',$dir),'Slug checks reject collisions and reserved paths, and accept the current article');
    writer_check($item['excerpt']!==''&&$item['seo_title']===$input['title']&&mb_strlen($item['meta_description'])<=160,'Automatic excerpt and SEO are derived from content');
    writer_check(str_contains($item['content'],'color:#1769e8')&&str_contains($item['content'],'width:50%')&&!str_contains($item['content'],'position:')&&!str_contains($item['content'],'onerror')&&!str_contains($item['content'],'javascript:'),'Safe colors and responsive image sizes persist; unsafe HTML is removed');
    writer_check(cabit_editorial_posts(time()+86400*400,$dir)===[],'Draft stays private even after its date');
    $library=cms_article_library($db,cabit_editorial_schedule($dir));writer_check($library[0]['status']==='draft','Draft appears in the CMS with its own status');
    $payload=$input+['original_slug'=>$slug,'revision'=>$item['revision']];$payload['state']='scheduled';$payload['date_published']='2031-02-20T14:35';$payload['auto_seo_title']=false;$payload['seo_title']='Titlu manual păstrat';
    $item=cms_writer_save($db,$payload,$dir);$at=strtotime('2031-02-20T14:35:00+02:00');
    writer_check(cabit_editorial_posts($at-1,$dir)===[]&&count(cabit_editorial_posts($at,$dir))===1,'Scheduled publication becomes public at the exact Bucharest minute');
    writer_check($item['seo_title']==='Titlu manual păstrat','Manual SEO survives automatic generation');
    $stale=false;try{cms_writer_save($db,$payload,$dir);}catch(UnexpectedValueException $e){$stale=true;}writer_check($stale,'Stale editor cannot overwrite another saved version');
    $posts=cabit_editorial_posts($at,$dir);$schedule=cabit_editorial_schedule($dir);
    $baselineSearch=json_encode(['articles'=>[['slug'=>$slug,'title'=>'OLD','date'=>'2020-01-01']], 'count'=>1]);
    $projected=json_decode(cabit_editorial_project('/blog-search-index.json',$baselineSearch,$posts,$schedule),true);
    writer_check(count($projected['articles'])===1&&$projected['articles'][0]['title']===$item['title'],'Search replaces stale baseline copies without duplicates');
    writer_check(cabit_article_assistant_rows([['url'=>$url,'title'=>'OLD']],$schedule,$at-1)===[]&&count(cabit_article_assistant_rows([['url'=>$url,'title'=>'OLD']],$schedule,$at))===1,'Chatbot retrieval follows the same exact publication time and replaces stale records');
    $baselineAI=json_encode(['documents'=>[['url'=>$url,'title'=>'OLD']], 'count'=>1]);
    $projectedAI=json_decode(cabit_editorial_project('/ai-knowledge-base.json',$baselineAI,$posts,$schedule),true);
    writer_check(count($projectedAI['documents'])===1&&$projectedAI['documents'][0]['title']===$item['title'],'AI catalog receives the current article once');
    $map='<urlset><url><loc>'.$url.'</loc></url></urlset>';
    writer_check(substr_count(cabit_editorial_project('/sitemap.xml',$map,$posts,$schedule),$url)===1,'Sitemap includes one canonical article URL');
    $html=file_get_contents($dir.'/articles/'.$slug.'.html');preg_match('~<script type="application/ld\+json">(.*?)</script>~s',$html,$match);$graph=json_decode($match[1],true,512,JSON_THROW_ON_ERROR);
    writer_check($graph['@graph'][0]['@type']==='BlogPosting'&&$graph['@graph'][0]['headline']===$item['title'],'Published template includes valid BlogPosting structured data');
    $payload['revision']=$item['revision'];$payload['state']='published';$payload['indexable']=false;
    $item=cms_writer_save($db,$payload,$dir);$posts=cabit_editorial_posts(null,$dir);$schedule=cabit_editorial_schedule($dir);
    writer_check(cabit_article_assistant_rows([['url'=>$url,'title'=>'OLD']],$schedule)===[],'Chatbot suppresses the static copy of a non-indexable article');
    writer_check(count($posts)===1&&str_contains(file_get_contents($dir.'/articles/'.$slug.'.html'),'content="noindex, follow"'),'Public non-indexable page gets a noindex tag');
    writer_check(!str_contains(cabit_editorial_project('/sitemap.xml',$map,$posts,$schedule),$url)&&!str_contains(cabit_editorial_project('/ai-knowledge-base.json',$baselineAI,$posts,$schedule),$url),'Noindex is excluded from sitemap and AI discovery');
    writer_check(str_contains(cabit_editorial_project('/blog-search-index.json',$baselineSearch,$posts,$schedule),$slug),'Public noindex article remains available in site search');
    $payload['revision']=$item['revision'];$payload['indexable']=true;$payload['ai_visible']=false;$item=cms_writer_save($db,$payload,$dir);
    $posts=cabit_editorial_posts(null,$dir);$schedule=cabit_editorial_schedule($dir);
    writer_check(str_contains(cabit_editorial_project('/sitemap.xml',$map,$posts,$schedule),$url)&&!str_contains(cabit_editorial_project('/llms.txt','- [OLD]('.$url.')',$posts,$schedule),$url),'AI opt-out is independent from Google indexing');
    $payload['revision']=$item['revision'];$payload['state']='draft';$item=cms_writer_save($db,$payload,$dir);$schedule=cabit_editorial_schedule($dir);
    writer_check(!str_contains(cabit_editorial_project('/blog-search-index.json',$baselineSearch,[],$schedule),$slug)&&!str_contains(cabit_editorial_project('/ai-knowledge-base.json',$baselineAI,[],$schedule),$slug),'Returning a published article to draft removes stale discovery copies');
    $feed='<rss><channel><lastBuildDate>old</lastBuildDate><item><title>OLD</title><link>'.$url.'</link></item></channel></rss>';
    writer_check(!str_contains(cabit_editorial_project('/feed.xml',$feed,[],$schedule),$url),'Returning to draft removes RSS item');
    cms_writer_delete($db,$slug,$item['revision'],$dir);writer_check(cms_article_library($db,cabit_editorial_schedule($dir))===[]&&cabit_editorial_posts($at+100,$dir)===[],'Deleted articles disappear permanently from public projection and library');
    $categories=cms_writer_categories($db);$categories=cms_writer_category_change($db,['name'=>'Categorie de test']);$cat=array_values(array_filter($categories,fn($c)=>$c['name']==='Categorie de test'))[0];
    $categories=cms_writer_category_change($db,['id'=>$cat['id'],'name'=>'Categorie redenumită']);writer_check(in_array('Categorie redenumită',array_column($categories,'name'),true),'Article category can be created and edited');
    $categories=cms_writer_category_change($db,['action'=>'category_delete','id'=>$cat['id']]);writer_check(!in_array($cat['id'],array_column($categories,'id'),true),'Article category can be removed without deleting articles');
    $cats=cms_writer_category_change($db,['action'=>'category_save','name'=>'Copertă de test','default_image'=>'/assets/img/brand/cab-it-c-symbol-app-v7.png']);
    $covered=cabit_article_category_cover(['cover_image'=>'','seo_metadata'=>json_encode(['cluster'=>'Copertă de test'])],$db);
    writer_check($covered['cover_image']==='/assets/img/brand/cab-it-c-symbol-app-v7.png'&&cabit_article_category_cover(['cover_image'=>'/own.webp'],$db)['cover_image']==='/own.webp','Category default applies only when no individual cover is set');
    $metrics=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);cms_article_stats_schema($metrics);
    $event=['slug'=>$slug,'event'=>'views','id'=>'isolated-event-0123456789'];
    writer_check(cms_article_stats_record($metrics,$event,'127.0.0.1','Test')&&!cms_article_stats_record($metrics,$event,'127.0.0.1','Test'),'Article measurements deduplicate the same event');
    foreach(['opens','links','phone','whatsapp','shares','copies'] as $type)cms_article_stats_record($metrics,array_replace($event,['event'=>$type]),'127.0.0.1','Test');
    cms_article_stats_record($metrics,array_replace($event,['slug'=>'other-article']),'127.0.0.1','Test');
    $stats=cms_article_stats_report($metrics,$slug,['period'=>'30']);writer_check($stats['totals']===array_fill_keys(['views','opens','links','phone','whatsapp','shares','copies'],1),'Per-article totals separate every interaction and exclude other articles');
    $stats=cms_article_stats_report($metrics,$slug,['period'=>'custom','from'=>'2020-01-01','until'=>'2020-01-02']);writer_check(array_sum($stats['totals'])===0,'Selected dates exclude activity outside the interval');
    writer_check(!str_contains(json_encode($metrics->query('SELECT * FROM article_metrics')->fetchAll()),'127.0.0.1'),'Article history stores aggregate counters without raw visitor addresses');

}finally{
    foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST) as $file){$file->isDir()?rmdir($file->getPathname()):unlink($file->getPathname());}rmdir($dir);
}
