<?php
declare(strict_types=1);

function cms_project_case_evidence(string $slug): ?array
{
    return match ($slug) {
        'g-trots-platforma-service-magazin-automatizari' => [
            'updated' => '2026-11-29',
            'heading' => 'Cum lucrează împreună atelierul și magazinul G-Trots',
            'intro' => 'G-Trots, proiect operat de CAB IT EXPERT SRL, folosește aceleași date pentru service și vânzarea de piese. O intervenție poate fi urmărită din aplicația de atelier, iar o comandă online intră în fluxul de administrare a magazinului.',
            'steps' => [
                'La recepție, echipa deschide fișa echipamentului și înregistrează diagnosticul și devizul.',
                'Piesele folosite sunt asociate intervenției. În magazin, catalogul și comenzile trimit echipa la aceeași gestiune a produselor.',
                'La predare, echipa poate consulta fișa de intrare, documentele, istoricul și raportarea din aplicație.',
            ],
            'image' => '/assets/img/case-studies/g-trots-10-search-console-20k-indexate.webp',
            'alt' => 'Raportul de indexare Google Search Console pentru g-trots.ro, cu 20,8 mii de pagini indexate la 21 septembrie 2026',
            'caption' => 'La 21 septembrie 2026, Google Search Console raporta 20,8 mii de pagini indexate pentru g-trots.ro. Captura documentează acoperirea indexului la acea dată.',
            'service' => ['/servicii/integrari-digitale/', 'Automatizări și integrări pentru service și comerț online'],
        ],
        'alin-bughius' => [
            'updated' => '2026-11-29',
            'heading' => 'De la intervalul ales pe site la programarea din CRM',
            'intro' => 'Alin Bughiuș oferă masaj la domiciliu. Am legat site-ul public de un CRM propriu, astfel încât serviciile, duratele și intervalele afișate să urmeze regulile stabilite în administrare.',
            'steps' => [
                'Vizitatorul alege serviciul și numărul de ședințe, vede costul calculat și selectează o zi și o oră disponibilă.',
                'După trimiterea cererii, intervalul este reținut și solicitarea ajunge în agenda proprie. Clientul primește emailul de înregistrare, iar confirmarea finală vine de la Alin.',
                'În CRM, operatorul poate modifica programul și tarifele și poate consulta încasările și exporturile Excel.',
            ],
            'image' => '/assets/img/case-studies/alin-bughius-07-programare-online.webp',
            'alt' => 'Pagina AlinBughius.ro explică alegerea unui interval liber și confirmarea finală a programării',
            'caption' => 'Pe site sunt explicate atât alegerea intervalului, cât și confirmarea ulterioară. Costul și disponibilitatea pot fi consultate în formular înainte de trimitere.',
            'service' => ['/servicii/integrari-digitale/', 'Integrări pentru programări online și CRM'],
        ],
        'gshop-reparatii-trotinete-bucuresti' => [
            'updated' => '2026-11-29',
            'heading' => 'Cum ajunge un simptom de pe site în conversația WhatsApp',
            'intro' => 'Pentru G-Shop Trotinete, am organizat site-ul astfel încât un client care știe doar ce se întâmplă cu trotineta să găsească explicațiile și canalul potrivit de contact.',
            'steps' => [
                'Cine caută după o problemă, de exemplu o roată care pierde aer, poate găsi informații despre simptome, tipuri de reparații și zonele deservite.',
                'Formularul colectează marca, modelul dacă este cunoscut, zona și descrierea problemei.',
                'Site-ul deschide WhatsApp cu mesajul completat. Utilizatorul îl poate verifica înainte de trimitere, iar echipa folosește detaliile pentru prima discuție.',
            ],
            'image' => '/assets/img/case-studies/gshop-reparatii-trotinete-bucuresti-08-formular-whatsapp.webp',
            'alt' => 'Formularul public G-Shop cu marcă, model, zonă și descriere pentru solicitarea prin WhatsApp',
            'caption' => 'Captura arată ce informații pregătește formularul pentru echipa de service. Pentru client, costul și intervenția se clarifică apoi în discuție.',
            'service' => ['/servicii/seo-local/', 'SEO local pentru firme de servicii'],
        ],
        'reparatii-calculatoare-bucuresti' => [
            'updated' => '2026-11-29',
            'heading' => 'Două trasee pe același site pentru intervenții și mentenanță IT',
            'intro' => 'Reparații Calculatoare București deservește persoane care caută o intervenție punctuală și organizații care au nevoie de suport recurent. Am structurat site-ul în jurul acestor două nevoi.',
            'steps' => [
                'Pentru o problemă urgentă, vizitatorul poate verifica serviciul, zona acoperită și detaliile de cost, apoi apela sau pregăti un mesaj WhatsApp.',
                'Pentru mentenanță, o firmă sau o instituție poate compara pachetele, ce include fiecare și cum se stabilește conținutul contractului.',
                'Am făcut serviciile, aria de intervenție și datele de contact explicite în pagină și am conectat paginile publice prin legături interne.',
            ],
            'image' => '/assets/img/case-studies/reparatii-calculatoare-bucuresti-10-contracte-mentenanta.webp',
            'alt' => 'Secțiunea de mentenanță IT cu trei pachete pentru organizații, pe site-ul Reparații Calculatoare București',
            'caption' => 'Captura documentează oferta separată de mentenanță. La verificarea publică din 25 septembrie 2026, site-ul și pagina de serviciu apăreau în rezultate relevante pentru reparații calculatoare în București.',
            'service' => ['/servicii/seo-local/', 'Optimizare SEO pentru căutări locale'],
        ],
        'arra-events-by-monica-trif' => [
            'updated' => '2026-11-29',
            'heading' => 'De la exemple de evenimente la o cerere de ofertă',
            'intro' => 'ARRA Events avea nevoie ca vizitatorii să își poată forma o idee despre stil, tipul evenimentului și locul potrivit înainte să intre în legătură cu echipa. Am legat portofoliul vizual de paginile de servicii și de contact.',
            'steps' => [
                'Vizitatorul poate filtra galeria după tipul evenimentului, inclusiv nunți, ceremonii, evenimente private și decor.',
                'Fotografiile se pot deschide la dimensiune mai mare. Galeria video și paginile de locații completează exemplele din portofoliu.',
                'Când are suficiente informații, vizitatorul poate continua prin formularul de contact, email sau WhatsApp.',
            ],
            'image' => '/assets/img/case-studies/arra-events-11-galerie.webp',
            'alt' => 'Galeria ARRA Events cu filtre pentru nunți, cereri în căsătorie, evenimente private, decor și ceremonii',
            'caption' => 'Captura arată filtrele galeriei și accesul la fotografii mărite. Aceleași opțiuni pot fi explorate în portofoliul public al ARRA Events.',
            'service' => ['/servicii/creare-site-web/', 'Creare site de prezentare cu portofoliu foto-video'],
        ],
        default => null,
    };
}

function cms_project_case_evidence_markup(?array $evidence): string
{
    if ($evidence === null) {
        return '';
    }

    $steps = implode('', array_map(static fn(string $step): string => '<li>' . cms_e($step) . '</li>', $evidence['steps']));
    [$serviceUrl, $serviceLabel] = $evidence['service'];
    $imageUrl = cms_e(cms_relative_asset($evidence['image'], 2));

    return '<section class="cabit-content-section is-soft" aria-labelledby="case-implementation"><div class="container cabit-case-layout">'
        . '<div class="cabit-content-card"><h2 id="case-implementation">' . cms_e($evidence['heading']) . '</h2>'
        . '<p>' . cms_e($evidence['intro']) . '</p><ol>' . $steps . '</ol>'
        . '<p><a class="cabit-text-link" href="' . cms_e($serviceUrl) . '">' . cms_e($serviceLabel) . '</a></p></div>'
        . '<div class="cabit-content-card"><h3>Ce poți verifica</h3>'
        . '<figure class="cabit-gallery__item"><a href="' . $imageUrl . '"><img src="' . $imageUrl . '" alt="'
        . cms_e($evidence['alt']) . '" loading="lazy" decoding="async" style="width:100%;height:auto"></a>'
        . '<figcaption>' . cms_e($evidence['caption']) . '</figcaption></figure></div></div></section>';
}
