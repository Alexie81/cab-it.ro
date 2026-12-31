<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/indexnow.php';

// Invoke from cPanel Cron Jobs. The protected state never contains private drafts, credentials or article bodies.
$root = dirname(__DIR__);
$dir = $root.'/storage/indexnow';
$stateFile = $dir.'/status.json';
try {
    if (!is_dir($dir) && !mkdir($dir,0700,true) && !is_dir($dir)) throw new RuntimeException('Cannot initialize storage');
    $lock = fopen($dir.'/run.lock','c');
    if (!$lock) throw new RuntimeException('Cannot open lock');
    if (!flock($lock,LOCK_EX|LOCK_NB)) exit;
    $now = time();
    $state = is_file($stateFile) ? json_decode((string)file_get_contents($stateFile),true,512,JSON_THROW_ON_ERROR) : null;
    if (($state['next'] ?? 0)>$now) exit;
    $visible = cabit_indexnow_snapshot($now);
    if (isset($state['urls']) && count($state['urls']) - count($visible) > 50) throw new RuntimeException('Check calendar before bulk removal');
    $result = cabit_indexnow_step($state,$visible,$now,'cabit_indexnow_check',
        static fn($paths)=>cabit_indexnow_send($paths,$root));
    $json = json_encode($result,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
    if (file_put_contents($stateFile.'.tmp',$json,LOCK_EX)!==strlen($json) || !rename($stateFile.'.tmp',$stateFile)) {
        throw new RuntimeException('Cannot persist state');
    }
    if (!empty($result['failures'])) {
        fwrite(STDERR,"IndexNow HTTP ".(int)$result['status'].". Retry scheduled.\n");
        exit(1);
    }
} catch (Throwable $e) {
    fwrite(STDERR,'IndexNow job failed ('.get_class($e).', line '.$e->getLine().").\n");
    exit(1);
}
