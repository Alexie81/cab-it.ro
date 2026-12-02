<?php declare(strict_types=1); ?>
<section class="performance-invite">
 <span class="performance-symbol"><?= admin_icon('chart') ?></span><div><h2>Săptămâna, în perspectivă.</h2><p>Articolele și proiectele care au atras atenția. Raport duminică, la 21:00, cu ultimele 7 zile complete.</p></div><button type="button" data-performance-open><?= admin_icon('chart') ?><span>Vezi raportul</span><?= admin_icon('chevron') ?></button>
</section>
<dialog class="cms-dialog performance-dialog" id="performance-report" aria-labelledby="performance-heading">
 <div class="cms-dialog-grip" data-dialog-grip><span></span></div>
 <header class="performance-head" data-dialog-drag><span class="performance-symbol"><?= admin_icon('chart') ?></span><div><small>RAPORT DE PERFORMANȚĂ</small><h2 id="performance-heading" tabindex="-1">Ce a atras atenția.</h2></div><button type="button" data-dialog-close aria-label="Închide raportul"><?= admin_icon('close') ?></button></header>
 <div class="performance-scroll">
  <div class="performance-period"><div><strong data-performance-period>Se încarcă…</strong><small data-performance-comparison></small></div><label><span class="cms-sr">Alege raportul</span><select data-performance-select><option value="preview">Ultimele 7 zile complete</option></select></label></div>
  <div class="performance-summary" data-performance-summary></div>
  <section class="performance-chart"><header><h3 data-performance-chart-title>Vizualizări</h3><span data-performance-total></span></header><div><canvas role="img" aria-label="Evoluție zilnică. Valorile sunt disponibile sub grafic."></canvas></div><details><summary>Date pe zile</summary><div data-performance-days></div></details></section>
  <section class="performance-ranking"><header><div><small>ÎN PRIM-PLAN</small><h3 data-performance-rank-title>Conținutul cel mai vizualizat</h3></div><nav aria-label="Tipul de conținut"><button type="button" data-performance-kind="all" aria-pressed="true">Toate</button><button type="button" data-performance-kind="article" aria-pressed="false">Articole</button><button type="button" data-performance-kind="portfolio" aria-pressed="false">Portofoliu</button><button type="button" data-performance-kind="news" aria-pressed="false" hidden>Știri</button></nav></header><div data-performance-ranking></div></section>
  <div class="performance-settings"><span><?= admin_icon('bell') ?></span><div><strong>Raport săptămânal pe dispozitivele tale</strong><p>În notificări și prin push, pe dispozitivele cu alerte activate și administrator autentificat.</p></div><label class="performance-switch"><input type="checkbox" role="switch" aria-label="Primește raportul săptămânal" data-performance-enabled><i></i></label></div>
  <p class="performance-note" data-performance-note></p><p data-performance-error role="alert" hidden></p>
 </div>
</dialog>
