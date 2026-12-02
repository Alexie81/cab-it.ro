<?php
declare(strict_types=1);
require __DIR__.'/../cabit-cms/bootstrap.php';
require __DIR__.'/../cabit-cms/editorial-admin.php';
function verify(bool $pass,string $message):void{if(!$pass)throw new RuntimeException($message);echo "PASS: $message\n";}
$directory=sys_get_temp_dir().'/cabit-editorial-test-'.bin2hex(random_bytes(6));mkdir($directory);mkdir($directory.'/articles');
$schedule=json_decode((string)file_get_contents(CABIT_EDITORIAL_DIR.'/schedule.json'),true);$post=$schedule[0];$slug=$post['slug'];
file_put_contents($directory.'/schedule.json',json_encode([$post]));copy(CABIT_EDITORIAL_DIR.'/articles/'.$slug.'.html',$directory.'/articles/'.$slug.'.html');
try{
    $record=cms_editorial_record($slug,$directory);
    verify($record!==null&&str_contains($record['content'],'<h2'),'Original compiled article loads into existing editor');
    verify(cms_editorial_record('../secret',$directory)===null,'Unsafe article path rejected');
    $revision=$record['editorial_revision'];$record['title']='Titlu de verificare pentru calendar';$record['content']='<p>Conținut nou, salvat numai în fixture-ul de verificare.</p>';
    $record['date_published']='2030-12-02T13:40:00+02:00';$record['updated_at']=date('c');
    $html=cms_article_page($record);cms_editorial_change($slug,$revision,$record,$html,$directory);
    $saved=cms_editorial_record($slug,$directory);
    verify($saved['title']===$record['title']&&$saved['content']===$record['content'],'Editor changes round-trip without using an unrelated database copy');
    verify(str_contains((string)file_get_contents($directory.'/articles/'.$slug.'.html'),$record['title']),'Public article HTML receives saved title');
    $next=json_decode((string)file_get_contents($directory.'/schedule.json'),true)[0];
    verify($next['search']['title']===$record['title']&&$next['knowledge']['title']===$record['title']&&str_contains($next['rss'],$record['title'])&&str_contains($next['llms'],$record['title']),'Search, RSS and AI discovery are updated together');
    verify(cabit_editorial_posts(strtotime('2030-12-02T13:39:59+02:00'),$directory)===[],'Future edited article stays unpublished before the exact scheduled minute');
    verify(count(cabit_editorial_posts(strtotime('2030-12-02T13:40:00+02:00'),$directory))===1,'Edited article publishes at the scheduled minute');
    $staleRejected=false;try{cms_editorial_change($slug,$revision,$record,$html,$directory);}catch(RuntimeException $e){$staleRejected=true;}
    verify($staleRejected,'Concurrent stale editor cannot overwrite the saved revision');
    cms_editorial_change($slug,$saved['editorial_revision'],null,null,$directory);
    verify(cms_editorial_record($slug,$directory)===null&&!is_file($directory.'/articles/'.$slug.'.html'),'Delete removes the calendar record and compiled page');
    verify(cabit_editorial_posts(strtotime('2031-01-01'),$directory)===[],'Deleted article never returns in future publication feeds');
    verify(count(glob($directory.'/.cms-history/*.html'))===2,'Previous revisions are retained privately');
}finally{
    $files=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach($files as $file){$file->isDir()?rmdir($file->getPathname()):unlink($file->getPathname());}rmdir($directory);
}
