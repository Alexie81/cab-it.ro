<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
if(!in_array($_SERVER['REQUEST_METHOD']??'GET',['GET','HEAD'],true)){http_response_code(405);header('Allow: GET, HEAD');exit;}
require_once __DIR__.'/cabit-cms/bnr-rates.php';
try{$result=['ok'=>true]+cabit_bnr_rate(__DIR__.'/storage/bnr-rates');}
catch(Throwable $e){http_response_code(503);$result=['ok'=>false,'message'=>'Cursul BNR nu este disponibil momentan. Prețurile rămân în moneda lor de bază.'];}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='HEAD')echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
