<?php
declare(strict_types=1);
require_once __DIR__.'/service-evidence.php';

/** Specific buying questions for each service. URLs are independent of article order. */
function cabit_decision_guides(string $html, string $path): string
{
    $pricing = ['website-pentru-servicii-cu-preturi-afisate-website-servicii-preturi-afisate', 'Când merită să afișezi prețurile pe site?'];
    $local = ['seo-google-maps-cum-optimizezi-profilul-local-pas-cu-pas', 'Cum îți optimizezi profilul din Google Maps?'];
    $catalog = ['pregatire-fise-produse-decembrie-catalog-ianuarie', 'Cum pregătești fișele de produs pentru noul catalog?'];
    $scoring = ['lead-scoring-in-crm', 'Cum prioritizezi cererile de ofertă în CRM?'];
    $cases = ['studii-de-caz-pe-website-studii-de-caz-website', 'Cum prezinți un proiect care ajută clientul să aleagă?'];
    $ads = ['administrare-google-ads-pret-ce-include', 'Cât costă administrarea Google Ads?'];
    $stock = ['cos-produse-stoc-si-la-comanda-termene', 'Cum livrezi produse în stoc și la comandă din același coș?'];

    $projects = [
        '/portofoliu/uncle-shu/' => $pricing,
        '/portofoliu/alin-bughius/' => ['calendar-programari-sala-personal-resurse', 'Cum sincronizezi programările cu disponibilitatea echipei?'],
        '/portofoliu/maison-bebe/' => $catalog,
        '/portofoliu/spalatoria-ozana/' => $local,
        '/portofoliu/gshop-app-crm-service/' => $scoring,
        '/portofoliu/gshop-reparatii-trotinete-bucuresti/' => $local,
        '/portofoliu/g-trots-platforma-service-magazin-automatizari/' => $stock,
    ];
    if (isset($projects[$path])) {
        [$slug, $title] = $projects[$path];
        return str_replace(
            '<a href="/blog/creare-site-web-pentru-firme/"><span>Ghid</span><strong>Ce trebuie să conțină site-ul unei firme</strong></a>',
            '<a href="/blog/'.$slug.'/"><span>Ghid</span><strong>'.$title.'</strong></a>',
            $html
        );
    }

    $services = [
        '/servicii/creare-site-web/' => ['Înainte de lansarea site-ului',
            ['realizare-site-web-profesional-realizare-site-web-profesional', 'Ce verifici înainte să accepți un site nou?'],
            ['refacere-site-redesign-pret-seo-migrare', 'Cum planifici bugetul și migrarea unui site existent?']],
        '/servicii/creare-magazin-online/' => ['De la catalog la livrare', $catalog, $stock],
        '/servicii/seo/' => ['Cum compari ofertele SEO',
            ['cat-costa-seo-in-romania-in-2026', 'Cât costă un abonament SEO pe trei luni?'],
            ['audit-seo-profesional-pret-ce-include', 'Ce ar trebui să primești într-un audit SEO?']],
        '/servicii/seo-local/' => ['Cum evaluezi vizibilitatea locală', $local,
            ['agentie-seo-bucuresti-servicii-oferta', 'Cum compari două oferte de SEO în București?']],
        '/servicii/reclame-platite/' => ['Cum alegi bugetul de promovare', $ads,
            ['google-ads-pentru-firme-mici-structura-cu-buget-limitat', 'Cu ce începi dacă ai un buget mic pentru reclame?']],
        '/servicii/social-media/' => ['De la conținut la promovare', $cases,
            ['buget-promovare-dupa-creare-website-primele-90-zile', 'Cum împarți bugetul pentru primele 90 de zile?']],
        '/servicii/integrari-digitale/' => ['Ce poți automatiza în echipă', $scoring,
            ['automatizare-verificare-factura-comanda-receptie', 'Cum compari automat factura cu recepția și comanda?']],
        '/servicii/optimizare-conversii/' => ['Cum identifici obstacolele din pagină',
            ['heatmap-pe-website-ce-poti-afla-si-ce-concluzii-sunt-periculos-de-tras', 'Cum interpretezi harta clicurilor pe site?'], $pricing],
        '/servicii/analiza-digitala/' => ['Cum interpretezi traficul din Google',
            ['ce-este-google-search-console-si-ce-informatii-iti-ofera-despre-site-pe-care-ga4-nu-le-poate-arata', 'Ce afli din Search Console și ce verifici în GA4?'],
            ['ctr-in-search-console-cand-este-mic-din-cauza-snippetului-si-cand-este-mic-din-cauza-intentiei', 'Cum afli de ce scade rata de clic?']],
    ];
    if (!isset($services[$path]) || str_contains($html, 'id="ghiduri-serviciu"')) return $html;
    if (!preg_match('~<section class="(?:cro-wrap cro-final|web-final-call studio-final|seo-final seo-wrap(?: out-final)?)"~', $html, $m, PREG_OFFSET_CAPTURE)) return $html;

    [$heading, $first, $second] = $services[$path];
    $links = '';
    $guides = [$first, $second];
    if ($path === '/servicii/creare-site-web/') {
        foreach (cabit_decision_reading()['creare-site-web'] as $slug => $label) {
            $guides[] = [$slug, $label];
        }
    }
    foreach ($guides as [$slug, $title]) {
        if (str_contains($html, 'href="/blog/'.$slug.'/"')) continue;
        $links .= '<a href="/blog/'.$slug.'/">'.$title.'<span aria-hidden="true">→</span></a>';
    }
    if ($links === '') return $html;
    $guides = '<nav class="cabit-decision-guides" aria-labelledby="ghiduri-serviciu"><h2 id="ghiduri-serviciu">'.$heading.'</h2><div>'.$links.'</div></nav>';
    $html = substr_replace($html, $guides, $m[0][1], 0);
    return str_replace('</head>', '<link rel="stylesheet" href="/assets/css/decision-guides.css?v=20261221"></head>', $html);
}
