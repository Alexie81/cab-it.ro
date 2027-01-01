<?php
declare(strict_types=1);
require_once __DIR__.'/discovery-identity.php';
require_once __DIR__.'/buyer-copy.php';
require_once __DIR__.'/service-search.php';

const CABIT_AGENCY = 'https://cab-it.ro/#organization';
const CABIT_NETWORK = 'https://cab-it.ro/#website';
const CABIT_PRODUCT = 'https://ai.cab-it.ro/#software';
const CABIT_PRODUCT_SITE = 'https://ai.cab-it.ro/#website';

function cabit_buyer_text(string $markup): string
{
    $plain = html_entity_decode(strip_tags(preg_replace('~</(?:p|li|div|small)>|<small\\b[^>]*>|<br\s*/?>~i',' ', $markup)), ENT_QUOTES|ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/[\s\x{a0}]+/u',' ', $plain));
}

/** Read the final visible answers, including the CMS pricing for this request. Skip decorative numbering. */
function cabit_visible_questions(string $html): array
{
    preg_match_all('~<section\b[^>]*class="[^"]*\b(?:faq-section|seo-faq|cabit-service-faq-section|buyer-faq)\b[^"]*"[^>]*>(.*?)</section>~is', $html, $sections);
    preg_match_all('~<div class="out-faq-grid"[^>]*>(.*?)</section>~is',$html,$outcomes);
    $sections[1] = array_merge($sections[1],$outcomes[1]);
    $questions = [];
    foreach ($sections[1] as $block) {
        preg_match_all('~<details\b[^>]*>\s*(?:<!--.*?-->\s*)*<summary\b[^>]*>(.*?)</summary>(.*?)</details>~is', $block, $matches, PREG_SET_ORDER);
        foreach ($matches as $row) {
            $name = preg_replace('~<svg\b.*?</svg>|<(span|i)\b[^>]*aria-hidden="true"[^>]*>.*?</\1>|^<span>\d+</span>~is','',$row[1]);
            $name = cabit_buyer_text($name);
            $answer = cabit_buyer_text($row[2]);
            if ($name !== '' && $answer !== '') {
                $questions[$name] = ['@type'=>'Question','name'=>$name,'acceptedAnswer'=>['@type'=>'Answer','text'=>$answer]];
            }
        }
    }
    return array_values($questions);
}

function cabit_entity_nodes(string $path, array $original): array
{
    $company = cabit_contact_graph(['@graph'=>[]])['@graph'][0] + $original;
    $company['email'] = 'contact@cab-it.ro';
    $company['contactPoint'] ??= ['@type'=>'ContactPoint','contactType'=>'office','email'=>'office@cab-it.ro','telephone'=>'+40771532949'];
    $company['logo'] ??= 'https://cab-it.ro/img/logo_home.png';
    $company['areaServed'] = [['@type'=>'City','name'=>'București'],['@type'=>'Country','name'=>'România']];
    $company['sameAs'] = array_values(array_unique(array_merge(cabit_public_profiles(),[
        'https://www.facebook.com/profile.php?id=61592087996523',
        'https://www.instagram.com/cabitexpert/','https://www.tiktok.com/@cab.it.expert','https://x.com/cabitexpert'
    ])));
    $publisher = ['@id'=>CABIT_AGENCY];
    $product = ['@type'=>'SoftwareApplication','@id'=>CABIT_PRODUCT,'name'=>'CAB AI','url'=>'https://ai.cab-it.ro/',
        'applicationCategory'=>'BusinessApplication','operatingSystem'=>'Web','provider'=>$publisher,'publisher'=>$publisher,
        'description'=>'Asistent AI pentru site-uri, recomandări de produse și programări, configurat cu sursele firmei.'];
    $company['makesOffer'] = [['@type'=>'Offer','url'=>$product['url'],'itemOffered'=>['@id'=>CABIT_PRODUCT]]];
    $list = [];
    foreach (cabit_buyer_services() as $slug=>[$label,$audience,$result]) {
        $url = 'https://cab-it.ro/servicii/'.$slug.'/';
        $ref = ['@id'=>$url.'#service'];
        if ($path !== '/servicii/'.$slug.'/') {
            $ref += ['@type'=>'Service','name'=>$label,'url'=>$url,'provider'=>$publisher];
        }
        $list[] = ['@type'=>'Offer','url'=>$url,'itemOffered'=>$ref];
    }
    $company['hasOfferCatalog'] = ['@type'=>'OfferCatalog','name'=>'Servicii CAB-IT Expert',
        'url'=>'https://cab-it.ro/servicii/', 'itemListElement'=>$list];
    return [
        $company,
        ['@type'=>'WebSite','@id'=>CABIT_NETWORK,'name'=>'CAB-IT Expert','url'=>'https://cab-it.ro/',
            'inLanguage'=>'ro-RO','publisher'=>$publisher,'hasPart'=>[['@id'=>CABIT_PRODUCT_SITE]]],
        ['@type'=>'WebSite','@id'=>CABIT_PRODUCT_SITE,'name'=>'CAB AI','url'=>$product['url'],
            'publisher'=>$publisher,'isPartOf'=>['@id'=>CABIT_NETWORK],'about'=>['@id'=>CABIT_PRODUCT]],
        $product,
    ];
}

/** Retain separately managed promotion graphs, editorial nodes, breadcrumbs and project evidence. */
function cabit_buyer_graph(string $html, string $path, string $title, string $description): string
{
    $url = 'https://cab-it.ro'.$path;
    $service = cabit_service_search($path);
    $sourceUrl = $service ? (str_starts_with($service['proof'][0], '#') ? $url : 'https://cab-it.ro').$service['proof'][0] : '';
    $questions = cabit_visible_questions($html);
    $found = false;
    $hasCrumbs = (bool)preg_match('~"@type"\s*:\s*"BreadcrumbList"~',$html);
    $html = preg_replace_callback('~<script\b(?=[^>]*type="application/ld\+json")([^>]*)>(.*?)</script>~is',
        static function($m) use ($url,$path,$title,$description,$service,$sourceUrl,$questions,$hasCrumbs,&$found) {
            if (str_contains($m[1], 'cabit-offers-schema')) return $m[0];
            $schema = json_decode($m[2],true);
            if (!is_array($schema)) return $m[0];
            $graph = $schema['@graph'] ?? (array_is_list($schema) ? $schema : [$schema]);
            $out = []; $org = []; $web = []; $faqId = $url.'#intrebari';
            foreach ($graph as $node) {
                if (!is_array($node)) continue;
                unset($node['@context']);
                $type = $node['@type'] ?? '';
                $id = $node['@id'] ?? '';
                if ($id === CABIT_AGENCY) { $org = $node; continue; }
                if ($id === CABIT_NETWORK) { $web = $node; continue; }
                if (in_array($id,[CABIT_PRODUCT,CABIT_PRODUCT_SITE],true)) continue;
                if ($type === 'FAQPage') { $faqId = $id ?: $faqId; continue; }
                if ($type === 'Service') {
                    // Telephone belongs to the provider, not to the Service.
                    unset($node['telephone']);
                    $node['provider'] = ['@id'=>CABIT_AGENCY];
                    if ($service && $id === $url.'#service') {
                        $node['description'] = $service['answer'];
                        $node['url'] = $url;
                        $node['mainEntityOfPage'] = ['@id'=>$url.'#webpage'];
                        if ($path === '/servicii/seo-local/') {
                            $node['areaServed'] = [['@type'=>'City','name'=>'București'],['@type'=>'Country','name'=>'România']];
                        }
                    }
                }
                if (in_array($type,['WebPage','ContactPage','AboutPage','CollectionPage'], true)) {
                    $node['name'] = $title;
                    $node['description'] = $description;
                    $node['publisher'] = ['@id'=>CABIT_AGENCY];
                    $node['isPartOf'] = ['@id'=>CABIT_NETWORK];
                    if ($service && $id === $url.'#webpage') {
                        $parts = $node['hasPart'] ?? [];
                        if (!array_is_list($parts)) $parts = [$parts];
                        $parts[] = ['@id'=>$url.'#pe-scurt'];
                        $node['hasPart'] = $parts;
                        $node['relatedLink'] = $sourceUrl;
                        $node['inLanguage'] = 'ro-RO';
                    }
                }
                $out[] = $node;
            }
            if (!$found) {
                $entities = cabit_entity_nodes($path,$org);
                $entities[1] += $web;
                if ($path !== '/' && !$hasCrumbs) {
                    $trail = [['@type'=>'ListItem','position'=>1,'name'=>'Acasă','item'=>'https://cab-it.ro/']];
                    if (str_starts_with($path,'/resurse/') && $path !== '/resurse/') {
                        $trail[] = ['@type'=>'ListItem','position'=>2,'name'=>'Resurse','item'=>'https://cab-it.ro/resurse/'];
                    }
                    $trail[] = ['@type'=>'ListItem','position'=>count($trail)+1,'name'=>trim(explode('|',$title)[0]),'item'=>$url];
                    $out[] = ['@type'=>'BreadcrumbList','@id'=>$url.'#breadcrumb','itemListElement'=>$trail];
                }
                $out = array_merge($entities,$out);
                if ($questions) $out[] = ['@type'=>'FAQPage','@id'=>$faqId,'mainEntity'=>$questions];
                if ($service) {
                    $out[] = ['@type'=>'WebPageElement','@id'=>$url.'#pe-scurt','url'=>$url.'#pe-scurt',
                        'name'=>$service['question'],'description'=>$service['answer'],'inLanguage'=>'ro-RO',
                        'isPartOf'=>['@id'=>$url.'#webpage']];
                }
                $found = true;
            }
            return $out ? '<script'.$m[1].'>'.json_encode(['@context'=>'https://schema.org','@graph'=>$out],
                JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_THROW_ON_ERROR).'</script>' : '';
        },$html);
    return $html;
}
