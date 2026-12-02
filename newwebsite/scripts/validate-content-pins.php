<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/content-pins.php';
require_once __DIR__.'/../cabit-cms/articles-list.php';
require_once __DIR__.'/../cabit-cms/blog-pagination.php';
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);cms_pins_schema($db);
$now=cms_modes_datetime('2026-12-02T12:00');$library=[];
foreach(['first','second','third','draft','future'] as $i=>$slug)$library[]=['slug'=>$slug,'title'=>$slug,'status'=>$slug==='draft'?'draft':($slug==='future'?'scheduled':'published'),'timestamp'=>$slug==='future'?$now+86400:$now-$i*86400,'topic'=>'Tech','excerpt'=>'Text','keywords'=>'','date_published'=>date('c',$now-$i*86400)];
$checks=0;
function verify(bool $ok,string $label):void{global $checks;if(!$ok)throw new RuntimeException('FAIL: '.$label);$checks++;echo 'PASS: '.$label."\n";}
function change(string $action,string $slug='first',array $extra=[],string $kind='articles'):array{global $db,$library,$now;return cms_pin_save($db,array_merge(['kind'=>$kind,'slug'=>$slug,'action'=>$action,'revision'=>cms_pin_read($db,$kind)['revision']],$extra),$library,$now);}
function rejected(callable $fn,string $label):void{try{$fn();}catch(InvalidArgumentException|UnexpectedValueException $e){verify(true,$label);return;}verify(false,$label);}
verify(cms_pin_status(cms_pin_read($db,'articles'),$now)['active']===false,'no default pin');
$r=change('pin');verify($r['active']&&$r['pin']['slug']==='first','immediate pin');
$r=change('pin','second');verify($r['pin']['slug']==='second','new pin replaces previous');
$r=change('pin','third',[],'news');verify($r['pin']['slug']==='third'&&cms_pin_read($db,'articles')['pin']['slug']==='second','news and article pins independent');
rejected(fn()=>change('pin','draft'),'draft cannot be pinned');
rejected(fn()=>change('pin','missing'),'missing content rejected');
rejected(fn()=>change('pin','first',[],'invalid'),'unknown library rejected');
rejected(fn()=>change('pin','first',['revision'=>0]),'concurrent stale save rejected');
rejected(fn()=>change('unpin','first'),'cannot unpin a different selected article');
verify(cms_pin_read($db,'articles')['pin']['slug']==='second','rejected saves leave pin unchanged');
$r=change('schedule','first',['start'=>'2026-12-31T23:00','end'=>'2027-01-02T06:00','yearly'=>true]);
verify(!$r['active']&&$r['pin']['slug']==='first','schedule replaces manual pin, remains inactive before start');
verify(cms_pin_status($r,cms_modes_datetime('2026-12-31T23:00'))['active'],'start boundary inclusive');
verify(!cms_pin_status($r,cms_modes_datetime('2027-01-02T06:00'))['active'],'end boundary exclusive');
verify(cms_pin_status($r,cms_modes_datetime('2028-01-01T10:00'))['active'],'annual cross-year recurrence');
verify(!cms_pin_status($r,cms_modes_datetime('2028-06-01T10:00'))['active'],'annual interval inactive between occurrences');
verify(cms_pin_status($r,cms_modes_datetime('2028-06-01T10:00'))['period']['start']===cms_modes_datetime('2028-12-31T23:00'),'next annual occurrence');
rejected(fn()=>change('schedule','first',['start'=>'2026-12-03T10:00','end'=>'2026-12-02T10:00']),'reversed interval rejected');
rejected(fn()=>change('schedule','first',['start'=>'2026-11-01T10:00','end'=>'2026-11-02T10:00']),'expired one-time interval rejected');
rejected(fn()=>change('schedule','first',['start'=>'2026-12-02T13:00','end'=>'2027-12-03T13:00','yearly'=>true]),'self-overlapping annual interval rejected');
rejected(fn()=>change('schedule','first',['start'=>'2027-03-28T03:30','end'=>'2027-03-29T04:30']),'nonexistent daylight saving time rejected');
rejected(fn()=>change('schedule','future',['start'=>'2026-12-02T13:00','end'=>'2026-12-02T16:00']),'pin cannot end before scheduled publication');
$r=change('unpin','first');verify(!$r['active']&&$r['pin']===null,'unpin cancels annual recurrence');
$r=change('schedule','second',['start'=>'2026-12-02T11:00','end'=>'2026-12-02T13:00']);verify($r['active']&&!cms_pin_status($r,$now+3600)['active'],'one-time expiry');
$ordered=cms_pin_order([['slug'=>'first'],['slug'=>'second'],['slug'=>'third']],'second');verify(array_column($ordered,'slug')===['second','first','third']&&$ordered[0]['pinned'],'pinned ordering stable, without duplicates');
verify(count(cms_pin_order([['slug'=>'first']],'missing'))===1,'pin does not inject unpublished or deleted content');
$listed=cms_articles_list($library,['status'=>'published','public_pin'=>'second','per_page'=>10],$now);verify($listed['rows'][0]['slug']==='second'&&count($listed['rows'])===3,'pin applied before public pagination after publication filter');
$listed=cms_articles_list($library,['status'=>'published','q'=>'third','public_pin'=>'second'],$now);verify(count($listed['rows'])===1&&$listed['rows'][0]['slug']==='third','search does not insert unrelated pinned content');
$html=cabit_blog_archive_card(['slug'=>'second','title'=>'Example','url'=>'/blog/second/','pinned'=>true]);verify(str_contains($html,'content-pin-badge')&&str_contains($html,'Fixat'),'public pin marker rendered');
cms_pins_schema($db);verify(cms_pin_read($db,'articles')['pin']['slug']==='second','schema migration is idempotent');
echo "Verified $checks pin checks.\n";
