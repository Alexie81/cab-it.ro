<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/remember-login.php';
require_once __DIR__.'/../cabit-cms/offers-public.php';
cms_start_session();$db=cms_db();cms_resume_device($db);
header('Cache-Control: private, no-store');header('X-Robots-Tag: noindex, nofollow, noarchive');header('Referrer-Policy: no-referrer');
$token=$_GET['token']??'';$path=$_GET['path']??'/';
$preview=is_string($token)?($_SESSION['offer_previews'][$token]??null):null;
if(!cms_is_admin()||!$preview||$preview['expires']<time()){http_response_code(403);echo 'Previzualizarea a expirat. Deschide-o din nou din CMS.';exit;}
$allowed=array_map(static fn($f)=>'/'.str_replace('index.html','',$f),array_keys(cabit_offer_manifest()));$allowed[]='/contact/';$allowed[]='/despre-noi/';
if(!is_string($path)||!in_array($path,$allowed,true)){http_response_code(404);exit;}
session_write_close();
$root=dirname(__DIR__);
if($path==='/'){
    $_SERVER['REQUEST_URI']='/';ob_start();require $root.'/home-news.php';$html=ob_get_clean();
}else $html=file_get_contents($root.$path.'index.html');
$payload=cabit_offer_payload($path,[$preview['item']]);$html=cabit_offer_replace_blocks($html,$payload['fragments']);
// Real page and components, but drafts stay inside the authenticated preview session.
$html=preg_replace('~<script\b[^>]*src=["\'][^"\']*(?:googletagmanager|adsbygoogle|fundingchoices)[^"\']*["\'][^>]*>.*?</script>~is','',$html);
$html=preg_replace('~<script[^>]*id="cabit-offers-state"[^>]*>.*?</script>~s','',$html);
$json=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_THROW_ON_ERROR);
$setup='<base href="'.htmlspecialchars($path,ENT_QUOTES,'UTF-8').'"><meta name="robots" content="noindex,nofollow"><link rel="stylesheet" href="/assets/css/offers.css?v=2"><script>window.__CABIT_OFFER_PREVIEW__='.$json.';window.__CABIT_OFFER_PREVIEW_PATH__='.json_encode($path).';window.__cabitTrackingInitialized=true;window.__cabitArticleEngagement=true;history.replaceState(null,"",'.json_encode($path.'?offer_preview='.$token).');</script>';
$html=preg_replace('~<head>~','<head>'.$setup,$html,1);
$safety='<script>document.addEventListener("submit",e=>{e.preventDefault();e.stopImmediatePropagation()},true);document.addEventListener("click",e=>{const a=e.target.closest("a[href]");if(!a)return;const u=new URL(a.href,location.href);if(u.origin!==location.origin){e.preventDefault();return}if(u.pathname===location.pathname&&u.hash)return;if('.json_encode($allowed).'.includes(u.pathname)){e.preventDefault();location.href="/adminpanelcabitro/offers-preview.php?token='.rawurlencode($token).'&path="+encodeURIComponent(u.pathname)}},true);</script>';
$html=str_replace('</body>',$safety.'</body>',$html);
header('Content-Type: text/html; charset=utf-8');header('Cache-Control: private, no-store');echo $html;
