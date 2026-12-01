<?php
declare(strict_types=1);

require_once __DIR__ . '/audit-management.php';
require_once __DIR__ . '/vendor/simplexlsxgen/SimpleXLSXGen.php';

/** Build a genuine XLSX archive. User input is always explicit text, never an Excel formula. */
function cms_audit_excel(array $audits, array $filter): \Shuchkin\SimpleXLSXGen
{
    $xlsx = new \Shuchkin\SimpleXLSXGen();
    $xlsx->setDefaultFont('Aptos')->setDefaultFontSize(10)->setAuthor('CAB-IT Expert')->setCompany('CAB IT EXPERT SRL')
        ->setTitle('Audituri CAB-IT Expert')->setLanguage('ro-RO');
    $text = static fn($value): string => "\0" . (string) $value;
    $heading = static fn(string $value): string => '<style height="29" bgcolor="#E9F0FA" color="#28466A"><b>' . htmlspecialchars($value, ENT_XML1, 'UTF-8') . '</b></style>';
    $title = static fn(string $value): string => '<style height="30" font-size="14" color="#155B50" border="none none thin#DCE7E3 none"><b>' . $value . '</b></style>';
    $date = static function (?string $value): ?string {
        if (!$value) return null;
        try {
            $local = (new DateTimeImmutable($value))->setTimezone(new DateTimeZone('Europe/Bucharest'));
            $serial = gmmktime((int)$local->format('H'), (int)$local->format('i'), (int)$local->format('s'), (int)$local->format('m'), (int)$local->format('d'), (int)$local->format('Y')) / 86400 + 25569;
            return '<style nf="dd.mm.yyyy hh:mm">' . $serial . '</style>';
        } catch (Exception) { return null; }
    };
    $statuses = cms_audit_statuses(); $totals = array_fill_keys(array_keys($statuses), 0); $months = []; $hours = [];
    $detail = [[], [null, $title('Solicitări de audit · CAB-IT Expert')], [null, 'Audituri'],
        [null, $text(cms_audit_period_label($filter) . ' · Date afișate în ora Bucureștiului')], [],
        [null, ...array_map($heading, ['ID', 'Nume', 'Email', 'Telefon', 'Website', 'Status', 'Primit', 'Livrat', 'Ore până la livrare', 'Luna primirii', 'Tip', 'Notițe interne'])]];
    foreach ($audits as $index => $audit) {
        $row = $index + 7;
        $demo = (bool)$audit['is_demo']; $status = $statuses[$audit['status']] ?? $audit['status'];
        $received = cms_audit_date($audit['created_at'], 'Y-m');
        $elapsed = null;
        if ($audit['status'] === 'delivered' && $audit['delivered_at']) {
            try { $elapsed = max(0, ((new DateTimeImmutable($audit['delivered_at']))->getTimestamp() - (new DateTimeImmutable($audit['created_at']))->getTimestamp()) / 3600); }
            catch (Exception) {}
        }
        if (!$demo) {
            if (isset($totals[$audit['status']])) $totals[$audit['status']]++;
            $months[$received] ??= ['total'=>0, 'delivered'=>0];
            $months[$received]['total']++;
            if ($audit['status'] === 'delivered') $months[$received]['delivered']++;
            if ($elapsed !== null) $hours[] = $elapsed;
        }
        $detail[] = [null, (int)$audit['id'], $text($audit['name']), $text($audit['email']), $text($audit['phone']), $text($audit['website_url']),
            $text($status), $date($audit['created_at']), $date($audit['delivered_at']),
            $elapsed === null ? null : '<style nf="0.0">' . $elapsed . '</style>',
            $text($received), $demo ? 'Demonstrativ' : 'Real', $text($audit['notes'])];
    }
    $last = max(7, count($detail)); $range = static fn(string $col): string => "'Audituri'!\$$col\$7:\$$col\$$last";
    $formula = static fn(string $expression, int|float $cached, string $format='0'): string => '<style nf="' . $format . '"><f v="' . $cached . '">' . htmlspecialchars($expression, ENT_XML1, 'UTF-8') . '</f></style>';
    $count = count(array_filter($audits, static fn(array $audit): bool => !(bool)$audit['is_demo'])); ksort($months);
    $summary = [[], [null, $title('Raport audituri · CAB-IT Expert')], [null, 'Sumar'],
        [null, $text(cms_audit_period_label($filter))], [null, 'Exportat la ' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Bucharest')))->format('d.m.Y H:i')], [],
        [null, $heading('Indicator'), $heading('Valoare')],
        [null, 'Solicitări reale exportate', $formula('COUNTIF(' . $range('L') . ',"Real")', $count)],
        [null, 'Noi', $formula('COUNTIFS(' . $range('G') . ',"Nou",' . $range('L') . ',"Real")', $totals['new'])],
        [null, 'În lucru', $formula('COUNTIFS(' . $range('G') . ',"În lucru",' . $range('L') . ',"Real")', $totals['in_progress'])],
        [null, 'Livrate', $formula('COUNTIFS(' . $range('G') . ',"Livrat",' . $range('L') . ',"Real")', $totals['delivered'])],
        [null, 'Rata de livrare', $count ? $formula('IF(C8=0,0,C11/C8)', $totals['delivered']/$count, '0.0%') : '—'],
        [null, 'Timp mediu până la livrare (ore)', $hours ? $formula('IFERROR(AVERAGEIFS(' . $range('J') . ',' . $range('L') . ',"Real",' . $range('G') . ',"Livrat"),0)', array_sum($hours)/count($hours), '0.0') : '—'],
        [], [null, 'Auditul demonstrativ este exclus din statistici.'],
        [null, 'Rezultatele descriu solicitările exportate, după filtrele alese.'], [],
        [null, $heading('Luna primirii'), $heading('Solicitări reale'), $heading('Livrate')]];
    foreach ($months as $month => $values) {
        $row = count($summary) + 1;
        $summary[] = [null, $text($month),
            $formula('COUNTIFS(' . $range('K') . ',B' . $row . ',' . $range('L') . ',"Real")', $values['total']),
            $formula('COUNTIFS(' . $range('K') . ',B' . $row . ',' . $range('L') . ',"Real",' . $range('G') . ',"Livrat")', $values['delivered'])];
    }
    if (!$months) $summary[] = [null, 'Nicio solicitare reală în interval.'];
    if ($filter['status']) $summary[] = [null, 'Status selectat', $statuses[$filter['status']]];
    if ($filter['q']) $summary[] = [null, 'Căutare', $text($filter['q'])];
    $xlsx->addSheet($summary, 'Sumar')->setColWidth('A', 2)->setColWidth('B', 43)->setColWidth('C:D', 20)
        ->mergeCells('B2:D2')->mergeCells('B4:D4')->mergeCells('B5:D5')->mergeCells('B15:D15')->mergeCells('B16:D16')->freezePanes('B8');
    $xlsx->addSheet($detail, 'Audituri')->setColWidth('A', 2)->setColWidth('B', 9)->setColWidth('C', 26)->setColWidth('D', 32)
        ->setColWidth('E', 20)->setColWidth('F', 40)->setColWidth('G', 16)->setColWidth('H:I', 23)->setColWidth('J', 23)
        ->setColWidth('K:L', 18)->setColWidth('M', 60)->mergeCells('B2:M2')->mergeCells('B4:M4')
        ->freezePanes('D7')->autoFilter('B6:M' . max(6, count($detail)));
    return $xlsx;
}
