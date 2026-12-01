# Notificări CMS și Web Push

Alertele noi se trimit direct după răspunsul HTTP. Verificarea periodică recuperează încercările nereușite și trimite alertele pentru ciorne.

## Funcționare

- `notifications.php`: inbox per administrator, abonamente pe dispozitiv, chei VAPID și coadă de livrare în `storage/cms-notifications.sqlite` (privat, exclus din Git).
- Audit nou și abonare: evenimentele sunt înregistrate după salvarea reușită. Contactele din auditul demonstrativ nu trimit notificări.
- Clicuri pe apel și WhatsApp: același vizitator/indicator/minut produce cel mult o alertă. Numărătorile din statistici nu sunt modificate. Clicul nu confirmă o convorbire efectuată.
- Securitate: parola inițială, schimbarea parolei și pragul de 8 autentificări eșuate în 15 minute.
- Articole neterminate: modificările textului sunt salvate privat după 2 secunde de inactivitate. După 30 de minute fără editare apare o singură alertă cu link de recuperare. Fișierele selectate, dar încă neîncărcate, nu sunt recuperate. Salvarea articolului elimină ciorna și alerta ei.
- Citirea și ștergerea sunt sincronizate în cont. O notificare citită se șterge după 72 de ore de la prima citire, inclusiv din coada push; recitirea nu prelungește termenul.
- Mesajele de pe ecranul blocat omit datele de contact și notițele. Service worker-ul nu memorează pagini autentificate în cache.
- Endpointurile push sunt validate și limitate la serviciile browserelor. Nu se urmăresc redirecționări. Abonamentele expirate (404/410) sunt eliminate; erorile temporare au maximum 6 încercări, cu pauze progresive. Mesajele mai vechi de o zi nu se mai trimit.

## Dependențe și serviciul de livrare

PHP 8.2+, cURL, OpenSSL cu suport EC, mbstring, PDO SQLite; recomandat bcmath. Instalează versiunile fixate prin `composer install --no-dev --no-scripts` în acest director. `vendor/` este exclus din Git și trebuie instalat/pachetat explicit la publicare.

Pe Windows/XAMPP, pornește din rădăcina proiectului:

```powershell
$env:OPENSSL_CONF = 'C:/xampp/apache/conf/openssl.cnf'
php cabit-cms/notification-worker.php --loop
```

Procesul verifică la 10 secunde. Pentru producție, configurează separat un serviciu supravegheat sau cron la fiecare minut:

```text
* * * * * /usr/bin/php /cale/proiect/cabit-cms/notification-worker.php
```

Fișierul worker refuză accesul HTTP. Nu expune un URL public de cron. Stocarea, sursele CMS și dependențele sunt protejate de `.htaccess`; configurațiile Nginx trebuie să păstreze aceste blocări. Păstrează baza de notificări la deploy, pentru a nu pierde cheia VAPID și abonamentele.

## Dispozitive

Butonul de activare cere permisiunea numai după apăsare. Pe Android/desktop este necesar un browser compatibil și HTTPS (localhost este acceptat pentru testarea pe același calculator). Pe iPhone/iPad, folosește iOS/iPadOS 16.4+ și adaugă panoul pe ecranul principal, apoi activează alertele din aplicația instalată. O adresă HTTP din rețeaua locală nu este suficientă pentru push pe telefon. Un panou local accesibil prin HTTPS trebuie să rămână pornit pentru a genera și livra alerte.

Notificările pot sosi cu ecranul blocat; un telefon oprit sau fără conexiune nu poate primi instantaneu. Sistemul de operare poate întârzia afișarea (Focus, economisire de energie, permisiuni). Ieșirea explicită din cont revocă abonamentul dispozitivului asociat sesiunii.

Documentație: [WebKit pentru iOS](https://webkit.org/blog/13878/web-push-for-web-apps-on-ios-and-ipados/), [biblioteca Web Push PHP](https://github.com/web-push-libs/web-push-php).

## Autorizarea dispozitivelor

Livrarea este legată de contul autentificat și de sesiunea dispozitivului. Delogarea revocă abonamentul. Expirarea sesiunii, revocarea unui dispozitiv memorat sau schimbarea parolei opresc livrarea. Pentru alerte după închiderea browserului, folosește autentificarea cu «Ține-mă minte» (maximum 30 de zile). Permisiunea de notificare singură nu autorizează livrarea.
