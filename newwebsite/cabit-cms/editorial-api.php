<?php
declare(strict_types=1);

function editorial_reply(array $body, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    exit;
}

function editorial_auth(): void
{
    ini_set('display_errors', '0');
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex');
    $secret = getenv('CABIT_EDITORIAL_API_KEY');
    if ($secret === false) {
        // Shared hosting: only the digest is stored, one level above public_html.
        $path = dirname(__DIR__, 2).'/.cabit-editorial-api.sha256';
        $digest = trim((string)@file_get_contents($path, false, null, 0, 67));
    } else {
        $digest = strlen($secret) >= 32 ? hash('sha256', $secret) : '';
    }
    if (!preg_match('/^[a-f0-9]{64}$/D', $digest)) editorial_reply(['error'=>'API neconfigurat.'], 503);
    $key = $_SERVER['HTTP_X_API_KEY'] ?? '';
    if (strlen($key) < 32 || !hash_equals($digest, hash('sha256', $key)))
        editorial_reply(['error'=>'Cheie invalidă.'], 401);
}

function editorial_json(): array
{
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json')
        editorial_reply(['error'=>'Trimite application/json.'], 415);
    $raw = file_get_contents('php://input', false, null, 0, 3000001);
    if (strlen($raw) > 3000000) editorial_reply(['error'=>'Cerere prea mare.'], 413);
    try {
        $data = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new InvalidArgumentException('JSON invalid.');
    }
    if (!is_array($data) || array_is_list($data)) throw new InvalidArgumentException('Trimite un obiect JSON.');
    return $data;
}

function editorial_list(PDO $db, string $dir, array $query): array
{
    $filter = $query['state'] ?? 'scheduled';
    if (!in_array($filter, ['scheduled','draft','published','all'], true))
        throw new InvalidArgumentException('Stare invalidă.');
    $offset = filter_var($query['offset'] ?? 0, FILTER_VALIDATE_INT);
    $limit = filter_var($query['limit'] ?? 30, FILTER_VALIDATE_INT);
    if ($offset === false || $offset < 0 || $limit < 1 || $limit > 100)
        throw new InvalidArgumentException('Paginare invalidă.');
    $now = time();
    $zone = new DateTimeZone('Europe/Bucharest');
    $rows = [];
    $seen = [];
    foreach (cabit_editorial_schedule($dir) as $post) {
        $slug = $post['slug'];
        $seen[$slug] = true;
        if (($post['state'] ?? '') === 'deleted') continue;
        $state = ($post['state'] ?? '') === 'draft' ? 'draft' : ($post['publish_at'] > $now ? 'scheduled' : 'published');
        if ($filter !== 'all' && $filter !== $state) continue;
        $rows[] = ['slug'=>$slug, 'title'=>$post['search']['title'], 'state'=>$state,
            'date_published'=>$state === 'draft' ? null : (new DateTimeImmutable('@'.$post['publish_at']))->setTimezone($zone)->format('c')];
    }
    if (in_array($filter, ['published','all'], true)) {
        foreach ($db->query('SELECT slug,title,date_published FROM articles') as $row) {
            if (!isset($seen[$row['slug']])) $rows[] = $row + ['state'=>'published'];
        }
    }
    usort($rows, static function ($a, $b) use ($filter) {
        $cmp = strtotime($a['date_published'] ?? '') <=> strtotime($b['date_published'] ?? '');
        return ($filter === 'scheduled' ? $cmp : -$cmp) ?: strcmp($a['slug'], $b['slug']);
    });
    return ['timezone'=>'Europe/Bucharest','now'=>(new DateTimeImmutable('now',$zone))->format('c'),
        'total'=>count($rows),'items'=>array_slice($rows,$offset,$limit),'categories'=>cms_writer_categories($db)];
}

// Convert persisted metadata back into the flat fields accepted by the admin writer.
function editorial_fields(array $record, bool $news): array
{
    $meta = cms_article_metadata($record);
    $writer = $meta['writer'] ?? [];
    $fields = array_intersect_key($record, array_flip(['title','slug','state','revision','content','cover_image',
        'seo_title','meta_description','excerpt','indexable','ai_visible']));
    $fields += [
        'category'=>$meta['cluster'] ?? '',
        'cover_alt'=>$meta['image_alt'] ?? '',
        'keywords'=>implode(', ',array_filter(array_merge([$meta['primary_keyword'] ?? ''],$meta['secondary_keywords'] ?? []))),
        'auto_seo_title'=>$writer['auto_seo_title'] ?? empty($record['seo_title']),
        'auto_meta_description'=>$writer['auto_meta_description'] ?? empty($record['meta_description']),
    ];
    if (!empty($writer['auto_excerpt'])) $fields['excerpt'] = '';
    if ($record['state'] !== 'draft') {
        $fields['date_published'] = (new DateTimeImmutable($record['date_published']))
            ->setTimezone(new DateTimeZone('Europe/Bucharest'))->format('Y-m-d\TH:i');
    }
    if ($news) $fields += ['author_name'=>$meta['author']['name'] ?? 'Alexie Popescu',
        'sources'=>implode("\n",$meta['sources'] ?? []),'show_sources'=>$meta['show_sources'] ?? true];
    return $fields;
}

function editorial_save(PDO $db, string $dir, string $section, array $data): array
{
    $news = $section === 'stiri';
    $strings = ['title','slug','original_slug','revision','content','state','date_published','category',
        'cover_image','cover_alt','keywords','seo_title','meta_description','excerpt'];
    $flags = ['auto_seo_title','auto_meta_description','indexable','ai_visible'];
    if ($news) {
        array_push($strings,'author_name','sources');
        $flags[] = 'show_sources';
    }
    foreach ($data as $key=>$value) {
        if (in_array($key,$strings,true) && is_string($value)) continue;
        if (in_array($key,$flags,true) && is_bool($value)) continue;
        throw new InvalidArgumentException('Câmp necunoscut sau tip invalid: '.$key);
    }
    if (mb_strlen($data['content'] ?? '') > 500000) throw new InvalidArgumentException('Conținut prea lung.');
    if (isset($data['original_slug'])) {
        if (empty($data['revision'])) throw new InvalidArgumentException('Lipsește revision.');
        $old = cms_writer_get($db,$data['original_slug'],$dir);
        if (isset($data['slug']) && $data['slug'] !== $old['slug']) throw new InvalidArgumentException('Slug-ul este fix.');
        $data += editorial_fields($old,$news);
    } elseif (isset($data['revision'])) {
        throw new InvalidArgumentException('Lipsește original_slug.');
    }
    $data += ['state'=>'draft'];
    if (isset($data['date_published']) && $data['state'] !== 'scheduled' && !isset($old))
        throw new InvalidArgumentException('Pentru programare folosește state=scheduled.');
    if (!is_dir($dir.'/articles') && !mkdir($dir.'/articles',0700,true) && !is_dir($dir.'/articles'))
        throw new RuntimeException('Director indisponibil.');
    return cms_writer_save($db,$data,$dir,$section);
}

function editorial_error(Throwable $e): never
{
    $code = match(true) {
        $e instanceof InvalidArgumentException => 400,
        $e instanceof OutOfBoundsException => 404,
        $e instanceof UnexpectedValueException => 409,
        default => 500,
    };
    if ($code === 500) error_log('Editorial API: '.$e->getMessage());
    editorial_reply(['error'=>$code === 500 ? 'Eroare internă.' : $e->getMessage()],$code);
}
