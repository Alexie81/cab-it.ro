<?php
declare(strict_types=1);

const CABIT_BNR_SOURCE = 'https://curs.bnr.ro/nbrfxrates.xml';
const CABIT_BNR_MAX_AGE = 10 * 86400;

function cabit_bnr_valid(array $rate, int $now): bool
{
    $day=DateTimeImmutable::createFromFormat('!Y-m-d',(string)($rate['date']??''),new DateTimeZone('Europe/Bucharest'));
    return $day && $day->format('Y-m-d')===($rate['date']??'') && $day->getTimestamp()<=$now
        && $now-$day->getTimestamp()<=CABIT_BNR_MAX_AGE
        && is_numeric($rate['rate']??null) && is_finite((float)$rate['rate']) && $rate['rate']>0 && $rate['rate']<100;
}

function cabit_bnr_parse(string $xml, int $now): array
{
    if(strlen($xml)>65536 || stripos($xml,'<!DOCTYPE')!==false || stripos($xml,'<!ENTITY')!==false)throw new RuntimeException('Invalid BNR document');
    $previous=libxml_use_internal_errors(true);
    try{$doc=simplexml_load_string($xml,SimpleXMLElement::class,LIBXML_NONET);}
    finally{libxml_clear_errors();libxml_use_internal_errors($previous);}
    if(!$doc || trim((string)($doc->xpath('//*[local-name()="Publisher"]')[0]??''))!=='National Bank of Romania'
        || trim((string)($doc->xpath('//*[local-name()="OrigCurrency"]')[0]??''))!=='RON')throw new RuntimeException('Invalid BNR source');
    $cubes=$doc->xpath('//*[local-name()="Cube"]');$latest=null;
    foreach($cubes as $cube){
        $nodes=$cube->xpath('./*[local-name()="Rate"][@currency="EUR"]');
        if(count($nodes)!==1)continue;
        $node=$nodes[0];$value=trim((string)$node);$multiplier=(string)($node['multiplier']??'1');
        if(!preg_match('/^\d+(?:\.\d+)?$/D',$value)||!ctype_digit($multiplier)||(int)$multiplier<1)continue;
        $rate=['date'=>(string)$cube['date'],'rate'=>(float)$value/(int)$multiplier];
        if(cabit_bnr_valid($rate,$now)&&(!$latest||$rate['date']>$latest['date']))$latest=$rate;
    }
    if(!$latest)throw new RuntimeException('No current EUR reference rate');
    return $latest;
}

function cabit_bnr_fetch(): string
{
    $body='';$curl=curl_init(CABIT_BNR_SOURCE);
    curl_setopt_array($curl,[CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>5,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
        CURLOPT_USERAGENT=>'CAB-IT public currency display (+https://cab-it.ro/)',
        CURLOPT_WRITEFUNCTION=>static function($handle,$chunk)use(&$body){if(strlen($body)+strlen($chunk)>65536)return 0;$body.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($curl);$status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
    if(!$ok||$status!==200)throw new RuntimeException('BNR temporarily unavailable');
    return $body;
}

/** Shared cache, one refresh per 15 minutes; retry failed requests after 5 minutes. No cron required. */
function cabit_bnr_rate(string $directory, ?callable $fetch=null, ?int $now=null): array
{
    $now??=time();$fetch??='cabit_bnr_fetch';
    if(!is_dir($directory)&&!mkdir($directory,0700,true)&&!is_dir($directory))throw new RuntimeException('Rate cache unavailable');
    $path=$directory.'/eur.json';$lock=fopen($directory.'/refresh.lock','c');
    if(!$lock)throw new RuntimeException('Rate cache unavailable');
    $locked=flock($lock,LOCK_EX|LOCK_NB);
    try{
        $cache=is_file($path)?json_decode((string)file_get_contents($path),true):[];$cache=is_array($cache)?$cache:[];
        $rate=$cache['quote']??null;
        if($locked && ($cache['next_check']??0)<=$now){
            $cache['next_check']=$now+300;
            try{
                $next=cabit_bnr_parse($fetch(),$now);
                if(!$rate||!cabit_bnr_valid($rate,$now)||$next['date']>=$rate['date'])$rate=$next;
                $cache=['quote'=>$rate,'checked_at'=>$now,'next_check'=>$now+900];
            }catch(Throwable $e){/* Retain the last verified quote and expose its exact date. */}
            $tmp=$path.'.tmp';
            if(file_put_contents($tmp,json_encode($cache),LOCK_EX)===false||!rename($tmp,$path))throw new RuntimeException('Rate cache unavailable');
        }
        if(!is_array($rate)||!cabit_bnr_valid($rate,$now))throw new RuntimeException('No available BNR reference');
        return ['base'=>'EUR','quote'=>'RON','rate'=>(float)$rate['rate'],'date'=>$rate['date'],
            'source'=>CABIT_BNR_SOURCE,'cached'=>($now-($cache['checked_at']??0))>900];
    }finally{if($locked)flock($lock,LOCK_UN);fclose($lock);}
}
