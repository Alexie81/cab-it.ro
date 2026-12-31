<?php
declare(strict_types=1);
require_once __DIR__.'/discovery-identity.php';
require_once __DIR__.'/pricing-runtime.php';

/** Buyer questions shared by HTML, page metadata and the public knowledge export. */
function cabit_buyer_examples(): array
{
    $website = cabit_public_prices()['website'];
    $price = trim(cms_price_text($website).' '.cms_price_tax($website));
    $webOffer = $website['mode'] === 'quote' ? 'Pentru site pregătim o ofertă personalizată.'
        : 'Tariful standard pentru site este '.$price.'. Verifică prețul actual în pagina de tarife.';
    return [
        'seo-local' => [
            'label'=>'București · Site și Google Maps',
            'question'=>'Cât costă un site cu SEO local în București?',
            'answer'=>'CAB-IT Expert realizează site-uri de prezentare și oferă SEO local în București. '.$webOffer.' Optimizarea Google Maps se cotează separat, în funcție de locații, aria deservită și starea profilului.',
            'rows'=>[
                'Ce plătești o dată'=>'Cere separat costul site-ului, corectarea profilului și configurarea măsurării apelurilor. Domeniul și profilul trebuie să rămână sub controlul firmei tale.',
                'Ce se repetă'=>'Pentru administrare periodică, cere operațiunile lunare și un raport care separă apelurile preluate, solicitările din zonă și programările confirmate.',
                'Exemplu din București'=>'Pe G-Shop, formularul de diagnostic cere marca, modelul și zona înaintea discuției pe WhatsApp. Poți verifica pașii direct în pagină, fără să trimiți mesajul.',
            ],
            'links'=>['/preturi/#website'=>'Prețul site-ului', '/portofoliu/gshop-reparatii-trotinete-bucuresti/'=>'Proiectul G-Shop', 'https://gshop-trotinete.ro/#contact'=>'Formularul atelierului'],
            'action'=>'Cere costurile separat', 'anchor'=>'oferta',
        ],
        'creare-site-web' => [
            'label'=>'Exemplu · Firmă de curățenie',
            'question'=>'Cum testezi o cerere de ofertă pe mobil?',
            'answer'=>'Cere de pe telefon o ofertă pentru curățenia unui apartament. Verifică dacă firma primește suprafața, zona și frecvența alese.',
            'sample_fields'=>[
                ['area', 'Suprafață', '60 m²'],
                ['pin', 'Zonă', 'Sectorul 5'],
                ['calendar', 'Frecvență', 'La 2 săptămâni'],
            ],
            'rows'=>[
                'Testează formularul'=>'Omite suprafața, apoi corectează eroarea. Zona și frecvența ar trebui să rămână selectate.',
                'Încearcă un link vechi'=>'După migrare, linkul pentru curățenie după renovare trebuie să deschidă același serviciu, cu formularul funcțional.',
                'Verifică accesul la predare'=>'Schimbă zona de lucru și revino la versiunea inițială. Cere acces la domeniu și găzduire, plus pașii de restaurare.',
            ],
            'links'=>['/servicii/creare-site-web/#migrare'=>'Planul de migrare','/servicii/seo-local/#exemplu-practic'=>'Site și Google Maps'],
            'action'=>'Discută cu noi despre site', 'anchor'=>'oferta',
        ],
        'creare-magazin-online' => [
            'label'=>'Exemplu · Import și retur',
            'question'=>'Câtă muncă presupune importul unui catalog?',
            'answer'=>'Cronometrează corectarea unui eșantion reprezentativ înainte să estimezi costul. Dacă 8 dintre 40 de variante au coduri lipsă, la 600 de variante similare poți avea circa 120 de corecturi.',
            'rows'=>[
                'Înainte de import'=>'La 3 minute pe corectură, 120 de variante înseamnă 6 ore. Verifică separat fiecare furnizor. Exemplul presupune aceeași rată de eroare în tot catalogul.',
                'La integrarea cu ERP'=>'Cere costurile inițiale ale conectării, taxa recurentă a furnizorului și ce se întâmplă cu produsele fără cod. Testează o variantă fără stoc.',
                'La primul retur parțial'=>'Într-o comandă de două produse, returnează unul singur. După recepție trebuie să reintre doar acel produs, iar suma restituită să corespundă poziției returnate.',
            ],
            'links'=>['/resurse/cereri-duplicate-crm/'=>'Testează un retur repetat','/servicii/integrari-digitale/'=>'Conectarea magazinului la ERP'],
            'action'=>'Cere evaluarea importului','anchor'=>'oferta',
        ],
        'seo' => [
            'label'=>'Exemplu de audit SEO · Servicii IT',
            'question'=>'Cum verifici dacă un audit SEO a dus la o corecție utilă?',
            'answer'=>'Cere o adresă afectată, dovada problemei și un test pe care îl poți repeta. De exemplu, o pagină de suport IT pentru firme poate trimite din greșeală către versiunea pentru persoane fizice prin adresa canonică.',
            'rows'=>[
                'Diagnostic'=>'Compară publicul, serviciul și contractul de suport. Dacă paginile răspund unor nevoi distincte, verifică adresa canonică declarată și pe cea selectată de Google în Search Console.',
                'Remediere'=>'Pentru pagina B2B distinctă, aliniază adresa canonică, legăturile interne și sitemapul. Arată clar aria de intervenție, orele acoperite și cum se solicită un contract.',
                'Verificare'=>'După recitire, verifică din nou ce adresă a ales Google. Compară cererile de contract cu solicitările punctuale pe două perioade egale. Notează separat citările din răspunsurile AI.',
            ],
            'links'=>['/servicii/seo/#tarife'=>'Tarife și implementare','/resurse/#buget-seo'=>'Compară costul pe trei luni','https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls'=>'Ghidul Google pentru URL-uri canonice'],
            'action'=>'Cere un audit SEO','anchor'=>'tarife',
        ],
        'integrari-digitale' => [
            'label'=>'Automatizare rapoarte · Excel',
            'question'=>'Cum centralizezi trei fișiere Excel fără să dublezi o încasare?',
            'answer'=>'Standardizează antetele și identifică tranzacția înainte să aduni sumele. În exemplul de mai jos, două sucursale și un export central raportează în total 700 lei. Încasările distincte sunt de 500 lei.',
            'rows'=>[
                'Sucursala A · 300 lei'=>'Coloana „Încasat” conține plățile P1 de 100 lei și P2 de 200 lei. Cheia provine din sistemul comun de plăți.',
                'Sucursala B · 200 lei'=>'În coloana „Valoare” apare P3 de 200 lei. P2 și P3 au aceeași sumă, dar sunt operațiuni diferite. Le păstrăm pe ambele.',
                'Export central · 200 lei'=>'Coloana „Total” repetă P2. După verificarea monedei și a referinței, P2 intră o singură dată în raport. Dacă valorile diferă, trimitem rândurile la verificare.',
            ],
            'links'=>['/resurse/reconciliere-excel/'=>'Testează încasările','/blog/automatizare-centralizare-fisiere-excel/'=>'Ghid de centralizare','/resurse/programari-cab-ai/'=>'Programări prin CAB AI'],
            'action'=>'Discută raportul tău','anchor'=>'tarife',
        ],
        'reclame-platite' => [
            'label'=>'Exemplu · Administrare Google Ads',
            'question'=>'Care campanie aduce cereri potrivite la un cost mai mic?',
            'answer'=>'Adună bugetul consumat și administrarea, apoi împarte suma la cererile acceptate de echipa de vânzări. În acest exemplu, campania cu mai puține formulare are un cost mai bun pe cerere eligibilă.',
            'rows'=>[
                'Campania A · 300 lei'=>'2.400 lei pentru publicitate și 600 lei pentru administrare. Din 30 de formulare, 10 se încadrează în zona de livrare. Costul este de 3.000 ÷ 10.',
                'Campania B · 200 lei'=>'La același cost total, 15 din 20 de solicitări se încadrează. Cu 5 cereri eligibile în plus, costul scade cu 100 lei pe cerere.',
                'Înainte să muți bugetul'=>'Verifică valoarea contractelor câștigate și timpul până la decizie în fiecare grup. Sumele sunt exemple de calcul, independente de tarifele agenției.',
            ],
            'links'=>['/servicii/reclame-platite/#cost-cerere'=>'Calculează pragul de rentabilitate','/servicii/analiza-digitala/'=>'Urmărirea cererilor în GA4'],
            'action'=>'Discută bugetul campaniei','anchor'=>'tarife',
        ],
        'optimizare-conversii' => [
            'label'=>'Exemplu · Formular pe telefon',
            'question'=>'Merită să scoți câmpul pentru buget din formular?',
            'answer'=>'Compară cererile acceptate la același număr de vizite. Un formular mai scurt poate atrage mai multe solicitări, dar echipa poate pierde timp cu proiecte pe care nu le poate prelua.',
            'rows'=>[
                'Cu buget · 1,2%'=>'La 1.000 de vizite pe telefon, 40 de cereri sunt confirmate și 12 sunt potrivite. Rata cererilor acceptate este 12 ÷ 1.000.',
                'Fără buget · 0,9%'=>'La alte 1.000 de vizite, ajung 60 de cereri și sunt acceptate 9. Formularul produce 20 de cereri în plus și 3 oportunități în minus.',
                'Ce testezi în continuare'=>'Încearcă un buget opțional cu intervale. Împarte vizitele comparabil și stabilește înainte ce diferență contează. Aceste date fictive nu stabilesc un câștigător statistic.',
            ],
            'links'=>['/servicii/optimizare-conversii/#rata-conversie'=>'Compară ratele','/resurse/#control-ga4'=>'Fișa pentru testarea formularului'],
            'action'=>'Cere evaluarea formularului','anchor'=>'tarife',
        ],
        'analiza-digitala' => [
            'label'=>'Implementare GA4 · Test de acceptare',
            'question'=>'Cum verifici dacă GA4 numără o cerere o singură dată?',
            'answer'=>'Cu măsurarea acceptată și modul de depanare activ, urmărește în DebugView evenimentul generate_lead și compară-l cu înregistrarea din sistemul firmei. Folosește date de test și nu trimite nume, telefon sau e-mail către Analytics.',
            'rows'=>[
                'Formular respins · 0'=>'Lasă un câmp necesar gol. Dacă apare o eroare și serverul nu acceptă cererea, evenimentul de succes trebuie să lipsească.',
                'Cerere acceptată · 1'=>'Trimite o cerere validă. Verifică o salvare în sistem și un singur eveniment după confirmarea serverului, chiar dacă notificarea prin e-mail întârzie.',
                'Reîncărcare · tot 1'=>'Reîncarcă pagina de mulțumire. Numărul cererilor și al evenimentelor de succes trebuie să rămână neschimbat. Apelurile se verifică separat.',
            ],
            'links'=>['/resurse/#control-ga4'=>'Descarcă scenariile de test','https://support.google.com/analytics/answer/7201382?hl=ro'=>'DebugView în Google Analytics'],
            'action'=>'Cere verificarea GA4','anchor'=>'tarife',
        ],
        'social-media' => [
            'label'=>'Exemplu · Rezervări din Instagram',
            'question'=>'Cum afli ce postare a adus clienți la masă?',
            'answer'=>'Folosește câte o legătură distinctă către rezervări pentru fiecare material. Urmărește rezervările confirmate și mesele onorate, cu aceeași perioadă de atribuire pentru ambele postări.',
            'rows'=>[
                'Clipul cu meniul'=>'Exemplu fictiv cu 80 de accesări, 8 rezervări și 5 mese onorate. Costul de producție de 300 lei înseamnă 60 lei pe masă onorată.',
                'Fotografia terasei'=>'La 40 de accesări, 6 rezervări și 4 mese onorate, producția de 120 lei înseamnă 30 lei pe masă onorată.',
                'Alegerea următorului material'=>'Compară și numărul de persoane la masă, marja și anulările. Marchează separat rezervările telefonice fără sursă confirmată.',
            ],
            'links'=>['/portofoliu/uncle-shu/'=>'Site-ul restaurantului Uncle Shu','/servicii/analiza-digitala/'=>'Măsurarea rezervărilor'],
            'action'=>'Cere un plan editorial','anchor'=>'tarife',
        ],
        'preturi' => [
            'label'=>'Web design · Exemplu de buget anual',
            'question'=>'Ce ofertă de site costă mai puțin în primul an?',
            'answer'=>'Compară aceeași structură de cinci pagini, cu texte, găzduire, domeniu și suport. În acest exemplu fictiv, oferta de 1.200 lei la lansare ajunge cu 240 lei mai scumpă decât cea de 1.700 lei. Sumele sunt fără TVA.',
            'rows'=>[
                'Oferta A · 2.400 lei'=>'1.200 lei pentru realizare, 400 lei pentru texte, 200 lei pentru domeniu și găzduire, plus 12 luni de suport la 50 lei pe lună.',
                'Oferta B · 2.160 lei'=>'1.700 lei cu texte și suport incluse în primul an, plus 460 lei pentru domeniu și găzduire. Cere în scris ce modificări sunt incluse.',
                'De la reînnoire'=>'Dacă suportul B devine 80 lei pe lună și restul costurilor recurente rămân egale, anul doi costă 1.420 lei la B și 800 lei la A. Pe doi ani, A economisește 380 lei.',
            ],
            'links'=>['/resurse/#oferta-website'=>'Fișa de comparație','/servicii/creare-site-web/#exemplu-practic'=>'Cum verifici predarea','/servicii/seo-local/#exemplu-practic'=>'Buget separat pentru Maps'],
            'action'=>'Cere costurile pe etape','anchor'=>'website',
        ],
    ];
}

function cabit_buyer_example_html(array $item, string $key): string
{
    $pairs = $links = '';
    foreach ($item['rows'] as $label=>$body) {
        $pairs .= '<div><dt>'.$label.'</dt><dd>'.$body.'</dd></div>';
    }
    foreach ($item['links'] as $url=>$text) {
        $links .= '<a href="'.htmlspecialchars($url, ENT_QUOTES, 'UTF-8').'">'.$text.'</a>';
    }
    $sample = '';
    if (!empty($item['sample_fields'])) {
        $sample = '<ul class="web-request" aria-label="Exemplu de cerere primită">';
        foreach ($item['sample_fields'] as [$icon, $label, $value]) {
            $sample .= '<li><svg class="web-glyph" width="21" height="21" aria-hidden="true"><use href="#wi-'.htmlspecialchars($icon).'"/></svg>'
                .'<span>'.htmlspecialchars($label).'</span><strong>'.htmlspecialchars($value).'</strong></li>';
        }
        $sample .= '</ul>';
    }
    return '<section class="cab-example" id="exemplu-practic" aria-labelledby="titlu-exemplu">'
        .'<div><span>'.$item['label'].'</span><h2 id="titlu-exemplu">'.$item['question'].'</h2><p>'.$item['answer'].'</p>'.$sample
        .'<a class="example-quote" href="'.cabit_quote_url($key).'">'.$item['action'].' <span aria-hidden="true">→</span></a></div>'
        .'<div><dl>'.$pairs.'</dl><div class="example-links">'.$links.'</div></div></section>';
}

/** The quote key comes from the same route table as the primary service button. */
function cabit_buyer_page(string $html, string $path, string $key): string
{
    $item = cabit_buyer_examples()[basename($path)] ?? null;
    if (!$item || str_contains($html, 'id="exemplu-practic"') ||
        !preg_match('~<main\b[^>]*>.*?<h1\b.*?</h1>.*?</section>~is', $html, $hero, PREG_OFFSET_CAPTURE)) return $html;
    $afterHero = $hero[0][1] + strlen($hero[0][0]);
    $target = $path === '/preturi/' ? 'pricing-estimate' : '(?:seo-faq|cabit-service-faq-section)';
    $at = preg_match('~<section\b[^>]*(?:id="intrebari"|class="[^"]*\b'.$target.'\b[^"]*")~i', $html, $m, PREG_OFFSET_CAPTURE, $afterHero)
        ? $m[0][1] : strpos($html,'</main>', $afterHero);
    if ($at === false) return $html;
    $html = substr_replace($html,cabit_buyer_example_html($item,$key),$at,0);
    $links = '<a href="#exemplu-practic">Vezi exemplul practic</a>';
    if (str_contains($html, 'id="'.$item['anchor'].'"') && !str_contains($hero[0][0], 'href="#'.$item['anchor'].'"')) {
        $links .= '<a href="#'.$item['anchor'].'">Costuri și ofertă</a>';
    }
    if (!str_contains($html, 'class="web-jump"')) {
        $html = substr_replace($html,'<nav class="cab-example-jump" aria-label="Repere în pagină">'.$links.'</nav>',$afterHero,0);
    }
    $html = str_replace('</head>', '<link rel="stylesheet" href="/assets/css/service-examples.css?v=20261231-2"></head>', $html);
    if ($path === '/servicii/seo-local/') {
        $description = 'Servicii SEO local în București și în țară. Optimizăm profilul Google Maps și site-ul. Vezi exemplul unui atelier și cere o ofertă pentru zona ta.';
        $html = preg_replace_callback('~(<meta (?:name="description"|property="og:description"|name="twitter:description") content=")[^"]*"~i',
            static fn($m)=>$m[1].$description.'"', $html) ?? $html;
    }
    return cabit_business_identity($html, $path, $item);
}
