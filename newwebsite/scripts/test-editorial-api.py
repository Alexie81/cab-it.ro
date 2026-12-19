"""Run with PHP on PATH or set PHP_BINARY. Uses an isolated copy of the CMS."""
import base64, hashlib, json, os, secrets, shutil, socket, subprocess, tempfile, time
from pathlib import Path
from urllib.request import Request, urlopen
from urllib.error import HTTPError

root = Path(__file__).resolve().parents[1]
key = secrets.token_hex(32)
php = os.getenv('PHP_BINARY', 'php')

def call(query='', body=None, status=200, token=key, media=False):
    path = 'editorial-media.php' if media else 'editorial-api.php'
    headers = {'X-API-Key': token, 'Content-Type': 'application/json'}
    if isinstance(body, bytes):
        headers['Content-Type'] = 'multipart/form-data; boundary=TEST'
        body = b'--TEST\r\nContent-Disposition: form-data; name="image"; filename="file.gif"\r\n\r\n'+body+b'\r\n--TEST--\r\n'
    elif body is not None:
        body = json.dumps(body).encode()
    try:
        response = urlopen(Request(base+path+'?'+query, body, headers),timeout=15)
    except HTTPError as e:
        response = e
    with response:
        raw = response.read()
        assert response.status == status, (response.status,raw[:500])
        return json.loads(raw)

def test():
    call(token='',status=401)
    call(body=b'junk',media=True,status=400)
    call(body={'openaiFileIdRefs':[{'download_link':'https://example.com/'}]},media=True,status=400)
    gif = base64.b64decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==')
    url = call(body=gif,media=True,status=201)['url']
    assert (site/url.lstrip('/')).read_bytes() == gif
    for section in ['blog','stiri']:
        q = 'section='+section
        data = dict(title='Test articol', slug='test-api', cover_image=url, indexable=False,
                    content=f'<h2>Test</h2><p>Un articol de test cu destule caractere pentru publicare.</p><img src="{url}" onerror="bad()">')
        if section == 'stiri':
            data.update(sources='https://example.com/',author_name='Redacția')
        draft = call(q,data)['item']
        assert draft['state']=='draft' and 'onerror' not in draft['content'] and url in draft['content']
        edit = dict(original_slug='test-api',revision=draft['revision'],state='scheduled')
        call(q,dict(edit,date_published='2000-01-01T10:00'),400)
        edit['date_published']='2099-01-01T10:00'
        call(q,edit)
        call(q,edit,409)
        assert call(q)['items'][0]['date_published']=='2099-01-01T10:00:00+02:00'
        item = call(q+'&slug=test-api')['item']
        assert not item['indexable'] and item['cover_image']==url
        if section=='stiri': assert item['sources']==data['sources']
        call(q,dict(original_slug='test-api',revision=item['revision'],state='published'))
        assert call(q)['total']==0 and call(q+'&state=published')['total']>=1
        print(section,'OK')

with tempfile.TemporaryDirectory() as tmp:
    site = Path(tmp)/'public_html'
    digest = site.parent/'.cabit-editorial-api.sha256'
    shutil.copytree(root/'cabit-cms',site/'cabit-cms',ignore=shutil.ignore_patterns('data','*.gz'))
    (site/'adminpanelcabitro').mkdir()
    for path in (root/'adminpanelcabitro').glob('editorial-*.php'):
        shutil.copy(path,site/'adminpanelcabitro')
    with socket.socket() as sock:
        sock.bind(('127.0.0.1',0))
        host = '127.0.0.1:'+str(sock.getsockname()[1])
    base = 'http://'+host+'/adminpanelcabitro/'
    env = os.environ.copy()
    env.pop('CABIT_EDITORIAL_API_KEY',None)
    with subprocess.Popen([php,'-S',host],cwd=site,env=env) as server:
        try:
            time.sleep(.6)
            call(status=503)
            digest.write_text('invalid')
            call(status=503)
            digest.write_text(hashlib.sha256(key.encode()).hexdigest()+'\n')
            call(status=401,token='a'*64)
            test()
            digest.unlink()
            call(status=503)
        finally:
            server.terminate()
    with subprocess.Popen([php,'-S',host],cwd=site,env=dict(env,CABIT_EDITORIAL_API_KEY=key)) as server:
        try:
            time.sleep(.6)
            digest.write_text(hashlib.sha256(b'b'*64).hexdigest())
            call('section=blog')
            call('section=blog',status=401,token='b'*64)
            print('Key precedence OK')
        finally:
            server.terminate()
