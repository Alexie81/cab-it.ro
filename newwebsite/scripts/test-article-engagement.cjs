// Run the actual article script with an inert DOM and a local transport stub. No network calls.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require.resolve('../assets/js/article-engagement.js'), 'utf8');
const location = new URL('https://cab-it.ro/blog/ghid/?utm_campaign=private#fragment');
const listeners = {}, hits = [], analytics = [];
const element = () => ({
  addEventListener() {}, setAttribute() {}, append() {}, dataset:{},
  querySelector:element, querySelectorAll:()=>[]
});
const document = {
  head:element(), body:element(), title:'Articol',
  currentScript:{src:'https://cab-it.ro/assets/js/article-engagement.js'},
  visibilityState:'visible', querySelector:()=>null, querySelectorAll:()=>[],
  createElement:element, addEventListener:(name, fn)=>{ listeners[name]=fn; }
};
let accepted = true;
const window = {__cabitAnalyticsConsent:false, addEventListener(){}, gtag:(...args)=>analytics.push(args)};
const navigator = {};
vm.runInNewContext(source, {
  window, document, navigator, location, URL,
  crypto: require('node:crypto'), ResizeObserver:class {},
  fetch: async (url, opts) => {
    assert.equal(url.href,'https://cab-it.ro/article-event.php');
    hits.push(JSON.parse(opts.body));
    const recorded = accepted;
    return {headers:{get:()=>recorded ? 'recorded' : null}};
  }
});
function click(href, zone) {
  const link={href,closest:selector=>selector===zone ? link : null};
  listeners.click({button:0,target:{closest:()=>link}});
}
(async()=>{
  click('/contact/','#oferta-articol');
  assert.equal(hits.length,0);
  window.__cabitAnalyticsConsent=true;
  listeners['cabit:analytics-consent']();
  listeners.visibilitychange();
  click('/contact/?serviciu=seo#formular','#oferta-articol');
  click('/contact/?serviciu=seo#formular','#oferta-articol');
  click('https://wa.me/?text=share');
  click('https://wa.me/40700000000');
  click('tel:+40700000000');
  click('tel:0771532949');
  click('mailto:hello@cab-it.ro');
  click('https://wa.me/40771532949');
  click('/servicii/seo/', 'article');
  click('/contact/','#contact-articol');
  navigator.globalPrivacyControl=true;
  click('/contact/');
  navigator.globalPrivacyControl=false;
  await new Promise(resolve=>setImmediate(resolve));
  assert.deepEqual(hits.map(e=>e.event), ['views','intro_quote','phone','email','whatsapp','services','final_quote']);
  assert.ok(hits.every(e=>e.slug==='ghid' && e.kind==='article'));
  assert.deepEqual(analytics.map(args=>args[2].placement),['intro','final']);
  assert.ok(analytics.every(args=>args[1]==='article_quote_click' && args[2].page_location==='https://cab-it.ro/blog/ghid/'));
  assert.doesNotMatch(JSON.stringify({hits,analytics}), /private|fragment|40771532949|hello@/);
  accepted=false;
  click('/contact/','#oferta-articol');
  await new Promise(resolve=>setImmediate(resolve));
  assert.equal(analytics.length,2);
  console.log('Article consent, contact routing, duplicate prevention, admin exclusion and GA4 payload OK');
})().catch(err=>{ console.error(err); process.exitCode=1; });
