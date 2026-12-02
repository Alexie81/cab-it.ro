<?php
declare(strict_types=1);
require_once __DIR__.'/cabit-cms/config.php';
require_once __DIR__.'/cabit-cms/display-modes.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
if(!in_array($_SERVER['REQUEST_METHOD']??'GET',['GET','HEAD'],true)){http_response_code(405);header('Allow: GET, HEAD');exit;}
$state=['manual'=>null,'schedules'=>[]];
try{
    if(is_file(CABIT_DATABASE_PATH)){
        $db=new PDO('sqlite:'.CABIT_DATABASE_PATH,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$db->exec('PRAGMA query_only=ON');
        if($db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='site_display_modes'")->fetchColumn())$state=cms_modes_read($db);
    }
}catch(Throwable $e){error_log('Public display mode unavailable');http_response_code(503);}
if(($_SERVER['REQUEST_METHOD']??'GET')!=='HEAD')echo json_encode(cms_modes_current($state),JSON_UNESCAPED_UNICODE);
