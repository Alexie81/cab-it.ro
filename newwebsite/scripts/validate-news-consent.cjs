const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const source = fs.readFileSync('assets/js/news-consent.js', 'utf8');
function fixture(path = '/stiri/exemplu/', privacy = false) {
  const nodes = [], events = {}, queue = [];
  const window = {frames:{}, googlefc:{callbackQueue:queue}};
  let reloads = 0, revoked = 0, values = {}, listener;
  const status = {textContent:''};
  const document = {body:{appendChild:n=>nodes.push(n)}, head:{appendChild:n=>nodes.push(n)},
    getElementById:id=>nodes.find(n=>n.id===id), createElement:()=>({style:{}}),
    addEventListener:(name,fn)=>events[name]=fn, querySelector:()=>status};
  const context = {window, document, location:{pathname:path,reload:()=>reloads++}, navigator:{globalPrivacyControl:privacy}, setTimeout:fn=>fn()};
  vm.runInNewContext(source, context);
  window.googlefc.getGoogleConsentModeValues=()=>values;
  window.googlefc.showRevocationMessage=()=>revoked++;
  window.__tcfapi=(name,v,fn)=>listener=fn;
  const emit=key=>{for(const entry of [...queue])if(entry[key])entry[key]();};
  return {nodes, window, events, emit, status, reloads:()=>reloads, revoked:()=>revoked,
    values:v=>values=v, change:()=>listener({eventStatus:'useractioncomplete'},true)};
}
const decisions = n=>({adStoragePurposeConsentStatus:n,adUserDataPurposeConsentStatus:n,adPersonalizationPurposeConsentStatus:n,analyticsStoragePurposeConsentStatus:n});
function check(name, run){run();console.log('PASS: '+name);}
check('Only published news-shaped routes initialize the integration',()=>{
  for(const path of ['/','/blog/exemplu/','/stiri/','/stiri/politica-editoriala/','/adminpanelcabitro/'])assert.equal(fixture(path).nodes.length,0);
});
check('Unknown consent loads only the CMP, without advertising or analytics',()=>{
  const f=fixture();f.emit('CONSENT_MODE_DATA_READY');assert.equal(f.nodes.filter(n=>n.src).length,1);assert.match(f.nodes.find(n=>n.src).src,/fundingchoicesmessages/);
  const before=f.window.dataLayer.length;f.window.gtag('event','page_view');assert.equal(f.window.dataLayer.length,before);
});
check('Denied and unconfigured consent never load Google tags',()=>{
  for(const n of [0,2,4]){const f=fixture();f.values(decisions(n));f.emit('CONSENT_MODE_DATA_READY');assert.equal(f.nodes.filter(n=>n.src).length,1);}
});
check('Granted consent loads AdSense and analytics exactly once',()=>{
  const f=fixture();f.values(decisions(1));f.emit('CONSENT_MODE_DATA_READY');f.emit('CONSENT_DATA_READY');assert.equal(f.nodes.filter(n=>n.src).length,3);
  assert.equal(f.nodes.filter(n=>n.id==='cabit-news-adsense').length,1);
});
check('Analytics-only consent does not allow advertising',()=>{
  const f=fixture();f.values({...decisions(2),analyticsStoragePurposeConsentStatus:1});f.emit('CONSENT_MODE_DATA_READY');assert.equal(f.nodes.filter(n=>n.src).length,2);assert.ok(!f.nodes.find(n=>n.id==='cabit-news-adsense'));
});
check('Privacy preferences prevent both kinds of tracking',()=>{
  const f=fixture('/stiri/exemplu/',true);f.values(decisions(1));f.emit('CONSENT_MODE_DATA_READY');assert.equal(f.nodes.filter(n=>n.src).length,1);
});
check('Revoking consent clears the advertising page context',()=>{
  const f=fixture();f.emit('CONSENT_API_READY');f.values(decisions(1));f.emit('CONSENT_MODE_DATA_READY');f.values(decisions(2));f.change();assert.equal(f.reloads(),1);
});
check('Blocked CMP leaves a usable privacy-policy fallback',()=>{
  const f=fixture();f.events.click({target:{closest:()=>({})}});assert.match(f.status.textContent,/nu s-au încărcat/);assert.equal(f.nodes.filter(n=>n.src).length,1);
});
