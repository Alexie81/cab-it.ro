"""Regenerate commercial service metadata and optional content extensions without replacing their site shell.

Run after any service-page builder. Source is cabit-cms/data/commercial-services-2026-12-06.
Only marked content, metadata and its own schema nodes are replaced. Base prices are untouched.
"""
from pathlib import Path
import gzip
import html
import json
import re

ROOT = Path(__file__).resolve().parents[1]
SOURCE = ROOT / 'cabit-cms/data/commercial-services-2026-12-06'
CONFIG = {
    'creare-site-web': (None, None, 'Creare site web pentru firme din România | CAB-IT',
        'Site de prezentare sau website personalizat pentru firma ta. Vezi prețul de pornire, ce include proiectul și cum lucrăm, de la design la lansare.'),
    'integrari-digitale': ('crm-service', 'CRM și automatizări pentru service-uri',
        'Automatizări și CRM pentru service-uri, AI și integrări | CAB-IT',
        'Automatizări și CRM pentru service-uri: fișe, devize, roluri și integrări. Vezi G-Shop App, etapele unui pilot și cum stabilim costul la CAB-IT.'),
    'analiza-digitala': ('implementare-ga4', 'Implementare GA4 și verificarea conversiilor',
        'Implementare GA4, conversii și analiză digitală | CAB-IT',
        'Implementare și verificare GA4 pentru formulare, apeluri și WhatsApp. Plan de măsurare, teste documentate și audit website. Cere ofertă CAB-IT.'),
}
START = '<!-- CABIT-COMMERCIAL-FOCUS:START -->'
END = '<!-- CABIT-COMMERCIAL-FOCUS:END -->'

def transform_graph(graph, slug):
    anchor, name, title, description = CONFIG[slug]
    url = 'https://cab-it.ro/servicii/'+slug+'/'
    focus_id = url+'#commercial-service'
    graph['@graph'] = [x for x in graph['@graph'] if x.get('@id') != focus_id]
    for node in graph['@graph']:
        if node.get('@type') == 'Service': node['description'] = description
        if node.get('@type') == 'WebPage': node.update(name=title, description=description)
    if not anchor: return graph
    graph['@graph'].append({'@type':'Service', '@id':focus_id, 'url':url+'#'+anchor, 'name':name,
        'serviceType':name, 'description':description, 'provider':{'@id':'https://cab-it.ro/#organization'},
        'areaServed':{'@type':'Country','name':'România'}, 'mainEntityOfPage':url})
    return graph

def transform(source, slug):
    anchor, name, title, description = CONFIG[slug]
    if not anchor:
        source = re.sub(re.escape(START)+r'.*?'+re.escape(END)+r'\n?', '', source, flags=re.S)
    else:
        block = (SOURCE / (slug + '.html')).read_text(encoding='utf-8').strip()
        marked = START + '\n' + block + '\n' + END
        if START in source:
            source, n = re.subn(re.escape(START)+r'.*?'+re.escape(END), lambda _: marked, source, flags=re.S)
        else:
            # A buyer sees the concrete offer immediately after the existing introductory hero.
            source, n = re.subn(r'(<main\b[^>]*>.*?</section>)', lambda m:m[1]+'\n'+marked, source, count=1, flags=re.S)
        if n != 1: raise ValueError('Expected exactly one content insertion for '+slug)
    source = re.sub(r'<title>.*?</title>', '<title>'+html.escape(title)+'</title>', source, count=1)
    for key, value in [('description', description), ('og:title', title), ('og:description', description), ('twitter:title', title), ('twitter:description', description)]:
        source = re.sub(r'(<meta (?:name|property)="'+re.escape(key)+r'" content=")[^"]*(">)', lambda m:m[1]+html.escape(value,quote=True)+m[2], source, count=1)
    source = re.sub(r'<link rel="stylesheet" href="/assets/css/commercial-focus.css[^"\n]*">', '', source)
    if anchor: source = source.replace('</head>', '<link rel="stylesheet" href="/assets/css/commercial-focus.css?v=20261206-1"></head>')
    source = re.sub(r'/assets/js/seo-service\.js(?:\?[^"\s]*)?', '/assets/js/seo-service.js?v=20261206-2', source)
    schema_match = re.search(r'<script type="application/ld\+json">(.*?)</script>', source, re.S)
    graph = transform_graph(json.loads(schema_match[1]), slug)
    source = source[:schema_match.start(1)] + json.dumps(graph,ensure_ascii=False,separators=(',',':')) + source[schema_match.end(1):]
    if slug == 'integrari-digitale':
        source = source.replace('Aplicația mobilă reunește clienți, devize, lucrări și încasări. Echipa poate urmări aceeași intervenție de la primire până la facturare.',
            'Produs CRM realizat pentru clienți, devize, lucrări și încasări. Lansarea completă a fost amânată de client; capturile prezintă funcțiile, nu rezultate comerciale.')
    return source

def build(slugs=None):
    bindings_path=ROOT/'cabit-cms/pricing-bindings.json'
    bindings=json.loads(bindings_path.read_text(encoding='utf-8'))
    for slug in slugs or CONFIG:
        path=ROOT/'servicii'/slug/'index.html'
        result=transform(path.read_text(encoding='utf-8'),slug)
        path.write_text(result,encoding='utf-8')
        Path(str(path)+'.gz').write_bytes(gzip.compress(result.encode('utf-8'),mtime=0))
        # These templates also power server rendering and future CMS price saves.
        # Preserve offer tokens and tariffs while updating only editorial metadata.
        for binding in bindings['files']['servicii/'+slug+'/index.html']:
            if binding['kind']=='schema' and '@graph' in binding['template']:
                binding['template']=transform_graph(binding['template'],slug)
            elif binding['kind']=='html' and re.match(r'<meta (?:name|property)="(?:description|og:description|twitter:description)"',binding['template']):
                binding['template']=re.sub(r'content="[^"]*"',lambda _: 'content="'+html.escape(CONFIG[slug][3],quote=True)+'"',binding['template'])
        print('Built commercial service:',slug)
    bindings_path.write_text(json.dumps(bindings,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')

if __name__ == '__main__': build()
