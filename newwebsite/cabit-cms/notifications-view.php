<?php declare(strict_types=1); ?>
<div class="cms-notifications" data-notifications data-csrf="<?= cms_e($csrf) ?>">
  <button type="button" class="cms-bell" aria-label="Notificări" aria-expanded="false" aria-controls="cms-notices"><?= admin_icon('bell') ?><span data-notice-badge hidden></span></button>
  <dialog class="cms-dialog cms-notice-panel" id="cms-notices" aria-labelledby="notices-title">
    <div class="cms-dialog-grip" data-dialog-grip aria-hidden="true"><span></span></div>
    <header data-dialog-drag><div><span class="cms-notice-eyebrow">CAB-IT EXPERT</span><h2 id="notices-title" tabindex="-1">Notificări<span data-notice-total></span></h2></div><button class="cms-dialog-x" data-dialog-close type="button" aria-label="Închide notificările"><?= admin_icon('close') ?></button></header>
    <button class="cms-push-enable" type="button" data-push-enable><?= admin_icon('bell') ?><span>Activează alertele pe acest dispozitiv<small>Audituri, contacte și activitatea panoului</small></span><?= admin_icon('chevron') ?></button>
    <p class="cms-push-help" data-push-help hidden></p>
    <div class="cms-notice-tools"><span>Activitate recentă</span><button type="button" data-notice-read-all>Marchează toate citite</button></div>
    <div class="cms-notice-list" data-notice-list></div>
    <p class="cms-notice-feedback" data-notice-feedback role="status" hidden></p>
    <footer><button type="button" data-notice-all>Toate notificările <?= admin_icon('chevron') ?></button><button type="button" data-push-disable hidden>Oprește alertele pe dispozitiv</button></footer>
  </dialog>
</div>
