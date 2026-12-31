<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/buyer-pages.php';
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/quote-links.php';
header('Cache-Control: public, max-age=0, must-revalidate');
if(!in_array($_SERVER['REQUEST_METHOD']??'GET',['GET','HEAD'],true)){http_response_code(405);header('Allow: GET, HEAD');exit;}
try{
 $db=cms_db();cms_portfolio_sync($db);$path=parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);
 if($path==='/portofoliu/'||$path==='/portofoliu'){$html=file_get_contents(__DIR__.'/index.html');}
 elseif(preg_match('~^/portofoliu/([a-z0-9-]+)/?$~D',$path,$m)){
  $q=$db->prepare('SELECT * FROM works WHERE slug=?');$q->execute([$m[1]]);$work=$q->fetch();
  if($work&&cms_portfolio_visible($work)&&!str_ends_with($path,'/')){header('Location: /portofoliu/'.$work['slug'].'/',true,301);exit;}
  if(!$work||!cms_portfolio_visible($work)){http_response_code(404);header('X-Robots-Tag: noindex');header('Cache-Control: no-store');$html=file_get_contents(__DIR__.'/../404/index.html');}
  else{if(!$work['indexable'])header('X-Robots-Tag: noindex, follow');$html=cabit_quote_links(cms_work_page($db,$work),$path);}
 }else{http_response_code(404);exit;}
 header('Content-Type: text/html; charset=utf-8');if(($_SERVER['REQUEST_METHOD']??'GET')!=='HEAD')echo http_response_code()===404 || (isset($work) && !$work['indexable'])
     ? $html : cabit_render_search_page($html,rtrim($path,'/').'/');
}catch(Throwable $e){error_log('Portfolio publication: '.$e->getMessage());http_response_code(503);header('Retry-After: 60');echo 'Pagina este temporar indisponibilă.';}
