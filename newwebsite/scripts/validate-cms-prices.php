<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../cabit-cms/pricing.php';
function verify_price(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$root=sys_get_temp_dir().'/cabit-prices-test-'.bin2hex(random_bytes(6));mkdir($root);mkdir($root.'/storage');
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$manifest=json_decode(file_get_contents(__DIR__.'/../cabit-cms/pricing-bindings.json'),true,512,JSON_THROW_ON_ERROR);
try{
 foreach($manifest['files'] as $path=>$blocks){$dir=dirname($root.'/'.$path);if(!is_dir($dir))mkdir($dir,0777,true);copy(__DIR__.'/../'.$path,$root.'/'.$path);}
 mkdir($root.'/ai/data',0777,true);copy(__DIR__.'/../ai/data/CAB_IT_commercial_core.json',$root.'/ai/data/CAB_IT_commercial_core.json');
 $input=['id'=>'website','revision'=>1,'mode'=>'fixed','label'=>'fix','amount'=>'1234,50','currency'=>'EUR','period'=>'/ proiect','tax'=>'included'];
 $saved=cms_price_save($db,$input,$root);verify_price($saved['item']['revision']===2,'Revision not advanced');
 foreach(['index.html','preturi/index.html','servicii/index.html','servicii/creare-site-web/index.html'] as $path){$html=file_get_contents($root.'/'.$path);verify_price(str_contains($html,'1.234,50')&&!str_contains($html,'999 lei'),'Price not updated: '.$path);verify_price(gzdecode(file_get_contents($root.'/'.$path.'.gz'))===$html,'Gzip not synchronized');}
 try{cms_price_save($db,$input,$root);throw new RuntimeException('Stale save accepted');}catch(UnexpectedValueException $e){}
 $input['id']='shop';$input['amount']='999';$input['currency']='RON';$input['period']='';cms_price_save($db,$input,$root);
 $input['id']='website';$input['revision']=2;$input['amount']='2222';cms_price_save($db,$input,$root);
 verify_price(str_contains(file_get_contents($root.'/servicii/creare-magazin-online/index.html'),'999 lei'),'Equal amounts changed the wrong service');
 $input['id']='seo_once';$input['revision']=1;$input['mode']='quote';$input['label']='Discutăm oferta';$input['amount']='';cms_price_save($db,$input,$root);
 $html=file_get_contents($root.'/servicii/seo/index.html');verify_price(str_contains($html,'Discutăm oferta')&&!str_contains($html,'850'),'Quote keeps old numeric offer');
 preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s',$html,$matches);foreach($matches[1] as $json){$data=json_decode($json,true,512,JSON_THROW_ON_ERROR);foreach($data['@graph']??[] as $node)if(($node['@type']??'')==='Service')verify_price(!isset($node['hasOfferCatalog']['itemListElement'][0]['priceSpecification']),'Quote schema retained amount');}
 $input['id']='ai_visibility';$input['label']='Ofertă AI & integrare';cms_price_save($db,$input,$root);verify_price(str_contains(file_get_contents($root.'/servicii/seo/index.html'),'Ofertă AI &amp; integrare'),'AI package binding missing');
 $input['id']='social';$input['mode']='custom';$input['label']='Pachet „Start”';$input['amount']='1800';cms_price_save($db,$input,$root);verify_price(str_contains(file_get_contents($root.'/servicii/social-media/index.html'),'1.800'),'Quote to numeric not working');
 // Larger shop packages must update both visible selectors and their structured offers.
 foreach(['shop500'=>'2600','shoplarge'=>'3600'] as $tier=>$amount){
  $tierInput=['id'=>$tier,'revision'=>1,'mode'=>'from','label'=>'de la','amount'=>$amount,'currency'=>'RON','period'=>'','tax'=>'without'];cms_price_save($db,$tierInput,$root);
  foreach(['preturi/index.html','servicii/creare-magazin-online/index.html'] as $path){
   $html=file_get_contents($root.'/'.$path);$dom=new DOMDocument();$previous=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.$html);libxml_clear_errors();libxml_use_internal_errors($previous);$xp=new DOMXPath($dom);
   verify_price($xp->evaluate('string(//*[@data-shop-tier="'.$tier.'"]//strong)')===cms_price_number($amount),'Shop selector not synchronized: '.$tier.' in '.$path);
   verify_price($xp->evaluate('string(//*[@data-shop-tier="shop"]//strong)')==='999','Larger shop package changed the starter price');
   verify_price(str_contains($html,'"minPrice":'.$amount),'Shop structured offer not synchronized');
   verify_price(gzdecode(file_get_contents($root.'/'.$path.'.gz'))===$html,'Shop selector gzip differs');
  }
 }
 $tierInput['revision']=2;$tierInput['mode']='quote';$tierInput['label']='Catalog complex · cere ofertă';$tierInput['amount']='';cms_price_save($db,$tierInput,$root);
 $html=file_get_contents($root.'/servicii/creare-magazin-online/index.html');verify_price(str_contains($html,'Catalog complex · cere ofertă')&&!str_contains($html,'"minPrice":3600'),'Shop quotation mode retained its numeric price');
 $before=file_get_contents($root.'/index.html');file_put_contents($root.'/servicii/seo-local/index.html','Broken binding');$input['id']='website';$input['revision']=3;$input['amount']='8888';
 try{cms_price_save($db,$input,$root);throw new LogicException('Broken binding accepted');}catch(RuntimeException $e){if($e instanceof LogicException)throw $e;}
 verify_price(file_get_contents($root.'/index.html')===$before&&cms_price_catalog($db)['website']['revision']===3,'Failed save partially published');
 foreach(['-5','1e4','100000000','1.234.50'] as $bad){$input['amount']=$bad;try{cms_price_validate($input);throw new LogicException('Bad amount accepted');}catch(InvalidArgumentException $e){}}
 $input['amount']='15';$input['label']='<img src=x>';$input['mode']='custom';try{cms_price_validate($input);throw new LogicException('HTML label accepted');}catch(InvalidArgumentException $e){}
 foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS)) as $p)verify_price(!str_contains($p->getFilename(),'.price-'),'Temporary staged file leaked');
 echo "PASS: price validation, public HTML, three shop tiers, gzip, schema, quotes, custom labels, equal amounts, revisions and rollback.\n";
}finally{
 $resolved=realpath($root);if(!$resolved||!str_starts_with(str_replace('\\','/',$resolved),str_replace('\\','/',realpath(sys_get_temp_dir())).'/cabit-prices-test-'))throw new RuntimeException('Unsafe fixture cleanup');
 foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resolved,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST) as $p){if($p->isDir())rmdir($p->getPathname());else unlink($p->getPathname());}rmdir($resolved);
}
