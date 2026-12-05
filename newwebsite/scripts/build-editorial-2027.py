"""Build the 35 authored guides into CMS input. No text generation or padding here."""
from pathlib import Path
from datetime import date, datetime, timedelta, timezone
from collections import Counter
import html, json, re, runpy, sys

ROOT = Path(__file__).resolve().parents[1]
SOURCE = ROOT / 'scripts/editorial-2027'
ITEMS = runpy.run_path(str(SOURCE / 'catalog.py'))['ITEMS']
DESCRIPTIONS = runpy.run_path(str(SOURCE / 'descriptions.py'))['DESCRIPTIONS']
ORDER = [1,8,16,24,2,9,17,25,3,10,18,26,4,11,19,27,5,12,20,28,6,13,21,29,7,14,22,30,15,23,31,32,33,34,35]
# Editorial pauses, not a calendar of statutory holidays.
PAUSES = {date(2026,12,24),date(2026,12,25),date(2026,12,31),date(2027,1,1),date(2027,1,6),date(2027,1,7)}
TIMES = {0:'09:10',1:'12:20',2:'08:40',3:'09:10',4:'10:10'}
COVERS = {
 'analiza-raport':'Analiza unui raport cu grafice și date comerciale',
 'proiectare-prototip':'Planificarea structurii unui proiect digital',
 'formular-telefon':'Completarea unui mesaj de pe telefon',
 'conversatii-telefon':'Telefon și conversații în procesul de preluare a cererilor',
 'program-sarbatori':'Calendar și canale de contact pentru planificarea activităților',
 'analiza-costuri':'Analiza costurilor și a opțiunilor unui proiect',
 'mostre-finisaje':'Mostre de materiale folosite la alegerea produselor',
 'lista-pret-b2b':'Listă de produse și prețuri pentru ofertare B2B',
 'ambalare-curier':'Pregătirea unei livrări și organizarea coletelor',
 'deviz-partial':'Document de lucru pentru verificarea unui deviz',
 'ambalaj-comanda':'Ambalarea unui produs înainte de expediere',
 'pregatire-comanda':'Pregătirea produselor unei comenzi',
 'documente-oferta':'Documente și informații pentru pregătirea unei oferte',
 'telefon-cautare':'Căutarea unui serviciu de pe telefon',
 'raport-campanii':'Spațiu de lucru pentru analiza campaniilor și cererilor',
 'analiza-digitala':'Analiza unui traseu digital și a rezultatelor sale',
 'predare-cod':'Predarea și organizarea materialelor unui proiect digital',
}

def plain(body):
    return re.sub(r'\s+', ' ', html.unescape(re.sub(r'<[^>]+>', ' ', body))).strip()

def words(body):
    return len(re.findall(r'\b[\w-]+\b', plain(body)))

def build():
    assert len(ITEMS)==len(DESCRIPTIONS)==35 and sorted(ORDER)==list(range(1,36))
    output=[]; report=[]; paragraphs={}; day=date(2026,12,18)
    for number in ORDER:
        while day.weekday()>4 or day in PAUSES: day+=timedelta(days=1)
        slug,title,seo,category,cover,service=ITEMS[number-1]
        body=(SOURCE / f'{number:02}.html').read_text(encoding='utf-8').strip()
        count=words(body)
        assert count>=1600, f'{number:02}: only {count} words'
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
        cover_path=f'/assets/img/blog/editorial-december-2026/{cover}.webp'
        assert (ROOT/cover_path.lstrip('/')).is_file(),cover_path
        # This fixed winter batch never crosses Romania's DST transition.
        # The CMS independently parses every input in Europe/Bucharest.
        assert date(2026,12,18)<=day<date(2027,3,1)
        moment=datetime.fromisoformat(day.isoformat()+'T'+TIMES[day.weekday()]).replace(tzinfo=timezone(timedelta(hours=2)))
        post=dict(slug=slug,title=title,seo_title=seo,meta_description=description,excerpt=description,category=category,
          content=body,cover_image=cover_path,cover_alt=COVERS[cover],auto_seo_title=False,auto_meta_description=False,
          indexable=True,ai_visible=True,keywords=seo,state='scheduled',date_published=moment.strftime('%Y-%m-%dT%H:%M'))
        output.append(post)
        report.append(dict(number=number,slug=slug,title=title,category=category,words=count,
          date=moment.isoformat(),url=f'https://cab-it.ro/blog/{slug}/',source=f'scripts/editorial-2027/{number:02}.html'))
        day+=timedelta(days=1)
    assert len(set(x['slug'] for x in output))==35
    target=ROOT/'cabit-cms/data/business-guides-2027.json'
    target.write_text(json.dumps(output,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
    target.with_name('business-guides-2027-report.json').write_text(json.dumps(report,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
    print(json.dumps(dict(count=len(output),minimum=min(x['words'] for x in report),maximum=max(x['words'] for x in report),total=sum(x['words'] for x in report),first=report[0]['date'],last=report[-1]['date']),ensure_ascii=False))
    return report

if __name__=='__main__':
    sys.stdout.reconfigure(encoding='utf-8');build()
