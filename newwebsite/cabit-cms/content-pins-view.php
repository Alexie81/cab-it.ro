<?php declare(strict_types=1);require_once __DIR__.'/content-pins.php'; ?>
<dialog class="cms-dialog pin-dialog" id="content-pin" aria-labelledby="content-pin-title" data-kind="<?= $section==='news'?'news':'articles' ?>" data-csrf="<?= cms_e($csrf) ?>">
  <div class="cms-dialog-grip" data-dialog-grip aria-hidden="true"><span></span></div><button type="button" class="cms-dialog-x" data-dialog-close aria-label="Închide"><?= admin_icon('close') ?></button>
  <header class="cms-dialog-heading" data-dialog-drag><span class="pin-app-icon" aria-hidden="true"><?= cms_pin_badge() ?></span><div><span class="pin-eyebrow">ÎN PRIM-PLAN</span><h2 id="content-pin-title" tabindex="-1">Fixează <?= $section==='news'?'știrea':'articolul' ?></h2></div></header>
  <form><div class="cms-dialog-scroll"><p class="pin-content-title" data-pin-title></p><p class="pin-current" data-pin-current role="status">Se încarcă…</p>
    <div class="pin-tabs" role="group" aria-label="Tipul fixării"><button type="button" data-pin-choice="pin" aria-pressed="true"><?= admin_icon('eye') ?>Fixează acum</button><button type="button" data-pin-choice="schedule" aria-pressed="false"><?= admin_icon('calendar') ?>Programează fixare</button></div>
    <div data-pin-dates hidden><div class="pin-dates"><label>De la<input type="datetime-local" name="start"></label><label>Până la<input type="datetime-local" name="end"></label></div><label class="pin-toggle"><span>Repetă în fiecare an<small>Aceleași zile și ore, în România.</small></span><input type="checkbox" role="switch" name="yearly"><i aria-hidden="true"></i></label></div>
    <p class="pin-help"><?= $section==='news'?'Știrea apare prima în Știri și în Știri și noutăți.':'Articolul apare primul în blog și după știrea fixată în Știri și noutăți.' ?> Este vizibilă fixarea doar după publicare. O alegere nouă înlocuiește fixarea anterioară din această bibliotecă.</p>
    <p class="pin-error" data-pin-error role="alert" hidden></p></div>
    <footer class="pin-footer"><button type="button" class="pin-remove" data-pin-remove hidden><?= admin_icon('close') ?>Elimină fixarea</button><button type="submit" class="pin-save" disabled><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 4 4L19 6"/></svg><span>Salvează fixarea</span></button></footer>
  </form>
</dialog>
