<?php
declare(strict_types=1);

function cabit_family_icon(string $name): string
{
    $paths = [
        'catalog' => 'M4 4h6v6H4z M14 4h6v6h-6z M4 14h6v6H4z M14 14h6v6h-6z',
        'price' => 'M3 5a2 2 0 0 1 2-2h6l10 10-8 8L3 11z M7.5 7.5h.01',
        'projects' => 'M4 5h16v14H4z M4 9h16 M4 16l5-4 4 4 3-2 4 3',
        'process' => 'M5 6h2m4 0h8M5 12h2m4 0h8M5 18h2m4 0h8',
        'example' => 'M6 3h8l4 4v14H6z M14 3v5h4 M9 12h6m-6 4h6',
        'questions' => 'M20 15a4 4 0 0 1-4 4H9l-5 3V7a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4z M10 9a2 2 0 1 1 3 2c-1 .6-1 1-1 2m0 3h.01',
        'contact' => 'M4 6h16v12H4z M4 7l8 6 8-6',
        'search' => 'M16 10a6 6 0 1 1-12 0 6 6 0 0 1 12 0z M14.5 14.5 21 21',
        'check' => 'M5 4h14v16H5z M8 12l2.5 3L16 9',
        'layers' => 'M12 3 3 8l9 5 9-5-9-5z M3 12l9 5 9-5 M3 16l9 5 9-5',
        'report' => 'M4 4v16h16M8 15l4-4 3 2 5-6 M16 7h4v4',
    ];
    return '<svg class="cab-family-icon" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true">'
        .'<path d="'.$paths[$name].'"/></svg>';
}

function cabit_family_process_steps(string $section): string
{
    $stepIcons = ['search', 'check', 'layers', 'report'];
    // Keep timeline nodes and their content for the existing animations and screen readers.
    return preg_replace_callback('~<ol\b[^>]*>.*?</ol>~s', static function (array $list) use ($stepIcons): string {
        $step = 0;
        return preg_replace_callback('~<li\b[^>]*>~', static function (array $item) use ($stepIcons, &$step): string {
            $index = $step++;
            return $item[0].'<span class="cab-family-step" aria-hidden="true">'
                .cabit_family_icon($stepIcons[$index % count($stepIcons)])
                .'<span>'.sprintf('%02d', $step).'</span></span>';
        }, $list[0]) ?? $list[0];
    }, $section, 1) ?? $section;
}

function cabit_family_panel(string $section, string $kind): string
{
    $section = preg_replace('~^<section\b~', '<section data-service-panel="'.$kind.'"', $section, 1) ?? $section;
    if ($kind === 'questions') {
        $section = preg_replace_callback(
            '~(<summary\b[^>]*>)(.*?)(</summary>)~s',
            static fn(array $question): string => $question[1]
                .'<span class="cab-family-question">'.$question[2].'</span>'
                .'<span class="cab-family-toggle" aria-hidden="true">'
                .'<svg viewBox="0 0 24 24" width="18" height="18"><path d="M5 12h14M12 5v14"/></svg></span>'
                .$question[3],
            $section
        ) ?? $section;
    }
    return preg_replace_callback(
        '~(<h2\b[^>]*>)(.*?)(</h2>)~s',
        static fn(array $heading): string => $heading[1]
            .'<span class="cab-family-heading-icon">'.cabit_family_icon($kind).'</span>'
            .'<span>'.$heading[2].'</span>'.$heading[3],
        $section,
        1
    ) ?? $section;
}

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
        'catalog' => ['catalog', 'Servicii'],
        $price => ['price', 'Prețuri'],
        'proiecte' => ['projects', 'Proiecte'],
        'proces' => ['process', 'Etape'],
        'exemplu-practic' => ['example', 'Exemplu practic'],
        'intrebari' => ['questions', 'Întrebări'],
        'contact-serviciu' => ['contact', 'Contact'],
    ];
    $links = '';
    foreach ($labels as $id => [$icon, $label]) {
        if (str_contains($main, 'id="'.$id.'"')) {
            $links .= '<a href="#'.$id.'">'.cabit_family_icon($icon).'<span>'.$label.'</span></a>';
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
        '~<section\b(?=[^>]*(?:\bclass="[^"]*\b(?:seo-process|out-method|cro-method|seo-faq|out-faq|cabit-service-faq-section|buyer-faq)\b|\bid="(?:proces|intrebari)"))[^>]*>~',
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
        '~<section data-service-process\b[^>]*>.*?</section>~s',
        static fn(array $match): string => cabit_family_process_steps($match[0]),
        $main,
        1
    ) ?? $main;

    if (!$catalog && !str_contains($main, 'id="proiecte"')) {
        $main = preg_replace(
            '~<section\b(?![^>]*\bid=)(?=[^>]*\bclass="[^"]*\bseo-proof\b|[^>]*>(?:(?!</?section\b).)*?\bclass="(?:studio-cases|local-cases)\b)~s',
            '<section id="proiecte"',
            $main,
            1
        ) ?? $main;
    }

    $main = preg_replace_callback(
        '~<section\b(?=[^>]*\bid="(oferta|tarife|proiecte|intrebari|catalog)")[^>]*>.*?</section>~s',
        static function (array $panel): string {
            $icons = ['oferta' => 'price', 'tarife' => 'price', 'proiecte' => 'projects',
                'intrebari' => 'questions', 'catalog' => 'catalog'];
            return cabit_family_panel($panel[0], $icons[$panel[1]]);
        },
        $main
    ) ?? $main;

    $main = preg_replace_callback(
        '~<section\b(?=[^>]*\bclass="[^"]*\b(?:seo-final|studio-final|cro-final)\b)[^>]*>.*?</section>~s',
        static fn(array $match): string => cabit_family_contact($match[0], $path),
        $main,
        1
    ) ?? $main;

    $main = cabit_family_section_nav($main);
    $html = substr_replace($html, $main, $offset, $length);
    return str_ireplace('</head>', '<link rel="stylesheet" href="/assets/css/service-family.css?v=20261231-3"></head>', $html);
}
