<?php
declare(strict_types=1);
require_once __DIR__ . '/audit-search.php';

function cms_audit_statuses(): array
{
    return ['new' => 'Nou', 'in_progress' => 'În lucru', 'delivered' => 'Livrat'];
}

function cms_audit_filters(array $input): array
{
    $input = array_filter($input, 'is_string');
    $zone = new DateTimeZone('Europe/Bucharest');
    $today = new DateTimeImmutable('today', $zone);
    $period = in_array($input['period'] ?? '', ['7', '30', '90', 'custom'], true) ? $input['period'] : 'all';
    $from = $until = null;
    if ($period === 'custom') {
        foreach (['from', 'until'] as $key) {
            $raw = is_string($input[$key] ?? null) ? $input[$key] : '';
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $raw, $zone);
            if (!$date || $date->format('Y-m-d') !== $raw) throw new InvalidArgumentException('Alege data de început și data de sfârșit.');
            $$key = $date;
        }
        if ($from > $until) throw new InvalidArgumentException('Data de început trebuie să fie înaintea datei de sfârșit.');
    } elseif ($period !== 'all') {
        $until = $today;
        $from = $today->modify('-' . ((int) $period - 1) . ' days');
    }
    $query = mb_substr(trim($input['q'] ?? ''), 0, 100);
    $search = cms_audit_search_plan($query, $today);
    if ($period === 'all' && $search['from']) { $from=$search['from']; $until=$search['until']; }
    elseif ($period !== 'all' && $search['from']) { $search['hints'][]='Intervalul ales are prioritate'; }
    return [
        'period' => $period, 'from' => $from, 'until' => $until,
        'q' => $query, 'search' => $search,
        'per_page' => in_array((int)($input['per_page'] ?? 10), [10,20,50], true) ? (int)($input['per_page'] ?? 10) : 10,
        'status' => isset(cms_audit_statuses()[$input['status'] ?? '']) ? $input['status'] : '',
        'sort' => in_array($input['sort'] ?? '', ['oldest', 'newest'], true) ? $input['sort'] : 'priority',
    ];
}

function cms_audit_safe_website(string $url): string
{
    return filter_var($url, FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['https', 'http'], true) ? $url : '';
}

function cms_audit_query(array $filter, bool $includeDemo = true): array
{
    $where = ['1=1']; $params = [];
    if (!$includeDemo) $where[] = 'is_demo = 0';
    if ($filter['from']) {
        $where[] = 'julianday(created_at) >= julianday(?) AND julianday(created_at) < julianday(?)';
        $params[] = $filter['from']->format(DATE_ATOM);
        $params[] = $filter['until']->modify('+1 day')->format(DATE_ATOM);
    }
    if ($filter['status']) { $where[] = 'status = ?'; $params[] = $filter['status']; }
    if ($filter['search']['statuses']) {
        $where[] = 'status IN (' . implode(',',array_fill(0,count($filter['search']['statuses']),'?')) . ')';
        array_push($params,...$filter['search']['statuses']);
    }
    if ($filter['search']['phone'] !== null) $where[] = $filter['search']['phone'] ? "TRIM(COALESCE(phone,'')) <> ''" : "TRIM(COALESCE(phone,'')) = ''";
    if ($filter['search']['terms']) {
        $where[] = 'cabit_audit_search(name,email,phone,website_url,notes,?) > 0';
        $params[] = json_encode($filter['search']['terms'],JSON_UNESCAPED_UNICODE);
    }
    return [implode(' AND ', $where), $params];
}

function cms_audit_rows(PDO $pdo, array $filter, bool $includeDemo = true, ?int $page = null): array
{
    cms_audit_register_search($pdo);
    [$where, $params] = cms_audit_query($filter, $includeDemo);
    $order = match ($filter['sort']) {
        'oldest' => 'julianday(created_at), id',
        'newest' => 'julianday(created_at) DESC, id DESC',
        default => 'is_demo, CASE status WHEN "new" THEN 0 WHEN "in_progress" THEN 1 ELSE 2 END, julianday(created_at) DESC, id DESC',
    };
    if ($filter['search']['terms'] && $filter['sort'] === 'priority') {
        $order='cabit_audit_search(name,email,phone,website_url,notes,?) DESC, '.$order;
        $params[]=json_encode($filter['search']['terms'],JSON_UNESCAPED_UNICODE);
    }
    $size = $filter['per_page'] ?? 10;
    $limit = $page === null ? '' : ' LIMIT ' . $size . ' OFFSET ' . (max(1, $page) - 1) * $size;
    $query = $pdo->prepare("SELECT * FROM audit_requests WHERE $where ORDER BY $order$limit");
    $query->execute($params);
    return $query->fetchAll();
}

function cms_audit_date(?string $date, string $format = 'd.m.Y · H:i'): string
{
    if (!$date) return '—';
    try { return (new DateTimeImmutable($date))->setTimezone(new DateTimeZone('Europe/Bucharest'))->format($format); }
    catch (Exception) { return '—'; }
}

function cms_audit_period_label(array $filter): string
{
    return $filter['from'] ? $filter['from']->format('d.m.Y') . ' – ' . $filter['until']->format('d.m.Y') : 'Toată perioada';
}
