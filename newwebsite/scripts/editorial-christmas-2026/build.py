from pathlib import Path
import json,re,html
ROOT=Path(__file__).resolve().parents[2]
body=(Path(__file__).parent/'news.html').read_text(encoding='utf-8').strip()
item={
 'slug':'oferta-craciun-cab-it-reducere-10-implementare-ianuarie-2027',
 'title':'Oferta de Crăciun CAB-IT: −10% pentru proiectul tău digital, cu implementare în ianuarie 2027',
 'seo_title':'Oferta de Crăciun CAB-IT: −10%, până la 500 lei',
 'meta_description':'De Crăciun, rezervă proiectul digital cu −10%, maximum 500 lei pe proiect. Avans acum, implementare în ianuarie 2027. Vezi serviciile și condițiile.',
 'excerpt':'Pregătește-ți afacerea pentru 2027: −10% la serviciile digitale eligibile, maximum 500 lei reducere pe proiect, cu avans acum și implementare în ianuarie.',
 'category':'Noutăți CAB-IT',
 'content':body,
 'cover_image':'/uploads/offers/christmas-2026-banner-v1.webp',
 'cover_alt':'Bannerul ofertei de Crăciun CAB-IT: reducere de 10%, până la 500 lei pe proiect, avans acum și implementare în ianuarie 2027.',
 'author_name':'Echipa CAB-IT Expert','sources':'https://cab-it.ro/preturi/','show_sources':False,
 'keywords':'oferta Crăciun CAB-IT, reducere servicii digitale, creare website, magazin online, implementare ianuarie 2027',
 'auto_seo_title':False,'auto_meta_description':False,'indexable':True,'ai_visible':True,'state':'published'
}
assert len(item['seo_title'])<=65 and len(item['meta_description'])<=160
assert 'Ziua Națională' not in body and '2026-12-28' not in body
target=ROOT/'cabit-cms/data/christmas-offer-news-2026.json'
target.write_text(json.dumps(item,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
print(json.dumps({'body_words':len(re.findall(r'\b[\w-]+\b',html.unescape(re.sub('<[^>]+>',' ',body)))),'title_length':len(item['seo_title']),'description_length':len(item['meta_description'])}))
