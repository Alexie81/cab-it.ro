<?php
declare(strict_types=1);

// Pure HTML rendering for the public archive. Do not include the CMS bootstrap here.
const CABIT_BLOG_PAGE_SIZE = 10;
const CABIT_BLOG_PAGE_URL = 'https://cab-it.ro/blog/';

function cabit_blog_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cabit_blog_page_href(int $page, int $perPage = CABIT_BLOG_PAGE_SIZE): string
{
    $parameters = [];
    if ($page > 1) {
        $parameters['page'] = $page;
    }
    if ($perPage !== CABIT_BLOG_PAGE_SIZE) {
        $parameters['per_page'] = in_array($perPage, [20, 50, 100], true) ? $perPage : 'all';
    }
    return '/blog/' . ($parameters ? '?' . http_build_query($parameters) : '');
}

function cabit_blog_pager(int $page, int $total, int $perPage): string
{
    $links = [];
    if ($page > 1) {
        $links[] = '<a href="' . cabit_blog_escape(cabit_blog_page_href($page - 1, $perPage)) . '" data-blog-page="' . ($page - 1) . '" aria-label="Pagina anterioară">←</a>';
    }
    $ellipsis = false;
    for ($number = 1; $number <= $total; $number++) {
        if ($number === 1 || $number === $total || abs($number - $page) <= 2) {
            $links[] = '<a href="' . cabit_blog_escape(cabit_blog_page_href($number, $perPage)) . '" data-blog-page="' . $number . '"' . ($number === $page ? ' aria-current="page"' : '') . '>' . $number . '</a>';
            $ellipsis = false;
        } elseif (!$ellipsis) {
            $links[] = '<span class="is-disabled" aria-hidden="true">…</span>';
            $ellipsis = true;
        }
    }
    if ($page < $total) {
        $links[] = '<a href="' . cabit_blog_escape(cabit_blog_page_href($page + 1, $perPage)) . '" data-blog-page="' . ($page + 1) . '" aria-label="Pagina următoare">→</a>';
    }
    return implode('', $links);
}

function cabit_blog_archive_card(array $article): string
{
    $title = (string) ($article['title'] ?? '');
    $label = (string) ($article['cluster'] ?? 'Articol');
    $city = (string) ($article['city'] ?? '');
    if ($city !== '' && !str_contains($label, $city)) {
        $label .= ' · ' . $city;
    }
    $image = (string) ($article['image'] ?? '');
    if ($image !== '') {
        $media = '<div class="cabit-article-visual cabit-article-visual--card has-image"><img src="' . cabit_blog_escape($image) . '" alt="' . cabit_blog_escape((string) ($article['image_alt'] ?? $title)) . '" width="1200" height="630" loading="lazy" decoding="async"></div>';
    } else {
        $labels = ['commerce' => 'E-commerce', 'local' => 'SEO local', 'ads' => 'Promovare', 'ai' => 'AI & automatizare', 'analytics' => 'Date & conversii', 'seo' => 'SEO', 'web' => 'Web design', 'strategy' => 'Strategie digitală'];
        $topic = isset($labels[$article['topic'] ?? '']) ? $article['topic'] : 'strategy';
        $media = '<div class="cabit-article-visual cabit-article-visual--card is-fallback is-theme-' . $topic . '" role="img" aria-label="' . cabit_blog_escape('Ghid CAB-IT: ' . $title) . '"><span>Ghid CAB-IT</span><svg viewBox="0 0 96 72" aria-hidden="true"><rect x="12" y="12" width="72" height="48" rx="8"/><path d="M24 28h48M24 39h36M24 50h24"/></svg><strong>' . cabit_blog_escape($labels[$topic]) . '</strong><i aria-hidden="true"></i><b aria-hidden="true"></b></div>';
    }
    $excerpt = str_replace(['***', '**'], '', (string) ($article['excerpt'] ?? ''));
    return '<article class="cabit-blog-card"><a class="cabit-blog-card__link" href="' . cabit_blog_escape((string) $article['url']) . '">' . $media . '<div class="cabit-blog-card__body"><div class="cabit-blog-card__meta"><span>' . cabit_blog_escape($label) . '</span><time datetime="' . cabit_blog_escape((string) ($article['date'] ?? '')) . '">' . cabit_blog_escape((string) ($article['date_label'] ?? '')) . '</time></div><h3>' . cabit_blog_escape($title) . '</h3><p>' . cabit_blog_escape($excerpt) . '</p><span class="cabit-text-link">Citește articolul <span aria-hidden="true">→</span></span></div></a></article>';
}

function cabit_blog_replace_marker(string $html, string $name, string $content): string
{
    $start = '<!-- ' . $name . '_START -->';
    $end = '<!-- ' . $name . '_END -->';
    $count = 0;
    $result = preg_replace_callback('~' . preg_quote($start, '~') . '.*?' . preg_quote($end, '~') . '~s', static fn(): string => $start . $content . $end, $html, 1, $count);
    if ($result === null || $count !== 1) {
        throw new RuntimeException('Blog template marker missing: ' . $name);
    }
    return $result;
}

function cabit_blog_description(string $html, string $description): string
{
    return preg_replace_callback(
        '~(<meta\s+(?:name="(?:description|twitter:description)"|property="og:description")\s+content=")[^"]*(")~i',
        static fn(array $match): string => $match[1] . cabit_blog_escape($description) . $match[2],
        $html
    ) ?? $html;
}

function cabit_blog_render_page(string $template, array $articles, int $page = 1, int $perPage = CABIT_BLOG_PAGE_SIZE, bool $searchVariant = false): string
{
    if ($perPage < 1) {
        throw new OutOfRangeException('Invalid page size');
    }
    $totalPages = max(1, (int) ceil(count($articles) / $perPage));
    if ($page < 1 || $page > $totalPages) {
        throw new OutOfRangeException('Blog page not found');
    }
    $visible = array_slice($articles, ($page - 1) * $perPage, $perPage);
    $canonical = 'https://cab-it.ro' . cabit_blog_page_href($page, $perPage);
    $title = 'Blog Marketing Digital, SEO și Website' . ($page > 1 ? ' – Pagina ' . $page : '') . ' | CAB-IT Expert';
    $schema = ['@context' => 'https://schema.org', '@type' => 'Blog', 'name' => 'Blog CAB-IT Expert', 'url' => $canonical, 'publisher' => ['@id' => 'https://cab-it.ro/#organization'], 'inLanguage' => 'ro-RO', 'blogPost' => []];
    foreach ($visible as $article) {
        $post = ['@type' => 'BlogPosting', 'headline' => $article['title'], 'url' => 'https://cab-it.ro' . $article['url'], 'datePublished' => $article['date'], 'author' => ['@id' => 'https://cab-it.ro/despre-noi/#alexie-popescu']];
        if (!empty($article['image'])) {
            $post['image'] = str_starts_with($article['image'], 'http') ? $article['image'] : 'https://cab-it.ro' . $article['image'];
        }
        $schema['blogPost'][] = $post;
    }
    $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
    $html = cabit_blog_replace_marker($template, 'CMS_BLOG_SCHEMA', '<script type="application/ld+json" data-blog-list-schema>' . json_encode($schema, $jsonFlags | JSON_THROW_ON_ERROR) . '</script>');
    $html = cabit_blog_replace_marker($html, 'CMS_BLOG_CARDS', implode("\n", array_map('cabit_blog_archive_card', $visible)));
    $html = preg_replace_callback('~<title>.*?</title>~s', static fn(): string => '<title>' . cabit_blog_escape($title) . '</title>', $html, 1) ?? $html;
    $html = preg_replace_callback('~<link\s+rel="canonical"\s+href="[^"]*"\s*/?>~', static fn(): string => '<link rel="canonical" href="' . cabit_blog_escape($canonical) . '">', $html, 1) ?? $html;
    foreach (['og:url' => $canonical, 'og:title' => $title] as $property => $value) {
        $html = preg_replace_callback('~<meta property="' . preg_quote($property, '~') . '" content="[^"]*">~', static fn(): string => '<meta property="' . $property . '" content="' . cabit_blog_escape($value) . '">', $html, 1) ?? $html;
    }
    $description = $page === 1
        ? 'Cele mai recente ghiduri CAB-IT despre creare de site-uri, SEO, reclame și automatizări. Caută un subiect sau răsfoiește articolele în ordinea publicării.'
        : 'Pagina ' . $page . ' din blogul CAB-IT. Printre articole găsești ghidul „' . $visible[0]['title'] . '”.';
    $html = cabit_blog_description($html, $description);
    $robots = $searchVariant || $perPage !== CABIT_BLOG_PAGE_SIZE ? 'noindex, follow' : 'index, follow, max-snippet:-1, max-image-preview:large';
    $html = preg_replace('~<meta name="robots" content="[^"]*">~', '<meta name="robots" content="' . $robots . '">', $html, 1) ?? $html;
    $html = preg_replace_callback('~<script type="application/ld\+json">(.*?)</script>~s', static function (array $match) use ($canonical, $title, $page, $jsonFlags): string {
        $data = json_decode($match[1], true);
        if (!is_array($data) || !isset($data['@graph'])) {
            return $match[0];
        }
        foreach ($data['@graph'] as &$node) {
            if (($node['@type'] ?? '') === 'CollectionPage') {
                $node['@id'] = $canonical . '#webpage';
                $node['url'] = $canonical;
                $node['name'] = $title;
                $node['breadcrumb'] = ['@id' => $canonical . '#breadcrumb'];
            } elseif (($node['@type'] ?? '') === 'BreadcrumbList') {
                $node['@id'] = $canonical . '#breadcrumb';
                $node['itemListElement'] = array_slice($node['itemListElement'], 0, 2);
                if ($page > 1) {
                    $node['itemListElement'][] = ['@type' => 'ListItem', 'position' => 3, 'name' => 'Pagina ' . $page, 'item' => $canonical];
                }
            }
        }
        unset($node);
        return '<script type="application/ld+json">' . json_encode($data, $jsonFlags | JSON_THROW_ON_ERROR) . '</script>';
    }, $html) ?? $html;
    $html = preg_replace('~<nav class="cabit-blog-pagination"[^>]*>.*?</nav>~s', '<nav class="cabit-blog-pagination" aria-label="Paginarea articolelor" data-blog-pagination>' . cabit_blog_pager($page, $totalPages, $perPage) . '</nav>', $html, 1) ?? $html;
    $html = preg_replace('~<noscript>.*?</noscript>~s', '<noscript><p>Poți parcurge toate articolele folosind paginarea. Activează JavaScript pentru căutarea în bibliotecă.</p></noscript>', $html, 1) ?? $html;
    if (!str_contains($html, 'data-blog-archive-link')) {
        $html = str_replace('</nav><noscript>', '</nav><p class="cabit-blog-archive-link" data-blog-archive-link><a href="/blog/arhiva/">Vezi toate paginile bibliotecii →</a></p><noscript>', $html);
    }
    $html = preg_replace('~<span data-blog-result-count>.*?</span>~s', '<span data-blog-result-count><strong>' . count($articles) . '</strong> articole în bibliotecă</span>', $html, 1) ?? $html;
    $context = 'Pagina ' . $page . ' din ' . $totalPages . ' · articolele ' . (($page - 1) * $perPage + 1) . '–' . min($page * $perPage, count($articles));
    $html = preg_replace('~<span data-blog-result-context>.*?</span>~s', '<span data-blog-result-context>' . $context . '</span>', $html, 1) ?? $html;
    return str_replace(['href="../', 'src="../', 'data-index-url="../'], ['href="/', 'src="/', 'data-index-url="/'], $html);
}

function cabit_blog_archive_map(string $template, array $articles): string
{
    $total = max(1, (int) ceil(count($articles) / CABIT_BLOG_PAGE_SIZE));
    $items = '';
    for ($page = 1; $page <= $total; $page++) {
        $start = ($page - 1) * CABIT_BLOG_PAGE_SIZE;
        $items .= '<li><a href="' . cabit_blog_escape(cabit_blog_page_href($page)) . '">Pagina ' . $page . '<span>Articolele ' . ($start + 1) . '–' . min($page * CABIT_BLOG_PAGE_SIZE, count($articles)) . '</span></a></li>';
    }
    $html = cabit_blog_render_page($template, $articles);
    $html = cabit_blog_description($html, 'Arhiva CAB-IT reunește ' . number_format(count($articles), 0, ',', '.') . ' articole despre website-uri, promovare și automatizări. Alege o pagină pentru a explora ghidurile mai vechi.');
    $html = cabit_blog_replace_marker($html, 'CMS_BLOG_CARDS', '<ol class="cabit-blog-archive-map">' . $items . '</ol>');
    $html = cabit_blog_replace_marker($html, 'CMS_BLOG_SCHEMA', '');
    $html = preg_replace('~<script[^>]+src="[^"]*blog-explorer(?:\.min)?\.js[^>]*></script>~', '', $html) ?? $html;
    $html = preg_replace('~<div class="cabit-blog-tools">.*?(?=<div class="cabit-blog-result-bar")~s', '', $html, 1) ?? $html;
    $html = preg_replace('~<nav class="cabit-blog-pagination"[^>]*>.*?</nav>~s', '', $html, 1) ?? $html;
    $html = preg_replace('~<p class="cabit-blog-archive-link".*?</p>~s', '<p><a href="/blog/">Înapoi la blog și căutare</a></p>', $html, 1) ?? $html;
    $html = preg_replace('~(<h1\b[^>]*>).*?</h1>~s', '${1}Arhiva articolelor CAB-IT</h1>', $html, 1) ?? $html;
    $html = str_replace('Articole practice despre website-uri, SEO, promovare și automatizări. Alege un subiect sau caută răspunsul la întrebarea ta.', 'Alege o pagină pentru a parcurge ghidurile sau folosește căutarea din blog.', $html);
    $html = preg_replace('~(<nav class="cabit-blog-topics"[^>]*>).*?</nav>~s', '${1}<a href="/blog/">Caută în blog</a></nav>', $html, 1) ?? $html;
    $html = preg_replace('~<title>.*?</title>~s', '<title>Arhiva articolelor | CAB-IT Expert</title>', $html, 1) ?? $html;
    $html = preg_replace('~<meta property="og:title" content="[^"]*">~', '<meta property="og:title" content="Arhiva articolelor | CAB-IT Expert">', $html, 1) ?? $html;
    $html = str_replace('href="https://cab-it.ro/blog/"', 'href="https://cab-it.ro/blog/arhiva/"', $html);
    $html = str_replace('content="https://cab-it.ro/blog/"', 'content="https://cab-it.ro/blog/arhiva/"', $html);
    $html = str_replace('Găsește rapid articolul potrivit', 'Toate paginile bibliotecii', $html);
    $html = str_replace('Scrie întrebarea, serviciul sau obiectivul. Sugestiile apar imediat, iar biblioteca de articole se filtrează numai după ce apeși săgeata sau Enter.', 'Alege o pagină pentru a citi articolele. Fiecare pagină conține până la 10 ghiduri, iar căutarea este disponibilă în blog.', $html);
    $html = preg_replace_callback('~<script type="application/ld\+json">(.*?)</script>~s', static function (array $match): string {
        $data = json_decode($match[1], true);
        if (!is_array($data) || !isset($data['@graph'])) {
            return $match[0];
        }
        foreach ($data['@graph'] as &$node) {
            if (($node['@type'] ?? '') === 'CollectionPage') {
                $node['@id'] = CABIT_BLOG_PAGE_URL . 'arhiva/#webpage';
                $node['url'] = CABIT_BLOG_PAGE_URL . 'arhiva/';
                $node['name'] = 'Arhiva articolelor CAB-IT';
                $node['breadcrumb'] = ['@id' => CABIT_BLOG_PAGE_URL . 'arhiva/#breadcrumb'];
            } elseif (($node['@type'] ?? '') === 'BreadcrumbList') {
                $node['@id'] = CABIT_BLOG_PAGE_URL . 'arhiva/#breadcrumb';
                $node['itemListElement'][] = ['@type' => 'ListItem', 'position' => 3, 'name' => 'Arhivă', 'item' => CABIT_BLOG_PAGE_URL . 'arhiva/'];
            }
        }
        unset($node);
        return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR) . '</script>';
    }, $html) ?? $html;
    $html = preg_replace('~<span data-blog-result-context>.*?</span>~s', '<span data-blog-result-context>' . $total . ' pagini · câte 10 articole</span>', $html, 1) ?? $html;
    return $html;
}

function cabit_blog_publish_archive(string $publicRoot, array $articles): void
{
    $template = file_get_contents($publicRoot . '/blog/index.html');
    if ($template === false) {
        throw new RuntimeException('Blog template unavailable');
    }
    $pages = ['/blog/index.html' => cabit_blog_render_page($template, $articles), '/blog/arhiva/index.html' => cabit_blog_archive_map($template, $articles)];
    foreach ($pages as $relative => $content) {
        $file = $publicRoot . $relative;
        if (!is_dir(dirname($file)) && !mkdir(dirname($file), 0755, true) && !is_dir(dirname($file))) {
            throw new RuntimeException('Cannot create blog archive directory');
        }
        file_put_contents($file, $content, LOCK_EX);
        file_put_contents($file . '.gz', gzencode($content, 9), LOCK_EX);
    }
}
