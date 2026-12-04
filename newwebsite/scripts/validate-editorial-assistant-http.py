"""Exercise the actual assistant API, without calls, lead submission or messages to others."""
import json,sys,urllib.request,pathlib
sys.stdout.reconfigure(encoding='utf-8')
base=(sys.argv[1] if len(sys.argv)>1 else 'http://127.0.0.1:8089').rstrip('/')
cases=[
 ('Arată-mi știrea despre Search Console clickuri CTR căutarea AI','/stiri/search-console-clickuri-ai-rapoarte-decembrie-2026/'),
 ('Recomandă-mi un articol despre reclame ChatGPT România','/blog/chatgpt-ads-romania-test-firma-servicii/'),
 ('Caută articole despre redesign website fără pierderea traficului','/blog/redesign-pentru-un-site-vechi-care-inca-aduce-trafic-redesign-site-cu-trafic/'),
 ('Arată-mi știri despre zxqvpubfictional987','/stiri/'),
 ('Care este numărul vostru de telefon?',None),
]
results=[]
for message,expected in cases:
    req=urllib.request.Request(base+'/ai/api/chat-reply.php',data=json.dumps({'message':message,'history':[]}).encode(),headers={'Content-Type':'application/json','Origin':base,'Referer':base+'/','X-CABIT-Compact':'1','X-CABIT-Chat':'1'})
    with urllib.request.urlopen(req,timeout=90) as r:data=json.load(r)
    reply=data.get('reply',{});urls=[a.get('href','') for a in reply.get('actions',[])]
    if expected:
        ok=reply.get('intent')=='article_search' and bool(urls) and expected in urls[0]
        if 'zxqvpubfictional987' in message:ok=ok and not reply.get('context',{}).get('recommended_articles') and 'Nu am găsit' in reply.get('text','')
    else:ok=any(url.startswith('tel:') for url in urls)
    result={'message':message,'ok':ok,'intent':reply.get('intent'),'text':reply.get('text'),'actions':urls};results.append(result)
    print(json.dumps(result,ensure_ascii=False))
out=pathlib.Path(__file__).resolve().parents[1]/'.codex-tmp/publication-audit';out.mkdir(exist_ok=True)
(out/('assistant-live-after.json' if base.startswith('https:') else 'assistant-local-after.json')).write_text(json.dumps(results,ensure_ascii=False,indent=2),encoding='utf-8')
if not all(r['ok'] for r in results):sys.exit(1)
