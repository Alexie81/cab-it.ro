<?php
declare(strict_types=1);
const CMS_DISPLAY_MODES=['national-day'=>'1 Decembrie','christmas'=>'Crăciun','new-year'=>'Anul Nou · Revelion'];
function cms_modes_schema(PDO $db):void {
    $db->exec("CREATE TABLE IF NOT EXISTS site_display_modes(id INTEGER PRIMARY KEY CHECK(id=1),payload TEXT NOT NULL,revision INTEGER NOT NULL DEFAULT 0)");
    $db->exec("INSERT OR IGNORE INTO site_display_modes(id,payload,revision) VALUES(1,'{\"manual\":null,\"schedules\":{}}',0)");
}
function cms_modes_read(PDO $db):array {
    $row=$db->query('SELECT payload,revision FROM site_display_modes WHERE id=1')->fetch(PDO::FETCH_ASSOC);
    return ['revision'=>(int)$row['revision']]+json_decode($row['payload'],true,16,JSON_THROW_ON_ERROR);
}
function cms_modes_datetime(string $value):int {
    $date=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,new DateTimeZone('Europe/Bucharest'));
    if(!$date||$date->format('Y-m-d\TH:i')!==$value)throw new InvalidArgumentException('Alege o dată și o oră valide, în fusul orar al României.');
    return $date->getTimestamp();
}
/** Resolve the current or next occurrence, preserving Romanian wall-clock time. */
function cms_modes_period(array $period,int $now):?array {
    if(empty($period['enabled']))return null;
    if(empty($period['yearly']))return $period['end']>$now?$period:null;
    $zone=new DateTimeZone('Europe/Bucharest');
    $start=(new DateTimeImmutable('@'.$period['start']))->setTimezone($zone);
    $end=(new DateTimeImmutable('@'.$period['end']))->setTimezone($zone);
    $baseYear=(int)$start->format('Y');$offset=(int)$end->format('Y')-$baseYear;
    $year=(int)(new DateTimeImmutable('@'.$now))->setTimezone($zone)->format('Y');
    // Eight years also covers the leap-year gap across a non-leap century.
    for($y=max($baseYear,$year-1);$y<=max($baseYear,$year)+8;$y++){
        try{$a=cms_modes_datetime($y.$start->format('-m-d\TH:i'));$b=cms_modes_datetime(($y+$offset).$end->format('-m-d\TH:i'));}
        catch(InvalidArgumentException $e){continue;}
        if($b>$now&&$b>$a)return ['start'=>$a,'end'=>$b,'enabled'=>true,'yearly'=>true];
    }
    return null;
}
function cms_modes_periods(array $state,int $now):array {
    $periods=[];foreach($state['schedules'] as $key=>$period)if($resolved=cms_modes_period($period,$now))$periods[$key]=$resolved;
    return $periods;
}
/** A celebration started before New Year keeps the same year throughout January–March. */
function cms_modes_new_year(int $now):int {
    $date=(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Europe/Bucharest'));
    return (int)$date->format('Y')+((int)$date->format('n')>3?1:0);
}
function cms_modes_current(array $state,?int $now=null):array {
    $now??=time();$mode='standard';$source='standard';$until=null;$next=[];
    foreach(cms_modes_periods($state,$now) as $key=>$period){
        if($period['start']>$now)$next[]=$period['start'];
        $next[]=$period['end'];
        if($period['start']<=$now){$mode=$key;$source='scheduled';$until=$period['end'];}
    }
    $manual=$state['manual'];
    if($source==='standard'&&$manual&&($manual['until']===null||$now<$manual['until'])){
        $mode=$manual['mode'];$source='manual';$until=$manual['until'];if($until)$next[]=$until;
    }
    $year=$mode==='new-year'?cms_modes_new_year($now):null;
    return ['mode'=>$mode,'label'=>$year?'Anul Nou · '.$year:(CMS_DISPLAY_MODES[$mode]??'Standard'),'source'=>$source,'until'=>$until,'next_change'=>$next?min($next):null,'server_time'=>$now,'celebration_year'=>$year];
}
function cms_modes_response(array $state,?int $now=null):array {
    $now??=time();return ['state'=>$state,'current'=>cms_modes_current($state,$now),'periods'=>cms_modes_periods($state,$now)];
}
function cms_modes_save(PDO $db,array $input,?int $now=null):array {
    $now??=time();$key=$input['mode']??'';$action=$input['action']??'';
    if(!is_string($key)||!isset(CMS_DISPLAY_MODES[$key])||!is_string($action)||!in_array($action,['activate','deactivate','schedule','cancel'],true))throw new InvalidArgumentException('Alege un mod și o acțiune valide.');
    $db->exec('BEGIN IMMEDIATE');
    try{
        $state=cms_modes_read($db);
        if(!isset($input['revision'])||!is_int($input['revision'])||$input['revision']!==$state['revision'])throw new UnexpectedValueException('Setările au fost schimbate în altă fereastră. Reîncarcă înainte să salvezi.');
        $label=CMS_DISPLAY_MODES[$key];
        if($action==='schedule'){
            if(!is_string($input['start']??null)||!is_string($input['end']??null)||!is_bool($input['yearly']??false))throw new InvalidArgumentException('Completează perioada de afișare.');
            $start=cms_modes_datetime($input['start']);$end=cms_modes_datetime($input['end']);$yearly=$input['yearly']??false;
            if($end<=$start)throw new InvalidArgumentException('Data de sfârșit trebuie să fie după început.');
            if(!$yearly&&$end<=$now)throw new InvalidArgumentException('Programarea trebuie să se încheie în viitor.');
            $anniversary=(new DateTimeImmutable('@'.$start))->setTimezone(new DateTimeZone('Europe/Bucharest'))->modify('+1 year')->getTimestamp();
            if($yearly&&$end>$anniversary)throw new InvalidArgumentException('Un interval repetat anual nu poate depăși un an.');
            $period=['start'=>$start,'end'=>$end,'enabled'=>true,'yearly'=>$yearly];$resolved=cms_modes_period($period,$now);
            foreach(cms_modes_periods($state,$now) as $other=>$p){
                if($other===$key)continue;
                if($resolved['start']<$p['end']&&$resolved['end']>$p['start'])throw new InvalidArgumentException('Intervalul se suprapune cu modul '.CMS_DISPLAY_MODES[$other].'. Anulează programarea existentă înainte de a programa alt mod.');
                throw new InvalidArgumentException('Există deja o programare pentru '.CMS_DISPLAY_MODES[$other].'. Este permis un singur interval programat în total. Anulează-l mai întâi.');
            }
            $state['schedules'][$key]=$period;
            if($state['manual']){
                if($resolved['start']<=$now)$state['manual']=null;
                elseif($state['manual']['until']===null||$state['manual']['until']>$now)$state['manual']['until']=$resolved['start'];
            }
            $message='Modul de afișare '.$label.' a fost programat'.($yearly?' cu repetare anuală':'').' cu succes.';
        }elseif($action==='activate'){
            $next=[];
            foreach($state['schedules'] as &$p){
                $resolved=cms_modes_period($p,$now);if(!$resolved)continue;
                if($resolved['start']<=$now)$p['enabled']=false;else $next[]=$resolved['start'];
            }unset($p);
            $state['manual']=['mode'=>$key,'until'=>$next?min($next):null];
            $message='Modul de afișare '.$label.' a fost activat cu succes.';
        }else{
            $period=isset($state['schedules'][$key])?cms_modes_period($state['schedules'][$key],$now):null;
            if($action==='cancel'&&isset($state['schedules'][$key])){
                $state['schedules'][$key]['enabled']=false;
                if($period&&$period['start']>$now&&$state['manual']&&$state['manual']['until']===$period['start'])$state['manual']['until']=null;
            }
            if($action==='deactivate'){
                if(($state['manual']['mode']??'')===$key)$state['manual']=null;
                if($period&&$period['start']<=$now)$state['schedules'][$key]['enabled']=false;
            }
            $message=$action==='cancel'?'Programarea pentru '.$label.' a fost anulată.':'Modul de afișare '.$label.' a fost dezactivat.';
        }
        $revision=++$state['revision'];$payload=$state;unset($payload['revision']);
        $q=$db->prepare('UPDATE site_display_modes SET payload=?,revision=? WHERE id=1');$q->execute([json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$revision]);$db->exec('COMMIT');
        return cms_modes_response($state,$now)+['message'=>$message];
    }catch(Throwable $e){$db->exec('ROLLBACK');throw $e;}
}
