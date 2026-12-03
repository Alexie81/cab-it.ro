<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/news.php';
require_once __DIR__.'/../cabit-cms/articles-list.php';
require_once __DIR__.'/../cabit-cms/article-statistics.php';
function news_check(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "PASS: $label\n";}
$directory=sys_get_temp_dir().'/cabit-news-'.bin2hex(random_bytes(6));mkdir($directory);mkdir($directory.'/articles');file_put_contents($directory.'/schedule.json','[]');
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('CREATE TABLE articles(id INTEGER PRIMARY KEY,slug TEXT,title TEXT,seo_title TEXT,excerpt TEXT,meta_description TEXT,cover_image TEXT,date_published TEXT,seo_metadata TEXT)');
$input=['title'=>'Actualizare tehnologică de verificare','slug'=>'news-fixture-'.bin2hex(random_bytes(5)),'content'=>'<h2>Context</h2><p>Conținut exclusiv pentru verificări automate, care nu reprezintă o știre reală și nu este publicat pe website.</p>','state'=>'draft','category'=>'Tehnologie','cover_image'=>'','author_name'=>'Autor de test','sources'=>"https://developers.google.com/search/docs/appearance/google-discover",'auto_seo_title'=>true,'auto_meta_description'=>true,'indexable'=>true,'ai_visible'=>true];
$visible=static function(int $now)use($directory):array{$posts=[];foreach(cabit_editorial_schedule($directory) as $p)if(cabit_editorial_visible($p,$now))$posts[$p['slug']]=$p;return $posts;};
try{
 $item=cms_writer_save($db,$input,$directory,'stiri');$slug=$item['slug'];$url='https://cab-it.ro/stiri/'.$slug.'/';
 news_check($visible(time()+86400*365)===[],'News draft stays private beyond its timestamp');
 news_check(cms_article_metadata($item)['kind']==='news'&&$item['excerpt']!=='','News metadata and automatic excerpt persist');
 news_check(!cms_writer_slug_available($db,$slug,'',$directory,'stiri')&&!cms_writer_slug_available($db,'politica-editoriala','',$directory,'stiri'),'Duplicate and reserved news addresses are rejected');
 $html=file_get_contents($directory.'/articles/'.$slug.'.html');preg_match('~<script type="application/ld\+json">(.*?)</script>~s',$html,$m);$schema=json_decode($m[1],true,512,JSON_THROW_ON_ERROR)['@graph'][0];
 news_check($schema['@type']==='NewsArticle'&&$schema['url']===$url&&$schema['isPartOf']['@type']==='CollectionPage','NewsArticle has its own canonical URL and collection');
 news_check($schema['author']['name']==='Autor de test'&&$schema['author']['url']===$url.'#autor'&&$schema['citation']===[$input['sources']],'Author identity and original sources are represented accurately');
 news_check(str_contains($html,'news-sources'),'Existing news keeps its source section by default');
 $compact=cms_news_enrich($item,['show_sources'=>false]);$compactHtml=cms_article_page($compact);
 news_check(!str_contains($compactHtml,'class="cabit-content-card news-sources"')&&str_contains($compactHtml,'"citation"'),'Compact news presentation keeps structured citations without a source appendix');
 news_check(cms_article_metadata(cms_news_enrich($compact,[]))['show_sources']===false,'Editing news preserves the chosen source presentation');
 news_check(str_contains($html,'max-image-preview:large')&&str_contains($html,'/stiri/politica-editoriala/')&&str_contains($html,'/assets/css/news.css'),'Large image preview and editorial transparency are present');
 news_check(!str_contains($html,'property="og:image"'),'News without a cover does not invent an unrelated photograph');
 $payload=$input+['original_slug'=>$slug,'revision'=>$item['revision']];$payload['state']='scheduled';$payload['date_published']='2031-02-20T14:35';$payload['auto_seo_title']=false;$payload['seo_title']='Titlu SEO manual pentru știre';
 $item=cms_writer_save($db,$payload,$directory,'stiri');$at=strtotime('2031-02-20T14:35:00+02:00');
 news_check($visible($at-1)===[]&&count($visible($at))===1,'News becomes public at the exact scheduled Bucharest minute');
 news_check($item['seo_title']===$payload['seo_title'],'Manual news SEO survives subsequent generation');
 $stale=false;try{cms_writer_save($db,$payload,$directory,'stiri');}catch(UnexpectedValueException $e){$stale=true;}news_check($stale,'Concurrent edits cannot overwrite a newer news revision');
 $posts=$visible($at);$post=$posts[$slug];
 news_check($post['search']['url']===$url&&$post['knowledge']['url']===$url&&str_contains($post['rss'],$url)&&str_contains($post['llms'],$url),'Search, AI, RSS and discovery point to the news URL');
 $xml=cms_news_sitemap(true,$posts,$at);$doc=simplexml_load_string($xml);$doc->registerXPathNamespace('n','http://www.google.com/schemas/sitemap-news/0.9');
 news_check(count($doc->xpath('//n:news'))===1&&str_contains($xml,'2031-02-20T14:35:00+02:00'),'News sitemap contains valid publication dates and namespace');
 news_check(!str_contains(cms_news_sitemap(true,$posts,$at+172801),$url)&&str_contains(cms_news_sitemap(false,$posts,$at+172801),$url),'News ages out after 48 hours but stays in the archive sitemap');
 $many=array_fill(0,1005,$post);news_check(substr_count(cms_news_sitemap(true,$many,$at),'<news:news>')===1000,'News sitemap respects the 1000 item limit');
 $base='{"documents":[{"url":"'.$url.'","title":"STALE"}]}';$projection=json_decode(cms_news_discovery('/ai-knowledge-base.json',$base,$posts,$at),true);
 news_check($projection['count']===1&&$projection['documents'][0]['title']===$item['title'],'AI catalog replaces stale news entries exactly once');
 news_check(str_contains(cms_news_discovery('/sitemap-index.xml','<sitemapindex></sitemapindex>',$posts,$at),'sitemap-news.xml'),'News sitemap is discoverable through the sitemap index');
 $payload['revision']=$item['revision'];$payload['state']='published';$payload['indexable']=false;$item=cms_writer_save($db,$payload,$directory,'stiri');$posts=$visible(time());
 news_check(count($posts)===1&&!str_contains(cms_news_sitemap(false,$posts),$url)&&!str_contains(cms_news_discovery('/ai-knowledge-base.json',$base,$posts),$url),'Noindex news remains public but is excluded from discovery maps and AI');
 news_check(str_contains(file_get_contents($directory.'/articles/'.$slug.'.html'),'content="noindex, follow"'),'Noindex is included in the rendered news page');
 $payload['revision']=$item['revision'];$payload['indexable']=true;$payload['ai_visible']=false;$item=cms_writer_save($db,$payload,$directory,'stiri');$posts=$visible(time());
 news_check(str_contains(cms_news_sitemap(false,$posts),$url)&&!str_contains(cms_news_discovery('/llms.txt','',$posts),$url),'AI visibility can be disabled while Google indexing stays enabled');
 $library=cms_article_library($db,cabit_editorial_schedule($directory));$list=cms_articles_list($library,['q'=>'știri despre tehnologie']);$list['section']='news';
 news_check($list['total']===1&&str_contains(cms_articles_url($list),'section=news'),'Semantic news search and pagination remain in their own CMS section');
 $metrics=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);cms_article_stats_schema($metrics);
 foreach(['views','opens','links','phone','whatsapp','shares','copies'] as $event)cms_article_stats_record($metrics,['slug'=>'news--'.$slug,'event'=>$event,'id'=>'news-isolated-event-123456'],'127.0.0.1','Test');
 news_check(array_sum(cms_article_stats_report($metrics,'news--'.$slug,['period'=>'30'])['totals'])===7&&array_sum(cms_article_stats_report($metrics,$slug,['period'=>'30'])['totals'])===0,'All news interactions are measured separately from articles with the same slug');
 cms_article_stats_record($metrics,['slug'=>'news--'.str_repeat('a',180),'event'=>'views','id'=>'news-long-slug-event-123456'],'127.0.0.1','Test');news_check(true,'Maximum length news slugs are measurable');
 $bad=false;try{cms_news_enrich($item,['sources'=>'javascript:alert(1)']);}catch(InvalidArgumentException $e){$bad=true;}news_check($bad,'Unsafe source links are rejected');
 $payload['revision']=$item['revision'];$payload['state']='draft';$item=cms_writer_save($db,$payload,$directory,'stiri');
 news_check($visible(time())===[]&&!str_contains(cms_news_discovery('/ai-knowledge-base.json',$base,[]),$url),'Returning to draft removes stale public discovery');
 cms_writer_delete($db,$slug,$item['revision'],$directory);news_check(cms_article_library($db,cabit_editorial_schedule($directory))===[],'Deleting news removes it from the library');
}finally{
 foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST) as $f)$f->isDir()?rmdir($f->getPathname()):unlink($f->getPathname());rmdir($directory);
}
