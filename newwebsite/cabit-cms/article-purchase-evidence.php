<?php
declare(strict_types=1);

/** Place an example beside the decision it helps the reader make. */
function cabit_article_purchase_evidence(string $html): string
{
    if (str_contains($html, 'id="exemplu-din-portofoliu"')
        || !preg_match('~<link rel="canonical" href="https://cab-it\.ro/blog/([a-z0-9-]+)/"~', $html, $match)) {
        return $html;
    }

    $notes = [
        'cat-costa-seo-in-romania-in-2026' => [
            'cost-total', 'Ce primești pentru abonamentul SEO?',
            'Cere ca oferta să distingă auditul inițial de implementare. De exemplu, pentru o pagină de serviciu cu afișări și puține clicuri, agenția ar trebui să spună ce modifică, cine publică și după ce interogări urmărește pagina. Compară ofertele pe trei luni, cu auditul, implementarea și redactarea trecute separat.',
            'bilka-sistem', 'Bilka Sistem · audit și optimizare tehnică',
        ],
        'seo-local-bucuresti-pret-strategie' => [
            'ce-influenteaza-pretul-seo-local', 'Cum compari două servicii de SEO local în București?',
            'Pentru o firmă care se deplasează la client, compară dacă oferta acoperă corect zona deservită, paginile serviciilor și apelurile din Maps. Cere ca raportul să arate separat apelurile pornite din profil și cererile confirmate pe site. O cerere de traseu are altă valoare pentru un salon cu adresă fixă decât pentru un service mobil.',
            'auto-la-domiciliu', 'Auto La Domiciliu · website pentru un serviciu mobil',
        ],
        'website-pentru-servicii-cu-preturi-afisate-website-servicii-preturi-afisate' => [
            'actualizare', 'Ce testezi când prețul depinde de opțiunile clientului?',
            'Pe AlinBughius.ro, un client poate alege serviciul, poate vedea costul și poate continua către programare. Dacă vrei același flux, cere să vezi cum se actualizează costul când se schimbă durata și dacă aceeași sumă apare în confirmare. În oferta de web design, cere preț separat pentru pagina de tarife și pentru logica de calcul și rezervare.',
            'alin-bughius', 'AlinBughius.ro · tarife și programări online',
        ],
        'administrare-google-ads-pret-ce-include' => [
            'ce-trebuie-sa-ramana-in-proprietatea-firmei', 'Când îți poți compara corect ofertele de administrare?',
            'Cere un deviz care separă bugetul plătit către Google, tariful de administrare și costul de configurare a măsurării. Dacă lucrezi cu rezervări, stabilește cine confirmă cererile din telefon sau formular. Apoi compară costul pe rezervare confirmată pentru fiecare campanie.',
            'traffic-restaurant', 'Traffic Restaurant · promovare pentru rezervări',
        ],
        'firma-creare-site-web-cum-alegi-oferta' => [
            'continut-oferta', 'Testează portofoliul așa cum l-ar folosi clientul tău',
            'Deschide un proiect pe telefon și urmărește un traseu complet. La ARRA Events poți trece de la galeria unui eveniment la contact. Cere agenției să îți arate același traseu pentru afacerea ta și să treacă în deviz cine pregătește pozele, cine administrează galeria și cum vei primi solicitările.',
            'arra-events-by-monica-trif', 'ARRA Events · galerie și contact pe mobil',
        ],
        'creare-website-automatizari-lead-oferta-factura' => [
            'checklist-de-implementare', 'Ce demonstrezi înainte să automatizezi facturarea?',
            'Cere furnizorului să testeze ce se întâmplă dacă un client trimite formularul, îl retrimite sau cere o modificare după acceptarea ofertei. În CRM trebuie să poți găsi cererea, versiunea acceptată și lucrarea aferentă. Poți lansa mai întâi formularul cu CRM-ul și conecta facturarea după ce echipa verifică fluxul.',
            'g-trots-platforma-service-magazin-automatizari', 'G-Trots · fluxuri de service, comenzi și facturi',
        ],
        'refacere-site-redesign-pret-seo-migrare' => [
            'lansare', 'Alege paginile de test înainte de mutarea site-ului',
            'Pune în inventar o pagină cu trafic din Google, una pe care o trimiți clienților pe WhatsApp și una care primește cereri. Notează adresa veche, adresa nouă și ce trebuie să poată face vizitatorul după redirecționare. Cere ca oferta să spună cine verifică aceste pagini după lansare și cine remediază erorile.',
            'gshop-reparatii-trotinete-bucuresti', 'G-Shop · traseul de la serviciu la solicitare',
        ],
        'creare-site-prezentare-pret-ce-include-oferta' => [
            'ce-trebuie-sa-primesti-la-final', 'Cum verifici ce intră în prețul unui site de prezentare?',
            'Alege o pagină care trebuie să aducă cereri. De exemplu, la ARRA Events portofoliul le permite vizitatorilor să vadă evenimente și să ajungă la contact. Cere să vezi în deviz dacă galeria este o singură pagină sau are pagini separate, câte materiale intră la lansare și dacă le poți actualiza din administrare.',
            'arra-events-by-monica-trif', 'ARRA Events · portofoliu foto-video și formular',
        ],
        'realizare-site-web-profesional-realizare-site-web-profesional' => [
            'termen', 'Un test de predare pe care îl poți face singur',
            'Înainte de acceptare, intră cu accesul pe care îl vei folosi după lansare. Schimbă un tarif sau un interval disponibil, verifică ce vede clientul pe mobil și revino la setarea inițială. Dacă ai comandat programări, testează și unde apare o rezervare în agenda echipei.',
            'alin-bughius', 'AlinBughius.ro · calendar și administrare',
        ],
        'site-custom-vs-wordpress-in-2026-avantaje-si-riscuri' => [
            'cost-intretinere', 'Compară întreținerea folosind o schimbare reală',
            'Cere ambilor furnizori să modifice durata unui serviciu și să arate cum se actualizează intervalele libere, confirmarea și agenda. Vezi câte locuri trebuie actualizate și cere prețul unei schimbări similare după lansare. Pentru un site de prezentare poți testa înlocuirea unei fotografii și trimiterea formularului.',
            'alin-bughius', 'AlinBughius.ro · site cu programări și CRM personalizat',
        ],
        'audit-seo-profesional-pret-ce-include' => [
            'audit-unic-sau-colaborare-lunara', 'Cere o constatare verificabilă înainte să alegi auditul',
            'O constatare utilă include adresa afectată, dovada, efectul asupra unei pagini importante și pasul de verificare după remediere. De exemplu, dacă o pagină de serviciu trimite semnale canonice neclare, raportul trebuie să indice ce adresă ar trebui să rămână și cum o verifici după publicare.',
            'bilka-sistem', 'Bilka Sistem · audit SEO și structură tehnică',
        ],
    ];

    $slug = $match[1];
    if (!isset($notes[$slug])) {
        return $html;
    }

    [$anchor, $heading, $copy, $case, $label] = $notes[$slug];
    $target = '<h2 id="'.$anchor.'"';
    $position = strpos($html, $target);
    if ($position === false) {
        return $html;
    }

    $block = '<aside class="cabit-project cabit-purchase-evidence" id="exemplu-din-portofoliu" aria-labelledby="titlu-exemplu-portofoliu">'
        .'<h3 id="titlu-exemplu-portofoliu">'.htmlspecialchars($heading).'</h3>'
        .'<p>'.htmlspecialchars($copy).'</p>'
        .cabit_article_offer_link('/portofoliu/'.$case.'/', $label)
        .'</aside>';

    $html = substr_replace($html, $block, $position, 0);
    return str_replace('</head>', '<link rel="stylesheet" href="/assets/css/customer-proof.css?v=20261231"></head>', $html);
}
