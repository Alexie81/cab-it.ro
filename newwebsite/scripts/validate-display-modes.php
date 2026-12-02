<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/display-modes.php';
function mode_check(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "PASS: $label\n";}
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);cms_modes_schema($db);
$now=cms_modes_datetime('2026-12-02T12:00');
$save=static function(string $action,string $mode,array $extra=[],?int $at=null)use($db,$now){return cms_modes_save($db,['action'=>$action,'mode'=>$mode,'revision'=>cms_modes_read($db)['revision']]+$extra,$at??$now);};
$reject=static function(array $input,string $part='')use($db,$now){$before=cms_modes_read($db);try{cms_modes_save($db,$input+['revision'=>$before['revision']],$now);}catch(InvalidArgumentException|UnexpectedValueException $e){return ($part===''||str_contains($e->getMessage(),$part))&&cms_modes_read($db)===$before;}return false;};
mode_check(cms_modes_current(cms_modes_read($db),$now)['mode']==='standard','New installation defaults to Standard');
$r=$save('activate','new-year');mode_check($r['current']['mode']==='new-year','New Year can be activated');
$r=$save('activate','christmas');mode_check($r['current']['mode']==='christmas'&&$r['state']['manual']['mode']==='christmas','Switching mode leaves only one manual selection');
$r=$save('deactivate','christmas');mode_check($r['current']['mode']==='standard','Switching off returns to Standard');
mode_check($reject(['action'=>'activate','mode'=>[]]),'Invalid mode input is rejected without writes');
mode_check($reject(['action'=>'schedule','mode'=>'new-year','start'=>'','end'=>'2027-01-02T00:00']),'Missing dates are rejected atomically');
mode_check($reject(['action'=>'schedule','mode'=>'new-year','start'=>'2026-12-31T12:00','end'=>'2026-12-31T12:00']),'Empty intervals are rejected');
mode_check($reject(['action'=>'schedule','mode'=>'new-year','start'=>'2026-12-31T12:00','end'=>'2026-12-30T12:00']),'Reverse intervals are rejected');
mode_check($reject(['action'=>'schedule','mode'=>'national-day','start'=>'2026-12-01T00:00','end'=>'2026-12-02T00:00']),'Expired single intervals are rejected');
$r=$save('schedule','new-year',['start'=>'2026-12-31T18:00','end'=>'2027-01-02T06:00','yearly'=>true]);$state=$r['state'];$start=cms_modes_datetime('2026-12-31T18:00');$end=cms_modes_datetime('2027-01-02T06:00');
mode_check(cms_modes_current($state,$start-1)['mode']==='standard'&&cms_modes_current($state,$start)['mode']==='new-year','Schedule starts at the exact Bucharest minute');
mode_check(cms_modes_current($state,$end-1)['mode']==='new-year'&&cms_modes_current($state,$end)['mode']==='standard','Schedule ends at the exact minute');
mode_check(cms_modes_current($state,cms_modes_datetime('2028-01-01T09:00'))['mode']==='new-year','Annual New Year occurrence spans December and January');
mode_check(cms_modes_current($state,$end)['next_change']===cms_modes_datetime('2027-12-31T18:00'),'Next annual start is resolved without a background job');
mode_check($reject(['action'=>'schedule','mode'=>'christmas','start'=>'2026-12-24T00:00','end'=>'2026-12-26T23:00'],'singur interval'),'A second disjoint schedule is also rejected');
mode_check($reject(['action'=>'schedule','mode'=>'christmas','start'=>'2026-12-31T23:00','end'=>'2027-01-03T00:00'],'suprapune'),'Overlapping schedules are rejected');
mode_check($reject(['action'=>'activate','mode'=>'national-day','revision'=>0]),'Stale revisions cannot overwrite the latest configuration');
$r=$save('activate','national-day');mode_check($r['current']['mode']==='national-day'&&$r['state']['manual']['until']===$start,'Manual mode stops at the scheduled start');
$r=$save('cancel','new-year');mode_check($r['current']['mode']==='national-day'&&$r['state']['manual']['until']===null,'Canceling the future interval preserves the active manual mode');
$r=$save('schedule','new-year',['start'=>'2026-12-31T18:00','end'=>'2027-01-02T06:00','yearly'=>true]);
$r=$save('schedule','new-year',['start'=>'2026-12-31T20:00','end'=>'2027-01-02T06:00','yearly'=>true]);mode_check($r['state']['manual']['until']===cms_modes_datetime('2026-12-31T20:00'),'Editing the scheduled start also moves the manual cutoff');
$r=$save('activate','christmas',[],$start+86400);mode_check($r['current']['mode']==='christmas'&&!$r['state']['schedules']['new-year']['enabled'],'Manual override cancels the active annual schedule');
mode_check($reject(['action'=>'schedule','mode'=>'new-year','start'=>'2026-12-31T18:00','end'=>'2028-01-02T06:00','yearly'=>true]),'Annual intervals cannot overlap their own next occurrence');
$r=$save('schedule','national-day',['start'=>'2026-12-01T00:00','end'=>'2026-12-02T00:00','yearly'=>true]);mode_check($r['periods']['national-day']['start']===cms_modes_datetime('2027-12-01T00:00'),'Expired annual template resolves to next year');
$r=$save('cancel','national-day');
$r=$save('schedule','christmas',['start'=>'2028-02-29T10:00','end'=>'2028-03-01T10:00','yearly'=>true]);$future=cms_modes_periods($r['state'],cms_modes_datetime('2029-01-01T00:00'));mode_check($future['christmas']['start']===cms_modes_datetime('2032-02-29T10:00'),'Leap-day repetition skips years with no February 29');
$r=$save('cancel','christmas');
$r=$save('schedule','christmas',['start'=>'2027-03-27T12:00','end'=>'2027-03-29T12:00','yearly'=>true]);$future=cms_modes_periods($r['state'],cms_modes_datetime('2028-03-01T00:00'));mode_check($future['christmas']['start']===cms_modes_datetime('2028-03-27T12:00')&&$future['christmas']['end']===cms_modes_datetime('2028-03-29T12:00'),'Annual repetition preserves local time across daylight saving changes');
mode_check($reject(['action'=>'schedule','mode'=>'christmas','start'=>'2027-03-28T03:30','end'=>'2027-03-29T12:00','yearly'=>true]),'Nonexistent daylight-saving time is rejected');
mode_check($reject(['action'=>'schedule','mode'=>'christmas','start'=>'2027-02-30T12:00','end'=>'2027-03-02T12:00']),'Invalid calendar date is rejected');
$r=$save('cancel','christmas');$save('deactivate','christmas');cms_modes_schema($db);mode_check(cms_modes_current(cms_modes_read($db),$now)['mode']==='standard','Schema reinitialization does not replace saved preferences');
foreach(['2026-12-02T12:00'=>2027,'2026-12-31T23:59'=>2027,'2027-01-01T00:00'=>2027,'2027-03-31T23:59'=>2027,'2027-04-01T00:00'=>2028,'2028-02-29T12:00'=>2028] as $at=>$year){
    mode_check(cms_modes_new_year(cms_modes_datetime($at))===$year,'New Year label at '.$at.' is '.$year);
}
$yearState=['manual'=>['mode'=>'new-year','until'=>null],'schedules'=>[]];
$yearResult=cms_modes_current($yearState,cms_modes_datetime('2027-01-01T00:00'));
mode_check($yearResult['celebration_year']===2027&&$yearResult['label']==='Anul Nou · 2027','API and CMS share the celebration year');
mode_check(cms_modes_new_year(strtotime('2027-03-31T21:00:00Z'))===2028,'Year season switches at Romanian midnight, not UTC midnight');
mode_check(cms_modes_current($state,$now)['celebration_year']===null,'Other themes do not acquire a New Year label');
