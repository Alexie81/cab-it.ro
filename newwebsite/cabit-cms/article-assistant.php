<?php
declare(strict_types=1);
require_once __DIR__.'/editorial-publication.php';

/** Replace static search records with the same publication manifest used by the blog. */
function cabit_article_assistant_rows(array $baseline,array $schedule,?int $now=null): array
{
    $now??=time();$managed=array_column($schedule,null,'slug');
    $rows=array_values(array_filter($baseline,static function($row)use($managed){
        $url=$row['url']??'';if(parse_url($url,PHP_URL_HOST)!=='cab-it.ro')return true;
        preg_match('~^/blog/([a-z0-9-]+)/?$~',parse_url($url,PHP_URL_PATH)??'',$m);
        return !isset($managed[$m[1]??'']);
    }));
    foreach($schedule as $post){
        if(!cabit_editorial_visible($post,$now)||!($post['indexable']??true)||!($post['ai_visible']??true))continue;
        $knowledge=$post['knowledge']??[];$record=$post['record']??[];
        $title=$record['title']??$knowledge['title']??$post['search']['title']??'';
        $content=trim(preg_replace('/\s+/u',' ',html_entity_decode(strip_tags(($knowledge['summary']??'').' '.($knowledge['content']??$record['content']??'')),ENT_QUOTES|ENT_HTML5,'UTF-8'))??'');
        $rows[]=['title'=>$title,'heading'=>$title,'content'=>mb_substr($content,0,12000),'url'=>'https://cab-it.ro/blog/'.$post['slug'].'/','source_type'=>'cab_it_article','priority'=>95,'rank'=>0];
    }
    return $rows;
}
