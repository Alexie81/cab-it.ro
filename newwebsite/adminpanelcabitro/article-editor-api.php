<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/article-sources.php';
require_once __DIR__.'/../cabit-cms/remember-login.php';
require_once __DIR__.'/../cabit-cms/article-writer.php';
cms_start_session();$db=cms_db();cms_resume_device($db);
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex, nofollow');
if(!cms_is_admin()){http_response_code(401);echo json_encode(['error'=>'Autentifică-te din nou.']);exit;}
try{
    $method=$_SERVER['REQUEST_METHOD']??'GET';
    if($method==='GET'){
        if (isset($_GET['conversions'])) {
            require_once __DIR__.'/../cabit-cms/article-statistics.php';
            require_once __DIR__.'/../cabit-cms/article-conversions.php';
            require_once __DIR__.'/../cabit-cms/articles-list.php';
            $period = $_GET['period'] ?? '30';
            if (!in_array($period, ['7','30','90'], true)) throw new InvalidArgumentException('Interval invalid.');
            $summary = cms_conversion_summary(cms_article_stats_db(), cms_article_library($db), (int)$period);
            echo json_encode($summary, JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
            exit;
        }
        if(isset($_GET['check_slug'])){
            if(!is_string($_GET['check_slug'])||!is_string($_GET['original']??''))throw new InvalidArgumentException('Adresă invalidă.');
            echo json_encode(['available'=>cms_writer_slug_available($db,$_GET['check_slug'],$_GET['original']??'')]);exit;
        }
        $slug=$_GET['slug']??'';if(!is_string($slug))throw new InvalidArgumentException('Articol invalid.');
        if(isset($_GET['stats'])){
            $item=cms_writer_get($db,$slug);require_once __DIR__.'/../cabit-cms/article-statistics.php';
            echo json_encode(['title'=>$item['title'],'slug'=>$slug,'report'=>cms_article_stats_report(cms_article_stats_db(),$slug,$_GET)],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;
        }
        if(isset($_GET['preview'])){
            $item=cms_writer_get($db,$slug);header('Content-Type: text/html; charset=utf-8');
            $html=cms_article_page(cabit_article_category_cover($item,$db));
            $html=cabit_article_sources_view(preg_replace('~<script\b[^>]*>.*?</script>~is','',$html));
            echo str_replace('<head>','<head><base href="/blog/'.cms_e($slug).'/"><meta name="robots" content="noindex, nofollow">',$html);exit;
        }
        $response=['categories'=>cms_writer_categories($db)];
        if($slug!=='')$response['item']=cms_writer_get($db,$slug);
        elseif(isset($_GET['id'])){$q=$db->prepare('SELECT slug FROM articles WHERE id=?');$q->execute([(int)$_GET['id']]);$found=$q->fetchColumn();if(!$found)throw new OutOfBoundsException('Articol inexistent.');$response['item']=cms_writer_get($db,$found);}
        if(isset($_GET['draft'])&&is_string($_GET['draft'])){$q=cms_notice_db()->prepare('SELECT fields FROM article_drafts WHERE draft_key=? AND admin_id=?');$q->execute([$_GET['draft'],(int)$_SESSION['admin_id']]);$fields=$q->fetchColumn();if($fields)$response['recovery']=json_decode($fields,true);}
        echo json_encode($response,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;
    }
    if($method!=='POST'){http_response_code(405);header('Allow: GET, POST');exit;}
    if(!hash_equals(cms_csrf(),(string)($_SERVER['HTTP_X_CSRF_TOKEN']??''))){http_response_code(403);echo json_encode(['error'=>'Sesiunea formularului a expirat. Reîncarcă pagina.']);exit;}
    if(isset($_FILES['image'])){
        $path=cms_upload($_FILES['image'],'blog');echo json_encode(['ok'=>true,'url'=>$path],JSON_UNESCAPED_UNICODE);exit;
    }
    $raw=file_get_contents('php://input',false,null,0,750001);if(strlen($raw)>750000)throw new InvalidArgumentException('Articolul depășește dimensiunea acceptată.');
    $input=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($input))throw new InvalidArgumentException('Date invalide.');
    foreach($input as $key=>$value)if(!is_scalar($value)&&$value!==null)throw new InvalidArgumentException('Câmp invalid.');
    $action=$input['action']??'save';
    if(str_starts_with($action,'category_'))$result=['categories'=>cms_writer_category_change($db,$input)];
    elseif($action==='delete'){cms_writer_delete($db,(string)($input['slug']??''),(string)($input['revision']??''));$result=[];}
    elseif($action==='preview'){
        $old=empty($input['original_slug'])?null:cms_writer_get($db,(string)$input['original_slug']);
        $item=cms_writer_normalize(array_replace($input,['state'=>'draft']),$old);
        $html=cms_article_page(cabit_article_category_cover($item,$db));
        $html=cabit_article_sources_view(preg_replace('~<script\b[^>]*>.*?</script>~is','',$html));
        $result=['html'=>str_replace('<head>','<head><base href="/blog/'.cms_e($item['slug']).'/"><meta name="robots" content="noindex, nofollow">',$html)];
    }
    elseif($action==='save')$result=['item'=>cms_writer_save($db,$input)];
    else throw new InvalidArgumentException('Acțiune necunoscută.');
    echo json_encode(['ok'=>true]+$result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(OutOfBoundsException $e){http_response_code(404);echo json_encode(['error'=>$e->getMessage()]);}
catch(UnexpectedValueException $e){http_response_code(409);echo json_encode(['error'=>$e->getMessage()]);}
catch(InvalidArgumentException|JsonException $e){http_response_code(400);echo json_encode(['error'=>$e->getMessage()]);}
catch(Throwable $e){error_log('Article writer: '.$e->getMessage());http_response_code(500);echo json_encode(['error'=>'Salvarea nu a putut fi finalizată. Conținutul rămâne în editor.']);}
