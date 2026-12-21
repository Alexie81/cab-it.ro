<?php
declare(strict_types=1);
require_once __DIR__.'/editorial-publication.php';

function cms_editorial_revision(array $post): string
{
    return hash('sha256',json_encode($post,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
}

function cms_editorial_record(string $slug,string $directory=CABIT_EDITORIAL_DIR): ?array
{
    if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug))return null;
    $schedule=json_decode((string)file_get_contents($directory.'/schedule.json'),true,512,JSON_THROW_ON_ERROR);
    foreach($schedule as $post){
        if($post['slug']!==$slug)continue;
        if(isset($post['record']))return $post['record']+['editorial_slug'=>$slug,'editorial_revision'=>cms_editorial_revision($post)];
        $html=(string)file_get_contents($directory.'/articles/'.$slug.'.html');
        $document=new DOMDocument('1.0','UTF-8');$previous=libxml_use_internal_errors(true);
        try{$document->loadHTML('<?xml encoding="utf-8" ?>'.$html,LIBXML_NONET);}finally{libxml_clear_errors();libxml_use_internal_errors($previous);}
        $xpath=new DOMXPath($document);$body=$xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," cabit-article-content ")]')->item(0);
        if(!$body)throw new RuntimeException('Conținutul articolului nu a putut fi încărcat.');
        $content='';foreach($body->childNodes as $child)$content.=$document->saveHTML($child);
        $s=$post['search'];
        return ['id'=>0,'slug'=>$slug,'title'=>$s['title'],'seo_title'=>$xpath->query('//title')->item(0)?->textContent??$s['title'],
            'excerpt'=>$s['excerpt']??$s['description'],'meta_description'=>$s['description'],'cover_image'=>$s['image']??'',
            'date_published'=>$s['date'],'created_at'=>$s['date'],'updated_at'=>$post['knowledge']['updated']??$s['date'],'content'=>$content,
            'seo_metadata'=>json_encode(['cluster'=>$s['cluster'],'primary_keyword'=>$s['keywords'][0]??'', 'secondary_keywords'=>$s['keywords']??[], 'image_alt'=>$s['image_alt']??$s['title']],JSON_UNESCAPED_UNICODE),
            'editorial_slug'=>$slug,'editorial_revision'=>cms_editorial_revision($post)];
    }
    return null;
}

/** All public discovery feeds use this same record; future dates remain private. */
function cms_editorial_updated_post(array $post,array $record,string $namespace='blog'): array
{
    $date=new DateTimeImmutable($record['date_published']);$iso=$date->format('c');$slug=$post['slug'];
    $url='https://cab-it.ro/'.$namespace.'/'.$slug.'/';$plain=html_entity_decode(strip_tags($record['content']),ENT_QUOTES|ENT_HTML5,'UTF-8');
    $post['publish_at']=$date->getTimestamp();$post['rss_date']=$date->format(DATE_RSS);
    $post['search']=array_replace($post['search'],['title'=>$record['title'],'description'=>$record['meta_description'],'excerpt'=>$record['excerpt'],'date'=>$iso,'date_label'=>$date->format('d.m.Y'),'image'=>$record['cover_image'],'search_text'=>mb_substr($plain,0,1600),'direct_answer'=>$record['excerpt']]);
    $post['knowledge']=array_replace($post['knowledge'],['title'=>$record['title'],'summary'=>$record['meta_description'],'published'=>$iso,'updated'=>$record['updated_at'],'content'=>$plain,'direct_answer'=>$record['excerpt']]);
    $xml=static fn($v)=>htmlspecialchars($v,ENT_QUOTES|ENT_XML1,'UTF-8');
    $post['rss']='<item><title>'.$xml($record['title']).'</title><link>'.$xml($url).'</link><guid isPermaLink="true">'.$xml($url).'</guid><pubDate>'.$post['rss_date'].'</pubDate><description>'.$xml($record['meta_description']).'</description></item>';
    $post['sitemap']='  <url><loc>'.$xml($url).'</loc><lastmod>'.$xml($record['updated_at']).'</lastmod></url>';
    $post['llms']='- ['.str_replace(["\n",']'],[' ',''],$record['title']).']('.$url.'): '.str_replace(["\n","\r"],' ',$record['meta_description']);
    unset($record['editorial_slug'],$record['editorial_revision']);$post['record']=$record;
    return cabit_public_post($post);
}

function cms_editorial_replace(string $path,string $value): void
{
    $tmp=tempnam(dirname($path),'.cms-');if($tmp===false)throw new RuntimeException('Nu pot pregăti salvarea.');
    try{if(file_put_contents($tmp,$value,LOCK_EX)!==strlen($value)||!rename($tmp,$path))throw new RuntimeException('Salvarea nu a putut fi finalizată.');}
    finally{if(is_file($tmp))unlink($tmp);}
}

/** Revision checked under a shared writer lock; rollback restores page and calendar. */
function cms_editorial_change(string $slug,string $revision,?array $record,?string $page,string $directory=CABIT_EDITORIAL_DIR): void
{
    if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug))throw new InvalidArgumentException('Articol invalid.');
    $lock=fopen($directory.'/.cms-write.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Calendarul nu este disponibil pentru salvare.');
    try{
        $schedulePath=$directory.'/schedule.json';$before=(string)file_get_contents($schedulePath);$schedule=json_decode($before,true,512,JSON_THROW_ON_ERROR);$index=null;
        foreach($schedule as $i=>$post)if($post['slug']===$slug){$index=$i;break;}
        if($index===null)throw new RuntimeException('Articolul nu mai există. Reîncarcă lista.');
        if(!hash_equals(cms_editorial_revision($schedule[$index]),$revision))throw new RuntimeException('Articolul a fost modificat între timp. Reîncarcă-l înainte de salvare.');
        $pagePath=$directory.'/articles/'.$slug.'.html';$oldPage=(string)file_get_contents($pagePath);
        if($record!==null){
            if($record['slug']!==$slug||$page===null)throw new InvalidArgumentException('Adresa articolului din calendar nu poate fi schimbată aici.');
            $schedule[$index]=cms_editorial_updated_post($schedule[$index],$record);
        }else{array_splice($schedule,$index,1);}
        usort($schedule,static fn($a,$b)=>$a['publish_at']<=>$b['publish_at']);
        $encoded=json_encode($schedule,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        $history=$directory.'/.cms-history';if(!is_dir($history)&&!mkdir($history,0700,true))throw new RuntimeException('Nu pot păstra versiunea anterioară.');
        $backup=$history.'/'.$slug.'-'.$revision;
        if(file_put_contents($backup.'.json',$before,LOCK_EX)===false||file_put_contents($backup.'.html',$oldPage,LOCK_EX)===false)throw new RuntimeException('Nu pot păstra versiunea anterioară.');
        try{
            if($record!==null)cms_editorial_replace($pagePath,$page);
            cms_editorial_replace($schedulePath,$encoded);
            if($record===null&&!unlink($pagePath))throw new RuntimeException('Fișierul articolului nu a putut fi șters.');
        }catch(Throwable $e){cms_editorial_replace($pagePath,$oldPage);cms_editorial_replace($schedulePath,$before);throw $e;}
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
