<?php
declare(strict_types=1);
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/news.php';

function news_expect(bool $test, string $message): void
{
    if (!$test) throw new RuntimeException($message);
    echo "PASS $message\n";
}

$date = '2027-03-27T23:15:00+02:00'; // a 48-hour interval that crosses the local DST transition
$at = strtotime($date);
$slug = 'calendar-stiri-test';
$url = 'https://cab-it.ro/stiri/'.$slug.'/';
$cover = '/assets/img/brand/cab-it-c-symbol-app-v7.png';
$title = 'Un exemplu cu ghilimele „test” și simbolul & pentru știri';
$entry = [
    'state'=>'scheduled','indexable'=>true,'publish_at'=>$at,'slug'=>$slug,
    'record'=>['title'=>$title, 'date_published'=>$date, 'updated_at'=>'2027-01-03T10:00:00+02:00',
               'cover_image'=>$cover],
    'sitemap'=>'<url><loc>'.$url.'</loc><lastmod>'.$date.'</lastmod></url>',
    'search'=>['url'=>$url],
];

foreach ([$entry, ['state'=>'draft']+$entry, ['state'=>'deleted']+$entry, ['indexable'=>false]+$entry] as $i=>$post) {
    $time = $i === 0 ? $at-1 : $at+1;
    foreach ([true,false] as $recent) {
        $xml = cms_news_sitemap($recent, [$post], $time);
        news_expect(!str_contains($xml, $url) && !str_contains($xml, $cover), 'No page or image for excluded entry '.$i.' in '.($recent?'News':'archive'));
    }
}
foreach ([$at,$at+172799,$at+172800] as $time) {
    $doc = simplexml_load_string(cms_news_sitemap(true, [$entry], $time));
    if ($doc===false) throw new RuntimeException('Invalid XML');
    $doc->registerXPathNamespace('news','http://www.google.com/schemas/sitemap-news/0.9');
    $doc->registerXPathNamespace('image','http://www.google.com/schemas/sitemap-image/1.1');
    $recent = $time<$at+172800;
    news_expect(count($doc->xpath('//news:news')) === (int)$recent, 'Age computed in elapsed seconds at '.($time-$at));
    if ($recent) {
        news_expect((string)$doc->xpath('//news:title')[0] === $title,'News headline survives XML escaping');
        news_expect((string)$doc->xpath('//news:publication_date')[0] === $date,'Original publication time and offset');
        news_expect((string)$doc->xpath('//image:loc')[0] === 'https://cab-it.ro'.$cover, 'The same cover is linked');
    }
    news_expect(str_contains(cms_news_sitemap(false,[$entry],$time), $url), 'Archive retains published news');
}
$entry['record']['updated_at'] = '2027-03-28T15:15:00+03:00';
$edit = strtotime($entry['record']['updated_at']);
$changedXml = cms_news_sitemap(true,[$entry],$edit);
news_expect(str_contains($changedXml,'<news:publication_date>'.$date.'</news:publication_date>') &&
    str_contains($changedXml,'<lastmod>'.$entry['record']['updated_at'].'</lastmod>'),'An edit only changes lastmod');
news_expect(!str_contains(cms_news_sitemap(true,[$entry],$at+172801),$url),'An edit does not re-enter News');
$xml = cms_news_map_index([$entry],$at+172801);
news_expect(str_contains($xml,gmdate('Y-m-d\TH:i:s\Z',$at+172800)) && str_contains($xml,gmdate('Y-m-d\TH:i:s\Z',$edit)),
    'Index timestamps reflect expiry in the rolling map and edits in the archive');
foreach (['', '/uploads/../storage/a.jpg','//example.org/file.webp','/assets/missing-cover.jpg'] as $image) {
    $entry['record']['cover_image']=$image;
    news_expect(cms_news_map_cover($entry)==='', 'No invented or unsafe image reference');
}

$manualItem = $entry['record']+['slug'=>'calendar-stiri-test','state'=>'scheduled','seo_title'=>'Variantă SEO',
    'seo_metadata'=>json_encode(['kind'=>'news','author'=>['name'=>'Redacția CAB-IT Expert'],
        'sources'=>['https://example.org/'],'image_alt'=>'Vizual editorial'])];
$report = cms_news_readiness($manualItem,$at-1);
news_expect($report['news_sitemap']['window']==='scheduled' && $report['news_sitemap']['from']===$date &&
    $report['news_sitemap']['until_exclusive']==='2027-03-30T00:15:00+03:00','API returns the Bucharest calendar including daylight saving');
news_expect(cms_news_readiness($manualItem,$at)['news_sitemap']['window']==='active','Public exactly on time');
news_expect(cms_news_readiness($manualItem,$at+172800)['news_sitemap']['window']==='archive','Archive at the 48 hour boundary');
news_expect(cms_news_readiness(['state'=>'draft']+$manualItem,$at)['news_sitemap']['from']===null,'Draft has no public date window');
news_expect(cms_news_readiness(['indexable'=>false]+$manualItem,$at)['news_sitemap']['window']==='noindex','API explains exclusion');
news_expect(!empty($report['editorial_notes']) && !$report['large_image'],'API warns for missing images');
$manualItem['slug']='shopify-payments-alaturi-procesator-tert-checkout';
$manualItem['cover_image']='/uploads/news/decembrie-2026-lot2/shopify-brand.svg';
$resolved = cms_news_archive_photo($manualItem);
news_expect(str_ends_with($resolved['cover_image'],'plata-online-card.webp') && $resolved['date_published']===$date,'Legacy logo replacement preserves time');
$manualItem['cover_image']=$cover;
news_expect(cms_news_archive_photo($manualItem)===$manualItem,'An editor’s new cover always wins');
$manualItem['content']='<p>Exemplu de text pentru verificarea paginii.</p>';
$manualItem['excerpt']='Descriere exemplu';
$manualItem['meta_description']='Descriere exemplu';
$render=cms_article_page($manualItem);
$doc=new DOMDocument();
@$doc->loadHTML('<?xml encoding="utf-8" ?>'.$render);
$xpath=new DOMXPath($doc);
$story=json_decode($xpath->evaluate("string(//script[@type='application/ld+json'])"),true,512,JSON_THROW_ON_ERROR)['@graph'][0];
news_expect($story['headline']===$title && $xpath->evaluate("string(//title)")===$title &&
    $xpath->evaluate("string(//h1)")===$title && $xpath->evaluate("string(//meta[@property='og:title']/@content)")===$title,
    'Headline, title, social preview and NewsArticle match without changing stored SEO fields');
news_expect($story['isAccessibleForFree']===true && $xpath->evaluate("string(//a[@rel='author'])")===$story['author']['name'] &&
    $story['publisher']['publishingPrinciples']==='https://cab-it.ro/stiri/politica-editoriala/', 'Author and editorial policy match visible attribution');
