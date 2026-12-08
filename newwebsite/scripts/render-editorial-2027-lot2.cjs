/* Original vector information graphics. Raster covers are rendered from this source.
 * Usage: node scripts/render-editorial-2027-lot2.cjs <path-to-sharp-module>
 * No third-party photos, product screenshots or fabricated interface captures.
 */
const fs = require('node:fs');
const path = require('node:path');
const sharp = require(process.argv[2] || 'sharp');
const root = path.resolve(__dirname, '..');
const items = JSON.parse(fs.readFileSync(path.join(root, 'cabit-cms/data/business-guides-2027-lot2-report.json'), 'utf8'));
const output = path.join(root, 'assets/img/blog/editorial-2027-lot2');
fs.mkdirSync(output, {recursive: true});
const esc = s => String(s).replace(/[&<>"']/g, x => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&apos;'}[x]));
let logo;
const palettes = [['#007f75','#e6f8f2','#d2f3e7'],['#205ac3','#edf3ff','#dce9ff'],['#7853bc','#f5effc','#e9dff8'],['#9b6825','#fdf7ec','#f5e8ce']];
const icons = [
  '<rect x="3" y="4" width="42" height="34" rx="8"/><path d="M13 16h22M13 26h15M18 45h12"/>',
  '<path d="M5 11h38M5 25h38M5 39h38"/><circle cx="16" cy="11" r="5" fill="white"/><circle cx="33" cy="25" r="5" fill="white"/><circle cx="20" cy="39" r="5" fill="white"/>',
  '<circle cx="24" cy="24" r="21"/><path d="m13 24 8 8 15-17"/>'
];
function stepLabel(s) {
 const words=s.split(/\s+/);let lines=[],line='';
 for(const word of words){if((line+' '+word).trim().length>23&&line){lines.push(line);line='';}line+=(line?' ':'')+word;}if(line)lines.push(line);
 return lines.map((line,i)=>`<text x="24" y="${132+i*28}" font-size="22" font-weight="600" fill="#19343d">${esc(line)}</text>`).join('');
}
function svg(item, n, animated) {
  const [ink, pale, tint] = palettes[n % palettes.length];
  const words = item.visual.split(/\s+/); let line = '', lines = [];
  for (const word of words) {if ((line+' '+word).trim().length > 28 && line) {lines.push(line);line='';}line += (line?' ':'')+word;} if(line) lines.push(line);
  const title = lines.map((s,i)=>`<text x="64" y="${185+i*59}" font-size="51" font-weight="700" letter-spacing="-1.6">${esc(s)}</text>`).join('');
  const cards = item.steps.map((s,i)=>`<g transform="translate(${64+i*370},365)"><rect width="330" height="192" rx="26" fill="white" stroke="${tint}"/><rect class="step step${i}" x="0.5" y="0.5" width="329" height="191" rx="26" fill="${tint}" opacity="0.38"/><rect x="24" y="25" width="68" height="68" rx="20" fill="${pale}"/><g transform="translate(34 35)" stroke="${ink}" stroke-width="2.7" stroke-linecap="round" stroke-linejoin="round" fill="none">${icons[i]}</g><text x="300" y="49" text-anchor="end" font-size="18" fill="${ink}" opacity="0.7">0${i+1}</text>${stepLabel(s)}${i<2?`<g transform="translate(343 90)" stroke="${ink}" stroke-width="2" fill="none"><path d="M0 5h16m-5-5 5 5-5 5"/></g>`:''}</g>`).join('');
  return `<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="1200" height="675" viewBox="0 0 1200 675" role="img"><title>${esc(item.visual)}</title><desc>${esc(item.steps.join(' → '))}. Ilustrație explicativă CAB-IT.</desc><defs><linearGradient id="bg" x2="1" y2="1"><stop stop-color="#fbfdfd"/><stop offset="1" stop-color="${pale}"/></linearGradient><radialGradient id="glow"><stop stop-color="${tint}" stop-opacity=".9"/><stop offset="1" stop-color="${tint}" stop-opacity="0"/></radialGradient></defs><style>text{font-family:Segoe UI,Arial,sans-serif;fill:#14343d}${animated?`.step{animation:highlight 1.2s ease-out 1 forwards}.step0{animation-delay:0s}.step1{animation-delay:1.2s}.step2{animation-delay:2.4s}@keyframes highlight{0%{opacity:.15}45%{opacity:.85}100%{opacity:.38}}@media(prefers-reduced-motion:reduce){.step{animation:none}}`:''}</style><rect width="1200" height="675" fill="url(#bg)"/><circle cx="1100" cy="150" r="320" fill="url(#glow)"/><path d="M850 0c-100 140 400 130 300 340" stroke="${tint}" stroke-width="2" fill="none"/><path d="M860 0c-100 140 400 130 300 340" stroke="white" stroke-width="14" fill="none" opacity=".8"/><image x="60" y="40" width="50" height="50" xlink:href="data:image/png;base64,${logo}"/><text x="118" y="73" font-size="24" font-weight="700" letter-spacing="1">CAB-IT EXPERT</text><text x="1135" y="71" text-anchor="end" font-size="17" fill="${ink}">GHIDURI PRACTICE PENTRU AFACERI</text>${title}<text x="66" y="${lines.length>1?285:255}" font-size="21" fill="#54717b">Problema · Verificarea · Rezultatul</text>${cards}<text x="65" y="619" font-size="17" fill="#54717b">Schemă editorială • nu este o captură a produsului</text><text x="1135" y="619" text-anchor="end" font-size="20" font-weight="600" fill="${ink}">cab-it.ro</text></svg>`;
}
(async()=>{
  logo=(await sharp(path.join(root,'assets/img/brand/cab-it-header-symbol-clean.webp')).png().toBuffer()).toString('base64');
  const manifest=[];
  for(let n=0;n<items.length;n++){
    const item=items[n], source=svg(item,n,false), stem=path.join(output,item.slug);
    fs.writeFileSync(stem+'.svg',source);
    await sharp(Buffer.from(source)).webp({quality:90}).toFile(stem+'.webp');
    manifest.push('assets/img/blog/editorial-2027-lot2/'+item.slug+'.webp');
    if(item.animated){fs.writeFileSync(stem+'-flow.svg',svg(item,n,true));manifest.push('assets/img/blog/editorial-2027-lot2/'+item.slug+'-flow.svg');}
  }
  fs.writeFileSync(path.join(root,'cabit-cms/data/business-guides-2027-lot2-media.json'),JSON.stringify(manifest,null,2)+'\n');
  console.log(JSON.stringify({covers:items.length,publicAssets:manifest.length}));
})().catch(error=>{console.error(error);process.exit(1)});
