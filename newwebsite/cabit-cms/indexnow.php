<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/news.php';
require_once __DIR__.'/commercial-resources.php';

/** Only the local CMS's publication calendars determine which editorial URLs exist. */
function cabit_indexnow_posts(array $posts, string $section, int $now): array
{
    if (!in_array($section,['blog','stiri'],true)) throw new InvalidArgumentException('Unknown section');
    $items = [];
    foreach ($posts as $post) {
        $slug = $post['slug'] ?? '';
        if (!preg_match('~^[a-z0-9][a-z0-9-]*$~D',$slug) || empty($post['publish_at']) ||
            !in_array($post['state'] ?? 'published',['scheduled','published'],true) ||
            !cabit_editorial_visible($post,$now) || !($post['indexable'] ?? true) ||
            !($post['record']['indexable'] ?? true)) continue;
        $path = '/'.$section.'/'.$slug.'/';
        $items[$path] = hash('sha256',json_encode([
            $post['publish_at'], $post['search']['title'] ?? '', $post['search']['description'] ?? '',
            $post['record']['content'] ?? $post['knowledge']['content'] ?? '', $post['search']['image'] ?? '',
            $post['record']['cover_image'] ?? '', $post['record']['seo_metadata'] ?? '',
        ],JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }
    return $items;
}

function cabit_indexnow_snapshot(int $now): array
{
    $urls = [];
    foreach (['blog'=>CABIT_EDITORIAL_DIR, 'stiri'=>CABIT_NEWS_DIR] as $section=>$dir) {
        if (!is_readable($dir.'/schedule.json')) throw new RuntimeException('Calendar unavailable');
        $rows = cabit_editorial_schedule($dir);
        if (!array_is_list($rows) || !$rows) throw new RuntimeException('Missing calendar records');
        $urls += cabit_indexnow_posts($rows,$section,$now);
        unset($rows);
    }
    // The CMS also adds worksheets to existing published articles at render time.
    // Re-notify only articles whose own public example actually changed.
    foreach (cabit_practical_examples() as $slug=>$example) {
        $path = '/blog/'.$slug.'/';
        if (isset($urls[$path])) {
            $urls[$path] = hash('sha256',$urls[$path].json_encode($example,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        }
    }
    return $urls;
}

/** Never send drafts, first-run history, or arbitrary request parameters to IndexNow. */
function cabit_indexnow_diff(array $old, array $now): array
{
    $result = [];
    foreach (array_diff_assoc($now,$old) as $path=>$revision) $result[$path] = $revision;
    foreach (array_diff_key($old,$now) as $path=>$_) $result[$path] = null;
    return $result;
}

function cabit_indexnow_url(string $path): string
{
    if (!preg_match('~^/(?:blog|stiri)/[a-z0-9][a-z0-9-]*/$~D',$path)) throw new InvalidArgumentException('Invalid public path');
    return 'https://cab-it.ro'.$path;
}

/** Check the canonical HTML before notification. A transient challenge or 5xx stays pending. */
function cabit_indexnow_ready(string $url, bool $removed, int $code, string $body, string $headers): bool
{
    if ($removed && in_array($code,[301,308,404,410],true)) return true;
    if ($code !== 200 || !str_contains($body,'<link rel="canonical" href="'.$url.'"')) return false;
    $excluded = preg_match('~^x-robots-tag:[^\r\n]*\b(?:noindex|none)\b~im',$headers)
        || preg_match('~<meta\b(?=[^>]*name=["\']robots["\'])(?=[^>]*content=["\'][^"\']*\b(?:noindex|none)\b)[^>]*>~i',$body);
    return $removed === (bool)$excluded;
}

function cabit_indexnow_check(string $path,bool $removed): bool
{
    $url = cabit_indexnow_url($path);
    $c = curl_init($url);
    curl_setopt_array($c,[CURLOPT_HEADER=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>8,
        CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_ENCODING=>'',CURLOPT_USERAGENT=>'CAB-IT-Publication-Check/1.0']);
    $raw = curl_exec($c);
    $size = (int)curl_getinfo($c,CURLINFO_HEADER_SIZE);
    return is_string($raw) && cabit_indexnow_ready($url,$removed,(int)curl_getinfo($c,CURLINFO_RESPONSE_CODE),
        substr($raw,$size),substr($raw,0,$size));
}

function cabit_indexnow_send(array $paths,string $root): int
{
    $files = array_values(array_filter(glob($root.'/*.txt') ?: [],
        static fn($f)=>preg_match('~^[a-f0-9]{32}\.txt$~D',basename($f))));
    if (count($files)!==1 || trim((string)file_get_contents($files[0])) !== basename($files[0],'.txt')) {
        throw new RuntimeException('Invalid IndexNow ownership file');
    }
    $payload = ['host'=>'cab-it.ro','key'=>basename($files[0],'.txt'),
        'keyLocation'=>'https://cab-it.ro/'.basename($files[0]),'urlList'=>array_map('cabit_indexnow_url',$paths)];
    $c = curl_init('https://api.indexnow.org/indexnow');
    curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>18,CURLOPT_CONNECTTIMEOUT=>5,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json; charset=utf-8'],
        CURLOPT_POSTFIELDS=>json_encode($payload,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)]);
    return curl_exec($c) === false ? 0 : (int)curl_getinfo($c,CURLINFO_RESPONSE_CODE);
}

/** Retry changes after failures, without delaying publication or retrying deleted drafts. */
function cabit_indexnow_step(?array $state,array $visible,int $at,callable $check,callable $send): array
{
    if ($state===null) return ['urls'=>$visible,'initialized'=>$at,'sent'=>0,'checked'=>$at,'next'=>0];
    if (($state['next'] ?? 0)>$at) return $state;
    $diff = cabit_indexnow_diff($state['urls'],$visible);
    if (!$diff) return array_replace($state,['checked'=>$at,'next'=>0,'failures'=>0,'pending'=>0]);
    $pending = $batch = [];
    $checked = 0;
    foreach ($diff as $path=>$revision) {
        if (($state['delayed'][$path] ?? 0)>$at) { $pending[$path]=$state['delayed'][$path]; continue; }
        if (++$checked>20) break;
        if ($check($path,$revision===null)) $batch[$path]=$revision;
        else $pending[$path]=$at+1800;
    }
    $state['checked']=$at;
    $state['delayed']=$pending;
    $state['pending']=count($diff);
    if (!$batch) return $state;
    $status = $send(array_keys($batch));
    $state['status']=$status;
    if (!in_array($status,[200,202],true)) {
        $failures=min(8,1+($state['failures'] ?? 0));
        $state['failures']=$failures;
        $state['next']=$at+max($status===429?3600:900, min(86400,450*(2**$failures)));
        return $state;
    }
    foreach ($batch as $path=>$revision) {
        if ($revision===null) unset($state['urls'][$path]);
        else $state['urls'][$path]=$revision;
    }
    $state['pending']-=count($batch);
    $state['sent']+=count($batch);
    $state['last_submission']=$at;
    $state['last_batch']=array_keys($batch);
    $state['failures']=$state['next']=0;
    return $state;
}
