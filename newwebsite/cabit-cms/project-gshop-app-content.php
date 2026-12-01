<?php
declare(strict_types=1);

function cms_gshop_app_detail_sections(): string
{
    $dashboardDark = cms_case_image_trigger(
        '/assets/img/case-studies/gshop-app-crm-service.png',
        'Dashboard G-Shop App în tema dark pentru clienți, încasări, cheltuieli și venituri în așteptare',
        'is-portrait'
    );
    $dashboardSetup = cms_case_image_trigger(
        '/assets/img/case-studies/gshop-app-crm-service-02-dashboard-configurare.png',
        'Ecran de configurare inițială în aplicația mobilă CRM G-Shop App',
        'is-portrait'
    );
    $adminModules = cms_case_image_trigger(
        '/assets/img/case-studies/gshop-app-crm-service-03-module-administrare.jpg',
        'Module de administrare pentru colaboratori, tehnicieni, WhatsApp, utilizatori, rapoarte și registru',
        'is-portrait'
    );
    $qrScanner = cms_case_image_trigger(
        '/assets/img/case-studies/gshop-app-crm-service-04-scanare-qr.png',
        'Scanare QR din aplicația mobilă pentru deschiderea rapidă a fișei clientului',
        'is-portrait'
    );
    $salesDark = cms_case_image_trigger(
        '/assets/img/case-studies/gshop-app-crm-service-05-vanzari-dark.png',
        'Modul de vânzări G-Shop App cu situația încasărilor în tema dark',
        'is-portrait'
    );
    $salesLight = cms_case_image_trigger(
        '/assets/img/case-studies/gshop-app-crm-service-06-vanzari-light.png',
        'Modul de vânzări, fișe PDF și situație financiară în tema light',
        'is-portrait'
    );
    $dashboardLight = cms_case_image_trigger(
        '/assets/img/case-studies/gshop-app-crm-service-07-dashboard-light.png',
        'Dashboard responsive G-Shop App în tema light, instalat pe telefon',
        'is-portrait'
    );

    $template = <<<'HTML'
<section class="cabit-case-deep-dive is-gshop-app"><div class="container">
<header class="cabit-case-intro">
<span class="cabit-eyebrow">Aplicație mobilă CRM · service · vânzări · gestiune</span>
<h2>G-Shop App: CRM-ul mobil care leagă service-ul, magazinul și evidența banilor</h2>
<p><strong>G-Shop App</strong> este o aplicație mobilă instalabilă, proiectată de CAB-IT pentru administrarea unei afaceri care combină activitatea de service cu vânzarea de produse. Soluția centralizează clienții, fișele de service de intrare, devizele, fișele de service de ieșire, fișele de vânzare, facturile, încasările, cheltuielile, comenzile, tehnicienii și rapoartele. În locul mai multor foi, conversații și evidențe separate, utilizatorul primește un singur spațiu operațional, gândit în primul rând pentru telefon.</p>
<p>Aplicația a fost concepută pentru ecosistemul G-Shop și conectată conceptual și tehnic cu magazinul online și website-ul de service. Aceeași identitate vizuală albastră, aceeași logică de lucru și aceleași entități — client, produs, comandă, reparație, document și plată — formează un flux coerent. Din dashboard se vede situația activității, din registru se urmăresc documentele, iar scanarea unui cod poate deschide direct fișa asociată clientului.</p>
<p>Proiectul a ajuns la o versiune funcțională și demonstrabilă, însă clientul a ales să amâne pentru o perioadă continuarea și lansarea operațională completă. Prezentăm transparent această etapă: nu atribuim aplicației rezultate comerciale care nu au fost încă măsurate într-o exploatare publică îndelungată. Studiul de caz arată ce a fost proiectat și implementat, cum poate funcționa un <strong>CRM pentru service și vânzări</strong> și cum poate CAB-IT realiza o aplicație mobilă custom similară pentru alte firme.</p>
<strong class="cabit-case-key-message">G-Shop App nu este un șablon generic de CRM. Este o aplicație mobilă custom construită în jurul documentelor, banilor și deciziilor reale dintr-un service cu magazin online.</strong>
</header>

<article class="cabit-case-feature">{{dashboardDark}}<div class="cabit-case-feature__copy">
<span>01 · Aplicație mobilă CRM custom</span>
<h2>O privire de ansamblu asupra activității, disponibilă direct pe telefon</h2>
<p>Primul ecran răspunde întrebărilor pe care proprietarul unei afaceri le verifică frecvent: câți clienți sunt înregistrați, câte solicitări așteaptă, ce bani au fost încasați, ce venituri sunt încă în așteptare, ce cheltuieli au fost notate și care este soldul operațional calculat. Indicatorii sunt grupați în carduri ușor de citit, cu culori și simboluri distincte, pentru ca utilizatorul să nu parcurgă tabele lungi atunci când are nevoie de o decizie rapidă.</p>
<p>Acest dashboard transformă datele din fișele de service și fișele de vânzare într-o imagine de business. Un client nou, o sumă încasată sau o cheltuială introdusă nu rămân evenimente izolate. Ele actualizează contextul din care se vede activitatea. Pentru o firmă care caută o <strong>aplicație de gestiune service</strong>, valoarea nu stă doar în introducerea informației, ci în faptul că informația revine sub forma unor indicatori care pot fi verificați fără exporturi manuale.</p>
<p>Am gândit experiența mobile-first deoarece activitatea unui service nu se desfășoară permanent în fața unui calculator. Recepția poate verifica un client la intrare, tehnicianul poate consulta o fișă lângă echipament, iar administratorul poate urmări banii și documentele din deplasare. Navigarea de jos păstrează la un gest distanță zonele folosite frecvent: Acasă, Clienți, Fișe, Scanare și modulele suplimentare.</p>
<p>Aplicația poate gestiona mai multe proprietăți sau linii de activitate din același cont. În capturi apar spații pentru G-Shop Trotinete, service calculatoare și magazin. Acest model permite separarea operațiunilor fără a obliga firma să instaleze câte o aplicație diferită pentru fiecare activitate. Utilizatorul schimbă contextul, iar indicatorii și documentele afișate rămân legați de proprietatea selectată.</p>
</div></article>

<article class="cabit-case-feature is-reverse">{{dashboardLight}}<div class="cabit-case-feature__copy">
<span>02 · Design și temă adaptivă</span>
<h2>Temă light, temă dark și o interfață coerentă în toate modulele</h2>
<p>Direcția vizuală pornește din identitatea G-Shop: albastru electric, bleumarin profund, suprafețe luminoase și accente cromatice care separă tipurile de informație. Logo-ul aplicației combină simbolul magazinului cu elemente tehnologice, iar componentele păstrează aceeași geometrie rotunjită. Rezultatul este o aplicație recognoscibilă, nu un panou administrativ anonim.</p>
<p>Clientul poate folosi <strong>tema dark</strong> în spații cu lumină redusă sau atunci când preferă un contrast mai temperat și <strong>tema light</strong> pentru vizibilitate maximă în timpul zilei. Există și opțiunea de adaptare la tema dispozitivului. Schimbarea nu afectează structura: aceleași carduri, statusuri, formulare și acțiuni rămân în poziții previzibile. Această consecvență reduce timpul de acomodare și riscul ca o acțiune importantă să fie ratată.</p>
<p>Designul a fost construit pentru atingere, nu micșorat de pe desktop. Zonele interactive sunt generoase, butoanele principale au contrast puternic, iar informația secundară este vizibilă fără să concureze cu acțiunea. Cardurile financiare folosesc albastru, verde, violet și galben pentru a diferenția încasările, soldul, sumele în așteptare și cheltuielile. Culoarea nu este singurul semnal: fiecare card are și icon, titlu și valoare, astfel încât informația să rămână ușor de înțeles.</p>
<p>Pentru firmele care caută <strong>dezvoltare aplicație mobilă custom</strong>, tema nu ar trebui tratată ca un strat decorativ adăugat la final. Ea trebuie să susțină ierarhia, viteza și încrederea. În G-Shop App, tema vizuală leagă experiența aplicației de website-ul public și de magazinul online, astfel încât angajatul sau administratorul să recunoască același ecosistem digital.</p>
</div></article>

<article class="cabit-case-feature">{{adminModules}}<div class="cabit-case-feature__copy">
<span>03 · Service, echipă și control</span>
<h2>Module pentru clienți, tehnicieni, colaboratori, permisiuni și rapoarte</h2>
<p>Un CRM pentru service trebuie să urmărească mai mult decât o listă de contacte. G-Shop App organizează relația dintre client, echipament, intervenție, tehnician, document și bani. Modulul Clienți permite căutarea după nume, telefon sau email, filtrarea după stare și accesul rapid la istoricul asociat. Pentru fiecare solicitare se poate păstra un traseu inteligibil: intrare, diagnostic, deviz, acord, lucrare, ieșire și încasare.</p>
<p>Zona Tehnicieni este gândită pentru echipe în care fișele trebuie atribuite și urmărite. Administratorul poate vedea cine lucrează la o solicitare și poate separa responsabilitățile. Modulul Colaboratori poate susține atribuiri și comisioane, util atunci când o firmă lucrează cu specialiști interni, externi sau cu puncte de lucru diferite. În loc ca aceste informații să fie notate în mesaje și centralizate ulterior, ele pot face parte din aceeași bază operațională.</p>
<p>Zona Utilizatori permite definirea rolurilor și permisiunilor. Recepția nu are nevoie de aceleași drepturi ca administratorul, iar un tehnician nu trebuie să modifice setările financiare ale întregii firme. O <strong>aplicație CRM custom</strong> poate delimita accesul după responsabilitate, reducând expunerea inutilă a datelor și riscul de modificări accidentale. Parolele, rolurile și permisiunile sunt tratate ca parte a arhitecturii produsului, nu ca o singură autentificare comună.</p>
<p>Modulul Mesaje WhatsApp pregătește texte rapide pentru situațiile recurente: confirmarea primirii, solicitarea unor detalii, comunicarea devizului, anunțarea finalizării sau reamintirea ridicării. Mesajele pot fi standardizate fără ca discuția să devină impersonală. Echipa pornește de la un text corect și îl adaptează cazului, ceea ce reduce timpul pierdut cu formulări repetate.</p>
<p>Rapoartele leagă veniturile, costurile și performanța de documentele din sistem. Registrul oferă o evidență ordonată pentru fișele de intrare, devize și ieșiri. Această separare este importantă: dashboardul arată rapid starea, rapoartele ajută analiza, iar registrul păstrează trasabilitatea documentelor.</p>
</div></article>

<article class="cabit-case-feature is-reverse">{{qrScanner}}<div class="cabit-case-feature__copy">
<span>04 · Fișe de service și scanare QR</span>
<h2>De la recepția echipamentului la fișa de ieșire, fără căutări manuale</h2>
<p>Fluxul de service începe cu o <strong>fișă de intrare</strong>. Aici pot fi asociate datele clientului, echipamentul, accesoriile primite, starea observată, problema declarată și condițiile relevante. O astfel de structură reduce discuțiile ulterioare, deoarece informația inițială este salvată într-un document clar, nu într-un mesaj fragmentat.</p>
<p>După diagnostic poate fi pregătit <strong>devizul de reparație</strong>: operațiuni, piese, cantități, prețuri și observații. Clientul trebuie să poată înțelege ce se propune înainte ca lucrarea să continue. În aplicație, devizul face parte din același traseu ca fișa de intrare și fișa finală, evitând copierea acelorași date între documente independente. Statusul poate arăta dacă solicitarea așteaptă verificarea, acordul, piesele, intervenția, plata sau ridicarea.</p>
<p>La final, <strong>fișa de service de ieșire</strong> poate documenta intervenția efectuată, verificările, recomandările și predarea. Pentru un service de trotinete, calculatoare, telefoane, electrocasnice sau echipamente profesionale, această continuitate creează o evidență utilă atât operațional, cât și în relația cu clientul. Personalul poate vedea ce a fost constatat și ce a fost făcut fără să reconstruiască istoricul din conversații.</p>
<p>Scanarea QR scurtează accesul la fișă. Camera telefonului citește codul asociat, verifică identificatorul și pregătește deschiderea înregistrării corecte. Într-un spațiu în care sunt multe echipamente, această funcție poate fi mai rapidă și mai sigură decât căutarea după nume sau număr. Codul nu înlocuiește permisiunile: utilizatorul trebuie să fie autentificat și autorizat pentru datele accesate.</p>
<p>Acesta este un exemplu concret de funcție pe care o aplicație generalistă nu o oferă întotdeauna în forma necesară. CAB-IT poate construi un <strong>software pentru service reparații</strong> pornind de la documentele deja folosite de firmă, apoi poate automatiza identificarea, generarea PDF, semnarea, notificarea și arhivarea după regulile reale ale afacerii.</p>
</div></article>

<article class="cabit-case-feature">{{salesDark}}<div class="cabit-case-feature__copy">
<span>05 · Vânzări, încasări și cheltuieli</span>
<h2>Fișe de vânzare, situație financiară și documente emise din același flux</h2>
<p>G-Shop nu este doar service; activitatea include și vânzări. Din acest motiv, aplicația are un spațiu separat pentru magazin, cu <strong>fișe de vânzare</strong>, comenzi și indicatori financiari. O vânzare nouă poate porni direct de pe telefon, iar documentul rezultat păstrează produsele, sumele, clientul, încasarea și restul de plată.</p>
<p>În modulul de vânzări, valorile sunt prezentate separat: totalul documentelor, banii încasați, banii care mai trebuie încasați, cheltuielile și suma rămasă. Separarea dintre venit facturat și numerar încasat este esențială. O firmă poate avea vânzări înregistrate, dar o parte din bani să fie încă în așteptare. Dashboardul evită impresia greșită că orice document emis înseamnă și lichiditate disponibilă.</p>
<p>Fișele pot fi semnate electronic în flux și emise în format PDF. Documentul devine ușor de trimis, arhivat și regăsit. Pentru facturi, aplicația poate lega informațiile operaționale de sistemul de facturare ales, fără să pretindă că înlocuiește automat toate obligațiile fiscale. Implementarea concretă depinde de furnizorul de facturare, regulile contabile și integrările aprobate pentru fiecare client.</p>
<p>Cheltuielile pot fi asociate activității pentru ca imaginea financiară să nu arate doar încasările. Piese, consumabile, transport, comisioane sau alte costuri relevante pot fi urmărite în structura stabilită împreună cu beneficiarul. O <strong>aplicație pentru gestiunea banilor firmei</strong> trebuie să explice exact ce calculează și ce nu calculează. G-Shop App oferă un tablou operațional; contabilitatea oficială și raportările fiscale rămân în sistemele și procesele autorizate.</p>
<p>Prin conectarea datelor de service și vânzare, administratorul poate vedea mai bine de unde provin sumele și ce document stă în spatele fiecărei valori. Această trasabilitate este mai importantă decât un grafic spectaculos: permite verificarea și corectarea informației atunci când apare o diferență.</p>
</div></article>

<article class="cabit-case-feature is-reverse">{{salesLight}}<div class="cabit-case-feature__copy">
<span>06 · Conectare cu magazinul online G-Shop</span>
<h2>Un ecosistem comun pentru magazin online, comenzi, service și CRM</h2>
<p>Aplicația a fost gândită în legătură cu ecosistemul online G-Shop, nu ca un produs izolat. Website-ul public atrage și informează clienții, magazinul online gestionează prezentarea și comenzile, iar aplicația mobilă susține operațiunile interne. Conectarea urmărește să reducă introducerea repetată a acelorași date și să păstreze o relație coerentă între comandă, client, produs, document și plată.</p>
<p>Într-o implementare completă, o comandă din magazin poate fi disponibilă în modulul operațional, unde personalul îi verifică produsele, statusul, datele clientului și încasarea. Dacă produsul ajunge ulterior în service, istoricul comercial poate oferi context fără a obliga echipa să caute în alt sistem. Regula exactă de sincronizare trebuie stabilită cu atenție: ce sistem este sursa principală pentru produs, preț, stoc, client, comandă și factură.</p>
<p>Acest tip de <strong>aplicație conectată la magazinul online</strong> este util pentru firme care au depășit etapa în care un plugin și un fișier Excel pot susține toate excepțiile. Integrarea custom permite definirea statusurilor proprii, a documentelor, a rolurilor și a automatizărilor. În același timp, cere disciplină: autentificarea, jurnalele, gestionarea erorilor, backupul, protecția datelor și testarea sincronizării trebuie incluse în proiect.</p>
<p>G-Shop App demonstrează direcția în care un website poate deveni parte din infrastructura firmei. CAB-IT poate realiza pentru alte companii un CRM mobil conectat la WooCommerce, la un magazin custom, la un catalog B2B, la un sistem de programări sau la un API existent. Nu promitem o integrare universală dintr-un singur click. Analizăm platforma, documentația API, volumele, regulile de business și responsabilitatea fiecărui sistem, apoi definim soluția potrivită.</p>
<p>Pentru că proiectul G-Shop a fost amânat la alegerea clientului, sincronizarea și lansarea operațională pot fi reluate etapizat. Fundația de produs și interfețele realizate permit ca următoarea etapă să fie planificată pe module, cu testare controlată înainte de folosirea în producție.</p>
</div></article>

<article class="cabit-case-feature">{{dashboardSetup}}<div class="cabit-case-feature__copy">
<span>07 · Instalare și configurare</span>
<h2>O aplicație instalabilă, configurată pentru fiecare activitate</h2>
<p>G-Shop App a fost proiectată ca o experiență instalabilă pe telefon, cu acces rapid din ecranul principal și interfață adaptată dispozitivului mobil. Această abordare poate reduce fricțiunea față de un portal administrativ deschis mereu dintr-un bookmark, păstrând în același timp avantajele unei aplicații conectate la infrastructura web.</p>
<p>La configurare, spațiul de lucru pornește cu indicatorii la zero și se completează pe măsură ce sunt introduși clienți, fișe, sume și documente. Această stare inițială este importantă în design: utilizatorul trebuie să înțeleagă ce urmează să facă, nu să vadă doar carduri goale. Mesajele de orientare, acțiunile rapide și denumirile explicite reduc nevoia unui manual pentru operațiunile de bază.</p>
<p>Arhitectura poate susține mai multe tipuri de activitate în aceeași aplicație. Un proprietar care administrează un service de trotinete și un service de calculatoare poate schimba proprietatea selectată, iar aplicația afișează informația relevantă pentru acel context. Separarea trebuie păstrată și la nivel de date și permisiuni, nu numai în titlul ecranului.</p>
<p>O <strong>aplicație mobilă pentru administrarea firmei</strong> poate fi livrată în etape: descoperire și modelare a proceselor, prototip, modul de clienți, flux de service, vânzări, rapoarte, integrări și lansare. Această etapizare permite validarea cu utilizatorii reali înainte ca toate funcțiile să fie dezvoltate și reduce riscul de a automatiza un proces care încă nu este clar.</p>
</div></article>

<section class="cabit-case-intro">
<span class="cabit-eyebrow">Securitate și calitatea datelor</span>
<h2>Un CRM mobil trebuie să protejeze datele, nu doar să le afișeze frumos</h2>
<p>O aplicație care gestionează clienți, telefoane, documente de service, sume și facturi trebuie proiectată cu reguli clare de acces. Autentificarea este numai primul strat. Rolurile trebuie să stabilească cine poate vedea, crea, modifica, exporta sau șterge o înregistrare, iar acțiunile sensibile trebuie păstrate într-un jurnal care poate fi verificat. Un tehnician poate avea nevoie de fișa lucrării, dar nu automat și de toate rapoartele financiare ale firmei.</p>
<p>Calitatea datelor este la fel de importantă ca protecția lor. Câmpurile obligatorii, validarea sumelor, statusurile controlate și legăturile dintre documente reduc înregistrările incomplete. Atunci când un deviz devine fișă de ieșire sau o comandă devine vânzare, aplicația trebuie să păstreze identitatea documentelor și să evite dublurile. Pentru sincronizarea cu magazinul online se definesc reguli de conflict: ce se întâmplă dacă același client sau produs este modificat în două locuri și care sistem are prioritate.</p>
<p>Backupul, restaurarea și exportul nu sunt funcții secundare. Înainte de lansare se stabilește frecvența copiilor de siguranță, perioada de păstrare, procedura de recuperare și formatul prin care firma își poate exporta informația. Datele personale se colectează numai în măsura necesară procesului, iar termenele de păstrare și drepturile persoanelor trebuie corelate cu politica firmei și cu cerințele juridice aplicabile.</p>
<p>Pentru un proiect similar, CAB-IT include aceste întrebări în etapa de analiză: unde sunt găzduite datele, cine are acces, cum se revocă un utilizator, ce se înregistrează în audit, cum sunt securizate integrările și cum se testează restaurarea. Nu prezentăm securitatea ca o etichetă absolută; o tratăm ca proces continuu de configurare, actualizare, monitorizare și verificare.</p>
</section>

<section class="cabit-case-capabilities" aria-labelledby="gshop-app-capabilities-title"><header>
<span class="cabit-eyebrow">Funcționalități proiectate</span>
<h2 id="gshop-app-capabilities-title">Ce centralizează aplicația mobilă G-Shop App</h2>
</header><div class="cabit-case-capabilities__grid">
<article><b>CRM clienți</b><p>Căutare, filtrare, status și istoric unitar pentru relația cu fiecare client.</p></article>
<article><b>Fișe de service</b><p>Intrare, diagnostic, deviz, acord, intervenție, ieșire și documente asociate.</p></article>
<article><b>Vânzări și facturi</b><p>Fișe de vânzare, PDF, sume încasate, resturi de plată și conectare cu facturarea.</p></article>
<article><b>Încasări și cheltuieli</b><p>Dashboard operațional pentru bani încasați, venituri în așteptare, costuri și sold.</p></article>
<article><b>QR și mobil</b><p>Scanarea codului pentru acces rapid la fișă, direct din aplicația instalată pe telefon.</p></article>
<article><b>Echipă și permisiuni</b><p>Tehnicieni, colaboratori, comisioane, roluri, parole și drepturi diferențiate.</p></article>
<article><b>WhatsApp</b><p>Mesaje rapide pentru confirmări, devize, statusuri și anunțarea finalizării.</p></article>
<article><b>Rapoarte și registru</b><p>Venituri, costuri, performanță și trasabilitatea fișelor emise.</p></article>
<article><b>Temă light și dark</b><p>Interfață coerentă, adaptată preferinței utilizatorului și condițiilor de lucru.</p></article>
<article><b>Mai multe activități</b><p>Spații distincte pentru service, magazin și alte proprietăți administrate.</p></article>
<article><b>Magazin online</b><p>Arhitectură pregătită pentru comenzi și sincronizare cu ecosistemul G-Shop.</p></article>
<article><b>Dezvoltare etapizată</b><p>Module care pot fi validate și lansate controlat, în funcție de priorități.</p></article>
</div></section>

<section class="cabit-case-intro">
<span class="cabit-eyebrow">Stadiul proiectului</span>
<h2>Ce înseamnă faptul că proiectul a fost amânat de client</h2>
<p>Amânarea nu este prezentată ca o lansare și nici ca un eșec. Clientul a ales să pună temporar în așteptare continuarea proiectului, iar această decizie poate apărea din priorități comerciale, calendar, buget sau nevoia de a stabiliza alte componente ale afacerii. Versiunea realizată rămâne un reper funcțional pentru produsul planificat.</p>
<p>Înainte de reluare, etapa corectă este o verificare a cerințelor actuale: ce s-a schimbat în magazinul online, ce documente sunt folosite, ce integrări sunt disponibile și cine va utiliza fiecare modul. Urmează testarea migrației datelor, verificarea permisiunilor, revizuirea securității și un pilot cu un număr controlat de utilizatori. Abia după aceste verificări pot fi măsurate economiile de timp, rata de completare a fișelor sau calitatea rapoartelor.</p>
<p>Transparența contează și pentru acest studiu de caz. Capturile demonstrează designul și funcțiile implementate, însă valorile afișate au rol de testare sau demonstrație și nu sunt publicate ca rezultate financiare validate. CAB-IT nu susține că aplicația este disponibilă comercial publicului G-Shop în acest moment.</p>
</section>

<section class="cabit-case-intro">
<span class="cabit-eyebrow">Aplicații similare realizate de CAB-IT</span>
<h2>Pentru ce firme putem construi un CRM mobil personalizat</h2>
<p>Modelul G-Shop App se poate adapta pentru service-uri auto, reparații electronice, telefoane, calculatoare, trotinete, biciclete, electrocasnice, echipamente industriale, ateliere, magazine cu montaj, firme de mentenanță și alte afaceri în care clientul, echipamentul, lucrarea, documentul și plata trebuie urmărite împreună. Nu copiem automat aplicația G-Shop; folosim lecțiile de produs și reconstruim fluxul după activitatea fiecărei firme.</p>
<p>Un proiect începe cu documentele și excepțiile reale. Analizăm fișa de intrare, devizul, acordul clientului, stările intervenției, regulile de preț, modul de încasare, rolurile echipei și rapoartele necesare. Apoi decidem dacă soluția trebuie să fie o aplicație mobilă instalabilă, un portal web responsive, un panou desktop sau o combinație. Tehnologia este aleasă după proces, integrare și întreținere, nu doar după efectul de prezentare.</p>
<p>Dacă o firmă caută „<strong>aplicație CRM pentru service</strong>”, „<strong>aplicație fișe service și devize</strong>”, „<strong>software gestiune service reparații</strong>”, „<strong>aplicație mobilă pentru vânzări și facturi</strong>” sau „<strong>dezvoltare CRM custom România</strong>”, această pagină explică exact tipul de soluție pe care CAB-IT îl poate proiecta. Estimarea se face după module, utilizatori, integrări, migrare, securitate și nivelul de suport. Nu există un preț corect calculat numai din numărul de ecrane.</p>
<p>Obiectivul nostru este o aplicație care să reducă introducerea duplicată a datelor, să facă documentele ușor de găsit și să ofere o imagine verificabilă a activității. Înainte de ofertă, putem transforma procesul actual într-o hartă de flux și putem separa funcțiile obligatorii de îmbunătățirile care pot rămâne pentru etapa a doua.</p>
</section>

{{faq}}
</div></section>
HTML;

    return strtr($template, [
        '{{dashboardDark}}' => $dashboardDark,
        '{{dashboardSetup}}' => $dashboardSetup,
        '{{adminModules}}' => $adminModules,
        '{{qrScanner}}' => $qrScanner,
        '{{salesDark}}' => $salesDark,
        '{{salesLight}}' => $salesLight,
        '{{dashboardLight}}' => $dashboardLight,
        '{{faq}}' => cms_work_faq_markup('gshop-app-crm-service'),
    ]);
}
