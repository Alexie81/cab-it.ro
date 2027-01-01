<?php
declare(strict_types=1);

/** Public service summaries, used by the page, its structured data and the discovery export. */
function cabit_service_search(string $path): ?array
{
    $pages = [
        '/servicii/' => [
            'title' => 'Servicii web, SEO și automatizări pentru firme | CAB-IT',
            'description' => 'Compară servicii de creare site, magazine online, SEO, Google Ads și automatizări pentru firme. Vezi tarifele, proiectele CAB-IT și cum alegi de unde să începi.',
            'question' => 'Ce serviciu merită ales mai întâi?',
            'answer' => 'CAB-IT Expert creează site-uri și magazine online, optimizează vizibilitatea în Google și automatizează procese pentru firme din România. Dacă te caută puțini clienți, începe cu vizibilitatea. Dacă ai trafic și puține solicitări, verifică formularul și măsurarea înainte să crești bugetul.',
            'check' => 'Pornește de la problema pe care vrei s-o rezolvi. Spune-ne ce vinzi și unde pierzi timp sau cereri, ca să putem delimita lucrarea și costul.',
            'proof' => ['/portofoliu/', 'Vezi proiectele realizate'],
            'next' => ['/preturi/', 'Compară tarifele și condițiile'],
            'quote' => null,
        ],
        '/servicii/creare-site-web/' => [
            'title' => 'Creare site web pentru firme – preț și migrare | CAB-IT',
            'description' => 'Vezi prețul pentru un site de prezentare, exemplele de design pe mobil și ce primești la predare. CAB-IT poate reface și migra site-ul existent.',
            'question' => 'Ce include un site de prezentare pentru o firmă?',
            'answer' => 'CAB-IT Expert realizează site-uri de prezentare cu până la 5 pagini în pachetul de bază, design adaptat la telefon și un formular de contact. Oferta separă funcțiile la comandă, precum programările sau conturile clienților. Dacă refaci un site, stabilim dinainte ce pagini, adrese și formulare trebuie păstrate.',
            'check' => 'La ofertare, trimite lista serviciilor sau URL-ul site-ului actual. La predare, deschide pe telefon o pagină de serviciu, trimite o cerere de probă și verifică cine o primește.',
            'proof' => ['/portofoliu/arra-events-by-monica-trif/', 'Vezi site-ul ARRA Events'],
            'next' => ['#migrare', 'Vezi ce păstrăm la migrare'],
            'quote' => 'website',
        ],
        '/servicii/creare-magazin-online/' => [
            'title' => 'Creare magazin online – preț, plăți și livrare | CAB-IT',
            'description' => 'Compară pachetele de creare magazin online după numărul de produse. Vezi exemple reale, ce intră în catalog și cum verificăm plata, livrarea și comanda.',
            'question' => 'De ce depinde prețul unui magazin online?',
            'answer' => 'CAB-IT Expert estimează crearea magazinului online după numărul de produse, pregătirea catalogului și integrările necesare. Baza proiectului acoperă catalogul, coșul și finalizarea comenzii. Dacă ai produse cu variante, stoc sincronizat sau date de mutat de pe altă platformă, le trecem separat în ofertă.',
            'check' => 'Trimite un exemplu de produs simplu și unul cu variante, metodele de plată și curierul dorit. La testare, verifică o comandă de pe mobil și ce se întâmplă cu stocul la anulare.',
            'proof' => ['/portofoliu/ify-ro/', 'Vezi magazinul IFY.ro'],
            'next' => ['#oferta', 'Compară pachetele pentru magazin'],
            'quote' => 'magazin-online',
        ],
        '/servicii/seo/' => [
            'title' => 'Servicii SEO pentru firme – audit și tarife | CAB-IT',
            'description' => 'Compară auditul SEO, intervenția punctuală și abonamentul lunar. CAB-IT verifică indexarea, paginile comerciale și vizibilitatea în Google și în căutările AI.',
            'question' => 'Când alegi un audit SEO și când merită un abonament?',
            'answer' => 'Un audit SEO este util când vrei să afli de ce paginile comerciale apar rar în Google sau primesc puține clicuri. CAB-IT Expert verifică indexarea, interogările și paginile de destinație. Abonamentul are sens când ai nevoie de implementare și monitorizare lunară pentru mai multe pagini, inclusiv de verificarea vizibilității în răspunsurile AI.',
            'check' => 'Cere în ofertă un exemplu de problemă, URL-ul afectat și cum se confirmă remedierea. Compară costul pe primele trei luni și stabilește cine implementează modificările.',
            'proof' => ['/portofoliu/bilka-sistem/', 'Vezi auditul din proiectul Bilka Sistem'],
            'next' => ['#tarife', 'Compară tarifele SEO'],
            'quote' => 'seo',
        ],
        '/servicii/seo-local/' => [
            'title' => 'Servicii SEO local și Google Maps în București | CAB-IT',
            'description' => 'CAB-IT optimizează Google Business Profile și paginile locale. Vezi ce verificăm pentru un sediu, mai multe locații sau servicii la domiciliu și cere o ofertă.',
            'question' => 'Ce include optimizarea SEO locală pentru Google Maps?',
            'answer' => 'CAB-IT Expert verifică profilul Google al firmei, categoriile, programul și aria de lucru, apoi le pune în acord cu paginile site-ului. În București și în restul României, planul diferă pentru o locație cu public, o firmă cu mai multe sedii și o echipă care se deplasează la clienți.',
            'check' => 'Trimite linkul profilului Google și zonele în care lucrezi. Pentru evaluare, separă apelurile și indicațiile de traseu de programările sau solicitările confirmate.',
            'proof' => ['/portofoliu/spalatoria-ozana/', 'Vezi exemplul local Spălătoria Ozana'],
            'next' => ['#oferta', 'Vezi ce intră în oferta SEO locală'],
            'quote' => 'seo-local',
        ],
        '/servicii/reclame-platite/' => [
            'title' => 'Administrare campanii Google Ads și Meta Ads | CAB-IT Expert',
            'description' => 'Află ce include administrarea Google Ads, Facebook și Instagram Ads. Separă tariful agenției de bugetul media și calculează cât poți plăti pentru o cerere.',
            'question' => 'Ce plătești pentru administrarea Google Ads și Meta Ads?',
            'answer' => 'CAB-IT Expert separă tariful pentru administrarea campaniei de bugetul cheltuit în Google Ads sau Meta Ads. Alegem canalele după obiectiv, testăm măsurarea și comparăm costul total cu cererile pe care firma le poate prelua. Un clic pe anunț și o cerere confirmată au valori diferite în raport.',
            'check' => 'La primul contact, trimite pagina pe care vrei să trimiți vizitatorii, bugetul orientativ și ce înseamnă o cerere bună pentru firmă.',
            'proof' => ['/portofoliu/traffic-restaurant/', 'Vezi proiectul Traffic Restaurant'],
            'next' => ['#cost-cerere', 'Calculează bugetul pe cerere'],
            'quote' => 'promovare',
        ],
        '/servicii/social-media/' => [
            'title' => 'Administrare social media pentru firme | CAB-IT Expert',
            'description' => 'Vezi ce include administrarea Facebook, Instagram și TikTok. CAB-IT pregătește calendarul de postări, stabilește aprobarea și urmărește mesajele și rezervările.',
            'question' => 'Ce primești când externalizezi administrarea social media?',
            'answer' => 'CAB-IT Expert pregătește un calendar de conținut pentru canalele pe care firma le poate susține, stabilește cine aprobă materialele și urmărește ce postări aduc vizite sau conversații. Numărul de canale, formatele și producția foto-video contează la ofertare. Bugetul pentru reclame se stabilește separat.',
            'check' => 'Trimite profilurile pe care le folosești, un exemplu de produs sau serviciu și cât de des poți furniza materiale. Alege dinainte cine aprobă postările și cine răspunde la solicitări.',
            'proof' => ['/portofoliu/traffic-restaurant/', 'Vezi proiectul Traffic Restaurant'],
            'next' => ['#plan-social', 'Vezi un calendar de conținut'],
            'quote' => 'social-media',
        ],
        '/servicii/integrari-digitale/' => [
            'title' => 'Automatizări Excel și integrări CRM sau ERP | CAB-IT',
            'description' => 'Automatizează rapoarte Excel, comenzi și cereri. CAB-IT conectează CRM, ERP și site-ul și testează ce se întâmplă când lipsesc date sau se repetă o comandă.',
            'question' => 'Ce poți automatiza între Excel, CRM și ERP?',
            'answer' => 'CAB-IT Expert poate centraliza fișiere Excel, prelua cereri în CRM sau sincroniza comenzi și stocuri cu ERP. Proiectul pornește de la fluxul actual și de la aplicația care stabilește datele corecte. Înainte de lansare verificăm dublurile, datele lipsă și operațiunile care trebuie aprobate de un coleg.',
            'check' => 'Descrie o operațiune repetitivă și aplicațiile implicate. Pentru o demonstrație inițială e suficient un exemplu anonimizat, fără acces la sistemul firmei.',
            'proof' => ['/resurse/reconciliere-excel/', 'Încearcă reconcilierea cu date de test'],
            'next' => ['#proba-integrare', 'Vezi cum testăm o comandă duplicată'],
            'quote' => 'automatizare',
        ],
        '/servicii/optimizare-conversii/' => [
            'title' => 'Optimizare conversii CRO – formulare și checkout | CAB-IT',
            'description' => 'Identifică unde se pierd cererile pe mobil, în formulare sau la checkout. CAB-IT testează traseul clientului și măsoară solicitările confirmate.',
            'question' => 'Ce verifică un serviciu de optimizare a conversiilor?',
            'answer' => 'CAB-IT Expert verifică unde se opresc vizitatorii între pagina de intrare și formular, programare sau checkout. Pornim de la obstacole care pot fi reproduse pe mobil și calculator. Dacă traficul susține un test A/B, comparăm variantele. Pentru trafic redus, folosim verificări funcționale și urmărim cererile confirmate.',
            'check' => 'Trimite URL-ul și pasul în care bănuiești că pierzi clienți. La evaluare, numără separat formularele începute, cele confirmate și cererile acceptate.',
            'proof' => ['/portofoliu/gshop-reparatii-trotinete-bucuresti/', 'Vezi formularul din proiectul G-Shop'],
            'next' => ['#rata-conversie', 'Calculează rata cererilor'],
            'quote' => 'conversii',
        ],
        '/servicii/analiza-digitala/' => [
            'title' => 'Implementare Google Analytics 4 și audit GA4 | CAB-IT Expert',
            'description' => 'Configurează GA4 și verifică formularele, checkout-ul sau cererile din campanii. Vezi cum CAB-IT testează confirmarea, dublurile și atribuirea solicitărilor.',
            'question' => 'Ce include implementarea GA4 pentru un site de firmă?',
            'answer' => 'CAB-IT Expert configurează sau auditează GA4 în funcție de ce vrei să măsori, de la formulare primite la pași din checkout. Testăm fiecare acțiune în raport cu ce s-a întâmplat pe site. O cerere salvată, o apăsare pe telefon și o vânzare confirmată se măsoară separat.',
            'check' => 'Trimite adresa site-ului și acțiunile care contează pentru firmă. Verificarea urmărește confirmări unice, erori și datele permise în analiză, fără conținutul cererii.',
            'proof' => ['#exemplu-practic', 'Vezi verificarea unui formular în GA4'],
            'next' => ['#tarife', 'Vezi cum se estimează implementarea'],
            'quote' => 'analiza',
        ],
    ];

    return $pages[$path] ?? null;
}

function cabit_service_search_markup(string $html, array $service): string
{
    if (str_contains($html, 'id="pe-scurt"')) return $html;
    if (!preg_match('~<main\b[^>]*>.*?</h1>.*?</section>(?:\s*<nav class="(?:web-jump|cab-service-nav)"[^>]*>.*?</nav>)?~is',
        $html, $intro, PREG_OFFSET_CAPTURE)) return $html;

    $escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $links = '';
    foreach ([$service['proof'], $service['next']] as [$href, $label]) {
        $links .= '<a class="cab-service-brief__link" href="'.$escape($href).'">'.$escape($label).'<span aria-hidden="true">↗</span></a>';
    }
    if ($service['quote'] !== null) {
        $links .= '<a class="cab-service-brief__quote" data-placement="mid-page" href="/contact/?serviciu='
            .rawurlencode($service['quote']).'#formular">Cere o ofertă <span aria-hidden="true">→</span></a>';
    }
    $block = '<section class="cab-service-brief" id="pe-scurt" aria-labelledby="cab-service-question">'
        .'<div><h2 id="cab-service-question">'.$escape($service['question']).'</h2>'
        .'<p>'.$escape($service['answer']).'</p></div>'
        .'<div class="cab-service-brief__actions"><p>'.$escape($service['check']).'</p>'.$links.'</div></section>';

    [$lead, $offset] = $intro[0];
    $html = substr_replace($html, $block, $offset + strlen($lead), 0);
    $events = '/assets/js/cab-resource-events.js?v=3';
    if (str_contains($html, '/assets/js/cab-resource-events.js?v=2')) {
        $html = str_replace('/assets/js/cab-resource-events.js?v=2', $events, $html);
    } elseif (!str_contains($html, $events)) {
        $html = str_ireplace('</head>', '<script defer src="'.$events.'"></script></head>', $html);
    }
    return str_ireplace('</head>', '<link rel="stylesheet" href="/assets/css/service-brief.css?v=1"></head>', $html);
}
