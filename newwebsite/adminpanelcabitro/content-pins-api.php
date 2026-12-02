<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/remember-login.php';
require_once __DIR__.'/../cabit-cms/content-pins.php';
require_once __DIR__.'/../cabit-cms/articles-list.php';
cms_start_session();$db=cms_db();cms_resume_device($db);
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');
if(!cms_is_admin()){http_response_code(401);echo json_encode(['error'=>'Autentifică-te din nou.']);exit;}
try{
    cms_pins_schema($db);
    if($_SERVER['REQUEST_METHOD']==='GET'){$kind=$_GET['kind']??'';if(!is_string($kind))throw new InvalidArgumentException('Bibliotecă invalidă.');$result=cms_pin_status(cms_pin_read($db,$kind));}
    elseif($_SERVER['REQUEST_METHOD']==='POST'){
        if(!hash_equals(cms_csrf(),(string)($_SERVER['HTTP_X_CSRF_TOKEN']??''))){http_response_code(403);echo json_encode(['error'=>'Sesiunea formularului a expirat.']);exit;}
        $raw=file_get_contents('php://input',false,null,0,4097);if(strlen($raw)>4096)throw new InvalidArgumentException('Solicitare prea mare.');
        $input=json_decode($raw,true,16,JSON_THROW_ON_ERROR);if(!is_array($input))throw new InvalidArgumentException('Solicitare invalidă.');
        $kind=$input['kind']??'';if($kind==='news'){require_once __DIR__.'/../cabit-cms/news.php';$library=cms_article_library(cms_news_db(),cabit_editorial_schedule(CABIT_NEWS_DIR));}else $library=cms_article_library($db);
        $result=cms_pin_save($db,$input,$library);
    }else{http_response_code(405);header('Allow: GET, POST');exit;}
    echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(UnexpectedValueException $e){http_response_code(409);echo json_encode(['error'=>$e->getMessage()]);}
catch(InvalidArgumentException|JsonException $e){http_response_code(400);echo json_encode(['error'=>$e->getMessage()]);}
catch(Throwable $e){error_log('Content pins: '.$e->getMessage());http_response_code(500);echo json_encode(['error'=>'Fixarea nu a putut fi salvată. Încearcă din nou.']);}
