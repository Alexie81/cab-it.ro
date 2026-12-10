# Oferta de Crăciun CAB-IT — 10 decembrie 2026

## Livrabile

- Știre în categoria **Noutăți CAB-IT**, 1.530 de cuvinte: https://cab-it.ro/stiri/oferta-craciun-cab-it-reducere-10-implementare-ianuarie-2027/
- Copertă orizontală: `uploads/offers/christmas-2026-banner-v1.webp`, 1672 × 941.
- Afiș vertical pentru ofertă, articol și social: `uploads/offers/christmas-2026-poster-v1.webp`, 1122 × 1402.
- Originalele PNG sunt în `output/imagegen/christmas-2026/`.
- Imaginile au fost generate cu instrumentul imagegen integrat, pornind de la sigla CAB-IT. Prompturile exacte și referințele sunt în `image-prompts.txt`. Dispozitivele din imagini sunt ilustrații comerciale.

## Publicare și fixare

Știrea a fost publicată prin mecanismul CMS existent. Fixarea este unică pentru biblioteca de știri și se încheie la **29 decembrie 2026, 00:00 Europe/Bucharest**, incluzând întreaga zi de 28 decembrie. Nu se repetă anual. Fixarea articolelor de blog este păstrată.

Campania activă `christmas-draft` folosește noul afiș și descrierea alternativă corespunzătoare. Celelalte câmpuri ale campaniei, tema și modul global al site-ului au fost păstrate. Condiții: −10%, maximum 500 lei o singură dată pe proiect, prima perioadă pentru abonamente, costurile terților excluse, avans și implementare în ianuarie 2027 confirmate înainte de plată. Expirarea fixării știrii nu stabilește o dată de sfârșit a campaniei.

## Sursă și validare

`news.html` este sursa editorială. `python scripts/editorial-christmas-2026/build.py` regenerează intrarea `cabit-cms/data/christmas-offer-news-2026.json`.

`php scripts/import-christmas-news-2026.php` validează izolat scrierea, publicarea, schema NewsArticle, imaginile, sursele de căutare/AI și limitele fixării. Aplicarea cu `--apply` scrie în CMS; nu trebuie folosită pentru o simplă verificare. Importatorul verifică oferta activă, păstrează o copie de siguranță pe server, folosește reviziile CMS și refuză înlocuirea unei știri existente diferite.

Verificări efectuate:

- Validare izolată și aceeași verificare pe server; cele 86 de știri existente păstrate, total 87.
- Fixare activă pe 28 decembrie la 23:59:59 și inactivă pe 29 decembrie la 00:00.
- HTTP 200 pentru știre și ambele imagini; fișierele publicate corespund exact celor locale.
- Știrea este prima în pagina Știri, cu marcajul Fixat.
- Prezență în news-search-index.json, sitemap-news.xml, sitemap-stiri.xml, llms.txt și ai-knowledge-base.json.
- Afișul este vizibil în modalul ofertei live; condițiile și tema sunt păstrate.
- Inspecție vizuală desktop și mobil; imaginile încap la 320 și 390 px, fără depășire orizontală în previzualizare.

Endpointul temporar folosit pentru instalare a fost eliminat. Nu au fost încărcate baze de date sau înlocuite calendare editoriale complete.
