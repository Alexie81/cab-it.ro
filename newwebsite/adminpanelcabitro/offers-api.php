<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/remember-login.php';
require_once __DIR__.'/../cabit-cms/offers-public.php';
cms_start_session();$pdo=cms_db();cms_resume_device($pdo);
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');
if(!cms_is_admin()){http_response_code(401);echo '{"error":"Autentifică-te din nou."}';exit;}
try{
    cabit_offer_schema($pdo);
    if($_SERVER['REQUEST_METHOD']==='GET'){
        if(($_GET['action']??'')==='media'){
            $media=[];$query=mb_strtolower((string)($_GET['q']??''));$offset=max(0,(int)($_GET['offset']??0));
            foreach(['uploads','assets/img/seasonal','assets/img/brand','img'] as $folder){$root=dirname(__DIR__).'/'.$folder;if(!is_dir($root))continue;
                $iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
                foreach($iterator as $file){if($file->isLink()||!$file->isFile()||!preg_match('/\.(png|jpe?g|webp|gif)$/i',$file->getFilename()))continue;$path='/'.str_replace('\\','/',substr($file->getPathname(),strlen(dirname(__DIR__))+1));if($query===''||str_contains(mb_strtolower($path),$query))$media[]=['url'=>$path,'name'=>$file->getFilename()];}
            }sort($media);$result=['media'=>array_slice($media,$offset,40),'total'=>count($media)];
        }else $result=['items'=>array_map(static fn($o)=>$o+['status'=>cabit_offer_status($o)],cabit_offer_rows($pdo)),'defaults'=>cabit_offer_defaults(),'services'=>array_values(cms_price_catalog($pdo))];
    }elseif($_SERVER['REQUEST_METHOD']==='POST'){
        if(!hash_equals(cms_csrf(),(string)($_SERVER['HTTP_X_CSRF_TOKEN']??''))){http_response_code(403);echo '{"error":"Sesiunea formularului a expirat."}';exit;}
        if(isset($_FILES['image'])){$result=['image'=>cms_upload($_FILES['image'],'offers')];}
        else{
            $raw=file_get_contents('php://input',false,null,0,120001);if(strlen($raw)>120000)throw new InvalidArgumentException('Solicitare prea mare.');$input=json_decode($raw,true,32,JSON_THROW_ON_ERROR);$action=$input['action']??'save';
            if($action==='delete'){cabit_offer_delete($pdo,(string)($input['id']??''),(int)($input['revision']??0));$result=['ok'=>true];}
            elseif($action==='preview'){
                $data=$input['item'];$data['enabled']=false;$offer=cabit_offer_validate($data);$offer['id']='preview';
                $offer['starts_at']=$offer['starts_at']?:(new DateTimeImmutable('now',new DateTimeZone('Europe/Bucharest')))->format('Y-m-d\TH:i');
                foreach($_SESSION['offer_previews']??[] as $key=>$value)if(($value['expires']??0)<time())unset($_SESSION['offer_previews'][$key]);
                if(count($_SESSION['offer_previews']??[])>=5)array_shift($_SESSION['offer_previews']);
                $token=bin2hex(random_bytes(20));$_SESSION['offer_previews'][$token]=['item'=>$offer,'expires'=>time()+1800];
                $result=['preview'=>'offers-preview.php?token='.$token];
            }elseif($action==='save'||$action==='toggle'){
                $item=$input['item']??[];
                if($action==='toggle'){$found=null;foreach(cabit_offer_rows($pdo) as $row)if($row['id']===($input['id']??''))$found=$row;if(!$found)throw new OutOfBoundsException('Oferta nu există.');$item=$found;$item['revision']=$input['revision']??0;$item['enabled']=$input['enabled']??false;
                    if($item['enabled']&&(cabit_offer_time($item['starts_at'])??0)<=time())$item['starts_at']=(new DateTimeImmutable('now',new DateTimeZone('Europe/Bucharest')))->format('Y-m-d\TH:i');
                    if($item['enabled']&&cabit_offer_time($item['ends_at'])!==null&&cabit_offer_time($item['ends_at'])<=time())throw new InvalidArgumentException('Intervalul a expirat. Editează perioada înainte de activare.');
                }
                $saved=$action==='toggle'&&$item['enabled']===false?cabit_offer_disable($pdo,$item['id'],(int)$item['revision']):cabit_offer_save($pdo,$item);$result=['ok'=>true,'item'=>$saved+['status'=>cabit_offer_status($saved)]];
            }else throw new InvalidArgumentException('Acțiune necunoscută.');
        }
    }else{http_response_code(405);header('Allow: GET, POST');exit;}
    echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_THROW_ON_ERROR);
}catch(OutOfBoundsException $e){http_response_code(404);echo json_encode(['error'=>$e->getMessage()]);}
catch(UnexpectedValueException $e){http_response_code(409);echo json_encode(['error'=>$e->getMessage()]);}
catch(InvalidArgumentException|JsonException $e){http_response_code(400);echo json_encode(['error'=>$e->getMessage()]);}
catch(Throwable $e){error_log('Offers CMS: '.$e->getMessage());http_response_code(500);echo '{"error":"Nu am putut salva oferta. Nicio campanie nu a fost înlocuită."}';}
