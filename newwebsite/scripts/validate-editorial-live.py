"""Read-only public checks for CAB-IT editorial release. No CMS credentials required."""
import datetime as dt
import html
import json
import re
import time
from pathlib import Path
from urllib.parse import urljoin, urlsplit
from urllib.request import Request, urlopen
from xml.etree import ElementTree as ET

ROOT = 'https://cab-it.ro/'
MANIFEST = Path(__file__).with_name('editorial-revisions-2026-12.json')


def get(url):
    address = urljoin(ROOT, url)
    if not address.startswith(ROOT):
        raise ValueError('Unexpected public host')
    req = Request(address, headers={'User-Agent': 'CAB-IT Expert editorial validation'})
    with urlopen(req, timeout=30) as response:
        if response.status != 200 or response.url != address:
            raise ValueError('Unexpected redirection or status: ' + address)
        return response.read().decode('utf-8-sig')


def before(a, b):
    if len(a) == 10 or len(b) == 10:
        return a[:10] < b[:10]
    return dt.datetime.fromisoformat(a) < dt.datetime.fromisoformat(b)


def sitemap(name):
    items = ET.fromstring(get(name+'.xml'))
    result = {entry.findtext('{*}loc'): entry.findtext('{*}lastmod') for entry in items}
    if not result or len(result) != len(items):
        raise ValueError(name + ' is empty or has duplicate URLs')
    return result


def audit():
    all_urls = sitemap('sitemap')
    news = sitemap('sitemap-stiri')
    articles = sitemap('sitemap-articles')
    recent = sitemap('sitemap-news')
    knowledge = json.loads(get('ai-knowledge-base.json'))['documents']
    docs = {row['url']: row for row in knowledge}
    errors = []
    records = {}
    for section, index, urls in [('blog', 'blog-search-index.json', articles),
                                  ('stiri', 'news-search-index.json', news)]:
        rows = json.loads(get(index))['articles']
        print(section, len(rows), 'public entries')
        for row in rows:
            address = urljoin(ROOT, row['url'])
            if address in records:
                errors.append('Duplicate '+address)
            records[address] = row
            if address not in urls:
                # The public listing can contain intentional noindex pages.
                continue
            if address not in all_urls:
                errors.append('Missing from main sitemap '+address)
            doc = docs.get(address)
            for changed in [urls[address], all_urls.get(address), doc and doc.get('updated')]:
                if changed and before(changed, row['date']):
                    errors.append('Update precedes publication '+address)
            if not row.get('image') or 0 < (row.get('image_width') or 0) < 1200:
                errors.append('Review cover '+address)
        feed = ET.fromstring(get('/stiri/feed.xml' if section == 'stiri' else '/feed.xml'))
        links = [node.text for node in feed.findall('channel/item/link')]
        if len(links) != len(set(links)) or any(link not in urls for link in links):
            errors.append('Duplicate or missing RSS destination for '+section)
    for address in recent:
        if address not in news or address not in records:
            errors.append('Unexpected recent news entry '+address)
    for address in set(articles) | set(news):
        if re.fullmatch('/(?:stiri|blog)/[^/]+/', urlsplit(address).path) and address not in records and not address.endswith('/politica-editoriala/'):
            errors.append('Sitemap address missing in search '+address)
    listing = get('/stiri/')
    if 'href="/stiri/?q=&amp;topic=' in listing:
        errors.append('Empty pagination filters')
    manifest = json.loads(MANIFEST.read_text(encoding='utf-8'))
    for entry in manifest:
        address = urljoin(ROOT, entry['path'])
        if address not in records:
            errors.append('Check status of revised page '+address)
            continue
        page = get(address)
        time.sleep(0.35)
        head = page.partition('</head>')[0]
        if f'rel="canonical" href="{address}"' not in head or 'max-image-preview:large' not in head:
            errors.append('Canonical or preview '+address)
        if 'data-cabit-rate=' in page or 'Primele 1 perioade' in page:
            errors.append('Unresolved price '+address)
        title = re.search(r'<title>(.*?)</title>', head)
        if not title or html.unescape(title[1]) != entry['title']:
            print('Title changed since release:', entry['path'])
        if 'cover' in entry and entry['cover'] not in head:
            print('Cover changed since release:', entry['path'])
        if entry.get('anchor') and 'id="'+entry['anchor']+'"' not in page:
            print('Section changed since release:', entry['path'])
    print(len(manifest), 'revisions checked,', len(recent), 'recent news items,', len(errors), 'issues')
    for problem in errors:
        print(problem)
    return bool(errors)


if __name__ == '__main__':
    raise SystemExit(audit())
