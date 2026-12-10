<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'&&!defined('CABIT_CHRISTMAS_NEWS_AUTHORIZED')){http_response_code(404);exit;}
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/news.php';
require_once __DIR__.'/../cabit-cms/content-pins.php';
require_once __DIR__.'/../cabit-cms/offers-public.php';

function cabit_christmas_news_2026(bool $apply=false):array {
 $root=dirname(__DIR__);$input=json_decode(file_get_contents($root.'/cabit-cms/data/christmas-offer-news-2026.json'),true,64,JSON_THROW_ON_ERROR);
 $assert=static function(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);};
 $now=time();$zone=new DateTimeZone('Europe/Bucharest');$today=(new DateTimeImmutable('@'.$now))->setTimezone($zone);
 $assert($today->format('Y-m-d')<'2026-12-29','Campaign publication window has ended.');
 $poster='/uploads/offers/christmas-2026-poster-v1.webp';
 foreach([$input['cover_image'],$poster] as $path)$assert(is_file($root.$path),'Missing media: '.$path);
 $size=getimagesize($root.$input['cover_image']);$assert($size[0]>=1200,'News cover must be at least 1200 px.');
 $normal=cms_writer_normalize($input);$assert(mb_strlen(cms_writer_plain($normal['content']))>7000,'Expected complete commercial announcement.');
 $temporary=null;
 if($apply){
  $db=cms_news_db();$directory=CABIT_NEWS_DIR;
  $main=new PDO('sqlite:'.CABIT_DATABASE_PATH,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  $offers=cabit_offer_rows($main);$active=array_values(array_filter($offers,static fn($o)=>cabit_offer_status($o)==='active'));
  $assert(count($active)===1,'Expected one active campaign.');$offer=$active[0];
  $assert($offer['id']==='christmas-draft'&&(float)$offer['percent']===10.0&&(float)$offer['cap_ron']===500.0&&$offer['all_services']&&(int)$offer['subscription_periods']===1,'Campaign conditions changed; review announcement.');
  $offerInput=array_replace($offer,['image'=>$poster,'image_alt'=>'Afișul ofertei de Crăciun CAB-IT: −10%, maximum 500 lei reducere pe proiect, avans acum și implementare în ianuarie 2027.']);
  cabit_offer_validate($offerInput);
  $modeBefore=$main->query('SELECT * FROM site_display_modes ORDER BY id')->fetchAll();
 }else{
  $temporary=sys_get_temp_dir().'/cabit-christmas-'.bin2hex(random_bytes(6));mkdir($temporary);mkdir($temporary.'/articles');file_put_contents($temporary.'/schedule.json','[]');$directory=$temporary;
  $db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  $db->exec('CREATE TABLE articles(id INTEGER PRIMARY KEY,slug TEXT,title TEXT,seo_title TEXT,excerpt TEXT,meta_description TEXT,cover_image TEXT,date_published TEXT,seo_metadata TEXT)');
  $main=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 }
 try{
  cms_pins_schema($main);$pinBefore=cms_pin_read($main,'news');$articlePinBefore=cms_pin_read($main,'articles');
  $before=cabit_editorial_schedule($directory);$indexed=array_column($before,null,'slug');$existing=$indexed[$input['slug']]??null;
  if($existing)$assert(($existing['record']['content']??'')===$normal['content']&&($existing['record']['cover_image']??'')===$input['cover_image'],'Refuse to replace an existing differing story.');
  else $assert(cms_writer_slug_available($db,$input['slug'],'',$directory,'stiri'),'News address unavailable.');
  if($apply){
   $history=$directory.'/.cms-history';if(!is_dir($history))mkdir($history,0700,true);
   $backup=$history.'/christmas-release-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json';
   file_put_contents($backup,json_encode(['news'=>$before,'news_pin'=>$pinBefore,'article_pin'=>$articlePinBefore,'offer'=>$offer,'display_modes'=>$modeBefore],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),LOCK_EX);
  }
  cms_writer_categories($db);$db->prepare('INSERT OR IGNORE INTO article_categories(name,updated_at,default_image) VALUES(?,?,?)')->execute([$input['category'],date('c'),'']);
  if(!$existing)cms_writer_save($db,$input,$directory,'stiri');
  $after=cabit_editorial_schedule($directory);$by=array_column($after,null,'slug');$post=$by[$input['slug']];
  foreach($before as $old)$assert(($by[$old['slug']]??null)===$old,'Existing story modified: '.$old['slug']);
  $now=time();
  $assert(cabit_editorial_visible($post,$now),'News should be public immediately.');
  $pin=cms_pin_save($main,['kind'=>'news','slug'=>$input['slug'],'action'=>'schedule','revision'=>$pinBefore['revision'],'start'=>$today->format('Y-m-d\TH:i'),'end'=>'2026-12-29T00:00','yearly'=>false],[['slug'=>$input['slug'],'title'=>$input['title'],'status'=>'published','timestamp'=>$post['publish_at']]],$now);
  $end=cms_modes_datetime('2026-12-29T00:00');
  $assert($pin['active']&&cms_pin_status($pin,$end-1)['active']&&!cms_pin_status($pin,$end)['active'],'Pin must include December 28 and stop at midnight.');
  $assert(cms_pin_read($main,'articles')===$articlePinBefore,'Article pin changed.');
  if($apply){
   $saved=($offer['image']===$offerInput['image']&&$offer['image_alt']===$offerInput['image_alt'])?$offer:cabit_offer_save($main,$offerInput);
   foreach($offer as $key=>$value)if(!in_array($key,['image','image_alt','revision'],true))$assert(json_encode($saved[$key])===json_encode($value),'Non-media campaign field changed: '.$key);
   $assert($main->query('SELECT * FROM site_display_modes ORDER BY id')->fetchAll()===$modeBefore,'Site theme changed.');
  }
  $url='https://cab-it.ro/stiri/'.$input['slug'].'/';$posts=cms_news_posts($now,$directory);
  $assert(isset($posts[$input['slug']]),'Missing public news entry.');
  $assert(str_contains(cms_news_sitemap(false,$posts,$now),$url)&&str_contains(cms_news_sitemap(true,$posts,$now),$url),'News sitemap missing.');
  $assert(in_array($url,array_column(cms_news_assistant_rows([],$after,$now),'url'),true),'Assistant source missing.');
  $page=file_get_contents($directory.'/articles/'.$input['slug'].'.html');
  $doc=new DOMDocument();libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="utf-8" ?>'.$page,LIBXML_NONET);libxml_clear_errors();$xp=new DOMXPath($doc);
  $assert($xp->query('//link[@rel="canonical"]')->item(0)?->getAttribute('href')===$url,'Wrong canonical.');
  $schemaFound=false;foreach($xp->query('//script[@type="application/ld+json"]') as $node){$schema=json_decode($node->textContent,true,512,JSON_THROW_ON_ERROR);foreach($schema['@graph']??[$schema] as $s)if(($s['@type']??'')==='NewsArticle')$schemaFound=true;}
  $assert($schemaFound&&str_contains($page,$poster)&&str_contains($page,$input['cover_image']),'News schema or images missing.');
  if(!$apply)file_put_contents($root.'/.codex-tmp/christmas-news-dec10/preview.html',$page);
  return ['ok'=>true,'mode'=>$apply?'live-import':'isolated-validation','url'=>$url,'slug'=>$input['slug'],'news_before'=>count($before),'news_after'=>count($after),'old_stories_preserved'=>true,'pin_until_exclusive'=>'2026-12-29T00:00:00+02:00','pin'=>$pin,'offer_theme_preserved'=>$apply?$saved['theme']:null,'offer_image'=>$poster,'words'=>preg_match_all('/\b[\p{L}\p{N}-]+\b/u',cms_writer_plain($normal['content']))];
 }finally{
  if($temporary){$real=realpath($temporary);$base=realpath(sys_get_temp_dir());if(!$real||!$base||!str_starts_with(strtolower($real),strtolower($base.DIRECTORY_SEPARATOR))||!str_starts_with(basename($real),'cabit-christmas-'))throw new RuntimeException('Unsafe temporary directory.');foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($real,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST) as $f)$f->isDir()?rmdir($f->getPathname()):unlink($f->getPathname());rmdir($real);}
 }
}
if(PHP_SAPI==='cli'){
 $report=cabit_christmas_news_2026(in_array('--apply',$argv,true));
 file_put_contents(dirname(__DIR__).'/.codex-tmp/christmas-news-dec10/validation.json',json_encode($report,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
 echo json_encode($report,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n";
}
