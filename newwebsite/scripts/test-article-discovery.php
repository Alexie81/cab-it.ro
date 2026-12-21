<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../cabit-cms/editorial-publication.php';
require_once __DIR__.'/../cabit-cms/editorial-discovery.php';
function discoveryCheck(bool $valid): void {
    if (!$valid) throw new RuntimeException('Unexpected public discovery document.');
}
$slug = 'seo-local-bucuresti-pret-strategie';
$url = 'https://cab-it.ro/blog/'.$slug.'/';
$answer = 'Vezi pagina pentru localitatea ta și verifică programul.';
$html = '<nav>Cuprins</nav><aside class="cabit-answer-box"><span>Răspuns rapid</span><p>'.$answer.'</p></aside>'
    .'<h2>Tarife</h2><p>Prețul <strong>actual</strong>, în lei &amp; euro.</p><table><tr><td>A</td><td>B</td></tr></table>';
$post = ['slug'=>$slug, 'record'=>['content'=>$html,'excerpt'=>'Descriere','internal'=>'SECRET'], 'search'=>[], 'knowledge'=>['url'=>$url]];
$search = cabit_discovery_project($post, 'search')['search'];
discoveryCheck($search['direct_answer']===$answer && $search['search_text']===$answer.' Tarife Prețul actual, în lei & euro. A B');
$posts = [$slug=>$post];
foreach (['ai_visible','indexable'] as $flag) {
    $posts[$flag] = ['slug'=>$flag, $flag=>false, 'knowledge'=>['url'=>'https://cab-it.ro/blog/exclus/']];
}
$posts['privat']=['slug'=>'privat','ai_visible'=>false,'knowledge'=>['url'=>'https://cab-it.ro/blog/privat/']];
$data = cabit_editorial_project('/ai-knowledge-base.json','{"documents":[{"url":"https://cab-it.ro/blog/privat/"}]}',$posts,$posts);
$docs = json_decode($data,true,512,JSON_THROW_ON_ERROR)['documents'];
discoveryCheck(count($docs)===1 && !str_contains($data,'SECRET') && $docs[0]['content']===$search['search_text']);
discoveryCheck($docs[0]['related_service']['url']==='https://cab-it.ro/servicii/seo-local/#oferta');
discoveryCheck(cabit_discovery_project(['knowledge'=>['content'=>'Legacy']], 'knowledge')['knowledge']['content']==='Legacy');
$initial = '2024-01-01T10:00:00+02:00';
$revision = '2024-02-01T10:00:00+02:00';
$future = time() + 86400;
discoveryCheck(cabit_discovery_version($initial, [
    ['publish_at'=>strtotime($initial), 'record'=>['updated_at'=>$revision]],
    ['publish_at'=>$future], ['publish_at'=>time()-1, 'state'=>'draft'],
]) === $revision);
discoveryCheck(cabit_discovery_version($revision, [['publish_at'=>strtotime($initial)]]) === $revision);
echo "Discovery text, answer, public service, exclusion and legacy checks OK\n";
