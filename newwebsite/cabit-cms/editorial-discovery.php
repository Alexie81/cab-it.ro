<?php
declare(strict_types=1);
require_once __DIR__.'/editorial-presentation.php';

/** Reflect published revisions only. Preserve a newer baseline and ignore future schedule entries. */
function cabit_discovery_version(string $version, array $posts): string
{
    $current = strtotime($version) ?: 0;
    $now = time();
    foreach ($posts as $post) {
        $published = (int)($post['publish_at'] ?? 0);
        if ($published > $now || in_array($post['state'] ?? '', ['draft','deleted'], true)) continue;
        $edited = strtotime($post['record']['updated_at'] ?? $post['knowledge']['updated'] ?? '') ?: 0;
        $stamp = max($published, $edited <= $now ? $edited : 0);
        if ($stamp <= $current) continue;
        $current = $stamp;
        $version = (new DateTimeImmutable('@'.$stamp))->setTimezone(new DateTimeZone('Europe/Bucharest'))->format('c');
    }
    return $version;
}

/** Keep inline words intact and separate paragraphs, headings and cells in text exports. */
function cabit_discovery_text(string $html): string
{
    $parts = preg_replace('~</?(?:article|aside|blockquote|br|caption|dd|div|dl|dt|figcaption|figure|h[1-6]|hr|li|ol|p|pre|section|table|tbody|td|th|thead|tr|ul)\b[^>]*>~i', ' ', $html);
    $text = html_entity_decode(strip_tags($parts ?? $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('~\s+~u', ' ', $text) ?? $text);
}

function cabit_discovery_passage(string $html, string $fallback): array
{
    $html = preg_replace('~<(nav|script|style|template)\b[^>]*>.*?</\1>~is', '', $html) ?? $html;
    $answer = '';
    if (preg_match('~<aside\b[^>]*\bcabit-answer-box\b[^>]*>(.*?)</aside>~is', $html, $box)) {
        $body = preg_replace('~^\s*<span\b[^>]*>.*?</span>~is', '', $box[1], 1) ?? $box[1];
        $html = str_replace($box[0], '<div>'.$body.'</div>', $html);
        if (preg_match('~<p\b[^>]*>(.*?)</p>~is', $body, $p)) $answer = cabit_discovery_text($p[1]);
    }
    if ($answer === '' && preg_match('~<p\b[^>]*>(.*?)</p>~is', $html, $p)) $answer = cabit_discovery_text($p[1]);
    if (mb_strlen($answer) < 40 || mb_strlen($answer) > 700) $answer = $fallback;
    return [cabit_discovery_text($html), $answer];
}

/** Pass in eligible, already public blog entries only. Never expose a raw CMS record. */
function cabit_discovery_project(array $post, string $field): array
{
    $content = $post['record']['content'] ?? '';
    if ($content !== '') {
        [$text, $answer] = cabit_discovery_passage(cabit_article_rates($content), $post['record']['excerpt'] ?? '');
        if ($field === 'knowledge') $post['knowledge']['content'] = $text;
        else $post['search']['search_text'] = mb_substr($text, 0, 1600);
        if ($answer !== '') $post[$field]['direct_answer'] = $answer;
    }
    return $post;
}

/** Mirror the public service links in the blog template, separately from editorial copy. */
function cabit_discovery_services(array &$documents): void
{
    require_once __DIR__.'/article-commercial.php';
    require_once __DIR__.'/service-search.php';
    $offers = require __DIR__.'/article-offers.php';
    $services = cabit_service_evidence();
    $cases = cabit_case_observations();
    foreach ($documents as &$document) {
        $url = $document['url'] ?? '';
        $search = str_starts_with($url, 'https://cab-it.ro/servicii/')
            ? cabit_service_search((string) parse_url($url, PHP_URL_PATH))
            : null;
        if ($search && ($document['type'] ?? '') !== 'offer') {
            $document['title'] = preg_replace('~\s*\| CAB-IT(?: Expert)?$~', '', $search['title']);
            $document['summary'] = $search['description'];
            $document['service_answer'] = ['url'=>$url.'#pe-scurt','question'=>$search['question'],
                'answer'=>$search['answer'],
                'reference'=>(str_starts_with($search['proof'][0], '#') ? $url : 'https://cab-it.ro').$search['proof'][0]];
        }
        if (preg_match('~^https://cab-it\.ro/(servicii|portofoliu)/([a-z0-9-]+)/$~D', $document['url'] ?? '', $route)) {
            $isService = $route[1] === 'servicii';
            $item = ($isService ? $services : $cases)[$route[2]] ?? null;
            if (!$item) continue;
            $document['updated'] = cabit_decision_revision((string) parse_url($document['url'], PHP_URL_PATH), (string) ($document['updated'] ?? ''));
            if ($isService && !$search && isset($item['title'])) {
                $document['title'] = preg_replace('~\s*\| CAB-IT(?: Expert)?$~', '', $item['title']);
            }
            if ($isService && !$search && $route[2] === 'integrari-digitale') {
                $document['summary'] = 'Automatizăm rapoarte Excel, cereri de ofertă și comenzi. Vezi cum conectăm site-ul cu CRM sau ERP, testele de integrare și exemplul G-Shop App.';
            }
            // The static discovery export can predate the removal of the restaurant offer.
            if ($isService && $route[2] === 'creare-site-web') {
                if (!$search) $document['summary'] = $item['summary'];
                $text = (string)($document['content'] ?? '');
                $document['content'] = preg_replace('~Un meniu pe care îl poți actualiza\..*?(?=Catalogul, coșul și checkout-ul)~su', '', $text) ?? $text;
            }
            $answer = $isService ? $item['answer'] : $item['finding'].' '.$item['method'];
            $document['direct_answer'] = $answer;
            if (!str_contains((string)($document['content'] ?? ''), $answer)) {
                $document['content'] = $answer."\n".($document['content'] ?? '');
            }
            $document['evidence'] = [
                'url' => $document['url'].'#'.($item['anchor'] ?? 'proba-publica'),
                'reference' => $isService ? 'https://cab-it.ro'.cabit_evidence_url($item) : $item['source'],
            ];
            if (!$isService) {
                $document['evidence']['observed'] = '2026-12-21';
                $document['evidence']['test'] = $item['test'];
                $document['evidence']['metric'] = $item['metric'];
            }
            continue;
        }
        if (!preg_match('~^https://cab-it\.ro/blog/([a-z0-9-]+)/$~D', $document['url'] ?? '', $m)) continue;
        $offer = $offers[$m[1]] ?? null;
        if (!$offer) continue;
        [$label, $url] = cabit_article_offer_details($offer[0]);
        $document['related_service'] = [
            'name' => $label, 'url' => 'https://cab-it.ro'.$url,
            'provider' => ['name'=>'CAB-IT Expert', 'url'=>'https://cab-it.ro/#organization'],
        ];
        if (isset($offer[3]) && in_array($offer[3], ['uncle-shu','alin-bughius','gshop-app-crm-service'], true)) {
            $document['related_service']['project'] = 'https://cab-it.ro/portofoliu/'.$offer[3].'/';
        }
    }
    unset($document);
}
