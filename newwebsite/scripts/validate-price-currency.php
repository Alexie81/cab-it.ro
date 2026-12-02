<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../cabit-cms/bnr-rates.php';
require __DIR__.'/../cabit-cms/pricing.php';
function currency_check(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$now=(new DateTimeImmutable('2026-12-02 12:00:00',new DateTimeZone('Europe/Bucharest')))->getTimestamp();
$xml='<?xml version="1.0"?><DataSet xmlns="https://www.bnr.ro/xsd"><Header><Publisher>National Bank of Romania</Publisher></Header><Body><OrigCurrency>RON</OrigCurrency><Cube date="2026-12-02"><Rate currency="EUR">5.2500</Rate></Cube></Body></DataSet>';
$dir=sys_get_temp_dir().'/cabit-bnr-test-'.bin2hex(random_bytes(6));$calls=0;
try{
 $fetch=static function()use(&$calls,$xml){$calls++;return $xml;};
 $a=cabit_bnr_rate($dir,$fetch,$now);currency_check($a['rate']===5.25&&$a['date']==='2026-12-02','BNR parsing failed');
 $b=cabit_bnr_rate($dir,$fetch,$now+60);currency_check($calls===1,'Cache requested BNR again');
 $failed=static function(){throw new RuntimeException('Offline fixture');};
 $c=cabit_bnr_rate($dir,$failed,$now+3700);currency_check($c['rate']===5.25&&$c['cached'],'Last known reference not preserved');
 try{cabit_bnr_rate($dir,$failed,$now+11*86400);throw new LogicException('Expired rate accepted');}catch(RuntimeException $e){if($e instanceof LogicException)throw $e;}
 foreach([str_replace('5.2500','0',$xml),str_replace('2026-12-02','2026-12-03',$xml),str_replace('2026-12-02','2026-10-01',$xml),str_replace('National Bank of Romania','Other source',$xml),'<!DOCTYPE x [<!ENTITY file SYSTEM "file:///etc/passwd">]>'.$xml] as $bad){
  try{cabit_bnr_parse($bad,$now);throw new LogicException('Invalid BNR document accepted');}catch(RuntimeException $e){if($e instanceof LogicException)throw $e;}
 }
 $p=cms_price_defaults();$p['website']['currency']='EUR';$p['website']['amount']=1200.5;
 $visible=cms_price_display_tokens('<strong>{{price:website:full}}</strong>',$p);
 currency_check(str_contains($visible,'data-price-amount="1200.5"')&&str_contains($visible,'data-price-currency="EUR"'),'Base values lost');
 foreach(['<title>{{price:website:full}}</title>','<meta content="{{price:website:full}}">','<a title="{{price:website:full}}">Oferta</a>'] as $template)currency_check(!str_contains(cms_price_display_tokens($template,$p),'cabit-money'),'Metadata annotated');
 currency_check(!str_contains(cms_price_display_tokens('<p>{{price:social:full}}</p>',$p),'cabit-money'),'Quotation treated as amount');
 $p['website']['label']='Pachet "Start" & extins';currency_check(str_contains(cms_price_display_tokens('<p>{{price:website:full}}</p>',$p),'&quot;Start&quot; &amp; extins'),'Attributes not escaped');
 echo "PASS: BNR source/date validation, cache, outage fallback, expired-rate rejection, EUR bases, metadata isolation and quotation mode.\n";
}finally{
 if(is_dir($dir)){foreach(glob($dir.'/*') as $file)unlink($file);rmdir($dir);}
}
