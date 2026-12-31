<?php
declare(strict_types=1);
require_once __DIR__.'/service-evidence.php';
require_once __DIR__.'/commercial-resources.php';

function cabit_decision_fields(string $id): string
{
    $number = static function(string $name, string $label, string $value, string $unit = 'lei', string $max = '100000000'): string {
        $count = $unit === '';
        $min = $name === 'visits' ? 1 : (in_array($name, ['media','margin','close'], true) ? 0.01 : 0);
        return '<label class="ds-field">'.$label.'<span><input type="number" name="'.$name.'" min="'.$min.'" max="'.$max
            .'" step="'.($count ? '1' : '0.01').'" inputmode="'.($count ? 'numeric' : 'decimal').'" value="'.$value.'"'
            .($name === 'extra' ? ' placeholder="0"' : ' required').' autocomplete="off">'
            .($count ? '' : '<i>'.$unit.'</i>').'</span></label>';
    };
    return match ($id) {
        'buget-magazin' => '<label class="ds-field">Produse în catalog<select name="package">'
            .'<option value="shop">Până la 100 de produse</option><option value="shop500">101–500 de produse</option>'
            .'<option value="shoplarge">Peste 500 de produse</option></select></label>'
            .$number('extra','Import și integrări suplimentare',''),
        'cost-cerere' => $number('media','Buget media lunar','3000').$number('fee','Administrare lunară','')
            .$number('margin','Marjă pe contract','1500').$number('close','Rată de închidere','20','%','100'),
        'rata-conversie' => $number('visits','Vizite','1000','').$number('sent','Cereri confirmate','40','')
            .$number('qualified','Cereri acceptate','12',''),
        'raport-seo' => '<fieldset class="ds-duration"><legend>Durata abonamentului</legend>'
            .implode('',array_map(static fn(int $n): string => '<label><input type="radio" name="months" value="'.$n.'"'
                .($n === 3 ? ' checked' : '').'><span>'.$n.($n === 1 ? ' lună' : ' luni').'</span></label>', [1,3,6,12]))
            .'</fieldset>',
        default => '',
    };
}

function cabit_calculator(array $item, string $key, string $fields, string $steps): string
{
    $id = $item['anchor'];
    [$title, $hint, $help] = match ($id) {
        'buget-magazin' => ['Buget de lansare', 'Alege mărimea catalogului și adaugă costurile de import sau integrare pe care le cunoști.', 'Cum alegi pachetul'],
        'cost-cerere' => ['Costul unei cereri', 'Află cât poți plăti pentru o cerere ca să acoperi costul campaniei. Folosește sume pe aceeași bază fiscală.', 'Cum calculăm pragul'],
        'rata-conversie' => ['Calculator de conversii', 'Vezi câte vizite devin cereri acceptate. Folosește aceeași perioadă și numără o singură cerere pe vizită.', 'Cum interpretezi rezultatul'],
        'raport-seo' => ['Calculator de buget SEO', 'Compară costul unui abonament nou pe mai multe perioade. Auditul separat și intervențiile suplimentare se cotează la cerere.', 'Studiu de caz SEO · 221 de articole'],
    };
    return '<section class="cabit-decision" data-tool="'.$id.'" id="'.$id.'" aria-labelledby="'.$id.'-title">'
        .'<div class="ds-intro"><h2 id="'.$id.'-title">'.$title.'</h2><p>'.$hint.'</p></div>'
        .'<div data-estimator="'.$id.'" hidden><div class="ds-controls"><div class="ds-fields">'.$fields.'</div>'
        .'<button type="button" class="ds-reset"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11a9 9 0 1 1 2.2 7M3 4v7h7"/></svg>Resetează</button></div>'
        .'<output aria-live="polite" aria-atomic="true"></output></div>'
        .'<noscript>Activează JavaScript pentru calculul interactiv sau cere direct o estimare.</noscript>'
        .'<div class="ds-footer"><details class="ds-info"><summary>'.$help.'</summary>'
        .'<div class="ds-explanation"><h3>'.$item['heading'].'</h3><p>'.$item['answer'].'</p><dl>'.$steps.'</dl>'.cabit_template_link($id)
        .'<a href="'.cabit_evidence_url($item).'">'.$item['link'].' <span aria-hidden="true">→</span></a></div></details>'
        .'<a class="ds-quote" href="'.cabit_quote_url($key).'">'.$item['cta'].' <span aria-hidden="true">→</span></a></div></section>';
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
    if ($fields !== '') return cabit_calculator($item, $key, $fields, $steps);
    $interactive = cabit_service_extra($id).cabit_template_link($id);
    if ($id === 'proba-integrare') {
        $interactive .= '<p><a href="/resurse/cereri-duplicate-crm/">Testează comanda în CRM</a> · '
            .'<a href="/resurse/reconciliere-excel/">Compară încasările în Excel</a> · '
            .'<a href="/resurse/programari-cab-ai/">Simulează o programare</a></p>';
    }
    return '<section class="cabit-decision" id="'.$id.'" aria-labelledby="'.$id.'-title">'
        .'<div class="ds-copy"><span class="ds-kicker">'.$item['label'].'</span>'
        .'<h2 id="'.$id.'-title">'.$item['heading'].'</h2><p>'.$item['answer'].'</p><dl>'.$steps.'</dl>'
        .'<a href="'.cabit_evidence_url($item).'">'.$item['link'].' <span aria-hidden="true">→</span></a></div>'
        .'<div class="ds-panel">'.$interactive.'<a class="ds-quote" href="'.cabit_quote_url($key).'">'.$item['cta'].' <span aria-hidden="true">→</span></a></div></section>';
}

function cabit_case_markup(array $case): string
{
    $service = cabit_service_evidence()[$case['service']];
    $material = match ($case['name']) {
        'G-Trots' => '<a href="/resurse/cereri-duplicate-crm/">Încearcă testul cu o comandă și un retur →</a>',
        'Auto La Domiciliu' => '<a href="/resurse/#seo-local">Fișă de verificare a prezenței locale →</a>',
        'Uncle Shu' => '<a href="/resurse/#control-ga4">Testează măsurarea apelurilor →</a>',
        default => '',
    };
    return '<section class="cabit-decision" id="proba-publica" aria-labelledby="ds-case-title"><div class="ds-copy">'
        .'<span class="ds-kicker">Verificare CAB-IT Expert · <time datetime="2026-12-21">21 decembrie 2026</time></span>'
        .'<h2 id="ds-case-title">'.$case['title'].'</h2><p>'.$case['finding'].'</p>'
        .'<dl><div><dt>Metodă și limite</dt><dd>'.$case['method'].' Observația privește o singură pagină la data indicată. Nu măsoară comenzi sau venituri.</dd></div></dl>'
        .'<a href="'.$case['source'].'">'.$case['label'].' <span aria-hidden="true">↗</span></a></div>'
        .'<div class="ds-panel"><h3>Probă de lucru</h3><p>'.$case['test'].'</p><h3>Ce merită măsurat</h3><p>'.$case['metric'].'</p>'.$material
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
    if (!$item || ($service && $parts[2] === 'creare-site-web')) return $html;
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
        $target = str_contains($block, 'data-estimator') ? '</div></details>' : '</div><div class="ds-panel">';
        $block = str_replace($target, $links.$target, $block);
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
    $assets = '<script defer src="/assets/js/cab-resource-events.js?v=2"></script><link rel="stylesheet" href="/assets/css/service-decision.css?v=20261221-3">';
    if (str_contains($block, 'data-estimator')) $assets .= '<script defer src="/assets/js/service-decision.js?v=20261221-3"></script>';
    return str_replace('</head>', $assets.'</head>', $html);
}
