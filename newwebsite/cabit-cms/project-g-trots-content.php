<?php
declare(strict_types=1);

function cms_gtrots_project_record(): array
{
    return [
        'title' => 'G-Trots',
        'seo_title' => 'G-Trots: service, magazin online și automatizări',
        'meta_description' => 'Studiu de caz G-Trots: website, shop și aplicații desktop/mobile pentru service, stocuri, comenzi, facturi, documente, rapoarte și automatizări.',
        'slug' => 'g-trots-platforma-service-magazin-automatizari',
        'objective' => <<<'HTML'
<p><strong>G-Trots</strong> este cel mai amplu proiect realizat până în prezent în cadrul CAB-IT Expert, atât prin numărul de componente dezvoltate, cât și prin volumul de automatizări, date, documente, rapoarte și fluxuri operaționale reunite în aceeași infrastructură. Proiectul nu a pornit de la ideea unui website separat de activitatea firmei, ci de la nevoia de a construi un ecosistem digital complet pentru un business care combină service-ul de trotinete și scutere electrice cu un magazin online de piese, accesorii și vehicule.</p>
<p>Obiectivul principal a fost ca website-ul public, magazinul online, activitatea de service și administrarea internă să lucreze pe aceleași date. Un produs publicat în shop trebuie să poată fi urmărit în catalog și în stoc. O comandă trebuie să ajungă în aplicația de administrare. O trotinetă intrată în service trebuie să aibă client, fișă de intrare, diagnostic, deviz, intervenții, piese utilizate, documente și fișă de ieșire. O factură, o încasare, o achiziție sau un retur trebuie să poată fi regăsite în rapoartele potrivite, fără reconstruirea manuală a istoricului din conversații, foi și aplicații fără legătură între ele.</p>
<p>Am proiectat soluția pentru utilizare din birou, din atelier și din deplasare. Aplicațiile G-Trots sunt instalabile pe desktop și mobil, iar utilizatorii autorizați pot accesa sistemul de oriunde există o conexiune sigură la internet. Interfața se adaptează dispozitivului, dar logica rămâne aceeași: service-ul și shop-ul sunt două module ale aceluiași produs, nu două proiecte care schimbă date între ele prin importuri ocazionale.</p>
<p>În paralel cu dezvoltarea produsului, obiectivul de vizibilitate organică a fost tratat la o scară neobișnuit de mare. Ecosistemul public G-Trots are aproximativ <strong>23.000 de pagini</strong>, dintre care 20.000 sunt articole SEO despre probleme, simptome, modele, componente și situații întâlnite la trotinete și scutere electrice. Fiecare temă este explicată pe înțelesul utilizatorului, cu context tehnic, cauze posibile, verificări și pași următori, astfel încât strategia să acopere căutările lungi și foarte specifice fără să reducă textele la repetiții artificiale de cuvinte cheie.</p>
<p>Scopul comercial al studiului de caz este la fel de important: să arate concret ce poate construi CAB IT EXPERT SRL pentru o firmă care nu mai vrea un website, un CRM, un program de gestiune și un sistem de service administrate separat. G-Trots demonstrează cum pot fi proiectate împreună experiența publică, aplicațiile interne, automatizările, infrastructura, raportarea și strategia SEO.</p>
HTML,
        'work_done' => <<<'HTML'
<p>Am construit o platformă custom cu două suprafețe publice — service și magazin online — și un sistem operațional disponibil ca aplicație desktop și mobilă. Website-ul prezintă serviciile pentru trotinete și scutere electrice, problemele reparate, procesul de diagnostic, aria București–Ilfov, ghidurile și canalele de contact. Shop-ul publică un catalog amplu de piese, componente, accesorii și vehicule, cu căutare, filtre, compatibilități, stocuri, cont client, favorite, coș și checkout.</p>
<p>În spatele experienței publice am realizat modulele care permit controlul activității dintr-un singur loc:</p>
<ul>
<li><strong>CRM și clienți</strong>: date de contact, căutare, istoric, statusuri, comenzi și documente asociate;</li>
<li><strong>service</strong>: fișe de intrare, constatare, diagnostic, devize, acorduri, atribuirea lucrărilor, piese utilizate, statusuri și fișe de ieșire;</li>
<li><strong>shop</strong>: produse, categorii, producători, mărci și compatibilități, prețuri, reduceri și conținutul catalogului;</li>
<li><strong>comenzi și livrări</strong>: preluarea comenzilor online, statusuri, clienți, plăți, pregătire și informații de livrare;</li>
<li><strong>stoc și achiziții</strong>: intrări, NIR-uri, furnizori, surse de aprovizionare, costuri și disponibilitate;</li>
<li><strong>facturare și documente</strong>: configurarea datelor de facturare, documente emise, PDF-uri și legătura cu operațiunea care le-a generat;</li>
<li><strong>automatizări de email</strong>: mesaje declanșate de evenimente importante din shop sau service, cu reguli și șabloane controlate;</li>
<li><strong>rapoarte</strong>: încasări, retururi, sume de încasat, comenzi, achiziții, costul mărfii vândute, profit și evoluție în timp;</li>
<li><strong>roluri și acces</strong>: separarea permisiunilor pentru administrare, service, shop și responsabilități specifice;</li>
<li><strong>temă light/dark și design responsive</strong>: aceeași logică pe monitor, laptop, tabletă și telefon.</li>
</ul>
<p>Am legat website-ul de aplicații astfel încât operațiunile să poată porni din acțiunea clientului și să continue în sistemul intern. Un produs, o comandă sau o fișă nu este o informație izolată, ci o entitate cu relații clare. Această arhitectură reduce introducerea repetată a datelor și permite urmărirea traseului de la catalog și comandă până la stoc, factură, plată și raport.</p>
<p>Pe partea de infrastructură am tratat sincronizarea, generarea documentelor, actualizarea catalogului, validarea datelor și procesele automate ca părți ale produsului. Aplicația desktop oferă spațiu pentru tabele, grafice și administrare intensivă, iar aplicația mobilă păstrează indicatorii și acțiunile esențiale pentru folosirea rapidă din atelier sau din afara sediului. Ambele accesează aceeași sursă operațională, în limitele drepturilor utilizatorului.</p>
<p>Pentru SEO am construit o arhitectură editorială cu 20.000 de articole, 478 de huburi tematice și mii de pagini comerciale și de catalog. Sitemapurile sunt împărțite pe tipuri și volume, iar website-ul publică resurse pentru crawlere clasice și pentru sisteme AI compatibile: robots.txt, sitemap index, llms.txt, llms-full.txt, agents.md și cataloage de produse accesibile mașinilor. Strategia acoperă întrebări despre simptome, coduri de eroare, baterii, controllere, frâne, anvelope, încărcare, autonomie, mărci și modele, fără să promită că un articol poate înlocui diagnosticul fizic.</p>
HTML,
        'results' => <<<'HTML'
<p>Rezultatul este un ecosistem digital unitar în care website-ul, shop-ul, aplicația desktop și aplicația mobilă susțin aceeași afacere. Clientul vede serviciile, caută o piesă, verifică disponibilitatea, creează un cont sau plasează o comandă; echipa preia informația în aplicație, administrează stocul, documentele, livrarea și raportarea. În service, fluxul urmărește echipamentul de la intrare până la ieșire, cu responsabilități și documente legate între ele.</p>
<p>La nivel de vizibilitate, dovezile furnizate din Google Search Console arată <strong>20,8 mii de pagini indexate</strong> și 1,39 mii de pagini neindexate la ultima actualizare vizibilă din 21 septembrie 2026. Captura de sitemapuri arată status „Success” pentru indexul principal, 22.154 de pagini descoperite și câte 5.000 de URL-uri pentru fiecare dintre cele patru sitemapuri de articole. Verificarea publică realizată la 26 septembrie 2026 a identificat 22.179 URL-uri în sitemapul principal și sitemapurile indexate împreună: 20.000 de articole, 478 de huburi, 1.609 produse, 68 de pagini comerciale ale magazinului și 24 de pagini principale.</p>
<p>Aceste cifre susțin formularea „aproximativ 23.000 de pagini” și confirmă o acoperire organică foarte mare. Ele nu sunt prezentate ca garanție de trafic, poziție sau vânzări. Indexarea înseamnă că Google poate include pagina în rezultate; performanța fiecărui URL depinde în continuare de relevanță, cerere, calitate, concurență, legături interne și evoluția algoritmilor.</p>
<p>G-Trots este în prezent proiectat și manageriat tehnic de <strong>CAB IT EXPERT SRL</strong>. În footerul public, compania este indicată ca operator, iar administrarea continuă include produsul digital, website-ul, automatizările și infrastructura necesară funcționării lor împreună. Pentru CAB-IT, proiectul reprezintă cel mai mare volum de muncă livrat până acum: nu doar multe ecrane, ci o rețea de procese, reguli, documente, rapoarte, sincronizări și pagini publice care trebuie să rămână coerente.</p>
<p>Pentru o companie care caută o <strong>aplicație de gestiune service și magazin online</strong>, un CRM custom, un program de stocuri conectat la ecommerce sau o platformă desktop și mobilă construită după procese proprii, studiul de caz oferă dovada capacității de analiză și implementare. Soluția pentru altă firmă nu ar copia interfața G-Trots; ar porni de la documentele, rolurile, sursele de date, integrările și indicatorii acelei firme.</p>
HTML,
        'external_url' => 'https://g-trots.ro/',
        'cover_image' => '/assets/img/case-studies/g-trots-ecosistem-automatizare-cover.webp',
        'date_added' => '2026-09-26',
    ];
}

function cms_gtrots_gallery_images(): array
{
    return [
        ['/assets/img/case-studies/g-trots-01-website-service-light.webp', 'Website G-Trots pentru service de trotinete și scutere electrice în tema light'],
        ['/assets/img/case-studies/g-trots-02-shop-hero-dark.webp', 'Prezentarea magazinului online G-Trots în tema dark, cu piese și componente verificate'],
        ['/assets/img/case-studies/g-trots-03-catalog-light.webp', 'Catalogul G-Trots în tema light cu căutare, filtre, categorii, compatibilități și stoc'],
        ['/assets/img/case-studies/g-trots-04-catalog-dark.webp', 'Magazinul online G-Trots în tema dark cu produse, filtre și disponibilitate'],
        ['/assets/img/case-studies/g-trots-05-produs-dark.webp', 'Pagină de produs G-Trots în tema dark cu galerie, compatibilitate, preț și adăugare în coș'],
        ['/assets/img/case-studies/g-trots-06-produs-light.webp', 'Pagină de produs G-Trots în tema light pentru o piesă de trotinetă electrică'],
        ['/assets/img/case-studies/g-trots-07-cont-client.webp', 'Cont client G-Trots pentru comenzi, adrese și date administrate într-un singur loc'],
        ['/assets/img/case-studies/g-trots-08-aplicatie-desktop-shop.webp', 'Aplicația desktop G-Trots pentru comenzi, stocuri, achiziții, facturi și rapoarte comerciale'],
        ['/assets/img/case-studies/g-trots-09-aplicatie-mobila-shop.webp', 'Aplicația mobilă instalabilă G-Trots pentru administrarea shop-ului de oriunde'],
        ['/assets/img/case-studies/g-trots-10-search-console-20k-indexate.webp', 'Google Search Console pentru domeniul g-trots.ro cu logo-ul G-Trots și 20,8 mii de pagini indexate'],
        ['/assets/img/case-studies/g-trots-11-search-console-sitemap.webp', 'Sitemapurile G-Trots procesate cu succes în Google Search Console și 22.154 de pagini descoperite'],
        ['/assets/img/case-studies/g-trots-12-footer-operator-cab-it.webp', 'Footerul G-Trots care indică CAB IT EXPERT SRL ca operator și cab-it.ro ca realizator'],
    ];
}

function cms_gtrots_seo_topics(): array
{
    return [
        'aplicație gestiune service și magazin online',
        'software service reparații cu fișe și devize',
        'CRM service trotinete și scutere electrice',
        'aplicație desktop și mobilă pentru service',
        'platformă ecommerce custom conectată la stoc',
        'gestiune produse stocuri comenzi și facturi',
        'automatizare service și shop',
        'aplicație business instalabilă',
        'software custom pentru firme România',
        'sistem fișe service intrare și ieșire',
        'NIR furnizori achiziții și stoc',
        'rapoarte vânzări costuri și profit',
        'emailuri automate ecommerce',
        'dezvoltare CRM ERP custom',
        'magazin online piese trotinete electrice',
        'SEO programmatic cu conținut util',
        '20.000 articole SEO indexate',
        'aproximativ 23.000 pagini G-Trots',
        'GEO și vizibilitate în sisteme AI',
        'CAB IT EXPERT SRL dezvoltare software',
    ];
}

function cms_gtrots_faqs(): array
{
    return [
        ['q' => 'Ce este proiectul G-Trots realizat de CAB-IT?', 'a' => 'G-Trots este un ecosistem digital custom care reunește website-ul de service, magazinul online și aplicații instalabile desktop și mobile pentru clienți, fișe de service, produse, stocuri, comenzi, livrări, facturi, documente, emailuri automate și rapoarte operaționale.'],
        ['q' => 'Website-ul G-Trots este conectat la aplicațiile de service și shop?', 'a' => 'Da. Website-ul public și magazinul folosesc fluxuri conectate cu aplicațiile interne. Comenzile, produsele, clienții, stocurile și documentele pot continua în modulele operaționale, iar service-ul are propriul traseu pentru fișe, devize, intervenții și predare.'],
        ['q' => 'Aplicația G-Trots poate fi instalată pe desktop și telefon?', 'a' => 'Da. Proiectul include experiențe instalabile pentru desktop și mobil. Utilizatorii autorizați pot accesa modulele permise de oriunde există o conexiune sigură la internet, fără să depindă de un singur calculator din sediu.'],
        ['q' => 'Ce poate administra modulul de service?', 'a' => 'Modulul de service poate centraliza clientul, echipamentul, fișa de intrare, problema declarată, constatarea, diagnosticul, devizul, acordul, piesele și operațiunile, tehnicianul, statusurile, fișa de ieșire, documentele și istoricul.'],
        ['q' => 'Ce poate administra modulul de magazin online?', 'a' => 'Modulul Shop acoperă catalogul, produsele, categoriile, producătorii, compatibilitățile, prețurile, reducerile, comenzile, livrările, clienții, newsletterul, facturile, stocurile, NIR-urile, furnizorii, achizițiile și raportarea comercială.'],
        ['q' => 'Câte pagini publice are ecosistemul G-Trots?', 'a' => 'La verificarea din 26 septembrie 2026, sitemapul principal și sitemapurile din index însumau 22.179 URL-uri, adică aproximativ 23.000 de pagini publice: 20.000 de articole, 478 de huburi, 1.609 produse, 68 de pagini de magazin și 24 de pagini principale.'],
        ['q' => 'Sunt indexate articolele SEO G-Trots?', 'a' => 'Da, captura Google Search Console furnizată pentru domeniul g-trots.ro arată 20,8 mii de pagini indexate la actualizarea din 21 septembrie 2026. Separat, sitemap index apare cu status Success și 22.154 de pagini descoperite la citirea din 25 septembrie 2026.'],
        ['q' => 'Ce înseamnă strategia cu 20.000 de articole SEO?', 'a' => 'Înseamnă acoperirea sistematică a problemelor, simptomelor, pieselor, mărcilor și modelelor de trotinete și scutere electrice prin pagini explicative. Fiecare subiect trebuie să aibă context, răspuns, legături interne și o utilitate distinctă, nu doar o variație de cuvinte cheie.'],
        ['q' => 'G-Trots înlocuiește un program contabil autorizat?', 'a' => 'Nu prezentăm rapoartele operaționale drept substitut pentru contabilitatea oficială. Platforma organizează vânzări, achiziții, costuri, încasări, facturi și documente pentru management, iar obligațiile fiscale și evidența contabilă se gestionează prin procese și soluții autorizate sau integrări aprobate.'],
        ['q' => 'Cine proiectează și manageriază în prezent G-Trots?', 'a' => 'G-Trots este proiectat și manageriat tehnic de CAB IT EXPERT SRL. Compania este indicată și ca operator în footerul public al website-ului, iar CAB-IT gestionează dezvoltarea produsului, automatizările și infrastructura digitală.'],
        ['q' => 'Poate CAB-IT construi o platformă similară pentru alt domeniu?', 'a' => 'Da. CAB-IT poate analiza procesele unei firme și poate proiecta un sistem custom pentru service auto, electronice, utilaje, mentenanță, retail, distribuție sau alte activități care au nevoie de clienți, lucrări, documente, stocuri, comenzi și raportare conectate.'],
        ['q' => 'Cât costă o aplicație custom de service și gestiune?', 'a' => 'Costul depinde de module, numărul de roluri, documente, reguli de business, integrări, migrarea datelor, volum, securitate, infrastructură și suport. Estimarea se face după cartografierea proceselor și împărțirea proiectului în etape verificabile.'],
    ];
}

function cms_gtrots_detail_sections(): string
{
    $visuals = [
        '{{website}}' => cms_case_image_trigger('/assets/img/case-studies/g-trots-01-website-service-light.webp', 'Website G-Trots pentru service de trotinete și scutere electrice, conectat la shop și aplicații'),
        '{{desktop}}' => cms_case_image_trigger('/assets/img/case-studies/g-trots-08-aplicatie-desktop-shop.webp', 'Aplicație desktop G-Trots cu dashboard pentru venituri, retururi, comenzi, achiziții și profit'),
        '{{mobile}}' => cms_case_image_trigger('/assets/img/case-studies/g-trots-09-aplicatie-mobila-shop.webp', 'Aplicație mobilă G-Trots instalabilă pentru administrarea magazinului de oriunde', 'is-portrait'),
        '{{catalog}}' => cms_case_image_trigger('/assets/img/case-studies/g-trots-03-catalog-light.webp', 'Catalogul online G-Trots cu căutare și filtre pentru produse, mărci, buget și stoc'),
        '{{product}}' => cms_case_image_trigger('/assets/img/case-studies/g-trots-05-produs-dark.webp', 'Pagină de produs G-Trots cu imagini, cod, producător, preț și coș'),
        '{{indexing}}' => cms_case_image_trigger('/assets/img/case-studies/g-trots-10-search-console-20k-indexate.webp', 'Domeniul g-trots.ro și logo-ul G-Trots în Search Console alături de 20,8 mii de pagini indexate'),
        '{{sitemaps}}' => cms_case_image_trigger('/assets/img/case-studies/g-trots-11-search-console-sitemap.webp', 'Sitemap index G-Trots procesat cu succes și 22.154 de pagini descoperite'),
        '{{operator}}' => cms_case_image_trigger('/assets/img/case-studies/g-trots-12-footer-operator-cab-it.webp', 'CAB IT EXPERT SRL afișat ca operator al website-ului G-Trots'),
    ];

    $html = <<<'HTML'
<section class="cabit-case-deep-dive is-g-trots"><div class="container">
<header class="cabit-case-intro">
<span class="cabit-eyebrow">Website · Service · Shop · Desktop · Mobil · SEO</span>
<h2>Un singur ecosistem pentru client, atelier, magazin și management</h2>
<p>G-Trots este proiectul în care CAB-IT a legat cel mai mare număr de probleme reale într-o singură arhitectură. În exterior există un website de service și un magazin online complet. În interior există aplicații instalabile pentru desktop și mobil, module distincte pentru service și shop, documente, stocuri, achiziții, facturi, emailuri automate și rapoarte. Între ele există reguli de sincronizare și o bază comună de date operaționale.</p>
<p>Această abordare este diferită de un website la care se adaugă ulterior un panou generic. Am pornit de la entitățile afacerii: client, vehicul, problemă, fișă, piesă, produs, stoc, comandă, livrare, document, plată și utilizator. Am definit relațiile dintre ele, momentele în care informația se modifică și cine are dreptul să facă fiecare acțiune. Interfețele publice și administrative sunt rezultatul acestui model, nu un strat vizual aplicat peste procese neclare.</p>
<strong class="cabit-case-key-message">La 26 septembrie 2026, ecosistemul public G-Trots avea 22.179 URL-uri declarate prin sitemapuri — aproximativ 23.000 de pagini — iar Google Search Console raporta 20,8 mii de pagini indexate.</strong>
</header>

<article class="cabit-case-feature">{{website}}<div class="cabit-case-feature__copy">
<span>01 · Website și service public</span>
<h2>Website-ul explică serviciul și deschide fluxul operațional</h2>
<p>Pagina publică G-Trots prezintă service-ul pentru trotinete și scutere electrice din București și Ilfov, cu o structură orientată spre problema clientului. Vizitatorul vede din primul ecran promisiunea de diagnostic, cost comunicat înainte de intervenție și testare la final. Serviciile sunt separate pe diagnosticare, frâne, anvelope, electronică, baterii și revizii, iar fiecare zonă continuă către explicație și contact.</p>
<p>Website-ul include trasee pentru tipuri diferite de vehicule și nevoi: trotinete urbane, modele de performanță, scutere electrice, piese, accesorii și exemplare second-hand disponibile. Pentru service, conținutul pornește de la simptome și verificări, pentru că utilizatorul nu știe întotdeauna dacă problema vine de la baterie, controller, cablaj, încărcător sau o conexiune. Pentru shop, prezentarea conduce spre produs, compatibilitate și disponibilitate.</p>
<p>Contactul telefonic și WhatsApp sunt integrate în punctele cu intenție ridicată. Website-ul nu încearcă să înlocuiască diagnosticul tehnicianului cu un răspuns automat; îl ajută pe client să descrie corect modelul și simptomul, apoi transferă conversația către echipă. Această delimitare este importantă atât pentru experiență, cât și pentru încredere.</p>
<p>Designul funcționează în variante light și dark, are componente responsive și păstrează identitatea portocalie G-Trots pe toate suprafețele. Navigarea, butoanele, formularele și cardurile au aceeași logică vizuală ca aplicațiile interne, astfel încât brandul nu se rupe între experiența clientului și cea a echipei.</p>
</div></article>

<article class="cabit-case-feature is-reverse">{{catalog}}<div class="cabit-case-feature__copy">
<span>02 · Magazin online conectat</span>
<h2>Catalog mare, căutare rapidă și compatibilitate explicată</h2>
<p>Magazinul G-Trots administrează peste 1.600 de produse din categorii care pot avea compatibilități tehnice dificile: anvelope, camere, controllere, display-uri, încărcătoare, baterii, motoare, frâne, componente de cadru și accesorii. Pentru aceste produse, o simplă fotografie și un titlu nu sunt suficiente. Diametrul, conectorul, tensiunea, revizia, modelul sau poziția de montaj pot schimba complet potrivirea.</p>
<p>Am construit căutare după denumire, model și marcă, filtrare pe categorii, buget, producător, compatibilitate și stoc, plus sortare și vizualizare în grilă sau listă. Catalogul poate fi parcurs fără ca utilizatorul să cunoască structura internă a bazei de date. Dacă piesa nu este clară, website-ul oferă o cale directă spre verificarea cu atelierul.</p>
<p>Paginile de produs includ galerie, cod, descriere, producător, preț, stare de stoc, cantitate și adăugare în coș. Informațiile de compatibilitate sunt prezentate ca verificări concrete, nu ca promisiuni vagi. Pentru piese cu variații, recomandarea de a compara piesa originală, mufele, dimensiunile și revizia reduce comenzile greșite și leagă experiența magazinului de expertiza practică a service-ului.</p>
<p>Contul clientului permite urmărirea comenzilor, păstrarea adreselor și continuarea mai rapidă a cumpărăturilor. Favoritele, coșul, autentificarea prin email sau Google, plățile și informațiile de livrare sunt integrate într-o experiență unitară. Dincolo de interfață, valoarea reală apare când comanda intră în modulul Shop al aplicației și poate fi urmărită alături de client, stoc, factură și încasare.</p>
</div></article>

<article class="cabit-case-feature">{{desktop}}<div class="cabit-case-feature__copy">
<span>03 · Aplicație desktop instalabilă</span>
<h2>Administrare intensivă, grafice și documente pe un ecran de lucru</h2>
<p>Versiunea desktop este gândită pentru perioadele în care administratorul sau operatorul lucrează cu multe informații simultan. Meniul separă modulul Service de modulul Shop, iar fiecare modul are navigare proprie. În Shop apar comenzile, livrările, clienții, abonații newsletter, facturile emise, produsele, categoriile, compatibilitățile și mărcile, producătorii, reducerile, stocul, NIR-urile, furnizorii, sursele de aprovizionare, metodele de plată și configuratorul de facturi.</p>
<p>Dashboardul comercial agregă încasările, retururile, sumele de încasat, comenzile, achizițiile și profitul pentru intervalul selectat. Graficele permit urmărirea evoluției, iar marja de profit este separată de simpla valoare a vânzărilor. Administratorul poate trece de la indicator la operațiunea care îl explică, fără să exporte fiecare listă într-un fișier intermediar.</p>
<p>Aplicația desktop nu este un website comprimat într-o fereastră. Spațiul ecranului este folosit pentru navigare persistentă, carduri de sinteză, tabele, grafice și acțiuni rapide. În același timp, instalarea oferă un punct stabil de acces și o identitate proprie pe calculator, fără ca utilizatorul să caute de fiecare dată adresa panoului în browser.</p>
<p>Conectarea la aceeași infrastructură cu website-ul înseamnă că aplicația vede datele operaționale actualizate. O comandă publică, o modificare de stoc sau un document nu trebuie copiate manual între două sisteme. Sincronizarea este proiectată în jurul unei surse clare pentru fiecare tip de date și al regulilor de validare, astfel încât automatizarea să nu producă duplicate sau stări imposibile.</p>
</div></article>

<article class="cabit-case-feature is-reverse">{{mobile}}<div class="cabit-case-feature__copy">
<span>04 · Aplicație mobilă instalabilă</span>
<h2>Controlul esențial al service-ului și shop-ului, disponibil de oriunde</h2>
<p>Aplicația mobilă G-Trots transpune modulele principale într-o experiență construită pentru telefon. Administratorul vede comenzile noi, încasările, retururile, stocurile și evoluția activității, apoi poate deschide direct secțiunea relevantă. Navigarea de jos păstrează accesul la Acasă, Comenzi, Produse, Stocuri și Mai multe, iar selectorul de modul permite trecerea între Shop și Service.</p>
<p>„Disponibil de oriunde” nu înseamnă acces public. Înseamnă că un utilizator autentificat și autorizat poate lucra din atelier, de acasă, din depozit sau din deplasare, printr-o conexiune sigură. Rolurile limitează modulele și acțiunile, iar operațiunile sensibile trebuie să rămână trasabile. Această diferență este esențială într-o aplicație care gestionează date despre clienți, bani, documente și stocuri.</p>
<p>Pe mobil, informația este prioritizată. Indicatorii principali apar înaintea graficelor detaliate, cardurile sunt tactile, iar acțiunile frecvente sunt accesibile fără meniuri adânci. Tema dark reduce luminozitatea într-un atelier sau seara, iar structura poate funcționa și într-o variantă light, fără schimbarea poziției funcțiilor.</p>
<p>Pentru echipă, avantajul este continuitatea. O informație introdusă la recepție poate fi consultată de administrator; o comandă observată pe telefon poate fi procesată în desktop; o modificare făcută în catalog poate ajunge în storefront. Aplicațiile nu sunt două copii independente, ci două ferestre adaptate spre același sistem.</p>
</div></article>

<article class="cabit-case-feature">{{product}}<div class="cabit-case-feature__copy">
<span>05 · Modulul Service</span>
<h2>Fișa de intrare, devizul și fișa de ieșire rămân în același istoric</h2>
<p>Un service are nevoie de mai mult decât o listă de clienți. Fiecare lucrare pornește de la o relație între persoană, vehicul și problemă. Modulul Service poate păstra marca, modelul, seria sau identificatorul, accesoriile predate, starea vizibilă, simptomele declarate și observațiile de la recepție. Fișa de intrare devine punctul de plecare al traseului, nu un PDF uitat într-un folder.</p>
<p>După verificare, diagnosticul și devizul pot separa operațiunile de piese, cantități și costuri. Acordul clientului este asociat versiunii comunicate, iar schimbările ulterioare pot fi documentate. Lucrarea poate fi atribuită unui tehnician, poate primi statusuri și poate consuma piese din stoc după regulile stabilite. Astfel, service-ul și magazinul folosesc aceleași produse fără ca inventarul să fie corectat manual la sfârșitul zilei.</p>
<p>Fișa de ieșire rezumă intervențiile, verificările, recomandările și predarea. Documentele pot fi generate în formate potrivite pentru client și arhivă, iar istoricul rămâne legat de client și echipament. Dacă vehiculul revine, echipa nu reconstruiește povestea din mesaje; vede lucrările, piesele și deciziile anterioare.</p>
<p>Automatizările de comunicare pot confirma recepția, anunța devizul, solicita acordul, informa despre status sau comunica finalizarea. Mesajele trebuie să pornească din evenimente reale și să lase operatorului controlul necesar. Scopul nu este trimiterea celui mai mare număr de notificări, ci eliminarea întrebărilor repetitive și păstrarea clientului informat.</p>
</div></article>

<section class="cabit-case-capabilities" aria-labelledby="gtrots-operations-title"><header>
<span class="cabit-eyebrow">Operațiuni conectate</span>
<h2 id="gtrots-operations-title">Ce administrează platforma G-Trots</h2>
</header><div class="cabit-case-capabilities__grid">
<article><b>Clienți și istoric</b><p>Date de contact, căutare, comenzi, fișe, documente și statusuri într-o relație coerentă.</p></article>
<article><b>Fișe de service</b><p>Intrare, diagnostic, deviz, acord, lucrări, piese, ieșire și recomandări.</p></article>
<article><b>Catalog și compatibilități</b><p>Produse, categorii, mărci, producători, modele, prețuri, reduceri și descrieri.</p></article>
<article><b>Comenzi și livrări</b><p>Preluare din website, procesare, plată, pregătire, expediere, retur și istoric.</p></article>
<article><b>Stoc și aprovizionare</b><p>Disponibilitate, intrări, NIR-uri, furnizori, surse și costuri de achiziție.</p></article>
<article><b>Facturi și documente</b><p>Configurare, emitere, PDF, asociere cu clientul, comanda, lucrarea și plata.</p></article>
<article><b>Emailuri automate</b><p>Confirmări și notificări declanșate de evenimente, cu reguli și șabloane controlate.</p></article>
<article><b>Rapoarte de management</b><p>Încasări, retururi, datorii, vânzări, achiziții, costuri, profit și evoluție.</p></article>
<article><b>Roluri și permisiuni</b><p>Acces diferențiat pentru administrare, shop, service și responsabilități specifice.</p></article>
</div></section>

<article class="cabit-case-feature is-reverse">{{indexing}}<div class="cabit-case-feature__copy">
<span>06 · Strategie SEO la scară mare</span>
<h2>20.000 de articole și 20,8K pagini confirmate ca indexate</h2>
<p>Strategia SEO G-Trots a fost proiectată pentru felul în care caută utilizatorii când au o problemă tehnică. Rareori interogarea este doar „service trotinetă”. Oamenii caută un model care nu pornește, un cod de eroare, o baterie care se descarcă repede, o frână care freacă, un controller compatibil, o anvelopă de o anumită dimensiune sau o problemă specifică unui scuter electric. Fiecare combinație poate avea cauze și verificări diferite.</p>
<p>Am construit 20.000 de articole SEO care acoperă probleme, simptome, piese, mărci, modele și tipuri de vehicule. Conținutul este formulat natural și explicativ: definește problema, arată ce poate observa utilizatorul, separă cauzele posibile, propune verificări sigure și indică momentul în care este necesar un diagnostic. Scopul nu este repetarea automată a aceleiași pagini cu alt model în titlu, ci acoperirea sistematică a unei baze foarte mari de întrebări reale.</p>
<p>Captura completă Search Console publicată în acest studiu de caz păstrează în stânga proprietatea <strong>https://g-trots.ro/</strong> și logo-ul GT, astfel încât sursa rezultatului să fie vizibilă. Raportul arată 20,8K pagini indexate și 1,39K neindexate, cu o creștere în trepte a acoperirii între sfârșitul lunii iunie și luna septembrie 2026. Cifra confirmă indexarea la scară mare, nu doar existența fișierelor în sitemap.</p>
<p>Indexarea nu este echivalentă cu poziția întâi și nici cu trafic garantat. În schimb, dovedește că Google a descoperit, procesat și acceptat în index o parte foarte mare a arhitecturii. Următoarea etapă este evaluarea continuă: ce clustere primesc afișări, ce pagini răspund bine intenției, unde există canibalizare, ce conținut trebuie consolidat și cum se leagă vizita informațională de serviciu sau produs.</p>
</div></article>

<article class="cabit-case-feature">{{sitemaps}}<div class="cabit-case-feature__copy">
<span>07 · Aproximativ 23.000 de pagini publice</span>
<h2>Sitemapuri separate pentru articole, huburi, produse și magazin</h2>
<p>Un volum mare trebuie împărțit în unități care pot fi monitorizate. Indexul G-Trots declară patru sitemapuri de articole, fiecare cu 5.000 de URL-uri, un sitemap cu 478 de huburi, unul cu 1.609 produse și unul cu 68 de pagini comerciale ale magazinului. Sitemapul principal conține 24 de pagini esențiale. Verificarea publică din 26 septembrie 2026 însumează 22.179 URL-uri, rotunjite corect ca aproximativ 23.000 de pagini.</p>
<p>Captura din Google Search Console arată că sitemap index a fost trimis la 11 septembrie, a fost citit la 25 septembrie 2026 și are status <strong>Success</strong>, cu 22.154 de pagini descoperite. Cele patru sitemapuri editoriale apar separat, fiecare cu 5.000 de pagini și status de procesare reușită. Sitemapul de produse apare cu 1.609 URL-uri descoperite.</p>
<p>Huburile au rolul de a organiza temele și de a crea trasee între întrebări apropiate. O problemă de baterie poate avea legături către încărcare, autonomie, BMS, temperatură, simptome și modele; o pagină de produs poate lega compatibilitatea de ghiduri și service. Această arhitectură reduce paginile orfane și îi oferă utilizatorului un pas logic după răspuns.</p>
<p>Într-un proiect de asemenea dimensiune, mentenanța SEO este la fel de importantă ca publicarea inițială. Sitemapurile, codurile HTTP, canonical-urile, paginile fără legături, conținutul duplicat, indexarea și performanța trebuie verificate recurent. Volumul devine avantaj numai când structura rămâne controlabilă.</p>
</div></article>

<article class="cabit-case-feature is-reverse">{{operator}}<div class="cabit-case-feature__copy">
<span>08 · SEO tehnic, GEO și descoperire AI</span>
<h2>Conținutul este publicat pentru oameni și făcut inteligibil pentru sisteme</h2>
<p>G-Trots publică metadata, canonical-uri, Open Graph și date structurate acolo unde tipul paginii le justifică. robots.txt permite crawlerele obișnuite și declară acces explicit pentru OAI-SearchBot și ChatGPT-User, păstrând în același timp zonele administrative în afara crawlului public. Sitemapul principal și sitemap index sunt declarate direct.</p>
<p>Pentru sisteme AI compatibile există resurse dedicate: <strong>llms.txt</strong>, <strong>llms-full.txt</strong>, <strong>agents.md</strong>, un catalog AI de produse și un flux de produse pregătit pentru procesare automată. Aceste fișiere nu garantează citarea într-un răspuns sau apariția într-un AI Overview. Ele reduc însă ambiguitatea și oferă surse publice, structurate, despre entitate, servicii, produse și conținut.</p>
<p>Strategia GEO nu înlocuiește SEO și nu se bazează pe repetarea numelui CAB-IT sau G-Trots în fiecare paragraf. O pagină trebuie să răspundă complet întrebării, să indice sursa, să păstreze consecvența entităților și să poată fi verificată. Pentru subiecte tehnice, separăm informația orientativă de diagnosticul fizic și evităm recomandările periculoase despre baterii sau componente electrice.</p>
<p>Footerul public identifică operatorul legal, datele de contact și legătura de realizare cu cab-it.ro. Această transparență ajută utilizatorul și oferă motoarelor semnale consecvente despre cine operează proiectul. În prezent, G-Trots este proiectat și manageriat de CAB IT EXPERT SRL.</p>
</div></article>

<section class="cabit-case-capabilities" aria-labelledby="gtrots-seo-title"><header>
<span class="cabit-eyebrow">SEO demonstrat, nu declarat</span>
<h2 id="gtrots-seo-title">Repere verificabile ale strategiei G-Trots</h2>
</header><div class="cabit-case-capabilities__grid">
<article><b>20.000 articole</b><p>Patru sitemapuri editoriale cu câte 5.000 de URL-uri despre probleme, modele și componente.</p></article>
<article><b>20,8K indexate</b><p>Pagini afișate ca indexate în captura completă Google Search Console pentru g-trots.ro.</p></article>
<article><b>≈ 23K pagini</b><p>22.179 URL-uri verificate în sitemapurile publice la 26 septembrie 2026.</p></article>
<article><b>478 huburi</b><p>Pagini tematice care organizează clusterele și distribuie legături interne relevante.</p></article>
<article><b>1.609 produse</b><p>Catalog comercial separat, cu pagini pentru căutare, compatibilitate și conversie.</p></article>
<article><b>AI discoverability</b><p>Robots, sitemap, llms, agents și cataloage publice pentru sisteme compatibile.</p></article>
</div></section>

<article class="cabit-case-feature">{{product}}<div class="cabit-case-feature__copy">
<span>09 · Documente, bani și rapoarte</span>
<h2>Indicatorii pornesc din operațiuni, nu din valori introduse pentru prezentare</h2>
<p>Dashboardurile G-Trots urmăresc încasări, retururi, sume de încasat, comenzi, achiziții, costul mărfii vândute și profit. Fiecare indicator trebuie să aibă o definiție clară și să poată fi explicat prin documentele din spate. Altfel, un dashboard arată modern, dar nu poate susține o decizie.</p>
<p>Comenzile, facturile, plățile și retururile formează un traseu comercial. Produsele și cantitățile influențează stocul; costurile de achiziție influențează marja; încasările și resturile de plată influențează situația operațională. În service, piesele și manopera din deviz se leagă de lucrare și de documentul final. Platforma păstrează aceste relații astfel încât raportarea să nu fie reconstruită din exporturi incompatibile.</p>
<p>Rapoartele financiar-contabile din aplicație sunt instrumente de management și pregătire a informației. Nu prezentăm G-Trots ca substitut automat pentru contabilitatea oficială, depunerile fiscale sau responsabilitatea profesionistului contabil. Acolo unde este necesar, sistemul poate exporta sau integra datele cu soluții autorizate, după validarea formatelor și regulilor aplicabile.</p>
<p>Automatizarea documentelor reduce munca repetitivă, dar păstrează puncte de control. Datele firmei, seriile, șabloanele, câmpurile obligatorii și relația dintre documente sunt configurate în modulul dedicat. Un document generat automat trebuie să poată fi verificat și urmărit până la operațiunea care l-a produs.</p>
</div></article>

<section class="cabit-case-intro">
<span class="cabit-eyebrow">Arhitectură și mentenanță</span>
<h2>Cel mai mare proiect CAB-IT înseamnă mai mult decât cel mai mare număr de pagini</h2>
<p>Complexitatea G-Trots vine din legătura dintre suprafețele publice și procesele interne. Un magazin poate avea mii de produse, dar devine cu adevărat dificil când stocul, comenzile, retururile, facturile, achizițiile și rapoartele trebuie să rămână coerente. Un service poate avea un formular de intrare, dar devine produs software când clientul, vehiculul, devizul, piesele, tehnicianul, plata și documentele formează un istoric sigur.</p>
<p>Am tratat infrastructura ca parte din proiect: medii și servicii, actualizări controlate, automatizări, generarea fișierelor publice, sincronizări, validări și mecanisme de recuperare. Pentru aplicații disponibile de oriunde, disponibilitatea și securitatea nu pot fi adăugate la final. Ele influențează autentificarea, permisiunile, modul în care sunt stocate datele și felul în care o operațiune eșuată poate fi reluată fără duplicate.</p>
<p>Managementul continuu înseamnă monitorizare, corectarea erorilor, adaptarea fluxurilor și dezvoltarea modulelor pe măsură ce businessul se schimbă. Un produs custom nu este „gata pentru totdeauna” în ziua lansării. Browser-ele, dispozitivele, metodele de plată, cerințele comerciale, furnizorii și regulile de lucru evoluează. CAB IT EXPERT SRL proiectează și manageriază în prezent ecosistemul G-Trots tocmai pentru a păstra această continuitate.</p>
<p>În același timp, volumul SEO cere guvernanță editorială. Pagini noi pot fi publicate numai dacă au o intenție și o diferență reală; paginile slabe trebuie îmbunătățite, unite sau eliminate; linkurile interne și sitemapurile trebuie actualizate. Strategia puternică nu este numărul singur, ci capacitatea de a păstra aproximativ 23.000 de pagini într-o structură pe care oamenii și crawlerele o pot folosi.</p>
</section>

<section class="cabit-case-capabilities" aria-labelledby="gtrots-similar-title"><header>
<span class="cabit-eyebrow">Proiecte similare</span>
<h2 id="gtrots-similar-title">Pentru ce firme poate fi adaptat acest tip de sistem</h2>
<p>Nu vindem o copie a G-Trots. Folosim experiența de produs pentru a proiecta fluxul potrivit fiecărei companii.</p>
</header><div class="cabit-case-capabilities__grid">
<article><b>Service auto și moto</b><p>Clienți, vehicule, programări, devize, piese, lucrări, recepție, predare și istoric.</p></article>
<article><b>Reparații electronice</b><p>Fișe de intrare, serii, accesorii, diagnostic, tehnicieni, garanții și notificări.</p></article>
<article><b>Utilaje și mentenanță</b><p>Echipamente, locații, intervenții, contracte, consumabile, ore și rapoarte.</p></article>
<article><b>Retail și ecommerce</b><p>Catalog, stoc, furnizori, comenzi, livrări, retururi, facturi și marjă.</p></article>
<article><b>Distribuție B2B</b><p>Clienți, liste de preț, oferte, comenzi recurente, aprovizionare și documente.</p></article>
<article><b>Firme cu procese proprii</b><p>CRM sau ERP custom atunci când soluțiile standard obligă echipa să lucreze în jurul limitelor lor.</p></article>
</div></section>

<section class="cabit-case-intro">
<span class="cabit-eyebrow">Cum abordăm un proiect comparabil</span>
<h2>Analiză, etapizare și validare înainte de automatizare</h2>
<p>Un proiect similar începe cu inventarul proceselor și documentelor. Stabilim cine introduce datele, cine le aprobă, unde apar erori, ce se copiază manual și ce trebuie păstrat din sistemele existente. Definim apoi sursa principală pentru client, produs, stoc, comandă, factură și plată. Fără aceste decizii, integrarea mută confuzia mai repede între aplicații.</p>
<p>Separăm versiunea obligatorie de funcțiile care pot veni ulterior. Un prim nucleu poate include clienți, fișe, produse, stoc și documente; fazele următoare pot adăuga automatizări, portal client, aplicații instalabile, rapoarte avansate sau integrarea cu furnizori. Fiecare etapă are criterii de acceptare, date de test și utilizatori care validează fluxul în condiții reale.</p>
<p>Designul se construiește pe acțiuni, nu doar pe machete. Verificăm cum găsește operatorul clientul, cum corectează o cantitate, ce se întâmplă când plata e parțială, cum se anulează o comandă, cine poate modifica un document și cum se recuperează o operațiune întreruptă. Situațiile excepționale definesc calitatea unei aplicații de business la fel de mult ca traseul ideal.</p>
<p>Înainte de lansare pregătim migrarea, permisiunile, backupul, logurile, instruirea și suportul. După lansare urmărim erorile, timpul economisit, calitatea datelor, adoptarea pe roluri și indicatorii care contează pentru companie. Automatizarea este bună atunci când reduce pașii și crește controlul, nu când ascunde procesul într-un mecanism pe care nimeni nu îl poate explica.</p>
<p>Dacă firma ta are un website, un magazin, un service, mai multe foi de calcul și documente care nu se întâlnesc, <a href="/contact/">discuția cu CAB-IT</a> poate începe de la fluxul actual. Putem proiecta o <a href="/servicii/integrari-digitale/">aplicație și automatizări custom</a>, un <a href="/servicii/creare-site-web/">website conectat la operațiuni</a> și o <a href="/servicii/seo/">strategie SEO</a> care publică informație utilă și măsurabilă.</p>
</section>

<section class="cabit-case-intro">
<span class="cabit-eyebrow">Model de date și sincronizare</span>
<h2>Datele se introduc o dată și continuă în procesul potrivit</h2>
<p>Într-un sistem separat pe departamente, aceeași informație apare de multe ori. Clientul completează datele în website, operatorul le copiază într-o fișă, contabilitatea primește alt fișier, iar responsabilul de stoc corectează cantitatea într-un tabel. Fiecare copie poate introduce o literă greșită, un număr vechi sau o stare care nu mai corespunde realității. În G-Trots am tratat duplicarea ca problemă de arhitectură, nu ca lipsă de atenție a utilizatorului.</p>
<p>Clientul are un identificator și poate fi legat de comenzi, adrese, fișe de service, documente și plăți. Produsul are catalog, cod, categorie, producător, compatibilități, prețuri și stoc. Comanda reține liniile și valorile de la momentul vânzării, chiar dacă produsul se modifică ulterior. Fișa de service păstrează vehiculul, problema, devizul, operațiunile și piesele folosite. Aceste relații permit căutarea și raportarea fără presupuneri.</p>
<p>Sincronizarea are reguli explicite. Website-ul este suprafața publică pentru catalog și comandă, iar aplicația este suprafața de control. O modificare de preț, stoc sau descriere urmează direcția stabilită; o comandă nouă intră cu stare inițială; anularea, returul și plata produc actualizările corespunzătoare. Dacă o operațiune eșuează, sistemul trebuie să poată relua procesul fără să dubleze documentul sau să scadă stocul de două ori.</p>
<p>La volume mari, validarea datelor este esențială. Câmpurile obligatorii, tipurile de valori, relațiile și tranzițiile permise sunt verificate înainte de salvare. În loc să accepte orice text într-o stare sau categorie, sistemul oferă opțiunile permise și păstrează o terminologie comună între website, service, shop și rapoarte. Această disciplină face posibilă automatizarea ulterioară.</p>
</section>

<section class="cabit-case-capabilities" aria-labelledby="gtrots-automation-title"><header>
<span class="cabit-eyebrow">Automatizări aplicate</span>
<h2 id="gtrots-automation-title">Ce muncă repetitivă poate prelua infrastructura</h2>
<p>Automatizarea este declanșată de un eveniment real și păstrează o urmă verificabilă.</p>
</header><div class="cabit-case-capabilities__grid">
<article><b>Comandă nouă</b><p>Înregistrare în aplicație, rezervarea sau actualizarea stocului, notificarea echipei și confirmarea către client.</p></article>
<article><b>Schimbare de status</b><p>Actualizarea istoricului și trimiterea mesajului potrivit numai când starea chiar s-a modificat.</p></article>
<article><b>Deviz service</b><p>Generarea documentului din operațiuni și piese, asocierea cu fișa și comunicarea pentru acord.</p></article>
<article><b>Finalizare lucrare</b><p>Fișă de ieșire, recomandări, documente, încasare și notificarea că echipamentul poate fi preluat.</p></article>
<article><b>Intrare în stoc</b><p>NIR, furnizor, cost de achiziție, cantitate disponibilă și actualizarea catalogului după regulile aprobate.</p></article>
<article><b>Stoc redus</b><p>Semnal pentru reaprovizionare, fără plasarea automată necontrolată a unei achiziții.</p></article>
<article><b>Factură și plată</b><p>Document asociat comenzii sau lucrării, stare de încasare și includere în rapoartele perioadei.</p></article>
<article><b>Retur</b><p>Motiv, produse, valori, documente, stoc și efectul financiar păstrate în același traseu.</p></article>
<article><b>Conținut și sitemap</b><p>Publicare, includere în cluster, actualizarea indexurilor și semnale pentru descoperirea paginii.</p></article>
</div></section>

<section class="cabit-case-intro">
<span class="cabit-eyebrow">Securitate și responsabilitate</span>
<h2>Accesul de oriunde funcționează numai cu limite clare</h2>
<p>O aplicație pentru service și magazin conține date personale, informații comerciale, documente și valori financiare. De aceea, disponibilitatea pe mobil și desktop nu trebuie confundată cu lipsa restricțiilor. Utilizatorul se autentifică, primește un rol și vede numai modulele și operațiunile necesare responsabilității sale. Un tehnician nu are automat aceleași drepturi ca administratorul, iar un operator Shop nu trebuie să poată modifica setări critice ale infrastructurii.</p>
<p>Permisiunile se definesc la nivel de acțiune: vizualizare, creare, editare, anulare, export sau configurare. Pentru documente și modificări importante, istoricul trebuie să arate cine a făcut schimbarea și când. Acest jurnal este util atât pentru securitate, cât și pentru rezolvarea erorilor operaționale. Dacă o valoare a fost modificată greșit, echipa are nevoie de context, nu doar de valoarea finală.</p>
<p>Protecția include validarea datelor, sesiuni controlate, limitarea accesului la zonele administrative, actualizări, backup și separarea secretelor de codul public. Fișierele destinate indexării nu expun informații interne, iar robots.txt blochează rutele aplicațiilor și parametrii sensibili. Pentru accesul de la distanță, conexiunea criptată și politica de parole sau autentificare sunt cerințe de bază, nu funcții opționale.</p>
<p>Și automatizările au permisiuni. Un email automat poate informa, dar nu ar trebui să inventeze un diagnostic sau o promisiune. O integrare poate crea un document numai din date validate. Un agent sau un proces programat trebuie să aibă accesul minim necesar și să raporteze eșecul. Controlul uman rămâne obligatoriu în deciziile cu impact financiar, tehnic sau contractual.</p>
</section>

<section class="cabit-case-intro">
<span class="cabit-eyebrow">Măsurare și evoluție</span>
<h2>Succesul platformei se urmărește pe fluxuri, nu doar pe trafic</h2>
<p>Pentru website urmărim descoperirea paginilor, afișările, interogările, clickurile și acțiunile care continuă spre telefon, WhatsApp, cont sau comandă. Pentru magazin, indicatorii relevanți includ căutările fără rezultate, produsele vizualizate, adăugările în coș, abandonul, comenzile, valoarea, retururile și compatibilitățile care cer ajutor. Pentru SEO, analizăm clusterele și paginile care răspund unei nevoi, nu doar totalul de URL-uri indexate.</p>
<p>În service, măsurarea poate urmări timpul dintre intrare și diagnostic, timpul de aprobare a devizului, lucrările în așteptare, durata pe tip de intervenție, piesele consumate și motivele revenirilor. În Shop, aceeași platformă poate urmări timpul de procesare, produsele cu rotație, stocurile inactive, marja, comenzile neîncasate și motivele retururilor. Raportarea devine utilă când duce la o decizie concretă.</p>
<p>Nu toate optimizările trebuie făcute simultan. Datele arată unde există fricțiune și unde automatizarea ar produce cel mai mare câștig. Dacă multe comenzi cer confirmarea compatibilității, îmbunătățim informația și filtrarea. Dacă devizele așteaptă prea mult, ajustăm notificarea și fluxul de acord. Dacă un cluster SEO are pagini indexate fără afișări, verificăm cererea, diferențierea și legăturile interne.</p>
<p>Această buclă — publicare, operare, măsurare și îmbunătățire — explică de ce G-Trots este manageriat continuu. Proiectul nu este un pachet de fișiere predat și abandonat. Este un produs digital care deservește un business real și care trebuie să se adapteze la catalog, clienți, procese, dispozitive și oportunități noi.</p>
</section>

{{faq}}
</div></section>
HTML;

    $visuals['{{faq}}'] = cms_work_faq_markup('g-trots-platforma-service-magazin-automatizari');
    return strtr($html, $visuals);
}
