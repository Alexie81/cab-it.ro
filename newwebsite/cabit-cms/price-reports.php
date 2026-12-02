<?php
declare(strict_types=1);
require_once __DIR__.'/pricing.php';
require_once __DIR__.'/vendor/simplexlsxgen/SimpleXLSXGen.php';

/** Read-only snapshot. Never convert currencies or add one-off prices to subscriptions. */
function cms_price_report_data(PDO $db, string $group = ''): array
{
    $catalog=array_values(cms_price_catalog($db));
    $groups=array_values(array_unique(array_column($catalog,'group')));
    if($group!==''&&!in_array($group,$groups,true))throw new InvalidArgumentException('Grupa de servicii nu există.');
    $items=array_values(array_filter($catalog,static fn($p)=>$group===''||$p['group']===$group));
    usort($items,static fn($a,$b)=>array_search($a['group'],$groups,true)<=>array_search($b['group'],$groups,true));
    $counts=[];foreach($items as $p)$counts[$p['group']]=($counts[$p['group']]??0)+1;
    $manifest=json_decode(file_get_contents(__DIR__.'/pricing-bindings.json'),true,512,JSON_THROW_ON_ERROR);
    $pages=[];
    foreach($items as $p)foreach($manifest['files'] as $path=>$blocks){
        $source=json_encode($blocks,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        if(str_contains($source,'{{price:'.$p['id'].':')||str_contains($source,'"_cmsPrice":"'.$p['id'].'"'))
            $pages[]=['name'=>$p['name'],'url'=>'https://cab-it.ro/'.str_replace('index.html','',$path)];
    }
    return ['items'=>$items,'groups'=>$counts,'pages'=>$pages,'group'=>$group?:'Toate serviciile','generated'=>(new DateTimeImmutable('now',new DateTimeZone('Europe/Bucharest')))->format('d.m.Y H:i')];
}

/** Extend the existing XLSX writer with standard OOXML branding and a native chart. */
final class CabitPriceWorkbook extends \Shuchkin\SimpleXLSXGen
{
    public function brand(array $counts): void
    {
        $ns='http://schemas.openxmlformats.org/drawingml/2006/';
        $this->template['xl/media/cabit-logo.png']=file_get_contents(dirname(__DIR__).'/img/logo_home.png');
        $this->template['xl/drawings/_rels/priceDrawing.xml.rels']='<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="logo" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/cabit-logo.png"/><Relationship Id="chart" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/chart" Target="../charts/priceChart.xml"/></Relationships>';
        $this->template['xl/drawings/priceDrawing.xml']='<?xml version="1.0"?><xdr:wsDr xmlns:xdr="'.$ns.'spreadsheetDrawing" xmlns:a="'.$ns.'main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><xdr:oneCellAnchor><xdr:from><xdr:col>5</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>1</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from><xdr:ext cx="1905000" cy="663370"/><xdr:pic><xdr:nvPicPr><xdr:cNvPr id="1" name="Sigla CAB-IT Expert"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr><xdr:blipFill><a:blip r:embed="logo"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill><xdr:spPr><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:oneCellAnchor><xdr:twoCellAnchor><xdr:from><xdr:col>4</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>7</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from><xdr:to><xdr:col>8</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>22</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:to><xdr:graphicFrame macro=""><xdr:nvGraphicFramePr><xdr:cNvPr id="2" name="Servicii pe categorii"/><xdr:cNvGraphicFramePr/></xdr:nvGraphicFramePr><xdr:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/></xdr:xfrm><a:graphic><a:graphicData uri="'.$ns.'chart"><c:chart xmlns:c="'.$ns.'chart" r:id="chart"/></a:graphicData></a:graphic></xdr:graphicFrame><xdr:clientData/></xdr:twoCellAnchor></xdr:wsDr>';
        $cats='';$values='';$i=0;foreach($counts as $label=>$n){$cats.='<c:pt idx="'.$i.'"><c:v>'.htmlspecialchars($label,ENT_XML1,'UTF-8').'</c:v></c:pt>';$values.='<c:pt idx="'.$i.'"><c:v>'.$n.'</c:v></c:pt>';$i++;}
        $last=14+count($counts)-1;
        $this->template['xl/charts/priceChart.xml']='<?xml version="1.0"?><c:chartSpace xmlns:c="'.$ns.'chart" xmlns:a="'.$ns.'main"><c:lang val="ro-RO"/><c:chart><c:autoTitleDeleted val="1"/><c:plotArea><c:layout/><c:barChart><c:barDir val="bar"/><c:grouping val="clustered"/><c:ser><c:idx val="0"/><c:order val="0"/><c:tx><c:v>Servicii și pachete</c:v></c:tx><c:spPr><a:solidFill><a:srgbClr val="168478"/></a:solidFill></c:spPr><c:cat><c:strRef><c:f>Sumar!$B$14:$B$'.$last.'</c:f><c:strCache><c:ptCount val="'.$i.'"/>'.$cats.'</c:strCache></c:strRef></c:cat><c:val><c:numRef><c:f>Sumar!$C$14:$C$'.$last.'</c:f><c:numCache><c:formatCode>0</c:formatCode><c:ptCount val="'.$i.'"/>'.$values.'</c:numCache></c:numRef></c:val></c:ser><c:dLbls><c:showVal val="1"/></c:dLbls><c:gapWidth val="90"/><c:axId val="1"/><c:axId val="2"/></c:barChart><c:catAx><c:axId val="1"/><c:scaling><c:orientation val="minMax"/></c:scaling><c:axPos val="l"/><c:tickLblPos val="nextTo"/><c:crossAx val="2"/><c:crosses val="autoZero"/></c:catAx><c:valAx><c:axId val="2"/><c:scaling><c:orientation val="minMax"/><c:min val="0"/></c:scaling><c:axPos val="b"/><c:numFmt formatCode="0" sourceLinked="0"/><c:tickLblPos val="nextTo"/><c:crossAx val="1"/><c:crosses val="autoZero"/><c:crossBetween val="between"/><c:majorUnit val="1"/></c:valAx></c:plotArea><c:plotVisOnly val="1"/></c:chart></c:chartSpace>';
    }
    protected function _writeEntry($fh,&$cdrec,$name,$data)
    {
        if($name==='[Content_Types].xml')$data=str_replace('</Types>','<Default Extension="png" ContentType="image/png"/><Override PartName="/xl/drawings/priceDrawing.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/><Override PartName="/xl/charts/priceChart.xml" ContentType="application/vnd.openxmlformats-officedocument.drawingml.chart+xml"/></Types>',$data);
        if($name==='xl/worksheets/sheet1.xml')$data=str_replace('</worksheet>','<drawing r:id="cabitDrawing"/></worksheet>',$data);
        if($name==='xl/worksheets/_rels/sheet1.xml.rels')$data=str_replace('</Relationships>','<Relationship Id="cabitDrawing" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/priceDrawing.xml"/></Relationships>',$data);
        if(preg_match('~^xl/worksheets/sheet\d+\.xml$~',$name)){
            $data=str_replace('<sheetView ','<sheetView showGridLines="0" ',$data);
            $data=str_replace('<cols>','<cols><col min="1" max="1" width="2" customWidth="1"/>',$data);
        }
        parent::_writeEntry($fh,$cdrec,$name,$data);
    }
}

function cms_price_report_excel(array $report): CabitPriceWorkbook
{
    $book=new CabitPriceWorkbook();$book->setDefaultFont('Aptos')->setDefaultFontSize(10)->setTitle('Catalog de prețuri CAB-IT Expert')->setAuthor('CAB-IT Expert')->setCompany('CAB IT EXPERT SRL')->setLanguage('ro-RO');
    $e=static fn($s)=>htmlspecialchars((string)$s,ENT_XML1,'UTF-8');$t=static fn($s)=>"\0".(string)$s;
    $h=static fn($s)=>'<style height="30" bgcolor="#155F58" color="#FFFFFF"><middle><b>'.$e($s).'</b></middle></style>';
    $title=static fn($s)=>'<style height="28" font-size="14" color="#155F58"><b>'.$e($s).'</b></style>';
    $f=static fn($formula,$n)=>'<f v="'.$n.'">'.$e($formula).'</f>';
    $end=6+count($report['items']);$quoted=count(array_filter($report['items'],static fn($p)=>$p['mode']==='quote'));
    $summary=[[],[null,$title('Catalog de prețuri')],[null,'Sumar'],[],[null,$t($report['group'])],[null,'Exportat: '.$report['generated'].' (București)'],[null,'https://cab-it.ro/preturi/'],[],[null,$h('Indicator'),$h('Număr')],
        [null,'Servicii și pachete',$f('COUNTA(Tarife!C7:C'.$end.')',count($report['items']))],
        [null,'Cu sumă afișată',$f('COUNT(Tarife!F7:F'.$end.')',count($report['items'])-$quoted)],
        [null,'Cu ofertă personalizată',$f('COUNTIF(Tarife!D7:D'.$end.',"La ofertă")',$quoted)],
        [null,$h('Categorie'),$h('Pachete')]];
    foreach($report['groups'] as $group=>$n){$row=count($summary)+1;$summary[]=[null,$t($group),$f('COUNTIF(Tarife!B7:B'.$end.',B'.$row.')',$n)];}
    while(count($summary)<24)$summary[]=[];
    $summary[]=[null,'Tarifele sunt un instantaneu al valorilor salvate în CMS.'];
    $summary[]=[null,'Moneda, perioada și tratamentul TVA se păstrează pentru fiecare serviciu.'];
    $summary[]=[null,'„La ofertă” nu reprezintă un tarif de zero lei.'];
    $book->addSheet($summary,'Sumar')->setColWidth('A',2)->setColWidth('B',48)->setColWidth('C',16)->setColWidth('D',3)->setColWidth('E:H',14)->mergeCells('B2:D2')->mergeCells('B5:D5')->mergeCells('B6:D6')->mergeCells('B25:H25')->mergeCells('B26:H26')->mergeCells('B27:H27');
    $rows=[[],[null,$title('Tarifele serviciilor CAB-IT Expert')],[null,'Tarife'],[],[null,'Exportat: '.$report['generated'].' | '.$report['group']], [null,...array_map($h,['Categorie','Serviciu / pachet','Tip preț','Text afișat','Sumă','Monedă','Perioadă','TVA','Preț pe website','Pagina serviciului','Ultima modificare','Versiune'])]];
    foreach($report['items'] as $p){
        $date=null;if($p['updated_at']){$d=(new DateTimeImmutable($p['updated_at']))->setTimezone(new DateTimeZone('Europe/Bucharest'));$serial=gmmktime((int)$d->format('H'),(int)$d->format('i'),0,(int)$d->format('m'),(int)$d->format('d'),(int)$d->format('Y'))/86400+25569;$date='<style nf="dd.mm.yyyy hh:mm">'.$serial.'</style>';}
        $rows[]=[null,$t($p['group']),$t($p['name']),['from'=>'De la','fixed'=>'Fix','custom'=>'Text propriu','quote'=>'La ofertă'][$p['mode']],$t($p['label']),$p['mode']==='quote'?null:'<style nf="#,##0.00">'.$p['amount'].'</style>',$p['mode']==='quote'?null:$p['currency'],$t($p['mode']==='quote'?'':($p['period']?:'O singură plată')),$t(cms_price_tax($p)),$t(cms_price_text($p)),'https://cab-it.ro'.$p['url'],$date??'Valoare inițială',(int)$p['revision']];
    }
    $book->addSheet($rows,'Tarife')->setColWidth('A',2)->setColWidth('B',18)->setColWidth('C',48)->setColWidth('D',18)->setColWidth('E',30)->setColWidth('F',14)->setColWidth('G',12)->setColWidth('H:I',20)->setColWidth('J',44)->setColWidth('K',58)->setColWidth('L',25)->setColWidth('M',12)->mergeCells('B2:M2')->mergeCells('B5:M5')->freezePanes('D7')->autoFilter('B6:M'.$end);
    $pages=[[],[null,$title('Prezența tarifelor pe website')],[null,'Pagini'],[],[null,'Pagini conectate la prețurile din CMS.'],[null,$h('Serviciu / pachet'),$h('Pagina asociată')]];
    foreach($report['pages'] as $p)$pages[]=[null,$t($p['name']),$p['url']];
    $book->addSheet($pages,'Pagini')->setColWidth('A',2)->setColWidth('B',49)->setColWidth('C',80)->mergeCells('B2:C2')->freezePanes('B7')->autoFilter('B6:C'.count($pages));
    $book->brand($report['groups']);return $book;
}

function cms_price_report_pdf(array $report): string
{
    require_once __DIR__.'/vendor/tfpdf/font/unifont/ttfonts.php';require_once __DIR__.'/vendor/tfpdf/tfpdf.php';
    $pdf=new class extends tFPDF {
        public string $stamp='';
        public function Header(){ $this->Image(dirname(__DIR__).'/img/logo_home.png',16,13,43);$this->SetFont('DejaVu','',9);$this->SetTextColor(93,117,127);$this->SetXY(95,18);$this->Cell(99,5,'CATALOG SERVICII  /  CAB-IT EXPERT',0,0,'R');$this->SetDrawColor(217,232,229);$this->Line(16,34,194,34);$this->SetY(41); }
        public function Footer(){ $this->SetY(-17);$this->SetFont('DejaVu','',8);$this->SetTextColor(101,121,125);$this->Cell(145,5,'cab-it.ro  |  '.$this->stamp,0,0);$this->Cell(33,5,'Pagina '.$this->PageNo().' / {nb}',0,0,'R'); }
    };
    $pdf->AddFont('DejaVu','','DejaVuSansCondensed.ttf',true);$pdf->AddFont('DejaVu','B','DejaVuSansCondensed-Bold.ttf',true);
    $pdf->SetMargins(16,16,16);$pdf->SetAutoPageBreak(true,24);$pdf->AliasNbPages();$pdf->SetTitle('Catalog de prețuri | CAB-IT Expert',true);$pdf->SetAuthor('CAB-IT Expert');$pdf->stamp=$report['generated'].' (București)';
    $pdf->AddPage();$pdf->SetFont('DejaVu','B',26);$pdf->SetTextColor(23,67,61);$pdf->Cell(178,13,'Servicii. Prețuri. Claritate.',0,1);$pdf->SetFont('DejaVu','',11);$pdf->SetTextColor(80,105,107);$pdf->Cell(178,9,$report['group'],0,1);$pdf->Ln(8);
    $quotes=count(array_filter($report['items'],static fn($p)=>$p['mode']==='quote'));
    foreach([['Servicii și pachete',count($report['items'])],['Cu sumă afișată',count($report['items'])-$quotes],['Ofertă personalizată',$quotes]] as $i=>[$label,$n]){
        $x=16+$i*61;$pdf->SetFillColor(237,246,243);$pdf->Rect($x,79,56,31,'F');$pdf->SetXY($x+5,84);$pdf->SetFont('DejaVu','B',22);$pdf->SetTextColor(21,101,87);$pdf->Cell(46,10,(string)$n);$pdf->SetXY($x+5,98);$pdf->SetFont('DejaVu','',9);$pdf->Cell(46,5,$label);
    }
    $pdf->SetXY(16,125);$pdf->SetFont('DejaVu','B',14);$pdf->SetTextColor(31,65,66);$pdf->Cell(178,9,'Portofoliul serviciilor',0,1);$pdf->Ln(3);
    $max=max($report['groups']);foreach($report['groups'] as $label=>$n){$y=$pdf->GetY();$pdf->SetFont('DejaVu','',11);$pdf->SetTextColor(66,91,97);$pdf->Cell(43,10,$label);$pdf->SetFillColor(232,241,239);$pdf->Rect(62,$y+3,110,4,'F');$pdf->SetFillColor(30,137,119);$pdf->Rect(62,$y+3,110*$n/$max,4,'F');$pdf->SetXY(177,$y);$pdf->Cell(17,10,(string)$n,0,1,'R');$pdf->Ln(3);}
    $pdf->Ln(9);$pdf->SetFont('DejaVu','',10);$pdf->SetTextColor(83,103,109);$pdf->MultiCell(178,6,'Tarifele de mai jos păstrează moneda, perioada și mențiunea TVA din CMS. O ofertă personalizată se stabilește după cerințele proiectului. Raportul reflectă prețurile salvate la momentul exportului.');
    $pdf->Ln(5);$pdf->SetTextColor(20,115,98);$pdf->Write(6,'Vezi prețurile actuale pe cab-it.ro/preturi/','https://cab-it.ro/preturi/');
    $category=null;
    foreach($report['items'] as $p){
        if($category===null||$pdf->GetY()>236){$pdf->AddPage();$category=null;}
        if($category!==$p['group']){$category=$p['group'];$pdf->SetFont('DejaVu','B',13);$pdf->SetTextColor(21,101,87);$pdf->Cell(178,9,$category,0,1);}
        $pdf->SetFont('DejaVu','B',11);$pdf->SetTextColor(29,55,64);$pdf->MultiCell(178,6,$p['name']);
        $pdf->SetFont('DejaVu','B',14);$pdf->SetTextColor(19,111,97);$pdf->MultiCell(178,7,str_replace('EUR','€',cms_price_text($p)));
        $pdf->SetFont('DejaVu','',9);$pdf->SetTextColor(100,115,123);$pdf->Cell(178,5,cms_price_tax($p)?:($p['mode']==='quote'?'Preț stabilit prin ofertă':'Fără mențiune TVA'),0,1);
        $pdf->SetTextColor(52,106,144);$pdf->Write(5,'Pagina serviciului: cab-it.ro'.$p['url'],'https://cab-it.ro'.$p['url']);$pdf->Ln(6);$pdf->SetDrawColor(226,235,233);$pdf->Line(16,$pdf->GetY(),194,$pdf->GetY());$pdf->Ln(3);
    }
    return $pdf->Output('S');
}
