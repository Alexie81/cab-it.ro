<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../cabit-cms/commercial-resources.php';
require_once __DIR__.'/../cabit-cms/resource-library.php';

function esc(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
$base = 'https://cab-it.ro';
$tips = [
    'buget-seo'=>'Compară abonamentul și costul implementării pentru aceeași perioadă.',
    'oferta-website'=>'Pune două propuneri una lângă alta, de la texte până la predarea site-ului.',
    'seo-local'=>'Verifică de pe telefon adresa, traseul până la intrare și numărul de apel.',
    'control-ga4'=>'Testează ce se înregistrează la eroare, confirmare și reîncărcare.',
    'cereri-crm'=>'Urmărește ce se întâmplă cu o cerere dacă legătura cu CRM-ul se întrerupe.',
    'migrare-site'=>'Păstrează destinația promisă pentru fiecare pagină care aduce vizitatori.',
    'cost-campanie'=>'Împarte bugetul total la solicitările pe care le poți onora.',
];
foreach (cabit_resource_pages() as $path=>$item) {
    $slug = basename($path);
    $video = isset($item['id']);
    $url = $base.$path;
    $media = '/assets/demonstratii/'.$slug;
    $cover = $base.($video ? $media.'.jpg' : '/assets/img/brand/cab-it-expert-preview-v1.jpg');
    $name = $item['title'];
    $description = $item['summary'];
    $crumbs = [['Acasă','/'],['Resurse','/resurse/']];
    if ($video) $crumbs[] = [$name,$path];
    $breadcrumb = ['@type'=>'BreadcrumbList', 'itemListElement'=>[]];
    foreach ($crumbs as $i=>[$label,$href]) {
        $breadcrumb['itemListElement'][] = ['@type'=>'ListItem','position'=>$i+1,'name'=>$label,'item'=>$base.$href];
    }
    $main = ['@type'=>'ItemList','itemListElement'=>[]];
    foreach (cabit_demos() as $key=>$v) $main['itemListElement'][] = [
        '@type'=>'ListItem','position'=>count($main['itemListElement'])+1,'name'=>$v['title'],'url'=>$base.'/resurse/'.$key.'/'
    ];
    if ($video) {
        $main = ['@type'=>'VideoObject','@id'=>$url.'#video','name'=>$name,'description'=>$description,
            'contentUrl'=>$base.$media.'.mp4','sameAs'=>$item['youtube'],'thumbnailUrl'=>[$cover],'inLanguage'=>'ro',
            'uploadDate'=>'2026-12-31','duration'=>'PT25S','publisher'=>['@id'=>$base.'/#organization']];
    }
    $schema = ['@context'=>'https://schema.org','@graph'=>[
        ['@type'=>$video?'WebPage':'CollectionPage','name'=>$name,'url'=>$url,'inLanguage'=>'ro-RO',
         'description'=>$description,'mainEntity'=>$main,'breadcrumb'=>$breadcrumb],
        ['@type'=>'Organization','@id'=>$base.'/#organization','name'=>'CAB-IT Expert','url'=>$base.'/'],
    ]];
    ob_start();
?>
<!doctype html>
<html lang="ro-RO">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?=esc($name)?> | CAB-IT Expert</title>
  <meta name="description" content="<?=esc($description)?>">
  <meta name="robots" content="index,follow,max-image-preview:large,max-video-preview:-1">
  <link rel="canonical" href="<?=$url?>">
  <meta property="og:url" content="<?=$url?>">
  <meta property="og:locale" content="ro_RO">
  <meta property="og:type" content="<?=$video?'video.other':'website'?>">
  <meta property="og:title" content="<?=esc($name)?>">
  <meta property="og:description" content="<?=esc($description)?>">
  <meta property="og:image" content="<?=$cover?>">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="icon" type="image/png" href="/assets/img/brand/favicon-48.png">
  <link rel="stylesheet" href="/assets/css/site.min.css?v=20260819-4">
  <link rel="stylesheet" href="/assets/css/cabit-next.min.css?v=20260926-17">
  <link rel="stylesheet" href="/assets/css/cab-lab.css?v=2">
  <script type="application/ld+json"><?=json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_THROW_ON_ERROR)?></script>
</head>
<body class="cabit-theme-2026 cabit-inner-page">
<main class="lab" id="continut">
  <nav aria-label="Navigare ierarhică"><a href="/">Acasă</a> / <?php if ($video): ?><a href="/resurse/">Resurse</a> / <?=esc($item['topic'])?><?php else: ?>Resurse<?php endif; ?></nav>
<?php if (!$video): ?>
  <header class="lab-intro">
    <div><small>CAB-IT Expert · Resurse gratuite</small>
    <h1>Ce merită verificat <em>înainte să semnezi?</em></h1>
    <p>Compară două oferte, verifică ce primești pentru bugetul de SEO sau testează cum ar funcționa o automatizare. Fără cont și fără formular.</p>
    <a class="lab-primary" href="#fise">Alege o fișă de lucru ↓</a></div>
    <aside><small>Exemplu · Buget SEO pe trei luni</small>
    <h2>Cât costă oferta mai ieftină?</h2>
    <dl><div><dt>900 × 3 + 1.200 lei implementare</dt><dd>3.900 lei</dd></div>
    <div><dt>1.200 × 3 cu implementare inclusă</dt><dd>3.600 lei</dd></div></dl>
    <p>A doua ofertă economisește 300 lei dacă include aceleași lucrări. Sumele sunt fictive, fără TVA.</p>
    <a download href="/assets/cab-it-buget-seo.csv">Descarcă exemplul CSV ↓</a></aside>
  </header>
<?php else: ?>
  <h1><?=esc($name)?></h1>
  <div class="lab-stage">
    <div><video controls playsinline preload="none" width="1600" height="900" poster="<?=$media?>.jpg" aria-label="<?=esc($name)?>" src="<?=$media?>.mp4"><a href="<?=$media?>.mp4">Descarcă demonstrația MP4</a></video>
    <p class="lab-note">25 de secunde · Simulare cu date fictive · <a href="#explicatie">Citește pașii</a> · <a href="<?=esc($item['youtube'])?>" rel="noreferrer">Vezi pe YouTube</a></p></div>
    <section class="lab-test" data-lab="<?=$item['id']?>" hidden>
      <small>Încearcă aici · Date fictive</small><h2><?=esc($item['exercise'])?></h2>
<?php if ($item['id']==='excel'): ?>
      <label>Suma în lei <input type="number" step="0.01" value="210" min="0" max="9999" required inputmode="decimal"></label>
      <table><caption>Exemplu de reconciliere</caption><thead><tr><th>ID</th><th>Comandă</th><th>Încasat</th><th>Rezultat</th></tr></thead><tbody></tbody></table>
<?php elseif ($item['id']==='crm'): ?>
      <dl><div><dt>Comenzi în CRM</dt><dd data-total>0</dd></div><div><dt>Piese în stoc</dt><dd data-stock>1</dd></div><div><dt>Retururi</dt><dd data-back>0</dd></div></dl>
      <button type="button" data-action="send">Trimite C101</button>
      <button type="button" data-action="return" disabled>Confirmă returul</button>
<?php else: ?>
      <label>Serviciu <select><option value="30">Tuns · 30 min</option><option value="75">Tuns și coafat · 75 min</option></select></label>
      <div><button type="button" data-time="16:30">16:30</button> <button type="button" data-time="18:00">18:00</button></div>
      <button type="button" data-action="save" disabled>Confirmă în simulare</button>
<?php endif; ?>
      <p role="status" aria-live="polite"><?=$item['id']==='crm'?'O piesă disponibilă. Nicio comandă.':''?></p>
      <button type="button" data-action="reset">Reia testul</button>
    </section>
  </div>
  <section class="lab-copy" id="explicatie">
    <small>Cum verifici rezultatul</small><h2><?=esc($item['exercise'])?></h2>
    <ol><?php foreach ($item['steps'] as $step): ?><li><?=esc($step)?></li><?php endforeach; ?></ol>
<?php if ($item['id']==='excel'): ?>
    <p><a download href="/assets/demonstratii/comenzi-incasari.txt">Descarcă datele pentru Excel (TXT cu tabulatoare) ↓</a></p>
    <p>Copiază textul în celula A1. Dacă Excel folosește denumirile în engleză și separatorul punct și virgulă, scrie în F2 <code>=COUNTIF($D$2:$D$5;A2)</code>. În G2 folosește <code>=IF(F2=1;SUMIF($D$2:$D$5;A2;$E$2:$E$5)-B2;"Verifică")</code>. Copiază formulele până la rândul 5. Pentru C102 vei obține −30. Dacă Excel cere virgulă, schimbă separatorul argumentelor.</p>
<?php elseif ($item['id']==='crm'): ?>
    <p><a download href="/assets/cab-it-cereri-crm.csv">Descarcă fișa de test CRM (CSV) ↓</a></p>
<?php else: ?>
    <p>Funcțiile <code>bookingAvailability</code> și <code>createBooking</code> permit conectarea la agenda firmei. <a href="https://ai.cab-it.ro/ro/documentatie/sdk-node-js">Consultă documentația CAB AI pentru Node.js</a>.</p>
<?php endif; ?>
    <p><a href="<?=esc($item['related'])?>"><?=esc($item['label'])?> →</a></p>
    <a class="lab-primary" href="/contact/?serviciu=<?=$item['form']?>#formular"><?=esc($item['action'])?> →</a>
  </section>
<?php endif; ?>
  <section>
    <small>Video · 25 secunde fiecare</small><h2><?=$video?'Încearcă și celelalte teste':'Trei probleme pe care le poți reproduce'?></h2>
    <div class="lab-videos">
<?php foreach (cabit_demos() as $key=>$v): if ($slug===$key) continue; ?>
      <a href="/resurse/<?=$key?>/"><img src="/assets/demonstratii/<?=$key?>.jpg" alt="" width="1600" height="900" loading="lazy"><strong><?=esc($v['title'])?></strong><span>Vezi testul →</span></a>
<?php endforeach; ?>
    </div>
  </section>
<?php if (!$video): ?>
  <section id="fise"><small>Pentru Excel și Google Sheets</small><h2>Fișe de lucru pentru firme</h2>
    <p>Deschide fișierul CSV în UTF-8, cu separatorul punct și virgulă. Înlocuiește exemplele cu datele tale, pe dispozitivul tău.</p>
<?php foreach ($tips as $id=>$hint): [$label,$target,$cta]=cabit_public_templates()[$id]; ?>
    <article id="<?=$id?>"><div><h3><?=esc($label)?></h3><p><?=esc($hint)?></p><a href="<?=$target?>"><?=esc($cta)?> →</a></div>
    <a class="lab-download" download aria-label="Descarcă <?=esc($label)?> în format CSV" href="<?=cabit_template_url($id)?>">CSV ↓</a></article>
<?php endforeach; ?>
  </section>
  <section class="lab-copy"><h2>Vrei să folosești o fișă într-un curs sau într-un articol?</h2>
    <p>Trimite cititorilor pagina cu exemplul care îi ajută. Dacă vrei să incluzi un test într-un curs, scrie-ne la office@cab-it.ro și spune-ne ce situație vrei să reproduci.</p>
    <a href="/portofoliu/">Vezi proiectele CAB-IT Expert →</a>
  </section>
<?php else: ?><a href="/resurse/#fise">Toate fișele de lucru gratuite →</a>
<?php endif; ?>
  <p class="lab-note"><label><input id="lab-measure" type="checkbox" autocomplete="off"> Permit măsurarea interacțiunilor pe această pagină cu Google Analytics. Pot debifa oricând.</label> <a href="/politica-de-confidentialitate/">Confidențialitate</a></p>
</main>
<script src="/assets/js/cab-lab-consent.js?v=1"></script>
<script src="/assets/js/site-enhancements.js?v=20260819-4"></script>
<script defer src="/assets/js/cabit-next.min.js?v=20260927-1"></script>
<script defer src="/assets/js/cab-resource-events.js?v=2"></script>
<?php if ($video): ?><script defer src="/assets/js/cab-lab.js?v=1"></script>
<?php endif; ?></body></html>
<?php
    $dir = dirname(__DIR__).$path;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException($dir);
    if (!file_put_contents($dir.'index.html',ob_get_clean())) throw new RuntimeException($path);
}
