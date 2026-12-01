<?php
declare(strict_types=1);

/** Local intent parsing: no customer data leaves the CMS. */
function cms_audit_normalize(string $value): string
{
    $value = mb_strtolower($value, 'UTF-8');
    return strtr($value, ['ă'=>'a','â'=>'a','î'=>'i','ș'=>'s','ş'=>'s','ț'=>'t','ţ'=>'t','é'=>'e','è'=>'e','á'=>'a','ó'=>'o','ü'=>'u']);
}

function cms_audit_search_plan(string $query, DateTimeImmutable $today): array
{
    $query = cms_audit_normalize($query);
    $plan = ['terms'=>[], 'statuses'=>[], 'from'=>null, 'until'=>null, 'phone'=>null, 'hints'=>[]];
    // Quotes let names/phrases containing status words remain literal.
    $quoted=[];
    $query=preg_replace_callback('/"([^"]+)"/u', static function($match) use (&$quoted) { $quoted[]=$match[1]; return ' '; }, $query);
    $query=preg_replace_callback('~(?:https?://|www\.)\S+|[^\s]+@[^\s]+|[a-z0-9][a-z0-9.-]*\.[a-z]{2,}(?:/\S*)?~u',static function($match) use (&$quoted){$quoted[]=$match[0];return ' ';},$query);
    $patterns = [
        '/\b(?:nelivrate?|netrimise?|nefinalizate?|fara livrare|nu sunt livrate)\b/u'=>[['new','in_progress'],'Nelivrate'],
        '/\b(?:in lucru|in curs|in desfasurare|preluate|procesare)\b/u'=>[['in_progress'],'În lucru'],
        '/\b(?:noi|noua|nou|nepreluate|neincepute|in asteptare)\b/u'=>[['new'],'Noi'],
        '/\b(?:livrate?|trimise?|finalizate?|terminate?)\b/u'=>[['delivered'],'Livrate'],
    ];
    foreach($patterns as $pattern=>[$statuses,$hint]) {
        if(preg_match($pattern,$query)) { $plan['statuses']=array_values(array_unique(array_merge($plan['statuses'],$statuses)));$plan['hints'][]=$hint;$query=preg_replace($pattern,' ',$query); }
    }
    $dates = [
        '/\b(?:astazi|azi)\b/u'=>[$today,$today,'Astăzi'],
        '/\bieri\b/u'=>[$today->modify('-1 day'),$today->modify('-1 day'),'Ieri'],
        '/\b(?:luna aceasta|luna asta|aceasta luna)\b/u'=>[$today->modify('first day of this month'),$today,'Luna aceasta'],
        '/\b(?:luna trecuta|luna anterioara)\b/u'=>[$today->modify('first day of last month'),$today->modify('last day of last month'),'Luna trecută'],
        '/\b(?:saptamana aceasta|saptamana asta)\b/u'=>[$today->modify('monday this week'),$today,'Săptămâna aceasta'],
    ];
    foreach($dates as $pattern=>[$from,$until,$hint]) {
        if(preg_match($pattern,$query)) { $plan['from']=$from;$plan['until']=$until;$plan['hints'][]=$hint;$query=preg_replace($pattern,' ',$query);break; }
    }
    if(!$plan['from'] && preg_match('/\bultimele\s+(\d{1,3})\s+zile\b/u',$query,$match)) {
        $days=max(1,min(365,(int)$match[1]));$plan['from']=$today->modify('-'.($days-1).' days');$plan['until']=$today;$plan['hints'][]='Ultimele '.$days.' zile';$query=str_replace($match[0],' ',$query);
    }
    foreach(['/\bfara (?:numar de )?telefon\b/u'=>false,'/\bcu (?:numar de )?telefon\b/u'=>true] as $pattern=>$present) {
        if(preg_match($pattern,$query)) { $plan['phone']=$present;$plan['hints'][]=$present?'Cu telefon':'Fără telefon';$query=preg_replace($pattern,' ',$query); }
    }
    // Phrases such as "audituri despre viteza site-ului" resolve to the meaningful terms.
    $query=preg_replace('/\b(?:arata|arata-mi|afiseaza|gaseste|cauta|vreau|vad|audituri|auditurile|audit|solicitari|solicitarile|solicitare|cereri|cererile|care|sunt|pentru|despre|clientul|clientului|de|din|cu|la|pe|si|sau|in|un|o|ale|toate|toti)\b/u',' ',$query);
    $query=str_replace(['site-ului','website-ului','https://','http://','www.'],['site','website','','',''],$query);
    // Telephone fragments remain one exact digit sequence regardless of display spacing.
    $query=preg_replace_callback('/\+?\d[\d ()-]{4,}\d/u',static fn($m)=>preg_replace('/\D/','',$m[0]),$query);
    $terms=preg_split('/\s+/u',trim($query),-1,PREG_SPLIT_NO_EMPTY);
    $plan['terms']=array_slice(array_values(array_unique(array_merge($quoted,$terms))),0,16);
    if($plan['terms']) $plan['hints'][]='Nume, contacte și notițe';
    return $plan;
}

function cms_audit_search_score(string $name, string $email, string $phone, string $website, string $notes, string $jsonTerms): int
{
    static $cache=[];
    $terms=$cache[$jsonTerms] ??= json_decode($jsonTerms,true) ?: [];
    if(!$terms)return 1;
    $identity=cms_audit_normalize($name.' '.$email.' '.$website);
    $body=$identity.' '.cms_audit_normalize($notes);
    $words=preg_split('/[^a-z0-9]+/',$body,-1,PREG_SPLIT_NO_EMPTY);
    $digits=preg_replace('/\D/','',$phone);
    $aliases=[
        ['site','website','web'],['viteza','performanta','lent','lenta','incarcare','rapid'],
        ['mobil','mobile','responsive','iphone'],['seo','indexare','indexat','google'],
        ['formular','formulare','contact'],['conversii','conversie','vanzari','vanzare'],
        ['magazin','ecommerce','e-commerce','shop'],['demo','demonstrativ'],
    ];
    $score=0;
    foreach($terms as $term) {
        if(ctype_digit($term)) {
            $localDigits=preg_replace('/^(?:0040|40)(?=7)/','0',$digits);
            $localTerm=preg_replace('/^(?:0040|40)(?=7)/','0',$term);
            if(!str_contains($digits,$term) && !str_contains($localDigits,$localTerm))return 0;
            $score+=8;continue;
        }
        if(str_contains($identity,$term)){$score+=10;continue;}
        if(str_contains($body,$term)){$score+=6;continue;}
        $matched=false;
        foreach($aliases as $group) {
            if(!in_array($term,$group,true))continue;
            foreach($group as $variant) if(in_array($variant,$words,true)){$matched=true;break 2;}
        }
        if($matched){$score+=3;continue;}
        // Fuzzy matching is for words only; never guess telephone numbers or addresses.
        if(preg_match('/^[a-z]{5,}$/D',$term)) {
            $limit=strlen($term)>=9?2:1;
            foreach($words as $word) if(abs(strlen($word)-strlen($term))<=$limit && levenshtein($term,$word)<=$limit){$matched=true;break;}
        }
        if(!$matched)return 0;
        $score++;
    }
    return $score;
}

function cms_audit_register_search(PDO $pdo): void
{
    $pdo->sqliteCreateFunction('cabit_audit_search',static fn($name,$email,$phone,$website,$notes,$terms)=>cms_audit_search_score((string)$name,(string)$email,(string)$phone,(string)$website,(string)$notes,(string)$terms),6);
}
