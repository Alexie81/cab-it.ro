"""One-time binding of existing commercial price fragments; preserves surrounding HTML.

Run once with --write on an unbound checkout. Never use amount-based replacement
after migration: CMS saves use the service identifiers in pricing-bindings.json.
"""
from pathlib import Path
from html.parser import HTMLParser
import json, re, sys, gzip

sys.stdout.reconfigure(encoding='utf-8')
ROOT=Path(__file__).resolve().parents[1]
AMOUNTS={'999':'website','1799':'shop','2399':'shop500','3199':'shoplarge','850':'seo_once','1399':'seo_monthly','649':'ads'}
PATHS={'creare-site-web':'website','creare-magazin-online':'shop','seo':'seo_once','seo-local':'seo_local','reclame-platite':'ads','social-media':'social','integrari-digitale':'automation','optimizare-conversii':'cro','analiza-digitala':'analysis'}
MONEY=re.compile(r'(?<![\d.])(?:(?:de la|fix|începând de la)\s+)?(999|1[. ]?799|2[. ]?399|3[. ]?199|850|1[. ]?399|649)\s*lei(?:\s*(?:/\s*lună|pe lună))?',re.I)
def key(n):return AMOUNTS[re.sub(r'[. ]','',n)]
def token(k,field='full'):return '{{price:'+k+':'+field+'}}'
def plain(s):
    # A neutral sentence stays grammatical when the editor switches to a fixed price or a quote.
    s=re.sub(r'\bpornește\s+(?=de la\s+\d)','este ',s,flags=re.I)
    s=MONEY.sub(lambda m:token(key(m[1])),s)
    keys=set(re.findall(r'\{\{price:([^:]+):',s))
    if len(keys)==1:s=re.sub(r'[Ff]ără TVA',token(next(iter(keys)),'tax'),s)
    elif len(keys)>1:
        s=s.replace('Tarifele sunt fără TVA.','Condițiile de TVA sunt precizate la fiecare pachet.').replace(', fără TVA.', '.').replace(' · fără TVA','')
    return s
def schema(n,default=None):
    if isinstance(n,str):
        value=plain(n)
        return re.sub(r'[Ff]ără TVA',token(default,'tax'),value) if default=='ads' else value
    if isinstance(n,list):return [schema(x,default) for x in n]
    if isinstance(n,dict):
        n={k:schema(v,default) for k,v in n.items()};spec=n.get('priceSpecification',{})
        if isinstance(spec,dict):
            a=str(spec.get('minPrice',spec.get('price','')))
            if a in AMOUNTS:n['_cmsPrice']=AMOUNTS[a]
        if n.get('@type')=='Offer' and '_cmsPrice' not in n and default:
            if default=='seo_once':
                if 'AI' in n.get('name',''):n['_cmsPrice']='ai_visibility'
            elif default!='ads':n['_cmsPrice']=default
        return n
    return n
class Parser(HTMLParser):
    def __init__(self,s):
        super().__init__(convert_charrefs=False);self.s=s;self.stack=[];self.nodes=[];self.offsets=[0]+[m.end() for m in re.finditer('\n',s)]
    def pos(self):a,b=self.getpos();return self.offsets[a-1]+b
    def handle_starttag(self,t,a):
        n={'tag':t,'attrs':dict(a),'start':self.pos(),'openend':self.pos()+len(self.get_starttag_text()),'end':None}
        if t in ['meta','img','input','link','br','hr','source','path','circle','use','line','ellipse','rect','polyline']:n['end']=n['openend'];self.nodes.append(n)
        else:self.stack.append(n)
    def handle_endtag(self,t):
        for i in range(len(self.stack)-1,-1,-1):
            if self.stack[i]['tag']==t:
                n=self.stack[i];n['end']=self.pos()+len(t)+3;self.nodes.append(n);self.stack=self.stack[:i];break

def build():
    manifest={'version':1,'files':{}};outputs={}
    files=['index.html','preturi/index.html','servicii/index.html']+['servicii/'+p+'/index.html' for p in PATHS]
    for relative in files:
        path=ROOT/relative;s=path.read_text(encoding='utf-8')
        if '<!--cms-price:' in s:raise RuntimeError('Already bound: '+relative)
        # Local and AI services previously had no standalone price display.
        if relative=='servicii/seo-local/index.html' and 'class="studio-tariff"' not in s:s=s.replace('<p>Trimite-ne site-ul, profilul Google', '<p class="studio-tariff">Ofertă personalizată</p><p>Trimite-ne site-ul, profilul Google',1)
        if relative=='servicii/seo/index.html':s=s.replace('Disponibil și separat, pe bază de ofertă.', 'Disponibil și separat: <span class="cms-ai-price">Ofertă personalizată</span>.',1)
        s=s.replace('Toate tarifele sunt afișate fără TVA.','Condițiile de TVA sunt precizate pentru fiecare serviciu.').replace('Prețuri de pornire, fără TVA. Oferta precizează','Tarifele și condițiile de TVA sunt afișate mai jos. Oferta precizează')
        p=Parser(s);p.feed(s);candidates=[]
        for n in p.nodes:
            raw=s[n['start']:n['end']];txt=re.sub('<[^>]+>','',raw);cls=n['attrs'].get('class','');typ=n['tag'];template=None;kind='html'
            if typ=='script' and n['attrs'].get('type')=='application/ld+json':
                data=json.loads(s[n['openend']:n['end']-9]);new=schema(data,PATHS.get(relative.split('/')[1]) if relative.startswith('servicii/') else None)
                if new!=data:template=new;kind='schema'
            elif typ=='meta' and MONEY.search(raw):template=plain(raw)
            elif cls in ['pricing-amount','seo-amount','ads-rate-amount'] and (m:=MONEY.search(txt)):
                k=key(m[1]);opening=s[n['start']:n['openend']]
                template=opening+'<small>'+token(k,'label')+'</small> <strong>'+token(k,'amount')+'</strong> <span>'+token(k,'currency')+' '+token(k,'period')+'</span> <small class="cms-price-tax">'+token(k,'tax')+'</small></'+typ+'>'
            elif cls=='directory-price':
                # Resolve each directory card from its preceding public service heading/link.
                before=s[:n['start']];at=before.rfind('<h3>');name=before[at:]
                mapping=[('Creare website','website'),('Creare magazin','shop'),('Optimizare SEO','seo_once'),('SEO local','seo_local'),('Google și','ads'),('Administrare social','social'),('Optimizarea conversiilor','cro'),('Audit și','analysis'),('Automatizări','automation')]
                k=next(v for title,v in mapping if title in name)
                template=plain(raw)
                if k=='analysis':template=template.replace('Analiză aprofundată la ofertă personalizată','Analiză aprofundată: '+token(k))
                else:template=template.replace('Ofertă personalizată',token(k))
                template=re.sub(r'[Ff]ără TVA',token(k,'tax'),template)
            elif typ in ['title','p','h1','h2','h3','h4','strong','span','summary','small'] and MONEY.search(txt):
                template=plain(raw)
                # A nested <strong> separates the label from the amount in hero estimates.
                template=re.sub(r'(?i)de la\s*(<strong>)(\{\{price:[a-z_0-9]+:full\}\})',r'\1\2',template)
                keys=re.findall(r'\{\{price:([^:]+):',template)
                if len(set(keys))==1:template=re.sub(r'[Ff]ără TVA',token(keys[0],'tax'),template)
            elif cls in ['studio-tariff','studio-price','cms-ai-price'] or ('Ofertă personalizată' in txt and typ=='strong') or (typ=='h3' and txt=='Preț la ofertă personalizată'):
                if relative.startswith('servicii/') and relative!='servicii/index.html':
                    k='ai_visibility' if cls=='cms-ai-price' or 'cms-ai-price' in raw else PATHS[relative.split('/')[1]]
                    if 'Ofertă personalizată' in raw:template=raw.replace('Ofertă personalizată pe proiect',token(k)).replace('Ofertă personalizată',token(k))
                    elif 'ofertă personalizată' in raw:template=raw.replace('Preț la ofertă personalizată',token(k)).replace('ofertă personalizată',token(k))
            elif relative=='servicii/reclame-platite/index.html' and typ=='p' and re.search(r'[Ff]ără TVA',txt):template=re.sub(r'[Ff]ără TVA',token('ads','tax'),raw)
            if template is not None and template!=raw:candidates.append((n,template,kind))
        # Prefer complete text/price blocks over nested amounts, without wrapping whole sections.
        chosen=[]
        for n,t,k in sorted(candidates,key=lambda x:(x[0]['start'],-x[0]['end'])):
            if any(a['start']<=n['start'] and n['end']<=a['end'] for a,_,_ in chosen):continue
            chosen.append((n,t,k))
        blocks=[]
        for i,(n,t,k) in enumerate(chosen):blocks.append({'id':'p'+str(i+1),'kind':k,'template':t})
        for (n,t,k),b in reversed(list(zip(chosen,blocks))):s=s[:n['start']]+'<!--cms-price:'+b['id']+'-->'+s[n['start']:n['end']]+'<!--/cms-price:'+b['id']+'-->'+s[n['end']:]
        manifest['files'][relative]=blocks;outputs[path]=s
        print(relative+': '+str(len(blocks))+' fragments')
    if '--write' in sys.argv:
        (ROOT/'cabit-cms/pricing-bindings.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2),encoding='utf-8')
        for path,s in outputs.items():path.write_text(s,encoding='utf-8');Path(str(path)+'.gz').write_bytes(gzip.compress(s.encode(),mtime=0))
    else:print('Preview only. Use --write for the one-time migration.')
if __name__=='__main__':build()
