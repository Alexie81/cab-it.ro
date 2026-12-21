<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__.'/../cabit-cms/bootstrap.php';
require_once __DIR__.'/../cabit-cms/article-writer.php';

$current = ['q'=>'Ce include oferta?', 'a'=>'Proiectare & testare pe mobil.'];
$old = [
    'slug'=>'ghid-de-test', 'state'=>'published', 'date_published'=>'2026-03-01T10:00:00+02:00',
    'seo_metadata'=>json_encode(['city'=>'Iași', 'faqs'=>[
        ['q'=>'Prețul de pornire?', 'a'=>'Oferta expirată.'],
        $current,
        ['q'=>$current['q'], 'a'=>'Alt răspuns în ediția veche.'],
        ['q'=>'Întrebare retrasă?', 'a'=>$current['a']],
        ['q'=>'', 'a'=>''], null,
    ]], JSON_THROW_ON_ERROR),
];
$input = [
    'state'=>'published', 'title'=>'Ghid de test pentru articole revizuite',
    'content'=>'<p>Oferta se stabilește după verificarea proiectului.</p>'
        .'<details><summary>Ce include oferta?</summary><p>Proiectare &amp; <strong>testare</strong> pe mobil.</p></details>',
];
$verified = cms_writer_normalize($input, $old);
$meta = cms_article_metadata($verified);
if ($meta['faqs'] !== [$current] || $meta['city'] !== 'Iași') {
    throw new RuntimeException('Unexpected FAQ selection or unrelated metadata changed.');
}
$input['content'] = '<p>Ghidul explică acum doar cum se estimează un proiect pentru mobil.</p>';
$revised = cms_writer_normalize($input, $verified);
if (cms_article_metadata($revised)['faqs'] !== []) throw new RuntimeException('Obsolete FAQ survived a rewrite.');
echo "FAQ updates, formatting and extended metadata OK\n";
