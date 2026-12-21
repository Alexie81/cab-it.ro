<?php
declare(strict_types=1);
require_once __DIR__.'/quote-links.php';

/** The destination points at current package terms, never a cached promotional price. */
function cabit_article_offer_details(string $key): array
{
    return match ($key) {
        'social-media' => ['Social media', '/servicii/social-media/', 'Vezi serviciile pentru rețele sociale', 'Spune-ne ce promovezi, pe ce rețele și ce materiale ai deja. Alegem împreună un test și rezultatele pe care le urmărim.'],
        'programari' => ['Rezervări online', '/servicii/creare-site-web/#proces', 'Vezi cum lucrăm', 'Spune-ne ce servicii se pot rezerva, ce resurse sunt necesare și cum ții acum evidența programărilor.'],
        'website-local' => ['Website pentru servicii locale', '/servicii/creare-site-web/#oferta', 'Vezi prețul de pornire', 'Descrie-ne serviciile, localitățile în care lucrezi și cum preiei solicitările. Îți propunem o structură și un deviz.'],
        'seo', 'audit-seo' => ['Servicii SEO', '/servicii/seo/#tarife', 'Vezi tarifele SEO', 'Trimite-ne adresa site-ului, serviciile prioritare și obiectivul tău. Îți propunem pașii de lucru și costurile.'],
        'seo-local' => ['SEO local', '/servicii/seo-local/#oferta', 'Ce include oferta', 'Spune-ne unde lucrezi și ce servicii vrei să promovezi. Poți include și profilul firmei din Google Maps.'],
        'promovare' => ['Reclame online', '/servicii/reclame-platite/#tarife', 'Vezi tarifele de administrare', 'Spune-ne ce vrei să promovezi, cui și cu ce buget lunar. Îți propunem o campanie și un mod de a măsura rezultatele.'],
        'magazin-online' => ['Magazine online', '/servicii/creare-magazin-online/#oferta', 'Vezi prețul și ce include', 'Descrie produsele și cum procesezi comenzile. Dacă ai deja magazinul, trimite-ne adresa și spune-ne unde apar dificultăți.'],
        'crm', 'automatizare' => ['Automatizări', '/servicii/integrari-digitale/#tarife', 'Cum estimăm costul', 'Descrie o operațiune care îți consumă timp, cât de des se repetă și ce aplicații folosești. Pornim de la acel exemplu.'],
        'analiza' => ['Analiză digitală', '/servicii/analiza-digitala/#tarife', 'Vezi tarifele', 'Trimite-ne adresa site-ului și spune-ne ce decizie ai vrea să iei pe baza datelor.'],
        'conversii' => ['Optimizarea conversiilor', '/servicii/optimizare-conversii/#tarife', 'Vezi tarifele', 'Trimite-ne pagina și spune-ne ce ar trebui să facă vizitatorul. Îți propunem ce să măsurăm și ce putem testa.'],
        'tehnic' => ['Suport web', '/servicii/creare-site-web/', 'Servicii pentru website', 'Spune-ne ce platformă folosești și ce ai vrea să verificăm. Pentru discuția inițială nu avem nevoie de date de acces.'],
        'redesign' => ['Refacere website', '/servicii/creare-site-web/#proces', 'Vezi etapele proiectului', 'Trimite-ne adresa site-ului actual și spune-ne ce vrei să schimbi. Stabilim ce păstrăm și ce trebuie refăcut.'],
        default => ['Creare website', '/servicii/creare-site-web/#oferta', 'Vezi prețul și ce include', 'Spune-ne ce servicii oferi și cum vrei să te contacteze clienții. Îți propunem paginile, funcțiile și costul proiectului.'],
    };
}

function cabit_article_offer_link(string $url, string $label): string
{
    return '<a class="cabit-project-link" href="'.$url.'">'.$label.'<svg aria-hidden="true" viewBox="0 0 16 16"><path d="M3 8h10m-4-4 4 4-4 4"/></svg></a>';
}

function cabit_article_offer_actions(string $key, string $placement): string
{
    return '<div class="cabit-article-contact__actions">'
        .'<a class="cabit-article-contact__phone" href="tel:+40771532949" data-placement="'.$placement.'">'
        .'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 16.6v3a2 2 0 0 1-2.2 2 17.6 17.6 0 0 1-7.7-2.7 17 17 0 0 1-5.2-5.2 17.6 17.6 0 0 1-2.7-7.8 2 2 0 0 1 2-2.2h3a2 2 0 0 1 2 1.7l.6 2.9a2 2 0 0 1-.5 2.1L9.1 11.7a14 14 0 0 0 4.1 4.1l1.3-1.2a2 2 0 0 1 2.1-.5l2.8.6a2 2 0 0 1 1.6 1.9Z"/></svg>'
        .'Sună la 0771 532 949</a>'
        .'<a class="cabit-article-contact__more" data-placement="'.$placement.'" href="'.cabit_quote_url($key).'">Cere ofertă în scris</a></div>';
}

/** Decorate only explicitly selected public blog canonicals, outside the CMS source and feed. */
function cabit_article_commercial(string $html): string
{
    if (str_contains($html, 'id="oferta-articol"')
        || !preg_match('~<link rel="canonical" href="https://cab-it\.ro/blog/([a-z0-9-]+)/"~', $html, $match)) return $html;
    $slug = $match[1];
    $offers = require __DIR__.'/article-offers.php';
    if (!isset($offers[$slug])) return $html;
    $offer = $offers[$slug];
    [$key, $question, $scope] = $offer;
    [$service, $url, $label, $brief] = cabit_article_offer_details($key);

    // Keep the immediate answer ahead of any pitch on customer support searches.
    $afterAnswer = in_array($slug, [
        'plata-card-apare-neconfirmata-magazin-online', 'stoc-furnizor-disponibil-cand-confirmi',
        'ridicare-doua-magazine-acelasi-cos', 'cos-produse-stoc-si-la-comanda-termene',
        'curier-respinge-colet-supradimensionat-dupa-plata',
        'site-compromis-ce-faci', 'https-si-certificat-ssl', 'backup-website-frecventa',
        'google-ads-nu-are-afisari', 'european-accessibility-act-website-romania',
        'redesign-website-cand-nu-mai-ai-acces-la-vechiul-furnizor-redesign-fara-acces-furnizor',
    ], true);
    $opening = '</header><section class="cabit-content-section">';
    $position = strpos($html, $opening);
    if ($position === false) return $html;
    $position += strlen($opening);
    if ($afterAnswer) {
        $answer = strpos($html, '<aside class="cabit-answer-box"', $position);
        if ($answer === false || ($end = strpos($html, '</aside>', $answer)) === false) return $html;
        $position = $end + strlen('</aside>');
    }
    $escape = static fn(string $text) => htmlspecialchars($text, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8');
    $example = match ($offer[3] ?? '') {
        'uncle-shu' => 'Vezi restaurantul Uncle Shu',
        'alin-bughius' => 'Vezi proiectul Alin Bughius',
        'gshop-app-crm-service' => 'Vezi aplicația G-Shop',
        default => '',
    };
    $link = cabit_article_offer_link($url, $label);
    if ($example !== '') $link = cabit_article_offer_link('/portofoliu/'.$offer[3].'/', $example);
    $decision = match ($slug) {
        'website-pentru-servicii-cu-preturi-afisate-website-servicii-preturi-afisate',
        'realizare-site-web-profesional-realizare-site-web-profesional',
        'refacere-site-redesign-pret-seo-migrare' => ['/servicii/creare-site-web/#buget-site', 'Estimează bugetul site-ului'],
        'cat-costa-seo-in-romania-in-2026' => ['/servicii/seo/#raport-seo', 'Vezi raportul și bugetul SEO'],
        'seo-local-bucuresti-pret-strategie' => ['/servicii/seo-local/#plan-local', 'Compară sediile cu deplasările'],
        'administrare-google-ads-pret-ce-include' => ['/servicii/reclame-platite/#cost-cerere', 'Calculează costul pe cerere'],
        default => null,
    };
    if ($decision !== null) $link .= cabit_article_offer_link(...$decision);
    $intro = '<div id="oferta-articol" class="cabit-article-contact cabit-project'.($afterAnswer ? ' cabit-project--inline' : '').'" role="region" aria-labelledby="oferta-articol-title" data-nosnippet>'
        .'<div><div class="cabit-project-meta"><span>'.$service.'</span>'.$link.'</div>'
        .'<strong id="oferta-articol-title">'.$escape($question).'</strong><p>'.$escape($scope).'</p></div>'
        .cabit_article_offer_actions($key, 'intro').'</div>';
    $html = substr_replace($html, $intro, $position, 0);

    // The legacy footer is after recommendations and was replaced by JS on page load.
    $final = '<section class="cabit-article-contact cabit-project-end" id="contact-articol" aria-labelledby="contact-articol-title" data-nosnippet>'
        .'<div><h2 id="contact-articol-title">Discutăm despre proiectul tău?</h2><p>'.$escape($brief).'</p>'
        .cabit_article_offer_link($url, $label).'</div>'
        .cabit_article_offer_actions($key, 'final').'</section>';
    $legacy = '~<section class="cabit-inner-cta section-shell cabit-article-final-cta">.*?</section>~s';
    $related = '<section class="cabit-content-section is-soft cabit-smart-related-section">';
    if (str_contains($html, $related) && preg_match($legacy, $html, $old)) {
        $html = str_replace($old[0], '', $html);
        $html = str_replace($related, $final.$related, $html);
    } else {
        $html = preg_replace_callback('~<section class="cabit-article-contact" id="contact-articol"[^>]*>.*?</section>~s', static fn() => $final, $html, 1) ?? $html;
    }
    return str_replace('</head>', '<link rel="stylesheet" href="/assets/css/article-commercial.css?v=20261221-2"></head>', $html);
}
