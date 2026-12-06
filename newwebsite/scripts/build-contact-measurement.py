"""Rebuild the shared collector from its small source module; do not hand-edit minified assets."""
from pathlib import Path
import gzip, subprocess
ROOT=Path(__file__).resolve().parents[1]
entry=ROOT/'assets/js/cabit-next.js'
source=entry.read_text(encoding='utf-8')
start=source.index('/* CAB-IT contact measurement:')
end=source.index('\n(function () {',source.index('})();',start)+5)
source=source[:start]+(ROOT/'assets/js/contact-measurement.js').read_text(encoding='utf-8')+'\n'+source[end:]
entry.write_text(source,encoding='utf-8')
esbuild=ROOT/'scripts/article-editor/node_modules/esbuild/bin/esbuild'
subprocess.run(['node',str(esbuild),str(entry),'--minify','--target=es2020','--outfile='+str(ROOT/'assets/js/cabit-next.min.js')],check=True)
for path in ['assets/js/cabit-next.min.js','assets/js/news-consent.js']:
    p=ROOT/path
    Path(str(p)+'.gz').write_bytes(gzip.compress(p.read_bytes(),mtime=0))
