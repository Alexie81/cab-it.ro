<?php
declare(strict_types=1);

// Aggregate the observation and its earlier forecast into one point. Only complete,
// measured buckets enter the training window. Missing observations never become zero.
function cms_chart_series(array $rows, string $unit, DateTimeImmutable $from, DateTimeImmutable $until,
    array $metrics, array $unique, ?string $siteFrom): array
{
    $now = new DateTimeImmutable('now', $until->getTimezone());
    $window = ['hour' => 24, 'day' => 7, 'week' => 4, 'month' => 3][$unit];
    $step = ['hour' => '+1 hour', 'day' => '+1 day', 'week' => '+1 week', 'month' => '+1 month'][$unit];
    $start = $from->getTimestamp();
    $stop = min($until->modify('+1 day')->getTimestamp() - 1, $now->getTimestamp());
    $groups = [];
    foreach ($rows as $stamp => $values) {
        $at = $unit === 'hour' ? $from->setTimestamp((int) $stamp) : new DateTimeImmutable($stamp, $from->getTimezone());
        $atTime = $at->getTimestamp();
        $bucket = $at;
        if ($unit === 'week') $bucket = $at->modify('monday this week');
        if ($unit === 'month') $bucket = $at->modify('first day of this month');
        $key = $unit === 'hour' ? (string) $atTime : $bucket->format('Y-m-d');
        if (!isset($groups[$key])) {
            $groups[$key] = [
                'at' => $bucket, 'all' => array_fill_keys($metrics, null), 'shown' => array_fill_keys($metrics, null),
                'count' => array_fill_keys($metrics, 0), 'siteAll' => 0, 'siteShown' => 0,
            ];
        }
        $group = &$groups[$key];
        $visible = $atTime >= $start && $atTime <= $stop;
        foreach ($metrics as $metric) {
            $value = $values[$metric];
            if ($value === null) continue;
            $group['all'][$metric] = ($group['all'][$metric] ?? 0) + $value;
            $group['count'][$metric]++;
            if ($visible) $group['shown'][$metric] = ($group['shown'][$metric] ?? 0) + $value;
        }
        if ($siteFrom === null || $at->format('Y-m-d') >= $siteFrom) {
            $group['siteAll'] += $values['visitors'] ?? 0;
            if ($visible) $group['siteShown'] += $values['visitors'] ?? 0;
        }
        unset($group);
    }
    $points = [];
    $training = array_fill_keys($metrics, []);
    $forecast = array_fill_keys($metrics, null);
    foreach ($groups as $key => $g) {
        $at = $g['at'];
        $end = $unit === 'hour' ? $at->setTimestamp($at->getTimestamp() + 3600) : $at->modify($step);
        $size = $unit === 'hour' ? 1 : (int) $at->diff($end)->days;
        if ($unit === 'week' || $unit === 'month') {
            // Daily unique visitors are not additive. Replace the site part with distinct visitors per bucket.
            foreach (['all' => 'siteAll', 'shown' => 'siteShown'] as $scope => $part) {
                if ($g[$scope]['visitors'] !== null) {
                    $g[$scope]['visitors'] += ($unique[$scope][$unit][$key] ?? 0) - $g[$part];
                }
            }
        }
        $label = $unit === 'hour' ? $at->format(DATE_ATOM) : $at->format('Y-m-d');
        if ($end->getTimestamp() > $start && $at->getTimestamp() <= $stop) {
            $points[] = ['time' => $label, 'actual' => $g['shown'], 'expected' => $forecast];
        }
        // Today's open day (or the current week/month/hour) is visible but is never a training sample.
        if ($end->getTimestamp() > $stop + 1) continue;
        foreach ($metrics as $metric) {
            // Search Console can lag. Use at most three extra calendar days to find seven observations.
            $lag = $unit === 'day' && $siteFrom !== null && in_array($metric, ['visitors', 'views'], true) ? 3 : 0;
            $training[$metric][] = $g['count'][$metric] === $size ? $g['all'][$metric] : null;
            if (count($training[$metric]) > $window + $lag) array_shift($training[$metric]);
            $known = array_filter($training[$metric], static fn($v) => $v !== null);
            $samples = array_slice($known, -$window);
            $forecast[$metric] = count($samples) === $window ? (int) round(array_sum($samples) / $window) : null;
        }
    }
    $lastGroup = end($groups);
    $next = $lastGroup ? $lastGroup['at'] : $until;
    $next = $unit === 'hour' ? $next->setTimestamp($next->getTimestamp() + 3600) : $next->modify($step);
    return ['points' => $points, 'next' => $unit === 'hour' ? $next->format(DATE_ATOM) : $next->format('Y-m-d'), 'prediction' => $forecast];
}
