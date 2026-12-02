<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/remember-login.php';
require_once __DIR__.'/../cabit-cms/categories.php';
cms_start_session();$db=cms_db();cms_resume_device($db);
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex, nofollow');
if(!cms_is_admin()){http_response_code(401);echo json_encode(['error'=>'Autentifică-te din nou.']);exit;}
function portfolio_preview(PDO $db,array $item): string {
    $html=cms_work_page($db,$item+['id'=>0,'updated_at'=>date('c')]);$html=preg_replace('~<script\b[^>]*>.*?</script>~is','',$html);
    return str_replace('<head>','<head><base href="/portofoliu/'.cms_e($item['slug']).'/"><meta name="robots" content="noindex, nofollow">',$html);
}
try{
 $method=$_SERVER['REQUEST_METHOD']??'GET';$id=(int)($_GET['id']??0);
 if($method==='GET'){
  if(isset($_GET['check_slug'])){echo json_encode(['available'=>cms_portfolio_slug_available($db,(string)$_GET['check_slug'],(string)($_GET['original']??''))]);exit;}
  if(isset($_GET['slug'])){$q=$db->prepare('SELECT id FROM works WHERE slug=?');$q->execute([(string)$_GET['slug']]);$id=(int)$q->fetchColumn();if(!$id)throw new OutOfBoundsException('Proiect inexistent.');}
  $response=['categories'=>cms_category_rows($db)];if($id)$response['item']=cms_portfolio_get($db,$id);
  if(isset($_GET['stats'])){if(!$id)throw new OutOfBoundsException('Proiect inexistent.');require_once __DIR__.'/../cabit-cms/article-statistics.php';$item=$response['item'];$response=['title'=>$item['title'],'report'=>cms_article_stats_report(cms_article_stats_db(),'portfolio--'.$item['slug'],$_GET)];}
  if(isset($_GET['preview'])){if(!$id)throw new OutOfBoundsException('Proiect inexistent.');header('Content-Type: text/html; charset=utf-8');echo portfolio_preview($db,$response['item']);exit;}
  echo json_encode($response,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;
 }
 if($method!=='POST'){http_response_code(405);header('Allow: GET, POST');exit;}
 if(!hash_equals(cms_csrf(),(string)($_SERVER['HTTP_X_CSRF_TOKEN']??''))){http_response_code(403);echo json_encode(['error'=>'Sesiunea formularului a expirat. Reîncarcă pagina.']);exit;}
 if(isset($_FILES['image'])){echo json_encode(['ok'=>true,'url'=>cms_upload($_FILES['image'],'portfolio')]);exit;}
 $raw=file_get_contents('php://input',false,null,0,800001);if(strlen($raw)>800000)throw new InvalidArgumentException('Proiectul este prea mare.');$input=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($input))throw new InvalidArgumentException('Date invalide.');
 foreach($input as $k=>$v)if(!in_array($k,['gallery','category_ids'],true)&&!is_scalar($v)&&$v!==null)throw new InvalidArgumentException('Câmp invalid.');
 $action=$input['action']??'save';$id=(int)($input['id']??0);
 if(str_starts_with($action,'category_')){
  $cid=(int)($input['id']??0);$old=$cid?cms_category_get($db,$cid):null;$image=cms_portfolio_image((string)($input['default_image']??''));
  $change=cms_category_change($db,['action'=>$action==='category_delete'?'delete':'save','id'=>$cid,'revision'=>$input['revision']??'','name'=>$input['name']??'','slug'=>$old['slug']??'','default_image'=>$image]);
  $db->exec('UPDATE portfolio_publication SET dirty=1');$result=['categories'=>cms_category_rows($db)];
 }elseif($action==='delete'){cms_portfolio_delete($db,$id,(int)($input['revision']??0));$result=[];}
 elseif($action==='preview'){$old=$id?cms_portfolio_get($db,$id):null;$item=cms_portfolio_normalize($db,array_replace($input,['state'=>'draft']),$old);$item['id']=$id;$result=['html'=>portfolio_preview($db,$item)];}
 elseif($action==='save'){$result=['item'=>cms_portfolio_save($db,$input)];}
 else throw new InvalidArgumentException('Acțiune necunoscută.');
 if($action!=='preview'){try{cms_portfolio_sync($db);}catch(Throwable $e){error_log('Portfolio sync pending: '.$e->getMessage());$result['warning']='Datele sunt salvate. Actualizarea paginilor publice va fi reîncercată automat.';}}
 echo json_encode(['ok'=>true]+$result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(OutOfBoundsException $e){http_response_code(404);echo json_encode(['error'=>$e->getMessage()]);}
catch(UnexpectedValueException $e){http_response_code(409);echo json_encode(['error'=>$e->getMessage()]);}
catch(InvalidArgumentException|JsonException $e){http_response_code(400);echo json_encode(['error'=>$e->getMessage()]);}
catch(Throwable $e){error_log('Portfolio studio: '.$e->getMessage());http_response_code(500);echo json_encode(['error'=>'Operațiunea nu a putut fi finalizată. Modificările rămân în editor.']);}
