<?php
declare(strict_types=1);
require_once __DIR__.'/contact-identity.php';

/** Only profiles that point to this business, never clients or publication pitches. */
function cabit_public_profiles(): array
{
    return [
        'https://www.google.com/maps?cid=11937919600482450171',
        'https://www.linkedin.com/company/cab-it-expert/',
        'https://techbehemoths.com/company/cab-it-expert-srl',
        'https://www.sortlist.com/agency/cab-it-expert',
        'https://www.youtube.com/channel/UCIKsL5qEMwyiL9F1tlcRtgQ',
    ];
}

/** Patch the main page graph after the CMS has calculated current prices. */
function cabit_business_identity(string $html, string $path, ?array $example = null): string
{
    $url = 'https://cab-it.ro'.$path;
    $org = 'https://cab-it.ro/#organization';
    $page = $url.'#webpage';
    $title = preg_match('~<title>([^<]*)</title>~iu', $html, $m)
        ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
    return preg_replace_callback('~(<script type="application/ld\+json">)(.*?)(</script>)~is',
        static function(array $m) use ($url,$org,$page,$title,$path,$example): string {
            $graph = json_decode($m[2],true);
            if (!is_array($graph['@graph'] ?? null)) return $m[0];
            $graph = cabit_contact_graph($graph);
            $primary = [];
            $web = null;
            foreach ($graph['@graph'] as $i=>$node) {
                $id = $node['@id'] ?? '';
                if ($id === $org) {
                    $node['@type'] = 'Organization';
                    // The meeting point is the place to visit. Keep the legal address in the organization record.
                    unset($node['hasMap'], $node['priceRange'], $node['legalAddress']);
                    $node['sameAs'] = array_values(array_unique(array_merge(cabit_public_profiles(),
                        array_diff($node['sameAs'] ?? [], ['https://www.youtube.com/@cabitexpert']))));
                    $node['logo'] ??= 'https://cab-it.ro/img/logo_home.png';
                }
                if (($node['@type'] ?? '') === 'Service' && $id === $url.'#service') {
                    $node['mainEntityOfPage'] = ['@id'=>$page];
                    $node['provider'] = ['@id'=>$org];
                    $primary = ['@id'=>$id];
                }
                if ($id === $page) $web = $i;
                $graph['@graph'][$i] = $node;
            }
            if ($web === null && $primary) {
                $web = count($graph['@graph']);
                $graph['@graph'][] = ['@type'=>'WebPage','@id'=>$page,'url'=>$url];
            }
            if ($web !== null) {
                $record = $graph['@graph'][$web];
                if ($title !== '') $record['name'] = $title;
                $record['publisher'] = ['@id'=>$org];
                $record['inLanguage'] = 'ro-RO';
                $record['isPartOf'] = ['@id'=>'https://cab-it.ro/#website'];
                if ($primary) $record['mainEntity'] = $primary;
                if ($path === '/servicii/') $record['mainEntity'] = ['@id'=>$url.'#catalog'];
                if ($example && str_contains($m[0], 'schema.org')) {
                    $sectionId = $url.'#exemplu-practic';
                    $parts = $record['hasPart'] ?? [];
                    if (!array_is_list($parts)) $parts = [$parts];
                    $parts = array_filter($parts,static fn($p)=>($p['@id'] ?? '') !== $sectionId);
                    $parts[] = ['@type'=>'WebPageElement','@id'=>$sectionId,'url'=>$sectionId,
                        'name'=>$example['question'],'description'=>$example['answer'],'inLanguage'=>'ro-RO'];
                    $record['hasPart'] = array_values($parts);
                }
                $graph['@graph'][$web] = $record;
            }
            return $m[1].json_encode($graph,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_THROW_ON_ERROR).$m[3];
        }, $html, 1) ?? $html;
}
