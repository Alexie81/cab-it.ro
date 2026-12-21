<?php
declare(strict_types=1);
require_once __DIR__.'/editorial-admin.php';

/** Article categories are deliberately separate from portfolio categories. */
function cms_writer_categories(PDO $db): array
{
    $existed=(bool)$db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='article_categories'")->fetchColumn();
    $db->exec('CREATE TABLE IF NOT EXISTS article_categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL UNIQUE, updated_at TEXT NOT NULL)');
    $columns=array_column($db->query('PRAGMA table_info(article_categories)')->fetchAll(PDO::FETCH_ASSOC),'name');
    if(!in_array('default_image',$columns,true))$db->exec("ALTER TABLE article_categories ADD COLUMN default_image TEXT NOT NULL DEFAULT ''");
    if(!$existed){$insert=$db->prepare('INSERT OR IGNORE INTO article_categories(name,updated_at) VALUES(?,?)');foreach(['Ghid CAB-IT Expert','Creare website','Magazine online','SEO','Promovare online','Automatizări și AI'] as $name)$insert->execute([$name,date('c')]);}
    $db->exec('CREATE TABLE IF NOT EXISTS article_writer_settings (name TEXT PRIMARY KEY, value TEXT NOT NULL)');
    if(!$db->query("SELECT value FROM article_writer_settings WHERE name='categories_imported'")->fetchColumn()){
        $insert=$db->prepare('INSERT OR IGNORE INTO article_categories(name,updated_at) VALUES(?,?)');
        foreach($db->query('SELECT seo_metadata FROM articles') as $article){
            $meta=json_decode((string)($article['seo_metadata']??'{}'),true)?:[];$name=trim((string)($meta['cluster']??''));
            if(mb_strlen($name)>=2&&mb_strlen($name)<=80)$insert->execute([$name,date('c')]);
        }
        $db->exec("INSERT OR IGNORE INTO article_writer_settings(name,value) VALUES('categories_imported','1')");
    }
    return $db->query('SELECT * FROM article_categories ORDER BY name COLLATE NOCASE')->fetchAll(PDO::FETCH_ASSOC);
}

function cms_writer_category_change(PDO $db,array $input): array
{
    cms_writer_categories($db);
    $id=(int)($input['id']??0);$name=trim((string)($input['name']??''));$image=trim((string)($input['default_image']??''));
    if($image!==''&&!preg_match('~^(?:/(?!/)|https://)[^\s<>"\x00-\x1f]+$~D',$image))throw new InvalidArgumentException('Imaginea categoriei trebuie încărcată sau să aibă o adresă HTTPS.');
    if(($input['action']??'')==='category_delete'){
        $q=$db->prepare('DELETE FROM article_categories WHERE id=?');$q->execute([$id]);
    }else{
        if(mb_strlen($name)<2||mb_strlen($name)>80)throw new InvalidArgumentException('Categoria trebuie să aibă între 2 și 80 de caractere.');
        $check=$db->prepare('SELECT id FROM article_categories WHERE name=? AND id<>?');$check->execute([$name,$id]);if($check->fetchColumn())throw new InvalidArgumentException('Există deja o categorie cu acest nume.');
        $q=$db->prepare($id?'UPDATE article_categories SET name=?,updated_at=?,default_image=? WHERE id=?':'INSERT INTO article_categories(name,updated_at,default_image) VALUES(?,?,?)');
        $args=[$name,date('c'),$image];if($id)$args[]=$id;$q->execute($args);
    }
    return cms_writer_categories($db);
}

function cms_writer_get(PDO $db,string $slug,string $directory=CABIT_EDITORIAL_DIR): array
{
    if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug))throw new InvalidArgumentException('Adresă de articol invalidă.');
    $schedule=cabit_editorial_schedule($directory);
    foreach($schedule as $post)if($post['slug']===$slug){
        if(($post['state']??'')==='deleted')throw new OutOfBoundsException('Articolul a fost șters.');
        $record=cms_editorial_record($slug,$directory);
        $record['revision']=cms_editorial_revision($post);
        $record['state']=($post['state']??'published')==='draft'?'draft':((int)$post['publish_at']>time()?'scheduled':'published');
        $record['indexable']=$post['indexable']??true;$record['ai_visible']=$post['ai_visible']??true;
        return $record;
    }
    $q=$db->prepare('SELECT * FROM articles WHERE slug=?');$q->execute([$slug]);$record=$q->fetch(PDO::FETCH_ASSOC);
    if(!$record)throw new OutOfBoundsException('Articolul nu există.');
    $record['revision']=cms_editorial_revision($record);$record['state']='published';$record['indexable']=true;$record['ai_visible']=true;
    return $record;
}

function cms_writer_plain(string $html): string
{
    return trim(preg_replace('/\s+/u',' ',html_entity_decode(strip_tags(preg_replace('~</(?:p|h[2-4]|li|div|section|blockquote)>~i',' $0',$html)),ENT_QUOTES|ENT_HTML5,'UTF-8'))??'');
}

/** Read-only availability check; saving repeats this check under the publication lock. */
function cms_writer_slug_available(PDO $db,string $slug,string $original='',string $directory=CABIT_EDITORIAL_DIR,string $namespace='blog'): bool
{
    if(strlen($slug)>180||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug))return false;
    if($original===$slug){cms_writer_get($db,$original,$directory);return true;}
    if(in_array($slug,['arhiva','page','index','publication','archive','politica-editoriala','feed'],true))return false;
    foreach(cabit_editorial_schedule($directory) as $post)if($post['slug']===$slug)return false;
    $q=$db->prepare('SELECT 1 FROM articles WHERE slug=?');$q->execute([$slug]);
    return !$q->fetchColumn()&&!is_dir(CABIT_PUBLIC_ROOT.'/'.$namespace.'/'.$slug);
}

function cms_writer_normalize(array $input,?array $old=null,?int $now=null): array
{
    $now??=time();$text=static fn(string $key,int $max=1000):string=>mb_substr(trim((string)($input[$key]??'')),0,$max);
    $state=$text('state');if(!in_array($state,['draft','published','scheduled'],true))throw new InvalidArgumentException('Alege ciornă, publicare sau programare.');
    $title=$text('title',240);if(mb_strlen($title)<3)throw new InvalidArgumentException('Scrie un titlu de minimum 3 caractere.');
    $slug=$old['slug']??cms_slug($text('slug',180)?:$title);
    if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug))throw new InvalidArgumentException('Adresa articolului nu este validă.');
    $content=cms_sanitize_html($text('content',500000));$plain=cms_writer_plain($content);
    if($state!=='draft'&&mb_strlen($plain)<30)throw new InvalidArgumentException('Adaugă conținutul articolului înainte de publicare sau programare.');
    $zone=new DateTimeZone('Europe/Bucharest');$date=(new DateTimeImmutable('@'.$now))->setTimezone($zone);
    if($state==='scheduled'){
        $value=$text('date_published',30);$date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,$zone);
        if(!$date||$date->format('Y-m-d\TH:i')!==$value||$date->getTimestamp()<=$now)throw new InvalidArgumentException('Alege o dată și o oră viitoare, în ora României.');
    }elseif($state==='published'&&($old['state']??'')==='published'){$date=new DateTimeImmutable($old['date_published']);}
    $meta=$old?cms_article_metadata($old):[];
    // Imported articles can carry questions from an earlier version of the body.
    // Only keep structured answers that readers can still find in the new text.
    if (isset($meta['faqs']) && is_array($meta['faqs'])) {
        $meta['faqs'] = array_values(array_filter($meta['faqs'], static function ($pair) use ($plain): bool {
            if (!is_array($pair) || !is_string($pair['q'] ?? null) || !is_string($pair['a'] ?? null)) return false;
            $question = cms_writer_plain($pair['q']);
            $answer = cms_writer_plain($pair['a']);
            return $question !== '' && $answer !== ''
                && str_contains($plain, $question) && str_contains($plain, $answer);
        }));
    }
    $autoTitle=($input['auto_seo_title']??true)===true;$autoDescription=($input['auto_meta_description']??true)===true;
    $meta['cluster']=$text('category',80)?:'Ghid CAB-IT Expert';$meta['image_alt']=$text('cover_alt',240)?:$title;
    $keywords=array_values(array_filter(array_map('trim',explode(',',$text('keywords',500)))));
    $meta['primary_keyword']=$keywords[0]??'';$meta['secondary_keywords']=array_slice($keywords,1,15);
    $meta['writer']=['auto_seo_title'=>$autoTitle,'auto_meta_description'=>$autoDescription,'auto_excerpt'=>$text('excerpt',500)===''];
    $cover=$text('cover_image',1000);
    if($cover!==''&&!preg_match('~^(?:/(?!/)|https://)[^\s<>"\x00-\x1f]+$~D',$cover))throw new InvalidArgumentException('Imaginea trebuie încărcată sau să aibă o adresă HTTPS validă.');
    $record=array_replace($old??[],['id'=>$old['id']??0,'slug'=>$slug,'title'=>$title,'content'=>$content,
        'seo_title'=>$autoTitle?cabit_editorial_excerpt($title,60):$text('seo_title',100),
        'meta_description'=>$autoDescription?cabit_editorial_excerpt($plain?:$title,160):$text('meta_description',300),
        'excerpt'=>$text('excerpt',500)?:cabit_editorial_excerpt($plain,220),'cover_image'=>$cover,
        'date_published'=>$date->format('c'),'created_at'=>$old['created_at']??date('c',$now),'updated_at'=>date('c',$now),
        'seo_metadata'=>json_encode($meta,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'state'=>$state,
        'indexable'=>($input['indexable']??true)===true,'ai_visible'=>($input['ai_visible']??true)===true]);
    if($record['seo_title']===''||$record['meta_description']==='')throw new InvalidArgumentException('Completează titlul și descrierea SEO sau activează generarea automată.');
    unset($record['revision'],$record['editorial_slug'],$record['editorial_revision']);return $record;
}

/** The calendar is the publication manifest. An atomic replacement makes all discovery routes agree. */
function cms_writer_save(PDO $db,array $input,string $directory=CABIT_EDITORIAL_DIR,string $namespace='blog'): array
{
    $original=trim((string)($input['original_slug']??''));$old=$original!==''?cms_writer_get($db,$original,$directory):null;
    $record=cms_writer_normalize($input,$old);if($namespace==='stiri')$record=cms_news_enrich($record,$input);$slug=$record['slug'];
    $lock=fopen($directory.'/.cms-write.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Nu pot bloca articolul pentru salvare.');
    try{
        $schedule=cabit_editorial_schedule($directory);$index=null;$current=null;
        foreach($schedule as $i=>$post)if($post['slug']===$slug){$index=$i;$current=$post;break;}
        if($old){
            $fresh=cms_writer_get($db,$original,$directory);
            if(!hash_equals($fresh['revision'],(string)($input['revision']??'')))throw new UnexpectedValueException('Articolul a fost modificat în altă fereastră. Reîncarcă-l înainte de salvare.');
        }else{
            $q=$db->prepare('SELECT 1 FROM articles WHERE slug=?');$q->execute([$slug]);
            if($current||!cms_writer_slug_available($db,$slug,'',$directory,$namespace))throw new InvalidArgumentException('Această adresă a articolului nu este disponibilă.');
        }
        $url='https://cab-it.ro/'.$namespace.'/'.$slug.'/';$meta=cms_article_metadata($record);
        $post=$current??['slug'=>$slug,'search'=>['slug'=>$slug,'url'=>$url],'knowledge'=>['id'=>$namespace.'/'.$slug,'url'=>$url]];
        $effective=cabit_article_category_cover($record,$db);
        $post=cms_editorial_updated_post($post,$effective,$namespace);$post['record']=$record;
        $post['state']=$record['state'];$post['indexable']=$record['indexable'];$post['ai_visible']=$record['ai_visible'];
        foreach(['search','knowledge'] as $field){$post[$field]['cluster']=$meta['cluster'];$post[$field]['keywords']=array_merge([$meta['primary_keyword']],$meta['secondary_keywords']);$post[$field]['queries']=$post[$field]['queries']??[];}
        $post['search']['image_alt']=$meta['image_alt'];[$post['search']['image_width'],$post['search']['image_height']]=cms_article_image_dimensions($effective);
        if($index===null)$schedule[]=$post;else $schedule[$index]=$post;
        $html=cms_article_page($effective);
        if(!$record['indexable'])$html=str_replace('content="index, follow, max-snippet:-1, max-image-preview:large"','content="noindex, follow"',$html);
        $path=$directory.'/articles/'.$slug.'.html';$oldHtml=is_file($path)?file_get_contents($path):null;
        $history=$directory.'/.cms-history';if(!is_dir($history))mkdir($history,0700,true);
        if($old){$backup=$history.'/'.$slug.'-'.bin2hex(random_bytes(6));if(file_put_contents($backup.'.json',json_encode($old,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),LOCK_EX)===false)throw new RuntimeException('Nu pot salva versiunea anterioară.');}
        try{cms_editorial_replace($path,$html);cms_editorial_replace($directory.'/schedule.json',json_encode($schedule,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));}
        catch(Throwable $e){if($oldHtml!==null)cms_editorial_replace($path,$oldHtml);elseif(is_file($path))unlink($path);throw $e;}
        return $record+['revision'=>cms_editorial_revision($post)];
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}

function cms_writer_delete(PDO $db,string $slug,string $revision,string $directory=CABIT_EDITORIAL_DIR): void
{
    $lock=fopen($directory.'/.cms-write.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Nu pot bloca articolul.');
    try{
        $old=cms_writer_get($db,$slug,$directory);if(!hash_equals($old['revision'],$revision))throw new UnexpectedValueException('Articolul a fost modificat. Reîncarcă lista.');
        $schedule=cabit_editorial_schedule($directory);$found=false;
        foreach($schedule as &$post)if($post['slug']===$slug){$post['state']='deleted';$found=true;}unset($post);
        // A tombstone prevents the original static copy/indexes from resurfacing after deletion.
        if(!$found)$schedule[]=['slug'=>$slug,'state'=>'deleted','publish_at'=>0];
        cms_editorial_replace($directory.'/schedule.json',json_encode($schedule,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
