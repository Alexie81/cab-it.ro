<?php
declare(strict_types=1);

/** Bounded lists keep mobile pages usable even with thousands of articles. */
function cms_content_list(PDO $pdo,string $section): array
{
    $article=$section==='articles';$query=is_string($_GET['q']??null)?mb_substr(trim($_GET['q']),0,120):'';
    $limit=in_array((int)($_GET['per_page']??25),[10,25,50],true)?(int)($_GET['per_page']??25):25;
    require_once __DIR__.'/audit-search.php';
    $pdo->sqliteCreateFunction('cms_list_match',static fn($value,$word)=>str_contains(cms_audit_normalize((string)$value),cms_audit_normalize((string)$word))?1:0,2);
    $from=$article?'articles a':'works a LEFT JOIN categories c ON c.id=a.category_id';$where=[];$values=[];
    foreach(array_slice(preg_split('/\s+/u',$query,-1,PREG_SPLIT_NO_EMPTY),0,8) as $word){$where[]="cms_list_match(a.title||' '||a.slug,?)=1";$values[]=$word;}
    $filter=$where?' WHERE '.implode(' AND ',$where):'';
    $q=$pdo->prepare("SELECT COUNT(*) FROM $from$filter");$q->execute($values);$total=(int)$q->fetchColumn();
    $pages=max(1,(int)ceil($total/$limit));$page=min($pages,max(1,(int)($_GET['page']??1)));
    $fields=$article?'a.*':'a.*,c.name AS category_name';$order=$article?'a.created_at DESC,a.id DESC':'a.date_added DESC,a.id DESC';
    $q=$pdo->prepare("SELECT $fields FROM $from$filter ORDER BY $order LIMIT $limit OFFSET ".(($page-1)*$limit));$q->execute($values);
    return ['rows'=>$q->fetchAll(),'total'=>$total,'page'=>$page,'pages'=>$pages,'per_page'=>$limit,'q'=>$query,'section'=>$section];
}

function cms_content_list_controls(array $list,bool $footer=false): void
{
    $link=static fn(int $page)=>'?'.http_build_query(['section'=>$list['section'],'q'=>$list['q'],'per_page'=>$list['per_page'],'page'=>$page]);
    if(!$footer): ?>
    <form class="cms-content-search" method="get" role="search"><input type="hidden" name="section" value="<?= cms_e($list['section']) ?>">
      <label>Caută după titlu sau adresă<input type="search" name="q" value="<?= cms_e($list['q']) ?>" placeholder="Caută în listă" maxlength="120"></label>
      <label>Pe pagină<select name="per_page"><?php foreach([10,25,50] as $n): ?><option <?= $n===$list['per_page']?'selected':'' ?>><?= $n ?></option><?php endforeach; ?></select></label>
      <button type="submit">Caută</button>
    </form>
    <?php else: ?>
    <nav class="cms-content-pagination" aria-label="Paginarea conținutului"><span><?= number_format($list['total'],0,',','.') ?> <?= $list['total']===1?'rezultat':'rezultate' ?> · <?= $list['page'] ?> / <?= $list['pages'] ?></span><div>
      <?php if($list['page']>1): ?><a href="<?= cms_e($link($list['page']-1)) ?>" aria-label="Pagina precedentă">‹ Înapoi</a><?php endif; ?>
      <?php if($list['page']<$list['pages']): ?><a href="<?= cms_e($link($list['page']+1)) ?>" aria-label="Pagina următoare">Înainte ›</a><?php endif; ?>
    </div></nav>
    <?php endif;
}
