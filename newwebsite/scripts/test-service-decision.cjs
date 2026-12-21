'use strict';
const assert = require('node:assert/strict');
const { ads, conversion, seoBudget } = require('../assets/js/service-decision.js');
const vm = require('node:vm');
const fs = require('node:fs');
const { resolve } = require('node:path');
const example = ads(3000, 600, 1500, 20);
assert.deepEqual(example, { total: 3600, gross: 300, maxMedia: 250, contracts: 3, inquiries: 12 });
assert.equal(ads(3000, 584.1, 1500, 20).inquiries, 12);
assert.equal(ads(300, 0, 100, 100).contracts, 3);
assert.equal(ads(300, 0, 100, 0), null);
assert.equal(ads(0, 600, 1500, 20), null);
assert.equal(ads(3000, 600, 0, 20), null);
assert.equal(ads(100, 10, 55, 120), null);
assert.deepEqual(conversion(1000, 40, 12), [0.04, 0.3, 0.012]);
assert.deepEqual(conversion(1000, 0, 0), [0, null, 0]);
for (const row of [[0,0,0],[1,1,2],[5,6,1],[9,1.5,0]]) assert.equal(conversion(...row), null);
assert.equal(seoBudget(1259.1, 1399, 1), 4057.1);
assert.equal(seoBudget(1000, 1200, 6), 3000);
assert.equal(seoBudget(1200, 1200, 0), 3600);
assert.equal(seoBudget(1000, 1200, 1, 1), 1000);
assert.equal(seoBudget(1000, 1200, 2, 6), 6800);
assert.equal(seoBudget(1000, 1200, 0, 12), 14400);
assert.equal(seoBudget(1000, 1200, 6, 3), 3000);
assert.deepEqual(conversion(100, 100, 100), [1, 1, 1]);
const script = fs.readFileSync(resolve(__dirname,'../assets/js/quote-form.js'), 'utf8');
function prefill(id, choices, value = '') {
  const brief = { value };
  const button = { value: 'Creare website', parentElement: {} };
  const form = {
    querySelector: sel => sel.startsWith('textarea') ? brief : null,
    querySelectorAll: sel => sel.startsWith('input') ? [button] : []
  };
  vm.runInNewContext(script, {
    document: { querySelector: () => form }, URLSearchParams, Node: { TEXT_NODE: 3 },
    location: { search: '?serviciu=' + (id === 'buget-site' ? 'website' : 'magazin-online') + '&pachet=' + choices.join('.') }
  });
  return brief.value;
}
assert.match(prefill('buget-site', ['copy','calendar']), /texte pentru pagini, rezervări online/);
assert.match(prefill('buget-magazin', ['shop500']), /101–500/);
assert.equal(prefill('buget-site', ['untrusted']), '');
assert.equal(prefill('buget-magazin', ['shop','shop500']), '');
assert.equal(prefill('buget-site', ['calendar'], 'draft'), 'draft');
console.log('Calculator limits, pricing periods and quote transfer OK');
