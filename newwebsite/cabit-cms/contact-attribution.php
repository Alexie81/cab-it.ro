<?php
declare(strict_types=1);

/** Local, cookie-free visit attribution. Never store raw IPs, user agents, query strings or ad click IDs. */
function cms_acquisition_schema(PDO $db): void
{
    $db->exec('CREATE TABLE IF NOT EXISTS acquisition_visits (
        id TEXT PRIMARY KEY, visitor TEXT NOT NULL, started INTEGER NOT NULL, seen INTEGER NOT NULL,
        source TEXT NOT NULL, medium TEXT NOT NULL, campaign TEXT NOT NULL, landing TEXT NOT NULL
    )');
    $db->exec('CREATE INDEX IF NOT EXISTS acquisition_visitor ON acquisition_visits(visitor, seen)');
    $db->exec('CREATE TABLE IF NOT EXISTS acquisition_events (
        id TEXT PRIMARY KEY, visit TEXT NOT NULL, occurred INTEGER NOT NULL, day TEXT NOT NULL,
        kind TEXT NOT NULL, page TEXT NOT NULL, placement TEXT NOT NULL, target TEXT NOT NULL
    )');
    $db->exec('CREATE INDEX IF NOT EXISTS acquisition_day ON acquisition_events(day, kind)');
    $db->exec('CREATE INDEX IF NOT EXISTS acquisition_visit_timeline ON acquisition_events(visit, kind, occurred)');
}

function cms_acquisition_token(mixed $value): string
{
    if (!is_string($value) || !preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,79}$/D', $value)
        || preg_match('/\d{7,}/', $value)) return '';
    return strtolower($value);
}

function cms_acquisition_path(mixed $value): string
{
    if (!is_string($value) || strlen($value) > 250) return '';
    $path = explode('?', explode('#', $value)[0])[0];
    if (!preg_match('~^/(?:[a-zA-Z0-9_-]+/)*(?:[a-zA-Z0-9_-]+(?:\.html)?)?$~D', $path)
        || preg_match('~adminpanel|storage|uploads|\d{7,}~i', $path)) return '';
    return $path;
}

function cms_acquisition_input(array $input): array
{
    $source = cms_acquisition_token($input['source'] ?? '');
    $medium = cms_acquisition_token($input['medium'] ?? '');
    $campaign = cms_acquisition_token($input['campaign'] ?? '');
    $referrer = cms_acquisition_token($input['referrer'] ?? (isset($input['page'])?'':'internal'));
    if (!$source && !empty($input['paid_google'])) { $source = 'google'; $medium = 'cpc'; }
    if (!$source && $referrer && $referrer !== 'internal') {
        $source = $referrer;
        $medium = 'referral';
        foreach (['google' => '~(^|\.)google\.[a-z.]+$~', 'bing' => '~(^|\.)bing\.com$~',
            'duckduckgo' => '~(^|\.)duckduckgo\.com$~', 'yahoo' => '~(^|\.)yahoo\.com$~'] as $name => $pattern) {
            if (preg_match($pattern, $referrer)) { $source = $name; $medium = 'organic'; break; }
        }
        foreach (['facebook.com','instagram.com','linkedin.com','t.co','tiktok.com'] as $host)
            if ($referrer === $host || str_ends_with($referrer, '.'.$host)) $medium = 'social';
        foreach (['chatgpt.com','perplexity.ai','claude.ai','gemini.google.com','copilot.microsoft.com'] as $host)
            if ($referrer === $host || str_ends_with($referrer, '.'.$host)) $medium = 'ai-referral';
    }
    return ['source'=>$source ?: ($referrer === 'internal' ? 'unknown' : 'direct'),
        'medium'=>$medium ?: ($source ? 'campaign' : 'none'), 'campaign'=>$campaign,
        'page'=>cms_acquisition_path($input['page'] ?? ''),
        'external'=>(bool)$source, 'placement'=>in_array($input['placement'] ?? '',
            ['hero','mid-page','final','sticky','header','footer','assistant','page','contact-form','audit-form'], true) ? $input['placement'] : 'page',
        'target'=>in_array($input['target'] ?? '', ['40771532949','40764198917','40762093915'], true) ? $input['target'] : 'other'];
}

function cms_acquisition_visit(PDO $db, string $visitor, array $raw, int $now, bool $isView): array
{
    $input = cms_acquisition_input($raw);
    $query = $db->prepare('SELECT * FROM acquisition_visits WHERE visitor=? AND seen>=? ORDER BY seen DESC, started DESC LIMIT 1');
    $query->execute([$visitor, $now - 1800]); $visit = $query->fetch();
    $changed = $visit && $isView && $input['external'] && ($visit['source'] !== $input['source']
        || $visit['medium'] !== $input['medium'] || $visit['campaign'] !== $input['campaign']);
    if (!$visit || $changed) {
        $visit = ['id'=>bin2hex(random_bytes(16)), 'visitor'=>$visitor, 'started'=>$now, 'seen'=>$now,
            'source'=>$input['source'], 'medium'=>$input['medium'], 'campaign'=>$input['campaign'], 'landing'=>$input['page']];
        $db->prepare('INSERT INTO acquisition_visits VALUES (?,?,?,?,?,?,?,?)')->execute(array_values($visit));
    } else $db->prepare('UPDATE acquisition_visits SET seen=? WHERE id=?')->execute([$now, $visit['id']]);
    return $visit;
}

function cms_acquisition_unknown(): array
{
    return ['source'=>'unknown','medium'=>'none','campaign'=>'','landing'=>'','page'=>''];
}

function cms_acquisition_excluded(): bool
{
    if (($_SERVER['HTTP_DNT'] ?? '') === '1' || ($_SERVER['HTTP_SEC_GPC'] ?? '') === '1') return true;
    $cookie = $_COOKIE['cabit_measurement_exclude'] ?? '';
    if (!is_string($cookie) || !preg_match('/^(\d+)\.([a-f0-9]{64})$/D', $cookie, $parts) || (int)$parts[1] < time()) return false;
    $db = cms_stats_connection(); $secret = $db->query('SELECT secret FROM settings WHERE id=1')->fetchColumn();
    return is_string($secret) && hash_equals(hash_hmac('sha256', 'admin:'.$parts[1], $secret), $parts[2]);
}

function cms_acquisition_exclude_admin(): void
{
    $db = cms_stats_connection();
    $db->prepare('INSERT OR IGNORE INTO settings VALUES (1,?,?)')->execute([bin2hex(random_bytes(32)),date('Y-m-d')]);
    $secret = $db->query('SELECT secret FROM settings WHERE id=1')->fetchColumn();
    $expires = time()+86400;
    setcookie('cabit_measurement_exclude', $expires.'.'.hash_hmac('sha256','admin:'.$expires,$secret),
        ['expires'=>$expires,'path'=>'/','secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),'httponly'=>true,'samesite'=>'Lax']);
}

/** Capture the last observed visit; form persistence remains independent of analytics availability. */
function cms_acquisition_for_form(array $raw): array
{
    try {
        require_once __DIR__.'/site-statistics.php';
        if (!empty($raw['disabled']) || cms_acquisition_excluded()) return cms_acquisition_unknown();
        $db = cms_stats_connection();
        $secret = $db->query('SELECT secret FROM settings WHERE id=1')->fetchColumn();
        if (!$secret) return cms_acquisition_unknown();
        $visitor = substr(hash_hmac('sha256', ($_SERVER['REMOTE_ADDR'] ?? '')."\0".($_SERVER['HTTP_USER_AGENT'] ?? ''), $secret),0,32);
        $query = $db->prepare('SELECT id,source,medium,campaign,landing FROM acquisition_visits WHERE visitor=? AND seen>=? ORDER BY seen DESC,started DESC LIMIT 1');
        $query->execute([$visitor,time()-1800]);
        $context = $query->fetch() ?: cms_acquisition_unknown();
        $context['page'] = cms_acquisition_path($raw['page'] ?? '');
        $visit = $context['id'] ?? '';
        unset($context['id']);
        if ($visit && $context['page'] && !str_starts_with($context['page'], '/stiri/')) {
            $context['article'] = cms_conversion_article($context['page']) ?: cms_conversion_recent($db, $visit, time());
        }
        return $context;
    } catch (Throwable) { return cms_acquisition_unknown(); }
}

function cms_lead_schema(PDO $db): void
{
    $db->exec('CREATE TABLE IF NOT EXISTS lead_attribution (
        kind TEXT NOT NULL, request_id INTEGER NOT NULL, context TEXT NOT NULL,
        PRIMARY KEY(kind,request_id)
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS audit_submission_keys (request_key TEXT PRIMARY KEY, request_id INTEGER NOT NULL)');
}

function cms_lead_context_save(PDO $db, string $kind, int $id, array $context): void
{
    $safe = cms_acquisition_unknown();
    foreach (['source','medium','campaign'] as $key) $safe[$key] = cms_acquisition_token($context[$key] ?? '') ?: $safe[$key];
    foreach (['landing','page'] as $key) $safe[$key] = cms_acquisition_path($context[$key] ?? '');
    $db->prepare('INSERT INTO lead_attribution VALUES (?,?,?)')->execute([$kind,$id,json_encode($safe,JSON_THROW_ON_ERROR)]);
}

function cms_lead_context_label(array $context): string
{
    $names = ['unknown'=>'Sursă necunoscută','direct'=>'Direct / sursă indisponibilă','google'=>'Google','bing'=>'Bing'];
    $source = $context['source'] ?? 'unknown';
    return ($names[$source] ?? $source).(!empty($context['medium']) && $context['medium'] !== 'none' ? ' / '.$context['medium'] : '')
        .(!empty($context['campaign']) ? ' · '.$context['campaign'] : '');
}
