<?php
declare(strict_types=1);
// Run actual counters and dashboard aggregation in a disposable, isolated store.
$root=sys_get_temp_dir().'/cabit-measurement-'.bin2hex(random_bytes(6));mkdir($root);
foreach(['site-statistics.php','dashboard-series.php','contact-attribution.php','article-conversions.php'] as $file)copy(__DIR__.'/../cabit-cms/'.$file,$root.'/'.$file);
file_put_contents($root.'/config.php',"<?php const CABIT_STORAGE_DIR=__DIR__;");
file_put_contents($root.'/notifications.php',"<?php function cms_notice_event(...\$args):void {} ");
require $root.'/site-statistics.php';
function measurement_check(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);echo "PASS: $label\n";}
try {
    $ua='Mozilla/5.0 CABIT Validation';
    cms_stats_record('views','192.0.2.1',$ua);cms_stats_record('views','192.0.2.1',$ua);cms_stats_record('views','192.0.2.2',$ua);
    foreach(['phone','whatsapp','email'] as $event)cms_stats_record($event,'192.0.2.1',$ua);
    cms_stats_record('views','192.0.2.3','Googlebot');cms_stats_record('invalid','192.0.2.3',$ua);
    $db=cms_stats_connection();$today=cms_stats_today();$day=$today->format('Y-m-d');
    $row=$db->query('SELECT COUNT(*) visitors,SUM(views) views,SUM(phone) phone,SUM(whatsapp) whatsapp,SUM(email) email FROM traffic')->fetch();
    measurement_check(array_map('intval',$row)===['visitors'=>2,'views'=>3,'phone'=>1,'whatsapp'=>1,'email'=>1],'Views, distinct visitors and all contact channels count correctly; bots excluded');
    $hourly=$db->query('SELECT SUM(views) views,SUM(phone) phone,SUM(whatsapp) whatsapp,SUM(email) email FROM hourly_traffic')->fetch();
    measurement_check(array_map('intval',$hourly)===['views'=>3,'phone'=>1,'whatsapp'=>1,'email'=>1],'Hourly totals match daily totals');
    $cms=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $cms->exec('CREATE TABLE audit_requests(created_at TEXT,is_demo INTEGER)');
    $q=$cms->prepare('INSERT INTO audit_requests VALUES(?,?)');$q->execute([$today->format(DATE_ATOM),0]);$q->execute([$today->format(DATE_ATOM),1]);
    $report=cms_dashboard_report($cms,$today,$today);
    measurement_check($report['totals']===['visitors'=>2,'views'=>3,'audits'=>1,'phone'=>1,'whatsapp'=>1,'email'=>1],'Dashboard includes saved audits, excludes demo and shows the selected interval');
    measurement_check(isset($report['series']['hour'])&&count($report['series']['hour'])>0,'Hourly chart is available for today');
    $past=$today->modify('-1 day')->format('Y-m-d');$visitor=$db->query('SELECT visitor FROM traffic LIMIT 1')->fetchColumn();
    $db->prepare('INSERT INTO traffic VALUES(?,?,4,0,0,0)')->execute([$past,$visitor]);
    $report=cms_dashboard_report($cms,$today->modify('-1 day'),$today);
    measurement_check($report['totals']['visitors']===2&&$report['totals']['views']===7,'A visitor returning on a second day is counted once in interval totals');
    $report=cms_dashboard_report($cms,$today->modify('-1 day'),$today,[$past=>['googleClicks'=>5,'googleImpressions'=>50]],$day);
    measurement_check($report['totals']['visitors']===7&&$report['totals']['views']===53,'Historical Google values stop at the site measurement boundary without double counting');
    $report=cms_dashboard_report($cms,$today->modify('-3 days'),$today);
    measurement_check(!isset($report['series']['hour']),'Hourly mode is not offered for more than three calendar days');
    measurement_check(!str_contains(json_encode($db->query('SELECT * FROM traffic')->fetchAll()),'192.0.2.'),'Stored statistics contain no raw visitor address');
} finally {
    unset($q,$db,$cms);
    foreach(glob($root.'/*') as $file)unlink($file);rmdir($root);
}
