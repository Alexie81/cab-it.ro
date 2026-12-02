<?php
declare(strict_types=1);
function cms_portfolio_list(PDO $db,array $input): array {
 $q=mb_substr(trim((string)($input['q']??'')),0,160);$state=(string)($input['status']??'all');$category=(int)($input['category_id']??0);$sort=$input['sort']??'newest';$period=$input['period']??'all';
 $normalize=static fn($s)=>str_replace('-',' ',cms_slug($s));$query=$normalize($q);
 foreach(['programate'=>'scheduled','programat'=>'scheduled','ciorne'=>'draft','ciorna'=>'draft','publicate'=>'published','publicat'=>'published'] as $word=>$value)if(preg_match('/\b'.$word.'\b/',$query)){$state=$value;$query=trim(str_replace($word,'',$query));}
 $query=preg_replace('/\b(?:despre|proiecte|proiect|pentru|cu|din)\b/','',$query);$tokens=array_values(array_filter(explode(' ',$query)));
 $synonyms=['magazin'=>['ecommerce','e-commerce','shop','magazine'],'automatizari'=>['automatizare','crm','erp','excel','aplicatie'],'website'=>['site','web'],'seo'=>['optimizare','google'],'ai'=>['inteligenta','artificiala','ollama']];
 $rows=[];$counts=['all'=>0,'published'=>0,'scheduled'=>0,'draft'=>0];$all=$db->query("SELECT w.*,c.name AS category_name FROM works w LEFT JOIN categories c ON c.id=w.category_id WHERE w.state<>'deleted'")->fetchAll(PDO::FETCH_ASSOC);
 foreach($all as $row){$row['status']=cms_portfolio_visible($row)?'published':$row['state'];$counts['all']++;$counts[$row['status']]++;$categories=cms_work_categories($db,(int)$row['id']);
  if($state!=='all'&&$state!==$row['status']||$category&&!in_array($category,array_map('intval',array_column($categories,'id')),true))continue;
  $at=$row['publish_at']?:strtotime($row['date_added']);$day=(new DateTimeImmutable('@'.$at))->setTimezone(new DateTimeZone('Europe/Bucharest'))->format('Y-m-d');if($period==='today'&&$day!==(new DateTimeImmutable('now',new DateTimeZone('Europe/Bucharest')))->format('Y-m-d'))continue;if(in_array($period,['7','30','90'],true)&&$at<time()-(int)$period*86400)continue;
  if($period==='custom'&&(($input['from']??'')!==''&&$day<$input['from']||($input['until']??'')!==''&&$day>$input['until']))continue;
  $hay=$normalize(strip_tags($row['title'].' '.$row['slug'].' '.implode(' ',array_column($categories,'name')).' '.$row['objective'].' '.$row['work_done'].' '.$row['results'].' '.$row['studio_meta']));$row['score']=0;
  foreach($tokens as $token){$match=false;foreach([$token,...($synonyms[$token]??[])] as $word)if(str_contains($hay,$word)){$match=true;$row['score']+=str_contains($normalize($row['title']),$word)?3:1;break;}if(!$match)continue 2;}
  $row['category_label']=implode(' · ',array_column($categories,'name'));$row['image_count']=count(cms_work_images($db,(int)$row['id']));$rows[]=cms_portfolio_effective($db,$row);
 }
 usort($rows,static fn($a,$b)=>match($sort){'title'=>strcmp($a['title'],$b['title']),'oldest'=>strcmp($a['date_added'],$b['date_added']),'relevance'=>$b['score']<=>$a['score'],default=>($state==='scheduled'?((int)$a['publish_at']<=>(int)$b['publish_at']):strcmp($b['date_added'],$a['date_added']))}?:$b['id']<=>$a['id']);
 $per=(int)($input['per_page']??10);if(!in_array($per,[10,20,50],true))$per=10;$total=count($rows);$pages=max(1,(int)ceil($total/$per));$page=max(1,min($pages,(int)($input['page']??1)));
 return ['rows'=>array_slice($rows,($page-1)*$per,$per),'total'=>$total,'counts'=>$counts,'page'=>$page,'pages'=>$pages,'per_page'=>$per,'filters'=>['q'=>$q,'status'=>$state,'category_id'=>$category,'period'=>$period,'sort'=>$sort,'from'=>$input['from']??'','until'=>$input['until']??'']];
}
function cms_portfolio_url(array $list,array $changes=[]): string {return '?'.http_build_query(array_merge(['section'=>'portfolio','per_page'=>$list['per_page']],$list['filters'],$changes));}
