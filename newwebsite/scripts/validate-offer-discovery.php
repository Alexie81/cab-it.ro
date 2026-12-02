<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/offers-discovery.php';
$checks=0;
function discovery_check(bool $ok,string $label):void{global $checks;$checks++;if(!$ok)throw new RuntimeException($label);}
$now=cabit_offer_time('2026-12-03T08:00');
$offer=array_replace(cabit_offer_defaults(),['id'=>'fixture','enabled'=>true,'bar_enabled'=>true,'bar_pages'=>['*'],'theme'=>'national-day','starts_at'=>'2026-12-02T21:47','ends_at'=>'2026-12-20T23:59','title'=>'Test campanie','description'=>'Rezervare acum, implementare în ianuarie 2027.']);
$draft=$offer;$draft['enabled']=false;
$base=cms_price_defaults();$prices=cabit_offer_catalog($base,[$offer]);
$kb='{"documents":[{"id":"service","title":"Serviciu existent"},{"id":"offers/stale","source_type":"cab_it_offer","title":"OLD"}]}';
$data=json_decode(cabit_offer_discovery('/ai-knowledge-base.json',$kb,[$offer],$now),true);
discovery_check($data['count']===2&&$data['documents'][1]['offer']['cap_ron']===500,'KB includes exact active cap without stale copies');
foreach(['enabled'=>false,'starts_at'=>'2027-01-01T00:00','ends_at'=>'2026-12-03T07:59','archived'=>true] as $key=>$value){$hidden=array_replace($offer,[$key=>$value]);$project=json_decode(cabit_offer_discovery('/ai-knowledge-base.json',$kb,[$hidden],$now),true);discovery_check($project['count']===1,'Draft/future/expired/archive not discoverable: '.$key);}
$llms=cabit_offer_discovery('/llms.txt',"# CAB-IT\n",[$offer],$now);$llms=cabit_offer_discovery('/llms.txt',$llms,[$offer],$now);
discovery_check(substr_count($llms,'## Oferta comercială activă')===1&&str_contains($llms,'500 lei'),'Idempotent readable AI discovery');
discovery_check(!str_contains(cabit_offer_discovery('/llms.txt',$llms,[],$now),'Test campanie'),'Disable removes old discovery immediately');
$schema=cabit_offer_structured_data('/servicii/creare-site-web/',[$offer],$prices,$now);
discovery_check(count($schema['@graph'])===1&&$schema['@graph'][0]['priceSpecification']['minPrice']===899.1,'Website structured price matches 899.10');
discovery_check($schema['@graph'][0]['priceSpecification']['valueAddedTaxIncluded']===false,'Tax policy preserved');
discovery_check($schema['@graph'][0]['validThrough']==='2026-12-20T23:59:00+02:00','End date includes Bucharest offset');
$all=cabit_offer_structured_data('/preturi/',[$offer],$prices,$now);
discovery_check(count($all['@graph'])===13,'13 services discoverable on prices');
discovery_check(!isset($all['@graph'][7]['priceSpecification']),'Quote-only service has no fabricated numeric price');
discovery_check(cabit_offer_structured_data('/servicii/creare-site-web/',[$offer],$prices,cabit_offer_time($offer['ends_at']))===[],'Schema disappears at exact expiry');
$open=$offer;$open['ends_at']='';$openSchema=cabit_offer_structured_data('/preturi/',[$open],$prices,$now);
discovery_check(!isset($openSchema['@graph'][0]['validThrough']),'Open-ended offer has no invented expiry');
$reply=['intent'=>'website_price','text'=>'Preț {{price:website:full}}','context'=>[]];
$answer=cabit_offer_assistant_reply($reply,'Aveți o reducere de Ziua Națională?',[$offer],$now);
discovery_check($answer['intent']==='active_offer'&&str_contains($answer['text'],'500 lei')&&str_contains($answer['text'],'ianuarie 2027'),'Assistant answers with live campaign facts');
$expired=cabit_offer_assistant_reply($reply,'Aveți oferte?',[$draft],$now);
discovery_check(str_contains($expired['text'],'nu există o ofertă promoțională activă')&&!str_contains($expired['text'],'10%'),'Assistant cannot offer stale discount');
discovery_check(cabit_offer_assistant_reply($reply,'Cât costă un website?',[$offer],$now)['context']['active_offer']['offer']['percent']===10,'Pricing replies include campaign');
discovery_check(cabit_offer_assistant_reply(['intent'=>'contact','text'=>'Contact'],'Unde este sediul?',[$offer],$now)['text']==='Contact','Unrelated answers remain unchanged');
foreach(cabit_offer_manifest() as $file=>$blocks){foreach($blocks as $block){$html=cms_price_render_block($block,$prices);discovery_check(!str_contains($html,'data-offer-note='),'Every note extracted in '.$file);}}
echo "PASS: $checks live offer discovery, schema, assistant and template checks.\n";
