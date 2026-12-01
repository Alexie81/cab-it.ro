<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
// Disposable fixture: no production subscriptions, sessions or requests.
$root=sys_get_temp_dir().'/cabit-push-auth-'.bin2hex(random_bytes(6));mkdir($root);
copy(dirname(__DIR__).'/cabit-cms/notifications.php',$root.'/notifications.php');
file_put_contents($root.'/config.php',"<?php const CABIT_STORAGE_DIR=__DIR__;const CABIT_DATABASE_PATH=__DIR__.'/cms.sqlite';");
require $root.'/notifications.php';
function verify_auth(bool $ok,string $label): void {if(!$ok)throw new RuntimeException($label);}
try{
 $cms=new PDO('sqlite:'.CABIT_DATABASE_PATH);$cms->exec('CREATE TABLE admins(id INTEGER PRIMARY KEY,password_hash TEXT);CREATE TABLE admin_devices(token_hash TEXT,admin_id INTEGER,expires_at INTEGER)');
 $cms->prepare('INSERT INTO admins VALUES(1,?)')->execute([password_hash('fixture-password',PASSWORD_DEFAULT)]);
 session_start();$_SESSION['admin_id']=1;
 $db=cms_notice_db();
 $add=static function(string $endpoint)use($db,$cms):void{$db->prepare('INSERT INTO push_devices(admin_id,endpoint,subscription,created_at,updated_at) VALUES(1,?,?,?,?)')->execute([$endpoint,'{}',time(),time()]);cms_push_bind_authorization($cms,1,$endpoint);};
 $count=static fn()=>(int)$db->query('SELECT COUNT(*) FROM push_devices')->fetchColumn();
 $add('fixture-device');cms_push_prune_authorization();verify_auth($count()===1,'authenticated session retained');
 cms_push_revoke_current_device(1);verify_auth($count()===0,'logout revokes device without endpoint in session');
 $add('fixture-expiry');$db->exec('UPDATE push_devices SET auth_expires=0');cms_push_prune_authorization();verify_auth($count()===0,'expired session removed');
 $add('fixture-password');$cms->exec("UPDATE admins SET password_hash='changed'");cms_push_prune_authorization();verify_auth($count()===0,'password change invalidates delivery');
 $_SESSION['device_digest']='fixture-token';$cms->prepare('INSERT INTO admin_devices VALUES(?,1,?)')->execute(['fixture-token',time()+86400]);
 $add('fixture-remembered');cms_push_prune_authorization();verify_auth($count()===1,'remembered device retained while authorized');
 $cms->exec('DELETE FROM admin_devices');cms_push_prune_authorization();verify_auth($count()===0,'revoked remembered device removed');
 echo "PASS: active sessions, logout, session expiry, changed password and revoked remembered devices; no network.\n";
}finally{
 if(session_status()===PHP_SESSION_ACTIVE)session_destroy();
 // The static notice connection remains open until process exit on Windows.
 unset($cms,$db);
 register_shutdown_function(static function()use($root):void{foreach(glob($root.'/*') as $file)@unlink($file);@rmdir($root);});
}
