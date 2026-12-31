<?php
declare(strict_types=1);
require_once __DIR__.'/news.php';require_once __DIR__.'/articles-list.php';
$articleList=cms_articles_list(cms_article_library(cms_news_db(),cabit_editorial_schedule(CABIT_NEWS_DIR)),$_GET);$articleList['section']='news';
?>
<header class="article-heading"><div><span class="article-app-icon" aria-hidden="true"><?= admin_icon('news') ?></span><div><h1>Știri<span>.</span></h1><p>Actualitate, context și surse. În fiecare zi.</p></div></div><div class="writer-list-actions"><button type="button" data-writer-categories aria-label="Gestionează categoriile știrilor" title="Categorii știri"><?= admin_icon('categories') ?></button><a href="?section=news&new=1" data-writer-new aria-label="Știre nouă" title="Știre nouă"><?= admin_icon('plus') ?></a></div></header>
<?php
ob_start();require __DIR__.'/article-editor-view.php';require __DIR__.'/articles-view.php';$view=ob_get_clean();
$view=strtr($view,['section=articles'=>'section=news','value="articles"'=>'value="news"','article-editor-api.php'=>'news-editor-api.php','/blog/'=>'/stiri/','› blog'=>'› stiri','BlogPosting'=>'NewsArticle','Toate articolele'=>'Toate știrile','toate articolele'=>'toate știrile','articolelor'=>'știrilor','articolului'=>'știrii','Articole'=>'Știri','articole'=>'știri','Articol'=>'Știre','articol'=>'știre','Un știre nou.'=>'O știre nouă.','Niciun știre găsit.'=>'Nicio știre găsită.','blogul'=>'secțiunea de știri','Ghid CAB-IT Expert'=>'Tehnologie']);
$view=strtr($view,['Un știre nou.'=>'O știre nouă.','Niciun știre găsit.'=>'Nicio știre găsită.','Știre nou<'=>'Știre nouă<','știre nou.'=>'știre nouă.','Știrea tău'=>'Știrea ta','știreul'=>'știrea','Știreul'=>'Știrea']);
$fields='<div class="writer-setting-grid"><label>Autor<input name="author_name" maxlength="120" value="Alexie Popescu" autocomplete="name"></label><div class="writer-note">Autorul apare public, împreună cu data și ora publicării.</div></div><label>Surse · o adresă HTTPS pe rând<textarea name="sources" rows="3" placeholder="https://…"></textarea><small>Include documentele, anunțurile și informațiile originale pe care se bazează știrea.</small></label><p class="writer-note" data-news-image-note>Discover: alege o copertă relevantă de minimum 1.200 px lățime, ideal 16:9. Evită titlurile înșelătoare și imaginile folosite fără drept.</p>';
$view=str_replace('<label>Rezumat scurt',$fields.'<label>Rezumat scurt',$view);
$view=str_replace('<label>Titlu SEO<input', '<p class="writer-note">Pentru Google News, titlul principal apare și în fila browserului, în linkurile din Știri și în sitemap. Câmpul SEO separat rămâne salvat în CMS.</p><label>Titlu SEO<input', $view);
$view=str_replace('<p class="writer-note" data-news-image-note>', '<p class="writer-note">Știrile cu indexare activă intră în sitemapul News la publicare și rămân acolo 48 de ore. Verifică sursele, autorul și titlul înainte de programare.</p><p class="writer-note" data-news-image-note>', $view);
$view=str_replace('Sitemap, RSS și date structurate','Sitemap News, RSS și date structurate',$view);
echo $view;
?>
