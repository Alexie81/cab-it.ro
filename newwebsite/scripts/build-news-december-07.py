"""Assemble authored sources, alternating beats without changing existing schedules."""
from pathlib import Path
from datetime import datetime, timedelta
import json, re, html

ROOT = Path(__file__).resolve().parents[1]

def build():
    groups = {name: json.loads((ROOT / f'cabit-cms/data/news-dec07-{name}.json').read_text(encoding='utf-8')) for name in ['web', 'ai', 'marketing']}
    assert [len(groups[x]) for x in groups] == [9, 8, 8]
    ai_order = ['google-sheets-', 'google-meet-', 'sierra-', 'pillsbury-', 'intuit-', 'google-forms-', 'gmail-', 'openai-california-']
    groups['ai'].sort(key=lambda item: next(i for i, prefix in enumerate(ai_order) if item['slug'].startswith(prefix)))
    # The Shopify 8 December security deadline is the first item, not postponed past its date.
    security = next(x for x in groups['web'] if '8 decembrie' in x['content'] and 'secur' in x['content'].lower())
    groups['web'].remove(security)
    ordered = [security]
    for i in range(8):
        for key in ['ai', 'marketing', 'web']:
            ordered.append(groups[key][i])
    assert len(ordered) == len({x['slug'] for x in ordered}) == 25
    output, report = [], []
    start = datetime(2026, 12, 8)
    for n, item in enumerate(ordered):
        item = item.copy()
        day = start + timedelta(days=n // 2)
        slot = ['08:15', '16:15'][n % 2]
        item['date_published'] = day.strftime('%Y-%m-%d') + 'T' + slot
        item['state'] = 'scheduled'
        item['cover_image'] = '/uploads/news/decembrie-2026-lot4/' + item['slug'] + '.webp'
        visual = item.pop('visual_title')
        steps = item.pop('visual_steps')
        assert len(steps) == 3
        item['cover_alt'] = 'Schemă editorială CAB-IT: ' + visual + '. ' + ' → '.join(steps) + '.'
        animated = n % 3 == 0
        if animated:
            figure = '<figure><img src="/uploads/news/decembrie-2026-lot4/' + item['slug'] + '-flow.svg" alt="' + html.escape(item['cover_alt'], quote=True) + '" width="1200" height="675" loading="lazy"><figcaption>Schemă explicativă CAB-IT, nu captură a aplicației. Animația se încheie după câteva secunde.</figcaption></figure>'
            # Keep the actual news and first substantive section before the visual.
            second = item['content'].find('<h2>', item['content'].find('<h2>') + 4)
            item['content'] = item['content'][:second] + figure + '\n' + item['content'][second:]
        item['content'] += '\n<p><small>Informații verificate la 7 decembrie 2026. Data anunțului este precizată în text; disponibilitatea se poate modifica. Exemplele de implementare sunt analiza CAB-IT, nu rezultate ale unor teste asupra produsului.</small></p>'
        words = len(re.findall(r'\b[\w-]+\b', re.sub('<[^>]+>', ' ', item['content'])))
        output.append(item)
        report.append(dict(slug=item['slug'], title=item['title'], category=item['category'], date=item['date_published'] + '+02:00', words=words, visual=visual, steps=steps, animated=animated, sources=item['sources'].splitlines()))
    (ROOT / 'cabit-cms/data/news-batch-2026-12-07.json').write_text(json.dumps(output, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')
    (ROOT / 'cabit-cms/data/news-batch-2026-12-07-report.json').write_text(json.dumps(report, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')
    print(json.dumps({'count': len(output), 'words_min': min(x['words'] for x in report), 'words_max': max(x['words'] for x in report), 'start': report[0]['date'], 'end': report[-1]['date']}))

if __name__ == '__main__':
    build()
