/* Exercise the shipped collector without navigating/contacting anyone. */
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync('assets/js/cabit-next.js','utf8').split('/* CAB-IT contact measurement:')[1].split('\n(function () {')[1];
const code='(function () {'+source;
function fixture(privacy={}){
 const events=[],ga=[],handlers={};
 const document={currentScript:{src:'https://cab-it.ro/assets/js/cabit-next.min.js'},visibilityState:'hidden',prerendering:false,addEventListener:(n,f)=>{(handlers[n]??=[]).push(f)}};
 const window={fetch:(url,o)=>{events.push(JSON.parse(o.body));return Promise.resolve()},gtag:(...a)=>ga.push(a)};
 const ctx={window,document,navigator:privacy,location:{origin:'https://cab-it.ro'},URL,Number,Object};window.location={href:'https://cab-it.ro/contact/'};
 vm.runInNewContext(code,ctx);
 const click=(href,share=false)=>{const a={getAttribute:n=>n==='href'?href:null,closest:s=>s==='[data-article-share-dialog]'&&share?{}:null};handlers.click.forEach(f=>f({button:0,target:{closest:()=>a}}));};
 return {events,ga,handlers,document,window,ctx,click};
}
let f=fixture();assert.equal(f.events.length,0);f.document.visibilityState='visible';f.handlers.visibilitychange.forEach(fn=>fn());f.handlers.visibilitychange.forEach(fn=>fn());vm.runInNewContext(code,f.ctx);assert.deepEqual(f.events,['views']);
console.log('PASS: Visible page counted once, including duplicate script loading');
for(const phone of ['+40771532949','0764198917','0762093915'])f.click('tel:'+phone);
assert.equal(f.events.filter(x=>x==='phone').length,3);console.log('PASS: Every company and founder phone number is measured');
for(const href of ['https://wa.me/40771532949','https://api.whatsapp.com/send?phone=40771532949','whatsapp://send?phone=40771532949','https://web.whatsapp.com/send?phone=40771532949'])f.click(href);
f.click('mailto:contact@cab-it.ro');assert.equal(f.events.filter(x=>x==='whatsapp').length,4);assert.equal(f.events.filter(x=>x==='email').length,1);
console.log('PASS: WhatsApp formats and email links use the correct channels');
let before=f.events.length;f.click('https://wa.me/?text=article',true);f.click('https://cab-it.ro/blog/');assert.equal(f.events.length,before);console.log('PASS: Shares and navigation do not count as contact requests');
assert.equal(f.window.cabitTracking.auditCaptured(24),true);assert.equal(f.window.cabitTracking.auditCaptured(24),false);assert.equal(f.window.cabitTracking.auditCaptured(0),false);assert.equal(f.ga.filter(x=>x[1]==='audit_request').length,1);console.log('PASS: Audit conversion requires a saved request ID and is deduplicated');
for(const privacy of [{doNotTrack:'1'},{globalPrivacyControl:true}]){f=fixture(privacy);f.click('tel:+40771532949');assert.equal(f.events.length,0);}console.log('PASS: Privacy preferences suppress local measurements');
