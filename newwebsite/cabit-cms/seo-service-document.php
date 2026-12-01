<?php
declare(strict_types=1);

/** Build the crawler's service record from the same public offer customers see. */
function cabit_seo_service_document(string $root, string $serviceSlug = 'seo'): array
{
    $file = $root . '/servicii/' . $serviceSlug . '/index.html';
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    try {
        $dom->loadHTML('<?xml encoding="UTF-8">' . file_get_contents($file), LIBXML_NONET);
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
    $xpath = new DOMXPath($dom);
    $graph = json_decode($xpath->evaluate('string(//script[@type="application/ld+json"][1])'), true, 512, JSON_THROW_ON_ERROR);
    $service = array_values(array_filter($graph['@graph'], static fn(array $node): bool => $node['@type'] === 'Service'))[0];
    $parts = [];
    foreach ($xpath->query('//main//*[self::h2 or self::h3 or self::p or self::dt or self::dd or self::summary or (self::li and not(.//p))][not(ancestor::figure) and not(ancestor::div[@class="seo-ai-demo"])]') as $node) {
        $parts[] = trim((string) preg_replace('/\s+/u', ' ', $node->textContent));
    }
    return [
        'id' => 'cab-it-page-servicii-' . $serviceSlug,
        'type' => 'service',
        'url' => $service['url'],
        'title' => $service['name'],
        'summary' => $service['description'],
        'region' => $service['areaServed']['name'],
        'entities' => ['CAB-IT Expert', 'CAB IT EXPERT SRL'],
        'offers' => $service['hasOfferCatalog']['itemListElement'],
        'updated' => date('Y-m-d', (int) filemtime($file)),
        'content' => implode(' ', $parts),
    ];
}
