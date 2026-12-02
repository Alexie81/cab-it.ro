<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/remember-login.php';
require_once __DIR__.'/../cabit-cms/pricing.php';
cms_start_session();$pdo=cms_db();cms_resume_device($pdo);
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');
if(!cms_is_admin()){http_response_code(401);echo json_encode(['error'=>'Autentifică-te din nou.']);exit;}
try{
    if($_SERVER['REQUEST_METHOD']==='GET'){$result=['items'=>array_values(cms_price_catalog($pdo))];}
    elseif($_SERVER['REQUEST_METHOD']==='POST'){
        if(!hash_equals(cms_csrf(),(string)($_SERVER['HTTP_X_CSRF_TOKEN']??''))){http_response_code(403);echo json_encode(['error'=>'Sesiunea formularului a expirat. Reîncarcă pagina.']);exit;}
        $raw=file_get_contents('php://input',false,null,0,4097);if(strlen($raw)>4096)throw new InvalidArgumentException('Solicitare prea mare.');
        $input=json_decode($raw,true,16,JSON_THROW_ON_ERROR);if(!is_array($input))throw new InvalidArgumentException('Solicitare invalidă.');
        $result=['ok'=>true]+cms_price_save($pdo,$input,dirname(__DIR__));
    }else{http_response_code(405);header('Allow: GET, POST');echo json_encode(['error'=>'Metodă neacceptată.']);exit;}
    echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(OutOfBoundsException $e){http_response_code(404);echo json_encode(['error'=>$e->getMessage()]);}
catch(UnexpectedValueException $e){http_response_code(409);echo json_encode(['error'=>$e->getMessage()]);}
catch(InvalidArgumentException|JsonException $e){http_response_code(400);echo json_encode(['error'=>$e->getMessage()]);}
catch(Throwable $e){error_log('Service prices: '.$e->getMessage());http_response_code(500);echo json_encode(['error'=>'Prețul nu a fost salvat. Verifică legăturile cu paginile și încearcă din nou.']);}
