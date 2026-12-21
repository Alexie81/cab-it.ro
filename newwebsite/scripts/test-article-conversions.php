<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../cabit-cms/site-statistics.php';
require_once __DIR__.'/../cabit-cms/article-statistics.php';

function checkConversion(bool $ok, string $reason): void
{
    if (!$ok) throw new RuntimeException($reason);
}

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
cms_acquisition_schema($db);
cms_article_stats_schema($db);
$now = cms_stats_today()->setTime(12,0);
$at = $now->getTimestamp();
$day = $now->format('Y-m-d');
$slug = 'cat-costa-seo-in-romania-in-2026';
$path = '/blog/'.$slug.'/';
$visit = ['id'=>'abc','source'=>'chatgpt.com','medium'=>'ai-referral'];
$view = $db->prepare('INSERT INTO acquisition_events VALUES(?,?,?,?,?,?,?,?)');
$view->execute(['1','abc',$at-75,$day,'views','/blog/alt-ghid/','page','other']);
$view->execute(['2','abc',$at-60,$day,'views',$path,'page','other']);
$view->execute(['3','abc',$at-20,$day,'views','/servicii/seo/','page','other']);
$view->execute(['4','xyz',$at-10,$day,'views','/blog/alt-ghid/','page','other']);
checkConversion(cms_conversion_recent($db,'abc',$at)===$slug, 'Wrong visit or article');
checkConversion(cms_conversion_recent($db,'abc',$at+1801)==='', 'Visit expired');
checkConversion(cms_conversion_recent($db,'abc',$at-100)==='', 'Future view');
checkConversion(cms_conversion_article('/blog/arhiva/')==='' && cms_conversion_article('/blog/')==='', 'Invalid path');
$input=['slug'=>$slug,'event'=>'intro_quote','id'=>'1234567890123456'];
checkConversion(cms_article_stats_record($db,$input,'a','browser',$at), 'Missing click');
checkConversion(!cms_article_stats_record($db,$input,'a','browser',$at), 'Duplicate click');
foreach (CABIT_ARTICLE_FUNNEL as $name) {
    $rejected=false;
    try { cms_article_stats_record($db,array_replace($input,['event'=>$name]),'a','browser',$at); }
    catch (InvalidArgumentException $expected) { $rejected=true; }
    checkConversion($rejected, 'A server-only outcome was accepted from the browser');
}
$db->beginTransaction();
cms_conversion_from_visit($db,$visit,'views',['page'=>$path],$now);
cms_conversion_from_visit($db,$visit,'phone',['page'=>$path,'placement'=>'final','target'=>'40771532949'],$now);
cms_conversion_from_visit($db,$visit,'phone',['page'=>'/servicii/seo/','placement'=>'header','target'=>'40771532949'],$now);
cms_conversion_from_visit($db,$visit,'phone',['page'=>'/servicii/seo/','placement'=>'header','target'=>'other'],$now);
cms_conversion_from_visit($db,$visit,'whatsapp',['page'=>'/contact/','placement'=>'contact-form','target'=>'40771532949'],$now);
cms_conversion_from_visit($db,$visit,'email',['page'=>'/contact/','placement'=>'page'],$now);
cms_conversion_increment($db,$slug,'audits',$day);
$db->commit();
$report=cms_article_stats_report($db,$slug,['period'=>'7']);
foreach (['ai_views','intro_quote','assisted_phone','handoffs','assisted_email','audits'] as $name) {
    checkConversion($report['totals'][$name]===1 && $report['series'][$day][$name]===1, 'Wrong '.$name);
}
checkConversion($report['totals']['phone']===0 && $report['totals']['assisted_whatsapp']===0, 'Double contact');
$summary=cms_conversion_summary($db,[['slug'=>$slug,'title'=>'Test','status'=>'published']],7);
checkConversion(count($summary['rows'])===1 && $summary['rows'][0]['audits']===1, 'Missing aggregate');
$view->execute(['5','abc',$at,$day,'views','/stiri/ultima-stire/','page','other']);
checkConversion(cms_conversion_recent($db,'abc',$at)==='', 'Wrong attribution after a news item');
echo "Conversion counters, receipts, assisted attribution, privacy boundaries and reports OK\n";
