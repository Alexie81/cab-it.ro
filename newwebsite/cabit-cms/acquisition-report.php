<?php
declare(strict_types=1);
require_once __DIR__.'/site-statistics.php';

function cms_acquisition_report(PDO $cms, DateTimeImmutable $from, DateTimeImmutable $until): array
{
    $result=['sources'=>[],'pages'=>[],'landings'=>[],'targets'=>[],'totals'=>['visits'=>0,'views'=>0,'phone'=>0,'whatsapp'=>0,'email'=>0,'handoffs'=>0,'audits'=>0], 'since'=>null,'available'=>true];
    $columns="COUNT(DISTINCT CASE WHEN e.kind='views' THEN e.visit END) visits,
        SUM(e.kind='views') views,SUM(e.kind='phone') phone,SUM(e.kind='whatsapp') whatsapp,SUM(e.kind='email') email,
        SUM(e.kind='whatsapp' AND e.placement='contact-form') handoffs,0 audits";
    $bounds=[$from->format('Y-m-d'),$until->format('Y-m-d')];
    try {
        $db=cms_stats_connection();
        $result['since']=$db->query('SELECT MIN(day) FROM acquisition_events')->fetchColumn() ?: null;
        foreach (['sources'=>['v.source,v.medium,v.campaign','v.source,v.medium,v.campaign'],
                  'pages'=>['e.page','e.page'], 'landings'=>['v.landing AS page','v.landing'], 'targets'=>['e.kind,e.target,e.placement','e.kind,e.target,e.placement']] as $group=>[$select,$by]) {
            $extra=$group==='targets'?" AND e.kind!='views'":'';
            $q=$db->prepare("SELECT $select,$columns FROM acquisition_events e JOIN acquisition_visits v ON v.id=e.visit
                WHERE e.day BETWEEN ? AND ? $extra GROUP BY $by ORDER BY phone+whatsapp+email DESC,views DESC");
            $q->execute($bounds); $result[$group]=$q->fetchAll();
        }
        foreach($result['sources'] as $row) foreach($result['totals'] as $key=>$_) $result['totals'][$key]+=(int)$row[$key];
    } catch (Throwable) { $result['available']=false; }
    cms_lead_schema($cms);
    // Audits come exclusively from durable, non-demo records, never from browser success URLs/events.
    $q=$cms->prepare("SELECT a.id,c.context FROM audit_requests a LEFT JOIN lead_attribution c ON c.kind='audit' AND c.request_id=a.id
        WHERE a.is_demo=0 AND julianday(a.created_at)>=julianday(?) AND julianday(a.created_at)<julianday(?)");
    $q->execute([$from->format(DATE_ATOM),$until->modify('+1 day')->format(DATE_ATOM)]);
    foreach($q as $lead) {
        $context=json_decode($lead['context'] ?? '{}',true) ?: cms_acquisition_unknown();
        $context=array_merge(cms_acquisition_unknown(),$context);
        $result['totals']['audits']++;
        foreach(['sources','pages','landings'] as $group) {
            $match=null; $page=$context[$group==='landings'?'landing':'page'];
            foreach($result[$group] as $i=>$row) {
                if ($group==='sources' ? ($row['source']===$context['source'] && $row['medium']===$context['medium'] && $row['campaign']===$context['campaign']) : $row['page']===$page) { $match=$i;break; }
            }
            if($match===null) { $result[$group][]=array_merge(array_fill_keys(array_keys($result['totals']),0),$group==='sources'?array_intersect_key($context,array_flip(['source','medium','campaign'])):['page'=>$page]); $match=array_key_last($result[$group]); }
            $result[$group][$match]['audits']++;
        }
    }
    foreach(['sources','pages','landings'] as $group) usort($result[$group],static fn($a,$b)=>($b['audits']<=>$a['audits']) ?: (($b['phone']+$b['whatsapp']+$b['email'])<=>($a['phone']+$a['whatsapp']+$a['email'])) ?: ($b['views']<=>$a['views']));
    return $result;
}
