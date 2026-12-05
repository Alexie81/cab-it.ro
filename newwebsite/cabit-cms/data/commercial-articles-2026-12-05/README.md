# Revizie editorială: intenție comercială în trei ghiduri existente

Sursele HTML și `manifest.json` actualizează ghidurile despre administrarea Google Ads, instalarea GA4 și auditul SEO. Ghidurile păstrează pașii practici, adresele, autorii, copertele, ancorele existente și data primei publicări. Sunt adăugate modele de livrabile, criterii de verificare și trasee către serviciul relevant și contact.

Exemplele numerice sunt ilustrative. Tarifele actuale, promoțiile și TVA-ul rămân în sursa comună a serviciilor. Auditul detaliat, verificarea inițială și implementarea sunt delimitate explicit. Nu sunt promise rezultate comerciale sau poziții în Google.

## Aplicare

Din rădăcina `newwebsite`:

```text
php scripts/update-commercial-articles-2026-12-05.php
php scripts/update-commercial-articles-2026-12-05.php --apply
```

Prima comandă validează fără publicare. A doua folosește blocarea comună a CMS-ului, refuză suprascrierea unei surse modificate între timp, păstrează istoricul și publică prin calendarul editorial existent. Pagina și înregistrările pentru căutare, AI, RSS și sitemap se regenerează din sursă. Reexecutarea aceluiași lot nu schimbă din nou data actualizării. Ciornele, programările și celelalte articole rămân neschimbate.

După această revizie, modificările curente ale articolului se pot face în editorul CMS obișnuit. Lotul istoric nu trebuie reaplicat peste editări noi.

## Verificări

- Un singur H1, canonical păstrat, titlu/descriere SEO și FAQ vizibil sincronizat cu JSON-LD.
- Data publicării păstrată; `dateModified` reflectă actualizarea reală.
- Toate ancorele anterioare păstrate, cuprins completat cu secțiunile noi.
- Legături către serviciile existente și contact; telefonul folosește `tel:+40771532949`.
- O singură versiune în căutarea site-ului, catalogul AI și sitemap.
- Tabele și paragrafe verificate la 320 px, 390 px și desktop; designul existent este reutilizat.
