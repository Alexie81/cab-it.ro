<?php
declare(strict_types=1);
require_once __DIR__.'/offers.php';
require_once __DIR__.'/pricing-runtime.php';
require_once __DIR__.'/config.php';

const CABIT_OFFERS_ASSET_VERSION = '20261231-ny1';

function cabit_offer_phone():string {return defined('CABIT_CONTACT_PHONE')?CABIT_CONTACT_PHONE:'+40771532949';}
function cabit_offer_public_rows(?int $now=null):array
{
    $now??=time();if(!is_file(CABIT_DATABASE_PATH))return [];
    $db=new PDO('sqlite:'.CABIT_DATABASE_PATH,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$db->exec('PRAGMA query_only=ON');
    if(!$db->query("SELECT 1 FROM sqlite_master WHERE name='site_offers' AND type='table'")->fetchColumn())return [];
    $active=array_values(array_filter(cabit_offer_rows($db),static fn($o)=>cabit_offer_status($o,$now)==='active'));
    // Fail closed on imported/corrupted conflicting schedules at automatic start, too.
    if(count($active)>1){error_log('Conflicting offer intervals: public campaigns suppressed');return [];}
    return $active;
}
function cabit_offer_projection(array $o):array
{
    unset($o['name'],$o['revision'],$o['archived'],$o['enabled']);
    foreach(['description_html','terms_html'] as $key)$o[$key]=!empty($o[$key])?cabit_offer_content_html($o[$key]):'';
    $o['primary_url']=$o['primary_url']?:'tel:'.cabit_offer_phone();
    $o['ends_timestamp']=cabit_offer_time($o['ends_at']);
    $o['eligible']=array_values(array_map(static fn($id)=>cms_price_defaults()[$id]['name'],cabit_offer_services($o)));
    return $o;
}
function cabit_offer_manifest():array {static $m;return $m??=json_decode(file_get_contents(__DIR__.'/pricing-bindings.json'),true,512,JSON_THROW_ON_ERROR)['files'];}
function cabit_offer_page_file(string $path):string
{
    $path=parse_url($path,PHP_URL_PATH)??'/';if($path==='/index.html')return 'index.html';
    return ltrim($path,'/').(str_ends_with($path,'/')?'index.html':'');
}
function cabit_offer_effective_prices(?array $offers=null):array
{
    $offers??=cabit_offer_public_rows();$base=cabit_public_prices();$rate=1.0;$unavailable=[];
    if($offers&&array_filter($base,static fn($p)=>$p['currency']==='EUR'&&$p['mode']!=='quote')){
        require_once __DIR__.'/bnr-rates.php';
        try{$rate=cabit_bnr_rate(CABIT_STORAGE_DIR.'/bnr-rates')['rate'];}catch(Throwable $e){foreach($base as $id=>$p)if($p['currency']==='EUR')$unavailable[]=$id;}
    }
    // Never invent an EUR/RON conversion for a RON cap. Keep unavailable tariffs at base.
    $pricingOffers=$offers;foreach($pricingOffers as &$o){if($unavailable){$o['services']=array_values(array_diff(cabit_offer_services($o),$unavailable));$o['all_services']=false;}}unset($o);
    return ['prices'=>cabit_offer_catalog($base,$pricingOffers,$rate),'unavailable'=>$unavailable];
}
function cabit_offer_payload(string $path,?array $offers=null,?int $now=null):array
{
    $now??=time();$offers??=cabit_offer_public_rows($now);$base=cabit_public_prices();$effective=cabit_offer_effective_prices($offers);$catalog=$effective['prices'];$blocks=cabit_offer_manifest()[cabit_offer_page_file($path)]??[];$fragments=[];$baseFragments=[];
    foreach($blocks as $block){$fragments[$block['id']]=cms_price_render_block($block,$catalog);$baseFragments[$block['id']]=cms_price_render_block($block,$base);}
    $deadlines=array_values(array_filter(array_map(static fn($o)=>cabit_offer_time($o['ends_at']),$offers),static fn($v)=>$v!==null));
    require_once __DIR__.'/offers-discovery.php';
    return ['now'=>$now,'expires'=>$deadlines?min($deadlines):null,'offers'=>array_map('cabit_offer_projection',$offers),'fragments'=>$fragments,'base_fragments'=>$baseFragments,'prices'=>$catalog,'base_prices'=>$base,'conversion_unavailable'=>$effective['unavailable'],'structured_data'=>cabit_offer_structured_data($path,$offers,$catalog,$now)];
}
function cabit_offer_replace_blocks(string $html,array $fragments):string
{
    foreach($fragments as $id=>$fragment){$start='<!--cms-price:'.$id.'-->';$end='<!--/cms-price:'.$id.'-->';$a=strpos($html,$start);$b=$a===false?false:strpos($html,$end,$a);
        if($a!==false&&$b!==false){$a+=strlen($start);$html=substr_replace($html,$fragment,$a,$b-$a);}}
    return $html;
}
function cabit_offer_render_page(string $html,string $path):string
{
    $html=preg_replace('~(/assets/js/(?:price-currency|shop-package-picker)\.js)(?:\?[^"\']*)?~','$1?v=20261202-offers1',$html);
    try{$payload=cabit_offer_payload($path);$html=cabit_offer_replace_blocks($html,$payload['fragments']);
        $json=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_THROW_ON_ERROR);
        $schema=$payload['structured_data']?'<script type="application/ld+json" id="cabit-offers-schema">'.json_encode($payload['structured_data'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_THROW_ON_ERROR).'</script>':'';
        $html=str_replace('</head>','<link rel="stylesheet" href="/assets/css/offers.css?v='.CABIT_OFFERS_ASSET_VERSION.'"><script type="application/json" id="cabit-offers-state">'.$json.'</script>'.$schema.'</head>',$html);
    }catch(Throwable $e){error_log('Offer rendering unavailable: '.$e->getMessage());}
    return $html;
}
