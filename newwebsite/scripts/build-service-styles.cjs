// Run with Node and postcss@8 available on NODE_PATH. No dependency is served to users.
// Only the service and pricing templates use this subset of the old Bootstrap/theme bundle.
const fs = require('node:fs');
const path = require('node:path');
const zlib = require('node:zlib');
const assert = require('node:assert/strict');
const postcss = require('postcss');
const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8').replace(/\r\n/g, '\n');
const source = 'assets/css/site.min.css';
const target = 'assets/css/service-base.css';
const sheet = postcss.parse(read(source), { from: source });
const pages = ['preturi/index.html', 'servicii/index.html'];
for (const item of fs.readdirSync(path.join(root, 'servicii'), {withFileTypes: true})) {
  if (item.isDirectory()) pages.push('servicii/' + item.name + '/index.html');
}
// Include rendered fixtures in audit mode to catch any new class from the CMS.
const sources = [...pages, 'cabit-cms/public-header.html', 'cabit-cms/public-footer.html'];
for (const dir of ['cabit-cms', 'assets/js']) {
  for (const file of fs.readdirSync(path.join(root, dir))) {
    if (/\.(js|php)$/.test(file) && !file.endsWith('.min.js')) sources.push(dir + '/' + file);
  }
}
const tokens = new Set(sources.flatMap(file => read(file).match(/[\w-]+/g) || []));
const effects = css => {
  const values = [];
  css.walkAtRules(/keyframes$/, node => values.push(node.toString()));
  css.walkDecls(/(?:^|-)(?:transition|animation)(?:-|$)/, node => values.push(node.parent.selector, node.toString()));
  return values;
};
const original = effects(sheet);
const omitted = new Set();
sheet.walkRules(rule => {
  // Service templates already space their own sections. Keep the legacy insets
  // for the pricing page, including the other selector in the mobile rule.
  if (rule.selector.includes('.cabit-modern-page main>section')) {
    rule.selector = rule.selector.replace('.cabit-modern-page main>section',
      '.cabit-modern-page main:where(:not(.seo-page,.web-call-main))>section');
  }
  // Keep the entire rule, all breakpoints and all selector branches whenever in doubt.
  if (/[\[\\(]/.test(rule.selector) || rule.nodes.some(d => /transition|animation/.test(d.prop))) return;
  const missing = rule.selectors.map(sel =>
    Array.from(sel.matchAll(/\.([a-zA-Z_-][\w-]*)/g), m => m[1]).find(c => !tokens.has(c))
  );
  if (missing.length && missing.every(Boolean)) {
    missing.forEach(c => omitted.add(c));
    rule.remove();
  }
});
sheet.walkAtRules(rule => {
  if (rule.name === 'media' && rule.nodes.length === 0) rule.remove();
});
const css = sheet.toString();
assert.deepEqual(effects(postcss.parse(css)), original);
assert(css.includes('Bootstrap') && css.includes('Licensed under MIT'));
for (const file of process.argv.slice(2).filter(s => !s.startsWith('--'))) {
  const doc = fs.readFileSync(file, 'utf8');
  for (const match of doc.matchAll(/\bclass=["']([^"']+)["']/g)) {
    for (const name of match[1].split(/\s+/)) assert(!omitted.has(name), file + ': missing .' + name);
  }
}
const file = path.join(root, target);
if (process.argv.includes('--check')) {
  assert.equal(read(target), css);
  assert.equal(zlib.gunzipSync(fs.readFileSync(file + '.gz')).toString(), css);
} else {
  fs.writeFileSync(file, css);
  fs.writeFileSync(file + '.gz', zlib.gzipSync(css, { level: 9 }));
}
console.log(pages.length, 'templates,', css.length, 'characters,', fs.statSync(file + '.gz').size, 'bytes gzip, motion intact');
