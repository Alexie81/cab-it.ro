<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/remember-login.php';
require_once __DIR__.'/../cabit-cms/notifications.php';
require_once __DIR__.'/../cabit-cms/performance-reports.php';
require_once __DIR__.'/../cabit-cms/article-statistics.php';
cms_start_session();$cms=cms_db();cms_resume_device($cms);
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');header('X-Robots-Tag: noindex, nofollow');
if(!cms_is_admin()){http_response_code(401);echo json_encode(['error'=>'Autentifică-te din nou.']);exit;}
try{
 $db=cms_notice_db();cms_performance_schema($db);$admin=(int)$_SESSION['admin_id'];
 $db->prepare('INSERT OR IGNORE INTO performance_preferences VALUES(?,1,?)')->execute([$admin,time()]);
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if(!hash_equals(cms_csrf(),(string)($_SERVER['HTTP_X_CSRF_TOKEN']??''))){http_response_code(403);echo json_encode(['error'=>'Reîncarcă pagina înainte de salvare.']);exit;}
  $input=json_decode(file_get_contents('php://input',false,null,0,1025),true,4,JSON_THROW_ON_ERROR);
  if(!is_bool($input['enabled']??null))throw new InvalidArgumentException('Preferință invalidă.');
  $db->prepare('UPDATE performance_preferences SET enabled=?,enabled_at=CASE WHEN enabled=0 AND ?=1 THEN ? ELSE enabled_at END WHERE admin_id=?')->execute([(int)$input['enabled'],(int)$input['enabled'],time(),$admin]);echo json_encode(['ok'=>true]);exit;
 }
 if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit;}
 $q=$db->prepare('SELECT enabled FROM performance_preferences WHERE admin_id=?');$q->execute([$admin]);$enabled=(bool)$q->fetchColumn();
 $reports=$db->query('SELECT period_end,created_at FROM performance_reports ORDER BY period_end DESC LIMIT 52')->fetchAll();
 $key=(string)($_GET['report']??'preview');$preview=$key==='preview';
 if($preview){$until=(new DateTimeImmutable('today',new DateTimeZone('Europe/Bucharest')))->modify('-1 day');$report=cms_performance_build(cms_article_stats_db(),cms_performance_catalog($cms),$until);}
 else{if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$key))throw new InvalidArgumentException('Raport invalid.');$q=$db->prepare('SELECT payload FROM performance_reports WHERE period_end=?');$q->execute([$key]);$raw=$q->fetchColumn();if(!$raw){http_response_code(404);echo json_encode(['error'=>'Raportul nu este disponibil.']);exit;}$report=json_decode($raw,true,512,JSON_THROW_ON_ERROR);}
 echo json_encode(['report'=>$report,'preview'=>$preview,'enabled'=>$enabled,'reports'=>$reports],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(InvalidArgumentException|JsonException $e){http_response_code(400);echo json_encode(['error'=>$e->getMessage()]);}
catch(Throwable $e){error_log('Performance report: '.$e->getMessage());http_response_code(500);echo json_encode(['error'=>'Raportul nu s-a putut încărca. Încearcă din nou.']);}
