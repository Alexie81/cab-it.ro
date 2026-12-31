<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require_once __DIR__.'/../cabit-cms/editorial-publication.php';
require_once __DIR__.'/../cabit-cms/article-public-view.php';
require_once __DIR__.'/../cabit-cms/quote-links.php';
function expect_public(bool $ok, string $test): void { if (!$ok) throw new RuntimeException($test); }
$root=dirname(__DIR__);
$pages = $documents = [];
foreach (cabit_buyer_examples() as $slug=>$example) {
    $path=($slug==='preturi'?'/':'/servicii/').$slug.'/';
    $input=file_get_contents($root.$path.'index.html');
    $url='https://cab-it.ro'.$path;
    $output=cabit_quote_links($input,$path);
    expect_public(substr_count($output,'id="exemplu-practic"')===1 && str_contains($output,'href="#exemplu-practic"'),$path.' example');
    expect_public(cabit_quote_links($output,$path)===$output,$path.' render twice');
    expect_public(str_contains($output,'id="'.$example['anchor'].'"'),$path.' target');
    expect_public(str_contains($output,'<p>'.$example['answer'].'</p>'),$path.' visible answer');
    preg_match('~<script type="application/ld\+json">(.*?)</script>~s',$output,$m);
    $graph=json_decode($m[1],true,512,JSON_THROW_ON_ERROR)['@graph'];
    $g=array_column($graph,null,'@id');
    $org=$g['https://cab-it.ro/#organization'];
    expect_public($org['email']==='office@cab-it.ro' && $org['location']['address']['postalCode']==='052267',$path.' company');
    $page=$g[$url.'#webpage'];
    expect_public($page['hasPart'][0]['description']===$example['answer'],$path.' structured answer');
    if ($slug!=='preturi') expect_public($page['mainEntity']['@id']===$url.'#service' && $g[$url.'#service']['provider']['@id']===$org['@id'],$path.' service');
    $documents[]=['url'=>$url,'type'=>'page'];
    $pages[$path]=$output;
}
foreach ($pages as $path=>$output) {
    preg_match_all('~<a href="(/(?:servicii/[^/]+|preturi)/)#([^"]+)"~',$output,$m,PREG_SET_ORDER);
    foreach ($m as [$a,$base,$anchor]) if (isset($pages[$base])) expect_public(str_contains($pages[$base],'id="'.$anchor.'"'),$path.' broken '.$a);
}
$json = cabit_resource_discovery('/ai-knowledge-base.json',json_encode(['organization'=>[],'documents'=>$documents]));
expect_public($json===cabit_resource_discovery('/ai-knowledge-base.json',$json),'Repeated public data');
expect_public(substr_count($json,'"buying_guide"')===10,'AI records');
foreach (['stiri','blog'] as $type) {
    $url='https://cab-it.ro/'.$type.'/test/';
    $graph=['@graph'=>[['@type'=>$type==='blog'?'BlogPosting':'NewsArticle','@id'=>$url.'#article','url'=>$url,
        'image'=>['url'=>'https://cab-it.ro/a.jpg','@id'=>$url.'#primaryimage'],'datePublished'=>'2026-01-17',
        'mainEntityOfPage'=>['@type'=>'WebPage','@id'=>$url]]]];
    $source='<link rel="canonical" href="'.$url.'"><meta property="og:image" content="https://cab-it.ro/a.jpg">'
        .'<script type="application/ld+json">'.json_encode($graph).'</script><div class="cabit-article-visual--hero"><img src="/a.jpg"></div><img src="/b.jpg">';
    $legacy = $graph;
    $legacy['@graph'][0]['image'] = ['https://cab-it.ro/a.jpg'];
    $legacyOutput = cabit_editorial_cover_markup(str_replace(json_encode($graph),json_encode($legacy),$source));
    expect_public(str_contains($legacyOutput,'"primaryImageOfPage"') && str_contains($legacyOutput,'"ImageObject"'),'Legacy cover');
    $out=cabit_editorial_cover_markup($source);
    expect_public(substr_count($out,'fetchpriority="high"')===1 && str_contains($out,'"primaryImageOfPage"'),$type.' cover');
    expect_public(cabit_editorial_cover_markup($out)===$out && str_contains($out,'2026-01-17'),$type.' date');
    expect_public(!str_contains(cabit_editorial_cover_markup(str_replace('content="https://cab-it.ro/a.jpg"','content="other"',$source)),'primaryImageOfPage'),$type.' mismatch');
}
echo "OK: ten purchase examples, schema, anchors, AI export, blog and news cover images.\n";
