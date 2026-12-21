<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/contact-attribution.php';
require_once __DIR__ . '/article-conversions.php';

function cms_stats_today(): DateTimeImmutable
{
    return new DateTimeImmutable('today', new DateTimeZone('Europe/Bucharest'));
}

function cms_stats_connection(): PDO
{
    $db = new PDO('sqlite:' . CABIT_STORAGE_DIR . '/site-statistics.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA busy_timeout = 3000');
    $db->exec('CREATE TABLE IF NOT EXISTS settings (
        id INTEGER PRIMARY KEY CHECK(id = 1), secret TEXT NOT NULL, cleaned_on TEXT NOT NULL
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS traffic (
        day TEXT NOT NULL, visitor TEXT NOT NULL, views INTEGER NOT NULL DEFAULT 0,
        phone INTEGER NOT NULL DEFAULT 0, whatsapp INTEGER NOT NULL DEFAULT 0, email INTEGER NOT NULL DEFAULT 0,
        PRIMARY KEY(day, visitor)
    ) WITHOUT ROWID');
    $db->exec('CREATE TABLE IF NOT EXISTS hourly_traffic (
        hour INTEGER NOT NULL, visitor TEXT NOT NULL, views INTEGER NOT NULL DEFAULT 0,
        phone INTEGER NOT NULL DEFAULT 0, whatsapp INTEGER NOT NULL DEFAULT 0, email INTEGER NOT NULL DEFAULT 0,
        PRIMARY KEY(hour, visitor)
    ) WITHOUT ROWID');
    cms_acquisition_schema($db);
    return $db;
}

function cms_stats_record(string $event, string $address, string $agent, array $metadata = [], bool $acceptedForm = false): void
{
    if (!in_array($event, ['views', 'phone', 'whatsapp', 'email'], true) || $address === '' || $agent === ''
        || preg_match('/bot|crawler|spider|preview|headless/i', $agent)) {
        return;
    }
    $db = cms_stats_connection();
    $now = new DateTimeImmutable('now', new DateTimeZone('Europe/Bucharest'));
    $hour = intdiv($now->getTimestamp(), 3600);
    $today = $now->setTime(0, 0);
    $day = $today->format('Y-m-d');
    $db->beginTransaction();
    try {
        // The first write also serializes initialization and daily housekeeping.
        $db->prepare('INSERT OR IGNORE INTO settings VALUES (1, ?, ?)')->execute([bin2hex(random_bytes(32)), $day]);
        $settings = $db->query('SELECT secret, cleaned_on FROM settings WHERE id = 1')->fetch();
        if ($settings['cleaned_on'] < $day) {
            $db->prepare('DELETE FROM traffic WHERE day < ?')->execute([$today->modify('-89 days')->format('Y-m-d')]);
            $db->prepare('DELETE FROM hourly_traffic WHERE hour < ?')->execute([intdiv($today->modify('-89 days')->getTimestamp(), 3600)]);
            $db->prepare('DELETE FROM acquisition_events WHERE occurred < ?')->execute([$today->modify('-89 days')->getTimestamp()]);
            $db->prepare('DELETE FROM acquisition_visits WHERE seen < ?')->execute([$today->modify('-89 days')->getTimestamp()]);
            $db->prepare('UPDATE settings SET cleaned_on = ? WHERE id = 1')->execute([$day]);
        }
        // Only a keyed digest is persisted, never the address or user agent.
        $visitor = substr(hash_hmac('sha256', $address . "\0" . $agent, $settings['secret']), 0, 32);
        $eventId = is_string($metadata['id'] ?? null) && preg_match('/^[a-zA-Z0-9_-]{16,80}$/D', $metadata['id'])
            ? $metadata['id'] : bin2hex(random_bytes(16));
        $existing = $db->prepare('SELECT 1 FROM acquisition_events WHERE id=?');
        $existing->execute([$eventId]);
        if ($existing->fetchColumn()) { $db->commit(); return; }
        $input = cms_acquisition_input($metadata);
        if (!$acceptedForm && $input['placement'] === 'contact-form') $input['placement'] = 'page';
        $visit = cms_acquisition_visit($db, $visitor, $metadata, $now->getTimestamp(), $event === 'views');
        $db->prepare('INSERT INTO acquisition_events VALUES (?,?,?,?,?,?,?,?)')->execute([
            $eventId,$visit['id'],$now->getTimestamp(),$day,$event,$input['page'],$input['placement'],$input['target']]);
        $db->prepare("INSERT INTO traffic (day, visitor, $event) VALUES (?, ?, 1)
            ON CONFLICT(day, visitor) DO UPDATE SET $event = $event + 1")->execute([$day, $visitor]);
        $db->prepare("INSERT INTO hourly_traffic (hour, visitor, $event) VALUES (?, ?, 1)
            ON CONFLICT(hour, visitor) DO UPDATE SET $event = $event + 1")->execute([$hour, $visitor]);
        try {
            cms_conversion_from_visit($db, $visit, $event, $input, $now);
        } catch (Throwable $conversionError) {
            error_log('CAB-IT: atribuirea conversiei este indisponibilă.');
        }
        $db->commit();
        if(in_array($event,['phone','whatsapp'],true)){
            require_once __DIR__.'/notifications.php';
            cms_notice_event($event,$event==='phone'?'Clic nou pe apel':'Clic nou pe WhatsApp','Un vizitator a apăsat butonul de contact de pe website.','index.php?section=dashboard','click:'.$event.':'.$visitor.':'.intdiv(time(),60));
        }
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}

function cms_stats_google_history(): array
{
    $file = CABIT_STORAGE_DIR . '/search-console-daily.json';
    if (!is_readable($file)) return [];
    $export = json_decode((string) file_get_contents($file), true);
    if (($export['property'] ?? '') !== 'https://cab-it.ro/' || ($export['searchType'] ?? '') !== 'web') return [];
    $daily = $export['daily'] ?? [];
    if (!is_array($daily)) return [];
    ksort($daily);
    $switch = $export['siteFrom'] ?? null;
    if (!is_string($switch) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $switch)) return [];
    return ['daily' => $daily, 'siteFrom' => $switch];
}

function cms_dashboard_report(PDO $cms, DateTimeImmutable $from, DateTimeImmutable $until, array $google = [],
    ?string $siteFrom = null): array
{
    require_once __DIR__ . '/dashboard-series.php';
    $metrics = ['visitors', 'views', 'audits', 'phone', 'whatsapp', 'email'];
    $start = $from->format('Y-m-d');
    $end = $until->format('Y-m-d');
    $readFrom = $from->modify('first day of this month')->modify('-4 months');
    $siteFrom = $google ? $siteFrom : null;
    $daily = $siteRows = $hourRows = $unique = [];
    $available = true;
    $firstTraffic = $firstHour = $firstAuditHour = null;
    $lastHour = intdiv(min(time(), $until->modify('+1 day')->getTimestamp() - 1), 3600);
    // Inclusive calendar dates: today, two days or three days, in Bucharest time.
    $hourly = $from->diff($until)->days < 3;
    $readHour = intdiv($from->getTimestamp(), 3600) - 24;
    $visitorTotal = 0;
    if (is_file(CABIT_STORAGE_DIR . '/site-statistics.sqlite')) {
        try {
            $db = cms_stats_connection();
            $firstTraffic = $db->query('SELECT MIN(day) FROM traffic')->fetchColumn() ?: null;
            $sumColumns = 'COUNT(CASE WHEN views > 0 THEN 1 END) visitors, SUM(views) views,
                SUM(phone) phone, SUM(whatsapp) whatsapp, SUM(email) email';
            $query = $db->prepare("SELECT day, $sumColumns FROM traffic WHERE day BETWEEN ? AND ? GROUP BY day");
            $query->execute([$readFrom->format('Y-m-d'), $end]);
            foreach ($query as $row) {
                $day = $row['day'];
                unset($row['day']);
                $siteRows[$day] = array_map('intval', $row);
            }
            $bounds = [max($siteFrom ?? $start, $start), $end];
            $query = $db->prepare('SELECT COUNT(DISTINCT visitor) FROM traffic WHERE views > 0 AND day BETWEEN ? AND ?');
            $query->execute($bounds);
            $visitorTotal = (int) $query->fetchColumn();
            foreach (['week' => "date(day,'-6 days','weekday 1')", 'month' => "substr(day,1,7)||'-01'"] as $unit => $expression) {
                $query = $db->prepare("SELECT $expression bucket, COUNT(DISTINCT visitor) n FROM traffic
                    WHERE views > 0 AND day BETWEEN ? AND ? GROUP BY bucket");
                foreach (['all' => max($siteFrom ?? '', $readFrom->format('Y-m-d')), 'shown' => $bounds[0]] as $scope => $lower) {
                    $query->execute([$lower, $end]);
                    foreach ($query as $row) $unique[$scope][$unit][$row['bucket']] = (int) $row['n'];
                }
            }
            if ($hourly) {
                $firstHour = $db->query('SELECT MIN(hour) FROM hourly_traffic')->fetchColumn();
                $query = $db->prepare("SELECT hour, $sumColumns FROM hourly_traffic WHERE hour BETWEEN ? AND ? GROUP BY hour");
                $query->execute([$readHour, $lastHour]);
                foreach ($query as $row) {
                    $hour = $row['hour'];
                    unset($row['hour']);
                    $hourRows[$hour] = array_map('intval', $row);
                }
            }
        } catch (PDOException $error) {
            $available = false;
            $siteRows = $hourRows = $unique = [];
            $firstTraffic = $firstHour = null;
            $visitorTotal = 0;
        }
    }

    $epoch = "CAST(strftime('%s', created_at) AS INTEGER)";
    $firstAudit = $cms->query("SELECT MIN($epoch) FROM audit_requests WHERE is_demo = 0")->fetchColumn();
    $auditStart = $firstTraffic;
    if ($firstAudit !== null && $firstAudit !== false) {
        $firstAuditHour = intdiv((int) $firstAudit, 3600);
        $day = $from->setTimestamp((int) $firstAudit)->format('Y-m-d');
        $auditStart = min($auditStart ?? $day, $day);
    }
    $audits = $cms->prepare("SELECT ($epoch / 3600) hour, COUNT(*) total FROM audit_requests
        WHERE is_demo = 0 AND julianday(created_at) >= julianday(?) AND julianday(created_at) < julianday(?) GROUP BY hour");
    $audits->execute([$readFrom->format(DATE_ATOM), $until->modify('+1 day')->format(DATE_ATOM)]);
    foreach ($audits as $row) {
        $hour = (int) $row['hour'];
        $day = $from->setTimestamp(3600 * $hour)->format('Y-m-d');
        $siteRows[$day]['audits'] = ($siteRows[$day]['audits'] ?? 0) + (int) $row['total'];
        if ($hourly && $hour >= $readHour && $hour <= $lastHour) $hourRows[$hour]['audits'] = (int) $row['total'];
    }

    $history = [];
    $totals = array_fill_keys($metrics, null);
    foreach (new DatePeriod($readFrom, new DateInterval('P1D'), $until->modify('+1 day')) as $date) {
        $day = $date->format('Y-m-d');
        foreach ($metrics as $key) {
            $first = $key === 'audits' ? $auditStart : $firstTraffic;
            $value = $first !== null && $day >= $first ? ($siteRows[$day][$key] ?? 0) : null;
            $imported = $siteFrom !== null && $day < $siteFrom && ($key === 'visitors' || $key === 'views');
            if ($imported) $value = $google[$day][$key === 'visitors' ? 'googleClicks' : 'googleImpressions'] ?? null;
            $history[$day][$key] = $value;
            if ($day < $start) continue;
            $daily[$day][$key] = $value;
            if ($value !== null && ($key !== 'visitors' || $imported)) {
                $totals[$key] = ($totals[$key] ?? 0) + $value;
            }
        }
    }
    if ($available && ($siteFrom === null || $end >= $siteFrom)) {
        $totals['visitors'] = ($totals['visitors'] ?? 0) + $visitorTotal;
        foreach (['views','phone','whatsapp','email'] as $key) $totals[$key] ??= 0;
    }
    $totals['audits'] ??= 0;

    $series = [];
    foreach (['day', 'week', 'month'] as $unit) {
        $series[$unit] = cms_chart_series($history, $unit, $from, $until, $metrics, $unique, $siteFrom);
    }
    if ($hourly) {
        $hours = [];
        for ($h = $readHour; $h <= $lastHour; $h++) {
            $day = $from->setTimestamp($h * 3600)->format('Y-m-d');
            foreach ($metrics as $key) {
                $known = $firstHour !== null && $h >= $firstHour;
                if ($key === 'audits') $known = $known || ($firstAuditHour !== null && $h >= $firstAuditHour);
                if (($key === 'visitors' || $key === 'views') && $siteFrom !== null && $day < $siteFrom) $known = false;
                $hours[$h * 3600][$key] = $known ? ($hourRows[$h][$key] ?? 0) : null;
            }
        }
        $series['hour'] = cms_chart_series($hours, 'hour', $from, $until, $metrics, [], $siteFrom);
    }
    return ['totals' => $totals, 'daily' => $daily, 'series' => $series, 'siteFrom' => $siteFrom];
}
