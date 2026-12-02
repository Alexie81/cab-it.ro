<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

/** Private event inbox. It never writes to the website's visitor counts. */
function cms_notice_db(): PDO
{
    static $db;
    if ($db instanceof PDO) return $db;
    $db = new PDO('sqlite:' . CABIT_STORAGE_DIR . '/cms-notifications.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA journal_mode=WAL; PRAGMA busy_timeout=5000; PRAGMA foreign_keys=ON');
    $db->exec('CREATE TABLE IF NOT EXISTS notices (id INTEGER PRIMARY KEY, admin_id INTEGER NOT NULL, kind TEXT NOT NULL, title TEXT NOT NULL, body TEXT NOT NULL, url TEXT NOT NULL, created_at INTEGER NOT NULL, read_at INTEGER);
      CREATE INDEX IF NOT EXISTS notice_owner ON notices(admin_id,created_at);
      CREATE TABLE IF NOT EXISTS notice_keys (event_key TEXT PRIMARY KEY, created_at INTEGER NOT NULL);
      CREATE TABLE IF NOT EXISTS push_devices (id INTEGER PRIMARY KEY, admin_id INTEGER NOT NULL, endpoint TEXT UNIQUE NOT NULL, subscription TEXT NOT NULL, created_at INTEGER NOT NULL, updated_at INTEGER NOT NULL);
      CREATE TABLE IF NOT EXISTS push_jobs (id INTEGER PRIMARY KEY, notice_id INTEGER NOT NULL REFERENCES notices(id) ON DELETE CASCADE, device_id INTEGER NOT NULL REFERENCES push_devices(id) ON DELETE CASCADE, attempts INTEGER NOT NULL DEFAULT 0, next_at INTEGER NOT NULL, last_error TEXT, UNIQUE(notice_id,device_id));
      CREATE TABLE IF NOT EXISTS notice_settings (key TEXT PRIMARY KEY, value TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS article_drafts (draft_key TEXT PRIMARY KEY, admin_id INTEGER NOT NULL, title TEXT NOT NULL, fields TEXT NOT NULL, updated_at INTEGER NOT NULL, notified INTEGER NOT NULL DEFAULT 0)');
    $columns=$db->query('PRAGMA table_info(notices)')->fetchAll(PDO::FETCH_COLUMN,1);
    if(!in_array('note',$columns,true))$db->exec("ALTER TABLE notices ADD COLUMN note TEXT NOT NULL DEFAULT ''");
    $deviceColumns=$db->query('PRAGMA table_info(push_devices)')->fetchAll(PDO::FETCH_COLUMN,1);
    foreach(['session_hash'=>"TEXT NOT NULL DEFAULT ''",'remember_hash'=>"TEXT NOT NULL DEFAULT ''",'auth_hash'=>"TEXT NOT NULL DEFAULT ''",'auth_expires'=>'INTEGER NOT NULL DEFAULT 0'] as $name=>$type){
        if(!in_array($name,$deviceColumns,true))$db->exec("ALTER TABLE push_devices ADD COLUMN $name $type");
    }
    return $db;
}

function cms_notice_add(int $admin, string $kind, string $title, string $body, string $url, string $key, bool $push=true): void
{
    $db=cms_notice_db(); $now=time(); $db->beginTransaction();
    try {
        $insert=$db->prepare('INSERT OR IGNORE INTO notice_keys VALUES (?,?)');$insert->execute([$admin.':'.$key,$now]);
        if (!$insert->rowCount()) { $db->commit();return; }
        $db->prepare('INSERT INTO notices(admin_id,kind,title,body,url,created_at) VALUES (?,?,?,?,?,?)')->execute([$admin,$kind,mb_substr($title,0,120),mb_substr($body,0,300),$url,$now]);
        $id=(int)$db->lastInsertId();
        if($push) $db->prepare('INSERT INTO push_jobs(notice_id,device_id,next_at) SELECT ?,id,? FROM push_devices WHERE admin_id=?')->execute([$id,$now,$admin]);
        $db->commit();
        if($push)cms_push_after_response();
    } catch(Throwable $error) {if($db->inTransaction())$db->rollBack();throw $error;}
}

/** Failure to record an alert must not prevent a lead or a measurement being saved. */
function cms_notice_event(string $kind, string $title, string $body, string $url, string $key): void
{
    try {
        $cms=new PDO('sqlite:'.CABIT_DATABASE_PATH);$cms->exec('PRAGMA busy_timeout=3000');
        foreach($cms->query('SELECT id FROM admins') as $admin) cms_notice_add((int)$admin['id'],$kind,$title,$body,$url,$key);
    } catch(Throwable $error) {error_log('CMS notification recording failed: '.get_class($error));}
}

function cms_notice_cleanup(): void
{
    $db=cms_notice_db();
    $db->prepare('DELETE FROM notices WHERE read_at IS NOT NULL AND read_at <= ?')->execute([time()-3*86400]);
    // Click deduplication keys have no purpose after their short event window.
    $db->prepare("DELETE FROM notice_keys WHERE event_key LIKE '%:click:%' AND created_at < ?")->execute([time()-7*86400]);
    $db->prepare('DELETE FROM push_jobs WHERE attempts>=6 OR notice_id IN (SELECT id FROM notices WHERE read_at IS NOT NULL OR created_at < ?)')->execute([time()-86400]);
    cms_push_prune_authorization();
}

/** Bind delivery to the same signed-in device, not merely a granted browser permission. */
function cms_push_bind_authorization(PDO $cms, int $admin, string $endpoint): void
{
    $q=$cms->prepare('SELECT password_hash FROM admins WHERE id=?');$q->execute([$admin]);$hash=$q->fetchColumn();
    if(!$hash)throw new RuntimeException('Cont indisponibil.');
    $remember=(string)($_SESSION['device_digest']??'');$expires=time()+max(1440,(int)ini_get('session.gc_maxlifetime'));
    if($remember!==''){
        $q=$cms->prepare('SELECT expires_at FROM admin_devices WHERE token_hash=? AND admin_id=? AND expires_at>?');$q->execute([$remember,$admin,time()]);$expires=(int)$q->fetchColumn();
        if(!$expires)throw new RuntimeException('Autentificarea dispozitivului a expirat.');
    }
    cms_notice_db()->prepare('UPDATE push_devices SET session_hash=?,remember_hash=?,auth_hash=?,auth_expires=? WHERE endpoint=? AND admin_id=?')->execute([hash('sha256',session_id()),$remember,hash('sha256',$hash),$expires,$endpoint,$admin]);
}

function cms_push_prune_authorization(): void
{
    $db=cms_notice_db();$cms=new PDO('sqlite:'.CABIT_DATABASE_PATH);$cms->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $admins=$cms->query('SELECT id,password_hash FROM admins')->fetchAll(PDO::FETCH_KEY_PAIR);
    $hasRemember=(bool)$cms->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='admin_devices'")->fetchColumn();
    $remember=$hasRemember?$cms->prepare('SELECT 1 FROM admin_devices WHERE token_hash=? AND admin_id=? AND expires_at>?'):null;
    $remove=$db->prepare('DELETE FROM push_devices WHERE id=?');
    foreach($db->query('SELECT id,admin_id,remember_hash,auth_hash,auth_expires FROM push_devices')->fetchAll() as $device){
        $hash=$admins[$device['admin_id']]??null;
        $valid=$hash&&(int)$device['auth_expires']>time()&&hash_equals(hash('sha256',$hash),(string)$device['auth_hash']);
        if($valid&&$device['remember_hash']!==''){$remember?->execute([$device['remember_hash'],$device['admin_id'],time()]);$valid=$remember&&(bool)$remember->fetchColumn();}
        if(!$valid)$remove->execute([$device['id']]);
    }
}

function cms_push_revoke_current_device(int $admin): void
{
    cms_notice_db()->prepare('DELETE FROM push_devices WHERE admin_id=? AND (session_hash=? OR endpoint=? OR (remember_hash<>\'\' AND remember_hash=?))')->execute([$admin,hash('sha256',session_id()),(string)($_SESSION['push_endpoint']??''),(string)($_SESSION['device_digest']??'')]);
}

/** New events dispatch after the response; cron only recovers retries and scheduled reminders. */
function cms_push_after_response(): void
{
    static $registered=false;
    if($registered||PHP_SAPI==='cli')return;
    $registered=true;
    register_shutdown_function(static function(): void {
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();
        elseif(function_exists('litespeed_finish_request'))litespeed_finish_request();
        ignore_user_abort(true);
        try{cms_push_drain(null,8);}catch(Throwable $error){error_log('CMS immediate push: '.get_class($error));}
    });
}

function cms_notice_maintenance(): void
{
    cms_notice_cleanup();$db=cms_notice_db();
    require_once __DIR__.'/performance-reports.php';
    try { cms_performance_maintenance(); } catch(Throwable $e) { error_log('Weekly report pending: '.get_class($e)); }
    $q=$db->prepare('SELECT * FROM article_drafts WHERE notified=0 AND updated_at<=?');$q->execute([time()-1800]);
    foreach($q->fetchAll() as $draft){
        cms_notice_add((int)$draft['admin_id'],'draft','Articol de continuat',$draft['title'] ?: 'Ai un articol neterminat salvat în panou.','index.php?section=articles&draft='.rawurlencode($draft['draft_key']),'draft:'.$draft['draft_key']);
        $db->prepare('UPDATE article_drafts SET notified=1 WHERE draft_key=? AND updated_at=?')->execute([$draft['draft_key'],$draft['updated_at']]);
    }
}

function cms_push_autoload(): void { require_once __DIR__.'/push/vendor/autoload.php'; }
function cms_push_keys(): array
{
    $db=cms_notice_db();$q=$db->query("SELECT value FROM notice_settings WHERE key='vapid'");$stored=$q->fetchColumn();
    if($stored)return json_decode($stored,true,512,JSON_THROW_ON_ERROR);
    cms_push_autoload();$keys=\Minishlink\WebPush\VAPID::createVapidKeys();
    $db->prepare("INSERT OR IGNORE INTO notice_settings VALUES ('vapid',?)")->execute([json_encode($keys)]);
    return json_decode($db->query("SELECT value FROM notice_settings WHERE key='vapid'")->fetchColumn(),true,512,JSON_THROW_ON_ERROR);
}

function cms_push_validate(array $subscription): array
{
    $url=$subscription['endpoint']??'';if(!is_string($url)||strlen($url)>2048)throw new InvalidArgumentException('Abonament push invalid.');
    $parts=parse_url($url);$host=strtolower($parts['host']??'');
    // Never let an authenticated client turn the push worker into an arbitrary HTTP client.
    // Chromium also issues subscriptions on kPushMessagingStagingGcmEndpoint (jmt17.google.com).
    // Keep an exact host match: never accept arbitrary *.google.com endpoints.
    $allowed=in_array($host,['fcm.googleapis.com','jmt17.google.com','updates.push.services.mozilla.com','web.push.apple.com'],true)||preg_match('/^[a-z0-9-]+\.notify\.windows\.com$/D',$host);
    if(!$allowed||($parts['scheme']??'')!=='https'||isset($parts['user'])||isset($parts['pass'])||isset($parts['port'])||isset($parts['fragment']))throw new InvalidArgumentException('Acest browser nu oferă un serviciu push compatibil. Încearcă activarea din Chrome, Edge, Firefox sau Safari.');
    foreach(['p256dh'=>65,'auth'=>16] as $key=>$length){
        $value=$subscription['keys'][$key]??null;
        if(!is_string($value)||!preg_match('/^[A-Za-z0-9_=-]+$/D',$value))throw new InvalidArgumentException('Cheie push invalidă.');
        $bytes=base64_decode(strtr($value,'-_','+/'),true);
        if($bytes===false||strlen($bytes)!==$length||($key==='p256dh'&&ord($bytes[0])!==4))throw new InvalidArgumentException('Cheie push invalidă.');
    }
    return ['endpoint'=>$url,'keys'=>$subscription['keys'],'contentEncoding'=>'aes128gcm'];
}

function cms_push_drain(?callable $transportFactory=null, int $budgetSeconds=50): array
{
    $db=cms_notice_db();$lock=fopen(CABIT_STORAGE_DIR.'/cms-push.lock','c');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))return ['sent'=>0,'pending'=>true];
    try {
        cms_notice_maintenance();
        $db->prepare("INSERT OR REPLACE INTO notice_settings VALUES ('worker_heartbeat',?)")->execute([(string)time()]);
        $rows=$db->query('SELECT j.id,j.attempts,d.id AS device_id,d.subscription,n.title,n.body,n.url,n.kind,n.id AS notice_id FROM push_jobs j JOIN push_devices d ON d.id=j.device_id JOIN notices n ON n.id=j.notice_id WHERE j.next_at<='.time().' ORDER BY j.id LIMIT 40')->fetchAll();
        if(!$rows)return ['sent'=>0,'pending'=>false];
        cms_push_autoload();$keys=cms_push_keys();
        $webpush=$transportFactory ? $transportFactory($keys) : new \Minishlink\WebPush\WebPush(['VAPID'=>['subject'=>'mailto:contact@cab-it.ro']+$keys],['TTL'=>3600,'urgency'=>'normal'],10,['allow_redirects'=>false,'connect_timeout'=>5]);
        $sent=0;$deadline=microtime(true)+max(3,$budgetSeconds);
        foreach($rows as $row){
            if(microtime(true)>$deadline)break;
            // Logout may revoke a device after the batch was read.
            $live=$db->prepare('SELECT 1 FROM push_devices WHERE id=? AND auth_expires>?');$live->execute([$row['device_id'],time()]);if(!$live->fetchColumn())continue;
            try {
                $sub=cms_push_validate(json_decode($row['subscription'],true,512,JSON_THROW_ON_ERROR));
                // Lock-screen text intentionally omits client contact details and audit notes.
                $payload=json_encode(['title'=>$row['title'],'body'=>$row['kind']==='performance'?$row['body']:'Deschide CAB-IT pentru detalii.','url'=>$row['url'],'id'=>$row['notice_id']],JSON_UNESCAPED_UNICODE);
                $report=$webpush->sendOneNotification(\Minishlink\WebPush\Subscription::create($sub),$payload);
                if($report->isSuccess()){$db->prepare('DELETE FROM push_jobs WHERE id=?')->execute([$row['id']]);$sent++;continue;}
                if($report->isSubscriptionExpired()){$db->prepare('DELETE FROM push_devices WHERE id=?')->execute([$row['device_id']]);continue;}
                $status=$report->getResponse()?->getStatusCode()??0;
                $reason='HTTP '.$status;
            }catch(Throwable $error){$reason=get_class($error);}
            $db->prepare('UPDATE push_jobs SET attempts=attempts+1,next_at=?,last_error=? WHERE id=?')->execute([time()+min(3600,30*(2**(int)$row['attempts'])),$reason,$row['id']]);
        }
        return ['sent'=>$sent,'pending'=>(bool)$db->query('SELECT COUNT(*) FROM push_jobs')->fetchColumn()];
    } finally {flock($lock,LOCK_UN);fclose($lock);}
}
