<?php
declare(strict_types=1);
require_once __DIR__.'/offers-public.php';

/** Live projection only: no campaign copies in generated files or assistant datasets. */
function cabit_offer_discovery_records(?array $offers=null,?int $now=null):array
{
    $now??=time();$offers??=cabit_offer_public_rows($now);$records=[];
    foreach($offers as $o){
        if(cabit_offer_status($o,$now)!=='active')continue;
        $public=cabit_offer_projection($o);
        $summary='Ofertă activă: '.$o['title'].' Reducere '.cms_price_number($o['percent']).'%. '.($o['cap_ron']!==null?'Maximum '.cms_price_number($o['cap_ron']).' lei reducere, o singură dată pe proiect. ':'');
        $period='Început: '.$o['starts_at'].'. '.($o['ends_at']!==''?'Sfârșit: '.$o['ends_at'].'.':'Fără termen de sfârșit; valabilă până la dezactivare.').' Ore Europe/Bucharest.';
        $content=$summary.' '.$o['description'].' Servicii eligibile: '.implode(', ',$public['eligible']).'. '.$period.' Abonamente: '.(int)$o['subscription_periods'].' perioadă/perioade de facturare, apoi tariful de bază. '.$o['terms'].' '.$o['exclusions'].' Politica TVA a fiecărui serviciu se păstrează. Tarife orientative, nu total contractual. Nu se cumulează promoții.';
        $records[]=['id'=>'offers/'.$o['id'],'url'=>'https://cab-it.ro/preturi/','type'=>'offer','source_type'=>'cab_it_offer','title'=>$o['title'],'summary'=>$summary,'content'=>$content,'keywords'=>['ofertă','reducere','promoție','avans','implementare'],'offer'=>['percent'=>$o['percent'],'cap_ron'=>$o['cap_ron'],'services'=>$public['eligible'],'starts_at'=>$o['starts_at'],'ends_at'=>$o['ends_at'],'subscription_periods'=>$o['subscription_periods']]];
    }
    return $records;
}
function cabit_offer_discovery(string $path,string $baseline,?array $offers=null,?int $now=null):string
{
    if(!in_array($path,['/ai-knowledge-base.json','/llms.txt','/llms-full.txt','/AGENTS.md'],true))return $baseline;
    $records=cabit_offer_discovery_records($offers,$now);
    if($path==='/ai-knowledge-base.json'){
        $data=json_decode($baseline,true,512,JSON_THROW_ON_ERROR);
        $data['documents']=array_values(array_filter($data['documents']??[],static fn($d)=>($d['source_type']??'')!=='cab_it_offer'&&!str_starts_with($d['id']??'','offers/')));
        $data['documents']=array_merge($data['documents'],$records);$data['count']=count($data['documents']);
        return json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }
    $baseline=preg_replace('~\n*<!-- cabit-live-offers -->.*?<!-- /cabit-live-offers -->\n*~s',"\n",$baseline);
    if(!$records)return $baseline;
    $lines=array_map(static fn($r)=>'- ['.$r['title'].']('.$r['url'].'): '.preg_replace('/\s+/u',' ',$r['content']),$records);
    return rtrim($baseline)."\n\n<!-- cabit-live-offers -->\n## Oferta comercială activă CAB-IT Expert\n\n".implode("\n",$lines)."\n<!-- /cabit-live-offers -->\n";
}
function cabit_offer_structured_data(string $path,array $offers,array $catalog,?int $now=null):array
{
    $now??=time();$nodes=[];$path=parse_url($path,PHP_URL_PATH)?:'/';
    foreach($offers as $o){
        if(cabit_offer_status($o,$now)!=='active')continue;
        $visible=false;
        foreach(['banner','bar','footer'] as $placement)if($o[$placement.'_enabled']&&(in_array('*',$o[$placement.'_pages'],true)||in_array($path,$o[$placement.'_pages'],true)))$visible=true;
        foreach(cabit_offer_services($o) as $id){
            $p=$catalog[$id];$servicePath=parse_url($p['url'],PHP_URL_PATH);
            if(!in_array($path,['/','/preturi/','/servicii/',$servicePath],true))continue;
            if(!$visible&&!isset($p['_offer']))continue;
            $node=['@type'=>'Offer','@id'=>'https://cab-it.ro/preturi/#promotion-'.rawurlencode($o['id']).'-'.$id,'name'=>$o['title'].' · '.$p['name'],'url'=>'https://cab-it.ro'.$p['url'],'seller'=>['@id'=>'https://cab-it.ro/#organization'],'itemOffered'=>['@type'=>'Service','name'=>$p['name'],'url'=>'https://cab-it.ro'.$p['url']],
                'description'=>cabit_offer_discovery_records([$o],$now)[0]['content'],'validFrom'=>(new DateTimeImmutable($o['starts_at'],new DateTimeZone('Europe/Bucharest')))->format(DATE_ATOM)];
            if($o['ends_at']!=='')$node['validThrough']=(new DateTimeImmutable($o['ends_at'],new DateTimeZone('Europe/Bucharest')))->format(DATE_ATOM);
            if($p['mode']!=='quote')$node=cms_price_schema_values($node+['_cmsPrice'=>$id],$catalog);
            $nodes[]=$node;
        }
    }
    return $nodes?['@context'=>'https://schema.org','@graph'=>$nodes]:[];
}
function cabit_offer_assistant_reply(array $reply,string $message,?array $offers=null,?int $now=null):array
{
    $records=cabit_offer_discovery_records($offers,$now);
    $explicit=preg_match('/(?:reduc|promo[țt]|ofert[ăa] activ|oferte|oferta (?:de|pentru) (?:1|ziua|decembrie)|avans|ianuarie|10\s*%)/ui',$message)===1;
    $pricing=in_array($reply['intent']??'',['website_price','pricing_general','ads_price','ecommerce_price'],true);
    if(!$explicit&&!$pricing)return $reply;
    if(!$records&&!$explicit)return $reply;
    $record=$records[0]??null;
    $text=$record?$record['content']:'În acest moment nu există o ofertă promoțională activă pe website. Tarifele curente sunt disponibile în pagina Prețuri; pentru proiectul tău putem pregăti o ofertă personalizată.';
    $reply['text']=$reply['answer']=$explicit?$text:rtrim($reply['text']??'')."\n\n".($record['summary']??'');
    if($explicit){$reply['intent']='active_offer';$reply['title']='Oferta CAB-IT Expert';$reply['source_url']='https://cab-it.ro/preturi/';$reply['source']=['label'=>'Oferta curentă CAB-IT Expert','url'=>$reply['source_url']];$reply['followup']='';$reply['match_type']='live_campaign';$reply['actions']=[['type'=>'link','kind'=>'link','label'=>'Vezi prețurile și oferta','href'=>'https://cab-it.ro/preturi/']];}
    $reply['context']['active_offer']=$record;$reply['context']['canonical_answer']=$reply['text'];$reply['use_local_model']=false;
    return $reply;
}
