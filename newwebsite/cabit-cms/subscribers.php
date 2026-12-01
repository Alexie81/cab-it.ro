<?php
declare(strict_types=1);

/** Newsletter lifecycle; no messages are sent by these management operations. */
function cms_subscriber_schema(PDO $pdo): void
{
    $columns=$pdo->query('PRAGMA table_info(subscribers)')->fetchAll(PDO::FETCH_COLUMN,1);
    foreach(['status'=>"TEXT NOT NULL DEFAULT 'active'",'active_since'=>'TEXT','unsubscribed_at'=>'TEXT','active_seconds'=>'INTEGER NOT NULL DEFAULT 0','version'=>'INTEGER NOT NULL DEFAULT 1','is_demo'=>'INTEGER NOT NULL DEFAULT 0'] as $name=>$definition) {
        if(!in_array($name,$columns,true))$pdo->exec("ALTER TABLE subscribers ADD COLUMN $name $definition");
    }
    $pdo->exec("UPDATE subscribers SET active_since=created_at WHERE status='active' AND active_since IS NULL");
    $pdo->exec('CREATE TABLE IF NOT EXISTS subscriber_events (id INTEGER PRIMARY KEY AUTOINCREMENT, subscriber_id INTEGER NOT NULL, action TEXT NOT NULL, occurred_at TEXT NOT NULL, actor TEXT NOT NULL, FOREIGN KEY(subscriber_id) REFERENCES subscribers(id) ON DELETE CASCADE)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS subscriber_events_owner ON subscriber_events(subscriber_id,id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS subscribers_status_date ON subscribers(status,created_at)');
    $pdo->exec("INSERT INTO subscriber_events (subscriber_id,action,occurred_at,actor) SELECT id,'subscribed',created_at,'website' FROM subscribers s WHERE NOT EXISTS (SELECT 1 FROM subscriber_events e WHERE e.subscriber_id=s.id)");
}

function cms_subscriber_get(PDO $pdo,int $id): array
{
    $q=$pdo->prepare('SELECT * FROM subscribers WHERE id=?');$q->execute([$id]);$row=$q->fetch();
    if(!$row)throw new OutOfBoundsException('Abonatul nu mai există. Reîncarcă lista.');
    return $row;
}

function cms_subscriber_seconds(array $row,?int $now=null): int
{
    $seconds=(int)$row['active_seconds'];
    if($row['status']==='active' && $row['active_since'])$seconds+=max(0,($now??time())-(strtotime($row['active_since'])?:time()));
    return $seconds;
}

function cms_subscriber_duration(int $seconds): string
{
    $days=intdiv(max(0,$seconds),86400);
    if($days>=365)return intdiv($days,365).' '.(intdiv($days,365)===1?'an':'ani').($days%365?' · '.($days%365).' '.($days%365===1?'zi':'zile'):'');
    if($days)return $days===1?'O zi':$days.' zile';
    $hours=intdiv($seconds,3600);if($hours)return $hours.' '.($hours===1?'oră':'ore');
    $minutes=intdiv($seconds,60);return $minutes ? $minutes.' min' : 'Sub un minut';
}

function cms_subscriber_public(array $row): array
{
    unset($row['ip_hash']);$row['id']=(int)$row['id'];$row['version']=(int)$row['version'];$row['is_demo']=(bool)$row['is_demo'];
    $row['duration']=cms_subscriber_duration(cms_subscriber_seconds($row));
    return $row;
}

function cms_subscriber_change(PDO $pdo,int $id,string $action,int $version,string $actor='admin'): void
{
    if(!in_array($action,['unsubscribe','resubscribe','delete'],true))throw new InvalidArgumentException('Acțiune necunoscută.');
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $row=cms_subscriber_get($pdo,$id);
        if($version!==(int)$row['version'])throw new UnexpectedValueException('Abonarea a fost modificată între timp. Redeschide detaliile.');
        if($action==='delete') {
            // Physical removal also removes the address from the active recipients and its history.
            $pdo->prepare('DELETE FROM subscribers WHERE id=?')->execute([$id]);
        } else {
            $next=$action==='unsubscribe'?'unsubscribed':'active';
            if($row['status']!==$next){
                $now=date('c');$seconds=cms_subscriber_seconds($row);
                $pdo->prepare('UPDATE subscribers SET status=?,active_since=?,unsubscribed_at=?,active_seconds=?,version=version+1 WHERE id=?')->execute([$next,$next==='active'?$now:null,$next==='unsubscribed'?$now:$row['unsubscribed_at'],$seconds,$id]);
                $pdo->prepare('INSERT INTO subscriber_events(subscriber_id,action,occurred_at,actor) VALUES(?,?,?,?)')->execute([$id,$action==='unsubscribe'?'unsubscribed':'resubscribed',$now,$actor]);
            }
        }
        $pdo->exec('COMMIT');
    }catch(Throwable $e){$pdo->exec('ROLLBACK');throw $e;}
}

function cms_subscriber_filter(array $input): array
{
    $status=(string)($input['status']??'');if(!in_array($status,['','active','unsubscribed'],true))$status='';
    $period=(string)($input['period']??'all');if(!in_array($period,['all','7','30','90','custom'],true))$period='all';
    $from=null;$until=null;$tz=new DateTimeZone('Europe/Bucharest');
    if($period==='custom'){
        foreach(['from','until'] as $key){$raw=(string)($input[$key]??'');$date=DateTimeImmutable::createFromFormat('!Y-m-d',$raw,$tz);if(!$date||$date->format('Y-m-d')!==$raw)throw new InvalidArgumentException('Alege ambele date ale perioadei.');${$key}=$date;}
        if($from>$until)throw new InvalidArgumentException('Data de început trebuie să fie înaintea datei de sfârșit.');
    }elseif($period!=='all'){$until=new DateTimeImmutable('today',$tz);$from=$until->modify('-'.((int)$period-1).' days');}
    return ['status'=>$status,'q'=>mb_substr(trim((string)($input['q']??'')),0,120),'period'=>$period,'from'=>$from,'until'=>$until,'sort'=>in_array(($input['sort']??''),['oldest','email'],true)?$input['sort']:'newest','per_page'=>in_array((int)($input['per_page']??10),[10,20,50],true)?(int)($input['per_page']??10):10,'page'=>max(1,(int)($input['page']??1))];
}

function cms_subscriber_where(array $f,bool $realOnly=false): array
{
    $where='1=1';$params=[];
    if($realOnly)$where.=' AND is_demo=0';
    if($f['status']){$where.=' AND status=?';$params[]=$f['status'];}
    if($f['q']){$where.=" AND (email LIKE ? ESCAPE '\' OR source LIKE ? ESCAPE '\')";$q='%'.strtr($f['q'],['\\'=>'\\\\','%'=>'\\%','_'=>'\\_']).'%';array_push($params,$q,$q);}
    if($f['from']){$where.=' AND julianday(created_at)>=julianday(?) AND julianday(created_at)<julianday(?)';$params[]=$f['from']->format('c');$params[]=$f['until']->modify('+1 day')->format('c');}
    return [$where,$params];
}

function cms_subscriber_list(PDO $pdo,array $f,bool $export=false): array
{
    [$where,$params]=cms_subscriber_where($f,$export);$q=$pdo->prepare('SELECT COUNT(*) FROM subscribers WHERE '.$where);$q->execute($params);$total=(int)$q->fetchColumn();
    $pages=max(1,(int)ceil($total/$f['per_page']));$page=min($f['page'],$pages);
    $order=match($f['sort']){'oldest'=>'created_at ASC,id ASC','email'=>'email COLLATE NOCASE ASC',default=>'created_at DESC,id DESC'};
    $query='SELECT * FROM subscribers WHERE '.$where.' ORDER BY '.$order;
    if(!$export)$query.=' LIMIT '.$f['per_page'].' OFFSET '.(($page-1)*$f['per_page']);
    $q=$pdo->prepare($query);$q->execute($params);$items=array_map('cms_subscriber_public',$q->fetchAll());
    $stats=['all'=>0,'active'=>0,'unsubscribed'=>0];$statFilter=$f;$statFilter['status']='';[$sw,$sp]=cms_subscriber_where($statFilter,true);$q=$pdo->prepare('SELECT status,COUNT(*) n FROM subscribers WHERE '.$sw.' GROUP BY status');$q->execute($sp);
    foreach($q as $r){$stats[$r['status']]=(int)$r['n'];$stats['all']+=(int)$r['n'];}
    $activeTotal=(int)$pdo->query("SELECT COUNT(*) FROM subscribers WHERE status='active' AND is_demo=0")->fetchColumn();
    return ['items'=>$items,'total'=>$total,'page'=>$page,'pages'=>$pages,'per_page'=>$f['per_page'],'stats'=>$stats,'active_total'=>$activeTotal];
}

function cms_subscriber_excel(PDO $pdo,array $filter): \Shuchkin\SimpleXLSXGen
{
    require_once __DIR__.'/vendor/simplexlsxgen/SimpleXLSXGen.php';
    $data=cms_subscriber_list($pdo,$filter,true);$text=static fn($s)=>"\0".(string)$s;
    $heading=static fn($s)=>'<style height="28" bgcolor="#EAF1FB" color="#234567"><b>'.$s.'</b></style>';
    $rows=[array_map($heading,['Email','Status','Prima abonare','Abonare activă din','Ultima dezabonare','Durată activă (zile)','Sursă'])];
    foreach($data['items'] as $r)$rows[]=[$text($r['email']),$r['status']==='active'?'Abonat':'Dezabonat',$text($r['created_at']),$text($r['active_since']),$text($r['unsubscribed_at']),round(cms_subscriber_seconds($r)/86400,2),$text($r['source'])];
    $xlsx=new \Shuchkin\SimpleXLSXGen();$xlsx->setDefaultFont('Aptos')->setDefaultFontSize(11)->setAuthor('CAB-IT Expert')->setTitle('Abonați newsletter');
    $xlsx->addSheet([['Abonați · CAB-IT Expert'],['Exportat la',date('d.m.Y H:i')],['Înregistrări exportate',count($data['items'])],['Abonați activi',count(array_filter($data['items'],fn($r)=>$r['status']==='active'))],['Dezabonați',count(array_filter($data['items'],fn($r)=>$r['status']==='unsubscribed'))],['Selecție',$filter['status']==='active'?'Doar abonații activi':($filter['status']==='unsubscribed'?'Doar dezabonații':'Toate stările')],['Perioada primei abonări',$filter['from']?$filter['from']->format('d.m.Y').' – '.$filter['until']->format('d.m.Y'):'Toată perioada']], 'Sumar')->setColWidth('A',32)->setColWidth('B',36);
    $xlsx->addSheet($rows,'Abonați')->setColWidth('A',36)->setColWidth('B',18)->setColWidth('C:E',28)->setColWidth('F',23)->setColWidth('G',26)->freezePanes('B2')->autoFilter('A1:G'.max(1,count($rows)));
    return $xlsx;
}
