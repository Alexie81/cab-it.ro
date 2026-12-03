# Oferta de Ziua Națională — publicare 3 decembrie 2026

Oferta activă folosește afișul vertical furnizat de proprietar. Știrea amplă folosește afișul orizontal și este publicată în categoria **Noutăți CAB-IT**:

https://cab-it.ro/stiri/oferta-ziua-nationala-reducere-10-implementare-ianuarie-2027/

Fixarea știrii se încheie la **21 decembrie 2026, 00:00 Europe/Bucharest**: rămâne fixată până la finalul zilei de 20 decembrie inclusiv. Aceasta este durata fixării, nu o modificare a valabilității campaniei, care rămâne până la dezactivare.

Campania are reducere de 10%, maximum 500 lei o singură dată pe proiect, toate serviciile eligibile și prima perioadă pentru abonamente. Bugetele media și costurile terțe sunt excluse. Avansul și calendarul din ianuarie 2027 se confirmă înainte de plată. Știrea explică exemplele 999 → 899,10 lei și 6.000 → 5.500 lei și nu garantează un număr de comenzi.

## Editor CMS

Cele patru zone sunt Oferta, Reducerea, Unde apare și Text și imagini. Opțiunile avansate se deschid la nevoie. Descrierea și condițiile folosesc Tiptap și aceleași extensii ca editorul articolelor: formatare, titluri, liste, culori, linkuri, separatoare, tabele, imagini din bibliotecă sau încărcate, lățime și text alternativ. Afișul principal rămâne separat și se poate deschide la dimensiune completă.

HTML-ul este curățat pe server cu sanitizatorul articolelor. Textul simplu pentru catalogul public și AI este derivat din conținut. Campaniile existente cu text simplu rămân compatibile. Autentificarea, CSRF, reviziile concurente și regula unei singure oferte active sunt păstrate.

Sursă editor: `scripts/article-editor/offer-editor.js`. Generare: `npm run build:offers` în acel director. Nu se editează manual bundle-ul din administrare.

## Verificări

- 19 verificări pentru editor: salvare/redeschidere, HTML, imagini, limite, protecție împotriva markup-ului nesigur și proiecție publică.
- 136 verificări ale regulilor ofertelor și 84 de verificări pentru descoperire/SEO.
- Test în browser: ciornă locală, text aldin, imagine din bibliotecă redimensionată, tabel, salvare și previzualizare în site. Ciorna de test a fost eliminată.
- Editor și ofertă publică la 320 px, 390 px și desktop; fără depășire orizontală. Linkul de apel verificat fără inițierea apelului.
- Știrea, coperta, categoria, datele NewsArticle, oferta activă și marcajul Fixat verificate pe producție.
- Publicarea codului a inclus copii de siguranță și verificarea identică a fișierelor transferate; nu s-au înlocuit bazele de date de pe server cu cele locale.
