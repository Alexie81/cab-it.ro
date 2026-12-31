<?php
declare(strict_types=1);

function cms_price_defaults(): array
{
    $items = [
        ['website','Site de prezentare','Website',999,'','/servicii/creare-site-web/'],
        ['shop','Magazin online · până la 100 de produse','Website',1799,'','/servicii/creare-magazin-online/'],
        ['shop500','Magazin online · 101–500 de produse','Website',2399,'','/servicii/creare-magazin-online/'],
        ['shoplarge','Magazin online · peste 500 de produse','Website',3199,'','/servicii/creare-magazin-online/'],
        ['seo_once','Optimizare SEO punctuală','SEO',850,'','/servicii/seo/'],
        ['seo_monthly','Abonament SEO','SEO',1399,'/ lună','/servicii/seo/'],
        ['ads','Google, Meta și TikTok Ads','Promovare',649,'/ lună','/servicii/reclame-platite/'],
        ['seo_local','SEO local și Google Maps','SEO',null,'','/servicii/seo-local/'],
        ['social','Administrare social media','Promovare',null,'','/servicii/social-media/'],
        ['automation','Automatizări și integrări AI','Automatizări',null,'','/servicii/integrari-digitale/'],
        ['cro','Optimizarea conversiilor','Analiză',null,'','/servicii/optimizare-conversii/'],
        ['analysis','Analiză digitală aprofundată','Analiză',null,'','/servicii/analiza-digitala/'],
        ['ai_visibility','Vizibilitate în căutările AI','SEO',null,'','/servicii/seo/#vizibilitate-ai'],
    ];
    $result=[];
    foreach($items as [$id,$name,$group,$amount,$period,$url])$result[$id]=compact('id','name','group','amount','period','url')+['mode'=>$amount===null?'quote':'from','label'=>$amount===null?'Ofertă personalizată':'de la','currency'=>'RON','tax'=>'without','revision'=>1,'updated_at'=>null];
    return $result;
}

function cms_price_schema(PDO $db): void
{
    $db->exec('CREATE TABLE IF NOT EXISTS service_prices (id TEXT PRIMARY KEY, payload TEXT NOT NULL, revision INTEGER NOT NULL DEFAULT 1, updated_at TEXT NOT NULL)');
}
function cms_price_catalog(PDO $db): array
{
    cms_price_schema($db);$items=cms_price_defaults();
    foreach($db->query('SELECT * FROM service_prices') as $row){if(isset($items[$row['id']]))$items[$row['id']]=array_replace($items[$row['id']],json_decode($row['payload'],true,16,JSON_THROW_ON_ERROR),['revision'=>(int)$row['revision'],'updated_at'=>$row['updated_at']]);}
    return $items;
}
function cms_price_text(array $price): string
{
    if($price['mode']==='quote')return $price['label'];
    return trim($price['label'].' '.cms_price_number($price['amount']).' '.($price['currency']==='RON'?'lei':'EUR').' '.$price['period']);
}
function cms_price_offer_periods(int $count): string
{
    return $count === 1 ? 'prima perioadă de facturare' : 'primele '.$count.' perioade de facturare';
}
function cms_price_number($amount): string {return number_format((float)$amount,round((float)$amount,2)!==floor((float)$amount)?2:0,',','.');}
function cms_price_tax(array $price): string {return $price['mode']==='quote'?'':['without'=>'fără TVA','included'=>'TVA inclus','none'=>''][$price['tax']];}
function cms_price_validate(array $input): array
{
    $allowed=['mode','label','amount','currency','period','tax'];$out=[];
    foreach($allowed as $key){if(!isset($input[$key])||!is_string($input[$key]))throw new InvalidArgumentException('Completează toate câmpurile prețului.');$out[$key]=trim($input[$key]);}
    if(!in_array($out['mode'],['from','fixed','custom','quote'],true)||!in_array($out['currency'],['RON','EUR'],true)||!in_array($out['tax'],['without','included','none'],true))throw new InvalidArgumentException('Alege opțiunile din listă.');
    if($out['mode']==='from')$out['label']='de la';
    if($out['mode']==='fixed')$out['label']='fix';
    foreach(['label'=>48,'period'=>32] as $key=>$limit){if(mb_strlen($out[$key])>$limit||preg_match('/[<>\x00-\x1f]/u',$out[$key]))throw new InvalidArgumentException('Textul este prea lung sau conține caractere nepermise.');}
    if($out['label']===''&&$out['mode']==='quote')throw new InvalidArgumentException('Scrie textul afișat în locul sumei.');
    $amount=str_replace(',','.',$out['amount']);
    if($out['mode']!=='quote'&&(!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D',$amount)||(float)$amount>99999999))throw new InvalidArgumentException('Introdu o sumă între 0 și 99.999.999, cu maximum două zecimale.');
    $out['amount']=$out['mode']==='quote'?null:round((float)$amount,2);
    return $out;
}

/** Templates identify each service before rendering, even if two edited prices become equal. */
function cms_price_tokens(string $template,array $catalog,bool $html=true): string
{
    return preg_replace_callback('/\{\{price:([a-z_0-9]+):([a-z]+)\}\}/',static function($m)use($catalog,$html){
        $p=$catalog[$m[1]]??null;if(!$p)throw new RuntimeException('Tarif necunoscut în șablon.');
        $quote=$p['mode']==='quote';
        $value=match($m[2]){'full'=>cms_price_text($p),'label'=>$quote?'':$p['label'],'amount'=>$quote?$p['label']:cms_price_number($p['amount']),'currency'=>$quote?'':($p['currency']==='RON'?'lei':'EUR'),'period'=>$quote?'':$p['period'],'tax'=>cms_price_tax($p),default=>throw new RuntimeException('Câmp de tarif necunoscut.')};
        return $html?htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'):$value;
    },$template);
}

function cms_price_schema_values($node,array $catalog)
{
    if(is_string($node))return cms_price_tokens($node,$catalog,false);
    if(!is_array($node))return $node;
    if(isset($node['_cmsPrice'])){
        $p=$catalog[$node['_cmsPrice']];unset($node['_cmsPrice'],$node['priceSpecification']);
        if($p['mode']!=='quote'){$spec=['@type'=>'UnitPriceSpecification',($p['mode']==='from'?'minPrice':'price')=>$p['amount'],'priceCurrency'=>$p['currency']];if($p['period']!=='')$spec['unitText']=trim($p['period'],'/ ');if($p['tax']!=='none')$spec['valueAddedTaxIncluded']=$p['tax']==='included';if(isset($p['_offer'])){if($p['_offer']['ends_at']!=='')$spec['validThrough']=(new DateTimeImmutable($p['_offer']['ends_at'],new DateTimeZone('Europe/Bucharest')))->format(DATE_ATOM);$spec['description']='Tarif orientativ; plafon o singură dată pe proiect. '.($p['period']!==''?ucfirst(cms_price_offer_periods((int)$p['_offer']['periods'])).'.':'');}$node['priceSpecification']=$spec;}
    }
    foreach($node as $key=>$value)$node[$key]=cms_price_schema_values($value,$catalog);return $node;
}

/** Keep the prefix separate so both amounts can be converted without repeating it. */
function cms_price_website_intro(array $price): string
{
    $current = $price;
    unset($current['_offer']);
    $quoted = $current['mode'] === 'quote';
    $label = cms_price_tokens('{{price:website:label}}', ['website'=>$current]);
    if (!$quoted) $current['label'] = '';
    $amount = static fn(array $p) => cms_price_display_tokens('{{price:website:full}}', ['website'=>$p]);
    $html = '<div class="web-intro-price">'.($label !== '' ? '<span>'.$label.'</span>' : '')
        .'<strong>'.$amount($current).'</strong>';
    $oldAmount = $price['_offer']['old_amount'] ?? null;
    if (!$quoted && $oldAmount > 0 && $oldAmount > $current['amount']) {
        $previous = $current;
        $previous['amount'] = $oldAmount;
        $percent = round(100 * ($oldAmount - $current['amount']) / $oldAmount, 2);
        $html .= '<del aria-label="Tarif anterior">'.$amount($previous).'</del>';
        if ($percent > 0) $html .= '<b>−'.cms_price_number($percent).'%</b>';
    }
    $tax = cms_price_tax($price);
    $note = $quoted ? 'Estimare personalizată' : 'Preț orientativ'.($tax ? ', '.$tax : '');
    return $html.'</div><div class="web-intro-terms">'.$note
        .'<a href="#oferta">Detalii ofertă <span aria-hidden="true">↗</span></a></div>';
}

function cms_price_render_block(array $block,array $catalog): string
{
    if ($block['kind'] === 'website-intro') return cms_price_website_intro($catalog['website']);
    if($block['kind']==='schema')return '<script type="application/ld+json">'.json_encode(cms_price_schema_values($block['template'],$catalog),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP).'</script>';
    $html=cms_price_display_tokens($block['template'],$catalog);
    if(preg_match('/\{\{price:([a-z_0-9]+):/',$block['template'],$match)&&preg_match('/^<(p|h3|div)\b/',$html))$html=preg_replace('/^(<[a-z0-9]+)/','$1 data-cms-price-mode="'.$catalog[$match[1]]['mode'].'"',$html,1);
    if(str_contains($html,'data-offer-note=')){
        $dom=new DOMDocument('1.0','UTF-8');$previous=libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="offer-render-root">'.$html.'</div>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD|LIBXML_NONET);
        libxml_clear_errors();libxml_use_internal_errors($previous);$xpath=new DOMXPath($dom);
        foreach($xpath->query('//*[@data-offer-note]') as $amount){
            $container=$amount->parentNode;while($container->parentNode&&$container->parentNode instanceof DOMElement&&$container->parentNode->getAttribute('id')!=='offer-render-root'&&!in_array(strtolower($container->nodeName),['p','h3','div'],true))$container=$container->parentNode;
            $text = $amount->getAttribute('data-offer-note');
            $amount->removeAttribute('data-offer-note');
            // Share identical conditions only within the same paragraph or price block.
            foreach ($xpath->query('./small[@class="cabit-offer-note"]', $container) as $existing) {
                if ($existing->textContent === $text) continue 2;
            }
            $note = $dom->createElement('small');
            $note->setAttribute('class', 'cabit-offer-note');
            $note->appendChild($dom->createTextNode($text));
            $container->appendChild($note);
        }
        $html='';foreach($dom->getElementById('offer-render-root')->childNodes as $child)$html.=$dom->saveHTML($child);
    }
    return $html;
}

/** Annotate only visible amounts. Metadata, attributes and structured data retain the CMS base price. */
function cms_price_display_tokens(string $template,array $catalog): string
{
    $parts=preg_split('/(<[^>]*>)/s',$template,-1,PREG_SPLIT_DELIM_CAPTURE);$raw=false;
    foreach($parts as &$part){
        if(str_starts_with($part,'<')){
            if(preg_match('~^<(title|script|style|textarea)\b~i',$part))$raw=true;
            elseif(preg_match('~^</(title|script|style|textarea)\b~i',$part))$raw=false;
            $part=cms_price_tokens($part,$catalog);continue;
        }
        if($raw){$part=cms_price_tokens($part,$catalog);continue;}
        $part=preg_replace_callback('/\{\{price:([a-z_0-9]+):(full|amount|currency)\}\}/',static function($m)use($catalog){
            $p=$catalog[$m[1]];$text=cms_price_tokens($m[0],$catalog);
            if($p['mode']==='quote')return $text;
            $attrs=['id'=>$p['id'],'field'=>$m[2],'amount'=>(string)$p['amount'],'currency'=>$p['currency'],'label'=>$p['label'],'period'=>$p['period']];$html='<cabit-money';
            foreach($attrs as $key=>$value)$html.=' data-price-'.$key.'="'.htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'"';
            $money=$html.'>'.$text.'</cabit-money>';
            if(isset($p['_offer'])&&$m[2]!=='currency'){
                $old=$p;$old['amount']=$p['_offer']['old_amount'];unset($old['_offer']);
                $oldHtml=cms_price_display_tokens($m[0],[$p['id']=>$old]);
                $note='Reducere plafonată o singură dată pe proiect'.($p['_offer']['cap_ron']!==null?' la '.cms_price_number($p['_offer']['cap_ron']).' lei':'').'.';
                if($p['period']!=='')$note.=' Tarif lunar echivalent pentru '.cms_price_offer_periods((int)$p['_offer']['periods']).'. Apoi se aplică tariful de bază. Rotunjirea se regularizează în oferta finală.';
                $money='<span class="cabit-offer-price" data-offer-note="'.htmlspecialchars($note.' Tarife orientative, nu total contractual.',ENT_QUOTES,'UTF-8').'"><del aria-label="Tarif anterior">'.$oldHtml.'</del><ins>'.$money.'</ins></span>';
            }
            return $money;
        },$part);
        $part=cms_price_tokens($part,$catalog);
    }unset($part);
    return implode('',$parts);
}

function cms_price_save(PDO $db,array $input,string $root): array
{
    $id=$input['id']??null;$version=$input['revision']??null;
    if(!is_string($id)||!isset(cms_price_defaults()[$id]))throw new OutOfBoundsException('Tariful nu există.');
    if(!is_int($version))throw new InvalidArgumentException('Versiune invalidă. Reîncarcă pagina.');
    $values=cms_price_validate($input);cms_price_schema($db);
    $lock=fopen($root.'/storage/service-prices.lock','c');if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException('Nu putem salva acum.');
    $written=[];$staged=[];$backups=[];$temps=[];$pageDocuments=[];
    try{
        $db->beginTransaction();$catalog=cms_price_catalog($db);
        if($catalog[$id]['revision']!==$version)throw new UnexpectedValueException('Acest tarif a fost modificat între timp. Reîncarcă lista înainte de salvare.');
        $now=date(DATE_ATOM);$catalog[$id]=array_replace($catalog[$id],$values,['revision'=>$version+1,'updated_at'=>$now]);
        $manifest=json_decode(file_get_contents(__DIR__.'/pricing-bindings.json'),true,512,JSON_THROW_ON_ERROR);
        foreach($manifest['files'] as $relative=>$blocks){
            if(!preg_match('~^(?:index\.html|preturi/index\.html|servicii/(?:[a-z-]+/)?index\.html)$~D',$relative))throw new RuntimeException('Destinație de publicare invalidă.');
            $path=$root.'/'.$relative;$source=file_get_contents($path);$next=$source;
            foreach($blocks as $block){$start='<!--cms-price:'.$block['id'].'-->';$end='<!--/cms-price:'.$block['id'].'-->';
                if(substr_count($next,$start)!==1||substr_count($next,$end)!==1)throw new RuntimeException('Legătura cu prețurile lipsește din pagina '.$relative.'.');
                $a=strpos($next,$start)+strlen($start);$b=strpos($next,$end,$a);$next=substr($next,0,$a).cms_price_render_block($block,$catalog).substr($next,$b);
            }
            $pageDocuments[$relative]=$next;
            if($next!==$source){$staged[$path]=$next;$staged[$path.'.gz']=gzencode($next,9);}
        }
        $public=array_map(static fn($p)=>array_intersect_key($p,array_flip(['id','name','mode','label','amount','currency','period','tax'])),$catalog);
        $staged[$root.'/service-prices.json']=json_encode(['prices'=>$public,'updated'=>$now],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG);
        $staged[$root.'/service-prices.json.gz']=gzencode($staged[$root.'/service-prices.json'],9);
        $knowledge=$root.'/ai-knowledge-base.json';
        if(is_file($knowledge)){
            $data=json_decode(file_get_contents($knowledge),true,512,JSON_THROW_ON_ERROR);
            foreach($data['documents'] as &$document){
                $relative=ltrim((string)parse_url($document['url']??'',PHP_URL_PATH),'/').'index.html';
                if(!isset($pageDocuments[$relative]))continue;
                $dom=new DOMDocument();$previous=libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.$pageDocuments[$relative],LIBXML_NONET);libxml_clear_errors();libxml_use_internal_errors($previous);$xp=new DOMXPath($dom);
                $document['title']=$xp->evaluate('string(//title[1])');$document['summary']=$xp->evaluate('string(//meta[@name="description"]/@content)');$document['updated']=date('Y-m-d');
                $text=[];foreach($xp->query('//main//*[self::h1 or self::h2 or self::h3 or self::p or self::dt or self::dd or self::summary][not(ancestor::nav) and not(ancestor::form)]') as $n)$text[]=trim(preg_replace('/\s+/u',' ',$n->textContent));$document['content']=implode(' ',$text);
                foreach($xp->query('//script[@type="application/ld+json"]') as $script){$g=json_decode($script->textContent,true);foreach($g['@graph']??[] as $node)if(($node['@type']??'')==='Service'&&isset($node['hasOfferCatalog']))$document['offers']=$node['hasOfferCatalog']['itemListElement'];}
            }unset($document);$staged[$knowledge]=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);$staged[$knowledge.'.gz']=gzencode($staged[$knowledge],9);
        }
        $llms=$root.'/llms.txt';
        if(is_file($llms)){$text=file_get_contents($llms);$text=preg_replace('~\n<!--cms-prices-->.*?<!--/cms-prices-->\n?~s',"\n",$text);$lines=[];$byUrl=[];foreach($catalog as $p){$description=$p['name'].': '.cms_price_text($p).(cms_price_tax($p)?' · '.cms_price_tax($p):'');$lines[]='- '.$description.'. https://cab-it.ro'.$p['url'];$byUrl[$p['url']][]=$description;}
            foreach($byUrl as $url=>$descriptions)$text=preg_replace_callback('~^(- \[[^\n]*?\]\(https://cab-it\.ro'.preg_quote($url,'~').'\):)[^\n]*~m',static fn($m)=>$m[1].' '.implode('; ',$descriptions).'.',$text);
            $text=rtrim($text)."\n\n<!--cms-prices-->\n## Tarife curente pentru servicii\n\n".implode("\n",$lines)."\n<!--/cms-prices-->\n";$staged[$llms]=$text;$staged[$llms.'.gz']=gzencode($text,9);}
        $core=$root.'/ai/data/CAB_IT_commercial_core.json';
        if(is_file($core)){$data=json_decode(file_get_contents($core),true,512,JSON_THROW_ON_ERROR);$map=['website_price_from'=>'website','ecommerce_price_from'=>'shop','ecommerce_price_100_500'=>'shop500','ecommerce_price_over_500'=>'shoplarge','ads_price_from'=>'ads'];foreach($data['facts'] as &$fact){if(isset($map[$fact['key']])){$p=$catalog[$map[$fact['key']]];$fact['value']=$p['name'].': '.cms_price_text($p).(cms_price_tax($p)!==''?', '.cms_price_tax($p):'').'.';}if($fact['key']==='ecommerce_scope_base')$fact['value']='Pachetul pentru până la 100 de produse: '.cms_price_text($catalog['shop']).'.';}unset($fact);$data['verified_date']=date('Y-m-d');$staged[$core]=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT);}
        // Stage every target first. No public page changes on a validation or write failure.
        foreach($staged as $path=>$bytes){$backups[$path]=is_file($path)?file_get_contents($path):null;$tmp=$path.'.price-'.bin2hex(random_bytes(6));$temps[]=$tmp;if(file_put_contents($tmp,$bytes,LOCK_EX)!==strlen($bytes))throw new RuntimeException('Nu putem pregăti toate paginile.');$staged[$path]=['temp'=>$tmp,'bytes'=>$bytes];}
        foreach($staged as $path=>$item){if((is_file($path)?file_get_contents($path):null)!==$backups[$path])throw new UnexpectedValueException('O pagină a fost modificată între timp. Reîncearcă salvarea.');if(!rename($item['temp'],$path))throw new RuntimeException('Nu putem publica toate paginile.');$written[]=$path;}
        $db->prepare('INSERT INTO service_prices VALUES(?,?,?,?) ON CONFLICT(id) DO UPDATE SET payload=excluded.payload,revision=excluded.revision,updated_at=excluded.updated_at')->execute([$id,json_encode($values,JSON_UNESCAPED_UNICODE),$version+1,$now]);$db->commit();
        return ['item'=>$catalog[$id],'pages'=>count($manifest['files'])];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();foreach(array_reverse($written) as $path){if($backups[$path]===null)unlink($path);else file_put_contents($path,$backups[$path],LOCK_EX);}throw $e;}
    finally{foreach($temps as $tmp)if(is_file($tmp))unlink($tmp);flock($lock,LOCK_UN);fclose($lock);}
}
