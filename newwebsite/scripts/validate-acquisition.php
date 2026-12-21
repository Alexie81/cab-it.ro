<?php
declare(strict_types=1);
$root=sys_get_temp_dir().'/cabit-acquisition-'.bin2hex(random_bytes(6)); mkdir($root);
foreach(['site-statistics.php','dashboard-series.php','contact-attribution.php','acquisition-report.php','article-conversions.php'] as $file) copy(__DIR__.'/../cabit-cms/'.$file,$root.'/'.$file);
file_put_contents($root.'/config.php',"<?php const CABIT_STORAGE_DIR=__DIR__;");
file_put_contents($root.'/notifications.php',"<?php function cms_notice_event(...\$args):void {} ");
require $root.'/acquisition-report.php';
function check_acquisition(bool $ok,string $label): void { if(!$ok)throw new RuntimeException($label); echo "PASS: $label\n"; }
try {
    $ua='Mozilla/5.0 Acquisition Test';$ip='192.0.2.31';
    $meta=['id'=>str_repeat('a',32),'source'=>'google','medium'=>'organic','campaign'=>'gbp_post_web','page'=>'/servicii/creare-site-web/'];
    cms_stats_record('views',$ip,$ua,$meta);cms_stats_record('views',$ip,$ua,$meta);
    $db=cms_stats_connection();
    check_acquisition((int)$db->query('SELECT SUM(views) FROM traffic')->fetchColumn()===1,'Transport retry cannot double-count views');
    cms_stats_record('views',$ip,$ua,['id'=>str_repeat('b',32),'page'=>'/contact/','referrer'=>'internal']);
    cms_stats_record('phone',$ip,$ua,['id'=>str_repeat('c',32),'page'=>'/contact/','placement'=>'header','target'=>'40771532949']);
    cms_stats_record('whatsapp',$ip,$ua,['id'=>str_repeat('d',32),'page'=>'/contact/','placement'=>'contact-form','target'=>'40771532949'],true);
    cms_stats_record('whatsapp',$ip,$ua,['id'=>str_repeat('d',32),'page'=>'/contact/','placement'=>'contact-form','target'=>'40771532949'],true);
    check_acquisition((int)$db->query('SELECT COUNT(*) FROM acquisition_visits')->fetchColumn()===1,'UTM source survives internal navigation and contact actions');
    $_SERVER['REMOTE_ADDR']=$ip;$_SERVER['HTTP_USER_AGENT']=$ua;
    $context=cms_acquisition_for_form(['page'=>'/contact/']);
    check_acquisition($context['source']==='google'&&$context['campaign']==='gbp_post_web'&&$context['landing']==='/servicii/creare-site-web/','Saved audit context retains source, campaign, landing and contact page');
    $_SERVER['HTTP_DNT']='1';check_acquisition(cms_acquisition_for_form([])['source']==='unknown','Privacy opt-out does not recover an earlier source');unset($_SERVER['HTTP_DNT']);
    check_acquisition(cms_acquisition_for_form(['disabled'=>true])['source']==='unknown','Denied consent is respected by the form attribution endpoint');
    $secret=$db->query('SELECT secret FROM settings')->fetchColumn();$expires=time()+3600;
    $_COOKIE['cabit_measurement_exclude']=$expires.'.'.hash_hmac('sha256','admin:'.$expires,$secret);
    check_acquisition(cms_acquisition_excluded(),'Signed CMS browser excluded from public counters');unset($_COOKIE['cabit_measurement_exclude']);
    $cms=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $cms->exec('CREATE TABLE audit_requests(id INTEGER PRIMARY KEY, created_at TEXT, is_demo INTEGER)');
    cms_lead_schema($cms);$today=cms_stats_today();
    $q=$cms->prepare('INSERT INTO audit_requests VALUES(?,?,?)');$q->execute([1,date(DATE_ATOM),0]);$q->execute([2,date(DATE_ATOM),1]);$q->execute([3,date(DATE_ATOM),0]);
    cms_lead_context_save($cms,'audit',1,$context);
    $report=cms_acquisition_report($cms,$today,$today);
    check_acquisition($report['totals']===['visits'=>1,'views'=>2,'phone'=>1,'whatsapp'=>1,'email'=>0,'handoffs'=>1,'audits'=>2],'Source report counts real audits, excludes demo, separates handoffs as a WhatsApp subset');
    check_acquisition(count($report['sources'])===2,'Historical audits have an explicit unknown source, never invented attribution');
    check_acquisition(!$cms->query("SELECT 1 FROM sqlite_master WHERE name='contact_requests'")->fetchColumn(),'No contact request table or contact form content is stored');
    cms_stats_record('views',$ip,$ua,['source'=>'newsletter','medium'=>'email','campaign'=>'decembrie','page'=>'/preturi/']);
    check_acquisition((int)$db->query('SELECT COUNT(*) FROM acquisition_visits')->fetchColumn()===2,'New external campaign starts a new visit');
    $db->exec('UPDATE acquisition_visits SET seen=seen-1801');
    cms_stats_record('views',$ip,$ua,['page'=>'/','referrer'=>'internal']);
    check_acquisition((int)$db->query('SELECT COUNT(*) FROM acquisition_visits')->fetchColumn()===3,'Attribution expires after 30 minutes of inactivity');
    foreach(['google.com'=>'organic','www.google.ro'=>'organic','chatgpt.com'=>'ai-referral','l.facebook.com'=>'social','example.org'=>'referral'] as $host=>$medium)
        check_acquisition(cms_acquisition_input(['referrer'=>$host])['medium']===$medium,'Referrer channel: '.$host);
    $unsafe=cms_acquisition_input(['source'=>'person@example.test','campaign'=>'0771532949','page'=>'/contact/?email=private','target'=>'40999999999']);
    check_acquisition($unsafe['campaign']===''&&$unsafe['page']==='/contact/'&&$unsafe['target']==='other','Server sanitizes arbitrary campaign values, paths and phone recipients');
    $dump=json_encode($db->query('SELECT * FROM acquisition_events')->fetchAll());
    check_acquisition(!str_contains($dump,$ip)&&!str_contains($dump,$ua),'Anonymous event store contains no IP or user agent');
} finally { unset($q,$db,$cms);foreach(glob($root.'/*') as $file)unlink($file);rmdir($root); }
