<?php
declare(strict_types=1);
require_once __DIR__.'/display-modes.php';

/** One replaceable pin per content library. Pinning never changes publication visibility. */
function cms_pins_schema(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS content_pins(kind TEXT PRIMARY KEY CHECK(kind IN ('articles','news')),payload TEXT NOT NULL,revision INTEGER NOT NULL DEFAULT 0)");
    foreach(['articles','news'] as $kind){$q=$db->prepare("INSERT OR IGNORE INTO content_pins(kind,payload) VALUES(?,'null')");$q->execute([$kind]);}
}
function cms_pin_read(PDO $db,string $kind): array
{
    if(!in_array($kind,['articles','news'],true))throw new InvalidArgumentException('Bibliotecă invalidă.');
    $q=$db->prepare('SELECT payload,revision FROM content_pins WHERE kind=?');$q->execute([$kind]);$row=$q->fetch(PDO::FETCH_ASSOC);
    return ['revision'=>(int)($row['revision']??0),'pin'=>$row?json_decode($row['payload'],true,16,JSON_THROW_ON_ERROR):null];
}
function cms_pin_status(array $state,?int $now=null): array
{
    $now??=time();$pin=$state['pin'];$period=$pin&&!empty($pin['period'])?cms_modes_period($pin['period'],$now):null;
    $active=$pin&&(!$pin['period']||$period&&$period['start']<=$now);
    return ['revision'=>$state['revision'],'pin'=>$pin,'active'=>(bool)$active,'period'=>$period,'server_time'=>$now];
}
function cms_pin_save(PDO $db,array $input,array $library,?int $now=null): array
{
    $now??=time();$kind=$input['kind']??'';$slug=$input['slug']??'';$action=$input['action']??'';
    if(!is_string($kind)||!in_array($kind,['articles','news'],true)||!is_string($slug)||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)||!in_array($action,['pin','schedule','unpin'],true))throw new InvalidArgumentException('Alege un conținut și o acțiune valide.');
    $row=array_column($library,null,'slug')[$slug]??null;
    if($action!=='unpin'&&(!$row||!in_array($row['status'],['published','scheduled'],true)))throw new InvalidArgumentException('Poți fixa doar conținut publicat sau programat. Ciornele rămân private.');
    $period=null;
    if($action==='schedule'){
        if(!is_string($input['start']??null)||!is_string($input['end']??null)||!is_bool($input['yearly']??false))throw new InvalidArgumentException('Completează perioada de fixare.');
        $start=cms_modes_datetime($input['start']);$end=cms_modes_datetime($input['end']);$yearly=$input['yearly']??false;
        if($end<=$start)throw new InvalidArgumentException('Sfârșitul trebuie să fie după început.');
        if(!$yearly&&$end<=$now)throw new InvalidArgumentException('Alege o perioadă care se încheie în viitor.');
        $anniversary=(new DateTimeImmutable('@'.$start))->setTimezone(new DateTimeZone('Europe/Bucharest'))->modify('+1 year')->getTimestamp();
        if($yearly&&$end>$anniversary)throw new InvalidArgumentException('O perioadă anuală nu poate depăși un an.');
        $period=['start'=>$start,'end'=>$end,'enabled'=>true,'yearly'=>$yearly];
        $resolved=cms_modes_period($period,$now);
        if(!$resolved||$row['timestamp']>=$resolved['end'])throw new InvalidArgumentException('Perioada de fixare trebuie să includă timp după publicarea conținutului.');
    }
    $db->exec('BEGIN IMMEDIATE');
    try{
        $state=cms_pin_read($db,$kind);
        if(!is_int($input['revision']??null)||$input['revision']!==$state['revision'])throw new UnexpectedValueException('Fixarea a fost modificată în altă fereastră. Reîncarcă și încearcă din nou.');
        if($action==='unpin'&&($state['pin']['slug']??'')!==$slug)throw new UnexpectedValueException('Acest conținut nu mai este fixat. Reîncarcă lista.');
        $pin=$action==='unpin'?null:['slug'=>$slug,'title'=>$row['title'],'period'=>$period];
        $q=$db->prepare('UPDATE content_pins SET payload=?,revision=revision+1 WHERE kind=?');$q->execute([json_encode($pin,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$kind]);
        $db->exec('COMMIT');
        return cms_pin_status(['pin'=>$pin,'revision'=>$state['revision']+1],$now)+['message'=>$action==='unpin'?'Fixarea a fost eliminată.':($action==='schedule'?'Fixarea a fost programată'.(!empty($period['yearly'])?' cu repetare anuală':'').'.':'Conținutul a fost fixat. Orice fixare anterioară din această bibliotecă a fost înlocuită.')];
    }catch(Throwable $e){$db->exec('ROLLBACK');throw $e;}
}
/** Public requests only read an existing store; no migrations or writes. */
function cms_public_pin(string $kind,?int $now=null): ?string
{
    require_once __DIR__.'/config.php';
    try{
        if(!is_file(CABIT_DATABASE_PATH))return null;
        $db=new PDO('sqlite:'.CABIT_DATABASE_PATH,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$db->exec('PRAGMA query_only=ON');
        if(!$db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='content_pins'")->fetchColumn())return null;
        $state=cms_pin_status(cms_pin_read($db,$kind),$now);
        return $state['active']?$state['pin']['slug']:null;
    }catch(Throwable $e){error_log('Content pin unavailable: '.get_class($e));return null;}
}
function cms_pin_order(array $rows,?string $slug): array
{
    $first=[];$rest=[];
    foreach($rows as $row){$row['pinned']=$slug!==null&&($row['slug']??'')===$slug;if($row['pinned'])$first[]=$row;else $rest[]=$row;}
    return array_merge($first,$rest);
}
function cms_pin_badge(): string
{
    return '<span class="content-pin-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m16 3 5 5-4 2-2 5-3 1-4-4 1-3 5-2 2-4ZM8 16l-5 5"/></svg>Fixat</span>';
}
