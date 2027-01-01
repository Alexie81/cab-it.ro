<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../cabit-cms/service-examples.php';
require_once __DIR__.'/../cabit-cms/quote-links.php';
require_once __DIR__.'/../cabit-cms/buyer-pages.php';

function check_public_page(bool $passed, string $reason): void
{
    if (!$passed) throw new RuntimeException($reason);
}

$paths = ['/', '/preturi/', '/servicii/'];
foreach (array_keys(cabit_buyer_services()) as $slug) $paths[] = '/servicii/'.$slug.'/';
$titles = $descriptions = [];
$total = 0;
foreach ($paths as $path) {
    $source = file_get_contents(dirname(__DIR__).$path.'index.html');
    $priced = cabit_offer_render_page($source, $path);
    $input = $path === '/' ? cabit_business_identity($priced, $path) : cabit_quote_links($priced, $path);
    $html = cabit_render_search_page($input, $path);
    check_public_page(substr_count($html,'data-server-nav') === 1, $path.' server navigation');
    check_public_page(substr_count($html, '<link rel="canonical" href="https://cab-it.ro'.$path.'">') === 1, $path.' canonical');
    check_public_page(preg_match_all('~<h1\b~i', $html) === 1, $path.' h1');
    check_public_page(str_contains($html, 'href="https://ai.cab-it.ro/"'), $path.' product link');
    check_public_page(str_contains($html, 'class="buyer-proof"'), $path.' proof link');
    if ($path === '/servicii/creare-site-web/') {
        foreach (['website-base', 'website-layout', 'website-showcase'] as $sheet) {
            check_public_page(substr_count($html, 'assets/css/'.$sheet.'.css') === 1, $path.' missing or duplicate '.$sheet);
        }
        check_public_page(!str_contains($html, '/service-base.css') && !str_contains($html, '/cabit-next.min.css'), 'Duplicate website styles');
    } elseif ($path !== '/') {
        check_public_page(str_contains($html, 'assets/css/service-base.css'), $path.' base styles');
    }
    preg_match('~<title>(.*?)</title>~is', $html, $title);
    preg_match('~<meta name="description" content="([^"]*)"~i', $html, $desc);
    $titles[] = $t = html_entity_decode($title[1], ENT_QUOTES|ENT_HTML5, 'UTF-8');
    $descriptions[] = $d = html_entity_decode($desc[1], ENT_QUOTES|ENT_HTML5, 'UTF-8');
    check_public_page(mb_strlen($t) >= 50 && mb_strlen($t) <= 60, $path.' title');
    check_public_page(mb_strlen($d) >= 140 && mb_strlen($d) <= 160, $path.' description');
    preg_match_all('~<script\b[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>~is', $html, $scripts);
    $byId = $faq = [];
    foreach ($scripts[1] as $json) {
        $ld = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        foreach ($ld['@graph'] ?? [$ld] as $node) {
            if (isset($node['@id'], $node['@type'])) {
                $id = $node['@id'];
                check_public_page(!isset($byId[$id]), $path.' duplicate '.$id);
                $byId[$id] = $node;
            }
            if (($node['@type'] ?? '') === 'FAQPage') $faq[] = $node['mainEntity'];
        }
    }
    check_public_page(isset($byId[CABIT_AGENCY], $byId[CABIT_PRODUCT]), $path.' organization and application');
    check_public_page($byId[CABIT_NETWORK]['hasPart'][0]['@id'] === CABIT_PRODUCT_SITE, $path.' publisher network');
    check_public_page($byId[CABIT_PRODUCT_SITE]['isPartOf']['@id'] === CABIT_NETWORK, $path.' inverse link');
    if ($brief = cabit_service_search($path)) {
        $url = 'https://cab-it.ro'.$path;
        $answerId = $url.'#pe-scurt';
        check_public_page(substr_count($html, 'id="pe-scurt"') === 1, $path.' visible brief');
        check_public_page(str_contains($html, '<p>'.htmlspecialchars($brief['answer']).'</p>'), $path.' visible answer');
        check_public_page($byId[$answerId]['description'] === $brief['answer'], $path.' structured answer');
        check_public_page(in_array(['@id'=>$answerId], $byId[$url.'#webpage']['hasPart'], true), $path.' answer graph link');
        check_public_page(substr_count($html, 'cab-resource-events.js?v=3') === 1, $path.' measurement script');
        if ($brief['quote']) {
            $href = cabit_quote_url($brief['quote']);
            check_public_page(str_contains($html, 'class="cab-service-brief__quote" data-placement="mid-page" href="'.$href.'"'), $path.' preselected quote');
        }
    }
    check_public_page(count($faq) === 1 && count($faq[0]) > 0 && $faq[0] === cabit_visible_questions($html), $path.' FAQ mismatch');
    if (str_starts_with($path,'/servicii/') && str_contains($html,'class="seo-faq-group"')) {
        preg_match_all('~<div class="seo-faq-group">.*?</details>\s*</div>~is',$html,$groups);
        foreach ($groups[0] as $group) {
            preg_match_all('~<summary>(.*?)</summary>~is',$group,$questions);
            foreach ($questions[1] as $question) {
                check_public_page(substr_count($question,'<svg class="seo-icon"') === 1, $path.' missing or duplicate FAQ arrow');
                check_public_page(!str_contains($question,'cabit-offer-note'), $path.' campaign note in question');
            }
        }
    }
    $total += count($faq[0]);
}
// Check the CMS price template with and without a campaign, independently of today's offers.
$adsPath = '/servicii/reclame-platite/';
$adsSource = file_get_contents(dirname(__DIR__).$adsPath.'index.html');
foreach (['', 'prima perioadă de facturare', 'primele 2 perioade de facturare'] as $periods=>$term) {
    $prices = cms_price_defaults();
    if ($periods) {
        $prices['ads']['_offer'] = ['old_amount'=>$prices['ads']['amount'], 'cap_ron'=>500, 'periods'=>$periods, 'ends_at'=>''];
        $prices['ads']['amount'] = round($prices['ads']['amount'] * .9, 2);
    }
    $fragments = [];
    foreach (cabit_offer_manifest()[cabit_offer_page_file($adsPath)] as $block) {
        $fragments[$block['id']] = cms_price_render_block($block,$prices);
    }
    $adsPage = cabit_buyer_answers(cabit_offer_replace_blocks($adsSource,$fragments),$adsPath,$prices);
    $question = cabit_visible_questions($adsPage)[0];
    check_public_page($question['name'] === 'Ce include tariful '.cms_price_text($prices['ads']).'?', 'Ads question must contain only the current price');
    $text = $question['acceptedAnswer']['text'];
    check_public_page(substr_count($text,'Reducere plafonată') === ($periods ? 1 : 0), 'Ads conditions belong in the answer');
    if ($periods) check_public_page(str_contains($text,$term), 'Ads billing period');
}
check_public_page(count(array_unique($titles)) === count($paths), 'Duplicate title');
check_public_page(count(array_unique($descriptions)) === count($paths), 'Duplicate description');
$image = '<img src="/assets/img/blog/editorial-december-2026/program-sarbatori.webp" width="1200" alt="Program">';
$card = cabit_listing_images($image, false, dirname(__DIR__));
check_public_page(str_contains($card, '480w, ') && str_contains($card, 'alt="Program"'), 'Blog cover variants');
check_public_page(cabit_listing_images($card, false, dirname(__DIR__)) === $card, 'Duplicate srcset');
foreach (['/uploads/editorial/preview.gif', 'https://other.invalid/poster.jpg', '/uploads/editorial/../test.jpg'] as $src) {
    $external = '<img src="'.$src.'" width="1200">';
    check_public_page(cabit_listing_images($external, true, dirname(__DIR__)) === $external, 'Unsupported cover modified');
}
http_response_code(404);
check_public_page(cabit_render_search_page($input, '/') === $input, 'Error page rewritten');
printf("OK %d public templates and %d visible FAQ answers\n", count($paths), $total);
