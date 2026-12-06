"""Check real rendered pages and regenerated sources. No form submissions or contact launches.
Usage: python scripts/validate-commercial-proof.py [http://127.0.0.1:8090]
"""
import importlib.util
import json
from pathlib import Path
import re
import sys
import urllib.request
from urllib.parse import urljoin, urlsplit
from bs4 import BeautifulSoup

sys.stdout.reconfigure(encoding='utf-8')
ROOT=Path(__file__).resolve().parents[1]
BASE=sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8090'
spec=importlib.util.spec_from_file_location('commercial',ROOT/'scripts/build-commercial-services.py');m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
def get(path):
    with urllib.request.urlopen(BASE+path,timeout=45) as r:
        assert r.status==200,(path,r.status)
        return r.read().decode('utf-8')

report=[];destinations=set()
for slug,(anchor,name,title,description) in m.CONFIG.items():
    path='/servicii/'+slug+'/'
    source=(ROOT/path.lstrip('/')/'index.html').read_text(encoding='utf-8')
    assert m.transform(source,slug)==source,'Builder must be idempotent'
    s=BeautifulSoup(get(path),'html.parser');block=s.select_one('#'+anchor)
    assert block and len(s.select('.commercial-focus'))==1,path
    assert s.title.get_text()==title and len(s.select('h1'))==1,path
    assert s.select_one('link[rel=canonical]')['href']=='https://cab-it.ro'+path
    assert 'noindex' not in s.select_one('meta[name=robots]').get('content','')
    for tag in block.select('a[href]'):
        href=tag['href']
        if href.startswith('tel:'):assert href=='tel:+40771532949'
        elif 'wa.me/' in href:assert urlsplit(href).path=='/40771532949'
        elif href.startswith('/'):destinations.add(href)
    assert block.select('a[href^="tel:"]') and block.select('a[href^="https://wa.me/"]')
    for image in block.select('img'):
        assert image.get('alt') and image.get('width') and image.get('height')
        get(image['src']) if not re.search(r'\.(?:png|webp|jpg)$',image['src']) else None
        assert (ROOT/image['src'].lstrip('/')).is_file()
    graph=[n for tag in s.select('script[type="application/ld+json"]') for n in json.loads(tag.string or tag.text).get('@graph',[])]
    focus=[n for n in graph if n.get('@id','').endswith('#commercial-service')]
    assert len(focus)==1 and focus[0]['name']==name
    report.append({'page':path,'canonical':True,'schema':True,'contact_links':True,'source_idempotent':True,'discovery_phrase':block.select_one('h2').get_text(' ',strip=True)})

for slug,phrase in [('uncle-shu','Uncle Shu: de la meniul administrat'),('gshop-app-crm-service','ce demonstrează produsul')]:
    path='/portofoliu/'+slug+'/'
    s=BeautifulSoup(get(path),'html.parser');assert phrase in s.get_text(' ',strip=True)
    assert s.select_one('#case-implementation')
    graphs=[json.loads(t.string or t.text) for t in s.select('script[type="application/ld+json"]')]
    assert any(n.get('dateModified')=='2026-12-06' for g in graphs for n in g.get('@graph',[]))
    report.append({'page':path,'evidence':True,'schema_lastmod':True,'discovery_phrase':phrase})

kb=json.loads(get('/ai-knowledge-base.json'))['documents']
for page in report:
    matches=[d for d in kb if d.get('url')=='https://cab-it.ro'+page['page']]
    assert len(matches)==1,('Discovery must contain exactly one record',page['page'],len(matches))
    assert page.pop('discovery_phrase') in matches[0]['content'],('New service/proof missing from discovery',page['page'])
    page['ai_discovery']=True

# Check local linked pages from their source without sending contact requests.
for href in destinations:
    parts=urlsplit(href);file=ROOT/parts.path.lstrip('/')/'index.html'
    assert file.is_file(),href
    if parts.fragment:
        markup=get(parts.path) if parts.path.startswith('/blog/') else file.read_text(encoding='utf-8')
        target=BeautifulSoup(markup,'html.parser')
        assert target.find(id=parts.fragment),href
print(json.dumps({'ok':True,'pages':report,'linked_destinations':sorted(destinations)},ensure_ascii=False,indent=2))
