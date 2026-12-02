<?php
declare(strict_types=1);

/** Select an existing editorial asset when an article has no assigned cover. */
function cabit_editorial_cover(string $root, string $slug, string $title): ?array
{
    if (!preg_match('~^[a-z0-9][a-z0-9-]*$~D', $slug)) {
        return null;
    }
    static $filesByRoot = [];
    if (!isset($filesByRoot[$root])) {
        $files = [];
        foreach (glob($root . '/assets/img/blog/*/*.webp') ?: [] as $file) {
            $files[pathinfo($file, PATHINFO_FILENAME)] ??= substr($file, strlen($root));
        }
        $filesByRoot[$root] = $files;
    }
    if (isset($filesByRoot[$root][$slug])) {
        return ['image' => $filesByRoot[$root][$slug], 'alt' => 'Coperta ghidului „' . $title . '”'];
    }
    $selected = [
        'automatizare-comenzi-email-erp' => 'pregatire-comanda',
        'automatizare-preluare-facturi-furnizori' => 'documente-oferta',
        'automatizare-verificare-factura-comanda-receptie' => 'analiza-raport',
        'automatizare-deconturi-cheltuieli-aprobare' => 'analiza-costuri',
        'automatizare-clasificare-documente-dosare' => 'formulare-digitale',
        'automatizare-colectare-documente-contabilitate' => 'deviz-partial',
        'automatizare-comparare-oferte-furnizori' => 'lista-pret-b2b',
        'automatizare-cereri-interne-achizitie' => 'formular-telefon',
    ];
    $photo = $selected[$slug] ?? null;
    if ($photo === null) {
        $photo = match (true) {
            (bool) preg_match('/restaurant|catering|cafenea|cofetarie|meniu/', $slug) => 'meniu-restaurant',
            (bool) preg_match('/programar|calendar|rezervar|inchirier/', $slug) => 'programari-calendar',
            (bool) preg_match('/reparati|electronice|atelier|mentenanta-echipament/', $slug) => 'atelier-tehnic',
            (bool) preg_match('/mobila|materiale-de-constructii|amenajar|finisaj/', $slug) => 'mostre-finisaje',
            (bool) preg_match('/checkout|plata|plati|card-bancar/', $slug) => 'plata-online-card',
            (bool) preg_match('/curier|livrar|depozit|colet|logistica|retur/', $slug) => 'ambalare-curier',
            (bool) preg_match('/magazin|produs|produse|catalog|comanda|comenzi|ecommerce/', $slug) => 'pregatire-comanda',
            (bool) preg_match('/pret|cost|buget|contabili|factur|tarif/', $slug) => 'analiza-costuri',
            (bool) preg_match('/ofert|document|contract|achizit|b2b/', $slug) => 'documente-oferta',
            (bool) preg_match('/formular|automatizar|integrare|aplicat|crm|flux/', $slug) => 'formulare-digitale',
            (bool) preg_match('/chat|conversat|whatsapp|suport|social-media/', $slug) => 'conversatii-telefon',
            (bool) preg_match('/google-ads|reclame|campanii|promovar|marketing/', $slug) => 'raport-campanii',
            (bool) preg_match('/analytics|trafic|conversi|masur|raport/', $slug) => 'analiza-raport',
            (bool) preg_match('/local|maps|google-business|mobil|telefon/', $slug) => 'telefon-cautare',
            (bool) preg_match('/hosting|server|domeniu|migrare|cod|platforma/', $slug) => 'predare-cod',
            (bool) preg_match('/site|design|pagina|figma/', $slug) => 'proiectare-prototip',
            default => 'analiza-digitala',
        };
    }
    $alt = [
        'pregatire-comanda' => 'Produse pregătite într-o cutie pentru expediere',
        'documente-oferta' => 'Laptop și documente pe masa de lucru',
        'analiza-raport' => 'Documente de lucru și indicatori pentru analiza unui raport',
        'analiza-costuri' => 'Calcularea costurilor pe baza unui document financiar',
        'formulare-digitale' => 'Telefon și laptop folosite pentru procesarea informațiilor',
        'deviz-partial' => 'Ilustrație cu trei poziții de deviz și simboluri de aprobare',
        'lista-pret-b2b' => 'Ilustrație a exportului unei liste de prețuri pentru firme',
        'formular-telefon' => 'Persoană care completează informații pe telefon',
        'meniu-restaurant' => 'Tacâmuri și pahare pe o masă pregătită în restaurant',
        'programari-calendar' => 'Calendar, telefon și laptop folosite pentru planificare',
        'atelier-tehnic' => 'Placă de circuit și instrumente pe un banc de lucru',
        'mostre-finisaje' => 'Mostre de material textil în mai multe nuanțe',
        'plata-online-card' => 'Telefon și card folosite pentru o plată online',
        'ambalare-curier' => 'Ambalarea unui produs pentru livrare',
        'conversatii-telefon' => 'Persoană care scrie un mesaj pe telefon',
        'raport-campanii' => 'Analiza rezultatelor unei campanii la birou',
        'telefon-cautare' => 'Persoană care consultă un telefon mobil',
        'predare-cod' => 'Cod sursă afișat pe ecranul unui laptop',
        'proiectare-prototip' => 'Laptop, documente și schițe pentru proiectare',
        'analiza-digitala' => 'Tablou de bord cu indicatori afișat pe laptop',
    ];
    $path = '/assets/img/blog/editorial-december-2026/' . $photo . '.webp';
    return is_file($root . $path) ? ['image' => $path, 'alt' => $alt[$photo]] : null;
}

function cabit_article_with_editorial_cover(array $article, string $root): array
{
    if((json_decode((string)($article['seo_metadata']??'{}'),true)['kind']??'')==='news'){require_once __DIR__.'/news.php';return cabit_article_category_cover($article,cms_news_db());}
    $article=cabit_article_category_cover($article);
    if (trim((string) ($article['cover_image'] ?? '')) !== '') {
        return $article;
    }
    $cover = cabit_editorial_cover($root, (string) $article['slug'], (string) $article['title']);
    if ($cover !== null) {
        $article['cover_image'] = ltrim($cover['image'], '/');
        $meta = json_decode((string) ($article['seo_metadata'] ?? '{}'), true) ?: [];
        $meta['image_alt'] = $cover['alt'];
        $article['seo_metadata'] = json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
    return $article;
}

/** An explicit article cover always takes precedence over its category default. */
function cabit_article_category_cover(array $article,?PDO $db=null): array
{
    if(trim((string)($article['cover_image']??''))!=='')return $article;
    $meta=json_decode((string)($article['seo_metadata']??'{}'),true)?:[];$name=$meta['cluster']??'';
    if($name==='')return $article;
    try{
        if(!$db){
            if(!defined('CABIT_DATABASE_PATH'))require_once __DIR__.'/config.php';
            if(!is_file(CABIT_DATABASE_PATH))return $article;
            static $defaults=null;
            if($defaults===null){
                $reader=new PDO('sqlite:'.CABIT_DATABASE_PATH,null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
                $defaults=$reader->query("SELECT name,default_image FROM article_categories WHERE default_image<>''")->fetchAll(PDO::FETCH_KEY_PAIR);
            }
            if(isset($defaults[$name]))$article['cover_image']=$defaults[$name];
            return $article;
        }
        $q=$db->prepare('SELECT default_image FROM article_categories WHERE name=?');$q->execute([$name]);$image=$q->fetchColumn();
        if(is_string($image)&&$image!=='')$article['cover_image']=$image;
    }catch(PDOException $e){/* Existing installations may not have opened the new category manager yet. */}
    return $article;
}
