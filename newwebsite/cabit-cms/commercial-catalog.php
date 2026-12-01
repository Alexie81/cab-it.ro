<?php
declare(strict_types=1);

/** Public service documents derived from the visible pages; no database access. */
function cabit_commercial_documents(string $root): array
{
    $documents = [];
    foreach (['servicii/creare-site-web', 'servicii/creare-magazin-online', 'preturi', 'servicii', 'contact', 'despre-noi', 'glosar-seo'] as $path) {
        $file = $root . '/' . $path . '/index.html';
        if (!is_file($file)) {
            continue;
        }
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . (string) file_get_contents($file), LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($dom);
        $text = static fn(string $query): string => trim((string) preg_replace('/\s+/u', ' ', (string) $xpath->evaluate($query)));
        $title = $text('string(//title[1])');
        $summary = $text('string(//meta[@name="description"]/@content)');
        $paragraphs = [];
        foreach ($xpath->query('//main//*[self::h1 or self::h2 or self::h3 or self::p or self::li][not(ancestor::nav) and not(ancestor::form)]') as $node) {
            $paragraphs[] = trim((string) preg_replace('/\s+/u', ' ', $node->textContent));
        }
        $documents[] = [
            'id' => 'cab-it-page-' . str_replace('/', '-', $path),
            'type' => str_starts_with($path, 'servicii') ? 'service' : 'page',
            'url' => 'https://cab-it.ro/' . $path . '/',
            'title' => $title,
            'summary' => $summary,
            'cluster' => 'Servicii CAB-IT Expert',
            'entities' => ['CAB-IT Expert', 'CAB IT EXPERT SRL'],
            'region' => 'România',
            'updated' => date('Y-m-d', (int) filemtime($file)),
            'content' => implode(' ', array_filter($paragraphs)),
        ];
    }
    return $documents;
}
