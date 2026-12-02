<?php
declare(strict_types=1);
require_once __DIR__.'/cabit-cms/offers-public.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, max-age=0');header('X-Content-Type-Options: nosniff');
if(!in_array($_SERVER['REQUEST_METHOD']??'GET',['GET','HEAD'],true)){http_response_code(405);header('Allow: GET, HEAD');exit;}
try{$path=$_GET['path']??'/';if(!is_string($path)||strlen($path)>300||!preg_match('~^/(?:[a-z0-9-]+/)*(?:index\.html)?$~D',$path))throw new InvalidArgumentException();$data=cabit_offer_payload($path);
    if(($_SERVER['REQUEST_METHOD']??'GET')!=='HEAD')echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_THROW_ON_ERROR);
}catch(Throwable $e){http_response_code(503);echo '{"error":"Ofertele nu sunt disponibile momentan."}';}
