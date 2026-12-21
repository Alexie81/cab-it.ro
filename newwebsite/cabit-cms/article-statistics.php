<?php
declare(strict_types=1);
require_once __DIR__.'/config.php';
require_once __DIR__.'/editorial-publication.php';

const CABIT_ARTICLE_CLICKS = ['views','opens','links','phone','whatsapp','shares','copies','email','intro_quote','final_quote','contact','services'];
const CABIT_ARTICLE_FUNNEL = ['handoffs','audits','assisted_phone','assisted_whatsapp','assisted_email','ai_views'];

function cms_article_stats_schema(PDO $db): void
{
    $db->exec('CREATE TABLE IF NOT EXISTS article_metrics(day TEXT NOT NULL,slug TEXT NOT NULL,event TEXT NOT NULL,total INTEGER NOT NULL DEFAULT 0,PRIMARY KEY(day,slug,event)) WITHOUT ROWID');
    $db->exec('CREATE TABLE IF NOT EXISTS article_metric_settings(id INTEGER PRIMARY KEY CHECK(id=1),started_at TEXT NOT NULL,secret TEXT NOT NULL)');
    $db->prepare('INSERT OR IGNORE INTO article_metric_settings VALUES(1,?,?)')->execute([date('c'),bin2hex(random_bytes(32))]);
    $db->exec('CREATE TABLE IF NOT EXISTS article_metric_receipts(id TEXT PRIMARY KEY,expires INTEGER NOT NULL) WITHOUT ROWID');
    $db->exec('CREATE INDEX IF NOT EXISTS article_metric_receipts_expiry ON article_metric_receipts(expires)');
    $db->exec('CREATE TABLE IF NOT EXISTS article_metric_limits(actor TEXT NOT NULL,minute INTEGER NOT NULL,total INTEGER NOT NULL,PRIMARY KEY(actor,minute)) WITHOUT ROWID');
}
function cms_article_stats_db(): PDO
{
    $db=new PDO('sqlite:'.CABIT_STORAGE_DIR.'/site-statistics.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA busy_timeout=3000');cms_article_stats_schema($db);return $db;
}
function cms_article_stats_public(string $slug): bool
{
    if(strlen($slug)>180||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)||in_array($slug,['arhiva','page'],true))return false;
    foreach(cabit_editorial_schedule() as $post)if($post['slug']===$slug)return cabit_editorial_visible($post,time());
    return is_file(dirname(__DIR__).'/blog/'.$slug.'/index.html');
}
/** Aggregate counters only. No raw address, referrer, link destination or visitor profile is stored. */
function cms_article_stats_record(PDO $db,array $input,string $address,string $agent,?int $now=null): bool
{
    $now??=time();$event=$input['event']??'';$slug=$input['slug']??'';$id=$input['id']??'';
    if(!is_string($event)||!in_array($event,CABIT_ARTICLE_CLICKS,true)||!is_string($slug)||!preg_match('/^[a-z0-9-]{1,200}$/D',$slug)||!is_string($id)||!preg_match('/^[a-zA-Z0-9-]{16,80}$/D',$id))throw new InvalidArgumentException('Eveniment invalid.');
    $secret=$db->query('SELECT secret FROM article_metric_settings WHERE id=1')->fetchColumn();
    $actor=hash_hmac('sha256',$address."\0".$agent,$secret);$receipt=hash('sha256',$actor.'|'.$slug.'|'.$event.'|'.$id);$minute=intdiv($now,60);
    $day=(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Europe/Bucharest'))->format('Y-m-d');
    $db->beginTransaction();
    try{
        $db->prepare('DELETE FROM article_metric_receipts WHERE expires<?')->execute([$now]);
        $db->prepare('DELETE FROM article_metric_limits WHERE minute<?')->execute([$minute-2]);
        $q=$db->prepare('INSERT OR IGNORE INTO article_metric_receipts VALUES(?,?)');$q->execute([$receipt,$now+180]);
        if(!$q->rowCount()){$db->commit();return false;}
        $q=$db->prepare('INSERT INTO article_metric_limits VALUES(?,?,1) ON CONFLICT(actor,minute) DO UPDATE SET total=total+1');$q->execute([$actor,$minute]);
        $q=$db->prepare('SELECT total FROM article_metric_limits WHERE actor=? AND minute=?');$q->execute([$actor,$minute]);
        if((int)$q->fetchColumn()>120){$db->commit();return false;}
        $q=$db->prepare('INSERT INTO article_metrics VALUES(?,?,?,1) ON CONFLICT(day,slug,event) DO UPDATE SET total=total+1');$q->execute([$day,$slug,$event]);$db->commit();return true;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function cms_article_stats_report(PDO $db,string $slug,array $query): array
{
    $zone=new DateTimeZone('Europe/Bucharest');$today=new DateTimeImmutable('today',$zone);$period=$query['period']??'30';
    $started=(string)$db->query('SELECT started_at FROM article_metric_settings WHERE id=1')->fetchColumn();
    $from=$today->modify('-29 days');$until=$today;
    if($period==='all')$from=(new DateTimeImmutable($started))->setTimezone($zone)->setTime(0,0);
    elseif(in_array($period,['7','30','90'],true))$from=$today->modify('-'.((int)$period-1).' days');
    elseif($period==='custom'){
        $parse=static function($value)use($zone){if(!is_string($value))throw new InvalidArgumentException('Interval invalid.');$date=DateTimeImmutable::createFromFormat('!Y-m-d',$value,$zone);if(!$date||$date->format('Y-m-d')!==$value)throw new InvalidArgumentException('Alege datele intervalului.');return $date;};
        $from=$parse($query['from']??'');$until=$parse($query['until']??'');
        if($until<$from||$from>$today)throw new InvalidArgumentException('Intervalul nu este valid.');$until=min($until,$today);
    }
    $totals=array_fill_keys(array_merge(CABIT_ARTICLE_CLICKS,CABIT_ARTICLE_FUNNEL),0);$daily=[];
    $q=$db->prepare('SELECT day,event,total FROM article_metrics WHERE slug=? AND day BETWEEN ? AND ? ORDER BY day');$q->execute([$slug,$from->format('Y-m-d'),$until->format('Y-m-d')]);
    foreach($q as $row){if(!array_key_exists($row['event'],$totals))continue;$totals[$row['event']]+=(int)$row['total'];$daily[$row['day']][$row['event']]=(int)$row['total'];}
    // At most weekly points for long histories; totals still cover the entire selected interval.
    $weekly=$from->diff($until)->days>400;$series=[];
    foreach(new DatePeriod($from,new DateInterval('P1D'),$until->modify('+1 day')) as $date){
        $day=$date->format('Y-m-d');$bucket=$weekly?$date->modify('monday this week')->format('Y-m-d'):$day;
        $series[$bucket]??=array_fill_keys(array_keys($totals),0);foreach($totals as $key=>$_)$series[$bucket][$key]+=$daily[$day][$key]??0;
    }
    return ['totals'=>$totals,'series'=>$series,'from'=>$from->format('Y-m-d'),'until'=>$until->format('Y-m-d'),'started_at'=>$started,'grouping'=>$weekly?'week':'day'];
}
