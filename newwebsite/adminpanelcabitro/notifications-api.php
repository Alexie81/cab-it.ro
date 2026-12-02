<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/remember-login.php';
require_once __DIR__.'/../cabit-cms/notifications.php';
cms_start_session();$cms=cms_db();cms_resume_device($cms);
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');
function notice_response(array $data,int $status=200): never {http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
if(!cms_is_admin())notice_response(['error'=>'Autentifică-te din nou pentru notificări.'],401);
$admin=(int)$_SESSION['admin_id'];$db=cms_notice_db();
try{
    cms_notice_maintenance();
    if($_SERVER['REQUEST_METHOD']==='POST'){
        if(!hash_equals(cms_csrf(),(string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))notice_response(['error'=>'Sesiunea formularului a expirat. Reîncarcă pagina.'],403);
        if((int)($_SERVER['CONTENT_LENGTH']??0)>600000)notice_response(['error'=>'Solicitare prea mare.'],413);
        $input=json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR);$action=$input['action']??'';
        if($action==='bulk_read'||$action==='bulk_delete'){
            $ids=array_values(array_unique(array_filter(array_map('intval',array_slice((array)($input['ids']??[]),0,100)),fn($id)=>$id>0)));
            if(!$ids)throw new InvalidArgumentException('Selectează cel puțin o notificare.');
            $marks=implode(',',array_fill(0,count($ids),'?'));
            $sql=$action==='bulk_read'?"UPDATE notices SET read_at=COALESCE(read_at,?) WHERE admin_id=? AND id IN ($marks)":"DELETE FROM notices WHERE admin_id=? AND id IN ($marks)";
            $db->prepare($sql)->execute($action==='bulk_read'?array_merge([time(),$admin],$ids):array_merge([$admin],$ids));
        }elseif($action==='note'){
            $note=mb_substr(trim((string)($input['note']??'')),0,1000);
            $db->prepare('UPDATE notices SET note=? WHERE id=? AND admin_id=?')->execute([$note,(int)($input['id']??0),$admin]);
        }elseif($action==='read'||$action==='delete'){
            $id=(int)($input['id']??0);
            $sql=$action==='read'?'UPDATE notices SET read_at=COALESCE(read_at,?) WHERE id=? AND admin_id=?':'DELETE FROM notices WHERE id=? AND admin_id=?';
            $db->prepare($sql)->execute($action==='read'?[time(),$id,$admin]:[$id,$admin]);
        }elseif($action==='read_all'){
            $db->prepare('UPDATE notices SET read_at=? WHERE admin_id=? AND read_at IS NULL')->execute([time(),$admin]);
        }elseif($action==='subscribe'){
            $sub=cms_push_validate((array)($input['subscription']??[]));
            $db->beginTransaction();
            $q=$db->prepare('SELECT admin_id FROM push_devices WHERE endpoint=?');$q->execute([$sub['endpoint']]);$owner=$q->fetchColumn();
            if($owner!==false&&(int)$owner!==$admin)throw new InvalidArgumentException('Dezactivează mai întâi alertele contului anterior pe acest dispozitiv.');
            $q=$db->prepare('SELECT COUNT(*) FROM push_devices WHERE admin_id=?');$q->execute([$admin]);
            if($owner===false&&(int)$q->fetchColumn()>=20)throw new InvalidArgumentException('Ai ajuns la limita de 20 de dispozitive.');
            $db->prepare('INSERT INTO push_devices(admin_id,endpoint,subscription,created_at,updated_at) VALUES (?,?,?,?,?) ON CONFLICT(endpoint) DO UPDATE SET subscription=excluded.subscription,updated_at=excluded.updated_at')->execute([$admin,$sub['endpoint'],json_encode($sub),time(),time()]);
            $_SESSION['push_endpoint']=$sub['endpoint'];
            cms_push_bind_authorization($cms,$admin,$sub['endpoint']);
            $db->commit();
        }elseif($action==='unsubscribe'){
            $db->prepare('DELETE FROM push_devices WHERE endpoint=? AND admin_id=?')->execute([(string)($input['endpoint']??''),$admin]);unset($_SESSION['push_endpoint']);
        }elseif($action==='draft'){
            $key=(string)($input['key']??'');if(!preg_match('/^[a-zA-Z0-9-]{16,80}$/D',$key))throw new InvalidArgumentException('Ciornă invalidă.');
            $fields=array_intersect_key((array)($input['fields']??[]),array_flip(['id','title','seo_title','meta_description','slug','excerpt','content','date_published','cover_image']));
            $fields=array_filter($fields,'is_string');if(isset($fields['content']))$fields['content']=cms_sanitize_html($fields['content']);$q=$db->prepare('SELECT admin_id FROM article_drafts WHERE draft_key=?');$q->execute([$key]);$owner=$q->fetchColumn();
            if($owner!==false&&(int)$owner!==$admin)throw new InvalidArgumentException('Ciornă indisponibilă.');
            $db->prepare('INSERT INTO article_drafts VALUES (?,?,?,?,?,0) ON CONFLICT(draft_key) DO UPDATE SET title=excluded.title,fields=excluded.fields,updated_at=excluded.updated_at')->execute([$key,$admin,mb_substr($fields['title']??'',0,120),json_encode($fields),time()]);
        }else throw new InvalidArgumentException('Acțiune necunoscută.');
        notice_response(['ok'=>true]);
    }
    if($_SERVER['REQUEST_METHOD']!=='GET')notice_response(['error'=>'Metodă neacceptată.'],405);
    if(!empty($_SESSION['push_endpoint']))cms_push_bind_authorization($cms,$admin,$_SESSION['push_endpoint']);
    $account=$cms->prepare('SELECT password_hash,updated_at FROM admins WHERE id=?');$account->execute([$admin]);$account=$account->fetch();
    if($account&&hash_equals(CABIT_INITIAL_PASSWORD_HASH,$account['password_hash']))cms_notice_add($admin,'security','Schimbă parola inițială','Alege o parolă proprie pentru contul de administrare.','index.php?section=settings','initial-password',false);
    $page=max(1,(int)($_GET['page']??1));$limit=in_array((int)($_GET['per_page']??20),[10,20,50],true)?(int)($_GET['per_page']??20):20;
    $where='admin_id=?';$params=[$admin];
    $kind=is_string($_GET['kind']??null)?$_GET['kind']:'';$state=is_string($_GET['state']??null)?$_GET['state']:'';$search=is_string($_GET['q']??null)?mb_substr(trim($_GET['q']),0,100):'';
    if(in_array($kind,['audit','phone','whatsapp','subscriber','security','draft','performance'],true)){$where.=' AND kind=?';$params[]=$kind;}
    if($state==='unread')$where.=' AND read_at IS NULL';elseif($state==='read')$where.=' AND read_at IS NOT NULL';
    if($search!==''){require_once __DIR__.'/../cabit-cms/audit-search.php';$db->sqliteCreateFunction('notice_contains',static fn($value,$query)=>str_contains(cms_audit_normalize((string)$value),cms_audit_normalize((string)$query))?1:0,2);$where.=" AND notice_contains(title||' '||body||' '||note,?)=1";$params[]=$search;}
    $q=$db->prepare('SELECT COUNT(*) FROM notices WHERE admin_id=?');$q->execute([$admin]);$total=(int)$q->fetchColumn();
    $q=$db->prepare('SELECT COUNT(*) FROM notices WHERE admin_id=? AND read_at IS NULL');$q->execute([$admin]);$unread=(int)$q->fetchColumn();
    $count=$db->prepare("SELECT COUNT(*) FROM notices WHERE $where");$count->execute($params);$filtered=(int)$count->fetchColumn();$page=min($page,max(1,(int)ceil($filtered/$limit)));
    $q=$db->prepare("SELECT id,kind,title,body,url,created_at,read_at,note FROM notices WHERE $where ORDER BY created_at DESC,id DESC LIMIT $limit OFFSET ".(($page-1)*$limit));$q->execute($params);
    $public=null;try{$public=cms_push_keys()['publicKey'];}catch(Throwable $error){error_log('CMS VAPID setup: '.get_class($error));}
    $heartbeat=(int)$db->query("SELECT value FROM notice_settings WHERE key='worker_heartbeat'")->fetchColumn();
    notice_response(['items'=>$q->fetchAll(),'unread'=>$unread,'total'=>$total,'page'=>$page,'filtered'=>$filtered,'perPage'=>$limit,'hasMore'=>$page*$limit<$filtered,'publicKey'=>$public,'workerReady'=>$heartbeat>time()-180,'eventDelivery'=>true]);
}catch(InvalidArgumentException|JsonException $error){if($db->inTransaction())$db->rollBack();notice_response(['error'=>$error->getMessage()],400);}
catch(Throwable $error){if($db->inTransaction())$db->rollBack();error_log('CMS notification API: '.get_class($error));notice_response(['error'=>'Nu am putut actualiza notificările. Reîncarcă pagina și încearcă din nou.'],500);}
