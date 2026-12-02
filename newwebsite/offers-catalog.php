<?php
declare(strict_types=1);
require_once __DIR__.'/cabit-cms/offers-public.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, max-age=0');
if(!in_array($_SERVER['REQUEST_METHOD']??'GET',['GET','HEAD'],true)){http_response_code(405);exit;}
try{$result=cabit_offer_effective_prices();}catch(Throwable $e){$result=['prices'=>cabit_public_prices()];}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='HEAD')echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG);
