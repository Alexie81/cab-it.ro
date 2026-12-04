<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('CABIT_AI_REPLY_LIBRARY_ONLY',true);
require __DIR__.'/../ai/api/chat-reply.php';
require_once __DIR__.'/../cabit-cms/news.php';

$db=cabit_ai_smartchat_db();$tested=[];$now=time();
foreach(['blog'=>CABIT_EDITORIAL_DIR,'stiri'=>CABIT_NEWS_DIR] as $kind=>$directory){
    foreach(cabit_editorial_schedule($directory) as $post){
        if(in_array($post['state']??'published',['draft','deleted'],true)||$post['publish_at']<=$now)continue;
        $url='https://cab-it.ro/'.$kind.'/'.$post['slug'].'/';$type=$kind==='blog'?'cab_it_article':'cab_it_news';
        $tokens=cabit_ai_search_tokens(cabit_ai_searchable_text($post['search']['title']));
        $before=cabit_ai_site_content_fragments($db,$tokens,$type,$post['publish_at']-1);
        $after=cabit_ai_site_content_fragments($db,$tokens,$type,$post['publish_at']);
        if(in_array($url,array_column($before,'source_url'),true))throw new RuntimeException('Premature assistant result: '.$url);
        $expected=($post['indexable']??true)&&($post['ai_visible']??true);
        if(in_array($url,array_column($after,'source_url'),true)!==$expected)throw new RuntimeException('Assistant cannot retrieve the newly published title: '.$url);
        $tested[$kind]=($tested[$kind]??0)+1;
    }
}
echo json_encode(['ok'=>true,'retrieval_at_each_future_publication'=>$tested],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
