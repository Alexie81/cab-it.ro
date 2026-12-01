<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/remember-login.php';
cms_start_session();$pdo=cms_db();cms_resume_device($pdo);
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');
if(!cms_is_admin()){http_response_code(401);echo json_encode(['error'=>'Autentifică-te din nou.']);exit;}
try {
    if($_SERVER['REQUEST_METHOD']==='POST'){
        if(!hash_equals(cms_csrf(),(string)($_SERVER['HTTP_X_CSRF_TOKEN']??''))){http_response_code(403);echo json_encode(['error'=>'Sesiunea formularului a expirat. Reîncarcă pagina.']);exit;}
        $raw=file_get_contents('php://input',false,null,0,8193);if(strlen($raw)>8192)throw new InvalidArgumentException('Solicitare prea mare.');
        $input=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($input))throw new InvalidArgumentException('Solicitare invalidă.');
        cms_subscriber_change($pdo,(int)($input['id']??0),(string)($input['action']??''),(int)($input['version']??0),'admin:'.(int)$_SESSION['admin_id']);
        echo json_encode(['ok'=>true]);exit;
    }
    if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);header('Allow: GET, POST');echo json_encode(['error'=>'Metodă neacceptată.']);exit;}
    if(isset($_GET['id'])){
        $row=cms_subscriber_public(cms_subscriber_get($pdo,(int)$_GET['id']));$q=$pdo->prepare('SELECT action,occurred_at,actor FROM subscriber_events WHERE subscriber_id=? ORDER BY id DESC');$q->execute([$row['id']]);$row['history']=$q->fetchAll();echo json_encode(['item'=>$row],JSON_UNESCAPED_UNICODE);exit;
    }
    echo json_encode(cms_subscriber_list($pdo,cms_subscriber_filter($_GET)),JSON_UNESCAPED_UNICODE);
}catch(OutOfBoundsException $e){http_response_code(404);echo json_encode(['error'=>$e->getMessage()]);}
catch(UnexpectedValueException $e){http_response_code(409);echo json_encode(['error'=>$e->getMessage()]);}
catch(InvalidArgumentException|JsonException $e){http_response_code(400);echo json_encode(['error'=>$e->getMessage()]);}
catch(Throwable $e){error_log('Subscriber management: '.$e->getMessage());http_response_code(500);echo json_encode(['error'=>'Nu am putut salva acum. Încearcă din nou.']);}
