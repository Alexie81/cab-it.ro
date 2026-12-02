<?php
declare(strict_types=1);

require_once __DIR__.'/audit-search.php';
require_once __DIR__.'/editorial-publication.php';
require_once __DIR__.'/editorial-admin.php';

/** One read model for the CMS library and the independently published editorial calendar.
 * Calendar records remain in their original store; editing updates that same source.
 */
function cms_article_library(PDO $pdo, ?array $schedule = null, ?int $now = null): array
{
    $now ??= time();
    $schedule ??= is_file(CABIT_EDITORIAL_DIR.'/schedule.json')
        ? json_decode((string)file_get_contents(CABIT_EDITORIAL_DIR.'/schedule.json'),true,512,JSON_THROW_ON_ERROR) : [];
    $rows=[];
    foreach($pdo->query('SELECT id,title,seo_title,slug,excerpt,meta_description,cover_image,date_published,seo_metadata FROM articles') as $row){
        $meta=json_decode((string)$row['seo_metadata'],true) ?: [];
        $row['topic']=(string)($meta['cluster']??'General');
        $row['keywords']=implode(' ',array_filter(array_merge([(string)($meta['primary_keyword']??'')],(array)($meta['secondary_keywords']??[])),'is_string'));
        $row['source']='cms';$row['timestamp']=strtotime($row['date_published']) ?: 0;
        $row['status']=$row['timestamp']>$now?'scheduled':'published';
        $rows[$row['slug']]=$row;
    }
    foreach($schedule as $post){
        $slug=(string)($post['slug']??'');
        if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug))continue;
        if(($post['state']??'')==='deleted'){unset($rows[$slug]);continue;}
        $s=$post['search'];
        $rows[$slug]=['id'=>null,'slug'=>$slug,'title'=>$s['title'],'seo_title'=>$s['title'],
            'excerpt'=>$s['excerpt']??$s['description'],'meta_description'=>$s['description'],
            'cover_image'=>$s['image']??'','date_published'=>$s['date'],'timestamp'=>(int)$post['publish_at'],
            'topic'=>$s['cluster']??'General','keywords'=>implode(' ',(array)($s['keywords']??[])),
            'source'=>'calendar','revision'=>cms_editorial_revision($post),'status'=>($post['state']??'')==='draft'?'draft':((int)$post['publish_at']>$now?'scheduled':'published')];
    }
    return array_values($rows);
}

function cms_article_search_plan(string $query): array
{
    $query=cms_audit_normalize($query);$status=null;
    $query=preg_replace_callback('/\b(ciorne|ciorna|draft|programate|programat|nepublicate|nepublicat|publicate|publicat)\b/u',static function($m)use(&$status){$status=in_array($m[1],['ciorne','ciorna','draft'],true)?'draft':(in_array($m[1],['publicate','publicat'],true)?'published':'scheduled');return ' ';},$query);
    $query=str_replace(['inteligenta artificiala','magazine online','magazin online','retele sociale','site-uri','site-ului'],['ai','ecommerce','ecommerce','social','site','site'],$query);
    $query=preg_replace('/\b(arata|arata-mi|afiseaza|gaseste|cauta|vreau|articole|articolele|articol|stiri|stirile|stire|despre|pentru|care|sunt|toate|de|din|cu|la|pe|si|in|un|o)\b/u',' ',$query);
    return ['status'=>$status,'terms'=>array_slice(preg_split('/[^a-z0-9\-]+/u',trim($query),-1,PREG_SPLIT_NO_EMPTY),0,12)];
}

function cms_article_search_score(array $row,array $terms): int
{
    if(!$terms)return 1;
    $title=cms_audit_normalize($row['title'].' '.$row['slug']);
    $body=$title.' '.cms_audit_normalize($row['excerpt'].' '.$row['topic'].' '.$row['keywords']);
    $words=preg_split('/[^a-z0-9]+/',$body,-1,PREG_SPLIT_NO_EMPTY);$score=0;
    $groups=[['site','website','web'],['ecommerce','magazin','magazine','shop','checkout'],
        ['ai','llm','chatgpt','claude','gemini','inteligenta'],['seo','indexare','indexat','indexarea','indexarii'],
        ['reclame','publicitate','ads','campanii'],['mobil','mobile','responsive','iphone'],
        ['automatizare','automatizari','automatizarea','automatizarilor','automat'],
        ['viteza','performanta','incarcare','lent'],['social','facebook','instagram','tiktok'],
        ['masurare','analytics','analiza','statistici'],['conversii','conversie','vanzari','vanzare']];
    foreach($terms as $term){
        if(str_contains($title,$term)){$score+=10;continue;}
        if(str_contains($body,$term)){$score+=5;continue;}
        $matched=false;
        foreach($groups as $group){if(!in_array($term,$group,true))continue;foreach($group as $variant)if(in_array($variant,$words,true)){$matched=true;break 2;}}
        if($matched){$score+=3;continue;}
        if(strlen($term)>=5)foreach($words as $word)if(abs(strlen($term)-strlen($word))<=1&&levenshtein($term,$word)<=1){$matched=true;break;}
        if(!$matched)return 0;$score++;
    }
    return $score;
}

function cms_articles_list(array $library,array $input,?int $now=null): array
{
    $now??=time();$text=static fn($k,$default='')=>is_string($input[$k]??null)?mb_substr(trim($input[$k]),0,160):$default;
    $q=$text('q');$plan=cms_article_search_plan($q);
    $status=$text('status','all');if(!in_array($status,['all','published','scheduled','draft'],true))$status='all';
    $status=$plan['status']??$status;$topic=$text('topic');
    $period=$text('period','all');if(!in_array($period,['all','today','7','30','next7','custom'],true))$period='all';
    $sort=$text('sort','newest');if(!in_array($sort,['newest','oldest','relevance','title'],true))$sort='newest';
    $today=(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('Europe/Bucharest'))->setTime(0,0);
    $from=null;$until=null;
    if($period==='today'){$from=$today->getTimestamp();$until=$today->modify('+1 day')->getTimestamp()-1;}
    if(in_array($period,['7','30'],true)){$from=$today->modify('-'.((int)$period-1).' days')->getTimestamp();$until=$now;}
    if($period==='next7'){$from=$now+1;$until=$today->modify('+8 days')->getTimestamp()-1;}
    $date=static function(string $value):?int{$d=DateTimeImmutable::createFromFormat('!Y-m-d',$value,new DateTimeZone('Europe/Bucharest'));return $d&&$d->format('Y-m-d')===$value?$d->getTimestamp():null;};
    if($period==='custom'){$from=$date($text('from'));$until=$date($text('until'));if($until!==null)$until+=86399;}
    $counts=['all'=>count($library),'published'=>0,'scheduled'=>0,'draft'=>0];$topics=[];$rows=[];
    foreach($library as $row){
        $counts[$row['status']]++;$topics[$row['topic']]=true;
        if($status!=='all'&&$row['status']!==$status)continue;
        if($topic!==''&&$row['topic']!==$topic)continue;
        if($from!==null&&$row['timestamp']<$from||$until!==null&&$row['timestamp']>$until)continue;
        $row['score']=cms_article_search_score($row,$plan['terms']);if($row['score']>0)$rows[]=$row;
    }
    usort($rows,static function($a,$b)use($sort,$status){
        if($sort==='relevance'&&$a['score']!==$b['score'])return $b['score']<=>$a['score'];
        if($sort==='title')return strnatcasecmp(cms_audit_normalize($a['title']),cms_audit_normalize($b['title']));
        // The next scheduled publication comes first; published articles are newest first.
        $direction=$sort==='oldest'||($sort==='newest'&&$status==='scheduled')?1:-1;
        return ($a['timestamp']<=>$b['timestamp'])*$direction ?: strcmp($a['slug'],$b['slug']);
    });
    if(!empty($input['public_pin'])&&is_string($input['public_pin'])){require_once __DIR__.'/content-pins.php';$rows=cms_pin_order($rows,$input['public_pin']);}
    $total=count($rows);$limit=in_array((int)($input['per_page']??10),[10,25,50],true)?(int)($input['per_page']??10):10;
    $pages=max(1,(int)ceil($total/$limit));$page=min($pages,max(1,(int)($input['page']??1)));$topics=array_keys($topics);sort($topics,SORT_NATURAL|SORT_FLAG_CASE);
    return ['rows'=>array_slice($rows,($page-1)*$limit,$limit),'total'=>$total,'counts'=>$counts,'topics'=>$topics,'page'=>$page,'pages'=>$pages,'per_page'=>$limit,
        'filters'=>['q'=>$q,'status'=>$status,'topic'=>$topic,'period'=>$period,'sort'=>$sort,'from'=>$text('from'),'until'=>$text('until')]];
}

function cms_articles_url(array $list,array $changes=[]): string
{
    return '?'.http_build_query(array_merge(['section'=>$list['section']??'articles'],$list['filters'],['per_page'=>$list['per_page'],'page'=>$list['page']],$changes));
}
