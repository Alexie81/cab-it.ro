<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/notifications.php';
$loop=in_array('--loop',$argv,true);
do {
    try{$result=cms_push_drain();if(!$loop)echo json_encode($result).PHP_EOL;}
    catch(Throwable $error){error_log('CMS push worker: '.get_class($error));if(!$loop)exit(1);}
    if($loop)sleep(10);
}while($loop);
