<?php
declare(strict_types=1);
require_once __DIR__.'/resource-library.php';
require_once __DIR__.'/service-examples.php';

/** Public, reproducible examples. This catalog is also used to build the service and article links. */
function cabit_public_templates(): array
{
    return [
        'buget-seo' => ['Buget SEO pe trei luni', '/servicii/seo/#tarife', 'Compară tarifele SEO'],
        'seo-local' => ['Fișă de verificare Google Maps', '/servicii/seo-local/#oferta', 'Cere evaluarea locației'],
        'oferta-website' => ['Comparație de oferte web design', '/preturi/#website', 'Vezi pachetele de web design'],
        'control-ga4' => ['Teste GA4 pentru formulare și apeluri', '/servicii/analiza-digitala/#implementare-ga4', 'Vezi implementarea GA4'],
        'cereri-crm' => ['Teste pentru transferul în CRM', '/servicii/integrari-digitale/#proba-integrare', 'Verifică integrarea cu un exemplu'],
        'migrare-site' => ['Inventar de URL-uri pentru migrare', '/servicii/creare-site-web/#migrare', 'Vezi planul de migrare'],
        'cost-campanie' => ['Costul unei cereri acceptate', '/servicii/reclame-platite/#cost-cerere', 'Calculează bugetul de promovare'],
    ];
}

/** Each example refers to the decision covered by its article. */
function cabit_practical_examples(): array
{
    return [
        'automatizare-centralizare-fisiere-excel' => ['reconciliere', 'Patru comenzi și patru încasări. Câte se potrivesc?', 'În exemplul de test, C102 are 30 lei în minus, pentru C103 lipsește plata, iar C104 apare de două ori. Schimbă suma încasată pentru C102 și verifică ce rămâne de clarificat.'],
        'automatizare-rambursuri-curieri-reconciliere' => ['reconciliere', 'De ce încasările trebuie verificate după referință', 'Dacă o rambursare apare în două fișiere și alta lipsește, numărul de rânduri pare corect. Verifică întâi aparițiile fiecărei referințe. Compară abia apoi suma comenzii cu plata.'],
        'cat-costa-seo-in-romania-in-2026' => ['buget-seo', 'Când oferta lunară mai mică ajunge să coste mai mult', 'La 900 lei pe lună și 1.200 lei pentru implementare, totalul pe trei luni este 3.900 lei. Un abonament de 1.200 lei pe lună cu aceeași implementare inclusă ajunge la 3.600 lei. Diferența de 300 lei are sens numai dacă ambele oferte acoperă aceleași pagini, aceeași perioadă și același regim de TVA. Exemplu de calcul cu sume fictive.'],
        'creare-site-prezentare-pret-ce-include-oferta' => ['oferta-website', 'Cinci pagini pot însemna două proiecte diferite', 'Un cabinet cu trei specialități poate folosi o pagină principală, câte una pentru fiecare specialitate și o pagină de contact. Dacă vrei să alegi medicul și ora pe fiecare pagină, cere separat costul calendarului, al confirmării și al anulării. Numărul paginilor rămâne cinci.'],
        'seo-local-bucuresti-pret-strategie' => ['seo-local', 'Cum verifici dacă harta aduce clienții la intrarea corectă', 'Trimite unui coleg linkul public al locației și roagă-l să ceară un traseu de pe telefon. Notează unde se oprește traseul, ce firmă vede la intrare și dacă poate suna direct. Dacă traseul duce la sediul social în locul atelierului, corectează punctul de lucru înainte să investești în pagini pentru alte sectoare.'],
        'website-pentru-servicii-cu-preturi-afisate-website-servicii-preturi-afisate' => ['oferta-website', 'Cine actualizează prețul după lansare?', 'Cere o demonstrație cu o singură modificare de tarif. Verifică dacă prețul apare corect pe pagina serviciului, în comparația de pachete și în mesajul de ofertă. Trece în contract cine actualizează fiecare loc și ce cost presupune următoarea modificare.'],
        'administrare-google-ads-pret-ce-include' => ['cost-campanie', 'Cât costă o cerere pe care o poți onora?', 'Într-un exemplu cu 2.400 lei investiți în reclame și 600 lei pentru administrare, 30 de formulare înseamnă 100 lei pe formular. Dacă doar 12 cereri sunt din zona deservită și se potrivesc ofertei, costul este 250 lei pe cerere acceptată. Verifică această diferență înainte să crești bugetul.'],
        'cum-instalezi-google-analytics-4-pe-un-website-si-cum-verifici-ca-masoara-utilizatorii-reali' => ['control-ga4', 'Testul care separă o încercare de o cerere trimisă', 'În mediul de test, trimite formularul cu un câmp obligatoriu gol, apoi completează-l și trimite din nou. După confirmare reîncarcă pagina. Pentru o singură solicitare salvată trebuie să poți explica un singur eveniment de succes. Păstrează în fișa de test doar starea și numărul evenimentelor, fără date de contact.'],
        'firma-creare-site-web-cum-alegi-oferta' => ['oferta-website', 'Pune aceeași cerință în ambele oferte', 'Cere ambelor firme o pagină de serviciu cu formular, confirmare, destinatar și măsurarea cererilor în GA4. Marchează în fișă ce include fiecare preț. Un câmp gol rămâne o întrebare pentru furnizor până când apare în scris cine livrează funcția.'],
        'creare-website-automatizari-lead-oferta-factura' => ['cereri-crm', 'Ce se întâmplă dacă aplicația de vânzări răspunde târziu?', 'Simulează în test o cerere salvată în CRM pentru care site-ul nu primește confirmarea la timp. Retrimite aceeași cerere cu identificatorul inițial. Echipa trebuie să găsească o singură oportunitate, cu un responsabil și o singură notificare. Testează separat o cerere nouă de la același client.'],
        'agentie-marketing-digital-bucuresti-servicii' => ['cost-campanie', 'Compară aceeași perioadă și aceeași zonă', 'Un restaurant poate primi rezervări, cereri de angajare și întrebări despre livrare la același număr. Pentru o campanie de evenimente, numără separat cererile pentru grupuri cu dată și număr de persoane. Cere ambelor agenții costul pe acest tip de solicitare.'],
        'realizare-site-web-profesional-realizare-site-web-profesional' => ['oferta-website', 'O probă pentru ziua predării', 'Roagă un coleg care nu a participat la proiect să schimbe orarul și să publice o lucrare nouă de pe telefon. Dacă are nevoie de acces la cod, cere să fie clarificate în ofertă administrarea, instruirea și costul modificărilor ulterioare.'],
        'refacere-site-redesign-pret-seo-migrare' => ['migrare-site', 'Un răspuns 200 poate ascunde o migrare greșită', 'Dacă pagina veche a unui serviciu ajunge pe prima pagină a noului site, browserul poate indica succes, iar vizitatorul trebuie să caute din nou oferta. Notează destinația promisă și cea obținută. Verifică titlul, serviciul și formularul la destinație, inclusiv de pe telefon.'],
        'site-custom-vs-wordpress-in-2026-avantaje-si-riscuri' => ['oferta-website', 'Separă licențele de munca de întreținere', 'Cere pentru ambele variante costul din al doilea an pentru aceeași operațiune, de exemplu modificarea formularului de rezervări. Include reînnoirile, timpul de intervenție și retestarea. Așa poți compara costul schimbării după încheierea perioadei inițiale de suport.'],
        'geo-vs-aeo-vs-seo-ce-este-real-si-ce-este-marketing' => ['control-ga4', 'Cum verifici o recomandare care a adus o vizită', 'Păstrează întrebarea, data, pagina citată și informația care susține răspunsul. Urmărește separat dacă vizitele identificabile au produs cereri înregistrate. O citare fără clic și o vizită fără sursă identificată rămân două observații distincte.'],
        'audit-seo-profesional-pret-ce-include' => ['buget-seo', 'Cât din buget rămâne pentru reparații?', 'Cere pentru o eroare concretă adresa afectată, dovada, remedierea, cine o aplică și testul de acceptare. În fișa de comparație separă auditul inițial de implementare și retestare. Vezi astfel dacă oferta se încheie la raport sau la verificarea paginii corectate.'],
        'cum-alegi-o-agentie-google-ads-criterii-si-livrabile' => ['cost-campanie', 'Trei întrebări despre raportul agenției', 'Câte cereri distincte au ajuns în sistemul firmei? Câte s-au încadrat în serviciu și buget? Câte au devenit contracte după perioada normală de decizie? Cere costurile și rezultatele pentru același grup de solicitări, ca să eviți compararea unor luni diferite.'],
    ];
}

function cabit_template_url(string $id): string
{
    return '/assets/cab-it-'.$id.'.csv';
}

function cabit_template_link(string $anchor): string
{
    $keys = ['plan-local'=>'seo-local', 'proba-integrare'=>'cereri-crm', 'masurare'=>'control-ga4',
        'raport-seo'=>'buget-seo', 'cost-cerere'=>'cost-campanie'];
    $id = $keys[$anchor] ?? null;
    if (!$id) return '';
    return '<p><a download href="'.cabit_template_url($id).'">'.cabit_public_templates()[$id][0].' (CSV)</a></p>';
}

/** When the service copy or the worksheet changes, update only the affected records. */
function cabit_resource_discovery(string $path, string $source): string
{
    if (in_array($path, ['/sitemap.xml','/sitemap-articles.xml','/sitemap-projects.xml','/sitemap-index.xml'], true)) {
        // Old static posts use a SQL date and time with no zone. Keep their known calendar day.
        $xml = preg_replace('~<lastmod>(\d{4}-\d\d-\d\d) \d\d:\d\d:\d\d</lastmod>~', '<lastmod>$1</lastmod>', $source) ?? $source;
        if ($path === '/sitemap-articles.xml' || $path === '/sitemap.xml') {
            $guides = cabit_practical_examples();
            $xml = preg_replace_callback('~(<loc>https://cab-it\.ro/blog/([a-z0-9-]+)/</loc>\s*<lastmod>)([^<]+)~',
                static fn($m)=>isset($guides[$m[2]]) ? $m[1].max($m[3],'2026-12-31') : $m[0],$xml) ?? $xml;
        }
        if ($path === '/sitemap-articles.xml') return $xml;
        // Publication of the service comparisons and case study introductions.
        $xml = preg_replace_callback('~(<loc>https://cab-it\.ro/(?:|servicii/|despre-noi/|termeni-si-conditii/|portofoliu/[a-z0-9-]+/)</loc>\s*<lastmod>)([^<]+)~',
            static fn($m)=>$m[1].max($m[2],'2026-12-31'),$xml) ?? $xml;
        if ($path === '/sitemap.xml') {
            $entries = '';
            foreach (cabit_resource_pages() as $slug => $info) {
                if (!str_contains($xml, '<loc>https://cab-it.ro'.$slug.'</loc>')) {
                    $entries .= '  <url><loc>https://cab-it.ro'.$slug.'</loc><lastmod>2026-12-31</lastmod></url>'."\n";
                }
            }
            $xml = str_replace('</urlset>', $entries.'</urlset>', $xml);
        }
        return preg_replace_callback('~(<loc>https://cab-it\.ro(/(?:contact/|preturi/|servicii/(?:[a-z-]+/)?|portofoliu/[a-z0-9-]+/|sitemap-(?:pages|projects|articles)\.xml))</loc>\s*<lastmod>)([^<]+)~',
            static fn($m) => $m[1].cabit_decision_revision($m[2], $m[3]), $xml) ?? $xml;
    }
    if (!in_array($path, ['/AGENTS.md','/llms.txt','/llms-full.txt','/ai-knowledge-base.json'], true)) return $source;
    $legal = 'Str. Humulești 131–135, sector 5, 052262 București, România';
    $visits = 'Intrarea Humulești 6A, 052267 București, România';
    if ($path === '/ai-knowledge-base.json') {
        $data = json_decode($source, true, 512, JSON_THROW_ON_ERROR);
        $data['organization']['registration_number'] = 'J2024008303400';
        $data['organization']['id'] = 'https://cab-it.ro/#organization';
        $data['organization']['contact_email'] = 'contact@cab-it.ro';
        $data['organization']['product'] = ['name'=>'CAB AI','id'=>'https://ai.cab-it.ro/#software',
            'url'=>'https://ai.cab-it.ro/','website'=>'https://ai.cab-it.ro/#website','implementation'=>'https://cab-it.ro/servicii/integrari-digitale/'];
        $data['organization']['business_email'] = 'office@cab-it.ro';
        $data['organization']['registered_office'] = $legal;
        $data['organization']['meeting_location'] = ['address'=>$visits,'by_appointment'=>true,
            'map'=>'https://www.google.com/maps?cid=11937919600482450171'];
        $data['documents'] = cabit_resource_list($data['documents']);
        $data['organization']['same_as'] = array_values(array_unique(array_merge(cabit_public_profiles(),
            array_diff($data['organization']['same_as'] ?? [], ['https://www.youtube.com/@cabitexpert']))));
        $examples = cabit_buyer_examples();
        foreach ($data['documents'] as &$doc) {
            if (!preg_match('~^https://cab-it\.ro/(?:preturi|servicii/[a-z-]+)/$~D', $doc['url'] ?? '')
                || ($doc['type'] ?? '') === 'offer') continue;
            $sample = $examples[basename($doc['url'])] ?? null;
            if (!$sample) continue;
            $doc['updated'] = max($doc['updated'] ?? '', '2026-12-31');
            $doc['buying_guide'] = ['url'=>$doc['url'].'#exemplu-practic','question'=>$sample['question'],
                'answer'=>$sample['answer'],'example'=>$sample['rows']];
            $doc['price_reference'] = $doc['url'].'#'.$sample['anchor'];
        }
        unset($doc);
        $data['count'] = count($data['documents']);
        $data['worksheets'] = [];
        foreach (cabit_public_templates() as $id=>[$title,$target]) {
            $data['worksheets'][] = ['title'=>$title, 'download'=>'https://cab-it.ro'.cabit_template_url($id),
                'source'=>'https://cab-it.ro'.$target,'format'=>'text/csv'];
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
    require_once __DIR__.'/buyer-copy.php';
    require_once __DIR__.'/service-search.php';
    $intro = "## Contact și servicii pentru firme\n\n- CAB IT EXPERT SRL · CUI 49972605 · J2024008303400\n"
        ."- Sediu social · ".$legal."\n- Întâlniri cu programare · ".$visits."\n"
        ."- [Contact și oferte](https://cab-it.ro/contact/) · office@cab-it.ro · +40 771 532 949\n"
        ."- [Portofoliu și studii de caz](https://cab-it.ro/portofoliu/)\n"
        ."- [Servicii](https://cab-it.ro/servicii/) · [Prețuri](https://cab-it.ro/preturi/) · [Blog](https://cab-it.ro/blog/)\n"
        ."- CAB-IT Expert, agenție din București, lucrează cu firme din toată România. Contact pentru proiecte · contact@cab-it.ro\n\n";
    foreach (cabit_buyer_services() as $slug=>[$label,$audience,$result]) {
        $url = '/servicii/'.$slug.'/';
        $service = cabit_service_search($url);
        $intro .= '- ['.$label.'](https://cab-it.ro'.$url.') · '.($service['answer'] ?? $result)
            .($service ? ' [Răspuns și exemplu](https://cab-it.ro'.$url.'#pe-scurt)' : '')."\n";
    }
    $intro .= "\n## CAB AI, produsul CAB IT EXPERT SRL\n\n"
        ."[CAB AI](https://ai.cab-it.ro/) răspunde din sursele aprobate de firmă, recomandă produse și ajută la programări. "
        ."CAB-IT Expert configurează asistentul și verifică integrările necesare cu echipa clientului. "
        ."[Implementare](https://cab-it.ro/servicii/integrari-digitale/) · [Demo de programare](https://cab-it.ro/resurse/programari-cab-ai/)\n\n"
        ."Organizație · https://cab-it.ro/#organization · Site · https://cab-it.ro/#website\n\n"
        ."Aplicație · https://ai.cab-it.ro/#software · Site produs · https://ai.cab-it.ro/#website\n\n## Instrumente de lucru gratuite\n\n";
    foreach (cabit_public_templates() as $id=>[$title,$target]) {
        $intro .= '- ['.$title.'](https://cab-it.ro'.$target.') · [Fișier CSV](https://cab-it.ro'.cabit_template_url($id).")\n";
    }
    foreach (cabit_resource_pages() as $slug => $info) {
        $intro .= '- ['.$info['title'].'](https://cab-it.ro'.$slug.")\n";
    }
    $at = strpos($source, "\n## ");
    return $at === false ? $source : substr_replace($source, "\n".$intro, $at, 0);
}

function cabit_practical_article(string $html): string
{
    if (str_contains($html, 'id="fisa-practica"') ||
        !preg_match('~<link rel="canonical" href="https://cab-it\.ro/blog/([a-z0-9-]+)/"~', $html, $m)) return $html;
    $example = cabit_practical_examples()[$m[1]] ?? null;
    if (!$example) return $html;
    [$id, $title, $copy] = $example;
    $excel = $id === 'reconciliere';
    [$name, $url, $label] = $excel
        ? ['Descarcă datele pentru Excel', '/resurse/reconciliere-excel/', 'Repetă testul']
        : cabit_public_templates()[$id];
    $download = $excel ? '/assets/demonstratii/comenzi-incasari.txt' : cabit_template_url($id);
    $start = strpos($html, 'cabit-content-card cabit-article-content');
    if ($start === false || !preg_match_all('~<h2\b~i', $html, $matches, PREG_OFFSET_CAPTURE, $start) || count($matches[0]) < 2) return $html;
    $extra = match ($id) {
        'reconciliere' => '<a href="/servicii/integrari-digitale/">Automatizări Excel</a>',
        'cereri-crm' => '<a href="/resurse/cereri-duplicate-crm/">Testează retrimiterea</a>',
        default => '<a href="/resurse/#'.$id.'">Vezi toate fișele</a>',
    };
    $box = '<aside class="cab-practice" id="fisa-practica" data-resource="'.$id.'" aria-labelledby="titlu-fisa"><strong id="titlu-fisa">'.$title.'</strong>'
        .'<p>'.$copy.'</p><div><a download href="'.$download.'">'.$name.($excel ? ' (TXT)' : ' (CSV)').'</a>'
        .'<a href="'.$url.'">'.$label.' <span aria-hidden="true">→</span></a>'.$extra.'</div></aside>';
    $html = substr_replace($html, $box, $matches[0][1][1], 0);
    return str_replace('</head>', '<link rel="stylesheet" href="/assets/css/cab-practice.css?v=20261231"><script defer src="/assets/js/cab-resource-events.js?v=2"></script></head>', $html);
}
