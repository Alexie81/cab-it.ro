(()=>{'use strict';
const dialog=document.querySelector('#article-statistics');if(!dialog)return;
const $=s=>dialog.querySelector(s),labels={views:'Vizualizări',opens:'Deschideri din site',links:'Clicuri pe linkuri',phone:'Clicuri pe apel',whatsapp:'Clicuri pe WhatsApp',shares:'Distribuiri inițiate'};
const colors={views:'#287df0',opens:'#7952cc',links:'#0d9488',phone:'#d59724',whatsapp:'#16a66c',shares:'#d15b86'};
let slug='',report=null,metric='views',chart=null,controller,loadChart;
dialog.querySelectorAll('[data-conversion-metric]').forEach(button=>{
 const key=button.dataset.statMetric;
 labels[key]=button.querySelector('small').textContent;
 colors[key]='#087968';
});
const date=s=>new Date(s+'T12:00:00').toLocaleDateString('ro-RO',{day:'2-digit',month:'short'}),number=n=>new Intl.NumberFormat('ro').format(n);
function chartReady(){return loadChart??=(window.Chart?Promise.resolve():new Promise((resolve,reject)=>{const s=document.createElement('script');s.src='../assets/js/vendor/chartjs-4.6.2/chart.umd.min.js';s.onload=resolve;s.onerror=()=>{loadChart=null;reject(Error('Graficul nu s-a încărcat. Datele rămân disponibile în tabel.'));};document.head.append(s);}));}
function draw(){
 if(!report)return;dialog.querySelectorAll('[data-stat-metric]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.statMetric===metric)));
 $('[data-stat-chart-title]').textContent=labels[metric];const rows=Object.entries(report.series),values=rows.map(([,r])=>r[metric]||0);
 const tbody=$('[data-stat-rows]');tbody.replaceChildren();rows.slice().reverse().forEach(([day,row])=>{const tr=document.createElement('tr');const td=document.createElement('td');td.textContent=date(day);tr.append(td);for(const key of Object.keys(labels)){const cell=document.createElement('td');cell.textContent=number(row[key]||0);tr.append(cell);}tbody.append(tr);});
 if(!window.Chart)return;
 if(chart){chart.data.labels=rows.map(([day])=>day);chart.data.datasets[0].data=values;chart.data.datasets[0].pointRadius=rows.length>40?0:3;chart.data.datasets[0].label=labels[metric];chart.data.datasets[0].borderColor=colors[metric];chart.data.datasets[0].backgroundColor=colors[metric]+'12';chart.update();return;}
 chart=new Chart($('canvas'),{type:'line',data:{labels:rows.map(([day])=>day),datasets:[{label:labels[metric],data:values,borderColor:colors[metric],backgroundColor:colors[metric]+'12',fill:true,tension:.25,borderWidth:2.5,pointRadius:rows.length>40?0:3,pointHoverRadius:6}]},options:{responsive:true,maintainAspectRatio:false,animation:{duration:450},interaction:{mode:'index',intersect:false},plugins:{legend:{display:false},tooltip:{displayColors:false,backgroundColor:'#fff',titleColor:'#253c54',bodyColor:'#416077',borderColor:'#d9e6f4',borderWidth:1,padding:12,cornerRadius:12,callbacks:{title:items=>new Date(items[0].label+'T12:00:00').toLocaleDateString('ro-RO'),label:ctx=>`${labels[metric]}: ${number(ctx.raw)}`}}},scales:{x:{grid:{display:false},ticks:{maxTicksLimit:6,maxRotation:0,color:'#8494a6',callback:function(value){return date(this.getLabelForValue(value));}},border:{display:false}},y:{beginAtZero:true,ticks:{precision:0,maxTicksLimit:5,color:'#8494a6'},grid:{color:'#eaf0f7'},border:{display:false}}}}});
}
async function load(){
 controller?.abort();controller=new AbortController();const signal=controller.signal;const period=$('[name=stats_period]').value;$('[data-stat-dates]').hidden=period!=='custom';
 const params=new URLSearchParams({stats:'1',slug,period,from:$('[name=stats_from]').value,until:$('[name=stats_until]').value});$('[data-stat-error]').hidden=true;dialog.setAttribute('aria-busy','true');
 try{const response=await fetch('article-editor-api.php?'+params,{credentials:'same-origin',cache:'no-store',signal});const data=await response.json();if(!response.ok)throw Error(data.error||'Statisticile nu au putut fi încărcate.');if(signal.aborted)return;
 report=data.report;$('[data-stat-article]').textContent=data.title;$('[data-stat-range]').textContent=date(report.from)+' – '+date(report.until);$('[data-stat-start]').textContent='Măsurare pe articol din '+new Date(report.started_at).toLocaleDateString('ro-RO')+'.';
 for(const [key,value]of Object.entries(report.totals)){const target=$(`[data-stat-value="${key}"]`);if(target)target.textContent=number(value);}
 $('[data-stat-empty]').hidden=Object.values(report.totals).some(Boolean);draw();await chartReady();if(!signal.aborted)draw();
 }catch(e){if(e.name!=='AbortError'){$('[data-stat-error]').textContent=e.message;$('[data-stat-error]').hidden=false;}}finally{if(!signal.aborted)dialog.setAttribute('aria-busy','false');}
}
document.addEventListener('click',e=>{const b=e.target.closest('[data-article-stats]');if(!b)return;e.preventDefault();slug=b.dataset.articleStats;if(b.dataset.days)$('[name=stats_period]').value=b.dataset.days;report=null;metric='views';chart?.destroy();chart=null;$('[data-stat-article]').textContent='Se încarcă articolul…';dialog.querySelectorAll('[data-stat-value]').forEach(v=>v.textContent='—');$('[data-stat-rows]').replaceChildren();window.CmsDialogs.open(dialog,{focus:false});load();});
dialog.addEventListener('click',e=>{const b=e.target.closest('[data-stat-metric]');if(b){metric=b.dataset.statMetric;draw();}});
dialog.addEventListener('change',e=>{if(e.target.matches('[name^=stats_]'))load();});dialog.addEventListener('close',()=>controller?.abort());
const now=new Date(),end=new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Bucharest'}).format(now);$('[name=stats_until]').value=end;$('[name=stats_until]').max=end;$('[name=stats_from]').max=end;now.setDate(now.getDate()-29);$('[name=stats_from]').value=new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Bucharest'}).format(now);
const deep=new URLSearchParams(location.search);if(deep.get('stats')){slug=deep.get('stats');if(deep.get('stats_from')&&deep.get('stats_until')){$('[name=stats_period]').value='custom';$('[name=stats_from]').value=deep.get('stats_from');$('[name=stats_until]').value=deep.get('stats_until');}window.CmsDialogs.open(dialog,{focus:false});load();}
})();
