<?php
declare(strict_types=1);
require_once __DIR__.'/decision-guides.php';
require_once __DIR__.'/service-tools.php';

/** Public quote links use the same service keys as the pricing page. */
function cabit_quote_url(string $service): string
{
    return '/contact/?serviciu='.rawurlencode($service).'#formular';
}

/** Limit replacements to the offer buttons inside <main>. Keep global navigation and client links intact. */
function cabit_quote_links(string $html, string $path): string
{
    $targets = [
        '/servicii/creare-site-web/' => 'website',
        '/servicii/creare-magazin-online/' => 'magazin-online',
        '/servicii/seo/' => 'seo',
        '/servicii/seo-local/' => 'seo-local',
        '/servicii/reclame-platite/' => 'promovare',
        '/servicii/social-media/' => 'social-media',
        '/servicii/integrari-digitale/' => 'automatizare',
        '/servicii/optimizare-conversii/' => 'conversii',
        '/servicii/analiza-digitala/' => 'analiza',
        '/portofoliu/uncle-shu/' => 'restaurant',
        '/portofoliu/auto-la-domiciliu/' => 'website-local',
        '/portofoliu/alin-bughius/' => 'programari',
        '/portofoliu/maison-bebe/' => 'magazin-online',
        '/portofoliu/spalatoria-ozana/' => 'website',
        '/portofoliu/gshop-app-crm-service/' => 'crm',
        '/portofoliu/gshop-reparatii-trotinete-bucuresti/' => 'website-local',
        '/portofoliu/g-trots-platforma-service-magazin-automatizari/' => 'magazin-online',
    ];
    $key = $targets[$path] ?? null;
    if (!$key || !preg_match('~<main\b[^>]*>~i', $html, $m, PREG_OFFSET_CAPTURE)) return $html;
    $start = $m[0][1];
    $end = strpos($html, '</main>', $start);
    if ($end === false) return $html;
    $main = substr($html, $start, $end - $start);

    if (str_starts_with($path, '/portofoliu/')) {
        $main = str_replace('href="/contact/">Vreau un proiect similar', 'href="'.cabit_quote_url($key).'">Vreau un proiect similar', $main);
    } else {
        $main = str_replace('href="/contact/#formular">Cere o ofertă pentru restaurant', 'href="'.cabit_quote_url('restaurant').'">Cere o ofertă pentru restaurant', $main);
        $main = str_replace(['href="/contact/#formular"', 'href="/contact/?serviciu='.$key.'"'], 'href="'.cabit_quote_url($key).'"', $main);
    }
    $html = cabit_decision_guides(substr_replace($html, $main, $start, $end - $start), $path);
    return cabit_decision_page($html, $path, $key);
}
