<?php
declare(strict_types=1);

/** Content shared by the public guides, their video metadata and the discovery feeds. */
function cabit_demos(): array
{
    return [
        'reconciliere-excel' => [
            'id' => 'excel', 'youtube' => 'https://www.youtube.com/watch?v=W5Sp53NIGYk', 'topic' => 'Excel', 'title' => 'Cum verifici în Excel dacă ai încasat toate comenzile',
            'summary' => 'Compară două liste după ID. Identifică plata care lipsește, încasarea dublă și diferența de 30 lei din exemplul cu patru comenzi.',
            'exercise' => 'Cât ai încasat pentru C102?',
            'steps' => [
                'Copiază comenzile și încasările în două tabele. În fișierul de mai jos, coloanele A și B conțin comanda și suma datorată, iar D și E conțin referința plății și suma primită.',
                'Compară identificatorii, chiar dacă tabelele sunt sortate diferit. C101 are o singură plată de 180 lei. Pentru C102 apar 210 lei în loc de 240 lei.',
                'C103 nu are nicio plată. Pentru C104 există două înregistrări de 120 lei. Verifică extrasul înainte să marchezi o încasare dublă. Poate fi un import repetat.',
                'În exemplu, o comandă trebuie să aibă o singură încasare. Dacă accepți rate, avansuri sau rambursări parțiale, grupează mai întâi tranzacțiile distincte și compară soldul.',
            ],
            'action' => 'Discută automatizarea raportului', 'form' => 'automatizare',
            'related' => '/blog/automatizare-centralizare-fisiere-excel/', 'label' => 'Cum centralizezi fișierele mai multor echipe',
        ],
        'cereri-duplicate-crm' => [
            'id' => 'crm', 'youtube' => 'https://www.youtube.com/watch?v=jHUQuQ59vxY', 'topic' => 'Magazin online și CRM', 'title' => 'O comandă trimisă de două ori în CRM. Ce se întâmplă cu stocul?',
            'summary' => 'Repetă trimiterea unei comenzi și a returului. Verifică dacă magazinul rezervă o singură piesă și o repune în stoc o singură dată.',
            'exercise' => 'Trimite aceeași comandă de două ori',
            'steps' => [
                'Un client comandă ultima piesă. Magazinul trimite comanda C101 către CRM. După prima salvare, stocul disponibil scade de la o bucată la zero.',
                'Conexiunea se întrerupe înainte să ajungă confirmarea. La reîncercare, conectorul trimite același ID. Sistemul recunoaște operațiunea și păstrează o singură comandă.',
                'După verificarea returului, piesa reintră în stoc. Repetă notificarea de retur. Dacă în stoc apar două bucăți, integrarea a numărat de două ori aceeași piesă.',
                'Într-un sistem real, salvează identificatorul operațiunii și mișcarea de stoc în aceeași tranzacție. Testează și două cereri simultane, plus o comandă nouă de la același cumpărător cu un ID diferit.',
            ],
            'action' => 'Discută integrarea cu CRM-ul tău', 'form' => 'crm',
            'related' => '/portofoliu/g-trots-platforma-service-magazin-automatizari/#proba-publica', 'label' => 'G-Trots · cum se leagă magazinul de atelier',
        ],
        'programari-cab-ai' => [
            'id' => 'calendar', 'youtube' => 'https://www.youtube.com/watch?v=EOlmW-1AfmE', 'topic' => 'CAB AI', 'title' => 'Cum alegi un interval pentru o programare cu CAB AI',
            'summary' => 'Încearcă o simulare cu două servicii de salon. Vezi cum se schimbă orele disponibile când durata crește de la 30 la 75 de minute.',
            'exercise' => 'Ce serviciu dorești joi?',
            'steps' => [
                'La 16:30 agenda are o fereastră liberă de 75 de minute, iar la 18:00 rămân doar 30 de minute. Un tuns de jumătate de oră încape în ambele.',
                'Adaugă un coafat. Serviciul de 75 de minute încape doar între 16:30 și 17:45. CAB AI poate cere disponibilitatea de la aplicația în care îți gestionezi programările.',
                'Alege 16:30 și confirmă. La o nouă căutare, intervalul ocupat trebuie exclus. Într-o integrare reală, agenda reverifică disponibilitatea la salvare, inclusiv dacă doi clienți au ales aceeași oră.',
                'Dacă agenda respinge cererea, oferă o altă oră. Confirmarea către client trebuie să urmeze salvării. Aici folosești o simulare locală cu date fictive, fără conectare la un salon.',
            ],
            'action' => 'Discută conectarea agendei tale', 'form' => 'automatizare',
            'related' => 'https://ai.cab-it.ro/ro/solutii/programari', 'label' => 'Vezi exemplul pe platforma CAB AI',
        ],
    ];
}

function cabit_resource_pages(): array
{
    $pages = ['/resurse/' => [
        'title' => 'Instrumente gratuite pentru firme',
        'summary' => 'Fișe pentru compararea ofertelor de site, bugete SEO, Google Maps și teste practice pentru Excel, CRM și programări.',
    ]];
    foreach (cabit_demos() as $slug => $demo) $pages['/resurse/'.$slug.'/'] = $demo;
    return $pages;
}

function cabit_resource_list(array $documents): array
{
    $pages = cabit_resource_pages();
    foreach ($documents as $i => $document) {
        $path = (string)parse_url($document['url'] ?? '', PHP_URL_PATH);
        if (isset($pages[$path])) unset($documents[$i]);
    }
    foreach ($pages as $path => $item) {
        $record = ['type'=>'page', 'url'=>'https://cab-it.ro'.$path, 'title'=>$item['title'],
            'summary'=>$item['summary'], 'updated'=>'2026-12-31', 'language'=>'ro',
            'content'=>implode("\n", $item['steps'] ?? [$item['summary']])];
        if (isset($item['id'])) $record['video'] = 'https://cab-it.ro/assets/demonstratii/'.basename($path).'.mp4';
        if (isset($item['youtube'])) $record['youtube'] = $item['youtube'];
        $documents[] = $record;
    }
    return array_values($documents);
}
