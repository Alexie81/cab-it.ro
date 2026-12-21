<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/news.php';
require_once __DIR__.'/../cabit-cms/article-public-view.php';

function seo_check(bool $pass, string $test): void
{
    if (!$pass) throw new RuntimeException($test);
    echo "PASS $test\n";
}
$published = '2026-12-21T12:15:00+02:00';
$early = '2026-12-10T12:10:00+02:00';
$later = '2026-12-21T11:00:00+00:00';
$record = ['slug'=>'test-seo', 'date_published'=>$published, 'updated_at'=>$early, 'content'=>'<p>Text editorial.</p>',
    'cover_image'=>'', 'title'=>'Test editorial', 'seo_title'=>'Test editorial', 'excerpt'=>'Test', 'meta_description'=>'Test',
    'seo_metadata'=>json_encode(['kind'=>'news','author'=>['name'=>'Redacția CAB-IT Expert']])];
$post = cms_editorial_updated_post(['slug'=>'test-seo','search'=>['url'=>'https://cab-it.ro/stiri/test-seo/'],'knowledge'=>[]],$record,'stiri');
seo_check($post['record']['updated_at']===$early && $post['knowledge']['updated']===$published && str_contains($post['sitemap'],$published),'new writer preserves history and projects public dates');
$post['sitemap']=str_replace($published,$early,$post['sitemap']);
$post['knowledge']['updated']=$early;
$projected=cabit_public_post($post);
seo_check(cabit_public_post($projected)===$projected && str_contains($projected['sitemap'],$published) && $projected['knowledge']['updated']===$published,'legacy publication and knowledge dates');
seo_check(cabit_public_revision($published,$later)===$later && cabit_public_revision($published,'2026-12-21T12:12:00+02:00')===$published,'same day and timezone boundaries');
seo_check(!cabit_editorial_visible($post,strtotime($published)-1) && cabit_editorial_visible($post,strtotime($published)),'publication boundary unchanged');
seo_check(cabit_collective_author('Redactia CAB-IT Expert') && cabit_collective_author('Echipa CAB-IT Expert') && !cabit_collective_author('Alexie Popescu'),'team and named authors');
$html=cms_article_page($record);
seo_check(str_contains($html,'"author":{"@type":"Organization"') && !str_contains($html,'actualizat la') && !str_contains($html,$early),'team and initial publication markup');
$old='<head><meta property="article:published_time" content="'.$published.'"><meta property="article:modified_time" content="'.$early.'"><script>{"dateModified":"'.$early.'"}</script></head><p class="cabit-article-date">Publicat la <time>21</time> · actualizat la <time>10</time></p><code>'.$early.'</code>';
$corrected=cabit_compiled_dates($old);
seo_check(substr_count($corrected,$published)===3 && substr_count($corrected,$early)===1 && !str_contains($corrected,'actualizat la') && cabit_compiled_dates($corrected)===$corrected,'archived HTML preserves article body');
$article= str_replace($early,$later,$old);
seo_check(cabit_compiled_dates($article)===$article,'retain real revisions');
seo_check(cabit_news_listing_url(['q'=>'','topic'=>'','page'=>1])==='/stiri/' && cabit_news_listing_url(['page'=>2])==='/stiri/?page=2' && cabit_news_listing_url(['q'=>'0','topic'=>'AI & SEO','page'=>3])==='/stiri/?q=0&topic=AI%20%26%20SEO&page=3','clean pagination preserves active filters');
seo_check(cabit_editorial_excerpt('Cum alegi un serviciu pentru companie',18)==='Cum alegi un','automatic descriptions stop at word boundaries');
$roundtrip=cms_sanitize_html('<aside id="raspuns-rapid" class="cabit-answer-box" onclick="alert(1)">Răspuns</aside><table><caption>Titlu</caption></table>');
seo_check(str_contains($roundtrip,'<aside id="raspuns-rapid"') && str_contains($roundtrip,'<caption>Titlu</caption>') && !str_contains($roundtrip,'onclick'),'preserve semantic elements and strip events');
$portrait = '/assets/img/blog/editorial-december-2026/documente-oferta.webp';
$entry=cabit_wide_search_entry(['image'=>$portrait]);
$wide=$entry['image'];
seo_check($wide!==$portrait && $entry['image_width']===1312 && getimagesize(dirname(__DIR__).$wide)[0]===1312, 'wide image search dimensions');
$hero='<head><meta property="og:image" content="https://cab-it.ro'.$portrait.'"><meta property="og:image:width" content="667"></head><header><img src="../..'.$portrait.'" width="667" height="1000"></header>';
$inline='<p><img src="'.$portrait.'"></p>';
$out=cabit_wide_article($hero.$inline);
seo_check(str_contains($out,'content="1312"') && str_contains($out,'width="1312"') && str_ends_with($out,$inline) && cabit_wide_article($out)===$out,'wide cover preserves inline images');
$sample='<h1>Costul unei campanii Google Ads</h1><aside class="cabit-sticky-aside"></aside>';
$linked=cabit_related_reading($sample);
seo_check(str_contains($linked,'/blog/administrare-google-ads-pret-ce-include/') && cabit_related_reading($linked)===$linked,'related reading is contextual and unique');
seo_check(!str_contains(cabit_related_reading($sample.'<a href="/blog/administrare-google-ads-pret-ce-include/">A</a>'),'Ghid practic'),'never duplicate existing links');
$price=cms_sanitize_html('<p><span data-cabit-rate="website">tarif la cerere</span></p>');
seo_check(str_contains($price,'data-cabit-rate') && !str_contains(cabit_article_rates($price),'data-cabit-rate'), 'inline rates resolve from the public catalog');
$rate=cabit_public_prices()['ads'];
$rate['_offer']=['periods'=>1,'ends_at'=>'','cap_ron'=>500];
seo_check(str_contains(cabit_inline_rate($rate),'prima perioadă') && str_contains(cabit_inline_rate($rate),'500 lei'), 'single billing period and cap');
$rate['_offer']['periods']=2;
seo_check(str_contains(cabit_inline_rate($rate),'primele 2 perioade'), 'multiple billing periods');
