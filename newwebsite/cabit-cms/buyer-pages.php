<?php
declare(strict_types=1);
require_once __DIR__.'/buyer-sections.php';
require_once __DIR__.'/buyer-shell.php';
require_once __DIR__.'/buyer-cases.php';
require_once __DIR__.'/customer-proof.php';
require_once __DIR__.'/service-family.php';
require_once __DIR__.'/service-search.php';

/** Change only page-level markup. Avoid interpreting snippets in a CMS article as metadata. */
function cabit_buyer_metadata(string $html, string $path, bool $editorial, string &$title, string &$description): string
{
    $end = stripos($html,'</head>');
    if ($end === false) return $html;
    $head = substr($html,0,$end);
    $canonical = 'https://cab-it.ro'.$path;
    $decode = static fn($s)=>html_entity_decode($s,ENT_QUOTES|ENT_HTML5,'UTF-8');
    $escape = static fn($s)=>htmlspecialchars($s,ENT_QUOTES|ENT_HTML5,'UTF-8');
    $original = [];
    preg_match_all('~<meta\s+[^>]*(?:name|property)=["\']([^"\']+)["\'][^>]*>~i',$head,$matches,PREG_SET_ORDER);
    foreach ($matches as [$tag,$name]) {
        if (preg_match('~\bcontent=(["\'])(.*?)\1~is',$tag,$v)) $original[$name] = $decode($v[2]);
    }
    preg_match('~<title>(.*?)</title>~is',$head,$match);
    $title = $decode($match[1] ?? '');
    $description = $original['description'] ?? $original['og:description'] ?? '';
    if (!$editorial) {
        $service = cabit_service_search($path);
        $title = $service['title'] ?? cabit_buyer_titles()[$path] ?? $title;
        $description = $service['description'] ?? cabit_buyer_descriptions()[$path] ?? $description;
    }
    if ($title === '' || $description === '') return $html;
    $image = $original['og:image'] ?? $original['twitter:image'] ?? '';
    if (!$image) $image = 'https://cab-it.ro/assets/img/brand/cab-it-expert-preview-v1.jpg';
    if (str_starts_with($image,'/') && !str_starts_with($image,'//')) $image = 'https://cab-it.ro'.$image;
    $tags = [
        'description'=>$description,'og:title'=>$title,'og:description'=>$description,'og:url'=>$canonical,
        'og:site_name'=>'CAB-IT Expert','og:type'=>$original['og:type'] ?? ($editorial?'article':'website'),
        'og:locale'=>'ro_RO','og:image'=>$image,'twitter:card'=>'summary_large_image',
        'twitter:title'=>$title,'twitter:description'=>$description,'twitter:image'=>$image,
    ];
    // Keep an editor's explicit social image and headline when present.
    if ($editorial) {
        foreach ($tags as $name=>$value) if (!empty($original[$name]) && $name !== 'og:url') $tags[$name] = $original[$name];
    }
    $head = preg_replace_callback('~<meta\s+[^>]*(?:name|property)=["\']([^"\']+)["\'][^>]*>~i',
        static fn($m)=>isset($tags[$m[1]]) ? '' : $m[0],$head);
    $head = preg_replace('~<title>.*?</title>|<link\b(?=[^>]*rel=["\']canonical["\'])[^>]*>~is','',$head);
    $head .= '<title>'.$escape($title).'</title><link rel="canonical" href="'.$escape($canonical).'">';
    foreach ($tags as $name=>$value) {
        $head .= '<meta '.(str_starts_with($name,'og:')?'property':'name').'="'.$name.'" content="'.$escape($value).'">';
    }
    return $head.substr($html,$end);
}

function cabit_buyer_evidence(string $html, string $path): string
{
    if ($path === '/') {
        $html = str_replace('Creăm website-uri, optimizăm pentru','Creăm site-uri și magazine online, optimizăm pentru',$html);
        $html = str_replace('Răspunde la întrebări și preia programări.','CAB AI răspunde din informațiile firmei și preia programări.',$html);
    }
    if (str_starts_with($path,'/portofoliu/')) {
        $lead = cabit_case_leads()[basename($path)] ?? '';
        if ($lead !== '') {
            $html = preg_replace_callback('~(<section\b[^>]*cabit-case-hero[^>]*>.*?</h1>\s*<p\b[^>]*>).*?(</p>)~is',
                static fn($m)=>$m[1].htmlspecialchars($lead).$m[2],$html,1);
        }
    }
    if (!str_contains($html, 'class="cab-proof-maps"')) {
        $html = cabit_customer_proof($html, $path);
    }
    $proof = [
        '/'=>['/portofoliu/','Vezi proiectele livrate'],
        '/servicii/'=>['/portofoliu/','Vezi studiile de caz'],
        '/preturi/'=>['/portofoliu/','Compară proiectele livrate'],
        '/servicii/creare-site-web/'=>['/portofoliu/alin-bughius/','AlinBughius.ro · Programări online și CRM'],
        '/servicii/creare-magazin-online/'=>['/portofoliu/ify-ro/','IFY.ro · Magazin pentru produse printate 3D'],
        '/servicii/seo/'=>['/portofoliu/bilka-sistem/','Bilka Sistem · Audit SEO și Google Ads'],
        '/servicii/seo-local/'=>['/portofoliu/spalatoria-ozana/','Spălătoria Ozana · SEO local în București'],
        '/servicii/integrari-digitale/'=>['/resurse/reconciliere-excel/','Încearcă exemplul de reconciliere în Excel'],
        '/servicii/reclame-platite/'=>['/portofoliu/traffic-restaurant/','Traffic Restaurant · Campanii Google și Meta'],
        '/servicii/social-media/'=>['/portofoliu/traffic-restaurant/','Traffic Restaurant · Promovare pe Meta'],
        '/servicii/optimizare-conversii/'=>['/portofoliu/gshop-reparatii-trotinete-bucuresti/','G-Shop · Formular de diagnostic și WhatsApp'],
        '/servicii/analiza-digitala/'=>['#exemplu-practic','Vezi exemplul de măsurare'],
    ];
    if (isset($proof[$path]) && !str_contains($html, 'class="buyer-proof"')) {
        [$href,$caption] = $proof[$path];
        $link = '<a class="buyer-proof" href="'.$href.'">'.$caption.' <span aria-hidden="true">↗</span></a>';
        // A low-emphasis evidence link keeps the main action visually distinct.
        $html = preg_replace_callback('~(<h1\b.*?</h1>\s*<p\b[^>]*>.*?</p>)~is',static fn($m)=>$m[1].$link,$html,1);
    }
    foreach (['studio-desk'=>'Exemplu de lucru','local-listing'=>'Exemplu de profil local','out-experiment'=>'Exemplu de analiză'] as $selector=>$section) {
        $html = preg_replace_callback('~<(?:figure|div)\b[^>]*class="[^"]*\b'.$selector.'\b[^"]*"[^>]*>~i',
            static fn($m)=>$m[0].'<h2 class="buyer-sr">'.$section.'</h2>', $html,1);
    }
    return $html;
}

function cabit_render_search_page(string $html, string $path): string
{
    if (http_response_code() >= 400 || !preg_match('~^/(?:[a-z0-9-]+/)*$~D',$path)) return $html;
    $original = $html;
    try {
        $editorial = preg_match('~^/(blog|stiri)/[^/]+/$~D',$path) && !in_array($path,['/blog/arhiva/','/stiri/politica-editoriala/'],true);
        $title = $description = '';
        $html = cabit_buyer_metadata($html,$path,(bool)$editorial,$title,$description);
        $state = [];
        if (preg_match('~<script\b[^>]*id="cabit-offers-state"[^>]*>(.*?)</script>~is',$html,$data)) {
            $state = json_decode($data[1],true,512,JSON_THROW_ON_ERROR);
        }
        if (!$editorial) {
            $html = cabit_buyer_evidence($html,$path);
            if (isset($state['prices'])) $html = cabit_buyer_answers($html,$path,$state['prices']);
            if ($title !== '') $html = cabit_buyer_graph($html,$path,$title,$description);
        }
        $html = cabit_service_family(cabit_public_shell($html,$path,$state), $path);
        $service = cabit_service_search($path);
        return $service ? cabit_service_search_markup($html, $service) : $html;
    } catch (Throwable $e) {
        error_log('Public page fallback for '.$path.' ('.$e->getMessage().')');
        return $original;
    }
}
