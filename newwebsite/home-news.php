<?php
declare(strict_types=1);

// The homepage keeps a static copy of the news for fallback and offline use.
function cabit_home_news_rows(string $root, int $now): string
{
    $feed = simplexml_load_file($root . '/feed.xml', SimpleXMLElement::class, LIBXML_NONET);
    if (!$feed) {
        throw new RuntimeException('Invalid blog feed');
    }
    $entries = [];
    foreach ($feed->channel->item as $item) {
        $url = (string) $item->link;
        if (!preg_match('~^https://cab-it\.ro(/blog/([a-z0-9-]+)/)$~D', $url, $parts)) {
            continue;
        }
        $stamp = strtotime((string) $item->pubDate);
        if ($stamp === false || $stamp > $now) {
            continue;
        }
        $entries[$parts[2]] = ['title' => (string) $item->title, 'excerpt' => (string) $item->description,
            'url' => $parts[1], 'published' => $stamp, 'image' => ''];
    }
    $publisher = $root . '/cabit-cms/editorial-publication.php';
    if (is_file($publisher)) {
        require_once $publisher;
        foreach (cabit_editorial_posts($now) as $slug => $post) {
            if (preg_match('~^[a-z0-9-]+$~D', $slug)) {
                $entries[$slug] = ['title' => $post['search']['title'], 'excerpt' => $post['search']['excerpt'],
                    'url' => '/blog/' . $slug . '/', 'published' => (int) $post['publish_at'], 'image' => $post['search']['image']];
            }
        }
    }
    uasort($entries, static fn(array $a, array $b): int => $b['published'] <=> $a['published']);
    $escape = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $zone = new DateTimeZone('Europe/Bucharest');
    $cards = [];
    foreach (array_slice($entries, 0, 8, true) as $slug => $entry) {
        $image = $entry['image'];
        if ($image === '' && is_file($root . $entry['url'] . 'index.html')) {
            $head = file_get_contents($root . $entry['url'] . 'index.html', false, null, 0, 16000);
            if ($head && preg_match('~<meta\s+property="og:image"\s+content="([^"]+)"~i', $head, $match)) {
                $image = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }
        $image = preg_replace('~^https://cab-it\.ro/~', '/', $image);
        if ($image === '') {
            $covers = [
                'automatizare-comenzi-email-erp' => 'pregatire-comanda',
                'automatizare-preluare-facturi-furnizori' => 'documente-oferta',
                'automatizare-verificare-factura-comanda-receptie' => 'analiza-raport',
                'automatizare-deconturi-cheltuieli-aprobare' => 'analiza-costuri',
                'automatizare-clasificare-documente-dosare' => 'formulare-digitale',
                'automatizare-colectare-documente-contabilitate' => 'deviz-partial',
                'automatizare-comparare-oferte-furnizori' => 'lista-pret-b2b',
                'automatizare-cereri-interne-achizitie' => 'formular-telefon',
            ];
            if (isset($covers[$slug])) {
                $image = '/assets/img/blog/editorial-december-2026/' . $covers[$slug] . '.webp';
            }
        }
        $thumb = preg_match('~^/(?:assets|uploads|img)/~', $image)
            ? '<img src="' . $escape($image) . '" alt="" width="224" height="148" loading="lazy" decoding="async">' : '';
        $date = (new DateTimeImmutable('@' . $entry['published']))->setTimezone($zone);
        $cards[] = '<article class="news-row"><a href="' . $escape($entry['url']) . '"><div><time datetime="' . $date->format(DATE_ATOM) . '">' . $date->format('d.m.Y') . '</time>'
            . '<h3>' . $escape($entry['title']) . '</h3><p>' . $escape($entry['excerpt']) . '</p><span class="news-read">Citește articolul <i aria-hidden="true"></i></span></div>'
            . $thumb . '</a></article>';
    }
    if (!$cards) {
        throw new RuntimeException('Empty news feed');
    }
    $pages = [];
    foreach (array_chunk($cards, 2) as $pair) {
        $pages[] = '<div class="news-pair">' . implode("\n", $pair) . '</div>';
    }
    return implode("\n", $pages);
}

if (PHP_SAPI !== 'cli') {
    if (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) === '/home-news.php') {
        header('Location: /', true, 301);
        exit;
    }
    $page = file_get_contents(__DIR__ . '/index.html');
    $start = '<!-- HOME_NEWS_START -->';
    $end = '<!-- HOME_NEWS_END -->';
    $a = strpos($page, $start);
    $b = strpos($page, $end);
    if ($a !== false && $b !== false && $b > $a) {
        try {
            $a += strlen($start);
            $page = substr_replace($page, "\n" . cabit_home_news_rows(__DIR__, time()) . "\n", $a, $b - $a);
        } catch (Throwable $e) {
            error_log('Homepage news: ' . $e->getMessage());
        }
    }
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: public, max-age=0, must-revalidate');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
        echo $page;
    }
}
