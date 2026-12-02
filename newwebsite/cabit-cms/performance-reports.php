<?php
declare(strict_types=1);

/** Weekly snapshots use complete Bucharest days; never infer missing historical events. */
function cms_performance_schema(PDO $db): void
{
    $db->exec('CREATE TABLE IF NOT EXISTS performance_reports(period_end TEXT PRIMARY KEY, created_at INTEGER NOT NULL, payload TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS performance_preferences(admin_id INTEGER PRIMARY KEY, enabled INTEGER NOT NULL DEFAULT 1, enabled_at INTEGER NOT NULL)');
}
function cms_performance_catalog(PDO $cms): array
{
    require_once __DIR__.'/articles-list.php';
    $catalog=[];
    foreach(cms_article_library($cms,cabit_editorial_schedule()) as $post){
        if($post['status']!=='published')continue;
        $catalog[$post['slug']]=['slug'=>$post['slug'],'title'=>$post['title'],'kind'=>'article'];
    }
    foreach(cms_portfolio_rows($cms) as $work)$catalog['portfolio--'.$work['slug']]=['slug'=>$work['slug'],'title'=>$work['title'],'kind'=>'portfolio'];
    require_once __DIR__.'/news.php';foreach(cms_news_posts() as $post)$catalog['news--'.$post['slug']]=['slug'=>$post['slug'],'title'=>$post['record']['title'],'kind'=>'news'];
    return $catalog;
}
function cms_performance_build(PDO $metrics,array $catalog,DateTimeImmutable $until,?int $now=null): array
{
    $until=$until->setTimezone(new DateTimeZone('Europe/Bucharest'))->setTime(0,0);
    $from=$until->modify('-6 days');$previousFrom=$from->modify('-7 days');$previousUntil=$from->modify('-1 day');
    $keys=['views','opens','links','phone','whatsapp','shares','copies'];$zero=array_fill_keys($keys,0);
    $totals=$previous=$zero;$items=[];$days=[];
    foreach(new DatePeriod($from,new DateInterval('P1D'),$until->modify('+1 day')) as $day)$days[$day->format('Y-m-d')]=$zero;
    $q=$metrics->prepare('SELECT day,slug,event,total FROM article_metrics WHERE day BETWEEN ? AND ? ORDER BY day');$q->execute([$previousFrom->format('Y-m-d'),$until->format('Y-m-d')]);
    foreach($q as $r){
        if(!isset($catalog[$r['slug']],$zero[$r['event']]))continue;
        $key=$r['slug'];$event=$r['event'];$total=max(0,(int)$r['total']);$before=$r['day']<$from->format('Y-m-d');
        $items[$key]??=$catalog[$key]+['totals'=>$zero,'previous'=>$zero];
        if($before){$previous[$event]+=$total;$items[$key]['previous'][$event]+=$total;}
        else{$totals[$event]+=$total;$items[$key]['totals'][$event]+=$total;$days[$r['day']][$event]+=$total;}
    }
    $items=array_values($items);usort($items,static fn($a,$b)=>$b['totals']['views']<=>$a['totals']['views']?:strcmp($a['title'],$b['title']));
    $started=(string)$metrics->query('SELECT started_at FROM article_metric_settings WHERE id=1')->fetchColumn();
    return ['from'=>$from->format('Y-m-d'),'until'=>$until->format('Y-m-d'),'previous_from'=>$previousFrom->format('Y-m-d'),'previous_until'=>$previousUntil->format('Y-m-d'),'generated_at'=>$now??time(),'started_at'=>$started,'totals'=>$totals,'previous'=>$previous,'days'=>$days,'items'=>$items,'complete_history'=>substr($started,0,10)<=$previousFrom->format('Y-m-d')];
}
function cms_performance_due(int $now,int $enabledAt): ?DateTimeImmutable
{
    $date=(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Europe/Bucharest'));
    $due=$date->modify('sunday this week')->setTime(21,0);
    if($due->getTimestamp()>$now)$due=$due->modify('-7 days');
    // Recover a short outage, but never flood a new installation with old reports.
    if($due->getTimestamp()<$enabledAt||$now-$due->getTimestamp()>36*3600)return null;
    return $due->modify('-1 day')->setTime(0,0);
}
function cms_performance_dispatch(PDO $notices,PDO $cms,PDO $metrics,int $now,?callable $deliver=null): int
{
    cms_performance_schema($notices);$insert=$notices->prepare('INSERT OR IGNORE INTO performance_preferences VALUES(?,1,?)');
    foreach($cms->query('SELECT id FROM admins') as $admin)$insert->execute([(int)$admin['id'],$now]);
    $catalog=null;$sent=0;
    foreach($notices->query('SELECT * FROM performance_preferences WHERE enabled=1')->fetchAll(PDO::FETCH_ASSOC) as $pref){
        $until=cms_performance_due($now,(int)$pref['enabled_at']);if(!$until)continue;$key=$until->format('Y-m-d');
        $q=$notices->prepare('SELECT 1 FROM notice_keys WHERE event_key=?');$q->execute([$pref['admin_id'].':performance:'.$key]);if($q->fetchColumn())continue;
        $q=$notices->prepare('SELECT payload FROM performance_reports WHERE period_end=?');$q->execute([$key]);$raw=$q->fetchColumn();
        if(!$raw){$catalog??=cms_performance_catalog($cms);$report=cms_performance_build($metrics,$catalog,$until,$now);$raw=json_encode($report,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);$notices->prepare('INSERT OR IGNORE INTO performance_reports VALUES(?,?,?)')->execute([$key,$now,$raw]);$q->execute([$key]);$raw=$q->fetchColumn();}
        $report=json_decode($raw,true,512,JSON_THROW_ON_ERROR);$highlights=[];
        foreach(['article'=>'Articol','portfolio'=>'Proiect','news'=>'Știre'] as $type=>$label){foreach($report['items'] as $item){if($item['kind']===$type&&$item['totals']['views']>0){$highlights[]=$label.': '.mb_substr($item['title'],0,65).' · '.$item['totals']['views'].' vizualizări';break;}}}
        $title='Săptămâna ta: '.number_format($report['totals']['views'],0,',','.').' vizualizări';
        $body=$highlights?implode('. ',$highlights):'Raportul săptămânal este pregătit. Vezi activitatea articolelor și proiectelor.';
        ($deliver??'cms_notice_add')((int)$pref['admin_id'],'performance',$title,$body,'index.php?section=notifications&report='.$key,'performance:'.$key,true);$sent++;
    }
    return $sent;
}
function cms_performance_maintenance(): void
{
    require_once __DIR__.'/bootstrap.php';require_once __DIR__.'/article-statistics.php';
    $db=cms_notice_db();cms_performance_schema($db);
    // The existing worker and inbox may both call this; delivery keys make it idempotent.
    $last=(int)$db->query("SELECT value FROM notice_settings WHERE key='performance_check'")->fetchColumn();if($last>time()-60)return;
    cms_performance_dispatch($db,cms_db(),cms_article_stats_db(),time());
    $db->prepare("INSERT OR REPLACE INTO notice_settings VALUES('performance_check',?)")->execute([(string)time()]);
}
