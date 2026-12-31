<?php
declare(strict_types=1);

/** Only public routes. Keep news headlines and editorial titles under the writer's control. */
function cabit_buyer_titles(): array
{
    return [
        '/' => 'Creare site, magazin online și SEO în București | CAB-IT',
        '/servicii/' => 'Servicii web, SEO și automatizări pentru firme | CAB-IT',
        '/servicii/creare-site-web/' => 'Creare site web pentru firme din România | CAB-IT Expert',
        '/servicii/creare-magazin-online/' => 'Creare magazin online, plăți și livrare | CAB-IT Expert',
        '/servicii/seo/' => 'Servicii SEO, GEO și AEO pentru firme din România | CAB-IT',
        '/servicii/seo-local/' => 'SEO local în București și optimizare Google Maps | CAB-IT',
        '/servicii/integrari-digitale/' => 'Automatizări Excel, CRM și agenți AI pentru firme | CAB-IT',
        '/preturi/' => 'Prețuri site web, magazin online și servicii SEO | CAB-IT',
        '/contact/' => 'Contact CAB-IT Expert | Cere o ofertă pentru firma ta',
        '/despre-noi/' => 'Echipa CAB-IT Expert | Agenție web și SEO din București',
        '/blog/arhiva/' => 'Arhiva de ghiduri pentru website, SEO și AI | CAB-IT Expert',
        '/resurse/' => 'Instrumente gratuite pentru firme și exemple | CAB-IT',
        '/resurse/cereri-duplicate-crm/' => 'Testează comenzile duplicate în CRM și stocul | CAB-IT',
        '/resurse/programari-cab-ai/' => 'Demo CAB AI pentru programări și ore disponibile | CAB-IT',
        '/resurse/reconciliere-excel/' => 'Verifică plățile și comenzile în Excel | CAB-IT Expert',
        '/termeni-si-conditii/' => 'Termeni de utilizare și cereri de ofertă | CAB-IT Expert',
        '/portofoliu/g-trots-platforma-service-magazin-automatizari/' => 'G-Trots | Magazin online și automatizări de service',
        '/portofoliu/reparatii-calculatoare-bucuresti/' => 'Website și SEO pentru Reparații Calculatoare București',
        '/portofoliu/arra-events-by-monica-trif/' => 'Website de evenimente și WhatsApp pentru ARRA Events',
        '/portofoliu/ify-ro/' => 'IFY.ro | Magazin online pentru produse printate 3D',
        '/portofoliu/traffic-restaurant/' => 'Traffic Restaurant & Lounge | Website, SEO și Google Ads',
        '/portofoliu/spalatoria-ozana/' => 'Spălătoria Ozana | Website și SEO local în București',
        '/portofoliu/bilka-sistem/' => 'Bilka Sistem | Audit SEO și campanii Google Ads cu CAB-IT',
    ];
}

function cabit_buyer_descriptions(): array
{
    return [
        '/' => 'CAB-IT Expert creează site-uri și magazine online, conectează CRM-uri și optimizează vizibilitatea în Google. Vezi proiectele și cere o ofertă pentru firma ta.',
        '/despre-noi/' => 'Cunoaște echipa CAB-IT Expert din București. Află cine lucrează la website, magazin și promovare, vezi proiectele livrate și discută direct cu noi.',
        '/servicii/seo/' => 'Vrei să fii găsit în Google și în răspunsurile AI? Analizăm paginile, sursele și cererile primite. Compară tarifele SEO și cere un plan pentru site.',
        '/servicii/reclame-platite/' => 'Vrei campanii Google Ads, Facebook sau Instagram? Compară costul pe cerere, separă administrarea de bugetul media și cere un plan pentru firma ta.',
        '/servicii/social-media/' => 'Ai nevoie de administrare pentru Facebook, Instagram sau TikTok? Vezi cum alegem temele și cum aprobăm postările. Cere un calendar pentru firma ta.',
        '/servicii/integrari-digitale/' => 'Conectează site-ul la CRM, automatizează rapoarte Excel sau instalează CAB AI pentru clienți. Încearcă exemplele și cere o ofertă pentru procesul tău.',
        '/preturi/' => 'Cât costă un site, un magazin online sau un abonament SEO? Compară tarifele de pornire cu proiectele la comandă și cere o estimare pentru firma ta.',
        '/resurse/' => 'Compară ofertele pentru site, verifică încasările în Excel și testează programările CAB AI. Descarcă fișele de lucru gratuite pentru echipa ta.',
        '/resurse/cereri-duplicate-crm/' => 'Simulează trimiterea aceleiași comenzi de două ori în CRM. Verifică dacă stocul scade o singură dată și cere o integrare pentru magazinul tău.',
        '/resurse/programari-cab-ai/' => 'Încearcă o programare cu CAB AI. Alege serviciul, compară orele disponibile în funcție de durată și discută cu echipa despre calendarul firmei tale.',
        '/resurse/reconciliere-excel/' => 'Compară încasările cu lista comenzilor după identificator. Găsește plățile lipsă sau dublate și vezi cum poți automatiza verificarea în Excel.',
        '/termeni-si-conditii/' => 'Consultă condițiile de utilizare a site-ului CAB-IT Expert, regulile pentru solicitarea unei oferte și datele de contact pentru întrebări despre servicii.',
        '/blog/arhiva/' => 'Caută în arhiva de ghiduri CAB-IT despre alegerea unui site, SEO, promovare și automatizări. Compară alternativele înainte să ceri o ofertă pentru firmă.',
        '/portofoliu/alin-bughius/' => 'Vezi cum proiectul AlinBughius.ro leagă programările online de calendar și CRM. Descoperă cum funcționează soluția și cere o ofertă pentru afacerea ta.',
        '/portofoliu/maison-bebe/' => 'Explorează magazinul Maison Bébé realizat de CAB-IT Expert. Vezi cum sunt prezentate produsele și cere o ofertă pentru propriul tău magazin online.',
        '/portofoliu/bilka-sistem/' => 'Vezi cum am abordat auditul SEO și campaniile Google Ads în proiectul Bilka Sistem. Consultă studiul de caz și cere o analiză pentru compania ta.',
    ];
}

/** The third value is an observable deliverable, not an estimate of sales. */
function cabit_buyer_services(): array
{
    return [
        'creare-site-web'=>['Creare site de prezentare','Pentru firma care trimite mereu aceleași explicații prin telefon.', 'Clientul vede ce oferi și îți trimite o cerere din pagina serviciului.'],
        'creare-magazin-online'=>['Creare magazin online','Pentru comercianții care vor să preia comenzi fără să reintroducă datele.', 'Verificăm împreună produsul, plata, livrarea și confirmarea unei comenzi de test.'],
        'seo'=>['Optimizare SEO, GEO și AEO','Pentru firmele găsite după nume, dar greu de găsit după serviciu.', 'Alegem interogările de cumpărare, îmbunătățim pagina potrivită și urmărim cererile venite din căutare.'],
        'seo-local'=>['SEO local și Google Maps','Pentru echipe care primesc clienți sau se deplasează într-o zonă definită.', 'Corelăm serviciile, aria de lucru și datele de contact din pagină cu profilul Google.'],
        'reclame-platite'=>['Google Ads și Social Ads','Pentru firme care vor să afle ce campanii aduc cereri potrivite.', 'Separăm bugetul media de administrare și legăm fiecare formular confirmat de campania sa.'],
        'social-media'=>['Administrare social media','Pentru o echipă care are proiecte de arătat, dar nu are timp să publice constant.', 'Pregătim un calendar, stabilim cine aprobă materialele și urmărim conversațiile pornite din postări.'],
        'integrari-digitale'=>['Aplicații web, CRM, automatizări și agenți AI','Pentru echipe care copiază aceleași date între e-mail, Excel și CRM.', 'Testăm un flux complet, inclusiv ce se întâmplă dacă o comandă se repetă sau lipsește o informație.'],
        'analiza-digitala'=>['Analiză digitală și GA4','Pentru firme care văd trafic în rapoarte, dar nu pot identifica sursa solicitărilor.', 'Verificăm traseul unei cereri și separăm apăsarea unui buton de confirmarea formularului.'],
        'optimizare-conversii'=>['Optimizarea conversiilor','Pentru magazine și site-uri unde vizitatorii încep o comandă sau o cerere și se opresc.', 'Identificăm pasul cu pierderi și comparăm cererile acceptate înainte și după modificare.'],
    ];
}

function cabit_purchase_questions(array $prices): array
{
    $web = cabit_buyer_price($prices, 'website');
    $shop = cabit_buyer_price($prices, 'shop');
    return [
        'price'=>['Cât costă un site de prezentare sau un magazin online?',
            "Pentru un site de prezentare, tariful este $web. Pentru un magazin cu până la 100 de produse, tariful este $shop. Stabilim oferta după ce verificăm numărul de pagini, metodele de plată, livrarea și integrările necesare."],
        'search'=>['Ce diferență este între SEO, GEO și AEO?',
            'SEO ajută motoarele de căutare să descopere și să înțeleagă paginile. AEO organizează răspunsurile la întrebările clienților. GEO urmărește cât de ușor pot sistemele generative identifica și cita informații verificabile despre firmă. Măsurăm separat clicurile, citările observate și cererile primite.'],
        'ai'=>['Ce automatizări implementați și ce face CAB AI?',
            'Conectăm formulare cu CRM-ul, centralizăm rapoarte Excel și automatizăm preluarea comenzilor. CAB AI este platforma noastră de asistenți pentru site. Asistentul poate răspunde din documentele firmei, recomanda produse din catalog și ajuta la programări. Stabilim împreună când discuția ajunge la un coleg.'],
        'ads'=>['Cum lucrăm împreună pentru Google Ads și Social Ads?',
            'Pornim de la oferta pe care vrei să o promovezi și de la profilul clientului potrivit. Alegem canalul, stabilim separat bugetul pentru reclame și costul administrării, apoi verificăm pagina de destinație. După lansare comparăm costul solicitărilor cu numărul de clienți confirmați de echipa ta.'],
        'country'=>['Lucrați doar în București sau în toată România?',
            'Lucrăm cu firme din toată România. Putem discuta proiectul online, împărți implementarea în etape și verifica împreună fiecare livrabil. Dacă preferi o întâlnire în București, o programăm în avans la punctul de întâlnire din Intrarea Humulești 6A, în sectorul 5.'],
    ];
}
