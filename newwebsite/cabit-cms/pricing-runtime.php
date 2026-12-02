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
    if(is_string($value)&&str_contains($value,'{{price:'))return cms_price_tokens($value,cabit_public_prices(),false);
    if(is_array($value))foreach($value as $key=>$item)$value[$key]=cabit_resolve_price_tokens($item);
    return $value;
}
