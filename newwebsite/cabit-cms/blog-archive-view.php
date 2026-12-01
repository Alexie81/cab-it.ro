<?php
declare(strict_types=1);

function cabit_archive_book_icon(): string
{
    return '<svg class="archive-book-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6.2C9.1 4.2 5.9 4.1 2.8 5v13c3.5-.9 6.5-.6 9.2 1.3 2.7-1.9 5.7-2.2 9.2-1.3V5c-3.1-.9-6.3-.8-9.2 1.2ZM12 6.3v13"/></svg>';
}

function cabit_archive_period(array $newest, array $oldest): string
{
    $months = [1 => 'ian.', 'feb.', 'mart.', 'apr.', 'mai', 'iun.', 'iul.', 'aug.', 'sept.', 'oct.', 'nov.', 'dec.'];
    $start = date_parse((string) ($oldest['date'] ?? ''));
    $end = date_parse((string) ($newest['date'] ?? ''));
    if (!$start['month'] || !$end['month'] || !$start['day'] || !$end['day'] || !$start['year'] || !$end['year']) {
        return '';
    }
    $last = $end['day'] . ' ' . $months[$end['month']] . ' ' . $end['year'];
    if ($start['year'] === $end['year'] && $start['month'] === $end['month']) {
        return $start['day'] === $end['day'] ? $last : $start['day'] . '–' . $last;
    }
    $first = $start['day'] . ' ' . $months[$start['month']];
    return $first . ($start['year'] === $end['year'] ? '' : ' ' . $start['year']) . ' – ' . $last;
}

function cabit_archive_body(array $articles): string
{
    $count = count($articles);
    $total = (int) ceil($count / CABIT_BLOG_PAGE_SIZE);
    $groupSize = 10;
    $index = [];
    foreach ($articles as $article) {
        $index[] = [(string) $article['title'], (string) $article['url']];
    }
    ob_start();
    ?>
    <div class="archive-shell">
      <nav class="archive-trail" aria-label="Navigare ierarhică"><a href="/">Acasă</a><i aria-hidden="true"></i><a href="/blog/">Blog</a><i aria-hidden="true"></i><span aria-current="page">Arhivă</span></nav>
      <header class="archive-hero">
        <div class="archive-lead">
          <h1>Arhiva <em>articolelor</em></h1>
          <p><?= number_format($count, 0, ',', '.') ?> <?= $count === 1 ? 'articol' : ($count >= 20 ? 'de articole' : 'articole') ?> despre website-uri, SEO, promovare și automatizări.</p>
          <form action="/blog/" method="get" class="archive-search" role="search" aria-label="Căutare în biblioteca de articole">
            <label for="archive-query" class="archive-sr">Caută un articol după titlu</label>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.8"/><path d="m16 16 4.8 4.8"/></svg>
            <input id="archive-query" type="search" name="q" placeholder="Caută un articol" maxlength="160" autocomplete="off">
            <button type="submit" aria-label="Caută în tot blogul"><i class="archive-chevron" aria-hidden="true"></i></button>
          </form>
        </div>
        <div class="archive-art" aria-hidden="true"><span class="archive-volume back"></span><span class="archive-volume middle"></span><span class="archive-volume front"><?= cabit_archive_book_icon() ?></span></div>
      </header>
      <p class="archive-sr" role="status" id="archive-live"></p>
      <section class="archive-matches" aria-labelledby="archive-matches-heading" hidden>
        <h2 id="archive-matches-heading">Rezultate după titlu</h2>
        <ul></ul>
        <a class="archive-more" href="/blog/">Continuă căutarea în blog <i class="archive-chevron" aria-hidden="true"></i></a>
      </section>
      <section class="archive-directory" aria-labelledby="archive-pages-title">
        <svg class="archive-icon-library" width="0" height="0" aria-hidden="true" focusable="false">
          <symbol id="archive-document" viewBox="0 0 24 24">
            <path fill="currentColor" d="M5 3.75A2.75 2.75 0 0 1 7.75 1h6.55L20 6.7v13.55A2.75 2.75 0 0 1 17.25 23h-9.5A2.75 2.75 0 0 1 5 20.25Z"/>
            <path fill="#bddcff" d="M14 1v4.3A1.7 1.7 0 0 0 15.7 7H20Z"/>
            <path fill="none" stroke="#fff" stroke-width="1.45" stroke-linecap="round" d="M8.8 11h7.4m-7.4 3.25h7.4m-7.4 3.25h4.4"/>
          </symbol>
        </svg>
        <div class="archive-toolbar">
          <div><h2 id="archive-pages-title">Răsfoiește pe pagini</h2><p>De la cele mai noi articole la cele mai vechi.</p></div>
          <?php if ($total > 1): ?>
          <form class="archive-jump" action="/blog/" method="get">
            <label for="archive-page">Mergi la pagina</label>
            <input id="archive-page" type="number" inputmode="numeric" enterkeyhint="go" name="page" min="1" max="<?= $total ?>" placeholder="Ex. <?= min(12, $total) ?>" aria-describedby="archive-page-hint" required>
            <span id="archive-page-hint" class="archive-sr">Introdu un număr de pagină între 1 și <?= $total ?>.</span>
            <button type="submit" aria-label="Deschide pagina aleasă"><i class="archive-chevron" aria-hidden="true"></i></button>
          </form>
          <?php endif; ?>
        </div>
        <?php for ($first = 1; $first <= $total; $first += $groupSize):
            $last = min($total, $first + $groupSize - 1);
            $lastIndex = min($last * CABIT_BLOG_PAGE_SIZE, $count) - 1;
            $period = cabit_archive_period($articles[($first - 1) * CABIT_BLOG_PAGE_SIZE], $articles[$lastIndex]); ?>
        <details class="archive-group"<?= $first === 1 ? ' open' : '' ?>>
          <summary>
            <span class="archive-folder" aria-hidden="true"></span>
            <span class="archive-range"><?= $last === $first ? 'Pagina ' . $first : 'Paginile ' . $first . '–' . $last ?></span>
            <span class="archive-period"><?= cabit_blog_escape($period) ?></span>
            <i class="archive-chevron" aria-hidden="true"></i>
          </summary>
          <div class="archive-group-body">
          <ol class="archive-page-grid" start="<?= $first ?>">
            <?php for ($page = $first; $page <= $last; $page++):
                $start = ($page - 1) * CABIT_BLOG_PAGE_SIZE + 1;
                $end = min($page * CABIT_BLOG_PAGE_SIZE, $count); ?>
            <li><a href="<?= cabit_blog_escape(cabit_blog_page_href($page)) ?>">
              <span class="archive-page-icon" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><use href="#archive-document"/></svg></span>
              <strong>Pagina <?= $page ?></strong>
              <small><?= $start === $end ? 'Articolul' : 'Articolele' ?> <span class="archive-page-numbers"><?= $start === $end ? $start : $start . '–' . $end ?></span></small>
              <i class="archive-chevron" aria-hidden="true"></i>
            </a></li>
            <?php endfor; ?>
          </ol>
          </div>
        </details>
        <?php endfor; ?>
        <?php if (!$count): ?><p>Arhiva nu conține încă articole publicate.</p><?php endif; ?>
      </section>
      <script type="application/json" id="archive-title-index"><?= json_encode($index, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) ?></script>
      <script defer src="/assets/js/cabit-blog-archive.js?v=1"></script>
    </div>
    <?php
    return (string) ob_get_clean();
}
