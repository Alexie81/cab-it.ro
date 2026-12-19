<?php
declare(strict_types=1);
require_once __DIR__ . '/../cabit-cms/bootstrap.php';
require_once __DIR__ . '/../cabit-cms/news.php';
require_once __DIR__ . '/../cabit-cms/article-public-view.php';

function sources_check(bool $ok, string $test): void
{
    if (!$ok) throw new RuntimeException($test);
    echo "PASS: $test\n";
}

$input = [
    'title' => 'Verificarea surselor unei știri', 'slug' => 'test-surse-editoriale', 'state' => 'draft',
    'category' => 'Tehnologie', 'auto_seo_title' => true, 'auto_meta_description' => true,
    'content' => '<p>Consultă <a href="https://example.org/a">Ghid &amp; exemple</a> și ' .
        '<a href="https://example.org/b">tabelul cu informații</a> pentru mai multe detalii.</p>',
    'sources' => "https://example.org/a\nhttps://example.org/b\nhttps://example.net/c",
];
$record = cms_writer_normalize($input);
$page = cms_article_page(cms_news_enrich($record, $input));
$view = cabit_article_runtime($page);
sources_check((bool)preg_match('~<details><summary>.*?</summary><div class="cabit-references__list">.*?class="cabit-credits".*?</details>~s', $view),
    'Only the summary is visible initially, publisher links expand with the source list');
sources_check(str_contains($view, 'data-source-total="3"') && str_contains($view, '<details><summary>') &&
    str_contains($view, '<span>Ghid &amp; exemple</span>') && str_contains($view, '<span>tabelul cu informații</span>') &&
    str_contains($view, '>example.net</a>'), 'Different pages on one host, escaped labels and domain fallback');
sources_check(str_contains($view, 'href="/contact/"') && str_contains($view, 'href="/stiri/politica-editoriala/"') &&
    $view === cabit_article_runtime($view), 'One set of publisher links, including on repeated rendering');
preg_match('~<script type="application/ld\+json">.*?</script>~s', $page, $schema);
sources_check(isset($schema[0]) && str_contains($schema[0], '"citation"') && str_contains($view, $schema[0]),
    'NewsArticle structured data unchanged');
$preview = cabit_article_sources_view(preg_replace('~<script\b[^>]*>.*?</script>~is', '', $page));
sources_check(!str_contains($preview, '<script') && str_contains($preview, 'data-source-total="3"'), 'Script-free CMS preview');
foreach ([['show_sources' => false], ['sources' => '']] as $options) {
    $compact = cabit_article_runtime(cms_article_page(cms_news_enrich($record, array_replace($input, $options))));
    sources_check(!str_contains($compact, 'cabit-references__list') && !str_contains($compact, 'href="https://example.net/c"')
        && str_contains($compact, 'class="cabit-credits"'), 'No disclosure for ' . array_key_first($options) . ' disabled or empty');
}
$blog = '<head></head><div class="cabit-content-card cabit-article-content">' .
    '<section id="surse" class="cabit-article-sources"><h2 id="documentatie">Documentație</h2>' .
    '<p>Actualizat la <time datetime="2026-08-19">19.08.2026</time>.</p>' .
    '<ol><li><a href="https://example.org/">Documentul original</a></li></ol></section></div>';
$blogView = cabit_article_sources_view($blog);
sources_check(str_contains($blogView, 'id="surse"') && str_contains($blogView, 'id="documentatie"') &&
    str_contains($blogView, 'data-source-total="1"') && str_contains($blogView, '<time datetime="2026-08-19">19.08.2026</time>') &&
    str_contains($blogView, '<a href="https://example.org/">Documentul original</a>'), 'Blog anchors, verification date and citation preserved');
sources_check(cabit_article_sources_view('<head></head><main>Arhivă</main>') === '<head></head><main>Arhivă</main>',
    'Non-article pages unchanged');

$total = 0;
foreach (glob(__DIR__ . '/../blog/*/index.html') as $path) {
    $source = file_get_contents($path);
    if (!str_contains($source, 'class="cabit-content-card cabit-article-content"')) continue;
    $result = cabit_article_sources_view($source);
    if (substr_count($result, 'class="cabit-credits"') !== 1) throw new RuntimeException($path);
    if (preg_match('~<section class="cabit-article-sources".*?</section>~s', $source, $original)) {
        preg_match_all('~<a [^>]+>.*?</a>|<time.*?</time>~s', $original[0], $entries);
        if (!str_contains($result, 'cabit-references__list')) throw new RuntimeException($path);
        foreach ($entries[0] as $entry) if (!str_contains($result, $entry)) throw new RuntimeException($path);
    }
    ++$total;
}
echo "PASS: $total archived blog pages checked\n";
