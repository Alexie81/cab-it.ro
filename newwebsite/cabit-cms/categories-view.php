<?php declare(strict_types=1); ?>
<section class="cats-page" data-categories data-csrf="<?= cms_e($csrf) ?>">
  <header class="cats-heading">
    <div class="cats-heading-copy"><span class="cats-app-icon" aria-hidden="true"><?= admin_icon('categories') ?></span><div><span class="cats-eyebrow">PORTOFOLIU · ORGANIZARE</span><h1>Categorii<span>.</span></h1><p>Proiectele tale, la locul potrivit.</p></div></div>
    <button type="button" class="cats-primary" data-cat-new><?= admin_icon('plus') ?><span>Categorie nouă</span></button>
  </header>
  <nav class="cats-kpis" aria-label="Filtrează categoriile">
    <?php foreach ([''=>['Toate categoriile','categories','all'], 'used'=>['Cu proiecte','portfolio','used'], 'empty'=>['Fără proiecte','plus','empty']] as $value=>$item): ?>
    <button type="button" class="cats-kpi is-<?= $item[2] ?>" data-cat-usage="<?= $value ?>" aria-pressed="<?= $value===''?'true':'false' ?>"><span class="cats-kpi-icon"><?= admin_icon($item[1]) ?></span><span class="cats-kpi-copy"><strong data-cat-count="<?= $item[2] ?>">—</strong><span><?= $item[0] ?></span></span><span class="cats-selected" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 12 4 4 8-8"/></svg></span></button>
    <?php endforeach; ?>
  </nav>
  <div class="cats-content">
    <form class="cats-filters" role="search" aria-label="Caută în categorii">
      <label class="cats-search"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg><span><span>Caută o categorie</span><input type="search" name="q" placeholder="Nume, identificator sau proiect" maxlength="120" autocomplete="off"></span><button type="submit" aria-label="Caută categorii"><?= admin_icon('chevron') ?></button></label>
      <label class="cats-select"><span><?= admin_icon('chart') ?>Ordonează</span><select name="sort"><option value="name">Nume A–Z</option><option value="works">Cele mai multe proiecte</option><option value="newest">Cele mai recente</option></select></label>
    </form>
    <div class="cats-list-top"><p data-cat-total role="status">Se încarcă lista…</p><button type="button" data-cat-reset>Resetează filtrele</button></div>
    <p class="cats-feedback" data-cat-feedback role="status" hidden></p>
    <div class="cats-table-wrap" aria-busy="true">
      <table class="cats-table"><caption class="cms-sr">Categoriile proiectelor din portofoliu</caption><thead><tr><th scope="col"><span><?= admin_icon('categories') ?>Categorie</span></th><th scope="col"><span><?= admin_icon('portfolio') ?>Proiecte</span></th><th scope="col"><span><?= admin_icon('calendar') ?>Creată la</span></th><th scope="col"><span class="cms-sr">Acțiuni</span></th></tr></thead><tbody data-cat-list></tbody></table>
      <div class="cats-empty" hidden><span class="cats-app-icon"><?= admin_icon('categories') ?></span><h2>Nicio categorie găsită.</h2><p>Încearcă alt nume sau resetează filtrele.</p><button class="cats-soft" type="button" data-cat-reset-empty>Arată toate categoriile</button></div>
    </div>
    <footer class="cats-pagination"><label>Pe pagină<select name="per_page" aria-label="Categorii pe pagină"><option>10</option><option>20</option><option>50</option></select></label><span data-cat-range></span><nav aria-label="Paginarea categoriilor"><button type="button" data-cat-prev aria-label="Pagina precedentă"><?= admin_icon('chevron') ?></button><span data-cat-page>1 / 1</span><button type="button" data-cat-next aria-label="Pagina următoare"><?= admin_icon('chevron') ?></button></nav></footer>
  </div>
</section>
<dialog class="cms-dialog cats-dialog" id="category-editor" aria-labelledby="category-title">
  <div class="cms-dialog-grip" data-dialog-grip aria-hidden="true"><span></span></div><button type="button" class="cms-dialog-x" data-dialog-close aria-label="Închide categoria"><?= admin_icon('close') ?></button>
  <header class="cms-dialog-heading" data-dialog-drag><span class="cats-app-icon"><?= admin_icon('categories') ?></span><div><span class="cats-eyebrow">ORGANIZEAZĂ PORTOFOLIUL</span><h2 id="category-title" tabindex="-1">Categorie nouă</h2></div></header>
  <form class="cats-editor-form">
    <div class="cms-dialog-scroll">
      <div class="cats-preview"><span class="cats-folder" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none"><path d="M6 15a5 5 0 0 1 5-5h10l5 5h11a5 5 0 0 1 5 5v17a5 5 0 0 1-5 5H11a5 5 0 0 1-5-5V15Z" fill="currentColor" opacity=".17"/><path d="M6 21a4 4 0 0 1 4-4h28a4 4 0 0 1 4 4v15a5 5 0 0 1-5 5H11a5 5 0 0 1-5-5V21Z" fill="currentColor" opacity=".85"/><path d="M15 27h18m-18 6h10" stroke="white" stroke-width="2.3" stroke-linecap="round"/></svg></span><div><strong data-cat-preview-name>Noua ta categorie</strong><span data-cat-preview-count>Pregătită pentru proiectele tale</span></div></div>
      <label class="cats-field"><span>Numele categoriei <small data-cat-name-count>0 / 80</small></span><input name="name" required minlength="2" maxlength="80" placeholder="De exemplu, Magazine online" autocomplete="off"></label>
      <label class="cats-field"><span>Identificator <button type="button" data-cat-auto-slug title="Generează identificatorul din nume">Din nume</button></span><div class="cats-slug-input"><span aria-hidden="true">#</span><input name="slug" maxlength="100" placeholder="magazine-online" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" aria-describedby="category-slug-help" autocomplete="off" autocapitalize="none" spellcheck="false"></div><small id="category-slug-help">Un nume scurt, fără spații. Îl completăm automat din denumire.</small></label>
      <section class="cats-projects" hidden><div class="cats-projects-heading"><h3><?= admin_icon('portfolio') ?>Proiecte în această categorie</h3><span data-cat-project-total></span></div><div data-cat-projects></div></section>
      <p class="cats-feedback is-error" data-cat-error role="alert" hidden></p>
    </div>
    <footer class="cats-editor-actions"><button type="button" class="cats-delete" data-cat-delete hidden><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 6h16M9 6V3h6v3M6 6l1 15h10l1-15M10 10v7m4-7v7"/></svg><span>Șterge</span></button><button type="button" class="cats-soft" data-dialog-close>Anulează</button><button type="submit" class="cats-primary"><?= admin_icon('shield') ?><span>Salvează</span></button></footer>
  </form>
</dialog>
