<?php
declare(strict_types=1);
require_once __DIR__ . '/audit-management.php';
cms_audit_register_search($pdo);
try { $filter = cms_audit_filters($_GET); }
catch (InvalidArgumentException $exception) { $filter = cms_audit_filters([]); $filterError = $exception->getMessage(); }
[$where, $parameters] = cms_audit_query($filter);
$countQuery = $pdo->prepare("SELECT COUNT(*) FROM audit_requests WHERE $where");
$countQuery->execute($parameters); $auditCount = (int)$countQuery->fetchColumn();
$pages = max(1, (int)ceil($auditCount / $filter['per_page']));
$page = min($pages, max(1, (int)($_GET['page'] ?? 1)));
if ((int)($_GET['audit'] ?? 0)>0 && $filter['sort']==='newest' && !$filter['q'] && !$filter['status'] && $filter['period']==='all') {
    $target=$pdo->prepare('SELECT created_at,id FROM audit_requests WHERE id=?');$target->execute([(int)$_GET['audit']]);$target=$target->fetch();
    if($target){$rank=$pdo->prepare('SELECT COUNT(*) FROM audit_requests WHERE julianday(created_at)>julianday(?) OR (julianday(created_at)=julianday(?) AND id>?)');$rank->execute([$target['created_at'],$target['created_at'],$target['id']]);$page=1+(int)floor((int)$rank->fetchColumn()/$filter['per_page']);}
}
$audits = cms_audit_rows($pdo, $filter, true, $page);
$statFilter = $filter; $statFilter['status'] = '';
[$statWhere, $statParams] = cms_audit_query($statFilter, false);
$statQuery = $pdo->prepare("SELECT status, COUNT(*) AS amount FROM audit_requests WHERE $statWhere GROUP BY status");
$statQuery->execute($statParams);
$stats = ['new'=>0, 'in_progress'=>0, 'delivered'=>0]; $total = 0;
foreach ($statQuery as $row) { $stats[$row['status']] = (int)$row['amount']; $total += (int)$row['amount']; }
$statuses = cms_audit_statuses();
$params = ['section'=>'audits','q'=>$filter['q'],'status'=>$filter['status'],'period'=>$filter['period'],'sort'=>$filter['sort'],'per_page'=>$filter['per_page']];
if ($filter['from']) { $params['from']=$filter['from']->format('Y-m-d'); $params['until']=$filter['until']->format('Y-m-d'); }
$url = static fn(array $change=[]): string => '?' . http_build_query(array_merge($params,$change));
$jsonRows = [];
$attributionQuery=$pdo->prepare("SELECT context FROM lead_attribution WHERE kind='audit' AND request_id=?");
foreach ($audits as $audit) {
    unset($audit['ip_hash']);
    $audit['safe_website'] = cms_audit_safe_website($audit['website_url']);
    $audit['received_label'] = cms_audit_date($audit['created_at']);
    $audit['delivered_label'] = cms_audit_date($audit['delivered_at']);
    $attributionQuery->execute([$audit['id']]);
    $context=json_decode($attributionQuery->fetchColumn() ?: '{}',true) ?: cms_acquisition_unknown();
    $audit['source_label']=cms_lead_context_label($context);
    $audit['landing_page']=$context['landing'] ?? '';
    $audit['contact_page']=$context['page'] ?? '';
    $jsonRows[] = $audit;
}
?>
<section class="cms-audits" aria-labelledby="audits-title">
  <header class="audits-heading">
    <span class="audits-symbol" aria-hidden="true"><?= admin_icon('audits') ?></span>
    <div><span class="audits-eyebrow">SOLICITĂRI WEBSITE</span><h1 id="audits-title">Audituri<span>.</span></h1><p>De la primul contact la evaluarea livrată.</p></div>
    <button class="audit-button audit-excel" type="button" data-open-export><img src="<?= cms_e($base . '/assets/img/about/technologies/excel.svg') ?>" width="24" height="24" alt="">Exportă Excel <?= admin_icon('external') ?></button>
  </header>
  <?php if (isset($filterError)): ?><p class="audit-message" role="alert"><?= cms_e($filterError) ?></p><?php endif; ?>
  <nav class="audit-kpis" aria-label="Filtrează după status">
    <?php foreach ([''=>'Toate solicitările','new'=>'Noi','in_progress'=>'În lucru','delivered'=>'Livrate'] as $key=>$label): ?>
      <a class="audit-kpi is-<?= $key ?: 'total' ?>" href="<?= cms_e($url(['status'=>$key])) ?>" <?= $filter['status']===$key ? 'aria-current="true"' : '' ?>>
        <span class="audit-kpi-top"><span class="audit-kpi-icon" aria-hidden="true"><?= admin_icon($key==='delivered' ? 'shield' : ($key==='in_progress' ? 'chart' : ($key==='new' ? 'subscribers' : 'audits'))) ?></span><span class="audit-kpi-label"><?= $label ?></span><span class="audit-kpi-check" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m7 12 3 3 7-7"/></svg></span></span>
        <span class="audit-kpi-bottom"><strong><?= number_format($key ? $stats[$key] : $total,0,',','.') ?></strong><small><?= [''=>'Toate etapele','new'=>'De preluat','in_progress'=>'În procesare','delivered'=>'Evaluări trimise'][$key] ?></small><span class="audit-kpi-arrow" aria-hidden="true"><?= admin_icon('chevron') ?></span></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="audit-list-panel">
    <form class="audit-filters" method="get" data-audit-filters>
      <input type="hidden" name="section" value="audits"><input type="hidden" name="per_page" value="<?= $filter['per_page'] ?>"><input type="hidden" name="status" value="<?= cms_e($filter['status']) ?>">
      <div class="audit-search-stage"><label class="audit-search"><span class="audit-search-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="10" cy="10" r="6"/><path d="m15 15 5 5M19 3v4m-2-2h4"/></svg></span><span class="audit-search-copy"><span>Caută în audituri</span><input name="q" type="search" value="<?= cms_e($filter['q']) ?>" placeholder="Ex. audituri noi luna aceasta" maxlength="100" aria-describedby="audit-search-help"></span></label><button type="submit" class="audit-search-go" aria-label="Caută solicitări"><?= admin_icon('chevron') ?></button></div>
      <div class="audit-search-help" id="audit-search-help"><span>După client, website, notițe sau ce ai de făcut.</span><div aria-label="Exemple de căutări"><button type="button" data-audit-query="nelivrate">Nelivrate <?= admin_icon('chevron') ?></button><button type="button" data-audit-query="luna aceasta">Luna aceasta <?= admin_icon('chevron') ?></button></div></div>
      <label class="audit-select"><span><?= admin_icon('calendar') ?>Perioada</span><select name="period" data-period><option value="all">Toată perioada</option><?php foreach ([7,30,90] as $days): ?><option value="<?= $days ?>" <?= $filter['period']===(string)$days ? 'selected':'' ?>>Ultimele <?= $days ?> zile</option><?php endforeach; ?><option value="custom" <?= $filter['period']==='custom' ? 'selected':'' ?>>Alege datele</option></select></label>
      <label class="audit-select"><span><?= admin_icon('chart') ?>Ordine</span><select name="sort"><?php foreach (['priority'=>'Relevanță și prioritate','newest'=>'Cele mai recente','oldest'=>'Cele mai vechi'] as $value=>$label): ?><option value="<?= $value ?>" <?= $filter['sort']===$value ? 'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
      <div class="audit-date-range" data-date-range <?= $filter['period']!=='custom' ? 'hidden':'' ?>><label>De la<input type="date" name="from" value="<?= cms_e($filter['from']?->format('Y-m-d') ?? date('Y-m-01')) ?>"></label><label>Până la<input type="date" name="until" value="<?= cms_e($filter['until']?->format('Y-m-d') ?? date('Y-m-d')) ?>"></label></div>
      <button type="submit" class="audit-button audit-filter-apply">Aplică <?= admin_icon('chevron') ?></button>
    </form>
    <?php if ($filter['q'] && $filter['search']['hints']): ?><div class="audit-search-meaning" role="status"><span><?= admin_icon('eye') ?>Căutăm:</span><?php foreach($filter['search']['hints'] as $hint): ?><strong><?= cms_e($hint) ?></strong><?php endforeach; ?></div><?php endif; ?>
    <div class="audit-list-caption"><div><strong><span class="audit-result-number"><?= $auditCount ?></span> <?= $auditCount===1 ? 'solicitare':'solicitări' ?></strong><span><?= admin_icon('calendar') ?><?= cms_e(cms_audit_period_label($filter)) ?></span></div><a href="?section=audits"><?= admin_icon('close') ?>Resetează</a></div>
    <div class="audit-list-labels" aria-hidden="true"><span>Client / website</span><span>Status</span><span>Primit</span><span>Detalii</span></div>
    <div class="audit-rows">
      <?php foreach ($audits as $audit): $demo=(bool)$audit['is_demo']; ?>
        <button type="button" class="audit-row <?= $demo?'is-demo':'' ?>" data-open-audit="<?= (int)$audit['id'] ?>" aria-label="Deschide solicitarea <?= cms_e($audit['name']) ?>">
          <span class="audit-row-person"><span class="audit-avatar" aria-hidden="true"><?= $demo ? admin_icon('eye') : cms_e(mb_strtoupper(mb_substr($audit['name'],0,1))) ?></span><span><strong><?= cms_e($audit['name']) ?></strong><span class="audit-domain"><?= cms_e(parse_url($audit['website_url'], PHP_URL_HOST) ?: $audit['website_url']) ?></span><?php if ($demo): ?><small class="audit-demo-badge">Demo</small><?php endif; ?></span></span>
          <span class="audit-status is-<?= cms_e($audit['status']) ?>"><i aria-hidden="true"></i><?= cms_e($statuses[$audit['status']] ?? $audit['status']) ?></span>
          <span class="audit-row-date"><strong><?= cms_e(cms_audit_date($audit['created_at'],'d.m.Y')) ?></strong><small><?= cms_e(cms_audit_date($audit['created_at'],'H:i')) ?> · #<?= (int)$audit['id'] ?></small></span>
          <span class="audit-row-action"><span>Deschide</span><span class="audit-row-open"><?= admin_icon('chevron') ?></span></span>
        </button>
      <?php endforeach; ?>
      <?php if (!$audits): ?><div class="audit-empty"><span class="audits-symbol"><?= admin_icon('audits') ?></span><h2><?= $filter['q'] || $filter['status'] || $filter['period']!=='all' ? 'Nicio solicitare pentru aceste filtre.' : 'Totul începe cu prima solicitare.' ?></h2><p><?= $filter['q'] || $filter['status'] || $filter['period']!=='all' ? 'Încearcă alt nume, status sau interval.' : 'Auditurile cerute pe website vor apărea aici.' ?></p><a class="audit-button" href="?section=audits">Vezi toate solicitările</a></div><?php endif; ?>
    </div>
    <footer class="audit-list-footer">
      <form method="get" class="audit-page-size"><?php foreach($params as $key=>$value): if($key==='per_page') continue; ?><input type="hidden" name="<?= cms_e($key) ?>" value="<?= cms_e((string)$value) ?>"><?php endforeach; ?><label>Pe pagină<select name="per_page" aria-label="Audituri pe pagină"><?php foreach([10,20,50] as $size): ?><option value="<?= $size ?>" <?= $filter['per_page']===$size?'selected':'' ?>><?= $size ?></option><?php endforeach; ?></select></label><noscript><button>Aplică</button></noscript></form>
      <span class="audit-page-range"><?= $auditCount ? (($page-1)*$filter['per_page']+1).'–'.min($page*$filter['per_page'],$auditCount) : '0' ?> din <?= $auditCount ?></span>
      <nav aria-label="Paginarea auditurilor"><a <?= $page>1?'href="'.cms_e($url(['page'=>$page-1])).'"':'aria-disabled="true"' ?> aria-label="Pagina precedentă">‹</a><span>Pagina <strong><?= $page ?></strong> din <?= $pages ?></span><a <?= $page<$pages?'href="'.cms_e($url(['page'=>$page+1])).'"':'aria-disabled="true"' ?> aria-label="Pagina următoare">›</a></nav>
    </footer>
  </div>
</section>
<script type="application/json" id="audit-records"><?= json_encode($jsonRows,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?></script>
<dialog class="cms-dialog audit-detail" id="audit-detail" aria-labelledby="audit-detail-title">
  <div class="cms-dialog-grip" data-dialog-grip aria-hidden="true"><span></span></div>
  <button type="button" class="cms-dialog-x" data-dialog-close aria-label="Închide detaliile"><?= admin_icon('close') ?></button>
  <header class="cms-dialog-heading" data-dialog-drag><span class="audits-symbol"><?= admin_icon('audits') ?></span><div><span class="audits-eyebrow" data-audit-id></span><h2 id="audit-detail-title" tabindex="-1">Detalii solicitare</h2></div></header>
  <div class="cms-dialog-scroll">
    <p class="audit-demo-notice" data-demo-notice hidden>Audit de test. Poți schimba statusul și notițele; contactele sunt fictive. Nu intră în statisticile reale.</p>
    <dl class="audit-contact-grid"><div class="audit-contact-wide"><span class="audit-contact-symbol is-web" aria-hidden="true"><?= admin_icon('external') ?></span><dt>Website de analizat</dt><dd data-audit-website></dd></div><div><span class="audit-contact-symbol is-email" aria-hidden="true"><?= admin_icon('subscribers') ?></span><dt>Email</dt><dd data-audit-email></dd></div><div><span class="audit-contact-symbol is-phone" aria-hidden="true"><?= admin_icon('phone') ?></span><dt>Telefon</dt><dd data-audit-phone></dd></div></dl>
    <div class="audit-contact-actions"><a data-audit-call><?= admin_icon('phone') ?><span>Apelează</span></a><a data-audit-whatsapp target="_blank" rel="noopener noreferrer"><?= admin_icon('whatsapp') ?><span>WhatsApp</span></a></div>
    <div class="audit-acquisition"><strong>Sursa solicitării</strong><p data-audit-source></p><p data-audit-landing></p><p data-audit-contact-page></p></div>
    <div class="audit-dates"><span><?= admin_icon('calendar') ?><span>Primit<strong data-audit-received></strong></span></span><span><?= admin_icon('shield') ?><span>Livrat<strong data-audit-delivered></strong></span></span></div>
    <form method="post" id="audit-edit-form" class="audit-edit-form">
      <input type="hidden" name="action" value="update_audit"><input type="hidden" name="csrf" value="<?= cms_e($csrf) ?>"><input type="hidden" name="id">
      <fieldset class="audit-status-choices"><legend>Etapa solicitării</legend><?php foreach($statuses as $value=>$label): ?><label class="is-<?= $value ?>"><input type="radio" name="status" value="<?= $value ?>" required><span><?= admin_icon($value==='new'?'subscribers':($value==='in_progress'?'chart':'shield')) ?><?= $label ?></span></label><?php endforeach; ?></fieldset>
      <label class="audit-notes"><span class="audit-notes-title"><?= admin_icon('articles') ?>Notițe interne</span><span>Doar pentru echipă</span><textarea name="notes" maxlength="3000" rows="4" placeholder="Ce ai verificat? Care este următorul pas?"></textarea><small><span data-notes-count>0</span> / 3.000</small></label>
      <p class="audit-form-hint">Marchează „Livrat” după ce ai trimis evaluarea clientului. Salvarea nu trimite emailuri.</p>
    </form>
  </div>
  <footer class="cms-dialog-actions audit-detail-actions"><form method="post" data-confirm="Ștergi definitiv această solicitare? Datele și notițele vor fi eliminate."><input type="hidden" name="action" value="delete_audit"><input type="hidden" name="csrf" value="<?= cms_e($csrf) ?>"><input type="hidden" name="id"><button type="submit" class="audit-delete" aria-label="Șterge solicitarea"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 6h16M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7"/></svg><span>Șterge</span></button></form><button type="submit" form="audit-edit-form" class="audit-button is-primary"><?= admin_icon('shield') ?>Salvează modificările</button></footer>
</dialog>
<dialog class="cms-dialog audit-export-dialog" id="audit-export" aria-labelledby="audit-export-title">
  <div class="cms-dialog-grip" data-dialog-grip aria-hidden="true"><span></span></div><button type="button" class="cms-dialog-x" data-dialog-close aria-label="Închide exportul"><?= admin_icon('close') ?></button>
  <header class="cms-dialog-heading"><span class="audits-symbol is-excel"><img src="<?= cms_e($base . '/assets/img/about/technologies/excel.svg') ?>" width="32" height="32" alt=""></span><div><span class="audits-eyebrow">RAPORT .XLSX</span><h2 id="audit-export-title" tabindex="-1">Exportă în Excel</h2></div></header>
  <div class="cms-dialog-scroll">
    <div class="audit-export-preview"><span><?= admin_icon('chart') ?></span><div><strong>Solicitări + statistici</strong><p>Două foi, filtre, statusuri și evoluție lunară.</p></div><span class="audit-file-type">XLSX</span></div>
    <form method="get" id="audit-export-form"><input type="hidden" name="export" value="audits"><input type="hidden" name="section" value="audits">
      <label class="audit-field">Perioada de export<select name="period" data-period><option value="all">Toată perioada</option><?php foreach([7,30,90] as $days): ?><option value="<?= $days ?>" <?= $filter['period']===(string)$days?'selected':'' ?>>Ultimele <?= $days ?> zile</option><?php endforeach; ?><option value="custom" <?= $filter['period']==='custom'?'selected':'' ?>>Alege intervalul</option></select></label>
      <div class="audit-date-range" data-date-range <?= $filter['period']!=='custom'?'hidden':'' ?>><label>De la<input name="from" type="date" value="<?= cms_e($filter['from']?->format('Y-m-d') ?? date('Y-m-01')) ?>"></label><label>Până la<input name="until" type="date" value="<?= cms_e($filter['until']?->format('Y-m-d') ?? date('Y-m-d')) ?>"></label></div>
      <label class="audit-field">Status<select name="status"><option value="">Toate statusurile</option><?php foreach($statuses as $key=>$label): ?><option value="<?= $key ?>" <?= $filter['status']===$key?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
      <label class="audit-field">Căutare opțională<input name="q" maxlength="100" value="<?= cms_e($filter['q']) ?>" placeholder="Nume, email, telefon sau website"></label>
    </form>
    <p class="audit-export-feedback" data-export-feedback role="status" hidden></p>
  </div>
  <footer class="cms-dialog-actions"><button class="audit-button" type="button" data-dialog-close>Înapoi</button><button type="submit" form="audit-export-form" class="audit-button is-primary"><img src="<?= cms_e($base . '/assets/img/about/technologies/excel.svg') ?>" width="22" height="22" alt="">Descarcă Excel</button></footer>
</dialog>
