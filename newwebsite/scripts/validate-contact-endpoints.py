"""HTTP integration against isolated storage. No email, push, calls or WhatsApp messages are sent."""
from pathlib import Path
import subprocess, tempfile, shutil, urllib.request, urllib.error, urllib.parse, json, sqlite3, socket, time, os
ROOT=Path(__file__).resolve().parents[1]
def prepare(folder):
    folder=Path(folder);cms=folder/'cabit-cms';cms.mkdir(parents=True,exist_ok=True)
    for file in ['site-statistics.php','contact-attribution.php','acquisition-report.php','acquisition-view.php','dashboard-view.php','dashboard-series.php']:
        shutil.copyfile(ROOT/'cabit-cms'/file,cms/file)
    for file in ['site-event.php','whatsapp-contact.php','audit-request.php']:shutil.copyfile(ROOT/file,folder/file)
    (cms/'config.php').write_text("<?php const CABIT_STORAGE_DIR=__DIR__;",encoding='utf-8')
    (cms/'notifications.php').write_text('<?php function cms_notice_event(...$args):void {}',encoding='utf-8')
    (cms/'mailer.php').write_text('<?php function cabit_send_message(...$args):void {file_put_contents(__DIR__."/mail-count.log","1\\n",FILE_APPEND);}',encoding='utf-8')
    source=(ROOT/'cabit-cms/bootstrap.php').read_text(encoding='utf-8')
    audit=source[source.index('function cms_add_audit_request('):source.index('function cms_web_base()')]
    (cms/'bootstrap.php').write_text('''<?php
require_once __DIR__.'/config.php'; require_once __DIR__.'/contact-attribution.php';require_once __DIR__.'/notifications.php';
function cms_db():PDO {static $db;if($db)return $db;$db=new PDO('sqlite:'.__DIR__.'/fixture.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('CREATE TABLE IF NOT EXISTS audit_requests(id INTEGER PRIMARY KEY AUTOINCREMENT,name TEXT,email TEXT,phone TEXT,website_url TEXT,status TEXT,notes TEXT,ip_hash TEXT,created_at TEXT,updated_at TEXT,delivered_at TEXT,is_demo INTEGER DEFAULT 0)');return $db;}
function cms_web_base():string{return '';}
function cms_e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function cms_is_admin():bool{return true;}
function admin_icon($name):string{return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="4" y="4" width="16" height="16" rx="4"/></svg>';}
'''+audit,encoding='utf-8')
    return folder

def run():
    folder=Path(tempfile.mkdtemp(prefix='cabit-contact-http-'));prepare(folder)
    sock=socket.socket();sock.bind(('127.0.0.1',0));port=sock.getsockname()[1];sock.close()
    php=os.environ.get('PHP_BINARY',r'C:\xampp\php\php.exe' if os.name=='nt' else 'php')
    server=subprocess.Popen([php,'-S',f'127.0.0.1:{port}','-t',str(folder)],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL,
        creationflags=subprocess.CREATE_NO_WINDOW if os.name=='nt' else 0)
    base=f'http://127.0.0.1:{port}'
    def request(path,payload=None,json_body=False,headers=None):
        data=None if payload is None else (json.dumps(payload) if json_body else urllib.parse.urlencode(payload)).encode()
        h={'Origin':base,'Sec-Fetch-Site':'same-origin','User-Agent':'Mozilla/5.0 CABIT endpoint validation','Accept':'application/json'}
        if data is not None:h['Content-Type']='application/json' if json_body else 'application/x-www-form-urlencoded'
        h.update(headers or {})
        try:
            with urllib.request.urlopen(urllib.request.Request(base+path,data=data,headers=h),timeout=10) as r:return r.status,r.read()
        except urllib.error.HTTPError as e:return e.code,e.read()
    try:
        for _ in range(50):
            try:request('/site-event.php');break
            except OSError:time.sleep(.1)
        assert request('/site-event.php')[0]==405
        event={'event':'views','id':'view_0000000000000001','source':'google','medium':'organic','campaign':'gbp_test','page':'/servicii/creare-site-web/'}
        assert request('/site-event.php',event,True,{'Origin':'https://external.test'})[0]==403
        assert request('/site-event.php',{'event':'generate_lead'},True)[0]==400
        assert request('/site-event.php',event,True)[0]==204
        assert request('/site-event.php',event,True)[0]==204
        print('PASS: HTTP methods, origin, event allowlist and transport idempotency')
        contact={'name':'Test privat','email':'test@example.test','message':'Mesaj de verificare izolat','phone':'0700000000','service':'Website','submission_id':'handoff_000000000001','attribution':json.dumps({'page':'/contact/'})}
        assert request('/whatsapp-contact.php',dict(contact,email='invalid'))[0]==422
        assert request('/whatsapp-contact.php',dict(contact,website='spam.test'))[0]==422
        for _ in range(2):
            status,body=request('/whatsapp-contact.php',contact);response=json.loads(body)
            assert status==200 and response['ok'] and response['url'].startswith('https://wa.me/40771532949?text=')
        db=sqlite3.connect(folder/'cabit-cms/site-statistics.sqlite')
        assert db.execute('SELECT SUM(views),SUM(whatsapp) FROM traffic').fetchone()==(1,1)
        assert db.execute("SELECT placement FROM acquisition_events WHERE kind='whatsapp'").fetchone()==('contact-form',)
        dump='\n'.join(db.iterdump());assert 'Test privat' not in dump and 'example.test' not in dump and 'Mesaj de verificare' not in dump
        print('PASS: WhatsApp handoff validated and counted once; no form contents stored')
        audit={'name':'Audit privat','email':'audit@example.test','phone':'','website_url':'https://example.test','submission_id':'audit_000000000000001','attribution':json.dumps({'page':'/contact/'})}
        status,body=request('/audit-request.php',audit);saved=json.loads(body);assert status==200 and saved['request_id']==1 and not saved['duplicate'],body
        status,body=request('/audit-request.php',audit);duplicate=json.loads(body);assert status==200 and duplicate['duplicate'] and duplicate['request_id']==1,body
        assert (folder/'cabit-cms/mail-count.log').read_text().count('1')==1
        leads=sqlite3.connect(folder/'cabit-cms/fixture.sqlite');assert leads.execute('SELECT COUNT(*) FROM audit_requests').fetchone()[0]==1
        ctx=json.loads(leads.execute('SELECT context FROM lead_attribution').fetchone()[0]);assert ctx['campaign']=='gbp_test' and ctx['page']=='/contact/'
        assert not leads.execute("SELECT name FROM sqlite_master WHERE name='contact_requests'").fetchone()
        print('PASS: Existing audit persists once with attribution; retry sends no duplicate email; no contact CRM created')
        status,body=request('/audit-request.php',dict(audit,company_website='bot'));assert json.loads(body)['request_id'] is None
        assert request('/site-event.php',dict(event,id='privacy_00000000001'),True,{'DNT':'1'})[0]==204
        assert db.execute('SELECT SUM(views) FROM traffic').fetchone()[0]==1
        print('PASS: Honeypot has no request ID; DNT does not increment counters')
        db.close();leads.close()
    finally:
        server.terminate();server.wait(timeout=10);shutil.rmtree(folder)
if __name__=='__main__':run()
