<?php
declare(strict_types=1);
require_once __DIR__.'/cabit-cms/public-images.php';
require_once __DIR__.'/cabit-cms/buyer-pages.php';

require_once __DIR__ . '/cabit-cms/article-covers.php';
require_once __DIR__ . '/cabit-cms/bootstrap.php';
try{cms_portfolio_sync(cms_db());}catch(Throwable $e){error_log('Portfolio publication pending: '.get_class($e));}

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
        foreach (cabit_editorial_schedule() as $managed) unset($entries[$managed['slug']]);
        foreach (cabit_editorial_posts($now) as $slug => $post) {
            if (preg_match('~^[a-z0-9-]+$~D', $slug)) {
                $entries[$slug] = ['title' => $post['search']['title'], 'excerpt' => $post['search']['excerpt'],
                    'url' => '/blog/' . $slug . '/', 'published' => (int) $post['publish_at'], 'image' => $post['search']['image']];
            }
        }
    }
    require_once $root.'/cabit-cms/news.php';
    foreach(cms_news_posts($now) as $slug=>$post)$entries['news--'.$slug]=['title'=>$post['search']['title'],'excerpt'=>$post['search']['excerpt'],'url'=>'/stiri/'.$slug.'/','published'=>(int)$post['publish_at'],'image'=>$post['search']['image'],'kind'=>'news'];
    uasort($entries, static fn(array $a, array $b): int => $b['published'] <=> $a['published']);
    require_once $root.'/cabit-cms/content-pins.php';
    $pins=['news'=>cms_public_pin('news',$now),'article'=>cms_public_pin('articles',$now)];
    if($pins['article']&&!isset($entries[$pins['article']])){
        $baseline=json_decode((string)file_get_contents($root.'/blog-search-index.json'),true,512,JSON_THROW_ON_ERROR);
        foreach(cabit_editorial_blog_entries($baseline['articles'],cabit_editorial_posts($now),cabit_editorial_schedule()) as $entry){if($entry['slug']!==$pins['article'])continue;
            $stamp=strtotime($entry['date']);if($stamp!==false&&$stamp<=$now)$entries[$entry['slug']]=['title'=>$entry['title'],'excerpt'=>$entry['excerpt']??'','url'=>$entry['url'],'published'=>$stamp,'image'=>$entry['image']??''];
        }
    }
    foreach($entries as &$entry){$kind=$entry['kind']??'article';$slug=basename(trim($entry['url'],'/'));$entry['pinned']=$slug===$pins[$kind];$entry['pin_rank']=$entry['pinned']?($kind==='news'?2:1):0;}unset($entry);
    uasort($entries,static fn($a,$b)=>($b['pin_rank']<=>$a['pin_rank'])?:($b['published']<=>$a['published']));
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
        if ($image === '' && ($entry['kind']??'article')!=='news') {
            $cover = cabit_editorial_cover($root, $slug, $entry['title']);
            $image = $cover['image'] ?? '';
        }
        $image = cabit_news_card_url($image, $root);
        if ($image === '/assets/img/blog/editorial-december-2026/program-sarbatori.webp') $image = '/assets/img/cards/program-sarbatori-336.webp';
        $thumb = preg_match('~^/(?:assets|uploads|img)/~', $image)
            ? '<img src="' . $escape($image) . '" alt="" width="224" height="148" loading="lazy" decoding="async">' : '';
        $date = (new DateTimeImmutable('@' . $entry['published']))->setTimezone($zone);
        $cards[] = '<article class="news-row"><a href="' . $escape($entry['url']) . '"><div>'.(!empty($entry['pinned'])?cms_pin_badge():'').'<span class="home-news-kind">'.(($entry['kind']??'article')==='news'?'Știre':'Articol').'</span><time datetime="' . $date->format(DATE_ATOM) . '">' . $date->format('d.m.Y') . '</time>'
            . '<h3>' . $escape($entry['title']) . '</h3><p>' . $escape($entry['excerpt']) . '</p><span class="news-read">Citește mai mult <i aria-hidden="true"></i></span></div>'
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
    $page=str_replace('<a href="/blog/">Toate articolele <i aria-hidden="true"></i></a>','<a href="/blog/" data-news-destination>Toate articolele <i aria-hidden="true"></i></a>',$page);
    $page=str_replace('</head>','<link rel="stylesheet" href="/assets/css/news-home.css?v=20261202-1"></head>',$page);
    $page=str_replace('</body>','<script defer src="/assets/js/news-home.js?v=20261202-1"></script></body>',$page);
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store, max-age=0');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
        require_once __DIR__.'/cabit-cms/article-public-view.php';
        require_once __DIR__.'/cabit-cms/offers-public.php';
        require_once __DIR__.'/cabit-cms/discovery-identity.php';
        $page = cabit_offer_render_page(cabit_article_runtime($page),'/');
        $page = str_replace(['mailto:contact@cab-it.ro','>contact@cab-it.ro<'],['mailto:office@cab-it.ro','>office@cab-it.ro<'],$page);
        echo cabit_render_search_page(cabit_business_identity($page,'/'),'/');
    }
}
