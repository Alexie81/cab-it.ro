<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/offers-public.php';
$checks=0;
function offer_check(bool $ok,string $label):void {global $checks;$checks++;if(!$ok)throw new RuntimeException('FAIL: '.$label);}
function offer_reject(callable $run,string $label):void {try{$run();}catch(InvalidArgumentException|UnexpectedValueException $e){offer_check(true,$label);return;}throw new RuntimeException('FAIL: '.$label);}
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);cabit_offer_schema($db);cabit_offer_schema($db);
$seed=cabit_offer_rows($db);offer_check(count($seed)===1&&!$seed[0]['enabled']&&$seed[0]['percent']===10&&$seed[0]['cap_ron']===500,'seed once and private');
$draft=cabit_offer_defaults();$draft['name']='Test';$draft=cabit_offer_save($db,$draft);offer_check($draft['revision']===1,'create');
$copy=$draft;$copy['title']='Updated';$copy=cabit_offer_save($db,$copy);offer_check($copy['revision']===2&&$copy['title']==='Updated','edit');offer_reject(fn()=>cabit_offer_save($db,$draft),'stale edit');offer_reject(fn()=>cabit_offer_delete($db,$copy['id'],1),'stale delete');cabit_offer_delete($db,$copy['id'],2);offer_check(count(cabit_offer_rows($db))===1,'delete');
$a=array_replace(cabit_offer_defaults(),['name'=>'Campanie A','enabled'=>true,'starts_at'=>'2030-12-01T10:00','ends_at'=>'2030-12-10T10:00','all_services'=>false,'services'=>['website']]);$a=cabit_offer_save($db,$a);
$b=array_replace(cabit_offer_defaults(),['name'=>'Campanie B','enabled'=>true,'starts_at'=>'2030-12-09T10:00','ends_at'=>'2030-12-12T10:00','all_services'=>false,'services'=>['ads'],'banner_enabled'=>false,'bar_enabled'=>false,'footer_enabled'=>false]);
offer_reject(fn()=>cabit_offer_save($db,$b),'GLOBAL conflict even different services and all placements off');
$b['starts_at']=$a['ends_at'];$b=cabit_offer_save($db,$b);offer_check($b['revision']===1,'adjacent allowed');
$over=$b;$over['starts_at']='2030-12-09T10:00';offer_reject(fn()=>cabit_offer_save($db,$over),'edit time conflict');
$time=cabit_offer_time('2030-12-01T10:00');offer_check(cabit_offer_status($a,$time-1)==='scheduled','before start');offer_check(cabit_offer_status($a,$time)==='active','exact start');offer_check(cabit_offer_status($a,cabit_offer_time($a['ends_at']))==='expired','exact end exclusive');
$a['enabled']=false;$a=cabit_offer_save($db,$a);offer_check(cabit_offer_status($a,$time)==='draft','disabled');$a['archived']=true;$a=cabit_offer_save($db,$a);offer_check(cabit_offer_status($a)==='archived','archive');
foreach(['','standard','national-day','christmas','new-year'] as $theme){$o=cabit_offer_defaults();$o['theme']=$theme;offer_check(cabit_offer_validate($o)['theme']===$theme,'theme stored independently: '.$theme);}
$o=cabit_offer_defaults();$catalog=cms_price_defaults();$q=cabit_offer_quote([['id'=>'website']],$catalog,$o);offer_check($q['total']===899.10&&$q['discount']===99.9,'999 → 899.10');
$cat=$catalog;$cat['website']['amount']=6000;offer_check(cabit_offer_quote([['id'=>'website']],$cat,$o)['total']===5500.0,'6000 cap500');
$cat['shop']['amount']=6000;$q=cabit_offer_quote([['id'=>'website'],['id'=>'shop']],$cat,$o);offer_check($q['discount']===500.0&&$q['total']===11500.0,'ONE project cap across lines');
$o['all_services']=false;$o['services']=['website'];$effective=cabit_offer_catalog($catalog,[$o]);offer_check($effective['website']['amount']===899.1&&$effective['shop']['amount']===1799,'selection');offer_check($effective['social']['mode']==='quote'&&$effective['social']['amount']===null,'quote only unchanged');
$o['all_services']=true;$o['subscription_periods']=2;$q=cabit_offer_quote([['id'=>'seo_monthly','periods'=>12]],$catalog,$o);offer_check($q['discount']===279.8,'subscription only first two periods');
$o['subscription_periods']=12;$q=cabit_offer_quote([['id'=>'seo_monthly','periods'=>12]],$catalog,$o);offer_check($q['discount']===500.0,'subscription cap once');
$cat=$catalog;$cat['website']['amount']=1200;$cat['website']['currency']='EUR';$q=cabit_offer_quote([['id'=>'website']],$cat,$o,5);offer_check($q['total']===5500.0,'EUR to RON cap');
$effective=cabit_offer_catalog($cat,[$o],5);offer_check($effective['website']['amount']===1100.0,'EUR visible quote');
$o['ends_at']='2030-12-31T23:59';$o['id']='test';$effective=cabit_offer_catalog($catalog,[$o]);
$html=cms_price_display_tokens('<p>{{price:website:full}}</p>',$effective);offer_check(str_contains($html,'<del')&&str_contains($html,'<ins')&&str_contains($html,'899,10')&&str_contains($html,'de la'),'old/new with label');
$schema=cms_price_schema_values(['@type'=>'Offer','_cmsPrice'=>'website'],$effective);offer_check($schema['priceSpecification']['minPrice']===899.1&&isset($schema['priceSpecification']['validThrough']),'schema matches visible');
offer_check($catalog['website']['amount']===999,'base never overwritten');
// A single FAQ answer can contain several discounted tiers, all with the same project cap.
$shopAnswer = '<p>{{price:shop:full}} <strong>{{price:shop500:full}}</strong> {{price:shoplarge:full}}</p>';
$renderAnswer = static fn(string $template) => cms_price_render_block(['kind'=>'html', 'template'=>$template], $effective);
$tiers = $renderAnswer($shopAnswer);
offer_check(substr_count($tiers, '<del ') === 3 && substr_count($tiers, '<ins>') === 3, 'all three shop prices displayed');
offer_check(substr_count($tiers, 'class="cabit-offer-note"') === 1 && !str_contains($tiers, 'data-offer-note='), 'one cap note per answer');
offer_check(substr_count($renderAnswer('<div>'.$shopAnswer.$shopAnswer.'</div>'), 'class="cabit-offer-note"') === 2, 'separate notes for separate paragraphs');
$mixed = $renderAnswer('<p>{{price:shop:full}} {{price:shop500:full}} {{price:seo_monthly:full}}</p>');
offer_check(substr_count($mixed, 'class="cabit-offer-note"') === 2 && str_contains($mixed, 'Tarif lunar'), 'distinct subscription terms stay visible');
offer_check(!str_contains(cms_price_render_block(['kind'=>'html','template'=>$shopAnswer], $catalog), 'cabit-offer-note'), 'no cap notes outside campaign');
foreach(['javascript:alert(1)','//evil.test','data:text/html,test',"/x\n",'/\\evil.test'] as $bad)offer_check(!cabit_offer_url($bad),'reject unsafe CTA');
foreach(['tel:+40771532949','/contact/','https://cab-it.ro/contact/'] as $url)offer_check(cabit_offer_url($url),'allow safe CTA');
offer_check(!cabit_offer_url('/uploads/../config.png',true),'media traversal');offer_check(!cabit_offer_url('https://outside.test/a.png',true),'media must existing local');
$bad=cabit_offer_defaults();$bad['enabled']=true;offer_check(cabit_offer_validate($bad)['starts_at']!==''&&cabit_offer_validate($bad)['ends_at']==='','immediate activation without expiry');
$bad['starts_at']='2030-12-10T10:00';$bad['ends_at']='2030-12-01T10:00';offer_reject(fn()=>cabit_offer_validate($bad),'reversed period');offer_reject(fn()=>cabit_offer_time('2030-02-31T10:00'),'invalid calendar date');offer_reject(fn()=>cabit_offer_time('2027-03-28T03:30'),'nonexistent DST hour');
$bad=cabit_offer_defaults();$bad['primary_url']='javascript:alert(1)';offer_reject(fn()=>cabit_offer_validate($bad),'unsafe link validation');$bad=cabit_offer_defaults();$bad['banner_pages']=['/admin?foo'];offer_reject(fn()=>cabit_offer_validate($bad),'invalid route');
foreach([[false,false,false],[true,false,false],[false,true,false],[false,false,true],[true,true,true]] as [$main,$bar,$footer]){$o=cabit_offer_defaults();$o['banner_enabled']=$main;$o['bar_enabled']=$bar;$o['footer_enabled']=$footer;$valid=cabit_offer_validate($o);offer_check(cabit_offer_quote([['id'=>'website']],$catalog,$valid)['total']===899.1,'placement independent from price');}
$o=array_replace(cabit_offer_defaults(),['id'=>'test','ends_at'=>'2030-12-31T23:59']);$public=cabit_offer_projection($o);offer_check(!isset($public['name'],$public['revision'],$public['enabled'])&&$public['primary_url']==='tel:'.cabit_offer_phone(),'public projection and configured phone');
foreach(cabit_offer_manifest() as $file=>$blocks){$source=file_get_contents(dirname(__DIR__).'/'.$file);$fragments=[];foreach($blocks as $block){$fragments[$block['id']]=cms_price_render_block($block,$effective);offer_check(substr_count($source,'<!--cms-price:'.$block['id'].'-->')===1,'source marker '.$file.':'.$block['id']);}$rendered=cabit_offer_replace_blocks($source,$fragments);offer_check(!str_contains($rendered,'{{price:'),'resolved all templates '.$file);}
echo "PASS: $checks checks — CRUD, global conflicts, dates, themes, placements, project cap, subscriptions, EUR, security and 12 page bindings.\n";
// Open-ended activation blocks later campaigns until explicitly stopped.
$openDb=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);cabit_offer_schema($openDb,false);
$open=cabit_offer_save($openDb,array_replace(cabit_offer_defaults(),['enabled'=>true]));
offer_check($open['starts_at']!==''&&$open['ends_at']===''&&cabit_offer_status($open)==='active','open ended immediate');
$future=array_replace(cabit_offer_defaults(),['enabled'=>true,'starts_at'=>'2031-01-01T10:00','ends_at'=>'2031-01-10T10:00']);
offer_reject(fn()=>cabit_offer_save($openDb,$future),'infinite end conflicts future schedule');
$open=cabit_offer_disable($openDb,$open['id'],$open['revision']);offer_check(!$open['enabled'],'stop open-ended');$future=cabit_offer_save($openDb,$future);offer_check(cabit_offer_status($future)==='scheduled','schedule after explicit stop');
offer_reject(fn()=>cabit_offer_save($openDb,array_replace(cabit_offer_defaults(),['enabled'=>true,'ends_at'=>'2020-01-01T10:00'])),'past end cannot activate');
echo "PASS: $checks total, including open-ended offers and server-confirmed deactivation.\n";
