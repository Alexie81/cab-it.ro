<?php
declare(strict_types=1);
require_once __DIR__.'/service-evidence.php';

function cabit_decision_fields(string $id): string
{
    $number = static function(string $name, string $label, string $initial = '', string $max = '100000000', bool $integer = false): string {
        return '<label class="ds-field">'.$label.'<input type="number" name="'.$name.'" min="0" max="'.$max
            .'" step="'.($integer ? '1' : '0.01').'" inputmode="'.($integer ? 'numeric' : 'decimal').'" value="'.$initial
            .'" placeholder="0" autocomplete="off"></label>';
    };
    return match ($id) {
        'buget-site' => '<fieldset><legend>Ce vrei să includă oferta?</legend>'
            .'<label><input type="checkbox" name="copy"> Texte pentru pagini</label>'
            .'<label><input type="checkbox" name="language"> Versiune în altă limbă</label>'
            .'<label><input type="checkbox" name="calendar"> Rezervări online</label></fieldset>'
            .'<div class="ds-fields">'.$number('extra','Opțiuni cotate (lei)').$number('first','Alte costuri anul 1 (lei)')
            .$number('renew','Reînnoiri anul 2 (lei)').'</div>'
            .'<small>Bifele se transferă în cererea de ofertă. Trece suma pentru opțiuni doar dacă ai deja o estimare. Lasă necompletate costurile necunoscute.</small>',
        'buget-magazin' => '<label class="ds-field">Câte produse vei publica?<select name="package">'
            .'<option value="shop">Până la 100 de produse</option><option value="shop500">101–500 de produse</option>'
            .'<option value="shoplarge">Peste 500 de produse</option></select></label>'
            .$number('extra','Import și integrări cotate separat (lei)')
            .'<small>Transportul, tranzacțiile și licențele recurente se verifică separat cu furnizorii aleși.</small>',
        'cost-cerere' => '<div class="ds-fields">'.$number('media','Buget media lunar (lei)','3000')
            .$number('fee','Administrare (lei/lună)').$number('margin','Marjă pe contract (lei)','1500')
            .$number('close','Rată de închidere (%)','20','100').'</div>'
            .'<small>Exemplu editabil pentru o lună. Pornim de la tariful afișat. Adaugă la administrare și alte costuri fixe ale campaniei, dacă există.</small>',
        'rata-conversie' => '<div class="ds-fields">'.$number('visits','Vizite','1000','100000000',true)
            .$number('sent','Cereri confirmate','40','100000000',true).$number('qualified','Cereri acceptate','12','100000000',true).'</div>'
            .'<small>Exemplu editabil cu o singură cerere distinctă pe vizită. Folosește aceeași perioadă pentru toate valorile.</small>',
        'raport-seo' => '<h3>Buget orientativ pentru 3 luni</h3><p>Simulare pentru un abonament nou. Pentru intervenția internă de mai sus nu a existat o factură către client.</p>',
        default => '',
    };
}

function cabit_service_extra(string $id): string
{
    return match ($id) {
        'proba-integrare' => '<h3 id="cab-ai-sdk">Folosești Node.js?</h3><p>Pentru acces la CAB AI într-o aplicație cu Node.js 24 sau mai nou, instalează SDK-ul din directorul proiectului.</p>'
            .'<pre><code>npm install @cab-it-expert/cabai-js</code></pre>'
            .'<p><a href="https://www.npmjs.com/package/@cab-it-expert/cabai-js">Pachetul pe npm</a> · <a href="/stiri/cab-ai-npm-instalare-sdk-node-js/">Ghid de instalare CAB AI</a></p>',
        'plan-local' => '<h3>Ce verificăm la 30 de zile</h3><p>Lista corecțiilor, adresele actualizate și un raport pe tip de contact. Pentru intervenții urmărim localitatea lucrării, cererile eligibile și deplasările confirmate.</p>'
            .'<p><a href="https://support.google.com/business/answer/3038177?hl=ro">Regulile Google pentru profilul unei firme</a></p>',
        'masurare' => '<h3>Exemplu de reconciliere</h3><p>Dacă 12 persoane apasă pe telefon și 5 trimit formularul, totalul clienților rămâne necunoscut. Verifică apelurile preluate, elimină cererile duplicate și află câte s-au încheiat cu un contract.</p>',
        'plan-social' => '<h3>Ce primești în raport</h3><p>Materialul publicat, canalul, cheltuiala și conversațiile relevante. Pentru fiecare propunem o decizie de continuare, ajustare sau oprire, cu motivul ei. Exemplul este ilustrativ.</p>',
        default => '',
    };
}

function cabit_decision_markup(array $item, string $key): string
{
    $id = $item['anchor'];
    $steps = '';
    foreach ($item['steps'] as $name => $detail) {
        $steps .= '<div><dt>'.$name.'</dt><dd>'.$detail.'</dd></div>';
    }
    $fields = cabit_decision_fields($id);
    $interactive = $fields === '' ? cabit_service_extra($id) :
        '<div data-estimator="'.$id.'" hidden>'.$fields.'<output aria-live="polite" aria-atomic="true"></output></div>'
        .'<noscript><p>Activează JavaScript pentru calculul interactiv sau cere direct o estimare.</p></noscript>';
    return '<section class="cabit-decision" id="'.$id.'" aria-labelledby="'.$id.'-title">'
        .'<div class="ds-copy"><span class="ds-kicker">'.$item['label'].'</span>'
        .'<h2 id="'.$id.'-title">'.$item['heading'].'</h2><p>'.$item['answer'].'</p><dl>'.$steps.'</dl>'
        .'<a href="'.cabit_evidence_url($item).'">'.$item['link'].' <span aria-hidden="true">→</span></a></div>'
        .'<div class="ds-panel">'.$interactive.'<a class="ds-quote" href="'.cabit_quote_url($key).'">'.$item['cta'].' <span aria-hidden="true">→</span></a></div></section>';
}

function cabit_case_markup(array $case): string
{
    $service = cabit_service_evidence()[$case['service']];
    return '<section class="cabit-decision" id="proba-publica" aria-labelledby="ds-case-title"><div class="ds-copy">'
        .'<span class="ds-kicker">Verificare CAB-IT Expert · <time datetime="2026-12-21">21 decembrie 2026</time></span>'
        .'<h2 id="ds-case-title">'.$case['title'].'</h2><p>'.$case['finding'].'</p>'
        .'<dl><div><dt>Metodă și limite</dt><dd>'.$case['method'].' Observația privește o singură pagină la data indicată. Nu măsoară comenzi sau venituri.</dd></div></dl>'
        .'<a href="'.$case['source'].'">'.$case['label'].' <span aria-hidden="true">↗</span></a></div>'
        .'<div class="ds-panel"><h3>Probă de lucru</h3><p>'.$case['test'].'</p><h3>Ce merită măsurat</h3><p>'.$case['metric'].'</p>'
        .'<a class="ds-quote" href="/servicii/'.$case['service'].'/#'.$service['anchor'].'">'.$case['action'].' <span aria-hidden="true">→</span></a></div></section>';
}

/** Preserve price-managed metadata, the navigation, and every pre-existing structured offer. */
function cabit_decision_page(string $html, string $path, string $key): string
{
    if (str_contains($html, 'class="cabit-decision"')
        || !preg_match('~^/(servicii|portofoliu)/([a-z0-9-]+)/$~D', $path, $parts)
        || !preg_match('~<main\b[^>]*>.*?<h1\b.*?</h1>.*?</section>~is', $html, $hero, PREG_OFFSET_CAPTURE)) return $html;

    $service = $parts[1] === 'servicii';
    $item = ($service ? cabit_service_evidence() : cabit_case_observations())[$parts[2]] ?? null;
    if (!$item) return $html;
    $block = $service ? cabit_decision_markup($item, $key) : cabit_case_markup($item);
    $reading = '';
    foreach (cabit_decision_reading()[$parts[2]] ?? [] as $slug => $label) {
        $href = '/blog/'.$slug.'/';
        if (!str_contains($html, 'href="'.$href.'"') && !str_contains($html, 'href="https://cab-it.ro'.$href.'"')) {
            $reading .= '<li><a href="'.$href.'">'.$label.'</a></li>';
        }
    }
    if ($reading !== '') {
        $links = '<details class="ds-reading"><summary>Exemple practice din ghiduri</summary><ul>'.$reading.'</ul></details>';
        $block = str_replace('</div><div class="ds-panel">', $links.'</div><div class="ds-panel">', $block);
    }
    // Keep existing implementation sections beside their hero on project pages.
    $afterHero = $hero[0][1] + strlen($hero[0][0]);
    $next = strpos($html, '</section>', $afterHero);
    $at = $service || $next === false ? $afterHero : $next + strlen('</section>');
    $html = substr_replace($html, $block, $at, 0);
    if ($service && isset($item['title'])) {
        $title = htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8');
        $html = preg_replace('~<title>[^<]*</title>~i', '<title>'.$title.'</title>', $html, 1) ?? $html;
        $html = preg_replace('~(<meta (?:property|name)="(?:og|twitter):title" content=")[^"]*"~i', '$1'.$title.'"', $html) ?? $html;
    }
    $assets = '<link rel="stylesheet" href="/assets/css/service-decision.css?v=20261221-2">';
    if (str_contains($block, 'data-estimator')) $assets .= '<script defer src="/assets/js/service-decision.js?v=20261221-2"></script>';
    return str_replace('</head>', $assets.'</head>', $html);
}
