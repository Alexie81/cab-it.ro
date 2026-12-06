<?php
declare(strict_types=1);
if (!defined('CABIT_STORAGE_DIR') || !cms_is_admin()) {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/site-statistics.php';
$ranges = [1 => 'Astăzi', 7 => '7 zile', 30 => '30 zile', 90 => '90 zile'];
$requested = filter_input(INPUT_GET, 'days', FILTER_VALIDATE_INT);
$days = isset($ranges[$requested]) ? $requested : 7;
$today = cms_stats_today();
$import = cms_stats_google_history();
$google = $import['daily'] ?? [];
$earliest = $today->modify('-89 days');
if ($google) $earliest = min($earliest, new DateTimeImmutable(array_key_first($google), $today->getTimezone()));
$from = $today->modify('-' . ($days - 1) . ' days');
$until = $today;
$custom = isset($_GET['from']) || isset($_GET['until']);
$dateError = false;
if ($custom) {
    $parse = static function ($value) use ($today): ?DateTimeImmutable {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) return null;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $today->getTimezone());
        return $date && $date->format('Y-m-d') === $value ? $date : null;
    };
    $start = $parse($_GET['from'] ?? null);
    $end = $parse($_GET['until'] ?? null);
    if ($start && $end && $start >= $earliest && $start <= $end && $end <= $today) {
        $from = $start;
        $until = $end;
    } else {
        $dateError = true;
    }
}
$report = cms_dashboard_report($pdo, $from, $until, $google, $import['siteFrom'] ?? null);
$metrics = [
    'visitors' => ['Vizitatori', 'visitors', '#1a73e8'],
    'views' => ['Afișări de pagină', 'articles', '#1a73e8'],
    'audits' => ['Audituri primite', 'audits', '#b06000'],
    'phone' => ['Clicuri pe telefon', 'phone', '#007b83'],
    'whatsapp' => ['Clicuri spre WhatsApp', 'whatsapp', '#188038'],
    'email' => ['Clicuri pe email', 'subscribers', '#c23764'],
];
$initial = 'visitors';
$format = static fn(?int $number): string => $number === null ? '—' : number_format($number, 0, ',', '.');
$first = array_key_first($report['daily']);
$last = array_key_last($report['daily']);
$shortDate = static fn(string $date): string => (new DateTimeImmutable($date))->format('d.m');
$periodLabel = $first === $last ? $shortDate($last) : $shortDate($first) . ' – ' . $shortDate($last);
$allPeriod = $custom && !$dateError && $from == $earliest && $until == $today;
$endExclusive = $until->modify('+1 day');
$newAudits = $pdo->prepare("SELECT COUNT(*) FROM audit_requests WHERE status = 'new'
    AND julianday(created_at) >= julianday(?) AND julianday(created_at) < julianday(?)");
$newAudits->execute([$from->format(DATE_ATOM), $endExclusive->format(DATE_ATOM)]);
$tiles = [
    'audits' => ['Audituri noi', (int) $newAudits->fetchColumn(), '?section=audits'],
    'visitors' => ['Vizitatori', $report['totals']['visitors'], '#traffic-heading'],
    'whatsapp' => ['Clicuri pe WhatsApp', $report['totals']['whatsapp'], '#traffic-heading'],
    'phone' => ['Clicuri pe apel', $report['totals']['phone'], '#traffic-heading'],
];
?>
<div class="cms-dashboard">
  <div class="cms-dashboard-heading">
    <div class="cms-heading-title"><span class="cms-heading-symbol" aria-hidden="true"><?= admin_icon('dashboard') ?></span><h1>Dashboard</h1></div>
    <a class="cms-create" href="?section=articles&amp;new=1"><span aria-hidden="true"><?= admin_icon('plus') ?></span> Articol nou</a>
  </div>
  <section class="cms-overview" aria-labelledby="content-heading">
    <div class="cms-overview-head"><h2 id="content-heading">Activitate în interval</h2><span class="cms-period-badge" aria-label="Intervalul ales: <?= $periodLabel ?>"><?= admin_icon('calendar') ?><?= $periodLabel ?></span></div>
    <div class="cms-tiles">
      <?php foreach ($tiles as $tile => [$label, $total, $href]): ?>
        <a class="cms-tile cms-tone-<?= $tile ?>" href="<?= $href ?>" <?= $href === '#traffic-heading' ? 'data-show-metric="' . $tile . '"' : '' ?>><i class="cms-icon"><?= admin_icon($tile) ?></i><strong><?= $format($total) ?></strong><span><?= $label ?></span><i class="cms-tile-arrow" aria-hidden="true"><?= admin_icon('chevron') ?></i></a>
      <?php endforeach; ?>
    </div>
  </section>
  <section data-initial="<?= $initial ?>" class="cms-report" aria-labelledby="report-heading">
    <div class="cms-report-head">
      <h2 id="report-heading" class="cms-section-title"><span class="cms-section-symbol" aria-hidden="true"><?= admin_icon('chart') ?></span>Trafic și conversii</h2>
      <nav class="cms-period" aria-label="Perioada statisticilor">
        <a data-report-period href="?section=dashboard&amp;from=<?= $earliest->format('Y-m-d') ?>&amp;until=<?= $today->format('Y-m-d') ?>" <?= $allPeriod ? 'aria-current="true"' : '' ?>>Toată perioada</a>
        <?php foreach ($ranges as $value => $label): ?>
          <a href="?section=dashboard&amp;days=<?= $value ?>" <?= (!$custom || $dateError) && $days === $value ? 'aria-current="true"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
        <details class="cms-range" <?= $dateError ? 'open' : '' ?>>
          <summary <?= $custom && !$dateError && !$allPeriod ? 'aria-current="true"' : '' ?>>Interval</summary>
          <form method="get">
            <input type="hidden" name="section" value="dashboard">
            <label>De la<input type="date" name="from" min="<?= $earliest->format('Y-m-d') ?>" max="<?= $today->format('Y-m-d') ?>" value="<?= $first ?>" required></label>
            <label>Până la<input type="date" name="until" min="<?= $earliest->format('Y-m-d') ?>" max="<?= $today->format('Y-m-d') ?>" value="<?= $last ?>" required></label>
            <?php if ($dateError): ?><small role="alert">Alege un interval în ordine cronologică în limitele afișate.</small><?php endif; ?>
            <button type="submit">Aplică intervalul</button>
          </form>
        </details>
      </nav>
    </div>
    <div class="cms-report-grid">
      <section class="cms-traffic" aria-labelledby="traffic-heading">
        <div class="cms-traffic-head">
          <h3 id="traffic-heading"><?= admin_icon('chart') ?> <span data-current-label><?= $metrics[$initial][0] ?></span></h3>
          <div class="cms-traffic-actions">
          <button type="button" class="cms-expand" data-expand hidden aria-label="Mărește graficul" title="Mărește graficul" aria-expanded="false"><span data-expand-icon><?= admin_icon('expand') ?></span><span data-collapse-icon hidden><?= admin_icon('collapse') ?></span></button>
          <select class="cms-unit" data-unit aria-label="Gruparea graficului" hidden>
            <option value="hour">Orar</option><option value="day" selected>Zilnic</option>
            <option value="week">Săptămânal</option><option value="month">Lunar</option>
          </select>
          </div>
        </div>
        <div class="cms-readings" aria-live="polite" aria-atomic="true">
          <div><strong data-total><?= $format($report['totals'][$initial]) ?></strong><span>În interval</span></div>
          <div><strong data-forecast><?= $format($report['series']['day']['prediction'][$initial]) ?></strong><span data-forecast-label>Prognoză · <?= $shortDate($report['series']['day']['next']) ?></span></div>
        </div>
        <div class="cms-chart-controls" hidden>
          <label class="cms-projection"><input type="checkbox" data-project checked><span aria-hidden="true"></span>Afișează prognoza</label>
          <div class="cms-zoom-tools" role="group" aria-label="Zoom pe date">
            <button type="button" data-zoom="out" aria-label="Micșorează scara datelor" title="Zoom minus"><?= admin_icon('minus') ?></button>
            <button type="button" data-zoom="reset" title="Revino la toate datele" aria-label="Resetează zoomul">100%</button>
            <button type="button" data-zoom="in" aria-label="Mărește scara datelor" title="Zoom plus"><?= admin_icon('plus') ?></button>
          </div>
        </div>
        <div class="cms-plot" hidden>
          <canvas tabindex="0" role="img" aria-label="Grafic de evoluție. Glisează orizontal sau folosește săgețile pentru a explora valorile." aria-describedby="cms-point-reading"></canvas>
          <p data-empty hidden></p>
          <div class="cms-touch-guide" aria-hidden="true" hidden></div>
          <div class="cms-point-tip" aria-hidden="true" hidden></div>
        </div>
        <div class="cms-chart-navigator" hidden>
          <span data-zoom-period aria-live="polite"></span>
          <input data-pan type="range" min="0" max="0" value="0" step="1" aria-label="Deplasează intervalul mărit">
        </div>
        <output class="cms-inspect" id="cms-point-reading" aria-live="off" hidden>
          <span class="cms-point-period"><?= admin_icon('calendar') ?><span class="cms-point-date"><time></time><span data-point-source></span></span></span>
          <span class="cms-point-value"><span>Real</span> <b data-point-actual></b></span>
          <span class="cms-point-value cms-point-expected"><span>Prognoză</span> <b data-point-expected></b></span>
        </output>
      </section>
      <section class="cms-conversions" aria-labelledby="conversions-heading">
        <div class="cms-indicator-head">
          <h3 id="conversions-heading">Indicatori</h3>
          <a class="cms-jump" href="#traffic-heading"><?= admin_icon('chart') ?>Vezi graficul</a>
        </div>
        <div class="cms-metrics" role="group" aria-labelledby="conversions-heading">
          <?php foreach ($metrics as $key => [$label, $icon, $color]): ?>
            <button type="button" class="cms-metric" data-metric="<?= $key ?>" data-color="<?= $color ?>" style="--metric-color:<?= $color ?>" aria-pressed="<?= $key === $initial ? 'true' : 'false' ?>" disabled>
              <i class="cms-icon cms-tone-<?= $icon ?>"><?= admin_icon($icon) ?><span class="cms-check" aria-hidden="true"></span></i>
              <span class="cms-metric-name"><?= $label ?></span><strong><?= $format($report['totals'][$key]) ?></strong>
            </button>
          <?php endforeach; ?>
        </div>
      </section>
    </div>
    <details class="cms-daily">
      <summary><i class="cms-daily-symbol" aria-hidden="true"><?= admin_icon('calendar') ?></i><span>Date pe zile</span><i class="cms-disclosure-arrow" aria-hidden="true"></i></summary>
      <div class="cms-table-wrap" tabindex="0" role="region" aria-label="Tabel cu valorile zilnice">
        <table aria-label="Indicatori pe zile">
          <colgroup><col><?php foreach ($metrics as $key => $_): ?><col data-column="<?= $key ?>"><?php endforeach; ?></colgroup>
          <thead><tr><th scope="col">Data</th><?php foreach ($metrics as [$label, $icon]): ?><th scope="col"><span><?= admin_icon($icon) ?><?= $label ?></span></th><?php endforeach; ?></tr></thead>
          <tbody><?php foreach (array_reverse($report['daily'], true) as $date => $values): ?><tr><th scope="row"><time datetime="<?= $date ?>"><?= $shortDate($date) ?>.<?= substr($date, 0, 4) ?></time></th><?php foreach ($metrics as $key => $_): ?><td<?= $values[$key] === null ? ' class="cms-unmeasured"' : '' ?>><?= $format($values[$key]) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
          <tfoot><tr><th scope="row">Prognoză <time><?= $shortDate($report['series']['day']['next']) ?></time></th><?php foreach ($metrics as $key => $_): ?><td><?= $format($report['series']['day']['prediction'][$key]) ?></td><?php endforeach; ?></tr></tfoot>
        </table>
      </div>
    </details>
    <?php require __DIR__.'/acquisition-view.php'; ?>
    <script type="application/json" data-chart-report><?= json_encode(array_diff_key($report, ['daily' => true]), JSON_THROW_ON_ERROR | JSON_HEX_TAG) ?></script>
  </section>
</div>
