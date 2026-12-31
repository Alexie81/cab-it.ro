<?php
declare(strict_types=1);
require_once __DIR__.'/display-modes.php';
require_once __DIR__.'/offers-public.php';
require_once __DIR__.'/public-images.php';

/** Same public projection as display-mode.php. The browser refreshes at the next transition. */
function cabit_public_mode(): array
{
    static $mode;
    if (isset($mode)) return $mode;
    if (!is_file(CABIT_DATABASE_PATH)) return [];
    try {
        $db = new PDO('sqlite:'.CABIT_DATABASE_PATH,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $db->exec('PRAGMA query_only=ON');
        if ($db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='site_display_modes'")->fetchColumn()) {
            return $mode = cms_modes_current(cms_modes_read($db));
        }
    } catch (Throwable $e) {
        error_log('Seasonal display will be loaded by the browser');
    }
    return [];
}

function cabit_public_banner(array $offers, string $path, string $mode): string
{
    foreach ($offers as $offer) {
        if (empty($offer['banner_enabled']) || !array_intersect(['*',$path],$offer['banner_pages'] ?? [])) continue;
        $theme = ($offer['theme'] ?? null) ?: $mode;
        $label = ['christmas'=>'Ediția de Crăciun','new-year'=>'Anul Nou','national-day'=>'Ziua Națională'][$theme] ?? 'CAB-IT Expert';
        $escape = static fn($s)=>htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        $rate = '−'.$escape($offer['percent']).'%';
        return '<section data-offer-space class="cabit-offer co-banner" data-offer-theme="'.$escape($theme).'" aria-label="Ofertă CAB-IT Expert">'
            .'<div class="co-symbol" aria-hidden="true">'.($theme==='new-year'?'✦':$rate).'</div><div class="co-banner-copy"><div class="co-banner-meta"><span class="co-eyebrow">'.$label
            .'</span><span class="co-rate">'.$rate.'</span></div><p>'.$escape($offer['banner_text']).'</p></div>'
            .'<a href="/preturi/" class="co-button">'.$escape($offer['banner_button']).'</a></section>';
    }
    return '';
}

/** Reserve the real header, current promotion and seasonal badge before the browser lays out the hero. */
function cabit_public_shell(string $html, string $path, array $state): string
{
    if (!str_contains($html,'cabit-next.min.js') || str_contains($html,'data-server-nav')) return $html;
    $head = '';
    // The reading stylesheet applies DM Sans to headings and copy, including Romanian diacritics.
    $hints = '<link rel="preload" href="/assets/css/cabit-reading-shell.css?v=1" as="style">'
        .'<link rel="preload" href="/assets/fonts/cabit/dm-sans-latin.woff2" as="font" type="font/woff2" crossorigin>'
        .'<link rel="preload" href="/assets/fonts/cabit/dm-sans-latin-ext.woff2" as="font" type="font/woff2" crossorigin>';
    if ($path === '/preturi/' || $path === '/servicii/' ||
        (isset(cabit_buyer_services()[basename($path)]) && $path === '/servicii/'.basename($path).'/')) {
        // Use the audited bundle only on known templates and the exact upstream revision.
        $html = str_replace('assets/css/site.min.css?v=20260819-4"', 'assets/css/service-base.css?v=20261231-1"', $html);
    }
    if (!str_contains($html,'data-cabit-editorial-contact-style')) {
        $head .= '<link rel="stylesheet" data-cabit-editorial-contact-style href="/assets/css/cabit-editorial-contact.css?v=20261203-header-offset">';
    } else {
        $html = preg_replace('~assets/css/cabit-editorial-contact\.css(?:\?[^"\']*)?~','assets/css/cabit-editorial-contact.css?v=20261203-header-offset',$html);
    }
    $mode = cabit_public_mode();
    $theme = $mode['mode'] ?? 'standard';
    if ($mode) {
        $head .= '<script type="application/json" id="cabit-public-mode">'.json_encode($mode, JSON_HEX_TAG|JSON_THROW_ON_ERROR).'</script>';
        if ($theme === 'christmas') {
            $hints .= '<link rel="preload" as="image" href="/assets/img/seasonal/candy-cane.svg" fetchpriority="high">';
            // These are the same animated elements the theme hydrates. They may become the first large paint.
            $ambient = '<div class="national-ambient christmas-ambient" aria-hidden="true" data-server-winter="ambient">'
                .'<span class="christmas-glow christmas-glow--green"></span><span class="christmas-glow christmas-glow--gold"></span>'
                .'<span class="christmas-cane christmas-cane--left"></span><span class="christmas-cane christmas-cane--right"></span></div>';
            $html = preg_replace('~(<body\b[^>]*>)~i','$1'.$ambient,$html,1);
            if ($path === '/') {
                $art = '<div class="christmas-hero-art" aria-hidden="true" data-server-winter="hero">'
                    .'<span class="christmas-hero-orbit"></span><span class="christmas-hero-cane"></span>'
                    .'<span class="christmas-bauble christmas-bauble--red"></span><span class="christmas-bauble christmas-bauble--gold"></span>'
                    .'<span class="christmas-hero-snowbank"></span><span class="christmas-star" aria-hidden="true">✦</span></div>';
                $html = preg_replace('~(<section class="hero section-shell"[^>]*>)~','$1'.$art,$html,1);
            }
        }
        if (isset(CMS_DISPLAY_MODES[$theme])) {
            $html = preg_replace('~<html\b~i','<html data-display-mode="'.$theme.'"',$html,1);
            foreach (array_unique(['national-day',$theme]) as $sheet) {
                $head .= '<link rel="stylesheet" href="/assets/css/'.$sheet.'.css?v=20261231-4">';
            }
            $html = preg_replace('~<h1\b~i','<span aria-hidden="true" data-edition-space></span><h1',$html,1);
        }
    }
    if (!$state) {
        try {
            $offers = cabit_offer_public_rows();
            if ($offers) {
                $state = cabit_offer_payload($path,$offers);
                $head .= '<script type="application/json" id="cabit-offers-state">'.json_encode($state,JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).'</script>';
            }
        } catch (Throwable $e) { error_log('Campaign will be loaded by the browser'); }
    }
    if (!str_contains($html,'/offers.css')) $head .= '<link rel="stylesheet" href="/assets/css/offers.css?v='.CABIT_OFFERS_ASSET_VERSION.'">';
    $banner = cabit_public_banner($state['offers'] ?? [],$path,$theme);
    $header = trim(file_get_contents(__DIR__.'/public-header.html'));
    if ($path === '/') {
        // Preserve the homepage's controls and seasonal logo.
        $html = preg_replace_callback('~<header class="next-header".*?</header>~is',static function ($m) use ($header,$banner) {
            preg_match('~<nav class="next-nav".*?</nav>~is',$header,$nav);
            preg_match('~<div class="next-mobile-menu".*?</div>~is',$header,$mobile);
            $h = preg_replace('~<nav class="next-nav".*?</nav>~is',$nav[0],$m[0],1);
            $h = preg_replace('~<div class="next-mobile-menu".*?</div>~is',$mobile[0],$h,1);
            return str_replace('<header ','<header data-server-nav ',$h).$banner;
        },$html,1);
        $html = preg_replace('~(<a href="/servicii/integrari-digitale/">[^<]*</a>)(?=[^<]*</div>)~u','$1<a href="https://ai.cab-it.ro/">CAB AI · Chatboți pentru firme</a>',$html,1);
    } else {
        $html = preg_replace_callback('~<body\b[^>]*>~i',static function ($m) use ($header,$banner) {
            $body = $m[0];
            if (!str_contains($body,'cabit-next-shell')) $body = str_replace('class="','class="cabit-next-shell ',$body);
            return $body.$header.$banner;
        },$html,1);
        if (!str_contains($html,'class="next-footer"')) {
            $footer = trim(file_get_contents(__DIR__.'/public-footer.html'));
            $html = str_ireplace('</body>',$footer.'</body>',$html);
        }
    }
    $html = preg_replace('~assets/js/cabit-next\.min\.js(?:\?[^"\']*)?~','assets/js/cabit-next.min.js?v=20261231-4',$html);
    $html = preg_replace('~assets/js/(site-enhancements|cabit-home-showcase)\.js(?:\?[^"\']*)?~','assets/js/$1.js?v=20261231-4',$html);
    // Head discovery lets the browser fetch these in parallel with the shared navigation.
    $head .= '<link rel="stylesheet" href="/assets/css/buyer.css?v=20261231-7">'
        .'<script defer data-display-mode-runtime src="/assets/js/display-mode.js?v=20261231-4"></script>'
        .'<script defer data-offers-runtime src="/assets/js/offers.js?v='.CABIT_OFFERS_ASSET_VERSION.'"></script>';
    $html = preg_replace('~(<meta\b[^>]*charset=[^>]+>)~i','$1'.$hints,$html,1);
    $html = str_replace('<img src="img/logo_home.png"','<img loading="lazy" decoding="async" src="img/logo_home.png"',$html);
    if ($path === '/servicii/creare-site-web/' || $path === '/servicii/creare-magazin-online/') {
        if (str_contains($html, 'assets/js/price-currency.js')) {
            $html = preg_replace_callback('~<a class="studio-estimate"[^>]*>.*?</a>~s', static function ($match) {
                return $match[0].(str_contains($match[0], '<cabit-money') ? '<div aria-hidden="true" data-currency-space></div>' : '');
            }, $html, 1);
        }
        $html = preg_replace('~<img src="(?:\.\./|/)*assets/img/case-studies/maison-bebe.png"~','<img src="/assets/img/cards/maison-bebe-800.webp"',$html);
    }
    if ($path === '/') {
        $html = preg_replace('~<img src="(assets/img/cab-ai/(asistent|magazin|programari|demo-headphones)\.webp)" width="(\d+)"~',
            '<img src="$1" width="$3" srcset="/assets/img/cards/$2-360.webp 360w, /$1 $3w" sizes="(max-width: 700px) 140px, 220px"',$html);
    }
    if ($path === '/blog/' || $path === '/stiri/') {
        $html = cabit_listing_images($html, $path === '/stiri/', dirname(__DIR__));
    }
    return str_ireplace('</head>',$head.'</head>',$html);
}
