<?php
declare(strict_types=1);
header('Cache-Control: no-store');header('X-Robots-Tag: noindex, nofollow');
if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){http_response_code(405);header('Allow: POST');exit;}
$host=$_SERVER['HTTP_HOST']??'';$origin=$_SERVER['HTTP_ORIGIN']??'';
if(!in_array($origin,['https://'.$host,'http://'.$host],true)||($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin')!=='same-origin'){http_response_code(403);exit;}
$agent=$_SERVER['HTTP_USER_AGENT']??'';
if(($_SERVER['HTTP_DNT']??'')==='1'||($_SERVER['HTTP_SEC_GPC']??'')==='1'||preg_match('/bot|crawler|spider|preview|headless/i',$agent)){http_response_code(204);exit;}
try{
    $raw=file_get_contents('php://input',false,null,0,601);if(strlen($raw)>600)throw new InvalidArgumentException();
    $input=json_decode($raw,true,8,JSON_THROW_ON_ERROR);if(!is_array($input)||!is_string($input['slug']??null))throw new InvalidArgumentException();
    require_once __DIR__.'/cabit-cms/article-statistics.php';
    require_once __DIR__.'/cabit-cms/site-statistics.php';
    if (cms_acquisition_excluded()) { http_response_code(204); exit; }
    $kind=$input['kind']??'article';if(!in_array($kind,['article','portfolio','news'],true))throw new InvalidArgumentException();$isProject=$kind==='portfolio';
    if($isProject){require_once __DIR__.'/cabit-cms/bootstrap.php';$q=cms_db()->prepare('SELECT * FROM works WHERE slug=?');$q->execute([$input['slug']]);$work=$q->fetch();$public=$work&&cms_portfolio_visible($work);$input['slug']='portfolio--'.$input['slug'];}elseif($kind==='news'){require_once __DIR__.'/cabit-cms/bootstrap.php';require_once __DIR__.'/cabit-cms/news.php';$public=isset(cms_news_posts()[$input['slug']]);$input['slug']='news--'.$input['slug'];}else $public=cms_article_stats_public($input['slug']);
    if(!$public){http_response_code(404);exit;}
    if(cms_article_stats_record(cms_article_stats_db(),$input,$_SERVER['REMOTE_ADDR']??'',$agent)) header('X-Cabit-Measurement: recorded');
    http_response_code(204);
}catch(InvalidArgumentException|JsonException $e){http_response_code(400);}
catch(Throwable $e){error_log('CAB-IT article measurement unavailable.');http_response_code(503);}
