<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/remember-login.php';
cms_start_session();$db=cms_db();cms_resume_device($db);
header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex');
if(!cms_is_admin()){http_response_code(401);exit('Autentifică-te pentru export.');}
if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);header('Allow: GET');exit;}
$format=$_GET['format']??'';$group=$_GET['group']??'';
if(!is_string($format)||!in_array($format,['xlsx','pdf'],true)||!is_string($group)||strlen($group)>60){http_response_code(400);exit('Opțiune de export invalidă.');}
session_write_close();
try{
    require_once __DIR__.'/../cabit-cms/price-reports.php';
    $report=cms_price_report_data($db,$group);
    $bytes=$format==='pdf'?cms_price_report_pdf($report):(string)cms_price_report_excel($report);
    header('Content-Type: '.($format==='pdf'?'application/pdf':'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'));
    header('Content-Disposition: attachment; filename="CAB-IT-Preturi-'.date('Y-m-d').'.'.$format.'"');header('Content-Length: '.strlen($bytes));echo $bytes;
}catch(InvalidArgumentException $e){http_response_code(400);echo $e->getMessage();}
catch(Throwable $e){error_log('Price export: '.$e->getMessage());http_response_code(500);echo 'Raportul nu a putut fi generat. Încearcă din nou.';}
