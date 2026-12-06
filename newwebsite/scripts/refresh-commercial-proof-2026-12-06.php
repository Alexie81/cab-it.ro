<?php
declare(strict_types=1);
// Invoke from CLI or a short-lived authenticated deployment runner only.
if (PHP_SAPI !== 'cli' && !defined('CABIT_PROOF_RELEASE_AUTHORIZED')) { http_response_code(404); exit; }
require_once dirname(__DIR__).'/cabit-cms/bootstrap.php';
require_once dirname(__DIR__).'/cabit-cms/seo-service-document.php';

function cabit_refresh_commercial_proof(): array
{
    $root=CABIT_PUBLIC_ROOT;$db=cms_db();$lock=fopen(CABIT_STORAGE_DIR.'/.portfolio-publish.lock','c');
    if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('Publisher occupied');
    try {
        $records=[];$updated=[];
        foreach (cabit_commercial_documents($root) as $record) if ($record['url']==='https://cab-it.ro/servicii/creare-site-web/') $records[$record['url']]=$record;
        foreach (['integrari-digitale','analiza-digitala'] as $slug) {$record=cabit_seo_service_document($root,$slug);$records[$record['url']]=$record;}
        foreach (['uncle-shu','gshop-app-crm-service'] as $slug) {
            $q=$db->prepare('SELECT * FROM works WHERE slug=?');$q->execute([$slug]);$work=$q->fetch();
            if (!$work || !cms_portfolio_visible($work)) throw new RuntimeException('Published case missing: '.$slug);
            cms_generate_work($db,$work);$updated[]=$slug;
        }
        foreach (cms_portfolio_knowledge($db) as $record) if (in_array($record['url'],['https://cab-it.ro/portofoliu/uncle-shu/','https://cab-it.ro/portofoliu/gshop-app-crm-service/'],true)) $records[$record['url']]=$record;
        // Update only these five documents; preserve every editorial record and schedule.
        $file=$root.'/ai-knowledge-base.json';$data=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);$seen=[];
        foreach ($data['documents'] as &$item) if (isset($records[$item['url']??''])) {$seen[$item['url']]=true;$item=$records[$item['url']];} unset($item);
        if (count($seen)!==5) throw new RuntimeException('Expected five existing discovery documents');
        cms_write_file($file,cms_json($data));
        foreach (['llms.txt','llms-full.txt'] as $name) {
            if (!is_file($root.'/'.$name)) continue;
            $text=file_get_contents($root.'/'.$name);
            foreach ($records as $url=>$record) $text=preg_replace('~^- \[[^\n]*\]\('.preg_quote($url,'~').'\):[^\n]*~m','- ['.$record['title'].']('.$url.'): '.$record['summary'],$text);
            cms_write_file($root.'/'.$name,$text);
        }
        foreach (['sitemap.xml','sitemap-pages.xml','sitemap-projects.xml'] as $name) {
            if (!is_file($root.'/'.$name)) continue;
            $text=file_get_contents($root.'/'.$name);
            foreach ($records as $url=>$record) $text=preg_replace_callback('~<url>\s*<loc>'.preg_quote($url,'~').'</loc>.*?</url>~s',static function($m){
                return str_contains($m[0],'<lastmod>') ? preg_replace('~<lastmod>.*?</lastmod>~','<lastmod>2026-12-06</lastmod>',$m[0]) : str_replace('</loc>','</loc><lastmod>2026-12-06</lastmod>',$m[0]);
            },$text);
            cms_write_file($root.'/'.$name,$text);
        }
        return ['ok'=>true,'cases'=>$updated,'discovery_urls'=>array_keys($records),'schedule_changed'=>false];
    } finally {flock($lock,LOCK_UN);fclose($lock);}
}
if (PHP_SAPI==='cli' && realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__) echo json_encode(cabit_refresh_commercial_proof(),JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
