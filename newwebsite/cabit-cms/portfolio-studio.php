<?php
declare(strict_types=1);

/** Portfolio publication state lives with the project, never in the browser. */
function cms_portfolio_schema(PDO $db): void
{
    $columns=array_column($db->query('PRAGMA table_info(works)')->fetchAll(PDO::FETCH_ASSOC),'name');
    foreach(['state'=>"TEXT NOT NULL DEFAULT 'published'",'publish_at'=>'INTEGER NOT NULL DEFAULT 0','indexable'=>'INTEGER NOT NULL DEFAULT 1','ai_visible'=>'INTEGER NOT NULL DEFAULT 1','studio_meta'=>"TEXT NOT NULL DEFAULT '{}'",'revision'=>'INTEGER NOT NULL DEFAULT 1'] as $name=>$type)
        if(!in_array($name,$columns,true))$db->exec("ALTER TABLE works ADD COLUMN $name $type");
    $columns=array_column($db->query('PRAGMA table_info(categories)')->fetchAll(PDO::FETCH_ASSOC),'name');
    if(!in_array('default_image',$columns,true))$db->exec("ALTER TABLE categories ADD COLUMN default_image TEXT NOT NULL DEFAULT ''");
    $db->exec('CREATE TABLE IF NOT EXISTS portfolio_publication(id INTEGER PRIMARY KEY CHECK(id=1),dirty INTEGER NOT NULL DEFAULT 0)');
    $db->exec('INSERT OR IGNORE INTO portfolio_publication VALUES(1,0)');
}
function cms_portfolio_visible(array $item,?int $now=null): bool
{
    return in_array($item['state']??'published',['published','scheduled'],true)&&(int)($item['publish_at']??0)<=($now??time());
}
function cms_portfolio_rows(PDO $db,bool $indexable=false,bool $ai=false): array
{
    $rows=$db->query('SELECT w.*,c.name AS category_name FROM works w LEFT JOIN categories c ON c.id=w.category_id ORDER BY w.date_added DESC,w.id DESC')->fetchAll(PDO::FETCH_ASSOC);
    return array_values(array_filter($rows,static fn($r)=>cms_portfolio_visible($r)&&(!$indexable||$r['indexable'])&&(!$ai||$r['ai_visible'])));
}
function cms_portfolio_get(PDO $db,int $id): array
{
    $q=$db->prepare('SELECT w.*,c.name AS category_name FROM works w LEFT JOIN categories c ON c.id=w.category_id WHERE w.id=? AND w.state<>\'deleted\'');$q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
    if(!$row)throw new OutOfBoundsException('Proiectul nu mai există.');
    $row['gallery']=cms_work_images($db,$id);$row['category_ids']=array_map('intval',array_column(cms_work_categories($db,$id),'id'));
    $row['state']=cms_portfolio_visible($row)?'published':$row['state'];
    $row['seo_metadata']=$row['studio_meta'];$meta=json_decode($row['studio_meta'],true)?:[];
    $row['category']=$row['category_name']?:'Fără categorie';$row['cover_alt']=$meta['cover_alt']??'';$row['keywords']=$meta['keywords']??'';
    $row['excerpt']=$meta['excerpt']??'';$row['auto_seo_title']=$meta['auto_seo_title']??false;$row['auto_meta_description']=$meta['auto_meta_description']??false;
    $row['indexable']=(bool)$row['indexable'];$row['ai_visible']=(bool)$row['ai_visible'];
    $row['date_published']=date('c',$row['publish_at']?:time());return $row;
}
function cms_portfolio_slug_available(PDO $db,string $slug,string $original=''): bool
{
    if(strlen($slug)>150||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)||in_array($slug,['index','publication','page'],true))return false;
    $q=$db->prepare('SELECT slug FROM works WHERE slug=?');$q->execute([$slug]);$found=$q->fetchColumn();
    return $found?$found===$original:!is_dir(CABIT_PUBLIC_ROOT.'/portofoliu/'.$slug);
}
function cms_portfolio_image(string $url): string
{
    $url=trim($url);if($url!==''&&!preg_match('~^(?:/(?!/)|https://)[^\s<>"\x00-\x1f]+$~D',$url))throw new InvalidArgumentException('Folosește o imagine încărcată sau o adresă HTTPS.');return $url;
}
function cms_portfolio_normalize(PDO $db,array $input,?array $old=null,?int $now=null): array
{
    $now??=time();$text=static fn($key,$max=500)=>mb_substr(trim((string)($input[$key]??'')),0,$max);
    $title=$text('title',240);if(mb_strlen($title)<3)throw new InvalidArgumentException('Scrie un nume de proiect de minimum 3 caractere.');
    $slug=$old['slug']??cms_slug($text('slug',150)?:$title);
    if(!cms_portfolio_slug_available($db,$slug,$old['slug']??''))throw new InvalidArgumentException('Această adresă a proiectului nu este disponibilă.');
    $state=$text('state');if(!in_array($state,['draft','published','scheduled'],true))throw new InvalidArgumentException('Alege starea proiectului.');
    $publishAt=$old['publish_at']??$now;
    if($state==='scheduled'){
        $raw=$text('date_published');$d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw,new DateTimeZone('Europe/Bucharest'));
        if(!$d||$d->format('Y-m-d\TH:i')!==$raw||$d->getTimestamp()<=$now)throw new InvalidArgumentException('Alege o dată și oră viitoare, în ora României.');$publishAt=$d->getTimestamp();
    }elseif($state==='published')$publishAt=min((int)$publishAt,$now);
    $out=['title'=>$title,'slug'=>$slug,'state'=>$state,'publish_at'=>$publishAt];
    foreach(['objective','work_done','results','testimonial'] as $key){$out[$key]=cms_sanitize_html($text($key,180000));if($state!=='draft'&&$key!=='testimonial'&&mb_strlen(strip_tags($out[$key]))<20)throw new InvalidArgumentException('Completează obiectivul, implementarea și rezultatele înainte de publicare.');}
    $category=$text('category',80);$q=$db->prepare('SELECT id FROM categories WHERE name=?');$q->execute([$category]);$out['category_id']=$q->fetchColumn()?:null;
    if(!$out['category_id']&&$category!==''&&$category!=='Fără categorie')throw new InvalidArgumentException('Categoria principală s-a modificat. Alege din nou categoria proiectului.');
    $ids=array_values(array_unique(array_filter(array_map('intval',(array)($input['category_ids']??[])))));if($out['category_id'])array_unshift($ids,(int)$out['category_id']);
    $valid=array_map('intval',$db->query('SELECT id FROM categories')->fetchAll(PDO::FETCH_COLUMN));foreach($ids as $id)if(!in_array($id,$valid,true))throw new InvalidArgumentException('O categorie selectată nu mai există.');$out['category_ids']=array_values(array_unique($ids));
    $plain=trim(preg_replace('/\s+/u',' ',html_entity_decode(strip_tags($out['objective'].' '.$out['work_done'].' '.$out['results']),ENT_QUOTES|ENT_HTML5,'UTF-8'))??'');
    $out['seo_title']=!empty($input['auto_seo_title'])?mb_substr($title.' · Studiu de caz CAB-IT',0,80):$text('seo_title',100);
    $out['meta_description']=!empty($input['auto_meta_description'])?mb_substr($plain?:$title,0,160):$text('meta_description',300);
    if($state!=='draft'&&(mb_strlen($out['seo_title'])<3||mb_strlen($out['meta_description'])<30))throw new InvalidArgumentException('Completează titlul și descrierea SEO.');
    $out['cover_image']=cms_portfolio_image($text('cover_image',2000));$out['external_url']=$text('external_url',2000);
    if($out['external_url']!==''&&(!filter_var($out['external_url'],FILTER_VALIDATE_URL)||!in_array(strtolower(parse_url($out['external_url'],PHP_URL_SCHEME)??''),['http','https'],true)))throw new InvalidArgumentException('Adresa website-ului trebuie să înceapă cu https:// sau http://.');
    $out['date_added']=$text('date_added')?:date('Y-m-d');$date=DateTimeImmutable::createFromFormat('!Y-m-d',$out['date_added']);if(!$date||$date->format('Y-m-d')!==$out['date_added'])throw new InvalidArgumentException('Data proiectului nu este validă.');
    $out['indexable']=!empty($input['indexable'])?1:0;$out['ai_visible']=!empty($input['ai_visible'])?1:0;
    $out['studio_meta']=json_encode(['cover_alt'=>$text('cover_alt',240),'keywords'=>$text('keywords'),'excerpt'=>$text('excerpt'),'auto_seo_title'=>!empty($input['auto_seo_title']),'auto_meta_description'=>!empty($input['auto_meta_description'])],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $gallery=$input['gallery']??[];if(!is_array($gallery)||count($gallery)>40)throw new InvalidArgumentException('Poți adăuga cel mult 40 de imagini în galerie.');$out['gallery']=[];
    foreach($gallery as $image){if(!is_array($image))throw new InvalidArgumentException('Imagine invalidă.');$path=cms_portfolio_image((string)($image['path']??''));if($path!=='')$out['gallery'][]=['path'=>$path,'alt_text'=>mb_substr(trim((string)($image['alt_text']??'')),0,240)];}return $out;
}
function cms_portfolio_save(PDO $db,array $input): array
{
    $db->beginTransaction();try{
        $id=(int)($input['id']??0);$old=$id?cms_portfolio_get($db,$id):null;
        if($old&&(int)$old['revision']!==(int)($input['revision']??0))throw new UnexpectedValueException('Proiectul a fost modificat între timp. Redeschide-l înainte de salvare.');
        $row=cms_portfolio_normalize($db,$input,$old);$gallery=$row['gallery'];$ids=$row['category_ids'];unset($row['gallery'],$row['category_ids']);$row['updated_at']=date('c');$row['revision']=($old['revision']??0)+1;
        if($old){$q=$db->prepare('UPDATE works SET '.implode(',',array_map(fn($k)=>$k.'=?',array_keys($row))).' WHERE id=?');$q->execute([...array_values($row),$id]);}
        else{$row['created_at']=$row['updated_at'];$q=$db->prepare('INSERT INTO works('.implode(',',array_keys($row)).') VALUES('.implode(',',array_fill(0,count($row),'?')).')');$q->execute(array_values($row));$id=(int)$db->lastInsertId();}
        $db->prepare('DELETE FROM work_images WHERE work_id=?')->execute([$id]);$q=$db->prepare('INSERT INTO work_images(work_id,path,alt_text,sort_order) VALUES(?,?,?,?)');foreach($gallery as $n=>$image)$q->execute([$id,$image['path'],$image['alt_text'],$n]);
        $db->prepare('DELETE FROM work_categories WHERE work_id=?')->execute([$id]);$q=$db->prepare('INSERT INTO work_categories(work_id,category_id) VALUES(?,?)');foreach($ids as $cid)$q->execute([$id,$cid]);
        $db->exec('UPDATE portfolio_publication SET dirty=1');$db->commit();return cms_portfolio_get($db,$id);
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function cms_portfolio_delete(PDO $db,int $id,int $revision): void
{
    $q=$db->prepare("UPDATE works SET state='deleted',revision=revision+1,updated_at=? WHERE id=? AND revision=? AND state<>'deleted'");$q->execute([date('c'),$id,$revision]);if(!$q->rowCount())throw new UnexpectedValueException('Proiectul s-a modificat. Reîncarcă lista.');$db->exec('UPDATE portfolio_publication SET dirty=1');
}
function cms_portfolio_effective(PDO $db,array $item): array
{
    if(empty($item['cover_image'])&&!empty($item['category_id'])){$q=$db->prepare('SELECT default_image FROM categories WHERE id=?');$q->execute([$item['category_id']]);$item['cover_image']=$q->fetchColumn()?:'';}
    if(empty($item['cover_image']))$item['cover_image']='/assets/img/brand/cab-it-expert-preview-v1.jpg';$meta=json_decode($item['studio_meta']??'{}',true)?:[];$item['excerpt']=trim($meta['excerpt']??'')?:($item['meta_description']??'');return $item;
}
/** Retriable derived-file publishing. Private/due states are enforced at every public request. */
function cms_portfolio_sync(PDO $db): void
{
    $due=$db->query("SELECT 1 FROM works WHERE state='scheduled' AND publish_at<=".time().' LIMIT 1')->fetchColumn();
    if(!$due&&!$db->query('SELECT dirty FROM portfolio_publication WHERE id=1')->fetchColumn())return;
    $lock=fopen(CABIT_STORAGE_DIR.'/.portfolio-publish.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Publicarea este ocupată.');
    try{
        $db->exec("UPDATE works SET state='published' WHERE state='scheduled' AND publish_at<=".time());
        $db->exec('UPDATE portfolio_publication SET dirty=1');
        $version=(int)$db->query('PRAGMA data_version')->fetchColumn();
        foreach($db->query('SELECT * FROM works')->fetchAll(PDO::FETCH_ASSOC) as $work){if(cms_portfolio_visible($work))cms_generate_work($db,cms_portfolio_effective($db,$work));else cms_remove_generated_page('portofoliu',$work['slug']);}
        cms_update_portfolio_index($db);cms_update_sitemap($db);
        // A concurrent save must leave another publishing pass pending.
        $db->beginTransaction();if($version===(int)$db->query('PRAGMA data_version')->fetchColumn())$db->exec('UPDATE portfolio_publication SET dirty=0');$db->commit();
    }finally{if($db->inTransaction())$db->rollBack();flock($lock,LOCK_UN);fclose($lock);}
}
function cms_portfolio_knowledge(PDO $db): array
{
    return array_map(static fn($w)=>['id'=>'cab-it-project-'.$w['slug'],'type'=>'case-study','url'=>CABIT_SITE_URL.'/portofoliu/'.$w['slug'].'/','title'=>$w['title'],'summary'=>$w['meta_description'],'content'=>cms_portfolio_search_text($w),'keywords'=>cms_portfolio_topics($w),'cluster'=>$w['category_name']?:'Studiu de caz','updated'=>cms_work_lastmod($w)],cms_portfolio_rows($db,true,true));
}
function cms_portfolio_topics(array $work): array
{
    $meta=json_decode($work['studio_meta']??'{}',true)?:[];
    return array_values(array_unique(array_filter(array_map('trim',array_merge(cms_work_seo_topics($work['slug']),explode(',',$meta['keywords']??''))))));
}
function cms_portfolio_search_text(array $work): string
{
    $html=implode(' ',[$work['objective'],$work['work_done'],$work['results'],cms_project_case_evidence_markup(cms_project_case_evidence($work['slug'])),cms_work_detail_sections($work),cms_work_faq_markup($work['slug']),implode(' ',cms_portfolio_topics($work))]);
    return trim(preg_replace('/\s+/u',' ',html_entity_decode(strip_tags(str_replace('><','> <',$html)),ENT_QUOTES|ENT_HTML5,'UTF-8'))??'');
}

/** Replace stale indexed case studies before the assistant ranks its candidates. */
function cms_portfolio_assistant_rows(array $rows,?PDO $db=null): array
{
    $rows=array_values(array_filter($rows,static fn($r)=>!str_starts_with((string)($r['url']??''),CABIT_SITE_URL.'/portofoliu/')));
    foreach(cms_portfolio_knowledge($db??cms_db()) as $work)$rows[]=['title'=>$work['title'],'heading'=>$work['title'],'description'=>$work['summary'],'content'=>$work['content'],'url'=>$work['url'],'source_type'=>'cab_it_project','priority'=>90,'editorial_recommendation'=>true];
    return $rows;
}
