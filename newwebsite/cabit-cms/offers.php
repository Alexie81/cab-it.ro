<?php
declare(strict_types=1);
require_once __DIR__.'/pricing.php';
require_once __DIR__.'/offers-content.php';

/** Campaigns never change the base tariff catalogue or the global seasonal mode. */
function cabit_offer_defaults(): array
{
    return ['id'=>'','revision'=>0,'name'=>'Ofertă nouă','enabled'=>false,'archived'=>false,
        'theme'=>'standard','percent'=>10,'cap_ron'=>500,'all_services'=>true,'services'=>[],
        'subscription_periods'=>1,'starts_at'=>'','ends_at'=>'',
        'banner_enabled'=>true,'banner_pages'=>['/'],'banner_text'=>'Mai mult pentru proiectul tău.','banner_button'=>'Vezi oferta','banner_animation'=>'none',
        'bar_enabled'=>false,'bar_pages'=>['*'],'bar_text'=>'Descoperă oferta CAB-IT Expert','bar_button'=>'Vezi oferta','bar_button_mobile'=>'Ofertă','bar_animation'=>'marquee','bar_duration'=>28,
        'footer_enabled'=>false,'footer_pages'=>['*'],'footer_text'=>'Ai un proiect în minte? Descoperă oferta.','footer_button'=>'Vezi oferta',
        'title'=>'Un pas înainte pentru afacerea ta','subtitle'=>'O ofertă CAB-IT Expert','description'=>'Alege serviciile potrivite proiectului tău.',
        'description_html'=>'','terms_html'=>'',
        'terms'=>'Tarife orientative. Reducerea se stabilește în oferta finală, o singură dată pe proiect. Nu se cumulează cu alte promoții.',
        'exclusions'=>'Bugetele media, licențele, găzduirea, domeniile și celelalte costuri ale terților sunt excluse.',
        'image'=>'','image_alt'=>'','primary_text'=>'Sună acum pentru a profita de ofertă','primary_url'=>'',
        'secondary_text'=>'Discută proiectul','secondary_url'=>'/contact/','secondary_enabled'=>true];
}
function cabit_offer_schema(PDO $db,bool $seed=true):void
{
    $db->exec('CREATE TABLE IF NOT EXISTS site_offers (id TEXT PRIMARY KEY, payload TEXT NOT NULL, revision INTEGER NOT NULL, updated_at TEXT NOT NULL)');
    $db->exec('CREATE TABLE IF NOT EXISTS offer_migrations (id TEXT PRIMARY KEY)');
    if($seed){
        $db->beginTransaction();
        try{if(!$db->query("SELECT 1 FROM offer_migrations WHERE id='christmas-draft-v1'")->fetchColumn()){
            $draft=array_replace(cabit_offer_defaults(),['id'=>'christmas-draft','revision'=>1,'name'=>'Crăciun · 10% pentru proiectul tău','theme'=>'christmas','title'=>'Un început bun, de Crăciun.','banner_text'=>'De Crăciun, 10% reducere pentru proiectul tău · maximum 500 lei','bar_text'=>'Crăciun la CAB-IT · 10% reducere · maximum 500 lei pe proiect','footer_text'=>'Pregătește următorul proiect cu oferta de Crăciun.']);
            $db->prepare('INSERT OR IGNORE INTO site_offers VALUES(?,?,1,?)')->execute([$draft['id'],json_encode($draft,JSON_UNESCAPED_UNICODE),date(DATE_ATOM)]);
            $db->exec("INSERT INTO offer_migrations VALUES('christmas-draft-v1')");
        }$db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
function cabit_offer_rows(PDO $db):array
{
    $items=[];foreach($db->query('SELECT * FROM site_offers ORDER BY updated_at DESC,id') as $row){$item=json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR);$items[]=array_replace(cabit_offer_defaults(),$item,['id'=>$row['id'],'revision'=>(int)$row['revision']]);}return $items;
}
function cabit_offer_time(string $value):?int
{
    if($value==='')return null;
    $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,new DateTimeZone('Europe/Bucharest'));
    if(!$date||$date->format('Y-m-d\TH:i')!==$value)throw new InvalidArgumentException('Data sau ora nu este validă în România.');
    return $date->getTimestamp();
}
function cabit_offer_status(array $offer,?int $now=null):string
{
    $now??=time();if($offer['archived'])return 'archived';
    if(!$offer['enabled'])return 'draft';
    $start=cabit_offer_time($offer['starts_at']);$end=cabit_offer_time($offer['ends_at']);
    if($end!==null&&$now>=$end)return 'expired';
    if($start!==null&&$now<$start)return 'scheduled';return 'active';
}
function cabit_offer_services(array $offer):array {return $offer['all_services']?array_keys(cms_price_defaults()):$offer['services'];}
function cabit_offer_url(string $url,bool $image=false):bool
{
    if($url==='')return true;
    if(preg_match('/[\x00-\x20<>"\\\\]/',$url))return false;
    if($image)return (bool)preg_match('~^/(?:uploads|assets|img)/[^?]+\.(?:png|jpe?g|webp|gif)$~iD',$url)&&!str_contains(rawurldecode($url),'..')&&is_file(dirname(__DIR__).$url);
    return (bool)preg_match('~^(?:/(?!/)[^\\\\]*|https://[^/\s]+(?:/[^\s]*)?|tel:\+?[0-9 ()-]{6,24})$~D',$url);
}
function cabit_offer_validate(array $input):array
{
    $out=cabit_offer_defaults();
    foreach(['name'=>120,'banner_text'=>500,'banner_button'=>60,'bar_text'=>500,'bar_button'=>60,'bar_button_mobile'=>30,'footer_text'=>500,'footer_button'=>60,'title'=>180,'subtitle'=>250,'description'=>6000,'terms'=>6000,'exclusions'=>2000,'image_alt'=>250,'primary_text'=>120,'secondary_text'=>100] as $key=>$max){
        if(!is_string($input[$key]??null)||mb_strlen(trim($input[$key]))>$max||preg_match('/[<>\x00-\x08]/u',$input[$key]))throw new InvalidArgumentException('Verifică textul: '.$key.'.');$out[$key]=trim($input[$key]);
    }
    foreach(['description','terms'] as $key){
        $html=$input[$key.'_html']??'';
        if(!is_string($html)||strlen($html)>40000)throw new InvalidArgumentException('Textul formatat este prea lung.');
        $out[$key.'_html']=$html!==''?cabit_offer_content_html($html):'';
        if($html!=='')$out[$key]=cabit_offer_content_text($out[$key.'_html']);
        if(mb_strlen($out[$key])>6000)throw new InvalidArgumentException('Folosește maximum 6.000 de caractere în descriere sau condiții.');
    }
    if($out['name']===''||$out['title']==='')throw new InvalidArgumentException('Numele și titlul sunt obligatorii.');
    foreach(['enabled','archived','all_services','banner_enabled','bar_enabled','footer_enabled','secondary_enabled'] as $key){if(!is_bool($input[$key]??null))throw new InvalidArgumentException('Opțiune invalidă: '.$key);$out[$key]=$input[$key];}
    foreach(['theme'=>['','standard','national-day','christmas','new-year'],'banner_animation'=>['none','shimmer','float'],'bar_animation'=>['none','marquee']] as $key=>$options){if(!in_array($input[$key]??null,$options,true))throw new InvalidArgumentException('Selectează un stil valid.');$out[$key]=$input[$key];}
    foreach(['percent'=>[0.01,100],'cap_ron'=>[0.01,99999999],'subscription_periods'=>[1,120],'bar_duration'=>[12,120]] as $key=>[$min,$max]){
        $v=$input[$key]??null;if($key==='cap_ron'&&($v===null||$v==='')){$out[$key]=null;continue;}
        if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<$min||(float)$v>$max)throw new InvalidArgumentException('Valoare invalidă: '.$key);
        if(in_array($key,['subscription_periods','bar_duration'],true)&&(float)$v!==(float)(int)$v)throw new InvalidArgumentException('Introdu un număr întreg.');
        $out[$key]=round((float)$v,2);
    }
    if(!is_array($input['services']??null))throw new InvalidArgumentException('Lista serviciilor nu este validă.');
    $out['services']=array_values(array_unique(array_filter($input['services'],static fn($id)=>is_string($id)&&isset(cms_price_defaults()[$id]))));
    if(!$out['all_services']&&!$out['services'])throw new InvalidArgumentException('Selectează cel puțin un serviciu.');
    foreach(['banner_pages','bar_pages','footer_pages'] as $key){
        if(!is_array($input[$key]??null)||count($input[$key])>100)throw new InvalidArgumentException('Selectează paginile.');$out[$key]=[];
        foreach($input[$key] as $path){if(!is_string($path)||($path!=='*'&&!preg_match('~^/(?:[a-z0-9-]+/)*$~D',$path)))throw new InvalidArgumentException('Folosește adrese de pagini de forma /preturi/.');$out[$key][]=$path;}
        $out[$key]=array_values(array_unique($out[$key]));
    }
    foreach(['starts_at','ends_at'] as $key){if(!is_string($input[$key]??null))throw new InvalidArgumentException('Completează perioada.');$out[$key]=$input[$key];cabit_offer_time($out[$key]);}
    if($out['enabled']&&$out['starts_at']==='')$out['starts_at']=(new DateTimeImmutable('now',new DateTimeZone('Europe/Bucharest')))->format('Y-m-d\TH:i');
    if($out['starts_at']!==''&&$out['ends_at']!==''&&cabit_offer_time($out['starts_at'])>=cabit_offer_time($out['ends_at']))throw new InvalidArgumentException('Sfârșitul trebuie să fie după început.');
    foreach(['image','primary_url','secondary_url'] as $key){if(!is_string($input[$key]??null)||!cabit_offer_url($input[$key],$key==='image'))throw new InvalidArgumentException('Adresă invalidă: '.$key);$out[$key]=$input[$key];}
    if($out['image']!==''&&$out['image_alt']==='')throw new InvalidArgumentException('Descrie imaginea pentru accesibilitate.');
    if($out['enabled']){
        if($out['primary_text']===''||$out['description']===''||$out['terms']==='')throw new InvalidArgumentException('Completează descrierea, condițiile și butonul principal înainte de activare.');
        foreach(['banner','bar','footer'] as $position)if($out[$position.'_enabled']&&(!$out[$position.'_pages']||$out[$position.'_text']===''||$out[$position.'_button']===''))throw new InvalidArgumentException('Completează paginile, textul și butonul pentru fiecare poziție activată.');
        if($out['bar_enabled']&&$out['bar_button_mobile']==='')throw new InvalidArgumentException('Completează butonul barei pentru telefon.');
        if($out['secondary_enabled']&&($out['secondary_text']===''||$out['secondary_url']===''))throw new InvalidArgumentException('Completează butonul secundar sau dezactivează-l.');
    }
    return $out;
}
function cabit_offer_save(PDO $db,array $input):array
{
    $offer=cabit_offer_validate($input);$id=$input['id']??'';$revision=$input['revision']??0;
    if(!is_string($id)||!preg_match('/^[a-z0-9-]{0,80}$/D',$id)||!is_int($revision))throw new InvalidArgumentException('Identificator invalid.');
    $db->exec('BEGIN IMMEDIATE');
    try{
        $rows=cabit_offer_rows($db);$existing=null;foreach($rows as $row)if($row['id']===$id)$existing=$row;
        if(($id!==''&&!$existing)||($existing&&$existing['revision']!==$revision))throw new UnexpectedValueException('Oferta a fost modificată între timp. Reîncarcă lista.');
        if($offer['enabled']&&(!$existing||!$existing['enabled'])&&$offer['ends_at']!==''&&cabit_offer_time($offer['ends_at'])<=time())throw new InvalidArgumentException('Data de sfârșit a trecut. Modifică sau elimină termenul înainte de activare.');
        if($offer['enabled']&&!$offer['archived'])foreach($rows as $other){
            if($other['id']===$id||!$other['enabled']||$other['archived'])continue;
            if(cabit_offer_time($offer['starts_at'])<(cabit_offer_time($other['ends_at'])??PHP_INT_MAX)&&cabit_offer_time($other['starts_at'])<(cabit_offer_time($offer['ends_at'])??PHP_INT_MAX))throw new UnexpectedValueException('Intervalul se suprapune cu oferta „'.$other['name'].'” ('.(cabit_offer_status($other)==='active'?'activă':'programată').'). Dezactivează oferta existentă sau alege alt interval.');
        }
        $offer['id']=$id?:bin2hex(random_bytes(10));$offer['revision']=$revision+1;
        $db->prepare('INSERT INTO site_offers VALUES(?,?,?,?) ON CONFLICT(id) DO UPDATE SET payload=excluded.payload,revision=excluded.revision,updated_at=excluded.updated_at')->execute([$offer['id'],json_encode($offer,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$offer['revision'],date(DATE_ATOM)]);
        $db->exec('COMMIT');return $offer;
    }catch(Throwable $e){$db->exec('ROLLBACK');throw $e;}
}
function cabit_offer_delete(PDO $db,string $id,int $revision):void
{
    $q=$db->prepare('DELETE FROM site_offers WHERE id=? AND revision=?');$q->execute([$id,$revision]);if(!$q->rowCount())throw new UnexpectedValueException('Oferta a fost modificată. Reîncarcă lista.');
}
/** Stopping must remain possible even if an old uploaded image was removed. */
function cabit_offer_disable(PDO $db,string $id,int $revision):array
{
    $q=$db->prepare('SELECT payload FROM site_offers WHERE id=? AND revision=?');$q->execute([$id,$revision]);$raw=$q->fetchColumn();
    if(!$raw)throw new UnexpectedValueException('Oferta a fost modificată. Reîncarcă lista.');
    $offer=json_decode($raw,true,32,JSON_THROW_ON_ERROR);$offer['enabled']=false;$offer['revision']=$revision+1;
    $q=$db->prepare('UPDATE site_offers SET payload=?,revision=?,updated_at=? WHERE id=? AND revision=?');$q->execute([json_encode($offer,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$revision+1,date(DATE_ATOM),$id,$revision]);
    if(!$q->rowCount())throw new UnexpectedValueException('Oferta a fost modificată. Reîncarcă lista.');return $offer;
}

/** One calculation for a whole project, in bani; cap is NEVER applied per line. */
function cabit_offer_quote(array $lines,array $catalog,array $offer,float $eurRon=1):array
{
    $base=0;$eligible=0;$eligibleIds=cabit_offer_services($offer);
    foreach($lines as $line){$p=$catalog[$line['id']]??null;if(!$p||$p['mode']==='quote')continue;
        $quantity=max(1,(int)($line['quantity']??1));$periods=$p['period']!==''?max(1,(int)($line['periods']??1)):1;
        $cents=(int)round($p['amount']*100*($p['currency']==='EUR'?$eurRon:1));$base+=$cents*$quantity*$periods;
        if(in_array($p['id'],$eligibleIds,true))$eligible+=$cents*$quantity*min($periods,$p['period']!==''?(int)$offer['subscription_periods']:1);
    }
    $discount=(int)round($eligible*(int)round($offer['percent']*100)/10000);
    if($offer['cap_ron']!==null)$discount=min($discount,(int)round($offer['cap_ron']*100));
    return ['base'=>$base/100.0,'discount'=>$discount/100.0,'total'=>($base-$discount)/100.0,'currency'=>'RON'];
}
function cabit_offer_catalog(array $catalog,array $offers,float $eurRon=1):array
{
    foreach($catalog as $id=>&$price){if($price['mode']==='quote')continue;
        foreach($offers as $offer){if(!in_array($id,cabit_offer_services($offer),true))continue;
            $n=$price['period']!==''?(int)$offer['subscription_periods']:1;
            $quote=cabit_offer_quote([['id'=>$id,'periods'=>$n]],$catalog,$offer,$eurRon);
            $price['_offer']=['old_amount'=>$price['amount'],'id'=>$offer['id'],'ends_at'=>$offer['ends_at'],'periods'=>$n,'cap_ron'=>$offer['cap_ron']];
            $price['amount']=round($quote['total']/$n/($price['currency']==='EUR'?$eurRon:1),2);break;
        }
    }unset($price);return $catalog;
}
