<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require_once __DIR__.'/../cabit-cms/indexnow.php';
function verify_indexnow(bool $ok): void { if (!$ok) throw new RuntimeException('IndexNow regression on line '.debug_backtrace()[0]['line']); }
$rows = [
    ['state'=>'draft','slug'=>'draft','publish_at'=>1],
    ['state'=>'deleted','slug'=>'never','publish_at'=>1],
    ['state'=>'scheduled','slug'=>'tomorrow','publish_at'=>500],
    ['state'=>'published','slug'=>'hidden','publish_at'=>1,'indexable'=>false],
    ['state'=>'published','slug'=>'active','publish_at'=>1],
    ['state'=>'published','slug'=>'../contact','publish_at'=>1],
];
$base = cabit_indexnow_posts($rows,'blog',100);
$due = cabit_indexnow_posts($rows,'stiri',500);
verify_indexnow(array_keys($base)===['/blog/active/']);
verify_indexnow(array_keys($due)===['/stiri/tomorrow/','/stiri/active/']);
$log = [];
$send = static function($links) use (&$log) { $log[]=$links; return 200; };
$ok = static fn()=>true;
$state = cabit_indexnow_step(null,$base,100,$ok,$send);
verify_indexnow(!$log);
$state = cabit_indexnow_step($state,$base,499,$ok,$send);
verify_indexnow(!$log);
$now = cabit_indexnow_posts($rows,'blog',500);
$state = cabit_indexnow_step($state,$now,500,$ok,$send);
$state = cabit_indexnow_step($state,$now,501,$ok,$send);
verify_indexnow($log===[['/blog/tomorrow/']]);
$now['/blog/active/']='revision-2';
$state=cabit_indexnow_step($state,$now,600,$ok,static fn()=>429);
verify_indexnow($state['next']>=4200 && $state['pending']===1);
verify_indexnow(cabit_indexnow_step($state,$now,610,$ok,$send)===$state);
$state=cabit_indexnow_step($state,$now,4400,$ok,static fn()=>202);
ksort($state['urls']);
ksort($now);
verify_indexnow($state['urls']===$now && $state['sent']===2);
$state=cabit_indexnow_step($state,[],4500,static fn()=>false,$send);
verify_indexnow($state['pending']===2 && count($log)===1);
$state=cabit_indexnow_step($state,[],6600,static fn($url,$removed)=>$removed,$send);
verify_indexnow(count($log)===2 && $state['urls']===[]);
$u=cabit_indexnow_url('/blog/active/');
$a='<link rel="canonical" href="'.$u.'">';
verify_indexnow(cabit_indexnow_ready($u,false,200,$a,''));
verify_indexnow(!cabit_indexnow_ready($u,false,200,'One moment',''));
verify_indexnow(!cabit_indexnow_ready($u,false,200,$a,'X-Robots-Tag: noindex'));
verify_indexnow(!cabit_indexnow_ready($u,false,200,$a.'<meta name="robots" content="noindex,follow">',''));
verify_indexnow(!cabit_indexnow_ready($u,true,503,'',''));
verify_indexnow(cabit_indexnow_ready($u,true,410,'',''));
try { cabit_indexnow_url('/adminpanelcabitro/'); throw new RuntimeException('Private path allowed'); } catch (InvalidArgumentException $expected) {}
echo "OK: publication time, private drafts, revisions, deduplication, withdrawal, exclusions, retry and rate limits.\n";
