<?php declare(strict_types=1); ?>
<link rel="stylesheet" href="article-conversions.css?v=20261221-1">
<details id="conversii" class="article-conversions">
  <summary><?= admin_icon('chart') ?> Conversii pe articol <span>Vezi raportul</span></summary>
  <div class="conv-body">
    <div class="conv-filters">
      <label>Perioadă<select data-conv-days><option value="7">Ultimele 7 zile</option><option value="30" selected>Ultimele 30 de zile</option><option value="90">Ultimele 90 de zile</option></select></label>
      <label>Ordonează după<select data-conv-sort>
        <option value="audits">Cereri de audit</option><option value="handoffs">Formulare spre WhatsApp</option>
        <option value="direct">Contact direct</option><option value="assisted">Contact ulterior</option>
        <option value="quotes">Clicuri spre contact</option><option value="rate">Clicuri la 100 de afișări</option>
        <option value="views">Afișări</option><option value="ai_views">Afișări din vizite AI</option>
      </select></label>
      <label>Articol<input type="search" data-conv-search placeholder="Caută în titlu sau adresă" maxlength="160"></label>
    </div>
    <p data-conv-status role="status" aria-live="polite"></p>
    <div class="conv-scroller" tabindex="0" role="region" aria-label="Conversii pe articole">
      <table>
        <thead><tr><th>Articol</th><th>Afișări</th><th>Din vizite AI</th><th>Spre contact</th><th>La 100 afișări</th><th>Contact direct</th><th>Contact ulterior</th><th>Formulare spre WhatsApp</th><th>Audituri salvate</th></tr></thead>
        <tbody data-conv-rows></tbody>
      </table>
    </div>
    <div class="conv-pager"><button type="button" data-conv-previous>Înapoi</button><span data-conv-page></span><button type="button" data-conv-next>Înainte</button></div>
    <p>Apasă titlul pentru detalii. „Spre contact” numără clicurile către pagina de contact. Contactele directe sunt clicuri pe telefon, WhatsApp sau email în articol. Contactele ulterioare sunt clicuri pe alte pagini în aceeași vizită, în maximum 30 de minute.</p>
    <p>Un formular valid pregătește mesajul WhatsApp. Numai auditul salvat confirmă o cerere în CMS. Acțiunile se pot suprapune. Afișările AI indică vizite cu sursă AI identificabilă. Indicatorii noi sunt disponibili din 21 decembrie 2026, în funcție de consimțământ.</p>
  </div>
</details>
