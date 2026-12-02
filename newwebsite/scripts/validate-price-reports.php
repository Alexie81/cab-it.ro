<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../cabit-cms/price-reports.php';
function price_report_check(bool $ok,string $label): void { if(!$ok)throw new RuntimeException($label);echo 'PASS: '.$label.PHP_EOL; }
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$all=cms_price_report_data($db);
price_report_check(count($all['items'])===13&&array_sum($all['groups'])===13,'Complete service catalog and category counts');
$seo=cms_price_report_data($db,'SEO');
price_report_check(count($seo['items'])===4&&count($seo['groups'])===1,'Category filter isolates four SEO packages');
$rejected=false;try{cms_price_report_data($db,'Missing');}catch(InvalidArgumentException $e){$rejected=true;}
price_report_check($rejected,'Unknown group rejected');
$payload=['mode'=>'custom','label'=>'=HYPERLINK("https://example.test")','amount'=>1234.5,'currency'=>'EUR','period'=>'/ proiect','tax'=>'included'];
$stmt=$db->prepare('INSERT INTO service_prices VALUES(?,?,?,?)');$stmt->execute(['website',json_encode($payload),7,'2026-12-02T10:00:00+00:00']);
$before=$db->query('SELECT * FROM service_prices')->fetchAll();$report=cms_price_report_data($db);
$bytes=(string)cms_price_report_excel($report);$tmp=tempnam(sys_get_temp_dir(),'price-report-');
try{
 file_put_contents($tmp,$bytes);$zip=new ZipArchive();price_report_check($zip->open($tmp)===true,'Real XLSX package');
 $ns=['s'=>'http://schemas.openxmlformats.org/spreadsheetml/2006/main'];
 $sheet=new DOMDocument();$sheet->loadXML($zip->getFromName('xl/worksheets/sheet2.xml'));$xp=new DOMXPath($sheet);$xp->registerNamespace('s',$ns['s']);
 price_report_check((float)$xp->evaluate('string(//s:c[@r="F7"]/s:v)')===1234.5,'Price amount exported as a numeric cell');
 price_report_check($xp->evaluate('count(//s:c[@r="E7"]/s:f)')===0.0&&$xp->evaluate('string(//s:c[@r="E7"]/@t)')==='s','Editable price text cannot become an Excel formula');
 price_report_check($xp->evaluate('count(//s:c[@r="L7"]/s:v)')===1.0,'Modification date is a sortable numeric date');
 price_report_check($xp->evaluate('string(//s:autoFilter/@ref)')==='B6:M19'&&$xp->evaluate('string(//s:pane/@topLeftCell)')==='D7','Filters and frozen table headings preserved');
 $sum=new DOMDocument();$sum->loadXML($zip->getFromName('xl/worksheets/sheet1.xml'));$sx=new DOMXPath($sum);$sx->registerNamespace('s',$ns['s']);
 price_report_check($sx->evaluate('string(//s:c[@r="C10"]/s:v)')==='13'&&$sx->evaluate('string(//s:c[@r="C11"]/s:v)')==='7'&&$sx->evaluate('string(//s:c[@r="C12"]/s:v)')==='6','Summary cached formulas match source data');
 price_report_check($zip->getFromName('xl/media/cabit-logo.png')!==false&&$zip->getFromName('xl/charts/priceChart.xml')!==false,'CAB-IT logo and editable native chart embedded');
 $chart=new DOMDocument();$chart->loadXML($zip->getFromName('xl/charts/priceChart.xml'));price_report_check(str_contains($chart->textContent,'Sumar!$B$14:$B$18'),'Chart references summary cells');
}finally{if(isset($zip))$zip->close();unlink($tmp);}
$pdf=cms_price_report_pdf($report);price_report_check(str_starts_with($pdf,'%PDF-')&&str_contains($pdf,'/ToUnicode'),'PDF embeds Unicode fonts for Romanian text');
price_report_check($db->query('SELECT * FROM service_prices')->fetchAll()===$before,'Export leaves stored prices unchanged');
