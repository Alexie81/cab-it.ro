<?php
declare(strict_types=1);

/** Keep the CMS edit timestamp for concurrency and history. Only public dates are projected. */
function cabit_public_revision(string $published, string $edited): string
{
    $start = strtotime($published);
    if ($start === false) return $edited;
    $change = $edited === '' ? false : strtotime($edited);
    return $change !== false && $change > $start ? $edited : $published;
}

/** Old schedule entries can have a prebuilt XML fragment and no record. */
function cabit_public_post(array $post): array
{
    $published = (string)($post['record']['date_published'] ?? $post['knowledge']['published'] ?? $post['search']['date'] ?? '');
    if ($published === '') return $post;
    $edited = (string)($post['record']['updated_at'] ?? $post['knowledge']['updated'] ?? '');
    $revision = cabit_public_revision($published, $edited);
    if (isset($post['knowledge'])) $post['knowledge']['updated'] = $revision;
    if (isset($post['sitemap'])) {
        $post['sitemap'] = preg_replace_callback('~<lastmod>([^<]*)</lastmod>~', static function ($m) use ($published, $revision, $edited) {
            $value = $edited !== '' ? $revision : cabit_public_revision($published, $m[1]);
            return '<lastmod>'.htmlspecialchars($value, ENT_XML1, 'UTF-8').'</lastmod>';
        }, $post['sitemap']);
    }
    return $post;
}

function cabit_collective_author(string $name): bool
{
    return (bool) preg_match('~^(?:(?:redac[țţt]ia|echipa)\s+)?cab[- ]it(?:\s+expert)?$~iuD', trim($name));
}

/** The static archive predates the scheduled writer. Synchronize its public metadata
 * without parsing or rewriting the author's HTML, embeds or code examples. */
function cabit_compiled_dates(string $html): string
{
    $end = strpos($html, '</head>');
    if ($end === false) return $html;
    $head = substr($html, 0, $end);
    if (!preg_match('~<meta property="article:published_time" content="([^"]+)"~', $head, $start)
        || !preg_match('~<meta property="article:modified_time" content="([^"]+)"~', $head, $edit)
        || strtotime($start[1]) === false
        || cabit_public_revision($start[1], $edit[1]) !== $start[1]) return $html;
    if ($start[1] !== $edit[1]) {
        $head = str_replace($edit[0], '<meta property="article:modified_time" content="'.$start[1].'"', $head);
        $head = preg_replace_callback('~("dateModified"\s*:\s*")'.preg_quote($edit[1], '~').'"~',
            static fn($match) => $match[1].$start[1].'"', $head);
    }
    $body = preg_replace('~(class="cabit-article-date">[^<]*<time[^>]*>[^<]*</time>)\s*·\s*actualizat la <time[^>]*>[^<]*</time>~u', '$1', substr($html, $end), 1);
    return $head.$body;
}

/** Prefer a complete sentence or word when generating an automatic snippet. */
function cabit_editorial_excerpt(string $text, int $limit): string
{
    $value = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    if (mb_strlen($value) <= $limit) return $value;
    $prefix = mb_substr($value, 0, $limit);
    if (preg_match('~^(.{35,}[.!?])\s~u', $prefix, $sentence)) return $sentence[1];
    if (!preg_match('/\s/u', mb_substr($value, $limit, 1))) {
        $prefix = preg_replace('/\s+\S*$/u', '', $prefix) ?: $prefix;
    }
    return preg_replace('/[\s,;:|–—-]+$/u', '', $prefix) ?: $prefix;
}

function cabit_news_listing_url(array $params): string
{
    $query = [];
    foreach (['q','topic'] as $name) {
        $value = trim((string)($params[$name] ?? ''));
        if ($value !== '') $query[$name] = $value;
    }
    if ((int)($params['page'] ?? 1) > 1) $query['page'] = (int)$params['page'];
    return '/stiri/'.($query ? '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
}
