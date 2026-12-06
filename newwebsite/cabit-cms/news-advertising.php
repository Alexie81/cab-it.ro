<?php
declare(strict_types=1);

/** Called only after the public news router has resolved a published record. */
function cms_news_advertising(string $html): string
{
    $html = str_replace(cms_google_tag_head(), '', $html);
    if (str_contains($html, 'data-cabit-news-consent')) return $html;
    $head = '<script src="/assets/js/news-consent.js?v=20261206-attribution" data-cabit-news-consent></script>';
    $settings = '<section class="news-privacy-controls" aria-label="Confidențialitate și reclame"><a href="/politica-de-confidentialitate/">Politica de confidențialitate</a><button type="button" data-news-privacy>Opțiuni de confidențialitate</button><span data-news-privacy-status role="status" aria-live="polite"></span></section>';
    return str_replace(['</head>', '</main>'], [$head.'</head>', $settings.'</main>'], $html);
}
