<?php
declare(strict_types=1);

// Use the author's own link text to distinguish references to different pages on the same host.
function cabit_news_source_labels(string $body, string $list): string
{
    preg_match_all('~<a\b[^>]*\shref="([^"]+)"[^>]*>(.*?)</a>~is', $body, $links, PREG_SET_ORDER);
    $labels = [];
    foreach ($links as [, $href, $text]) {
        $text = trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($text !== '' && !preg_match('~^(https?://|www\.)~i', $text) && mb_strlen($text) <= 100) {
            $labels[$href] ??= $text;
        }
    }

    return preg_replace_callback('~(<a href="([^"]+)"[^>]*>)([^<]+)</a>~', static function ($match) use ($labels) {
        $label = $labels[$match[2]] ?? '';
        if ($label === '' || $label === $match[3]) return $match[0];
        return $match[1] . '<span>' . htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') .
            '</span><small>' . $match[3] . '</small></a>';
    }, $list) ?? $list;
}

function cabit_publication_links(bool $news): string
{
    $about = $news
        ? '<a href="/stiri/politica-editoriala/">Politica editorială</a>'
        : '<a href="/despre-noi/">Despre echipă</a>';
    return '<div class="cabit-credits"><span><span>Publicat de </span><strong>CAB-IT Expert</strong></span>' .
        '<div><a href="/contact/" aria-label="Contactează redacția pentru corecturi sau clarificări">Corecturi</a>' .
        $about . '</div></div>';
}

// Apply only to the rendered page, never to the HTML stored in the CMS or its structured data.
function cabit_article_sources_view(string $html): string
{
    $start = strpos($html, 'class="cabit-content-card cabit-article-content"');
    if ($start === false || str_contains($html, '/assets/css/article-sources.css')) return $html;

    $news = str_contains($html, '/stiri/feed.xml"') || str_contains($html, 'class="cabit-content-card news-sources"');
    $credits = cabit_publication_links($news);
    $sourceClass = $news ? 'cabit-content-card news-sources' : 'cabit-article-sources';
    $pattern = '~(?<section><section\b[^>]* class="' . $sourceClass . '"[^>]*>)\s*' .
        '<h2(?<attrs>[^>]*)>(?<title>.*?)</h2>(?<body>.*?)</section>~s';
    if (preg_match($pattern, $html, $section, PREG_OFFSET_CAPTURE, $start)) {
        [$original, $offset] = $section[0];
        $body = $section['body'][0];
        if ($news) {
            // The news template appends a publisher paragraph and policy link after the list.
            $body = explode('<p>Publicat de CAB-IT Expert.', $body, 2)[0];
            $body = cabit_news_source_labels(substr($html, $start, $offset - $start), $body);
        }
        $count = preg_match_all('~<li\b~i', $body);
        if (!$count && !$news) return $html;
        if ($count) {
            // The article TOC reads h2.textContent. Keep the count and switch labels out of it.
            $body = '<details><summary><h2' . $section['attrs'][0] . '>' .
                '<svg aria-hidden="true" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round">' .
                '<path d="M12 6Q8 3 2 5v14q6-2 10 1 4-3 10-1V5q-6-2-10 1v14"/></svg>' .
                '<span>' . $section['title'][0] . '</span><span class="cabit-references__count" data-source-total="' . $count . '"></span>' .
                '<span class="cabit-references__toggle" aria-hidden="true" data-closed="' .
                ($count === 1 ? 'Vezi sursa' : 'Vezi sursele') . '" data-open="Ascunde"></span>' .
                '</h2></summary><div class="cabit-references__list">' . $body . $credits . '</div></details>';
        } else {
            $body = $credits;
        }
        $class = $news ? 'news-sources' : 'cabit-article-sources';
        $open = str_replace('class="' . $sourceClass . '"', 'class="cabit-references ' . $class . '"', $section['section'][0]);
        $panel = $open . $body . '</section>';
        $html = substr_replace($html, $panel, $offset, strlen($original));
    } else {
        // No visible appendix (including show_sources=false). Never reconstruct hidden citations.
        $end = strrpos($html, '</div><aside class="cabit-sticky-aside">');
        if ($end === false) return $html;
        $html = substr_replace($html, '<div class="cabit-references">' . $credits . '</div>', $end, 0);
    }
    return str_replace('</head>', '<link rel="stylesheet" href="/assets/css/article-sources.css?v=20261219-3"></head>', $html);
}
