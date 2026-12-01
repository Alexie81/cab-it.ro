<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
require_once dirname(__DIR__).'/cabit-cms/seo-service-document.php';
$root=dirname(__DIR__);$file=$root.'/ai-knowledge-base.json';$data=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
$records=[];foreach(['optimizare-conversii','analiza-digitala'] as $slug){$record=cabit_seo_service_document($root,$slug);$records[$record['url']]=$record;}
foreach($data['documents'] as &$item){if(isset($records[$item['url']??'']))$item=$records[$item['url']];}unset($item);
file_put_contents($file,json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR));
file_put_contents($file.'.gz',gzencode(file_get_contents($file),9));
$llms=file_get_contents($root.'/llms.txt');
foreach($records as $url=>$record){$llms=preg_replace('~^- \[[^\n]*\]\('.preg_quote($url,'~').'\):[^\n]*~m','- ['.$record['title'].']('.$url.'): '.$record['summary'],$llms);}
file_put_contents($root.'/llms.txt',$llms);file_put_contents($root.'/llms.txt.gz',gzencode($llms,9));
echo "Updated the two service records from their public HTML.\n";
