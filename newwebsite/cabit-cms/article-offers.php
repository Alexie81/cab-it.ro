<?php
declare(strict_types=1);

/**
 * Curated article intent. Each entry supplies the quote key, question and scope.
 * Optional fourth value points to a public example for the same kind of project.
 * Review against Search Console periodically. Do not infer the offer from a keyword alone.
 */
$offers = [
    'website-pentru-servicii-cu-preturi-afisate-website-servicii-preturi-afisate' => [
        'website', 'Vrei să afișezi prețurile pe site?',
        'Îți organizăm serviciile în pachete ușor de comparat și legăm fiecare preț de o cerere de ofertă.',
    ],
    'cat-costa-seo-in-romania-in-2026' => [
        'seo', 'Cât ar costa SEO pentru site-ul tău?',
        'Trimite-ne adresa site-ului. Îți propunem un buget lunar și îți arătăm ce lucrări include, de la optimizări tehnice la conținut.',
    ],
    'seo-local-bucuresti-pret-strategie' => [
        'seo-local', 'Vrei mai multe cereri din București?',
        'Corelăm profilul din Google Maps cu paginile serviciilor tale și urmărim apelurile și cererile din zonele în care lucrezi.',
    ],
    'administrare-google-ads-pret-ce-include' => [
        'promovare', 'Ce buget îți trebuie pentru Google Ads?',
        'Pornim de la ce vinzi și unde livrezi. În ofertă vezi separat bugetul pentru reclame, costul administrării și cum măsurăm cererile.',
    ],
    'realizare-site-web-profesional-realizare-site-web-profesional' => [
        'website', 'Pregătești un site pentru firma ta?',
        'Îți propunem structura paginilor, funcțiile de care ai nevoie și un cost de lansare. Vezi din ofertă ce poți administra singur.',
    ],
    'refacere-site-redesign-pret-seo-migrare' => [
        'redesign', 'Vrei să refaci site-ul și să păstrezi paginile care atrag clienți?',
        'Verificăm ce adrese aduc trafic și includem în ofertă designul nou, migrarea conținutului și verificarea redirecționărilor.',
    ],
    'plata-card-apare-neconfirmata-magazin-online' => [
        'magazin-online', 'Administrezi un magazin cu plăți neconfirmate?',
        'Verificăm legătura dintre magazin și procesatorul de plăți, actualizarea comenzilor și mesajele pe care le primesc clienții.',
    ],
    'agentie-web-design-dorohoi-restaurante-si-cafenele' => [
        'restaurant', 'Ai un restaurant sau o cafenea în Dorohoi?',
        'Construim un site cu meniu ușor de actualizat, indicații de orientare și rezervări direct de pe telefon.', 'uncle-shu',
    ],
    'audit-seo-profesional-pret-ce-include' => [
        'audit-seo', 'Ce probleme SEO merită rezolvate întâi?',
        'Cere un audit pentru site-ul tău. Primești exemple de pagini afectate, recomandări în ordinea priorității și o estimare pentru implementare.',
    ],
    'geo-vs-aeo-vs-seo-ce-este-real-si-ce-este-marketing' => [
        'audit-seo', 'Cum apare firma ta în căutări și răspunsuri AI?',
        'Verificăm cum sunt descrise serviciile tale și unde lipsesc informații. Îți propunem modificări concrete pentru paginile importante.',
    ],
    'stoc-furnizor-disponibil-cand-confirmi' => [
        'magazin-online', 'Vinzi produse din stocul furnizorilor?',
        'Conectăm magazinul tău la datele de stoc și afișăm termene de livrare în funcție de disponibilitatea fiecărui produs.',
    ],
    'creare-site-firma-curatenie' => [
        'website-local', 'Vrei cereri de ofertă pentru firma de curățenie?',
        'Prezentăm serviciile pe zone și construim un formular care îți spune din prima ce suprafață, tip de spațiu și frecvență dorește clientul.',
    ],
    'ridicare-doua-magazine-acelasi-cos' => [
        'magazin-online', 'Clienții tăi ridică produsele din mai multe locații?',
        'Adaptăm coșul de cumpărături la stocul fiecărui punct de ridicare și arătăm clientului unde și când își primește produsele.',
    ],
    'calendar-programari-sala-personal-resurse' => [
        'programari', 'Vrei rezervări online fără suprapuneri?',
        'Legăm programul echipei de disponibilitatea sălilor și a echipamentelor, astfel încât clientul să vadă doar orele libere.', 'alin-bughius',
    ],
    'web-design-vs-dezvoltare-web-diferente-si-roluri' => [
        'website', 'Ai nevoie de design și dezvoltare pentru site?',
        'Planificăm împreună paginile și funcțiile. Primești o ofertă în care vezi ce ține de design, programare și lansare.',
    ],
    'google-ads-pentru-firme-mici-structura-cu-buget-limitat' => [
        'promovare', 'Cu ce campanie merită să începi?',
        'Alegem împreună serviciul prioritar și zona de promovare, apoi urmărim cât te costă fiecare cerere primită prin Google Ads.',
    ],
    'automatizare-verificare-factura-comanda-receptie' => [
        'automatizare', 'Încă verifici facturile rând cu rând?',
        'Conectăm facturile la comenzi și recepții. Echipa ta vede diferențele de preț și cantitate înainte de aprobare.',
    ],
    'canibalizare-seo-cum-o-identifici-si-o-repari' => [
        'audit-seo', 'Două pagini concurează pentru aceeași căutare?',
        'Analizăm datele din Search Console și îți arătăm ce pagini să păstrezi, să diferențiezi sau să unești.',
    ],
    'buget-promovare-dupa-creare-website-primele-90-zile' => [
        'promovare', 'Cât investești în promovare după lansare?',
        'Construim un plan pentru primele 90 de zile, cu buget pe canal și criterii clare pentru a decide ce campanii continui.',
    ],
    'cat-costa-un-site-web-profesional' => [
        'website', 'Cât ar costa site-ul tău?',
        'Spune-ne ce vinzi și ce trebuie să poată face vizitatorii. Separăm în ofertă costul lansării de cheltuielile recurente.',
    ],
    'ce-este-google-search-console-si-ce-informatii-iti-ofera-despre-site-pe-care-ga4-nu-le-poate-arata' => [
        'analiza', 'Ce pagini aduc clienți din Google?',
        'Punem alături datele din Search Console și GA4. Vezi ce pagini atrag vizite și unde se transformă acestea în cereri.',
    ],
    'heatmap-pe-website-ce-poti-afla-si-ce-concluzii-sunt-periculos-de-tras' => [
        'conversii', 'Ai trafic, dar primești puține cereri?',
        'Analizăm cum folosesc vizitatorii pagina și îți propunem teste pentru formular, ofertă și butoanele de contact.',
    ],
    'seo-google-maps-cum-optimizezi-profilul-local-pas-cu-pas' => [
        'seo-local', 'Vrei să te găsească mai ușor clienții din zonă?',
        'Verificăm profilul din Google Maps, informațiile de contact și paginile locale. Îți arătăm ce poți îmbunătăți pentru fiecare sediu.',
    ],
    'automatizare-alerte-autorizatii-documente-expira' => [
        'automatizare', 'Cine urmărește termenele documentelor tale?',
        'Construim un registru cu responsabili și alerte automate înainte de expirare. Tu alegi când și cui îi trimitem notificările.',
    ],
    'ce-este-mpn-in-merchant-center-si-cand-trebuie-trimis-pentru-produsele-tale' => [
        'magazin-online', 'Ai produse respinse în Merchant Center?',
        'Verificăm identificatorii produselor și corectăm datele pe care magazinul le trimite către Google.',
    ],
    'pregatire-fise-produse-decembrie-catalog-ianuarie' => [
        'magazin-online', 'Pregătești un catalog nou pentru magazin?',
        'Organizăm variantele, atributele și imaginile și configurăm importul pentru ca echipa ta să poată actualiza produsele în loturi.',
    ],
    'disaster-recovery-pentru-website-rto-si-rpo-explicate-pentru-o-firma-mica' => [
        'tehnic', 'Cum repornești site-ul după o întrerupere?',
        'Stabilim ce trebuie salvat, verificăm copiile de siguranță și planificăm un test de restaurare pentru site-ul firmei.',
    ],
    'cos-produse-stoc-si-la-comanda-termene' => [
        'magazin-online', 'Vinzi atât din stoc, cât și la comandă?',
        'Configurăm termenele pe produs și opțiunile de expediere separată, ca oamenii să știe înainte de plată când ajunge fiecare colet.',
    ],
    'cpc-manual-sau-maximizarea-conversiilor' => [
        'promovare', 'Ce strategie de licitare se potrivește campaniei tale?',
        'Verificăm conversiile înregistrate și costul pe cerere înainte să alegem cum alocăm bugetul Google Ads.',
    ],
    'site-web-pentru-pfa-sau-microfirma-site-web-pentru-pfa' => [
        'website', 'Lansezi un site pentru PFA sau microfirmă?',
        'Pornim de la serviciile pe care le vinzi și alegem paginile esențiale pentru o primă versiune, cu un cost clar de lansare.',
    ],
    'automatizare-evidenta-scule-imprumutate' => [
        'automatizare', 'Vrei să știi la cine este fiecare unealtă?',
        'Construim un registru de predare și retur în care echipa vede ce scule sunt disponibile și ce împrumuturi au depășit termenul.',
    ],
    'website-pentru-instalator-cum-construiesti-pagini-pentru-urgente-lucrari-planificate-si-zone' => [
        'website-local', 'Vrei să fii sunat pentru lucrări în zona ta?',
        'Facem un site cu apel direct pentru urgențe și cereri de estimare pentru lucrările planificate, grupate pe localități.',
    ],
    'studii-de-caz-pe-website-studii-de-caz-website' => [
        'website', 'Vrei să câștigi clienți prin proiectele deja realizate?',
        'Construim un portofoliu care arată problema clientului, soluția și rezultatele pe care le poți documenta.',
    ],
    'promovare-online-sebis-firme-de-transport-si-logistica' => [
        'promovare', 'Cauți clienți pentru rutele tale de transport?',
        'Pregătim campanii pentru zonele deservite și un formular de ofertare care colectează ruta, tipul mărfii și data transportului.',
    ],
    'lead-scoring-in-crm' => [
        'crm', 'Ce cereri ar trebui să preia echipa întâi?',
        'Configurăm în CRM criteriile de prioritizare și distribuim cererile către colegii potriviți, cu termene de răspuns.', 'gshop-app-crm-service',
    ],
    'creare-magazin-online-metru-suprafata' => [
        'magazin-online', 'Vinzi la metru liniar sau la metru pătrat?',
        'Construim un calculator de preț care ține cont de dimensiuni, rotunjiri și cantitatea minimă pe care o poți livra.',
    ],
    'creare-website-design-figma-firma-dezvoltare' => [
        'website', 'Ai designul în Figma și cauți o echipă de dezvoltare?',
        'Estimăm implementarea pe baza ecranelor tale și includem adaptarea pentru mobil, administrarea conținutului și testarea înainte de lansare.',
    ],
    'ctr-in-search-console-cand-este-mic-din-cauza-snippetului-si-cand-este-mic-din-cauza-intentiei' => [
        'audit-seo', 'Paginile apar în Google, dar primesc puține clicuri?',
        'Comparăm căutările reale cu titlurile și conținutul paginilor, apoi alegem ce modificări merită testate întâi.',
    ],
    'security-headers-pentru-website-ce-merita-implementat-si-cum-le-testezi' => [
        'tehnic', 'Ai nevoie de o verificare tehnică a site-ului?',
        'Verificăm configurația antetelor de securitate și testăm compatibilitatea cu formularele și integrările pe care le folosești.',
    ],
    'website-pentru-acoperisuri-fotografii-de-proiect-estimari-si-filtre-pentru-leaduri-serioase' => [
        'website-local', 'Vrei cereri mai clare pentru lucrări de acoperiș?',
        'Prezentăm lucrările tale prin fotografii și pregătim un formular în care clienții pot indica zona, suprafața și tipul de intervenție.',
    ],
    'ssr-versus-csr-ce-inseamna-pentru-seo-viteza-si-experienta-utilizatorului' => [
        'audit-seo', 'Google vede conținutul aplicației tale web?',
        'Comparăm HTML-ul inițial cu pagina afișată în browser și identificăm ce informații importante depind de JavaScript.',
    ],
    'creare-website-automatizari-lead-oferta-factura' => [
        'automatizare', 'Câte cereri copiezi manual din site în CRM?',
        'Conectăm formularul cu aplicația ta de vânzări. Fiecare solicitare ajunge la un coleg, iar oferta și factura pornesc din datele deja verificate.', 'gshop-app-crm-service',
    ],
    'meniu-digital-alergeni-qr-versiuni' => [
        'restaurant', 'Vrei un meniu QR pe care îl poți actualiza singur?',
        'Construim meniul localului pe site, cu categorii, prețuri și informațiile despre ingrediente pe care le validează echipa ta.', 'uncle-shu',
    ],
    'cereri-website-concediu-predare-echipa-ianuarie' => [
        'automatizare', 'Cine preia cererile când echipa e în concediu?',
        'Legăm formularele de calendarul echipei și direcționăm solicitările către colegul disponibil, cu confirmare pentru client.',
    ],
    'chatgpt-ads-romania-test-firma-servicii' => [
        'promovare', 'Vrei să afli dacă merită un nou canal de promovare?',
        'Verificăm disponibilitatea pentru firma ta și stabilim înainte de test un buget maxim, ce înseamnă o cerere relevantă și când oprim campania.',
    ],
    'sincronizare-stoc-magazin-online-emag-erp' => [
        'automatizare', 'Stocul din magazin diferă de cel de pe eMAG?',
        'Conectăm magazinul, platforma de vânzare și ERP-ul. Stabilim când se rezervă produsele și cum se corectează diferențele de stoc.',
    ],
    'prototip-platit-inainte-dezvoltare-portal' => [
        'website', 'Vrei să testezi portalul înainte să plătești dezvoltarea completă?',
        'Alegem împreună un flux esențial, construim un prototip interactiv și definim ce trebuie să poată face utilizatorii înainte să trecem la dezvoltare.',
    ],
    'programare-sau-rezervare-in-ga4-ce-eveniment-urmaresti-pe-un-website-de-servicii' => [
        'analiza', 'Câte rezervări confirmate îți aduce site-ul?',
        'Configurăm măsurarea în GA4 și testăm o programare de la alegerea orei până la confirmarea din calendar.',
    ],
    'integrarea-erp-cu-magazinul-online-ce-date-trebuie-sa-circule-si-cine-ramane-sursa-de-adevar' => [
        'automatizare', 'Vrei să conectezi magazinul online la ERP?',
        'Stabilim de unde vin prețurile și stocurile, apoi legăm comenzile, facturile și retururile de sistemul folosit de echipă.',
    ],
    'redesign-website-buzau-saloane-si-barbershop-uri' => [
        'programari', 'Ai un salon în Buzău și pierzi programări pe mobil?',
        'Refacem traseul de la alegerea serviciului la confirmarea orei, ținând cont de programul fiecărui specialist.', 'alin-bughius',
    ],
    'crm-service-modificari-simultane-tehnicieni' => [
        'crm', 'Se suprascriu modificările din fișele de service?',
        'Construim un CRM care păstrează istoricul intervențiilor și avertizează tehnicienii când lucrează pe aceeași fișă.', 'gshop-app-crm-service',
    ],
    'agentie-seo-bucuresti-servicii-oferta' => [
        'seo', 'Cauți o echipă SEO pentru firma ta din București?',
        'Trimite-ne site-ul și serviciile prioritare. Îți explicăm ce putem implementa, cum verificăm rezultatele și cât costă colaborarea.',
    ],
    'ga4-vs-bigquery-de-ce-aceleasi-date-pot-arata-diferit-dupa-export' => [
        'analiza', 'GA4 și BigQuery îți arată rezultate diferite?',
        'Comparăm aceeași perioadă, definiție a conversiei și sursă de date. Îți arătăm ce diferențe țin de raportare și ce trebuie corectat.',
    ],
    'quality-score-google-ads' => [
        'promovare', 'Ce poți îmbunătăți în campaniile Google Ads?',
        'Analizăm căutările, anunțurile și pagina de destinație împreună cu prețul plătit pentru o cerere relevantă.',
    ],
    'redesign-website-barlad-firme-de-curatenie-profesionala' => [
        'redesign', 'Refaci site-ul firmei de curățenie din Bârlad?',
        'Păstrăm paginile care atrag cereri și simplificăm estimarea pentru apartamente, birouri și abonamente recurente.',
    ],
    'search-query-mining-in-google-ads-cum-transformi-termenii-reali-in-decizii-de-campanie-si-continut' => [
        'promovare', 'Plătești pentru căutări care nu aduc clienți?',
        'Grupăm termenii reali din cont după intenție, propunem excluderi și alegem paginile potrivite pentru căutările care aduc cereri.',
    ],
    'portal-wholesale-preturi-diferite-moq-si-aprobarea-conturilor-b2b' => [
        'magazin-online', 'Clienții tăi B2B comandă încă prin email?',
        'Configurăm conturi aprobate, liste de prețuri pe client, cantități minime și comenzi repetate direct din portal.',
    ],
    'creare-website-turda-saloane-si-barbershop-uri' => [
        'programari', 'Vrei programări online pentru salonul tău din Turda?',
        'Construim un site cu servicii, tarife și ore disponibile pentru fiecare membru al echipei.', 'alin-bughius',
    ],
    'email-profesional-pe-domeniu' => [
        'tehnic', 'Vrei adrese de email pe domeniul firmei?',
        'Verificăm domeniul și serviciul de email, planificăm mutarea conturilor și testăm trimiterea și primirea mesajelor.',
    ],
    'promovare-online-harlau-distribuitori-si-companii-en-gros' => [
        'promovare', 'Cauți parteneri de distribuție pentru firma din Hârlău?',
        'Pregătim campanii și pagini de ofertare care explică volumele minime, zonele livrate și condițiile de colaborare.',
    ],
    'cms-headless-pentru-firme' => [
        'website', 'Merită un CMS headless pentru proiectul tău?',
        'Comparăm administrarea, publicarea pe mai multe canale și costurile de întreținere pentru două variante de implementare.',
    ],
    'redesign-inainte-google-ads-ce-repari' => [
        'conversii', 'Pregătești site-ul pentru Google Ads?',
        'Verificăm pagina de destinație, formularul și măsurarea cererilor. Îți arătăm ce merită reparat înainte de a investi în trafic.',
    ],
    'cum-instalezi-google-analytics-4-pe-un-website-si-cum-verifici-ca-masoara-utilizatorii-reali' => [
        'analiza', 'Vrei să știi ce campanii îți aduc cereri reale?',
        'Configurăm GA4 și testăm formularele, apelurile și comenzile. Îți arătăm unde verifici fiecare rezultat după lansare.',
    ],
    'cum-alegi-o-agentie-google-ads-criterii-si-livrabile' => [
        'promovare', 'Compari agenții pentru Google Ads?',
        'Îți prezentăm un plan de campanie cu buget media, onorariu de administrare și indicatori pentru raportul lunar.',
    ],
    'site-custom-vs-wordpress-in-2026-avantaje-si-riscuri' => [
        'website', 'WordPress sau dezvoltare personalizată pentru firma ta?',
        'Comparăm opțiunile pe baza funcțiilor, integrărilor și bugetului tău. Vezi cât costă lansarea și ce presupune întreținerea.',
    ],
    'firma-creare-site-web-cum-alegi-oferta' => [
        'website', 'Vrei o ofertă pe care să o poți compara ușor?',
        'Îți detaliem separat paginile, funcțiile, termenele, costurile recurente și ce primești la predarea site-ului.',
    ],
    'promovare-online-romania-canale-potrivite' => [
        'promovare', 'Unde merită să investești în promovare?',
        'Pornim de la clienții pe care îi cauți, marja pe vânzare și bugetul disponibil. Alegem împreună un prim canal și un criteriu de evaluare.',
    ],
    'mentenanta-website-ce-include-si-cat-costa' => [
        'tehnic', 'Cine se ocupă de site după lansare?',
        'Stabilim ce actualizări, copii de siguranță și verificări intră în mentenanță și cum se estimează intervențiile suplimentare.',
    ],
    'creare-site-web-pentru-firme' => [
        'website', 'Ai nevoie de un site care să aducă cereri de ofertă?',
        'Prezentăm serviciile, lucrările și tarifele firmei și construim un traseu simplu de la prima vizită la o discuție cu echipa ta.',
    ],
    'creare-site-web-seo-inclus-fundatie-organica' => [
        'website', 'Vrei un site pregătit pentru căutările din Google?',
        'Includem în ofertă structura paginilor, verificările de indexare și măsurarea rezultatelor. Separăm lucrările de lansare de optimizarea lunară.',
    ],
    'seo-local-campina-firme-de-transport-si-logistica' => [
        'seo-local', 'Vrei cereri de transport din zona Câmpina?',
        'Corelăm serviciile de transport și rutele deservite cu profilul firmei și paginile locale de pe site.',
    ],
    'creare-magazin-online-florarie-livrare-programata' => [
        'magazin-online', 'Vrei să primești comenzi online pentru florărie?',
        'Configurăm buchetele, mesajele cadou, zonele de livrare și intervalele pe care echipa ta le poate onora.',
    ],
    'bundle-in-merchant-center-cand-un-pachet-este-bundle-si-cand-este-doar-multipack' => [
        'magazin-online', 'Vinzi seturi de produse în Google Shopping?',
        'Verificăm cum sunt definite pachetele în magazin și corectăm datele trimise către Merchant Center.',
    ],
    'calificarea-leadurilor-cu-ai-ce-poate-automatiza-si-ce-intrebari-trebuie-lasate-omului' => [
        'automatizare', 'Vrei să triezi mai repede solicitările de ofertă?',
        'Automatizăm extragerea informațiilor din cereri, cu verificare umană pentru deciziile comerciale și cazurile neclare.',
    ],
    'programari-online-pe-website' => [
        'programari', 'Clienții tăi pot rezerva direct pe site?',
        'Integrăm calendarul echipei, confirmările și reprogramările, astfel încât clientul să poată alege un interval disponibil.', 'alin-bughius',
    ],
    'curier-respinge-colet-supradimensionat-dupa-plata' => [
        'magazin-online', 'Vinzi produse voluminoase și afli prea târziu costul livrării?',
        'Calculăm opțiunile de transport pe baza dimensiunilor coletului și a regulilor curierilor înainte ca un client să plătească.',
    ],
    'redesign-checkout-magazin-online-redesign-checkout-magazin-online' => [
        'conversii', 'Clienții adaugă produse în coș și pleacă înainte de plată?',
        'Verificăm formularul pe mobil, livrarea și erorile de plată. Îți propunem modificări pe care le putem măsura în comenzi finalizate.',
    ],
    'google-ads-corectare-vanzare-anulata-ramburs-partial' => [
        'promovare', 'Google Ads include în rezultate și comenzi anulate?',
        'Verificăm legătura dintre comenzile din magazin și conversiile raportate. Stabilim cum se actualizează valorile după anulări și retururi.',
    ],
    'website-restaurante-si-cafenele-victoria' => [
        'restaurant', 'Ai un restaurant sau o cafenea în Victoria?',
        'Îți pregătim un site cu meniu actualizabil, program, hartă și acces direct la rezervări de pe telefon.', 'uncle-shu',
    ],
    'log-file-analysis-pentru-seo-ce-poti-afla-din-vizitele-googlebot-pe-un-site-mare' => [
        'audit-seo', 'Ce pagini vizitează Googlebot pe site-ul tău?',
        'Comparăm jurnalele serverului cu sitemap-ul și datele din Search Console și identificăm paginile importante greu de descoperit.',
    ],
    'promovare-pe-google-campanii-care-aduc-clienti' => [
        'promovare', 'Vrei să promovezi un serviciu pe Google?',
        'Alegem căutările relevante, pregătim pagina de destinație și urmărim cât costă apelurile și cererile de ofertă.',
    ],
    'creare-site-prezentare-pret-ce-include-oferta' => [
        'website', 'Ce intră în prețul site-ului tău de prezentare?',
        'Spune-ne ce pagini, texte și fotografii ai deja. Separăm în ofertă costul pachetului standard de funcțiile și materialele suplimentare.',
    ],
];

return $offers + (require __DIR__.'/article-topic-offers.php')
    + (require __DIR__.'/article-local-offers.php');
