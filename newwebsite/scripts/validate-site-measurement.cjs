/* Exercise the exact collector embedded in the shipped bundle; never navigate or call anybody. */
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const code=fs.readFileSync('assets/js/contact-measurement.js','utf8');
assert.ok(fs.readFileSync('assets/js/cabit-next.js','utf8').includes(code));
function fixture(privacy={},url='https://cab-it.ro/contact/',referrer=''){
 const events=[],ga=[],handlers={};
 const document={referrer,currentScript:{src:'https://cab-it.ro/assets/js/cabit-next.min.js'},visibilityState:'hidden',prerendering:false,addEventListener:(n,f)=>{(handlers[n]??=[]).push(f)}};
 const location=new URL(url),window={location,fetch:(url,o)=>{events.push({payload:JSON.parse(o.body),options:o});return Promise.resolve({ok:true,headers:{get:()=>window.exclude?'excluded':'recorded'}})},gtag:(...a)=>ga.push(a)};
 const ctx={window,document,navigator:privacy,location,URL,Number,Object};
 vm.runInNewContext(code,ctx);
 const click=(href,share=false)=>{const a={getAttribute:n=>n==='href'?href:null,closest:s=>s==='[data-article-share-dialog]'&&share?{}:null};handlers.click.forEach(f=>f({button:0,target:{closest:()=>a}}));};
 const visible=()=>{document.visibilityState='visible';handlers.visibilitychange.forEach(fn=>fn());};
 return {events,ga,handlers,document,window,ctx,click,visible};
}
(async()=>{
let f=fixture({},'https://cab-it.ro/contact/?utm_source=google&utm_medium=organic&utm_campaign=gbp_website&email=private@example.test&gclid=DO_NOT_STORE','https://google.com/search?q=private');
assert.equal(f.events.length,0);f.visible();f.visible();vm.runInNewContext(code,f.ctx);assert.equal(f.events.length,1);
assert.equal(f.events[0].payload.source,'google');assert.equal(f.events[0].payload.campaign,'gbp_website');assert.equal(f.events[0].payload.page,'/contact/');
assert.ok(!JSON.stringify(f.events).includes('private'));assert.ok(!JSON.stringify(f.events).includes('DO_NOT_STORE'));assert.equal(f.events[0].options.credentials,'same-origin');
console.log('PASS: Visible page once; sanitized UTM and no query/referrer PII; admin exclusion cookie sent');
for(const phone of ['+40771532949','0764198917','0762093915'])f.click('tel:'+phone);
assert.equal(f.events.filter(x=>x.payload.event==='phone').length,3);f.click('tel:0762093915');assert.equal(f.events.filter(x=>x.payload.event==='phone').length,3);
console.log('PASS: All company phones measured, accidental double click deduplicated');
for(const href of ['https://wa.me/40771532949','https://api.whatsapp.com/send?phone=40771532949','whatsapp://send?phone=40771532949','https://web.whatsapp.com/send?phone=40771532949'])f.click(href);
f.click('mailto:contact@cab-it.ro');assert.equal(f.events.filter(x=>x.payload.event==='whatsapp').length,4);assert.equal(f.events.filter(x=>x.payload.event==='email').length,1);
let before=f.events.length;f.click('https://wa.me/?text=article',true);f.click('https://api.whatsapp.com/send?text=article');f.click('https://cab-it.ro/blog/');assert.equal(f.events.length,before);
console.log('PASS: Contact formats measured; article shares and navigation excluded');
assert.equal(f.window.cabitTracking.auditCaptured(24),true);assert.equal(f.window.cabitTracking.auditCaptured(24),false);assert.equal(f.window.cabitTracking.auditCaptured(0),false);
assert.equal(f.ga.filter(x=>x[1]==='generate_lead').length,1);assert.equal(f.ga.filter(x=>['audit_request','form_submit_success'].includes(x[1])).length,0);
before=f.ga.filter(x=>x[1]==='generate_lead').length;f.window.cabitTracking.handoffConfirmed();assert.equal(f.ga.filter(x=>x[1]==='generate_lead').length,before);assert.equal(f.ga.filter(x=>x[1]==='contact_form_handoff').length,1);
console.log('PASS: One saved audit emits one lead; WhatsApp form is a handoff, never a saved request');
for(const privacy of [{doNotTrack:'1'},{globalPrivacyControl:true}]){f=fixture(privacy);f.visible();f.click('tel:+40771532949');f.window.cabitTracking.auditCaptured(2);assert.equal(f.events.length,0);assert.equal(f.ga.length,0);}
f=fixture();f.window.__cabitAnalyticsConsent=false;f.visible();assert.equal(f.events.length,0);f.window.__cabitAnalyticsConsent=true;f.handlers['cabit:analytics-consent'].forEach(fn=>fn());assert.equal(f.events.length,1);f.window.__cabitAnalyticsConsent=false;f.click('tel:+40771532949');assert.equal(f.events.length,1);
console.log('PASS: DNT, GPC, consent denial and revocation suppress events; grant starts measurement once');
f=fixture({},'https://cab-it.ro/?utm_source=private%40example.com&utm_campaign=0771532949');f.visible();assert.equal(f.events[0].payload.source,'');assert.equal(f.events[0].payload.campaign,'');
console.log('PASS: Personal identifiers in campaign parameters discarded');
f=fixture();f.window.exclude=true;f.click('tel:+40771532949');await new Promise(setImmediate);assert.equal(f.ga.length,0);
console.log('PASS: Signed admin exclusion suppresses Google contact events too');
})().catch(error=>{console.error(error);process.exitCode=1;});
