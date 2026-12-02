<?php declare(strict_types=1);
$list=$portfolioList;$filters=$list['filters'];
$articleDate=static fn(int $at,string $format)=>(new DateTimeImmutable('@'.$at))->setTimezone(new DateTimeZone('Europe/Bucharest'))->format($format);
?>
<section class="article-library" data-article-library aria-label="Biblioteca de proiecte">
  <nav class="article-tabs" data-article-tabs aria-label="Starea proiectelor">
    <?php foreach(['published'=>['Publicate','globe'],'scheduled'=>['Programate','calendar'],'draft'=>['Ciorne','edit'],'all'=>['Toate proiectele','portfolio']] as $state=>[$label,$icon]): ?>
      <a href="<?= cms_e(cms_portfolio_url($list,['status'=>$state,'q'=>'','page'=>1])) ?>" data-article-nav class="article-tab <?= $filters['status']===$state?'is-active':'' ?>" <?= $filters['status']===$state?'aria-current="true"':'' ?>><span class="article-tab-icon"><?= admin_icon($icon) ?></span><span><?= $label ?><strong><?= number_format($list['counts'][$state],0,',','.') ?></strong></span><i aria-hidden="true"></i></a>
    <?php endforeach; ?>
  </nav>
  <div class="article-surface">
    <form class="article-filters" method="get" role="search" aria-label="Caută și filtrează proiectele" data-article-filters>
      <input type="hidden" name="section" value="portfolio"><input type="hidden" name="status" value="<?= cms_e($filters['status']) ?>"><input type="hidden" name="per_page" value="<?= $list['per_page'] ?>">
      <label class="article-search"><?= admin_icon('search') ?><span><span>Caută în bibliotecă</span><input type="search" name="q" value="<?= cms_e($filters['q']) ?>" placeholder="De exemplu, magazine online sau automatizări" maxlength="160" autocomplete="off"></span><button type="submit" aria-label="Caută proiecte" title="Caută proiecte"><?= admin_icon('chevron') ?></button></label>
      <div class="article-filter-grid">
        <label><span><?= admin_icon('categories') ?>Categorie</span><select name="category_id"><option value="">Toate categoriile</option><?php foreach($portfolioCategories as $category): ?><option value="<?= $category['id'] ?>" <?= (int)$category['id']===$filters['category_id']?'selected':'' ?>><?= cms_e($category['name']) ?></option><?php endforeach; ?></select></label>
        <label><span><?= admin_icon('calendar') ?>Publicare</span><select name="period"><?php foreach(['all'=>'Toată perioada','today'=>'Astăzi','7'=>'Ultimele 7 zile','30'=>'Ultimele 30 de zile','custom'=>'Interval ales'] as $value=>$label): ?><option value="<?= $value ?>" <?= $value===$filters['period']?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
        <label><span><?= admin_icon('chart') ?>Ordine</span><select name="sort"><?php foreach(['newest'=>($filters['status']==='scheduled'?'Următoarele publicări':'Cele mai recente'),'oldest'=>'Data crescător','relevance'=>'Relevanță','title'=>'Titlu A–Z'] as $value=>$label): ?><option value="<?= $value ?>" <?= $value===$filters['sort']?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
      </div>
      <div class="article-date-range" data-article-dates <?= $filters['period']==='custom'?'':'hidden' ?>><label>De la<input type="date" name="from" value="<?= cms_e($filters['from']) ?>"></label><label>Până la<input type="date" name="until" value="<?= cms_e($filters['until']) ?>"></label></div>
      <noscript><button type="submit">Aplică filtrele</button></noscript>
    </form>
    <div data-article-results class="article-results" aria-busy="false">
      <div class="article-list-heading"><p role="status" aria-live="polite"><strong><?= number_format($list['total'],0,',','.') ?></strong> <?= $list['total']===1?'proiect':'proiecte' ?><?= $filters['q']!==''?' · rezultate pentru „'.cms_e($filters['q']).'”':'' ?></p><a href="?section=portfolio" data-article-nav class="article-reset"><?= admin_icon('close') ?><span>Resetează</span></a></div>
      <table class="article-table"><caption class="cms-sr">Proiecte și calendarul de publicare. Datele sunt afișate în ora României.</caption><thead><tr><th scope="col"><?= admin_icon('portfolio') ?>Proiect</th><th scope="col">Stare</th><th scope="col"><?= admin_icon('calendar') ?>Publicare</th><th scope="col"><span class="cms-sr">Acțiuni</span></th></tr></thead><tbody>
        <?php foreach($list['rows'] as $row): $scheduled=$row['status']==='scheduled';$draft=$row['status']==='draft';$url=($scheduled||$draft)?'portfolio-api.php?preview=1&id='.$row['id']:$base.'/portofoliu/'.$row['slug'].'/'; ?>
          <tr class="article-row">
            <td class="article-identity"><span class="article-document <?= $scheduled?'is-scheduled':'' ?>" aria-hidden="true"><?php if($row['cover_image']): ?><img src="<?= cms_e($row['cover_image']) ?>" alt="" loading="lazy"><?php else: ?><?= admin_icon('portfolio') ?><?php endif; ?></span><div><span class="article-topic"><?= cms_e($row['category_label']?:'Fără categorie') ?></span><strong><?= cms_e($row['title']) ?></strong><small>/portofoliu/<?= cms_e($row['slug']) ?>/</small></div></td>
            <td class="article-state-cell"><span class="article-state <?= $draft?'is-draft':($scheduled?'is-scheduled':'') ?>"><?= admin_icon($draft?'edit':($scheduled?'calendar':'globe')) ?><?= $draft?'Ciornă':($scheduled?'Programat':'Publicat') ?></span></td>
            <td class="article-date"><time datetime="<?= cms_e($scheduled?$articleDate((int)$row['publish_at'],'c'):$row['date_added']) ?>"><?= cms_e($scheduled?$articleDate((int)$row['publish_at'],'d.m.Y'):date('d.m.Y',strtotime($row['date_added']))) ?></time><small><?= $scheduled?$articleDate((int)$row['publish_at'],'H:i'):$row['image_count'].' imagini' ?></small></td>
            <td class="article-actions"><div class="article-action-group">
              <button type="button" data-article-stats="<?= cms_e($row['slug']) ?>" aria-label="<?= cms_e('Statistici: '.$row['title']) ?>" title="Statisticile proiectului"><?= admin_icon('chart') ?></button>
              <a href="<?= cms_e($url) ?>" target="_blank" rel="noopener" aria-label="<?= cms_e(($scheduled?'Previzualizează: ':'Vezi pe site: ').$row['title']) ?>" title="<?= $scheduled?'Previzualizează':'Vezi pe site' ?>"><?= admin_icon($scheduled?'eye':'external') ?></a>
              <a href="?section=portfolio&amp;edit=<?= (int)$row['id'] ?>" data-writer-edit="<?= cms_e($row['slug']) ?>" aria-label="<?= cms_e('Editează: '.$row['title']) ?>" title="Editează proiectul"><?= admin_icon('edit') ?></a>
              <button type="button" class="is-danger" data-writer-delete="<?= cms_e($row['slug']) ?>" aria-label="<?= cms_e('Șterge: '.$row['title']) ?>" title="Șterge proiectul"><?= admin_icon('trash') ?></button>
            </div></td>
          </tr>
        <?php endforeach; ?>
      </tbody></table>
      <?php if(!$list['rows']): ?><div class="article-empty"><?= admin_icon('search') ?><h2>Niciun proiect găsit.</h2><p>Încearcă alt subiect, alt interval sau caută doar câteva cuvinte.</p><a href="?section=portfolio&status=all" data-article-nav>Vezi toate proiectele <?= admin_icon('chevron') ?></a></div><?php endif; ?>
      <footer class="article-pagination"><label>Pe pagină<select name="per_page" data-article-page-size aria-label="Proiecte pe pagină"><?php foreach([10,20,50] as $n): ?><option <?= $n===$list['per_page']?'selected':'' ?>><?= $n ?></option><?php endforeach; ?></select></label><span><?= $list['total']?($list['page']-1)*$list['per_page']+1:0 ?>–<?= min($list['total'],$list['page']*$list['per_page']) ?> din <?= number_format($list['total'],0,',','.') ?></span><nav aria-label="Paginarea proiectelor"><a href="<?= cms_e(cms_portfolio_url($list,['page'=>max(1,$list['page']-1)])) ?>" data-article-nav aria-label="Pagina precedentă" aria-disabled="<?= $list['page']===1?'true':'false' ?>"><?= admin_icon('chevron') ?></a><span><?= $list['page'] ?> / <?= $list['pages'] ?></span><a href="<?= cms_e(cms_portfolio_url($list,['page'=>min($list['pages'],$list['page']+1)])) ?>" data-article-nav aria-label="Pagina următoare" aria-disabled="<?= $list['page']===$list['pages']?'true':'false' ?>"><?= admin_icon('chevron') ?></a></nav></footer>
    </div>
    <p class="article-feedback" data-article-feedback role="alert" hidden></p>
  </div>
</section>
