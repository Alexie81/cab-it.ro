<?php
declare(strict_types=1);

const PUBLIC_ROOT = __DIR__ . '/..';
const SITE_ASSET_VERSION = '20260819-4';
const THEME_CSS_VERSION = '20260819-16';
const THEME_JS_VERSION = '20260821-8';
const BLOG_EXPLORER_VERSION = '20260820-29';

function marker(string $path, string $start, string $end, string $fallback = ''): string
{
    $html = is_file($path) ? (string) file_get_contents($path) : '';
    if (preg_match('~' . preg_quote($start, '~') . '(.*?)' . preg_quote($end, '~') . '~s', $html, $match)) {
        return trim($match[1]);
    }
    return $fallback;
}

function analyticsHead(): string
{
    return '<script>window.__cabitGoogleTagLoaded=true;window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("js",new Date());gtag("config","G-QPKXFL2GW9");gtag("config","AW-18343038330");gtag("config","AW-11509007584");gtag("config","AW-11509007584/6OY0CIeMyfsZEOCJ9u8q",{phone_conversion_number:"+40 771 532 949"});window.__cabitLoadGoogleTag=function(){if(window.__cabitGoogleTagRequested)return;window.__cabitGoogleTagRequested=true;var s=document.createElement("script");s.async=true;s.src="https://www.googletagmanager.com/gtag/js?id=AW-18343038330";document.head.appendChild(s)};["pointerdown","keydown","touchstart"].forEach(function(e){window.addEventListener(e,window.__cabitLoadGoogleTag,{once:true,passive:true})});window.addEventListener("load",function(){setTimeout(window.__cabitLoadGoogleTag,5000)},{once:true});window.gtag_report_conversion=function(url){window.__cabitLoadGoogleTag();var done=false;var go=function(){if(!done&&url){done=true;window.location.href=url}};gtag("event","conversion",{send_to:"AW-11509007584/GqVQCOudyvsZEOCJ9u8q",event_callback:go});setTimeout(go,1200);return false};</script>';
}

function analyticsBody(): string
{
    return '';
}

function shell(string $title, string $description, string $canonical, string $bodyClass, string $main, string $schema = ''): string
{
    $structured = $schema !== '' ? '<script type="application/ld+json">' . $schema . '</script>' : '';
    return '<!doctype html>
<html lang="ro-RO">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>
  <meta name="description" content="' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '">
  <meta name="robots" content="index, follow, max-snippet:-1, max-video-preview:-1, max-image-preview:large">
  <link rel="canonical" href="https://cab-it.ro/' . $canonical . '">
  <link rel="alternate" type="text/plain" href="https://cab-it.ro/llms.txt" title="CAB-IT Expert — informații pentru agenți AI">
  <meta property="og:locale" content="ro_RO"><meta property="og:type" content="website"><meta property="og:site_name" content="CAB-IT Expert">
  <meta property="og:title" content="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '"><meta property="og:description" content="' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '"><meta property="og:url" content="https://cab-it.ro/' . $canonical . '"><meta property="og:image" content="https://cab-it.ro/assets/img/brand/cab-it-c-symbol-app-v7.png">
  <link rel="shortcut icon" type="image/png" href="../assets/img/brand/cab-it-c-symbol-tab-v7.png"><link rel="icon" type="image/png" sizes="48x48" href="../assets/img/brand/cab-it-c-symbol-tab-v7.png"><link rel="icon" type="image/png" sizes="192x192" href="../assets/img/brand/cab-it-c-symbol-app-v7.png"><link rel="apple-touch-icon" sizes="192x192" href="../assets/img/brand/cab-it-c-symbol-app-v7.png"><link rel="manifest" href="../site.webmanifest">
  <link rel="stylesheet" href="../assets/css/site.min.css?v=' . SITE_ASSET_VERSION . '"><link rel="stylesheet" href="../assets/css/cabit-next.min.css?v=' . THEME_CSS_VERSION . '">
  ' . $structured . analyticsHead() . '
</head>
<body class="cabit-theme-2026 cabit-inner-page ' . $bodyClass . '">' . analyticsBody() . '
<main>' . $main . '</main>
<script src="../assets/js/site-enhancements.js?v=' . SITE_ASSET_VERSION . '"></script><script defer src="../assets/js/cabit-next.min.js?v=' . THEME_JS_VERSION . '"></script>
</body></html>';
}

function breadcrumbNav(string $label): string
{
    return '<nav class="cabit-article-breadcrumb" aria-label="Breadcrumb"><a href="/">Acasă</a><span aria-hidden="true">/</span><span>'
        . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span></nav>';
}

function hubSchema(string $type, string $path, string $name, string $description): string
{
    $url = 'https://cab-it.ro/' . trim($path, '/') . '/';
    return (string) json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => $type,
                '@id' => $url . '#webpage',
                'url' => $url,
                'name' => $name,
                'description' => $description,
                'isPartOf' => ['@id' => 'https://cab-it.ro/#website'],
                'about' => ['@id' => 'https://cab-it.ro/#organization'],
                'breadcrumb' => ['@id' => $url . '#breadcrumb'],
                'inLanguage' => 'ro-RO',
            ],
            [
                '@type' => 'BreadcrumbList',
                '@id' => $url . '#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Acasă', 'item' => 'https://cab-it.ro/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $name, 'item' => $url],
                ],
            ],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function writePage(string $directory, string $html): void
{
    $path = PUBLIC_ROOT . '/' . $directory . '/index.html';
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }
    file_put_contents($path, $html);
    file_put_contents($path . '.gz', gzencode($html, 9));
}

function icon(string $type): string
{
    $paths = [
        'web' => '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
        'seo' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/>',
        'ads' => '<path d="M4 13V9l12-5v14L4 13Z"/><path d="m7 14 1.5 6h3L10 15M19 8v6"/>',
        'social' => '<path d="M7 7h10a4 4 0 0 1 4 4v3a4 4 0 0 1-4 4h-5l-5 4v-4a4 4 0 0 1-4-4v-3a4 4 0 0 1 4-4Z"/>',
        'ai' => '<rect x="5" y="6" width="14" height="12" rx="3"/><path d="M9 2v4m6-4v4M2 10h3m14 0h3M9 12h.01M15 12h.01M9 15h6"/>',
        'cro' => '<path d="M4 19V9m5 10V5m5 14v-7m5 7V3"/><path d="m4 8 5-4 5 6 6-8"/>',
        'audit' => '<path d="M4 20h16M6 17l4-5 4 3 6-9"/><path d="M17 6h3v3"/>',
        'local' => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
    ];
    return '<span class="cabit-feature-icon is-' . $type . '"><svg viewBox="0 0 24 24" aria-hidden="true">' . ($paths[$type] ?? $paths['web']) . '</svg></span>';
}

$services = [
    ['web', '01', 'Website-uri și magazine online', 'Site-uri de prezentare gata chiar în 24 de ore și magazine online în 3–7 zile, cu administrare simplă și bază SEO.', 'creare-site-web', 'Creare website'],
    ['seo', '02', 'Optimizare SEO', 'Audit tehnic, structură, conținut și raportare pentru căutările relevante din București, Ilfov și România.', 'seo', 'Servicii SEO'],
    ['ads', '03', 'Google, Meta și TikTok Ads', 'Campanii măsurabile pentru cereri, apeluri și vânzări, cu tracking și optimizare continuă.', 'reclame-platite', 'Promovare plătită'],
    ['local', '04', 'SEO local', 'Website și prezență locală optimizate pentru oamenii care caută serviciile tale în apropiere.', 'seo-local', 'SEO local'],
    ['social', '05', 'Promovare social media', 'Conținut și reclame pentru Facebook, Instagram și TikTok, conectate la oferta și publicul tău.', 'social-media', 'Social media'],
    ['cro', '06', 'Optimizarea conversiilor', 'Îmbunătățim traseul, mesajele și formularele pentru mai multe solicitări din traficul existent.', 'optimizare-conversii', 'Optimizare CRO'],
    ['audit', '07', 'Audit și analiză digitală', 'Verificăm website-ul, concurența, măsurarea și canalele active, apoi ordonăm clar prioritățile.', 'analiza-digitala', 'Analiză digitală'],
    ['ai', '08', 'Automatizări și agenți AI', 'Conectăm date și procese repetitive în fluxuri mai simple, rapide și ușor de urmărit.', 'integrari-digitale', 'Automatizări AI'],
];

$serviceCards = '';
foreach ($services as [$type, $number, $name, $copy, $slug, $link]) {
    $serviceCards .= '<article class="cabit-service-overview-card reveal" data-service="' . $type . '"><span class="service-number">' . $number . '</span>' . icon($type) . '<h2>' . $name . '</h2><p>' . $copy . '</p><a href="/servicii/' . $slug . '/">' . $link . ' <span>→</span></a></article>';
}

$servicesMain = breadcrumbNav('Servicii') . '
<section class="cabit-page-header cabit-split-hero"><div class="container"><div><span class="cabit-eyebrow">Servicii digitale · București și România</span><h1>Un sistem digital complet, construit pentru rezultate.</h1><p>Website, SEO, promovare plătită și automatizări conectate într-o strategie clară. Alegem ce are sens pentru obiectivul tău și măsurăm fiecare pas.</p><div class="cabit-service-hero-actions"><a class="cabit-service-primary" href="/#audit">Cere auditul gratuit</a><a class="cabit-service-secondary" href="/portofoliu/">Vezi proiectele</a></div></div><div class="cabit-orbit-visual" aria-hidden="true"><span>Website</span><span>SEO</span><span>Ads</span><span>AI</span><strong>CAB-IT</strong></div></div></section>
<section class="cabit-content-section"><div class="container"><div class="cabit-section-heading"><span class="cabit-eyebrow">Tot ce are nevoie afacerea</span><h2>Servicii care lucrează împreună</h2><p>Fiecare serviciu are o pagină completă, cu livrabile, proces și întrebări frecvente.</p></div><div class="cabit-services-overview-grid">' . $serviceCards . '</div></div></section>
<section class="cabit-content-section is-soft"><div class="container cabit-rich-columns"><div><span class="cabit-eyebrow">Livrare rapidă</span><h2>Website de prezentare chiar în 24h. Magazin online în 3–7 zile.</h2><p>Termenul final depinde de complexitate și de disponibilitatea materialelor, însă procesul rămâne transparent: clarificare, implementare, testare, lansare.</p></div><ol class="cabit-service-steps"><li><b>01</b><span><strong>Audităm</strong>Înțelegem obiectivul și punctul de plecare.</span></li><li><b>02</b><span><strong>Prioritizăm</strong>Alegem intervențiile cu sens comercial.</span></li><li><b>03</b><span><strong>Implementăm</strong>Construim, măsurăm și îmbunătățim.</span></li></ol></div></section>
<section class="cabit-inner-cta section-shell"><span>100% gratuit</span><h2>Primește un audit complet în maximum 30 de minute.</h2><p>Introdu website-ul și emailul. Îți trimitem evaluarea direct pe email, fără costuri și fără obligații.</p><a class="button button-primary" href="/#audit">Cere auditul gratuit →</a></section>';
$servicesDescription = 'Website-uri, SEO, Google Ads, social media și automatizări AI pentru afaceri din București și România. Audit gratuit și plan clar de implementare.';
writePage('servicii', shell(
    'Servicii Marketing Online București | CAB-IT Expert',
    $servicesDescription,
    'servicii/',
    'cabit-page-services',
    $servicesMain,
    hubSchema('CollectionPage', 'servicii', 'Servicii CAB-IT Expert', $servicesDescription)
));

$aboutMain = breadcrumbNav('Despre noi') . '
<section class="cabit-page-header cabit-split-hero"><div class="container"><div><span class="cabit-eyebrow">CAB-IT Expert SRL · București</span><h1>Partener digital, nu doar furnizor.</h1><p>Construim soluții digitale pe care oamenii le înțeleg și afacerile le pot măsura. Combinăm dezvoltarea web, SEO, promovarea online și automatizarea într-un proces simplu și transparent.</p><div class="cabit-service-hero-actions"><a class="cabit-service-primary" href="/contact/">Hai să discutăm</a><a class="cabit-service-secondary" href="/portofoliu/">Vezi proiectele</a></div></div><figure class="cabit-brand-figure"><img src="../img/logo_home.png" alt="CAB-IT Expert SRL — Future is Online" width="560" height="195"><span>Google Partner</span></figure></div></section>
<section class="cabit-content-section is-soft" aria-labelledby="entity-facts-title"><div class="container"><div class="cabit-section-heading"><span class="cabit-eyebrow">Identitate verificabilă</span><h2 id="entity-facts-title">Cine este CAB-IT Expert?</h2><p class="cabit-entity-answer"><strong>CAB-IT Expert este o agenție digitală din București</strong> care oferă servicii de creare website, web design, SEO, promovare online, Google Ads și automatizări digitale. Proiectul CAB-IT Expert este fondat și coordonat de Alexie Popescu, iar serviciile sunt operate legal de CAB IT EXPERT SRL, companie înființată de Florin Popescu Daniel.</p></div><dl class="cabit-entity-facts"><div><dt>Nume comercial</dt><dd>CAB-IT Expert</dd></div><div><dt>Operator</dt><dd>CAB IT EXPERT SRL · CUI 49972605</dd></div><div><dt>Servicii</dt><dd>Creare website, SEO, promovare online și automatizări digitale</dd></div><div><dt>Arie deservită</dt><dd>București, Ilfov și România · întâlniri online</dd></div><div><dt>Sediu social:</dt><dd>Str. Humulești 131-135, cod poștal 052262, București</dd></div><div><dt>Adresa:</dt><dd>Intrarea Humulești 6A, 052034 București</dd></div></dl></div></section>
<section class="cabit-content-section"><div class="container cabit-rich-columns"><div><span class="cabit-eyebrow">Cum lucrăm</span><h2>Claritate înainte de execuție.</h2><p>Începem cu întrebările care contează: cine este clientul, ce problemă rezolvă oferta, ce acțiune trebuie să facă vizitatorul și cum verificăm rezultatul.</p><p>Nu livrăm doar pagini sau campanii. Documentăm deciziile, păstrăm administrarea simplă și construim un sistem care poate fi îmbunătățit pe baza datelor.</p></div><div class="cabit-values-grid"><article>' . icon('audit') . '<h3>Transparență</h3><p>Livrabile, termene și indicatori clar definiți.</p></article><article>' . icon('web') . '<h3>Execuție modernă</h3><p>Design responsive, performanță și administrare simplă.</p></article><article>' . icon('seo') . '<h3>Vizibilitate relevantă</h3><p>SEO și promovare conectate la cererea reală.</p></article><article>' . icon('cro') . '<h3>Rezultate măsurabile</h3><p>Urmărim solicitări, vânzări și acțiuni utile.</p></article></div></div></section>
<section class="cabit-content-section is-soft"><div class="container"><div class="cabit-proof-grid"><article><strong>120+</strong><span>clienți mulțumiți</span></article><article><strong>200+</strong><span>proiecte finalizate</span></article><article><strong>8+</strong><span>ani de experiență profesională</span></article><article><strong>5.0</strong><span>rating pe Google</span></article></div></div></section>
<section class="cabit-content-section" id="alexie-popescu"><div class="container cabit-rich-columns"><div><span class="cabit-eyebrow">Autor și coordonare editorială</span><h2>Alexie Popescu</h2><p><strong>Fondator al proiectului CAB-IT Expert și coordonator editorial.</strong> Documentează și revizuiește ghidurile despre creare website, SEO, promovare online, măsurarea conversiilor și automatizări digitale.</p><p>CAB IT EXPERT SRL a fost înființată legal de Florin Popescu Daniel și funcționează în actuala formă juridică din 2024. Recomandările și proiectele CAB-IT Expert sunt coordonate de Alexie Popescu, iar indicatorul de peste 8 ani se referă la experiența profesională acumulată înainte și după înființarea companiei.</p></div><div class="cabit-content-card"><h3>Principii editoriale</h3><ul><li>Nu garantăm poziții fixe în Google.</li><li>Publicăm rezultate cantitative numai după validare.</li><li>Separăm exemplele demonstrative de rezultatele clienților.</li><li>Indicăm sursele oficiale pentru informațiile despre platforme.</li><li>Actualizăm ghidurile când se schimbă procedurile sau instrumentele.</li></ul><a class="cabit-text-link" href="/blog/">Vezi ghidurile CAB-IT →</a></div></div></section>
<section class="cabit-content-section"><div class="container"><div class="cabit-section-heading centered"><span class="cabit-eyebrow">Proces simplu</span><h2>De la idee la un sistem care produce rezultate</h2></div><ol class="cabit-timeline"><li><b>01</b><div><h3>Înțelegem afacerea</h3><p>Analizăm obiectivele, clienții și concurența.</p></div></li><li><b>02</b><div><h3>Construim strategia</h3><p>Stabilim ce merită implementat și în ce ordine.</p></div></li><li><b>03</b><div><h3>Implementăm</h3><p>Dezvoltăm, testăm și optimizăm fiecare componentă.</p></div></li><li><b>04</b><div><h3>Măsurăm</h3><p>Urmărim datele și îmbunătățim soluția.</p></div></li></ol></div></section>
<section class="cabit-inner-cta section-shell"><span>Future is Online</span><h2>Ai un proiect în plan?</h2><p>Spune-ne ce vrei să obții, iar noi îți propunem pașii potriviți.</p><a class="button button-primary" href="/contact/">Hai să discutăm →</a></section>';
$aboutSchema = (string) json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'AboutPage',
            '@id' => 'https://cab-it.ro/despre-noi/#about',
            'url' => 'https://cab-it.ro/despre-noi/',
            'name' => 'Despre CAB-IT Expert',
            'about' => [['@id' => 'https://cab-it.ro/#organization'], ['@id' => 'https://cab-it.ro/despre-noi/#alexie-popescu']],
            'isPartOf' => ['@id' => 'https://cab-it.ro/#website'],
            'breadcrumb' => ['@id' => 'https://cab-it.ro/despre-noi/#breadcrumb'],
            'inLanguage' => 'ro-RO',
        ],
        [
            '@type' => 'Organization',
            '@id' => 'https://cab-it.ro/#organization',
            'name' => 'CAB-IT Expert',
            'legalName' => 'CAB IT EXPERT SRL',
            'alternateName' => ['CAB-IT', 'Cab-IT Expert'],
            'url' => 'https://cab-it.ro/',
            'identifier' => ['@type' => 'PropertyValue', 'propertyID' => 'CUI', 'value' => '49972605'],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'Intrarea Humulești 6A',
                'postalCode' => '052034',
                'addressLocality' => 'București',
                'addressCountry' => 'RO',
            ],
            'legalAddress' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'Str. Humulești 131-135',
                'postalCode' => '052262',
                'addressLocality' => 'București',
                'addressCountry' => 'RO',
            ],
            'contactPoint' => [[
                '@type' => 'ContactPoint',
                'contactType' => 'customer service',
                'telephone' => '+40771532949',
                'email' => 'contact@cab-it.ro',
                'availableLanguage' => ['ro', 'en'],
            ]],
            'founder' => ['@id' => 'https://cab-it.ro/despre-noi/#florin-popescu-daniel'],
            'employee' => ['@id' => 'https://cab-it.ro/despre-noi/#alexie-popescu'],
            'knowsAbout' => ['Creare website', 'Web design', 'SEO', 'Promovare online', 'Google Ads', 'Social media', 'Automatizări digitale'],
            'sameAs' => ['https://www.facebook.com/profile.php?id=61592087996523', 'https://www.instagram.com/cabitexpert/', 'https://www.linkedin.com/company/cab-it-expert/', 'https://www.youtube.com/@cabitexpert', 'https://www.tiktok.com/@cab.it.expert', 'https://x.com/cabitexpert'],
            'areaServed' => [['@type' => 'City', 'name' => 'București'], ['@type' => 'Country', 'name' => 'România']],
        ],
        [
            '@type' => 'Person',
            '@id' => 'https://cab-it.ro/despre-noi/#florin-popescu-daniel',
            'name' => 'Florin Popescu Daniel',
            'description' => 'Fondator legal al CAB IT EXPERT SRL',
        ],
        [
            '@type' => 'Person',
            '@id' => 'https://cab-it.ro/despre-noi/#alexie-popescu',
            'name' => 'Alexie Popescu',
            'url' => 'https://cab-it.ro/despre-noi/#alexie-popescu',
            'jobTitle' => 'Fondator al proiectului CAB-IT Expert și coordonator editorial',
            'worksFor' => ['@id' => 'https://cab-it.ro/#organization'],
            'knowsAbout' => ['Creare website', 'SEO', 'Promovare online', 'Google Ads', 'Analytics', 'Automatizări digitale'],
        ],
        [
            '@type' => 'BreadcrumbList',
            '@id' => 'https://cab-it.ro/despre-noi/#breadcrumb',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Acasă', 'item' => 'https://cab-it.ro/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Despre noi', 'item' => 'https://cab-it.ro/despre-noi/'],
            ],
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
writePage('despre-noi', shell('Despre CAB-IT Expert | Agenție Digitală București', 'CAB-IT Expert este o agenție digitală din București pentru creare website, SEO, Google Ads și automatizări, cu proces transparent și rezultate măsurabile.', 'despre-noi/', 'cabit-page-about', $aboutMain, $aboutSchema));

$contactForm = <<<'HTML'
<form class="conversation-form reveal" action="../whatsapp-contact.php" method="post" data-conversation-form aria-label="Solicitare servicii prin WhatsApp">
  <div class="cabit-contact-form-head"><span>Solicitare rapidă</span><strong>Începem cu obiectivul tău</strong><small>Completezi în aproximativ două minute.</small></div>
  <fieldset><legend>1. Selectează obiectivul</legend><div class="choice-grid"><label><input type="radio" name="objective" value="website" required><span><span class="cabit-feature-icon is-web"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg></span><b>Am nevoie de un website</b></span></label><label><input type="radio" name="objective" value="seo"><span><span class="cabit-feature-icon is-seo"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg></span><b>Vreau să apar mai bine în Google</b></span></label><label><input type="radio" name="objective" value="reclame"><span><span class="cabit-feature-icon is-ads"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 13V9l12-5v14L4 13Z"/><path d="m7 14 1.5 6h3L10 15M19 8v6"/></svg></span><b>Vreau reclame</b></span></label><label><input type="radio" name="objective" value="automatizare"><span><span class="cabit-feature-icon is-ai"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="6" width="14" height="12" rx="3"/><path d="M9 2v4m6-4v4M2 10h3m14 0h3M9 12h.01M15 12h.01M9 15h6"/></svg></span><b>Vreau o automatizare AI</b></span></label><label><input type="radio" name="objective" value="nesigur"><span><span class="cabit-feature-icon is-audit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h16M6 17l4-5 4 3 6-9"/><path d="M17 6h3v3"/></svg></span><b>Nu știu încă</b></span></label></div></fieldset>
  <div class="conversation-fields"><label>Nume și prenume<input type="text" name="name" autocomplete="name" placeholder="Cum te numești?" required></label><label>Email<input type="email" name="email" autocomplete="email" placeholder="nume@companie.ro" required></label><label>Telefon<input type="tel" name="phone" autocomplete="tel" placeholder="+40 7xx xxx xxx"></label><label>Companie <small>(opțional)</small><input type="text" name="company" autocomplete="organization" placeholder="Numele companiei"></label><label class="full">Pe scurt, ce vrei să obții?<textarea name="message" rows="5" placeholder="Obiectiv, problemă sau idee..." required></textarea></label></div>
  <button class="button button-primary" type="submit">Trimite pe WhatsApp <span>→</span></button><p class="form-note">Se deschide conversația WhatsApp cu mesajul pregătit; îl poți verifica înainte de trimitere.</p>
</form>
HTML;
$contactMain = breadcrumbNav('Contact') . "\n" . <<<'HTML'
<section class="cabit-page-header cabit-contact-hero">
  <div class="container">
    <div class="cabit-contact-intro">
      <span class="cabit-eyebrow">Contact CAB-IT Expert</span>
      <h1>Spune-ne unde vrei să ajungi.</h1>
      <p>Descrie-ne pe scurt obiectivul. Revenim cu pași clari, o recomandare potrivită și fără jargon inutil.</p>
      <div class="cabit-contact-promises" aria-label="Cum începem colaborarea"><span>Discuție online</span><span>Recomandare clară</span><span>Plan adaptat</span></div>
      <div class="cabit-contact-cards">
        <a href="tel:+40771532949"><i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 4 4.8 6.2c-.8.8-.5 3.2 1.7 6.6 2.2 3.3 5.5 6.2 8.5 7.1 1.4.4 2.5.2 3.1-.5l1.9-2.1-4.3-3.2-1.8 1.8c-1.6-.7-4.4-3.2-5.3-4.8l1.7-2L7 4Z"/></svg></i><span><b>Telefon</b><strong>+40 771 532 949</strong></span></a>
        <a href="mailto:contact@cab-it.ro"><i aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7 8 6 8-6"/></svg></i><span><b>Email</b><strong>contact@cab-it.ro</strong></span></a>
        <a href="#locatie"><i aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="13" height="14" rx="3"/><path d="m16 10 5-3v10l-5-3z"/></svg></i><span><b>Întâlniri</b><strong>Online, cu programare</strong></span></a>
      </div>
    </div>
HTML
. $contactForm . <<<'HTML'
  </div>
</section>
<section class="cabit-content-section cabit-contact-details" id="locatie">
  <div class="container cabit-location-layout">
    <div class="cabit-contact-location-copy">
      <span class="cabit-eyebrow">Contact și locații</span>
      <h2>Ne întâlnim online. Rămânem aproape.</h2>
      <p>Lucrăm cu afaceri din București, Ilfov și din întreaga Românie. Întâlnirile au loc online, pe platforma stabilită împreună.</p>
      <div class="cabit-address-grid">
        <article class="cabit-address-card"><i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 21h16M6 21V7l6-4 6 4v14M9 10h1m4 0h1m-6 4h1m4 0h1m-5 7v-4h4v4"/></svg></i><div><strong>Sediu social:</strong><address>Str. Humulești 131–135, cod poștal 052262, București, România.</address></div></article>
        <article class="cabit-address-card"><i aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 21s7-5.4 7-12a7 7 0 1 0-14 0c0 6.6 7 12 7 12Z"/><circle cx="12" cy="9" r="2.2"/></svg></i><div><strong>Adresa:</strong><address>Intrarea Humulești 6A, 052034 București, România.</address></div></article>
      </div>
      <a class="button button-ghost" href="https://wa.me/40771532949?text=Bun%C4%83%2C%20doresc%20s%C4%83%20programez%20o%20%C3%AEnt%C3%A2lnire%20online." target="_blank" rel="noopener">Programează pe WhatsApp <span aria-hidden="true">→</span></a>
    </div>
    <div class="cabit-online-card" aria-label="Întâlnirile CAB-IT Expert au loc online"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="13" height="14" rx="3"/><path d="m16 10 5-3v10l-5-3z"/><path d="M7 9h5M7 13h3"/></svg><span>Punct de întâlnire</span><strong>Online</strong><p>Google Meet, Microsoft Teams sau platforma stabilită împreună.</p><div class="cabit-online-platforms" aria-hidden="true"><i>Meet</i><i>Teams</i><i>WhatsApp</i></div></div>
  </div>
</section>
HTML;
$contactDescription = 'Contactează CAB-IT Expert pentru website, SEO și promovare online. Întâlnirile au loc online, cu programare.';
writePage('contact', shell('Contact Agenție Marketing București | CAB-IT Expert', $contactDescription, 'contact/', 'cabit-page-contact', $contactMain, hubSchema('ContactPage', 'contact', 'Contact CAB-IT Expert', $contactDescription)));

$pricingMain = breadcrumbNav('Prețuri') . "\n" . <<<'HTML'
  <div class="pricing-layout">
    <section class="pricing-hero" aria-labelledby="pricing-page-title">
      <div>
        <h1 id="pricing-page-title">Prețuri pentru website, magazin online și promovare</h1>
        <p>Compară ce include fiecare pachet. Stabilim oferta finală în funcție de pagini, produse și funcționalități.</p>
        <a class="pricing-button pricing-button--primary" href="/contact/">Cere o ofertă personalizată <svg viewBox="0 0 16 16" aria-hidden="true"><path d="m6 4 4 4-4 4"/></svg></a>
      </div>
      <nav class="pricing-jump" aria-label="Alege un pachet">
        <a href="#website"><span>Site de prezentare</span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m6 4 4 4-4 4"/></svg></a>
        <a href="#magazin-online"><span>Magazin online</span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m6 4 4 4-4 4"/></svg></a>
        <a href="#promovare"><span>Campanii publicitare</span><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m6 4 4 4-4 4"/></svg></a>
      </nav>
    </section>

    <section id="pachete" aria-labelledby="pricing-plans-title">
      <div class="pricing-plans-heading"><h2 id="pricing-plans-title">Pachete și tarife de pornire</h2><p>Toate tarifele sunt afișate fără TVA.</p></div>
      <div class="pricing-plans">
        <article class="pricing-plan" id="website">
          <header><span class="pricing-plan-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8m-4-4v4"/></svg></span><h3>Site de prezentare</h3></header>
          <p class="pricing-amount"><small>de la</small> <strong>999 lei</strong></p>
          <p class="pricing-plan-note">Structură standard</p>
          <ul class="pricing-features" role="list"><li>Până la 5 pagini</li><li>Design pentru mobil și desktop</li><li>Structură SEO de bază</li><li>Formular de contact și administrare</li><li>Lansare posibilă în 24 de ore*</li></ul>
          <div class="pricing-plan-actions"><a class="pricing-button" href="/contact/?serviciu=website">Cere ofertă website <svg viewBox="0 0 16 16" aria-hidden="true"><path d="m6 4 4 4-4 4"/></svg></a><a class="pricing-text-link" href="/servicii/creare-site-web/">Detalii despre serviciu</a></div>
        </article>
        <article class="pricing-plan pricing-plan--shop" id="magazin-online">
          <header><span class="pricing-plan-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 8h16l1 13H3L4 8Zm4 2V7a4 4 0 0 1 8 0v3"/></svg></span><h3>Magazin online</h3></header>
          <p class="pricing-amount"><small>de la</small> <strong>1.799 lei</strong></p>
          <p class="pricing-plan-note">Structură standard</p>
          <ul class="pricing-features" role="list"><li>Până la 100 de produse</li><li>Catalog, coș și checkout responsive</li><li>Plată și livrare convenite în ofertă</li><li>Administrare, bază SEO și analytics</li><li>Termen orientativ de 3–7 zile*</li></ul>
          <div class="pricing-plan-actions"><a class="pricing-button pricing-button--primary" href="/contact/?serviciu=magazin-online">Cere ofertă magazin <svg viewBox="0 0 16 16" aria-hidden="true"><path d="m6 4 4 4-4 4"/></svg></a><a class="pricing-text-link" href="/servicii/creare-magazin-online/">Detalii despre serviciu</a></div>
        </article>
        <article class="pricing-plan pricing-plan--ads" id="promovare">
          <header><span class="pricing-plan-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 13V9l12-5v14L4 13Zm3 1 1.5 6h3L10 15m9-7c1 .5 2 1.7 2 3s-1 2.5-2 3"/></svg></span><h3>Google, Meta și TikTok Ads</h3></header>
          <p class="pricing-amount"><small>de la</small> <strong>649 lei</strong> <small>/ lună</small></p>
          <p class="pricing-plan-note">Buget media separat</p>
          <ul class="pricing-features" role="list"><li>Strategie și configurare</li><li>Tracking și obiective</li><li>Optimizare continuă</li><li>Rapoarte clare</li><li>Recomandări pentru landing page</li></ul>
          <div class="pricing-plan-actions"><a class="pricing-button" href="/contact/?serviciu=promovare">Cere ofertă promovare <svg viewBox="0 0 16 16" aria-hidden="true"><path d="m6 4 4 4-4 4"/></svg></a><a class="pricing-text-link" href="/servicii/reclame-platite/">Detalii despre serviciu</a></div>
        </article>
      </div>
      <p class="pricing-terms">* Termenele sunt orientative pentru proiecte standard, cu materialele și accesurile pregătite. Durata se confirmă după evaluare. Bugetele media și serviciile terțe se calculează separat.</p>
    </section>

    <section class="pricing-estimate" aria-labelledby="pricing-estimate-title">
      <div><h2 id="pricing-estimate-title">Ce stabilim în ofertă</h2><p>Clarificăm ce livrăm, ce materiale sunt necesare, cât durează și ce primești la predare.</p><p>Pentru un <a href="/servicii/creare-site-web/#oferta">website personalizat</a> sau un <a href="/servicii/creare-magazin-online/#oferta">magazin cu integrări</a>, estimăm costul pornind de la fluxul de lucru și datele necesare.</p></div>
      <ul class="pricing-features" role="list"><li>Domeniu, hosting, licențe și costuri recurente</li><li>Cine pregătește textele, imaginile și datele produselor</li><li>Importuri, migrare, ERP, facturare și integrări</li><li>Modificări incluse și condiții de acceptare</li><li>Instruire, mentenanță și suport după lansare</li></ul>
    </section>

    <section class="pricing-contact" aria-labelledby="pricing-contact-title">
      <div><h2 id="pricing-contact-title">Discutăm despre proiectul tău?</h2><p>Spune-ne ce vrei să lansezi și ce funcționalități sunt importante. Îți propunem o estimare pentru proiect.</p></div>
      <div class="pricing-contact-actions"><a class="pricing-button pricing-button--primary" href="/contact/">Cere o ofertă <svg viewBox="0 0 16 16" aria-hidden="true"><path d="m6 4 4 4-4 4"/></svg></a><a class="pricing-text-link" href="tel:+40771532949">Sună la +40 771 532 949</a></div>
    </section>
  </div>
HTML;
$pricingDescription = 'Preț creare site web de la 999 lei și magazin online de la 1.799 lei, fără TVA. Compară paginile, produsele, livrabilele și costurile separate.';
$pricingPage = shell('Preț creare site web și magazin online | CAB-IT', $pricingDescription, 'preturi/', 'cabit-page-pricing', $pricingMain, hubSchema('CollectionPage', 'preturi', 'Prețuri CAB-IT Expert', $pricingDescription));
$pricingStylesheet = '  <link rel="stylesheet" href="../assets/css/cabit-pricing.css?v=20261129-2">';
writePage('preturi', str_replace('</head>', $pricingStylesheet . "\n</head>", $pricingPage));

$portfolioFilters = marker(PUBLIC_ROOT . '/portofoliu/index.html', '<!-- CMS_PORTFOLIO_FILTERS_START -->', '<!-- CMS_PORTFOLIO_FILTERS_END -->', '<button class="active" data-filter="*"><span>Toate</span></button>');
$portfolioCards = marker(PUBLIC_ROOT . '/portofoliu/index.html', '<!-- CMS_PORTFOLIO_CARDS_START -->', '<!-- CMS_PORTFOLIO_CARDS_END -->');
$portfolioMain = breadcrumbNav('Portofoliu') . '
<section class="cabit-page-header cabit-split-hero"><div class="container"><div><span class="cabit-eyebrow">Proiecte CAB-IT</span><h1>Probleme reale. Soluții construite clar.</h1><p>Website-uri, magazine online, SEO și campanii digitale construite pentru obiective concrete. Publicăm rezultate cantitative numai când sunt validate.</p><div class="cabit-service-hero-actions"><a class="cabit-service-primary" href="/contact/">Vreau un proiect similar</a><a class="cabit-service-secondary" href="/servicii/">Vezi serviciile</a></div></div><div class="cabit-project-stack"><img src="../assets/img/case-studies/maison-bebe.png" alt="Proiect Maison Bébé" width="800" height="520"><span>200+ proiecte finalizate</span></div></div></section>
<section class="cabit-content-section"><div class="container"><div class="cabit-section-heading"><span class="cabit-eyebrow">Portofoliu</span><h2>Studii de caz și proiecte recente</h2><p>Filtrează proiectele după tipul de intervenție.</p></div><div class="cabit-portfolio-filters" data-portfolio-filters><!-- CMS_PORTFOLIO_FILTERS_START -->' . $portfolioFilters . '<!-- CMS_PORTFOLIO_FILTERS_END --></div><div class="cabit-portfolio-grid" data-portfolio-grid><!-- CMS_PORTFOLIO_CARDS_START -->' . $portfolioCards . '<!-- CMS_PORTFOLIO_CARDS_END --></div></div></section>
<section class="cabit-inner-cta section-shell"><span>Următorul proiect poate fi al tău</span><h2>Spune-ne obiectivul și îți propunem soluția.</h2><a class="button button-primary" href="/contact/">Hai să discutăm →</a></section>';
$portfolioDescription = 'Descoperă proiecte CAB-IT Expert: website-uri, magazine online, SEO și promovare online pentru afaceri din București și România.';
writePage('portofoliu', shell('Portofoliu Website, SEO și Promovare | CAB-IT Expert', $portfolioDescription, 'portofoliu/', 'cabit-page-portfolio', $portfolioMain, hubSchema('CollectionPage', 'portofoliu', 'Portofoliu CAB-IT Expert', $portfolioDescription)));

$blogSchema = marker(PUBLIC_ROOT . '/blog/index.html', '<!-- CMS_BLOG_SCHEMA_START -->', '<!-- CMS_BLOG_SCHEMA_END -->');
$blogCards = marker(PUBLIC_ROOT . '/blog/index.html', '<!-- CMS_BLOG_CARDS_START -->', '<!-- CMS_BLOG_CARDS_END -->');
$blogMain = breadcrumbNav('Blog') . '
<section class="cabit-page-header cabit-split-hero"><div class="container"><div><span class="cabit-eyebrow">Resurse CAB-IT</span><h1>Marketing digital explicat pentru decizii mai bune.</h1><p>Ghiduri clare despre SEO, promovare online, website-uri și măsurarea rezultatelor. Fără jargon inutil, cu exemple și pași aplicabili.</p><div class="cabit-topic-pills"><a href="/servicii/seo/">SEO</a><a href="/servicii/reclame-platite/">Google Ads</a><a href="/servicii/creare-site-web/">Website</a><a href="/glosar-seo/">Glosar</a></div></div><div class="cabit-editorial-visual"><span class="cabit-editorial-kicker">Biblioteca CAB-IT</span><strong>Răspunsuri potrivite.<br>Pentru întrebările tale.</strong><i class="cabit-editorial-search" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg></i><div class="cabit-editorial-topics" aria-hidden="true"><b>SEO</b><b>Website</b><b>Ads</b></div></div></div></section>
<section class="cabit-content-section"><div class="container" data-blog-explorer data-index-url="../blog-search-index.json?v=' . BLOG_EXPLORER_VERSION . '"><div class="cabit-section-heading"><span class="cabit-eyebrow">Biblioteca CAB-IT</span><h2>Găsește rapid articolul potrivit</h2><p>Scrie întrebarea, serviciul sau obiectivul. Sugestiile apar imediat, iar biblioteca de articole se filtrează numai după ce apeși săgeata sau Enter.</p></div><div class="cabit-blog-tools"><form class="cabit-blog-search" role="search" data-blog-search-form><label for="blog-smart-search">Caută în toate articolele</label><div class="cabit-blog-search__field"><span class="cabit-blog-search__indicator" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"></circle><path d="m16.5 16.5 4 4"></path></svg></span><input id="blog-smart-search" type="search" role="combobox" placeholder="Ex.: cât costă un site, SEO local, Google Ads…" autocomplete="off" aria-autocomplete="list" aria-haspopup="listbox" aria-controls="blog-search-suggestions" aria-expanded="false" data-blog-search><button class="cabit-blog-search__clear" type="button" aria-label="Șterge căutarea" data-blog-search-clear hidden>×</button><button class="cabit-blog-search__submit" type="submit" aria-label="Caută în articole"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13"></path><path d="m13 7 5 5-5 5"></path></svg></button></div><div class="cabit-blog-suggestions" id="blog-search-suggestions" role="listbox" data-blog-suggestions hidden></div></form><div class="cabit-blog-page-size"><label for="blog-page-size">Articole pe pagină</label><select id="blog-page-size" data-blog-page-size><option value="10" selected>10 articole</option><option value="20">20 articole</option><option value="50">50 articole</option><option value="100">100 articole</option><option value="all">Toate articolele</option></select></div></div><div class="cabit-blog-result-bar" role="status" aria-live="polite"><span data-blog-result-count><strong>10</strong> articole afișate</span><span data-blog-result-context>ordonate de la cele mai recente</span></div><div class="cabit-blog-grid" id="blog-results" data-blog-results><!-- CMS_BLOG_CARDS_START -->' . $blogCards . '<!-- CMS_BLOG_CARDS_END --></div><nav class="cabit-blog-pagination" aria-label="Paginarea articolelor" data-blog-pagination hidden></nav><noscript><p>Activează JavaScript pentru căutare, selector și paginare. Primele 10 articole sunt afișate mai sus, iar toate paginile sunt disponibile în <a href="../sitemap-articles.xml">sitemap-ul articolelor</a>.</p></noscript></div></section>
<section class="cabit-inner-cta section-shell cabit-blog-cta"><div class="cabit-blog-cta__copy"><span>Ai găsit răspunsul?</span><h2>Transformă ideea într-un plan clar.</h2><p>Discutăm obiectivul, alegem pașii potriviți și stabilim ce merită măsurat.</p><a class="button button-primary" href="/contact/">Hai să construim planul <b aria-hidden="true">→</b></a></div><div class="cabit-blog-cta__visual" aria-hidden="true"><i></i><i></i><i></i><strong>?</strong><b>✓</b></div></section>';
$blogSchemaTag = trim($blogSchema);
$blogDescription = 'Ghiduri practice despre SEO, Google Ads, social media, creare website și măsurarea rezultatelor pentru afaceri din București și România.';
$blogHtml = shell('Blog Marketing Digital, SEO și Website | CAB-IT Expert', $blogDescription, 'blog/', 'cabit-page-blog', '<!-- CMS_BLOG_SCHEMA_START -->' . $blogSchemaTag . '<!-- CMS_BLOG_SCHEMA_END -->' . $blogMain, hubSchema('CollectionPage', 'blog', 'Blog CAB-IT Expert', $blogDescription));
$blogHtml = str_replace(
    '<link rel="stylesheet" href="../assets/css/site.min.css?v=' . SITE_ASSET_VERSION . '"><link rel="stylesheet" href="../assets/css/cabit-next.min.css?v=' . THEME_CSS_VERSION . '">',
    '<link rel="stylesheet" href="../assets/css/blog-page.min.css?v=' . BLOG_EXPLORER_VERSION . '"><link rel="stylesheet" href="../assets/css/blog-explorer.min.css?v=' . BLOG_EXPLORER_VERSION . '">',
    $blogHtml
);
$blogHtml = str_replace('</body>', '<script defer src="../assets/js/blog-explorer.min.js?v=' . BLOG_EXPLORER_VERSION . '"></script></body>', $blogHtml);
$blogHtml = str_replace('</head>', '<link rel="alternate" type="application/rss+xml" title="Blog CAB-IT Expert" href="https://cab-it.ro/feed.xml"></head>', $blogHtml);
writePage('blog', $blogHtml);

$termsMain = breadcrumbNav('Termeni și condiții') . '
<section class="cabit-page-header"><div class="container"><span class="cabit-eyebrow">Informații legale</span><h1>Termeni și condiții</h1><p>Condițiile generale pentru utilizarea website-ului cab-it.ro și pentru transmiterea solicitărilor către CAB IT EXPERT SRL.</p></div></section>
<section class="cabit-content-section"><div class="container cabit-legal-layout"><nav><strong>Cuprins</strong><a href="#operator">Operator</a><a href="#utilizare">Utilizarea site-ului</a><a href="#formulare">Formulare și date</a><a href="#continut">Conținut și proprietate</a><a href="#raspundere">Limitarea răspunderii</a><a href="#contact-legal">Contact</a></nav><article class="cabit-content-card cabit-article-content"><h2 id="operator">1. Operatorul website-ului</h2><p>Website-ul cab-it.ro este operat de CAB IT EXPERT SRL. <strong>Sediu social:</strong> Str. Humulești 131-135, cod poștal 052262, București, România. <strong>Adresa:</strong> Intrarea Humulești 6A, 052034 București, România. Ne poți contacta la contact@cab-it.ro sau +40 771 532 949.</p><h2 id="utilizare">2. Utilizarea website-ului</h2><p>Informațiile sunt oferite pentru prezentarea serviciilor de dezvoltare web, SEO, promovare online și automatizare. Utilizatorii trebuie să folosească site-ul legal și să nu încerce afectarea funcționării sau securității lui.</p><h2 id="formulare">3. Formulare și date</h2><p>Datele transmise prin formulare sunt folosite pentru a răspunde solicitării, a pregăti auditul cerut sau a furniza resursele la care utilizatorul s-a abonat. Câmpurile opționale sunt marcate corespunzător.</p><h2 id="continut">4. Conținut și proprietate intelectuală</h2><p>Textele, elementele vizuale, identitatea și structura website-ului nu pot fi copiate sau redistribuite în scop comercial fără acord scris.</p><h2 id="raspundere">5. Limitarea răspunderii</h2><p>Rezultatele SEO, media sau comerciale depind de piață, concurență, buget, ofertă și implementare. Nu garantăm poziții fixe sau rezultate care depind de platforme terțe.</p><h2 id="contact-legal">6. Contact</h2><p>Pentru întrebări legate de acești termeni: <a href="mailto:contact@cab-it.ro">contact@cab-it.ro</a>.</p><p><small>Ultima actualizare: 19 august 2026.</small></p></article></div></section>';
$termsDescription = 'Termenii și condițiile pentru utilizarea website-ului CAB-IT Expert și transmiterea solicitărilor pentru servicii digitale.';
writePage('termeni-si-conditii', shell('Termeni și Condiții | CAB-IT Expert', $termsDescription, 'termeni-si-conditii/', 'cabit-page-legal', $termsMain, hubSchema('WebPage', 'termeni-si-conditii', 'Termeni și condiții CAB-IT Expert', $termsDescription)));

echo "Static pages rebuilt.\n";
