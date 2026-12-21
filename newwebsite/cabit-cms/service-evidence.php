<?php
declare(strict_types=1);

/** Dates of substantive public copy changes. Never advance them with the current clock. */
function cabit_decision_revision(string $path, string $previous): string
{
    static $published = null;
    if ($published === null) {
        $published = [];
        foreach (array_keys(cabit_service_evidence()) as $slug) $published['/servicii/'.$slug.'/'] = '2026-12-21';
        foreach (array_keys(cabit_case_observations()) as $slug) $published['/portofoliu/'.$slug.'/'] = '2026-12-21';
    }
    return max($previous, $published[$path] ?? '');
}

/** Public observations only. Dates refer to the measurement, not to the start of the contract. */
function cabit_case_observations(): array
{
    return [
        'uncle-shu' => [
            'name' => 'Uncle Shu', 'title' => 'De la alegerea preparatului la o întrebare pentru restaurant',
            'source' => 'https://uncleshu.ro/meniu/', 'label' => 'Meniul public Uncle Shu',
            'finding' => 'În meniul Uncle Shu am numărat 146 de fișe de preparat, 4 legături de apel și 2 spre WhatsApp. Numărul de telefon apare în mai multe locuri, dar toate cele patru legături de apel au aceeași destinație.',
            'method' => 'Am numărat elementele product-detail și legăturile tel: și wa.me din HTML-ul paginii de meniu. Același preparat poate apărea în mai multe secțiuni.',
            'test' => 'Alege un preparat pe telefon, verifică prețul și deschide opțiunea de contact. Separat, cronometrează de la aprobarea unui preț nou până la afișarea lui în meniul deschis de pe alt telefon.',
            'metric' => 'Compară timpul median pentru modificări similare. Pentru rezervări, numără separat apăsările, conversațiile primite și mesele confirmate de restaurant.',
            'service' => 'creare-site-web', 'action' => 'Estimează bugetul site-ului',
        ],
        'auto-la-domiciliu' => [
            'name' => 'Auto La Domiciliu', 'title' => 'Poate șoferul să confirme o deplasare?',
            'source' => 'https://autoladomiciliu.ro/', 'label' => 'Pagina publică Auto La Domiciliu',
            'finding' => 'Pagina de intrare Auto La Domiciliu are 3 legături de apel. Pentru un șofer, informația decisivă este dacă echipa se poate deplasa la adresa mașinii și când poate face constatarea.',
            'method' => 'Am numărat atributele href care încep cu tel: pe prima pagină. Nu am inițiat apeluri și nu am folosit agenda clientului.',
            'test' => 'Pornește de la o descriere a defecțiunii. Notează localitatea vehiculului, dacă poate fi deplasat și dacă s-a propus intervenția pe teren sau în atelier.',
            'metric' => 'În două perioade cu capacitate apropiată, împarte programările onorate la cererile distincte din zona acoperită. Notează separat refuzurile din lipsă de disponibilitate.',
            'service' => 'seo-local', 'action' => 'Compară sediul cu intervențiile mobile',
        ],
        'g-trots-platforma-service-magazin-automatizari' => [
            'name' => 'G-Trots', 'title' => 'Cum urmărești o piesă de la catalog la atelier',
            'source' => 'https://g-trots.ro/magazin', 'label' => 'Catalogul public G-Trots',
            'finding' => 'Pe prima pagină a magazinului G-Trots am identificat 24 de fișe de produs și 3 legături de apel. G-Trots este un proiect operat de CAB IT EXPERT SRL.',
            'method' => 'Am numărat elementele live-product-card și legăturile tel: din prima pagină HTML a catalogului, fără filtre. Acest eșantion nu reprezintă stocul sau numărul de produse din gestiune.',
            'test' => 'Într-un mediu de test, rezervă ultima piesă pentru o reparație. Verifică disponibilitatea în magazin, apoi anulează rezervarea și urmărește revenirea în stoc o singură dată.',
            'metric' => 'Pentru comenzi comparabile urmărește durata mediană de la acceptare la pregătire, intervențiile manuale pe comandă și corecțiile de stoc la 100 de poziții.',
            'service' => 'integrari-digitale', 'action' => 'Vezi cum testezi o integrare',
        ],
    ];
}

/** Shared by the visible decision aids and the public knowledge base. */
function cabit_service_evidence(): array
{
    return [
        'creare-site-web' => [
            'title' => 'Creare site web pentru firme | Estimare de preț | CAB-IT',
            'anchor' => 'buget-site', 'label' => 'Estimator de buget', 'heading' => 'Cât costă un site în primul an?',
            'answer' => 'Pentru un site de prezentare de până la 5 pagini, pornește de la pachetul de bază. Adaugă doar costurile suplimentare confirmate pentru proiect și separă reînnoirile de investiția inițială.',
            'steps' => [
                'La lansare' => 'Stabilește cine scrie textele, câte limbi sunt necesare și dacă rezervările se confirmă manual sau direct în calendar.',
                'După lansare' => 'Notează când expiră domeniul, găzduirea și licențele. Dacă primul an este inclus, treci costul abia la reînnoire.',
            ],
            'case' => 'uncle-shu', 'link' => 'Vezi meniul administrabil Uncle Shu', 'cta' => 'Cere devizul pentru site',
        ],
        'creare-magazin-online' => [
            'anchor' => 'buget-magazin', 'label' => 'Alegerea pachetului', 'heading' => 'Cât costă lansarea magazinului?',
            'answer' => 'Alege pachetul după numărul de produse care trebuie publicate. Cere validarea regulii de numărare a variantelor și a prețului pentru import, plăți și sincronizarea stocului.',
            'steps' => [
                'Testează catalogul' => 'Pregătește trei repere. Alege un produs simplu, unul cu variante și unul care nu mai este în stoc. Verifică ce se importă și ce se corectează manual.',
                'Probează o comandă' => 'În mediul de test anulează o plată și returnează un produs din două. Urmărește soldul comenzii, transportul și revenirea stocului.',
            ],
            'case' => 'g-trots-platforma-service-magazin-automatizari', 'link' => 'Cum se leagă magazinul G-Trots de atelier', 'cta' => 'Cere oferta pentru catalog',
        ],
        'seo' => [
            'title' => 'Servicii SEO pentru firme | Audit și buget pe 3 luni | CAB-IT',
            'anchor' => 'raport-seo', 'label' => 'Raport din arhiva CAB-IT', 'heading' => 'Cum verificăm o intervenție SEO',
            'answer' => 'Am analizat 1.613 articole CAB-IT publicate în cele 90 de zile dintre 1 august și 29 octombrie 2026. Am găsit 221 cu aceeași formulă de exemplu și am refăcut proba practică pentru fiecare activitate.',
            'steps' => [
                'Ce am verificat' => 'Am căutat expresia „Micro-scenariu de validare” în textul public. Ea apărea în 221 de articole, cu 41 de titluri de exemplu. Am păstrat URL-urile și am adăugat criterii specifice activității și date administrative din SIRUTA.',
                'Rezultatul editorial' => 'La reverificarea din 21 decembrie 2026, expresia apărea în 0 dintre cele 221 de texte. Am verificat și titlurile distincte, legăturile și răspunsurile scurte. Aceste măsurători nu arată încă un efect asupra pozițiilor în Google.',
                'Cum citim efectul' => 'După recitire comparăm două perioade de 28 de zile pentru aceleași interogări și dispozitive. Urmărim afișări, clicuri și cereri acceptate. Separăm variațiile de sezon și căutările de marcă.',
            ],
            'resource' => '/blog/creare-website-jibou-firme-de-constructii/', 'link' => 'Exemplu revizuit pentru devize de construcții', 'cta' => 'Cere analiza site-ului',
        ],
        'seo-local' => [
            'title' => 'Servicii SEO local și Google Maps pentru firme | CAB-IT',
            'anchor' => 'plan-local', 'label' => 'Prima lună de SEO local', 'heading' => 'Unde îți întâlnești clienții?',
            'answer' => 'Un punct de lucru, mai multe sedii și intervențiile la domiciliu cer informații diferite. În prima lună verificăm profilul Google, paginile de destinație și modul în care poți identifica solicitările din aria deservită.',
            'steps' => [
                'Un punct de lucru' => 'Comparăm adresa, orarul, categoria, intrarea și telefonul din Google cu informațiile de pe site. Documentăm diferențele și ce poate fi corectat.',
                'Mai multe sedii' => 'Inventariem locațiile eligibile și verificăm ce servicii, echipă și program are fiecare. O pagină distinctă trebuie să ajute vizitatorul să aleagă sediul potrivit.',
                'Deplasări la client' => 'Verificăm localitățile acoperite și unde se confirmă traseul. Dacă firma nu primește public la adresă, evităm prezentarea acelei adrese ca punct de vizitare.',
            ],
            'case' => 'auto-la-domiciliu', 'link' => 'Vezi verificarea pentru Auto La Domiciliu', 'cta' => 'Solicită evaluarea locală',
        ],
        'reclame-platite' => [
            'title' => 'Administrare Google Ads și Meta Ads | Calculator de buget',
            'anchor' => 'cost-cerere', 'label' => 'Calculator Google Ads și Meta Ads', 'heading' => 'Cât poți plăti pentru o cerere?',
            'answer' => 'La pragul de rentabilitate, costul total maxim pe cerere este marja pe contract înmulțită cu rata de închidere. Din această sumă trebuie acoperite și administrarea, și bugetul media.',
            'steps' => [
                'Folosește marja' => 'Din încasarea fără TVA scade costurile variabile ale livrării. Lasă separat costurile campaniei, ca să nu le scazi de două ori.',
                'Numără cererile distincte' => 'Dacă ai semnat 2 contracte din 10 cereri, introdu 20%. Compară aceeași perioadă și lasă timp pentru încheierea contractelor.',
            ],
            'resource' => '/servicii/analiza-digitala/#masurare', 'link' => 'Cum verifici o cerere în GA4', 'cta' => 'Discută bugetul de promovare',
        ],
        'integrari-digitale' => [
            'title' => 'Automatizări AI și integrări CRM, ERP și magazin | CAB-IT',
            'anchor' => 'proba-integrare', 'label' => 'Probă de integrare', 'heading' => 'Ce se întâmplă dacă aceeași comandă ajunge de două ori?',
            'answer' => 'Înainte de conectarea unui magazin la CRM sau ERP, identifică sistemul care stabilește stocul. O comandă retransmisă după o întrerupere trebuie să producă o singură rezervare.',
            'steps' => [
                'Comandă de probă' => 'Pornește cu cinci bucăți în stoc și comandă două. Retrimite evenimentul cu aceeași referință. Trebuie să rămână trei bucăți disponibile și o singură comandă.',
                'Anulare și reluare' => 'Anulează operațiunea și verifică revenirea la cinci. Dacă una dintre aplicații nu răspunde, operatorul trebuie să vadă ce poate relua fără să dubleze efectul.',
            ],
            'case' => 'g-trots-platforma-service-magazin-automatizari', 'link' => 'Fluxul de stoc la G-Trots', 'cta' => 'Descrie operațiunea de automatizat',
        ],
        'optimizare-conversii' => [
            'title' => 'Optimizare conversii pentru formulare și checkout | CAB-IT',
            'anchor' => 'rata-conversie', 'label' => 'Calculator de conversii', 'heading' => 'Câte cereri ajung să fie acceptate?',
            'answer' => 'Împarte formularele confirmate la vizitele pe pagina de intrare. Compară apoi cererile acceptate cu formularele confirmate ca să separi o dificultate de completare de traficul nepotrivit.',
            'steps' => [
                'Multe încercări, puține confirmări' => 'Testează erorile pe telefon și ce se păstrează la retrimitere. Confirmarea trebuie să vină după salvarea efectivă a cererii.',
                'Multe formulare, puține oferte' => 'Analizează motivele refuzurilor. Afișează înainte de formular zona de lucru, un reper de buget și condițiile de eligibilitate.',
            ],
            'resource' => '/servicii/analiza-digitala/#masurare', 'link' => 'Vezi pașii de măsurare', 'cta' => 'Cere evaluarea formularului',
        ],
        'social-media' => [
            'title' => 'Administrare social media | Facebook, Instagram și TikTok',
            'anchor' => 'plan-social', 'label' => 'Exemplu de campanie', 'heading' => 'O săptămână de conținut pentru un restaurant',
            'answer' => 'Pentru un restaurant cu meniu actualizabil, o campanie poate porni de la un preparat disponibil și se poate încheia cu rezervări confirmate. Separăm producția materialelor de bugetul pentru distribuție.',
            'steps' => [
                'Luni · Pregătire' => 'Alege preparatul cu echipa, verifică prețul în meniul public și obține permisiunea pentru materialele foto și video.',
                'Miercuri · Publicare' => 'Testează un clip cu pregătirea și o fotografie cu porția finală. Folosește legături distincte către aceeași secțiune de meniu pentru fiecare canal.',
                'Duminică · Raport' => 'Compară vizitele în meniu, mesajele primite și mesele confirmate pentru fiecare material. Marchează rezervările fără sursă identificabilă separat.',
            ],
            'case' => 'uncle-shu', 'link' => 'Un exemplu de meniu pe care îl poți actualiza', 'cta' => 'Cere un plan pentru canalele tale',
        ],
        'analiza-digitala' => [
            'title' => 'Implementare GA4 și măsurarea cererilor de ofertă | CAB-IT',
            'anchor' => 'masurare', 'label' => 'Controlul măsurării', 'heading' => 'Poți urmări o cerere până la contract?',
            'answer' => 'Un clic pe telefon indică intenția de contact. Un formular confirmat arată că cererea a fost primită. Calitatea și venitul devin măsurabile după ce echipa consemnează rezultatul în sistemul comercial.',
            'steps' => [
                'Pe site' => 'Notează pagina inițială, serviciul și poziția butonului. Testează separat trimiterea reușită, eroarea de validare și reîncărcarea paginii.',
                'În GA4' => 'Cu acordul pentru analiză activ, verifică în DebugView dacă evenimentul de confirmare apare o singură dată. Exclude numele, telefonul, mesajul și adresa de email din parametri.',
                'În raportul comercial' => 'Compară cererile primite cu cele acceptate și contractele semnate. Păstrează recomandarea declarată de client separat de sursa tehnică a vizitei.',
            ],
            'resource' => '/servicii/optimizare-conversii/#rata-conversie', 'link' => 'Calculează rata cererilor acceptate', 'cta' => 'Cere un plan de măsurare',
        ],
    ];
}

function cabit_evidence_url(array $item): string
{
    return isset($item['case']) ? '/portofoliu/'.$item['case'].'/#proba-publica' : $item['resource'];
}

/** Practical reading chosen by the customer's next decision, independent of publication order. */
function cabit_decision_reading(): array
{
    return [
        'creare-site-web' => [
            'agentie-web-design-rasnov-clinici-medicale' => 'Cum testezi programările unei clinici',
            'agentie-web-design-piatra-neamt-firme-de-constructii' => 'Ce ceri pentru un site de construcții',
            'documentatia-pe-care-merita-s-o-ceri-dupa-lansarea-site-ului-pentru-a-nu-depinde-de-furnizor' => 'Ce documente primești la predarea site-ului',
        ],
        'creare-magazin-online' => [
            'cat-costa-magazin-online-braila-2026' => 'Cum estimezi platforma, integrările și livrarea în Brăila',
            'buget-website-promovare-anina-magazine-specializate' => 'Ce costuri implică pregătirea catalogului',
            'buget-website-promovare-ramnicu-valcea-producatori-locali' => 'Cum calculezi costul distribuției pentru un producător',
        ],
        'seo' => [
            'redesign-website-bailesti-agentii-imobiliare' => 'Ce faci cu anunțurile imobiliare retrase',
            'redesign-website-nehoiu-furnizori-de-servicii-b2b' => 'Cum păstrezi accesul la documentele unui furnizor B2B',
        ],
        'seo-local' => [
            'seo-local-nadlac-firme-de-reparatii-si-servicii-pentru-casa' => 'Cum descrii aria de intervenție la domiciliu',
            'redesign-website-buzau-saloane-si-barbershop-uri' => 'Cum păstrezi rezervările când refaci site-ul salonului',
        ],
        'reclame-platite' => [
            'cautari-cu-oras-in-google-ads-cum-separi-intentia-locala-de-simpla-mentiune-a-unei-locatii' => 'Ce arată numele orașului într-o căutare în Google Ads',
            'promovare-online-harlau-distribuitori-si-companii-en-gros' => 'Cum atragi cumpărători en-gros',
            'promovare-online-slatina-firme-de-transport-si-logistica' => 'Cum separi cursele ocazionale de contractele logistice',
        ],
        'integrari-digitale' => [
            'agenti-ai-pentru-firme' => 'Cum alegi primul proces pentru un agent AI',
            'website-magazine-specializate-teius' => 'Cum urmărești comenzile pentru produse indisponibile',
        ],
        'optimizare-conversii' => [
            'web-design-targu-secuiesc-magazine-specializate' => 'Cum testezi filtrele pe telefon',
            'creare-website-cehu-silvaniei-unitati-de-cazare-si-experiente-turistice' => 'Cum explici restricțiile de sejur înainte de rezervare',
            'agentie-web-design-breaza-firme-de-curatenie-profesionala' => 'Ce date sunt utile într-o ofertă de curățenie',
        ],
        'social-media' => [
            'recenzii-de-produse-cum-colectezi-feedback-util-si-filtrezi-spamul-fara-a-ascunde-criticile' => 'Cum moderezi recenziile fără a elimina criticile',
            'agentie-web-design-resita-organizatori-de-evenimente' => 'Cum confirmi o dată pentru un eveniment promovat',
        ],
        'analiza-digitala' => [
            'lead-enrichment-ce-date-adauga-valoare-comerciala-si-unde-incepe-riscul-de-confidentialitate' => 'Ce informații merită să păstrezi în CRM',
        ],
        'uncle-shu' => ['creare-website-azuga-restaurante-si-cafenele' => 'Cum legi o cerere de masă de programul bucătăriei'],
        'auto-la-domiciliu' => [
            'website-service-uri-auto-beius' => 'Ce verifici înainte de programarea la service',
            'redesign-website-reghin-firme-de-reparatii-si-servicii-pentru-casa' => 'Cum păstrezi apelurile către echipa de intervenții',
        ],
        'g-trots-platforma-service-magazin-automatizari' => [
            'creare-website-caransebes-magazine-specializate' => 'Cum verifici compatibilitatea unei piese în catalog',
        ],
    ];
}
