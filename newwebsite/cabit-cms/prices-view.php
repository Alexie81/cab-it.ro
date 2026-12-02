<?php declare(strict_types=1); ?>
<section class="rates-page" data-prices data-csrf="<?= cms_e($csrf) ?>">
  <header class="rates-heading"><span class="rates-app-icon" aria-hidden="true"><?= admin_icon('prices') ?></span><div><span class="rates-eyebrow">OFERTA CAB-IT</span><h1>Prețuri<span>.</span></h1><p>Un singur loc pentru tarifele serviciilor tale.</p></div><button type="button" class="rates-export-button" data-price-export aria-haspopup="dialog" aria-controls="price-export"><?= admin_icon('download') ?><span>Exportă raport</span></button></header>
  <div class="rates-toolbar"><label class="rates-search"><?= admin_icon('search') ?><span class="cms-sr">Caută un serviciu</span><input type="search" placeholder="Caută un serviciu…" autocomplete="off" maxlength="100"></label><span class="rates-count" data-price-count role="status">Se încarcă…</span></div>
  <nav class="rates-groups" aria-label="Grupe de servicii"><button type="button" data-price-group="" aria-pressed="true">Toate</button><?php foreach(['Website','SEO','Promovare','Automatizări','Analiză'] as $group): ?><button type="button" data-price-group="<?= $group ?>" aria-pressed="false"><?= $group ?></button><?php endforeach; ?></nav>
  <p class="rates-feedback" data-price-feedback role="status" hidden></p>
  <div class="rates-grid" data-price-list aria-busy="true"></div>
  <p class="rates-empty" data-price-empty hidden>Niciun serviciu găsit. Încearcă alt nume.</p>
  <p class="rates-help"><?= admin_icon('shield') ?>Salvarea actualizează prețul în paginile comerciale asociate.</p>
</section>
<dialog class="cms-dialog rates-dialog" id="price-editor" aria-labelledby="price-editor-title">
  <div class="cms-dialog-grip" data-dialog-grip aria-hidden="true"><span></span></div><button type="button" class="cms-dialog-x" data-dialog-close aria-label="Închide prețul"><?= admin_icon('close') ?></button>
  <header class="cms-dialog-heading" data-dialog-drag><span class="rates-app-icon"><?= admin_icon('prices') ?></span><div><span class="rates-eyebrow">EDITEAZĂ TARIFUL</span><h2 id="price-editor-title" tabindex="-1">Preț serviciu</h2></div></header>
  <form class="rates-editor">
    <div class="cms-dialog-scroll">
      <div class="rates-preview" aria-live="polite"><span class="rates-preview-label">Așa va apărea pe website</span><strong data-price-preview></strong><span data-price-preview-tax></span><i aria-hidden="true"></i></div>
      <fieldset class="rates-modes"><legend>Cum afișăm prețul?</legend><div><?php foreach(['from'=>'De la','fixed'=>'Fix','custom'=>'Text propriu','quote'=>'La ofertă'] as $value=>$label): ?><label><input type="radio" name="mode" value="<?= $value ?>" required><span><?= $label ?></span></label><?php endforeach; ?></div></fieldset>
      <label class="rates-field" data-price-label-field><span>Text afișat</span><input name="label" maxlength="48" placeholder="De exemplu, începând de la"></label>
      <div class="rates-values"><label class="rates-field rates-amount"><span>Sumă</span><input name="amount" inputmode="decimal" autocomplete="off" maxlength="11" placeholder="0" pattern="[0-9]+([.,][0-9]{1,2})?"></label><label class="rates-field"><span>Monedă</span><select name="currency"><option value="RON">Lei (RON)</option><option value="EUR">Euro (EUR)</option></select></label></div>
      <div class="rates-values"><label class="rates-field" data-price-period-field><span>Perioadă</span><input name="period" maxlength="32" placeholder="O singură plată" list="price-periods"><datalist id="price-periods"><option value="/ lună"><option value="/ proiect"><option value="/ an"></datalist></label><label class="rates-field"><span>TVA</span><select name="tax"><option value="without">Fără TVA</option><option value="included">TVA inclus</option><option value="none">Fără mențiune</option></select></label></div>
      <div class="rates-destination"><?= admin_icon('globe') ?><span>Serviciul pe website<a data-price-url target="_blank" rel="noopener">Vezi pagina <?= admin_icon('external') ?></a></span></div>
      <p class="rates-feedback is-error" data-price-error role="alert" hidden></p>
    </div>
    <footer class="rates-editor-actions"><button type="button" class="rates-cancel" data-dialog-close>Anulează</button><button type="submit" class="rates-save"><?= admin_icon('shield') ?><span>Salvează pe website</span></button></footer>
  </form>
</dialog>
<dialog class="cms-dialog rates-dialog rates-export-dialog" id="price-export" aria-labelledby="price-export-title">
  <div class="cms-dialog-grip" data-dialog-grip aria-hidden="true"><span></span></div><button type="button" class="cms-dialog-x" data-dialog-close aria-label="Închide exportul"><?= admin_icon('close') ?></button>
  <header class="cms-dialog-heading" data-dialog-drag><span class="rates-app-icon" aria-hidden="true"><?= admin_icon('download') ?></span><div><span class="rates-eyebrow">RAPORT CAB-IT EXPERT</span><h2 id="price-export-title" tabindex="-1">Prețurile, la îndemână.</h2></div></header>
  <form class="rates-editor" data-price-export-form>
    <div class="cms-dialog-scroll">
      <fieldset class="rates-export-formats"><legend>Alege formatul</legend>
        <label><input type="radio" name="format" value="xlsx" checked><span class="rates-format-card is-excel"><span class="rates-format-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="5" y="3" width="16" height="18" rx="3"/><path d="M13 3v18m0-12h8m-8 6h8"/><rect x="1" y="7" width="12" height="11" rx="2" fill="currentColor" stroke="none"/><path d="m5 10 4 5m0-5-4 5" stroke="white"/></svg></span><strong>Excel</strong><small>Foi, filtre și grafic</small><i aria-hidden="true"></i></span></label>
        <label><input type="radio" name="format" value="pdf"><span class="rates-format-card is-pdf"><span class="rates-format-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M14 3H6a3 3 0 0 0-3 3v15h18V10L14 3Z"/><path d="M14 3v7h7M7 14h10m-10 3h7"/></svg></span><strong>PDF</strong><small>Pregătit de trimis</small><i aria-hidden="true"></i></span></label>
      </fieldset>
      <label class="rates-field"><span>Ce servicii incluzi?</span><select name="group"><option value="">Toate serviciile</option><?php foreach(['Website','SEO','Promovare','Automatizări','Analiză'] as $group): ?><option value="<?= $group ?>"><?= $group ?></option><?php endforeach; ?></select></label>
      <div class="rates-report-preview"><img src="../img/logo_home.png" alt="CAB-IT Expert" width="156" height="54"><div><strong>Un catalog complet.</strong><p>Tarife, monede, perioade, TVA și paginile serviciilor. Cu sumar și grafic pe categorii.</p></div></div>
      <p class="rates-export-note">Raportul folosește prețurile salvate în momentul exportului.</p>
      <p class="rates-feedback is-error" data-price-export-error role="alert" hidden></p>
    </div>
    <footer class="rates-editor-actions"><button type="button" class="rates-cancel" data-dialog-close>Anulează</button><button type="submit" class="rates-save"><?= admin_icon('download') ?><span>Descarcă Excel</span></button></footer>
  </form>
</dialog>
