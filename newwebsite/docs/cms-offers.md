# Oferte — modul CMS și integrare publică, 2 decembrie 2026

## Administrare

Deschide `http://127.0.0.1:8415/adminpanelcabitro/index.php?section=offers`.
Modulul folosește autentificarea, sesiunea, protecția CSRF, dialogurile și uploadul CMS existent.
Ciorna inițială „Crăciun · 10% pentru proiectul tău” este inactivă: 10%, plafon 500 lei, toate serviciile.

- Cele trei poziții sunt independente: sub meniu, deasupra navbarului și înainte de footer. Dezactivarea tuturor nu oprește reducerea; dezactivarea ofertei o oprește.
- Standard este implicit. Alegerea explicită Standard nu moștenește tema sezonieră a site-ului. „Urmează tema site-ului” moștenește modul activ, cu Standard ca rezervă. Alegerea temei unei oferte nu modifică modul global.
- Campania poate începe imediat (câmp gol la activare), poate avea început viitor și poate rămâne fără termen de sfârșit. Datele folosesc Europe/Bucharest.
- Sunt permise mai multe ciorne/programări, dar niciun interval activat nu se poate suprapune, indiferent de serviciile selectate sau de bannere. O ofertă fără sfârșit blochează programările ulterioare până este dezactivată sau primește un sfârșit.
- Conflictele și reviziile sunt verificate pe server într-o tranzacție SQLite. O campanie nouă nu o înlocuiește automat pe cea existentă. Citirea publică refuză campanii suprapuse provenite din date importate/corupte.
- Previziunea este pagina reală, accesibilă doar sesiunii administratorului, cu token de 30 de minute și antete private/no-store/noindex. Desktop folosește 1280 px, apoi cadrul se micșorează pentru ecranul disponibil; există și 390/320 px. Modificările nesalvate pot fi previzualizate fără publicare. Formularele și navigarea externă sunt blocate în acest cadru.

## Afișare

O singură componentă publică montează pozițiile și modalul. Modalul se deschide exclusiv la click, folosește dialog nativ, Escape și revenirea focusului. CTA-ul implicit folosește `CABIT_CONTACT_PHONE`; nu s-a inițiat niciun apel în teste.

IntersectionObserver urmărește numai bannerul principal. Bara apare când acesta iese din ecran; pe pagini fără banner principal apare direct. Bannerul de footer nu schimbă această regulă. Bara plutește deasupra stratului sticky, fără să rezerve un rând gol în navbar și fără să deplaseze conținutul la pragul de scroll. Pe pagini fără banner principal, spațiul inițial este prevăzut în flux.

Textul barei se repetă vizual pentru o buclă continuă, dar este expus o singură dată tehnologiilor asistive. Animația se oprește la hover/focus; prefers-reduced-motion afișează varianta statică. La cererea utilizatorului nu există buton play/pauză sau comutator de animații în modal.

Accentele festive reutilizează resurse existente: drapel SVG, căciuliță WebP și funcția paharelor de șampanie din `display-mode.js`. Stilul și animațiile sunt limitate la componenta ofertei.

## Regula unică de preț

`cabit_offer_quote()` din `cabit-cms/offers.php` calculează în bani prețul unui proiect și aplică plafonul o singură dată pe suma eligibilă. Nu modifică tarifele de bază. Pentru abonamente folosește numărul de perioade reduse configurat; restul perioadelor rămân la tariful normal.

Catalogul promoțional utilizează aceeași funcție pentru exemplele orientative individuale. Prețurile individuale nu trebuie însumate pentru a construi un contract: totalul proiectului trebuie trecut prin `cabit_offer_quote()`. Plafonul pe proiect, caracterul orientativ și excluderea costurilor terților sunt afișate în condiții și note. „De la”, moneda, TVA și „la cerere” se păstrează. Pentru un tarif de bază EUR se folosește conversia BNR existentă; dacă nu există curs valid, acel tarif rămâne la valoarea de bază, fără conversie inventată.

Manifestul existent `cabit-cms/pricing-bindings.json` este sursa legăturilor. HTML, metadatele și JSON-LD se redau din aceleași valori; paginile generate de bază nu au fost rescrise pentru a stoca reduceri. Selectoarele magazinului și căutarea/asistentul folosesc catalogul efectiv.

Paginile comerciale și catalogul public primesc `Cache-Control: no-store`. Expirarea este verificată pe server la fiecare cerere și în browser cu un temporizator; la revenirea într-o filă se verifică din nou. Oprirea din CMS transmite un eveniment între filele aceluiași browser, iar celelalte file online verifică starea la cel mult 15 secunde. Pentru o eventuală instalare pe live, orice regulă CDN care ignoră antetele aplicației trebuie exclusă pentru aceste rute. Publicarea trebuie păstrată separată de activarea campaniei; ciorna de Crăciun rămâne inactivă.

## Inventar și verificări

Cele 12 pagini din manifest, verificate pentru răspuns HTTP, blocuri de preț și JSON-LD valid:

1. `/`
2. `/preturi/`
3. `/servicii/`
4. `/servicii/creare-site-web/`
5. `/servicii/creare-magazin-online/`
6. `/servicii/seo/`
7. `/servicii/seo-local/`
8. `/servicii/reclame-platite/`
9. `/servicii/social-media/`
10. `/servicii/integrari-digitale/`
11. `/servicii/optimizare-conversii/`
12. `/servicii/analiza-digitala/`

În browser: homepage, Prețuri, Contact și CMS Oferte, la 320 px, 390 px și desktop. Verificate: scroll în ambele direcții, pagină fără banner principal, footer separat, cele patru stiluri, Standard peste o temă globală sezonieră, previzualizare autentică, imagine din bibliotecă, buton tel fără apel, Escape și revenirea focusului, reduced-motion, formularul de contact și deschiderea formularului auditului fără trimitere. Nu s-au trimis formulare către clienți și nu s-au testat livrări de email reale.

Campania temporară de test a fost eliminată. Ciorna Crăciun a rămas inactivă, iar tema globală nu a fost schimbată.

Comenzi:

```powershell
C:/xampp/php/php.exe scripts/validate-offers.php
C:/xampp/php/php.exe scripts/validate-cms-prices.php
C:/xampp/php/php.exe scripts/validate-price-currency.php
```

Testele ofertelor acoperă 136 de verificări: CRUD, revizii concurente, conflicte globale, intervale adiacente, început/sfârșit exact, ora invalidă la schimbarea orei, selecție/toate serviciile, poziții independente, toate temele, 999 → 899,10 lei, 6.000 → 5.500 lei, plafon unic pe proiect cu mai multe linii, perioade de abonament, EUR/RON, securitatea adreselor și cele 12 pagini. Au trecut și testele existente ale catalogului și conversiei BNR.

Nu au fost găsite tarife comerciale din inventarul acestor pagini rămase în afara regulii comune. Serviciile „la cerere” nu au o sumă numerică de redus. Exemplul „0 lei către un furnizor AI” reprezintă un cost terț, nu tariful serviciului. Exemplele istorice din articole nu sunt oferte comerciale curente și nu sunt rescrise.

## Fișiere și rutare

- Model: `cabit-cms/offers.php`, `offers-public.php`.
- CMS: `offers-view.php`, `adminpanelcabitro/offers-api.php`, `offers-preview.php`, `offers.js`, `offers.css`.
- Public: `offers.php`, `offers-page.php`, `offers-catalog.php`, `assets/js/offers.js`, `assets/css/offers.css`.
- Integrare: `.htaccess`, `home-news.php`, motorul de prețuri, catalogul client, comutatorul de monedă și selectorul de pachete existent.
- Serverul PHP local folosește routerul existent din directorul temporar; acesta a fost actualizat pentru noile rute. Apache folosește regulile din `.htaccess`.
- Fișierele minificate/gzip au fost regenerate din sursele JS/CSS. Nu există dependențe noi.

## Rafinări pentru publicare

Bara este lipită de navbar (spațiu măsurat 0 px la 320, 390 și 1280 px). Procentul rămâne vizibil în bară, cu căciuliță pe prima cifră de Crăciun și accentele temei pentru Ziua Națională/Revelion. Fundalurile decorative sunt izolate în banner și respectă mișcarea redusă. Rezumatul campaniei are dată lizibilă, iconițe și etichete distincte.

## Publicare verificată · 2 decembrie 2026

Modul publicat pe `https://cab-it.ro/`, din commitul `5f584d7ca24990a345df2da4d0c45c7208f1a69b`. Au fost transferate 37 de fișiere prin FTPS cu certificat validat, pregătire într-un director privat, copie de siguranță locală și verificarea fiecărui fișier. Configurația serverului a fost păstrată, cu adăugarea numărului public de contact; baza de date locală nu a fost încărcată.

Migrarea serverului confirmă: `christmas-draft`, `enabled=false`, stare `draft`, 10%, plafon 500 lei, toate serviciile. Nu există oferte active. Cele 136 de verificări au trecut pe server într-o bază de date temporară în memorie. Fișierul temporar de verificare a fost eliminat.

Verificate live: cele 12 pagini comerciale de mai sus, Contact, ruta CMS, catalogul și API-ul public. Paginile comerciale sunt `no-store`, datele JSON-LD se parsează, tarifele sunt cele de bază. API-ul CMS fără autentificare răspunde 401, iar previzualizarea fără sesiune/token valid răspunde 403. Verificarea vizuală live a acoperit homepage la 390 px și Prețuri la 1280 px, fără overflow sau promoții afișate. Browserul live cere autentificare pentru CMS; aspectul modulului și previzualizarea au fost verificate local, iar fișierele publicate sunt identice.
