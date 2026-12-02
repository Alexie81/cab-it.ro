<?php declare(strict_types=1);
$list=$articleList;$filters=$list['filters'];
$articleDate=static fn(int $at,string $format)=>(new DateTimeImmutable('@'.$at))->setTimezone(new DateTimeZone('Europe/Bucharest'))->format($format);
?>
<section class="article-library" data-article-library aria-label="Biblioteca de articole">
  <nav class="article-tabs" data-article-tabs aria-label="Starea articolelor">
    <?php foreach(['published'=>['Publicate','globe'],'scheduled'=>['Programate','calendar'],'all'=>['Toate articolele','articles']] as $state=>[$label,$icon]): ?>
      <a href="<?= cms_e(cms_articles_url($list,['status'=>$state,'q'=>'','page'=>1])) ?>" data-article-nav class="article-tab <?= $filters['status']===$state?'is-active':'' ?>" <?= $filters['status']===$state?'aria-current="true"':'' ?>><span class="article-tab-icon"><?= admin_icon($icon) ?></span><span><?= $label ?><strong><?= number_format($list['counts'][$state],0,',','.') ?></strong></span><i aria-hidden="true"></i></a>
    <?php endforeach; ?>
  </nav>
  <div class="article-surface">
    <form class="article-filters" method="get" role="search" aria-label="Caută și filtrează articolele" data-article-filters>
      <input type="hidden" name="section" value="articles"><input type="hidden" name="status" value="<?= cms_e($filters['status']) ?>"><input type="hidden" name="per_page" value="<?= $list['per_page'] ?>">
      <label class="article-search"><?= admin_icon('search') ?><span><span>Caută în bibliotecă</span><input type="search" name="q" value="<?= cms_e($filters['q']) ?>" placeholder="De exemplu, programate despre AI" maxlength="160" autocomplete="off"></span><button type="submit" aria-label="Caută articole" title="Caută articole"><?= admin_icon('chevron') ?></button></label>
      <div class="article-filter-grid">
        <label><span><?= admin_icon('categories') ?>Subiect</span><select name="topic"><option value="">Toate subiectele</option><?php foreach($list['topics'] as $topic): ?><option value="<?= cms_e($topic) ?>" <?= $topic===$filters['topic']?'selected':'' ?>><?= cms_e($topic) ?></option><?php endforeach; ?></select></label>
        <label><span><?= admin_icon('calendar') ?>Publicare</span><select name="period"><?php foreach(['all'=>'Toată perioada','today'=>'Astăzi','7'=>'Ultimele 7 zile','30'=>'Ultimele 30 de zile','next7'=>'Următoarele 7 zile','custom'=>'Interval ales'] as $value=>$label): ?><option value="<?= $value ?>" <?= $value===$filters['period']?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
        <label><span><?= admin_icon('chart') ?>Ordine</span><select name="sort"><?php foreach(['newest'=>($filters['status']==='scheduled'?'Următoarele publicări':'Cele mai recente'),'oldest'=>'Data crescător','relevance'=>'Relevanță','title'=>'Titlu A–Z'] as $value=>$label): ?><option value="<?= $value ?>" <?= $value===$filters['sort']?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
      </div>
      <div class="article-date-range" data-article-dates <?= $filters['period']==='custom'?'':'hidden' ?>><label>De la<input type="date" name="from" value="<?= cms_e($filters['from']) ?>"></label><label>Până la<input type="date" name="until" value="<?= cms_e($filters['until']) ?>"></label></div>
      <noscript><button type="submit">Aplică filtrele</button></noscript>
    </form>
    <div data-article-results class="article-results" aria-busy="false">
      <div class="article-list-heading"><p role="status" aria-live="polite"><strong><?= number_format($list['total'],0,',','.') ?></strong> <?= $list['total']===1?'articol':'articole' ?><?= $filters['q']!==''?' · rezultate pentru „'.cms_e($filters['q']).'”':'' ?></p><a href="?section=articles" data-article-nav class="article-reset"><?= admin_icon('close') ?><span>Resetează</span></a></div>
      <table class="article-table"><caption class="cms-sr">Articole și calendarul de publicare. Datele sunt afișate în ora României.</caption><thead><tr><th scope="col"><?= admin_icon('articles') ?>Articol</th><th scope="col">Stare</th><th scope="col"><?= admin_icon('calendar') ?>Publicare</th><th scope="col"><span class="cms-sr">Acțiuni</span></th></tr></thead><tbody>
        <?php foreach($list['rows'] as $row): $scheduled=$row['status']==='scheduled';$calendar=$row['source']==='calendar';$url=$calendar&&$scheduled?'?section=articles&preview_editorial='.rawurlencode($row['slug']):$base.'/blog/'.$row['slug'].'/'; ?>
          <tr class="article-row">
            <td class="article-identity"><span class="article-document <?= $scheduled?'is-scheduled':'' ?>" aria-hidden="true"><?= admin_icon('articles') ?></span><div><span class="article-topic"><?= cms_e($row['topic']) ?></span><strong><?= cms_e($row['title']) ?></strong><small>/blog/<?= cms_e($row['slug']) ?>/</small></div></td>
            <td class="article-state-cell"><span class="article-state <?= $scheduled?'is-scheduled':'' ?>"><?= admin_icon($scheduled?'calendar':'globe') ?><?= $scheduled?'Programat':'Publicat' ?></span></td>
            <td class="article-date"><time datetime="<?= cms_e($row['date_published']) ?>"><?= $articleDate($row['timestamp'],'d.m.Y') ?></time><small><?= $articleDate($row['timestamp'],'H:i') ?></small></td>
            <td class="article-actions"><div class="article-action-group">
              <a href="<?= cms_e($url) ?>" target="_blank" rel="noopener" aria-label="<?= cms_e(($scheduled?'Previzualizează: ':'Vezi pe site: ').$row['title']) ?>" title="<?= $scheduled?'Previzualizează':'Vezi pe site' ?>"><?= admin_icon($scheduled?'eye':'external') ?></a>
              <?php if($calendar): ?><a href="?section=articles&amp;edit_editorial=<?= cms_e($row['slug']) ?>" aria-label="<?= cms_e('Editează: '.$row['title']) ?>" title="Editează articolul"><?= admin_icon('edit') ?></a><form method="post" data-confirm="Ștergi articolul din calendar și pagina publică?"><input type="hidden" name="action" value="delete_editorial"><input type="hidden" name="csrf" value="<?= cms_e($csrf) ?>"><input type="hidden" name="editorial_slug" value="<?= cms_e($row['slug']) ?>"><input type="hidden" name="editorial_revision" value="<?= cms_e($row['revision']) ?>"><button type="submit" class="is-danger" aria-label="<?= cms_e('Șterge: '.$row['title']) ?>" title="Șterge articolul"><?= admin_icon('trash') ?></button></form><?php else: ?><a href="?section=articles&edit=<?= (int)$row['id'] ?>" aria-label="<?= cms_e('Editează: '.$row['title']) ?>" title="Editează articolul"><?= admin_icon('edit') ?></a><form method="post" data-confirm="Ștergi articolul și pagina publică?"><input type="hidden" name="action" value="delete_article"><input type="hidden" name="csrf" value="<?= cms_e($csrf) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button type="submit" class="is-danger" aria-label="<?= cms_e('Șterge: '.$row['title']) ?>" title="Șterge articolul"><?= admin_icon('trash') ?></button></form><?php endif; ?>
            </div></td>
          </tr>
        <?php endforeach; ?>
      </tbody></table>
      <?php if(!$list['rows']): ?><div class="article-empty"><?= admin_icon('search') ?><h2>Niciun articol găsit.</h2><p>Încearcă alt subiect, alt interval sau caută doar câteva cuvinte.</p><a href="?section=articles&status=all" data-article-nav>Vezi toate articolele <?= admin_icon('chevron') ?></a></div><?php endif; ?>
      <footer class="article-pagination"><label>Pe pagină<select name="per_page" data-article-page-size aria-label="Articole pe pagină"><?php foreach([10,25,50] as $n): ?><option <?= $n===$list['per_page']?'selected':'' ?>><?= $n ?></option><?php endforeach; ?></select></label><span><?= $list['total']?($list['page']-1)*$list['per_page']+1:0 ?>–<?= min($list['total'],$list['page']*$list['per_page']) ?> din <?= number_format($list['total'],0,',','.') ?></span><nav aria-label="Paginarea articolelor"><a href="<?= cms_e(cms_articles_url($list,['page'=>max(1,$list['page']-1)])) ?>" data-article-nav aria-label="Pagina precedentă" aria-disabled="<?= $list['page']===1?'true':'false' ?>"><?= admin_icon('chevron') ?></a><span><?= $list['page'] ?> / <?= $list['pages'] ?></span><a href="<?= cms_e(cms_articles_url($list,['page'=>min($list['pages'],$list['page']+1)])) ?>" data-article-nav aria-label="Pagina următoare" aria-disabled="<?= $list['page']===$list['pages']?'true':'false' ?>"><?= admin_icon('chevron') ?></a></nav></footer>
    </div>
    <p class="article-feedback" data-article-feedback role="alert" hidden></p>
  </div>
</section>
