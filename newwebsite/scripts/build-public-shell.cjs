// Build server markup from the existing client templates. No extra runtime on the site.
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const root = path.resolve(__dirname, '..');
const source = fs.readFileSync(path.join(root, 'assets/js/cabit-next.js'), 'utf8');
const icons = source.slice(source.indexOf('  var phoneIcon ='), source.indexOf('  function localizeRootPaths'));
const render = source.slice(source.indexOf('  function headerMarkup'), source.indexOf('  function ensureShell'));
const parts = vm.runInNewContext(icons + render + '\n[headerMarkup(), footerMarkup()];', {}, {timeout: 1000});
for (const [i, tag] of ['header', 'footer'].entries()) {
    if (!parts[i].startsWith('<' + tag) || !parts[i].includes('href="https://ai.cab-it.ro/"')) throw new Error('Invalid template for ' + tag);
    const output = path.join(root, 'cabit-cms', 'public-' + tag + '.html');
    const markup = parts[i].replace('data-site-header', 'data-site-header data-server-nav') + '\n';
    if (process.argv.includes('--check')) {
        if (fs.readFileSync(output, 'utf8').replace(/\r\n/g, '\n') !== markup) throw new Error('Rebuild ' + output);
    } else fs.writeFileSync(output, markup);
}
