<?php
declare(strict_types=1);

/** Contact actions are attributed to the last blog article in the same visit, for up to 30 minutes. */
function cms_conversion_article(string $path): string
{
    if (!preg_match('~^/blog/([a-z0-9]+(?:-[a-z0-9]+)*)/$~D', $path, $m)) return '';
    return in_array($m[1], ['arhiva','page'], true) ? '' : $m[1];
}

function cms_conversion_recent(PDO $db, string $visit, int $at): string
{
    $q = $db->prepare("SELECT page FROM acquisition_events
        WHERE visit=? AND kind='views' AND occurred BETWEEN ? AND ?
          AND (page GLOB '/blog/*/' OR page GLOB '/stiri/*/')
        ORDER BY occurred DESC, rowid DESC LIMIT 1");
    $q->execute([$visit, $at-1800, $at]);
    return cms_conversion_article((string)$q->fetchColumn());
}

/** Private server events are never accepted by the public browser counter. */
function cms_conversion_increment(PDO $db, string $slug, string $metric, string $day): void
{
    if ($slug === '' || !in_array($metric, ['handoffs','audits','assisted_phone','assisted_whatsapp','assisted_email','ai_views'], true)) return;
    require_once __DIR__.'/article-statistics.php';
    if (!cms_article_stats_public($slug)) return;
    cms_article_stats_schema($db);
    $query = $db->prepare('INSERT INTO article_metrics(day,slug,event,total) VALUES(?,?,?,1)
        ON CONFLICT(day,slug,event) DO UPDATE SET total=total+1');
    $query->execute([$day,$slug,$metric]);
}

function cms_conversion_from_visit(PDO $db, array $visit, string $event, array $input, DateTimeImmutable $now): void
{
    $slug = cms_conversion_article($input['page']);
    if ($event === 'views') {
        if (!$slug || ($visit['medium'] !== 'ai-referral' && !in_array($visit['source'], ['chatgpt.com','perplexity.ai','claude.ai','gemini.google.com','copilot.microsoft.com'],true))) return;
        $metric = 'ai_views';
    } else {
        $handoff = $event === 'whatsapp' && $input['placement'] === 'contact-form';
        if ($event !== 'email' && ($input['target'] ?? 'other') === 'other') return;
        // On-article clicks are already counted by article-engagement.js.
        if (!$handoff && ($slug !== '' || str_starts_with($input['page'], '/stiri/'))) return;
        if ($input['page'] === '') return;
        $slug = $slug ?: cms_conversion_recent($db, $visit['id'], $now->getTimestamp());
        $metric = $handoff ? 'handoffs' : 'assisted_'.$event;
    }
    cms_conversion_increment($db, $slug, $metric, $now->format('Y-m-d'));
}

/** Only after a new audit request has committed. No form fields or customer identifiers enter article metrics. */
function cms_conversion_saved_audit(array $context): void
{
    if (empty($context['article'])) return;
    try {
        $db = cms_stats_connection();
        cms_conversion_increment($db, $context['article'], 'audits', cms_stats_today()->format('Y-m-d'));
    } catch (Throwable $error) {
        error_log('CAB-IT: indicatorul de audit nu a putut fi actualizat.');
    }
}

function cms_conversion_summary(PDO $db, array $library, int $days): array
{
    if (!in_array($days, [7,30,90], true)) throw new InvalidArgumentException('Interval invalid.');
    $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Bucharest'));
    $from = $today->modify('-'.($days-1).' days')->format('Y-m-d');
    $until = $today->format('Y-m-d');
    $titles = [];
    foreach ($library as $item) {
        if ($item['status'] === 'published') $titles[$item['slug']] = $item['title'];
    }
    $q = $db->prepare('SELECT slug,event,SUM(total) AS n FROM article_metrics WHERE day BETWEEN ? AND ? GROUP BY slug,event');
    $q->execute([$from,$until]);
    $rows = [];
    foreach ($q as $r) {
        $slug = $r['slug'];
        if (!isset($titles[$slug])) continue;
        $rows[$slug] ??= ['slug'=>$slug, 'title'=>$titles[$slug]];
        $rows[$slug][$r['event']] = (int)$r['n'];
    }
    return ['from'=>$from, 'until'=>$until, 'rows'=>array_values($rows)];
}
