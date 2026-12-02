# Editorul de articole CAB-IT

Editorul vizual folosește Tiptap și se încarcă exclusiv din fișierele site-ului. Nu trimite conținutul spre un editor extern.

## Construire

Din acest director: `npm ci`, apoi `npm run build`. Se generează `adminpanelcabitro/article-editor.js`. Versiunile sunt fixate în `package-lock.json`; dependențele Tiptap și esbuild au licență MIT.

## Publicare

API-ul autentificat `adminpanelcabitro/article-editor-api.php` folosește sesiunea administratorului, protecție CSRF, validare HTML și verificarea reviziei pentru a evita suprascrierile concurente.

Manifestul privat din `storage/editorial-december-2026` este sursa pentru starea articolului, data publicării și versiunile editate. Paginile și indexurile publice sunt proiectate din același manifest la fiecare acces. Ciornele, articolele viitoare și cele șterse nu sunt expuse. Indexabilitatea și includerea în catalogul AI sunt controlate separat; indexarea efectivă rămâne decizia motorului de căutare.

Nu se încarcă baze de date, manifestul local sau fișierele de test peste datele de producție. Tabelele pentru categorii și măsurători se creează automat. Coperțile categoriilor sunt folosite numai dacă articolul nu are o imagine proprie.

## Măsurători

`article-event.php` colectează totaluri zilnice pe articol: vizualizări, deschideri din site, clicuri pe linkuri, telefon, WhatsApp, inițieri de distribuire și linkuri copiate. Nu reconstruiește istoricul anterior activării și nu confundă inițierea unei acțiuni cu o convorbire sau postare confirmată. Respectă DNT/GPC, verifică originea și eligibilitatea articolului, limitează frecvența și deduplică evenimentele. Adresele IP brute și destinațiile linkurilor nu sunt stocate în statistici.

## Verificare

- `php scripts/validate-article-writer.php`
- `php scripts/validate-editorial-admin.php`
- `php scripts/validate-cms-articles.php`

Primul test izolează datele într-un director temporar și verifică publicarea, programarea, retragerea, SEO, asistentul, coperțile și măsurătorile. Verificarea vizuală acoperă scroll-ul categoriilor pe telefon, scrierea, inserarea și redimensionarea imaginilor, tabelele, previzualizarea Google, statisticile și distribuirea.
