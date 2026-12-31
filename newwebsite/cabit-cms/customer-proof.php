<?php
declare(strict_types=1);

function cabit_public_reviews_link(): string
{
    $maps = 'https://www.google.com/maps/place/Cab-IT+Expert/@44.3882165,26.0706514,17z/data=!4m8!3m7!1s0x40b1ff027fd10717:0xa5ac02a077edfafb!8m2!3d44.3882165!4d26.0706514!9m1!1b1!16s%2Fg%2F11zc_qszwt';
    return '<a class="cab-proof-maps" href="'.$maps.'">'
        .'<img src="/assets/img/partners/google-g-official.png" width="21" height="21" alt="" loading="lazy" decoding="async">'
        .'<span>Recenzii pe Google Maps<small>Intrarea Humulești 6A, București</small></span><span aria-hidden="true">↗</span></a>';
}

function cabit_featured_case_links(): string
{
    $cases = [
        ['arra-events-by-monica-trif', 'ARRA Events', 'Galerie foto-video și cereri de ofertă pentru evenimente.'],
        ['alin-bughius', 'AlinBughius.ro', 'Programări online conectate la calendar și CRM.'],
        ['g-trots-platforma-service-magazin-automatizari', 'G-Trots', 'Magazin, stocuri și fișe de service în aceeași platformă.'],
    ];
    $links = '<ul class="cab-proof-projects" aria-label="Proiecte recomandate">';
    foreach ($cases as [$slug, $name, $outcome]) {
        $links .= '<li><a href="/portofoliu/'.$slug.'/"><strong>'.$name.'</strong><span>'.$outcome.'</span><span aria-hidden="true">↗</span></a></li>';
    }
    return $links.'</ul>';
}

function cabit_customer_proof(string $html, string $path): string
{
    if ($path === '/') {
        $html = preg_replace_callback(
            '~(<div class="section-heading split-heading reveal"><div><h2 id="portfolio-title">.*?</a></div>)~s',
            static fn(array $match): string => $match[1].cabit_featured_case_links(),
            $html,
            1
        ) ?? $html;
        $html = preg_replace_callback(
            '~<section class="content-section section-shell testimonial-section".*?</section>~s',
            static function (array $match): string {
                $section = str_replace('aria-labelledby="testimonial-title"', 'id="recenzii-clienti" aria-labelledby="testimonial-title"', $match[0]);
                $section = str_replace('<p>Recenzii despre proiectele de website, SEO și promovare online.</p>',
                    cabit_public_reviews_link(), $section);
                // The testimonial text and author are already published on the site.
                // Link directly to Google for the reviews available on that profile.
                return preg_replace('~<i class="testimonial-google"[^>]*>.*?</i>~s', '', $section) ?? $section;
            },
            $html,
            1
        ) ?? $html;
    } elseif ($path === '/portofoliu/') {
        $section = '<section class="cab-portfolio-proof" aria-labelledby="cab-proof-title">'
            .'<header><h2 id="cab-proof-title">Trei proiecte pe care le poți explora</h2>'
            .cabit_public_reviews_link().'</header>'
            .cabit_featured_case_links()
            .'<a class="cab-proof-site-reviews" href="/#recenzii-clienti">Citește și testimonialele clienților <span aria-hidden="true">→</span></a>'
            .'</section>';
        $html = str_replace('<section id="projects" class="project-index"', $section.'<section id="projects" class="project-index"', $html);
    } else {
        return $html;
    }

    return str_replace('</head>', '<link rel="stylesheet" href="/assets/css/customer-proof.css?v=20261231"></head>', $html);
}
