// Run after build-service-styles.cjs with postcss@8 on NODE_PATH.
// Build only the presentation website template. Shared service pages keep their existing CSS.
const fs = require('node:fs');
const path = require('node:path');
const zlib = require('node:zlib');
const assert = require('node:assert/strict');
const postcss = require('postcss');
const root = path.resolve(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8').replace(/\r\n/g, '\n');
const template = 'servicii/creare-site-web/index.html';
const sources = [
  template, 'cabit-cms/public-header.html', 'cabit-cms/public-footer.html',
  ...['buyer-pages', 'buyer-sections', 'buyer-shell', 'pricing', 'service-examples',
    'offers-public', 'quote-links'].map(name => 'cabit-cms/' + name + '.php'),
  ...['arra-preview', 'creare-site-web-landing', 'cabit-next.min', 'offers',
    'price-currency', 'display-mode'].map(name => 'assets/js/' + name + '.js')
];
const tokens = new Set(sources.flatMap(file => read(file).match(/[\w-]+/g) || []));
// Retain dynamically built class names, including all states of interactive controls.
const dynamic = /^(is-|has-|active$|next-|footer-|cookie|consent|contact-|co-|cms-|cabit-(?:service-|mobile-|footer-|header-|global-|contact-|faq-|assistant|theme-|next-|cookie|menu-))/;
const missing = new Set();
const check = process.argv.includes('--check');
function subset(name) {
  const file = 'assets/css/' + name + '.css';
  const css = postcss.parse(read(file), { from: file });
  css.walkRules(rule => {
    // Drop a rule only if every selector requires a class absent from the whole template.
    // Keep the entire selector list for complex conditions and keep all animation frames.
    if (/[\[\\(]/.test(rule.selector) || /keyframes$/i.test(rule.parent.name || '')) return;
    const unused = rule.selectors.map(selector =>
      Array.from(selector.matchAll(/\.([a-zA-Z_-][\w-]*)/g), m => m[1])
        .find(cls => !tokens.has(cls) && !dynamic.test(cls)));
    if (unused.length && unused.every(Boolean)) {
      unused.forEach(cls => missing.add(cls));
      rule.remove();
    }
  });
  css.walkAtRules('media', node => { if (!node.nodes.length) node.remove(); });
  return css.toString();
}
function build(target, names) {
  const text = names.map(subset).join('\n');
  const css = postcss.parse(text);
  if (target === 'website-base') assert(text.includes('Licensed under MIT'));
  else assert(css.first.name === 'import' && css.first.params.includes('cabit-reading-shell.css'));
  const file = 'assets/css/' + target + '.css';
  const output = path.join(root, file);
  const bytes = zlib.gzipSync(text, { level: 9 });
  if (check) {
    assert(read(file) === text, 'Rebuild ' + file);
    assert(zlib.gunzipSync(fs.readFileSync(output + '.gz')).toString() === text, 'Rebuild ' + file + '.gz');
    assert(read(template).includes('/' + target + '.css?v='), 'Template must use ' + target);
  } else {
    fs.writeFileSync(output, text);
    fs.writeFileSync(output + '.gz', bytes);
  }
  console.log(file, text.length, 'characters,', bytes.length, 'bytes gzip');
}
build('website-base', ['service-base']);
build('website-layout', ['cabit-next.min', 'creare-site-web-landing', 'creare-site-web-refinement', 'commercial-offers']);
// Optional rendered pages catch new dynamic classes during release checks.
for (const file of process.argv.slice(2).filter(arg => !arg.startsWith('--'))) {
  const html = fs.readFileSync(file, 'utf8');
  for (const match of html.matchAll(/\bclass=["']([^"']+)["']/g)) {
    for (const name of match[1].split(/\s+/)) assert(!missing.has(name), file + ': missing .' + name);
  }
}
