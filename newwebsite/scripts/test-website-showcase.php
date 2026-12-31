<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once __DIR__.'/../cabit-cms/quote-links.php';
require_once __DIR__.'/../cabit-cms/buyer-pages.php';

function check_showcase(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

$path = '/servicii/creare-site-web/';
$file = dirname(__DIR__).$path.'index.html';
$source = file_get_contents($file);
check_showcase(gzdecode(file_get_contents($file.'.gz')) === $source, 'Static page and gzip differ');
// The preload must select the same capture as the first screen, even on high-DPI phones.
check_showcase(preg_match('~<img src="[^"]+/arra-wide-home\.webp" srcset="([^"]+)" sizes="([^"]+)"~', $source, $hero) === 1, 'Responsive lead image');
check_showcase(substr_count($source, 'imagesrcset="'.$hero[1].'" imagesizes="'.$hero[2].'"') === 1, 'Single matching image preload');
$blocks = cabit_offer_manifest()[cabit_offer_page_file($path)];
$prices = cms_price_defaults();
$base = $prices['website'];
foreach ([
    'standard' => $base,
    'campaign' => array_replace($base, ['amount'=>899.10, '_offer'=>[
        'old_amount'=>999, 'cap_ron'=>500, 'periods'=>1, 'ends_at'=>'2027-01-08T00:00'
    ]]),
    'capped' => array_replace($base, ['amount'=>9500, '_offer'=>[
        'old_amount'=>10000, 'cap_ron'=>500, 'periods'=>1, 'ends_at'=>''
    ]]),
    'quote' => array_replace($base, ['mode'=>'quote','label'=>'Ofertă personalizată','amount'=>null]),
] as $variant => $price) {
    $prices['website'] = $price;
    $fragments = [];
    foreach ($blocks as $block) {
        $fragments[$block['id']] = cms_price_render_block($block, $prices);
    }
    $intro = $fragments['p4'];
    $offer = isset($price['_offer']);
    check_showcase(substr_count($intro, '<del ') === (int)$offer, $variant.' prior price');
    check_showcase(substr_count($intro, 'de la') === (int)($variant !== 'quote'), $variant.' price prefix');
    if ($variant === 'campaign') check_showcase(str_contains($intro,'899,10 lei') && str_contains($intro,'−10%'), 'Campaign price');
    if ($variant === 'capped') check_showcase(str_contains($intro,'−5%'), 'Use effective discount after cap');
    if ($variant === 'quote') check_showcase(str_contains($intro,'Ofertă personalizată') && !str_contains($intro,'cabit-money'), 'Custom quote');

    $html = cabit_offer_replace_blocks($source, $fragments);
    $html = cabit_buyer_evidence(cabit_quote_links($html, $path), $path);
    $html = cabit_buyer_answers($html, $path, $prices);
    $html = cabit_buyer_graph($html, $path, 'Creare site web', 'Preț și exemple');
    check_showcase(substr_count($html,'class="buyer-proof"') === 1 && str_contains($html, 'Vezi proiectul ARRA Events'), 'Single project proof');
    check_showcase(substr_count($html,'aria-label="Repere în pagină"') === 1, 'Single section menu');
    preg_match('~<nav class="web-jump"[^>]*>(.*?)</nav>~s', $html, $menu);
    preg_match_all('~<a href="#([^"]+)"~', $menu[1] ?? '', $shortcuts);
    check_showcase($shortcuts[1] === ['oferta','proiecte','proces','migrare','exemplu-practic','intrebari'], 'Website section shortcuts');
    foreach ($shortcuts[1] as $target) {
        check_showcase(substr_count($html, 'id="'.$target.'"') === 1, 'Unique shortcut target '.$target);
    }
    preg_match_all('~<use href="#(wi-[^"]+)"~', $html, $icons);
    foreach (array_unique($icons[1]) as $icon) {
        check_showcase(substr_count($html, 'id="'.$icon.'"') === 1, 'Missing or duplicate website icon '.$icon);
    }
    check_showcase(substr_count($html, 'class="web-request"') === 1, 'Single sample quote');
    check_showcase(substr_count($html,'id="proces"') === 1 && !str_contains($html,'id="buyer-process"'), 'Single project timeline');
    preg_match('~<script type="application/ld\+json">(.*?)</script>~s',$html,$ld);
    $nodes = json_decode($ld[1],true,512,JSON_THROW_ON_ERROR)['@graph'];
    $graph = array_column($nodes,null,'@type');
    $spec = $graph['Service']['offers']['priceSpecification'] ?? null;
    check_showcase(($spec['minPrice'] ?? null) === $price['amount'], $variant.' structured price');
    check_showcase(isset($spec['validThrough']) === ($variant === 'campaign'), $variant.' validity');
    $faq = cabit_visible_questions($html);
    check_showcase(count($faq) === 8 && $faq === $graph['FAQPage']['mainEntity'], $variant.' FAQ answers');
}
echo "OK Website showcase, campaign, cap, quote, navigation and structured answers\n";
