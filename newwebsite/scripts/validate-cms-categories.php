<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../cabit-cms/bootstrap.php';
require_once __DIR__ . '/../cabit-cms/categories.php';

// An isolated in-memory database: this script never opens the website database.
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec('PRAGMA foreign_keys=ON; CREATE TABLE categories(id INTEGER PRIMARY KEY,name TEXT UNIQUE,slug TEXT UNIQUE,created_at TEXT);
 CREATE TABLE works(id INTEGER PRIMARY KEY,title TEXT,slug TEXT,category_id INTEGER REFERENCES categories(id) ON DELETE SET NULL);
 CREATE TABLE work_categories(work_id INTEGER,category_id INTEGER,PRIMARY KEY(work_id,category_id));');
function category_check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
cms_portfolio_schema($db);
$a=cms_category_change($db,['action'=>'save','name'=>'Automatizări','slug'=>''])['id'];
$b=cms_category_change($db,['action'=>'save','name'=>'Magazine online','slug'=>''])['id'];
$db->exec("INSERT INTO works(id,title,slug,category_id) VALUES (1,'Atelier central','atelier',{$a}), (2,'Magazin piese','magazin',{$b}); INSERT INTO work_categories VALUES (1,{$a}),(1,{$b})");
category_check(cms_category_get($db,$a)['works_count']===1,'Primary + extra association counted twice');
category_check(cms_category_get($db,$b)['works_count']===2,'Extra association was not counted');
category_check(cms_category_list($db,['q'=>'automatizari'])['total']===1,'Diacritic-free search');
category_check(cms_category_list($db,['q'=>'atelier'])['total']===2,'Search associated project title');
try { cms_category_change($db,['action'=>'save','name'=>'AUTOMATIZĂRI']); throw new RuntimeException('Duplicate accepted'); }
catch (InvalidArgumentException $expected) {}
$row=cms_category_get($db,$a);
cms_category_change($db,['action'=>'save','id'=>$a,'revision'=>$row['revision'],'name'=>'Automatizări Excel','slug'=>'excel']);
try { cms_category_change($db,['action'=>'delete','id'=>$a,'revision'=>$row['revision']]); throw new RuntimeException('Stale deletion accepted'); }
catch (UnexpectedValueException $expected) {}
cms_category_change($db,['action'=>'delete','id'=>$a,'revision'=>cms_category_get($db,$a)['revision']]);
category_check((int)$db->query('SELECT COUNT(*) FROM works')->fetchColumn()===2,'Projects deleted');
category_check($db->query('SELECT category_id FROM works WHERE id=1')->fetchColumn()===null,'Primary association retained');
category_check(cms_category_get($db,$b)['works_count']===2,'Other category association lost');
for($i=0;$i<23;$i++)cms_category_change($db,['action'=>'save','name'=>'Categorie '.$i]);
$page=cms_category_list($db,['per_page'=>10,'page'=>99]);category_check($page['page']===3&&count($page['items'])===4,'Pagination clamping');
category_check(cms_category_list($db,['usage'=>'empty'])['total']===23,'Empty category filter');
try { cms_category_change($db,['action'=>'save','id'=>999,'name'=>'Missing']); throw new RuntimeException('Missing ID created'); }
catch (OutOfBoundsException $expected) {}
echo "PASS: categories CRUD, concurrent edits, associations, search, pagination and project preservation.\n";
