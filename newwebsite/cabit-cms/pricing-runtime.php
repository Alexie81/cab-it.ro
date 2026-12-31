<?php
declare(strict_types=1);
require_once __DIR__.'/pricing.php';
/** Read the published commercial projection without opening the CMS database. */
function cabit_public_prices():array
{
    static $prices=null;if($prices!==null)return $prices;
    $prices=cms_price_defaults();$file=dirname(__DIR__).'/service-prices.json';
    if(is_file($file)){$data=json_decode(file_get_contents($file),true);foreach($data['prices']??[] as $id=>$item)if(isset($prices[$id]))$prices[$id]=array_replace($prices[$id],$item);}
    return $prices;
}
function cabit_resolve_price_tokens($value)
{
    if(is_string($value)&&str_contains($value,'{{price:')){
        require_once __DIR__.'/offers-public.php';
        try{$catalog=cabit_offer_effective_prices()['prices'];}catch(Throwable $e){$catalog=cabit_public_prices();}
        $text=cms_price_tokens($value,$catalog,false);
        if(preg_match('/\{\{price:([a-z_0-9]+):/',$value,$m)&&isset($catalog[$m[1]]['_offer'])){$o=$catalog[$m[1]]['_offer'];$text.=' Tarif promoțional orientativ. '.($o['cap_ron']!==null?'Plafon total '.$o['cap_ron'].' lei pe proiect. ':'').($catalog[$m[1]]['period']!==''?ucfirst(cms_price_offer_periods((int)$o['periods'])).'. ':'').($o['ends_at']!==''?'Până la '.$o['ends_at'].' (ora României).':'Valabil până la dezactivarea ofertei.');}
        return $text;
    }
    if(is_array($value))foreach($value as $key=>$item)$value[$key]=cabit_resolve_price_tokens($item);
    return $value;
}
