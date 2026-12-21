<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../cabit-cms/article-commercial.php';

function checkOffer(bool $ok, string $reason): void
{
    if (!$ok) throw new RuntimeException($reason);
}

$catalog = require __DIR__.'/../cabit-cms/article-offers.php';
$guides = require __DIR__.'/../cabit-cms/article-topic-offers.php';
$local = require __DIR__.'/../cabit-cms/article-local-offers.php';
checkOffer(count($local) === 226 && !array_intersect_key($guides, $local), 'Unexpected overlap in guide topics');
$guides += $local;
foreach ($guides as $slug => $details) {
    checkOffer(($catalog[$slug] ?? null) === $details, "Shadowed guide for $slug");
    checkOffer(str_ends_with($details[1], '?') && trim($details[2]) !== '', "Incomplete offer for $slug");
    checkOffer(in_array($details[0], ['website', 'redesign', 'website-local', 'programari', 'seo',
        'seo-local', 'audit-seo', 'promovare', 'social-media', 'magazin-online', 'tehnic', 'analiza',
        'automatizare', 'crm', 'conversii'], true), "Unknown service on $slug");
}
$js = file_get_contents(__DIR__.'/../assets/js/quote-form.js');
$body = '<aside class="cabit-answer-box"><p>Răspuns.</p></aside><p>Text.</p>';
$related = '<section class="cabit-content-section is-soft cabit-smart-related-section"></section>';
$legacy = '<section class="cabit-inner-cta section-shell cabit-article-final-cta"><div>Veche</div></section>';
$modern = '<section class="cabit-article-contact" id="contact-articol"><div>Final</div></section>';
$fixture = '<head><link rel="canonical" href="https://cab-it.ro/blog/SLUG/"></head><body><main><article>'
    .'<header><h1>Titlu</h1></header><section class="cabit-content-section"><div>'.$body.'</div></section>';
$unselected = str_replace('SLUG', 'alt-articol', $fixture);
checkOffer(cabit_article_commercial($unselected) === $unselected, 'Unselected page changed');
foreach ($catalog as $slug => [$service]) {
    checkOffer(str_contains($js, "['$service', ["), "Missing form topic for $slug");
    $start = str_replace('SLUG', $slug, $fixture);
    $news = str_replace('/blog/', '/stiri/', $start);
    checkOffer(cabit_article_commercial($news) === $news, 'News page changed');
    foreach ([$modern.$related, $related.$legacy] as $end) {
        $original = $start.$end.'</article></main></body>';
        $result = cabit_article_commercial($original);
        checkOffer(cabit_article_commercial($result) === $result, "Duplicate rendering on $slug");
        foreach (['id="oferta-articol"', 'id="contact-articol"', 'article-commercial.css', '<h1>Titlu</h1>', '<p>Răspuns.</p>'] as $token) {
            checkOffer(substr_count($result, $token) === 1, "$slug missing or duplicate $token");
        }
        checkOffer(substr_count($result, 'tel:+40771532949') === 2, "Wrong phone on $slug");
        checkOffer(substr_count($result, cabit_quote_url($service)) === 2, "Wrong form on $slug");
        checkOffer(strpos($result, 'id="contact-articol"') < strpos($result, $related), "Footer below recommendations on $slug");
        if (in_array($slug, ['plata-card-apare-neconfirmata-magazin-online', 'site-compromis-ce-faci',
            'https-si-certificat-ssl', 'google-ads-nu-are-afisari'], true)) {
            checkOffer(strpos($result, 'Răspuns.') < strpos($result, 'id="oferta-articol"'), 'Offer before support answer');
        }
    }
}
$nav = '<nav><a href="/contact/#formular">Contact</a></nav>';
$page = $nav.'<main><a href="/contact/#formular">Ofertă</a><a href="https://example.com/contact/">Client</a></main>';
$service = cabit_quote_links($page, '/servicii/seo/');
checkOffer(str_starts_with($service, $nav) && str_contains($service, 'https://example.com/contact/'), 'Non-offer link was replaced');
checkOffer(substr_count($service, cabit_quote_url('seo')) === 1, 'Missing SEO quote');
checkOffer(cabit_quote_links($page, '/preturi/') === $page, 'Unrelated page changed');
$withGuides = cabit_quote_links(str_replace('</main>', '<section class="seo-final seo-wrap"></section></main>', $page), '/servicii/seo/');
checkOffer(substr_count($withGuides, 'href="/blog/') === 2, 'Missing SEO guides');
checkOffer(cabit_quote_links($withGuides, '/servicii/seo/') === $withGuides, 'Repeated service links');
echo count($catalog)." article topics, legacy/current templates and service links OK\n";
