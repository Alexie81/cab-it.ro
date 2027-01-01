<?php
declare(strict_types=1);

/** Reuse the same contact block across the commercial service templates. */
function cabit_family_contact(string $section, string $path): string
{
    $quote = '/contact/#formular';
    if ($path === '/servicii/creare-magazin-online/') {
        $quote = '/contact/?serviciu=magazin-online#formular';
    } elseif (preg_match('~href="(/contact/[^"]*)"~', $section, $match)) {
        $quote = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    $phone = '<svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18">'
        .'<path d="M7.5 3.6 10 8l-2.2 2a14 14 0 0 0 6.3 6.3l2-2.2 4.4 2.5v2.3a1.8 1.8 0 0 1-2 1.8A18 18 0 0 1 3.2 5.5a1.8 1.8 0 0 1 1.8-2Z"/></svg>';
    $mail = '<svg aria-hidden="true" viewBox="0 0 24 24" width="18" height="18">'
        .'<rect x="2.5" y="5" width="19" height="14" rx="3"/><path d="m4 7 8 6 8-6"/></svg>';
    $actions = '<div class="cab-service-contact" role="group" aria-label="Contact pentru ofertă">'
        .'<a class="cab-service-contact__quote" data-placement="final" href="'.htmlspecialchars($quote).'">Cere o ofertă <span aria-hidden="true">→</span></a>'
        .'<a class="cab-service-contact__channel" href="tel:+40771532949" data-placement="final">'.$phone.'<span>0771 532 949</span></a>'
        .'<a class="cab-service-contact__channel" href="mailto:office@cab-it.ro" data-placement="final">'.$mail.'<span>E-mail</span></a>'
        .'</div>';

    if ($path === '/servicii/') {
        $actions .= '<a class="cab-service-contact__audit" href="/#audit">Cere și un audit gratuit <span aria-hidden="true">→</span></a>';
    }

    $section = preg_replace_callback(
        '~<div class="(?:studio-contact-actions|out-actions|cro-actions)"[^>]*>.*?</div>|<a class="seo-button"[^>]*>.*?</a>~s',
        static fn(): string => $actions,
        $section,
        1,
        $replaced
    ) ?? $section;
    if (!$replaced) {
        return $section;
    }

    $section = preg_replace('~^<section\b~', '<section data-service-final', $section, 1) ?? $section;
    if (!preg_match('~^<section\b[^>]*\bid=~', $section)) {
        $section = preg_replace('~^<section\b~', '<section id="contact-serviciu"', $section, 1) ?? $section;
    }
    return $section;
}

function cabit_family_section_nav(string $main): string
{
    $price = str_contains($main, 'id="oferta"') ? 'oferta' : 'tarife';
    $labels = [
        $price => 'Prețuri',
        'proiecte' => 'Proiecte',
        'proces' => 'Etape',
        'exemplu-practic' => 'Exemplu practic',
        'intrebari' => 'Întrebări',
        'contact-serviciu' => 'Contact',
    ];
    $links = '';
    foreach ($labels as $id => $label) {
        if (str_contains($main, 'id="'.$id.'"')) {
            $links .= '<a href="#'.$id.'">'.$label.'</a>';
        }
    }

    $nav = '<nav class="cab-service-nav" aria-label="Repere în pagină">'.$links.'</nav>';
    // The existing sections are still present. Consolidate their shortcuts next to the hero.
    $main = preg_replace('~<nav class="(?:cab-example-jump|web-offer-links)"[^>]*>.*?</nav>~s', '', $main) ?? $main;
    if (preg_match('~<section data-service-hero\b[^>]*>.*?</section>~s', $main, $hero, PREG_OFFSET_CAPTURE)) {
        return substr_replace($main, $nav, $hero[0][1] + strlen($hero[0][0]), 0);
    }
    return $main;
}

function cabit_service_family(string $html, string $path): string
{
    $catalog = $path === '/servicii/';
    if ((!$catalog && !preg_match('~^/servicii/(?:creare-magazin-online|seo|seo-local|reclame-platite|social-media|integrari-digitale|optimizare-conversii|analiza-digitala)/$~D', $path))
        || str_contains($html, 'data-service-family')) {
        return $html;
    }
    if (!preg_match('~<main\b[^>]*>.*?</main>~is', $html, $found, PREG_OFFSET_CAPTURE)) {
        return $html;
    }
    [$main, $offset] = $found[0];
    $length = strlen($main);
    $main = preg_replace('~^<main\b~', '<main data-service-family', $main, 1) ?? $main;
    $main = preg_replace('~<section\b(?=[^>]*\bclass="[^"]*\b(?:seo-hero|out-hero|cro-hero|web-call-hero)\b)~',
        '<section data-service-hero', $main, 1) ?? $main;

    $main = preg_replace_callback(
        '~<section\b(?=[^>]*(?:\bclass="[^"]*\b(?:seo-process|out-method|cro-method|seo-faq|out-faq|cabit-service-faq-section)\b|\bid="(?:proces|intrebari)"))[^>]*>~',
        static function (array $match): string {
            $opening = $match[0];
            $process = preg_match('~\b(?:seo-process|out-method|cro-method|id="proces)\b~', $opening) === 1;
            $mark = $process ? 'data-service-process' : 'data-service-faq';
            $id = $process ? 'proces' : 'intrebari';
            if (!preg_match('~\bid=~', $opening)) {
                $mark .= ' id="'.$id.'"';
            }
            return substr_replace($opening, ' '.$mark, strlen('<section'), 0);
        },
        $main
    ) ?? $main;

    $main = preg_replace_callback(
        '~<section\b(?=[^>]*\bclass="[^"]*\b(?:seo-final|studio-final|cro-final)\b)[^>]*>.*?</section>~s',
        static fn(array $match): string => cabit_family_contact($match[0], $path),
        $main,
        1
    ) ?? $main;

    if (!$catalog) {
        $main = cabit_family_section_nav($main);
    }
    $html = substr_replace($html, $main, $offset, $length);
    return str_ireplace('</head>', '<link rel="stylesheet" href="/assets/css/service-family.css?v=20261231"></head>', $html);
}
