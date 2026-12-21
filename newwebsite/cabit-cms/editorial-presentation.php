<?php
declare(strict_types=1);

/** Original gallery assets remain available for inline figures. Only the hero uses a wide version. */
function cabit_wide_cover(string $path): ?array
{
    if (!str_contains($path, '/editorial-december-2026/')) return null;
    $source = ltrim($path, '/');
    if (!str_starts_with($source, 'assets/img/blog/editorial-december-2026/')) return null;
    $file = basename($source);
    $alt = [
        'documente-oferta.webp'=>'Laptop, documente și schițe pentru pregătirea unei oferte',
        'formulare-digitale.webp'=>'Completarea unui formular pe telefon și verificarea datelor pe laptop',
        'telefon-cautare.webp'=>'Căutare pe telefon și analiza traficului pe laptop',
        'programari-calendar.webp'=>'Calendar de programări și documente de lucru pe birou',
        'program-calendar.webp'=>'Calendar și mesaje pe telefon pentru confirmarea unei programări',
        'atelier-reparatii.webp'=>'Tehnician și banc de lucru cu instrumente pentru reparații electronice',
        'mostre-finisaje.webp'=>'Mostre de material și schițe pentru alegerea finisajelor',
        'rezervare-restaurant.webp'=>'Mese pregătite pentru oaspeții unui restaurant',
        'cabit-meniu-mobil.webp'=>'Meniul, cardurile și pagina de contact CAB-IT pe mobil',
    ];
    if (!isset($alt[$file]) || $source !== 'assets/img/blog/editorial-december-2026/'.$file) return null;
    $target = '/assets/img/editorial-seo/'.$file;
    return is_file(dirname(__DIR__).$target) ? [$target,$alt[$file]] : null;
}

function cabit_wide_search_entry(array $entry): array
{
    if (empty($entry['image']) && !empty($entry['slug'])) {
        require_once __DIR__.'/article-covers.php';
        $fallback = cabit_editorial_cover(dirname(__DIR__), $entry['slug'], $entry['title'] ?? '');
        if ($fallback) {
            $entry['image'] = $fallback['image'];
            $entry['image_alt'] = $fallback['alt'];
            $dimensions = @getimagesize(dirname(__DIR__).$entry['image']);
            if ($dimensions) [$entry['image_width'],$entry['image_height']] = $dimensions;
        }
    }
    $cover = cabit_wide_cover((string)($entry['image'] ?? ''));
    if ($cover) {
        [$entry['image'],$entry['image_alt']] = $cover;
        $entry['image_width'] = 1312;
        $entry['image_height'] = 738;
    }
    return $entry;
}

function cabit_wide_sitemap(string $xml): string
{
    return preg_replace_callback('~<image:loc>https://cab-it\.ro(/assets/img/blog/editorial-december-2026/[^/<]+)</image:loc>~', static function ($m) {
        $cover = cabit_wide_cover($m[1]);
        return $cover ? '<image:loc>https://cab-it.ro'.$cover[0].'</image:loc>' : $m[0];
    }, $xml) ?? $xml;
}

function cabit_wide_article(string $html): string
{
    $boundary = strpos($html, '</head>');
    if ($boundary === false || !str_contains($html,'/editorial-december-2026/')) return $html;
    $head = substr($html,0,$boundary);
    if (!preg_match('~<meta property="og:image" content="https://cab-it\.ro(/assets/img/blog/editorial-december-2026/[^"]+)"~', $head, $m)) return $html;
    $cover = cabit_wide_cover($m[1]);
    if (!$cover) return $html;
    [$path,$alt] = $cover;
    $safeAlt = htmlspecialchars($alt, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8');
    $head = str_replace($m[1], $path, $head);
    $head = preg_replace_callback('~(<meta (?:property|name)="(?:og|twitter):image:(width|height|alt)" content=")[^"]*"~',
        static fn($v) => $v[1].(['width'=>1312,'height'=>738,'alt'=>$safeAlt][$v[2]]).'"', $head);
    $head = preg_replace_callback('~\{[^{}]*"contentUrl":"https://cab-it\.ro'.preg_quote($path,'~').'"[^{}]*\}~u', static function ($v) use ($alt) {
        $obj = json_decode($v[0], true);
        if (($obj['@type']??'') !== 'ImageObject') return $v[0];
        return json_encode(array_replace($obj,['width'=>1312,'height'=>738,'caption'=>$alt]),
            JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_THROW_ON_ERROR);
    }, $head);
    $body = substr($html,$boundary);
    $limit = strpos($body,'</header>');
    if ($limit !== false) {
        $hero = preg_replace_callback('~<img\b[^>]*\bsrc="[^"]*'.preg_quote($m[1],'~').'"[^>]*>~', static function ($v) use ($path,$safeAlt) {
            return preg_replace_callback('~\b(src|width|height|alt)="[^"]*"~',
                static fn($a) => $a[1].'="'.(['src'=>$path,'width'=>1312,'height'=>738,'alt'=>$safeAlt][$a[1]]).'"', $v[0]);
        }, substr($body,0,$limit), 1);
        $body = $hero.substr($body,$limit);
    }
    return $head.$body;
}

function cabit_inline_rate(array $price): string
{
    $text = trim(cms_price_text($price).' '.cms_price_tax($price));
    if (empty($price['_offer'])) return $text;
    $offer = $price['_offer'];
    $details = ['tarif promoțional orientativ'];
    if (!empty($price['period'])) {
        $n = (int)$offer['periods'];
        $details[] = $n === 1 ? 'pentru prima perioadă de facturare' : "pentru primele $n perioade de facturare";
    }
    if ($offer['cap_ron'] !== null) $details[] = 'reducere totală de cel mult '.cms_price_number($offer['cap_ron']).' lei pe proiect';
    $details[] = empty($offer['ends_at']) ? 'valabil până la dezactivarea ofertei' : 'valabil până la '.$offer['ends_at'].' (ora României)';
    return $text.' ('.implode(', ', $details).')';
}

/** Resolve only deliberately marked inline prices. Leave a readable fallback in the CMS and feeds. */
function cabit_article_rates(string $html): string
{
    if (!str_contains($html, 'data-cabit-rate="')) return $html;
    require_once __DIR__.'/offers-public.php';
    return preg_replace_callback('~<span data-cabit-rate="(ads|website|seo_monthly|shop)">[^<]*</span>~u', static function ($m) {
        try {
            $catalog = cabit_offer_effective_prices()['prices'];
            $value = cabit_inline_rate($catalog[$m[1]]);
            return '<span>'.htmlspecialchars(trim($value),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</span>';
        } catch (Throwable $e) {
            error_log('Editorial price unavailable for '.$m[1]);
            return $m[0];
        }
    }, $html) ?? $html;
}

/** At most one relevant cross-link in the existing aside, never in the authored copy. */
function cabit_related_reading(string $html): string
{
    $aside = '<aside class="cabit-sticky-aside">';
    if (!str_contains($html, $aside) || !preg_match('~<h1[^>]*>(.*?)</h1>~is', $html, $title)) return $html;
    $topic = html_entity_decode(strip_tags($title[1]), ENT_QUOTES|ENT_HTML5, 'UTF-8');
    $guides = [
        ['~pl[aă][tț](?:i|ă|a).*card|card.*(?:plat|magazin)~iu', 'plata-card-apare-neconfirmata-magazin-online','Ce verifici când plata cu cardul rămâne neconfirmată'],
        ['~Google Ads|campanii PPC~iu', 'administrare-google-ads-pret-ce-include','Costul administrării Google Ads'],
        ['~Google Maps|SEO local|Google Business Profile~iu', 'seo-local-bucuresti-pret-strategie','Cum măsori rezultatele SEO locale'],
        ['~migrare.*(?:site|SEO)|redesign|refacere.*site~iu', 'refacere-site-redesign-pret-seo-migrare','Cum planifici o migrare fără să pierzi adresele utile'],
        ['~abonament SEO|buget.*SEO|cost.*SEO|servicii SEO~iu', 'cat-costa-seo-in-romania-in-2026','Cum compari două abonamente SEO'],
        ['~pre[țt]uri.*(?:site|design)|(?:site|design).*pre[țt]uri~iu', 'website-pentru-servicii-cu-preturi-afisate-website-servicii-preturi-afisate','Costuri de web design și afișarea tarifelor'],
        ['~(?:creare|realizare|lansare).{0,16}(?:website|site web)~iu', 'realizare-site-web-profesional-realizare-site-web-profesional','Patru verificări înainte de lansarea site-ului'],
    ];
    foreach ($guides as [$pattern,$slug,$label]) {
        $url = '/blog/'.$slug.'/';
        if (!preg_match($pattern, $topic) || str_contains($html, $url)) continue;
        $link = '<div class="cabit-note"><strong>Ghid practic</strong><p><a href="'.$url.'">'.$label.'</a></p></div>';
        return str_replace($aside, $aside.$link, $html);
    }
    return $html;
}
