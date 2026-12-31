<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {http_response_code(404); exit;}
require_once __DIR__.'/../cabit-cms/commercial-resources.php';
require_once __DIR__.'/../cabit-cms/service-evidence.php';
require_once __DIR__.'/../cabit-cms/contact-identity.php';
function verify(bool $ok, string $test): void { if (!$ok) throw new RuntimeException($test); }
$root=dirname(__DIR__);
$identity = cabit_contact_graph(['@graph'=>[]]);
verify(cabit_contact_graph($identity)===$identity,'Repeated Organization');
verify($identity['@graph'][0]['location']['address']['postalCode']==='052267','Visit address');
$library = cabit_resource_pages();
$source = '{"organization":{},"documents":[]}';
$json = cabit_resource_discovery('/ai-knowledge-base.json',$source);
$d = json_decode(cabit_resource_discovery('/ai-knowledge-base.json',$json),true,512,JSON_THROW_ON_ERROR);
verify($d['count']===count($library) && count($d['worksheets'])===7,'Discovery count');
$xml = cabit_resource_discovery('/sitemap.xml','<urlset></urlset>');
verify(cabit_resource_discovery('/sitemap.xml',$xml)===$xml, 'Repeated URLs');
foreach ($library as $path=>$item) {
    $s=file_get_contents($root.$path.'index.html');
    verify(substr_count($s,'<h1>')===1 && str_contains($s,'rel="canonical" href="https://cab-it.ro'.$path.'"'),$path);
    verify(substr_count($xml,'<loc>https://cab-it.ro'.$path.'</loc>')===1,$path.' sitemap');
    preg_match('~<script type="application/ld\+json">(.*?)</script>~s',$s,$m);
    $main=json_decode($m[1],true,512,JSON_THROW_ON_ERROR)['@graph'][0]['mainEntity'];
    if (isset($item['id'])) {
        verify($main['@type']==='VideoObject' && $main['duration']==='PT25S',$path.' metadata');
        $watch = $item['youtube'];
        verify(preg_match('~^https://www\.youtube\.com/watch\?v=[a-zA-Z0-9_-]{11}$~D',$watch)===1, 'Invalid video');
        $doc = array_column($d['documents'],null,'url')['https://cab-it.ro'.$path];
        verify($main['sameAs']===$watch && $doc['youtube']===$watch && str_contains($s,'href="'.$watch.'"'),$path.' YouTube');
        foreach ([$main['contentUrl'],$main['thumbnailUrl'][0]] as $url) {
            $file=parse_url($url, PHP_URL_PATH);
            verify(str_contains($s,$file) && is_file($root.$file) && filesize($root.$file)>1000,$file);
        }
    }
}
foreach (cabit_practical_examples() as $slug=>[$id]) {
    $input='<head><link rel="canonical" href="https://cab-it.ro/blog/'.$slug.'/"></head><article class="cabit-content-card cabit-article-content"><h2>A</h2><h2>B</h2></article>';
    $output=cabit_practical_article($input);
    verify(cabit_practical_article($output)===$output && substr_count($output,'id="fisa-practica"')===1,$slug);
    verify(str_contains($output,'data-resource="'.$id.'"'),$slug.' resource id');
    preg_match('~<a download href="([^"]+)"~',$output,$download);
    verify(is_file($root.$download[1]),$slug.' missing file');
}
echo "OK: contact identity, resources, videos, sitemaps and ".count(cabit_practical_examples())." guide contexts.\n";
