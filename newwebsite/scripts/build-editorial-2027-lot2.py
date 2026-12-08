"""Build the 25 personally authored guides into CMS input. No text generation or padding here."""
from pathlib import Path
from datetime import date, datetime, timedelta, timezone
from collections import Counter
import html, json, re, runpy, sys

ROOT = Path(__file__).resolve().parents[1]
SOURCE = ROOT / 'scripts/editorial-2027-lot2'
ITEMS = runpy.run_path(str(SOURCE / 'catalog.py'))['ITEMS']
DESCRIPTIONS = runpy.run_path(str(SOURCE / 'descriptions.py'))['DESCRIPTIONS']
ORDER = [1,13,7,5,16,14,8,2,19,6,9,20,3,10,21,4,11,15,22,17,12,18,24,23,25]
TIMES = {0:'09:10',1:'12:20',2:'08:40',3:'09:10',4:'10:10'}
ANIMATED = {1,3,6,9,13,16,18,22,23}
VISUALS = ['Comenzi B2B din Excel','Piese înlocuitoare verificate','Echipament și instalare','Livrare în zona potrivită','Mostre și comanda finală','Comenzi pentru mai multe echipe','Materiale pentru revânzători','Demonstrații de utilaje','Primirea echipamentului în service','Răspunsuri susținute de dovezi','O ofertă mai ușor de înțeles','Manualul potrivit produsului','Întâlniri pregătite cu AI','Fiecare cerere are responsabil','Prețuri noi, verificate întâi','Plata și comanda, corelate','Referințe de achiziție B2B','Cereri către parteneri','Dovezi fără date confidențiale','Două branduri, un website','Numărul corect, pe orice canal','Specialist și spațiu rezervat','Lucrări păstrate în teren','Utilaj și accesorii disponibile','Catalog pregătit pentru lansare']

def plain(body):
    return re.sub(r'\s+', ' ', html.unescape(re.sub(r'<[^>]+>', ' ', body))).strip()

def words(body):
    return len(re.findall(r'\b[\w-]+\b', plain(body)))

def build():
    assert len(ITEMS)==len(DESCRIPTIONS)==25 and sorted(ORDER)==list(range(1,26))
    output=[]; report=[]; paragraphs={}; day=date(2027,2,15)
    for number in ORDER:
        while day.weekday()>4: day+=timedelta(days=1)
        slug,title,seo,category,service,steps=ITEMS[number-1]
        body=(SOURCE / f'{number:02}.html').read_text(encoding='utf-8').strip()
        count=words(body)
        assert count>1500, f'{number:02}: only {count} words'
        assert '<h1' not in body and body.count('<h2>')>=7
        assert not re.search(r'TODO|Lorem ipsum|\{source\}',body)
        assert f'href="/servicii/{service}/"' in body, f'{number}: relevant service link missing'
        for paragraph in re.findall(r'<p>(.*?)</p>',body,re.S):
            text=plain(paragraph)
            if len(text)>160:
                assert text not in paragraphs, f'Duplicate paragraph in {number} and {paragraphs.get(text)}'
                paragraphs[text]=number
        description=DESCRIPTIONS[number-1]
        assert 90<=len(description)<=200 and len(seo)<=70
        cover_path=f'/assets/img/blog/editorial-2027-lot2/{slug}.webp'
        # This fixed winter batch never crosses Romania's DST transition.
        # The CMS independently parses every input in Europe/Bucharest.
        assert date(2027,2,15)<=day<date(2027,3,28)
        moment=datetime.fromisoformat(day.isoformat()+'T'+TIMES[day.weekday()]).replace(tzinfo=timezone(timedelta(hours=2)))
        if number in ANIMATED:
            diagram=f'<figure><img src="/assets/img/blog/editorial-2027-lot2/{slug}-flow.svg" alt="{html.escape(" → ".join(steps),quote=True)}" width="1200" height="675" loading="lazy"><figcaption>Schemă explicativă CAB-IT: {html.escape(" → ".join(steps))}. Ilustrație a procesului, nu captură dintr-un proiect de client.</figcaption></figure>'
            at=body.index('</p>')+4
            body=body[:at]+diagram+body[at:]
        post=dict(slug=slug,title=title,seo_title=seo,meta_description=description,excerpt=description,category=category,
          content=body,cover_image=cover_path,cover_alt='Schemă explicativă: '+ ' → '.join(steps),auto_seo_title=False,auto_meta_description=False,
          indexable=True,ai_visible=True,keywords=seo,state='scheduled',date_published=moment.strftime('%Y-%m-%dT%H:%M'))
        output.append(post)
        report.append(dict(number=number,slug=slug,title=title,category=category,words=count,
          date=moment.isoformat(),url=f'https://cab-it.ro/blog/{slug}/',source=f'scripts/editorial-2027-lot2/{number:02}.html',visual=VISUALS[number-1],steps=steps,animated=number in ANIMATED))
        day+=timedelta(days=1)
    assert len(set(x['slug'] for x in output))==25
    target=ROOT/'cabit-cms/data/business-guides-2027-lot2.json'
    target.write_text(json.dumps(output,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
    target.with_name('business-guides-2027-lot2-report.json').write_text(json.dumps(report,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
    print(json.dumps(dict(count=len(output),minimum=min(x['words'] for x in report),maximum=max(x['words'] for x in report),total=sum(x['words'] for x in report),first=report[0]['date'],last=report[-1]['date']),ensure_ascii=False))
    return report

if __name__=='__main__':
    sys.stdout.reconfigure(encoding='utf-8');build()
