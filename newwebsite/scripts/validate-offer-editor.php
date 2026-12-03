<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/offers-public.php';
$count=0;
function offer_editor_check(bool $test,string $name):void{global $count;$count++;if(!$test)throw new RuntimeException($name);}
$base=cabit_offer_defaults();$base['description']='Existing plain text';
$plain=cabit_offer_validate($base);
offer_editor_check($plain['description']==='Existing plain text'&&$plain['description_html']==='','Existing plain campaigns remain compatible');
$input=$base;$input['description_html']='<h2>Un început bun</h2><p>Cu <strong>10%</strong> reducere și <a href="/preturi/">prețuri clare</a>.</p><img src="/uploads/offers/national-day-2026-poster-portrait.webp" alt="Afiș" data-size="55" style="width:55%;height:auto"><table><tbody><tr><th>Serviciu</th><th>Preț</th></tr><tr><td>Website</td><td>899,10 lei</td></tr></tbody></table>';
$input['terms_html']='<p><em>Maximum 500 lei pe proiect.</em></p>';
$safe=cabit_offer_validate($input);
offer_editor_check(str_contains($safe['description_html'],'<strong>10%</strong>'),'Formatting retained');
offer_editor_check(str_contains($safe['description_html'],'data-size="55"')&&str_contains($safe['description_html'],'width:55%'),'Image width retained');
offer_editor_check(str_contains($safe['description_html'],'<table>')&&str_contains($safe['description_html'],'/preturi/'),'Table and link retained');
offer_editor_check(!str_contains($safe['description'],'<')&&str_contains($safe['description'],'Website'),'Plain discovery text derived from editor');
offer_editor_check($safe['terms']==='Maximum 500 lei pe proiect.','Conditions derived from editor');
$malicious=$base;$malicious['description_html']='<p onclick="alert(1)">Test <a href="javascript:alert(1)">link</a></p><img src="x" onerror="alert(1)" style="position:fixed;inset:0;width:50%"><iframe src="https://evil.test"></iframe><svg onload="alert(1)"></svg><script>alert(1)</script>';
$clean=cabit_offer_validate($malicious)['description_html'];
foreach(['onclick','onerror','javascript:','<iframe','<svg','<script','position:','inset:'] as $unsafe)offer_editor_check(!str_contains($clean,$unsafe),'Unsafe markup removed: '.$unsafe);
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);cabit_offer_schema($db,false);
$saved=cabit_offer_save($db,$input);$loaded=cabit_offer_rows($db)[0];
offer_editor_check($loaded['description_html']===$safe['description_html']&&$loaded['terms_html']===$safe['terms_html'],'Rich content saved and reloaded');
$saved['enabled']=true;$saved['description']='';$saved['starts_at']='';$active=cabit_offer_save($db,$saved);
offer_editor_check(cabit_offer_status($active)==='active'&&$active['description']!=='','Activation validates actual rich content');
offer_editor_check(cabit_offer_projection($active)['description_html']===$safe['description_html'],'Preview/public projection retains safe rich content');
$bad=$base;$bad['description_html']=str_repeat('x',40001);$rejected=false;try{cabit_offer_validate($bad);}catch(InvalidArgumentException $e){$rejected=true;}offer_editor_check($rejected,'Oversized rich payload rejected');
$bad=$base;$bad['description_html']='<p>'.str_repeat('x',6001).'</p>';$rejected=false;try{cabit_offer_validate($bad);}catch(InvalidArgumentException $e){$rejected=true;}offer_editor_check($rejected,'Actual text length enforced');
echo "PASS: $count offer editor checks.\n";
