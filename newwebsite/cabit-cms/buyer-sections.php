<?php
declare(strict_types=1);
require_once __DIR__.'/buyer-graph.php';

function cabit_buyer_price(array $prices, string $key): string
{
    $p = $prices[$key] ?? [];
    if (!is_numeric($p['amount'] ?? null) || ($p['mode'] ?? '') === 'quote') return 'la cerere';
    $n = (float)$p['amount'];
    $price = number_format($n, $n === floor($n) ? 0 : 2, ',', '.');
    $currency = ($p['currency'] ?? 'RON') === 'RON' ? 'lei' : 'euro';
    return trim(($p['label'] ?? '').' '.$price.' '.$currency.' '.trim($p['period'] ?? ''))
        .match ($p['tax'] ?? '') { 'without'=>' fără TVA', 'with'=>' cu TVA', default=>'' };
}

function cabit_buyer_matrix(array $prices): string
{
    $tiers = [
        ['website','Site de prezentare','O firmă care vrea cereri de ofertă','creare-site-web','Pagini de servicii și un formular testat'],
        ['shop','Magazin online','Un comerciant cu până la 100 de produse','creare-magazin-online','Catalog, coș și finalizarea comenzii'],
        ['automation','Aplicație, CRM sau CAB AI','O echipă cu un proces propriu','integrari-digitale','Flux de lucru și integrări stabilite după analiză'],
        ['seo_monthly','Abonament SEO','Un site care are nevoie de vizibilitate','seo','Priorități, optimizare și verificare lunară'],
    ];
    $html = '<section class="buyer-panel buyer-compare" aria-labelledby="buyer-title"><h2 id="buyer-title">Ce alegi pentru firma ta?</h2>'
        .'<table><caption>Servicii și tarife de pornire</caption><thead><tr><th scope="col">Proiect</th><th scope="col">Pentru cine</th><th scope="col">Ce primești</th><th scope="col">Tarif orientativ</th></tr></thead><tbody>';
    foreach ($tiers as [$id,$label,$who,$slug,$what]) {
        $price = htmlspecialchars(cabit_buyer_price($prices,$id), ENT_QUOTES, 'UTF-8');
        $html .= '<tr><th scope="row"><a href="/servicii/'.$slug.'/">'.$label.'</a></th><td>'.$who.'</td><td>'.$what.'</td><td>'.$price.'</td></tr>';
    }
    $promo = !empty($prices['shop']['_offer']) || !empty($prices['website']['_offer']) || !empty($prices['seo_monthly']['_offer']);
    $html .= '</tbody></table><p>'.($promo?'Tarifele promoționale se aplică în condițiile ofertei afișate pe pagină. ':'')
        .'Pentru un proiect la comandă, estimăm separat funcțiile, licențele și conectarea aplicațiilor.</p></section>';
    return $html;
}

function cabit_buyer_product(): string
{
    return '<p>Cu <a href="https://ai.cab-it.ro/">CAB AI, platforma noastră de chatboți și agenți AI pentru firme</a>, clienții pot întreba despre produse sau pot alege o oră pentru o programare. Echipa CAB-IT instalează asistentul, configurează răspunsurile din sursele aprobate de firmă și le testează pe întrebări reale.</p>'
        .'<p>Verificăm ce date poate furniza magazinul WooCommerce, ce permite integrarea Shopify în versiune beta și cum se transmit cererile către HubSpot. <a href="/resurse/programari-cab-ai/">Încearcă o programare demonstrativă</a>.</p>';
}

function cabit_buyer_steps(string $slug): string
{
    $data = cabit_buyer_services()[$slug] ?? null;
    $body = $data ? '<p>'.$data[1].' '.$data[2].'</p>' : '';
    if ($slug === 'integrari-digitale') $body .= cabit_buyer_product();
    return '<section class="buyer-panel buyer-process" aria-labelledby="buyer-process"><h2 id="buyer-process">Cum lucrăm împreună</h2>'.$body
        .'<ol><li><strong>Stabilim obiectivul</strong>Ne arăți cum lucrezi acum și ce ar trebui să poată face clientul tău.</li>'
        .'<li><strong>Facem o propunere</strong>Agreăm costul, etapele și criteriile de verificare. Testăm soluția înainte de publicare.</li>'
        .'<li><strong>Verificăm după lansare</strong>Urmărim cererile confirmate și alegem împreună următoarea îmbunătățire.</li></ol></section>';
}

function cabit_buyer_answers(string $html, string $path, array $prices): string
{
    // The full promotion, including the previous price, is shown in the pricing cards.
    // In a spoken answer keep only the current tariff, both visibly and in JSON-LD.
    $html = preg_replace_callback('~<(?:div|section) class="(?:seo-faq-group|cabit-service-faq|out-faq-grid)[^"]*".*?</section>~is',
        static fn($block)=>preg_replace('~<del aria-label="Tarif anterior">.*?</del>~is','',$block[0]),$html);
    if ($path === '/servicii/reclame-platite/') {
        $html = preg_replace_callback('~(<summary>Ce include tariful [^?]*?\?.*?)(<small class="cabit-offer-note">.*?</small>)(</summary>.*?<p[^>]*>)(.*?)(</p>)~is',
            static function($m) {
                $note = str_contains($m[4],'cabit-offer-note') ? '' : ' '.$m[2];
                return $m[1].$m[3].$m[4].$note.$m[5];
            },$html,1);
    }
    $q = cabit_purchase_questions($prices);
    $answer = static function(array $pair, int $number=0, string $toggle=''):string {
        [$name,$text]=$pair;
        $index = $number ? '<span aria-hidden="true">'.sprintf('%02d',$number).'</span>' : '';
        return '<details><summary>'.$index.htmlspecialchars($name).($number ? '<i></i>' : $toggle).'</summary><p>'.htmlspecialchars($text).'</p></details>';
    };
    if ($path === '/') {
        // Leave the original delivery-time question and its response in place.
        return preg_replace_callback('~(<div class="faq-list[^"]*">)(.*?)(</div>)~is',static function($m) use ($answer,$q) {
            $faq = '';
            foreach (array_values($q) as $i=>$pair) $faq .= $answer($pair, $i+1);
            if (preg_match('~<details\b[^>]*><summary><span>04</span>.*?</details>~is',$m[2],$launch)) {
                $faq .= str_replace('<span>04</span>', '<span aria-hidden="true">06</span>', $launch[0]);
            }
            return $m[1].$faq.$m[3];
        },$html,1);
    }
    if ($path === '/preturi/' || $path === '/servicii/') {
        $faq = '<section class="buyer-panel buyer-faq" aria-labelledby="buyer-faq-title"><h2 id="buyer-faq-title">Întrebări înainte de ofertă</h2>';
        foreach ($q as $pair) $faq .= $answer($pair);
        $block = cabit_buyer_matrix($prices).cabit_buyer_steps('').$faq.'</section>';
        $anchor = $path === '/servicii/' ? '<section class="seo-final' : '</main>';
        $at = strpos($html,$anchor);
        if ($at === false) $at = strpos($html,'</main>');
        return $at === false ? $html : substr_replace($html,$block,$at,0);
    }
    $slug = basename($path);
    if (!isset(cabit_buyer_services()[$slug])) return $html;
    $topic = ['seo'=>'search','integrari-digitale'=>'ai','reclame-platite'=>'ads','seo-local'=>'country',
        'social-media'=>'ads'][$slug] ?? '';
    if ($topic) {
        $arrow = '<svg class="seo-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>';
        $html = preg_replace_callback('~(<div class="seo-faq-group"[^>]*>)(.*?)(</details>\s*</div>)~is',
            static fn($m)=>$m[1].$m[2].'</details>'.$answer($q[$topic],0,$arrow).'</div>',$html,1);
    }
    // The website page includes the delivery and handover steps in its own timeline.
    if ($slug === 'creare-site-web' && str_contains($html, 'id="proces"')) return $html;
    $block = cabit_buyer_steps($slug);
    $at = preg_match('~<section[^>]*class="[^"]*(?:seo-faq |cabit-service-faq-section|out-faq)[^"]*"~i', $html,$match,PREG_OFFSET_CAPTURE)
        ? $match[0][1] : strpos($html,'</main>');
    return $at === false ? $html : substr_replace($html,$block,$at,0);
}
