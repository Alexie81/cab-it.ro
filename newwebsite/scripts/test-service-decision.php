<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../cabit-cms/quote-links.php';
require_once __DIR__.'/../cabit-cms/editorial-discovery.php';

function checkDecision(bool $ok, string $test): void
{
    if (!$ok) throw new RuntimeException($test);
}

$documents = [];
$links = [];
$prices = 0;
foreach (['servicii' => cabit_service_evidence(), 'portofoliu' => cabit_case_observations()] as $folder => $items) {
    foreach ($items as $slug => $info) {
        $path = '/'.$folder.'/'.$slug.'/';
        $documents[] = ['url'=>'https://cab-it.ro'.$path, 'content'=>'Existing copy'];
        $file = __DIR__.'/..'.$path.'index.html';
        $fixture = '<head><title>Test</title></head><body><main><section><h1>Test</h1></section>'
            .'<section>Scope</section><a href="/contact/">Vreau un proiect similar</a></main></body>';
        $input = is_file($file) ? file_get_contents($file) : $fixture;
        $output = cabit_quote_links($input, $path);
        $website = $path === '/servicii/creare-site-web/';
        if ($website) {
            foreach (['buget-site', 'website-restaurant', 'Estimator de buget', 'Uncle Shu', 'data-estimator=', 'commercial-focus.css'] as $removed) {
                checkDecision(!str_contains($output, $removed), 'Unexpected '.$removed);
            }
        } else {
            checkDecision(substr_count($output, 'class="cabit-decision"') === 1, 'Missing block '.$path);
            checkDecision(strpos($output, 'class="cabit-decision"') > strpos($output, '</h1>'), 'Hero '.$path);
        }
        checkDecision(substr_count($output, '<h1') === 1, 'Heading '.$path);
        checkDecision(cabit_quote_links($output, $path) === $output, 'Repeated injection '.$path);
        checkDecision(substr_count($input, '<!--cms-price:') === substr_count($output, '<!--cms-price:'), 'Prices '.$path);
        checkDecision(substr_count($input, 'application/ld+json') === substr_count($output, 'application/ld+json'), 'Schema '.$path);
        checkDecision(str_contains($output, 'id="'.($info['anchor'] ?? 'proba-publica').'"'), 'Fragment '.$path);
        if (isset($info['anchor'])) {
            checkDecision(str_contains($output, $website ? 'id="proces"' : cabit_evidence_url($info)), 'Source '.$path);
            if (isset($info['title'])) checkDecision(str_contains($output, '<title>'.$info['title'].'</title>'), 'Title '.$path);
            if (str_contains($output, 'data-estimator=')) {
                checkDecision(substr_count($output, 'class="ds-reset"') === 1 && substr_count($output, '<output aria-live=') === 1, 'Calculator controls '.$path);
            }
            if ($slug === 'optimizare-conversii') {
                checkDecision(substr_count($output, 'class="cro-plot"') === 2, 'Comparison graphs');
                checkDecision(str_contains($output, 'id="ghiduri-serviciu"') && str_contains($output, 'id="intrebari"'), 'Guides and FAQ');
                checkDecision(str_contains($output, 'href="/contact/?serviciu=conversii#formular"'), 'Conversion enquiry');
            }
            $prices += substr_count($output, 'data-estimator=');
        }
        $links[$path] = $output;
    }
}
checkDecision(count($documents) === 12 && $prices === 4, 'Coverage');
checkDecision(cabit_decision_revision('/servicii/', '2026-08-03') === '2027-01-01', 'Catalog revision');
checkDecision(cabit_decision_revision('/servicii/seo/', '2027-01-03') === '2027-01-03', 'Newer CMS revision');
$reading = [];
foreach (cabit_decision_reading() as $slug => $guides) {
    $prefix = isset(cabit_case_observations()[$slug]) ? 'portofoliu' : 'servicii';
    foreach ($guides as $guide => $label) {
        checkDecision(str_contains($links['/'.$prefix.'/'.$slug.'/'], '/blog/'.$guide.'/'), 'Guide '.$guide);
        $reading[$guide] = true;
    }
}
checkDecision(count($reading) === 25, 'Reading coverage');
cabit_discovery_services($documents);
$updated = $documents;
cabit_discovery_services($documents);
checkDecision($updated === $documents, 'Repeat discovery');
foreach ($documents as $doc) {
    $isService = str_starts_with($doc['url'], 'https://cab-it.ro/servicii/');
    checkDecision($doc['updated'] === ($isService ? '2027-01-01' : '2026-12-31'), 'Missing revision for '.$doc['url']);
    checkDecision(str_contains($doc['content'], 'Existing copy') && isset($doc['evidence']['url']), 'Existing content');
    foreach ($doc['evidence'] as $url) {
        if (!str_starts_with($url, 'https://cab-it.ro/')) continue;
        $target = parse_url($url);
        if (str_starts_with($target['path'], '/blog/')) {
            $catalog = require __DIR__.'/../cabit-cms/article-offers.php';
            checkDecision(isset($catalog[basename($target['path'])]), $url);
            continue;
        }
        checkDecision(str_contains($links[$target['path']] ?? '', 'id="'.$target['fragment'].'"'), $url);
    }
}
echo "9 services, 3 case studies, 4 calculators and knowledge links OK\n";
