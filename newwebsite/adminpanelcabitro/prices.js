(()=>{'use strict';
 const root=document.querySelector('[data-prices]');if(!root)return;
 const $=s=>root.querySelector(s),dialog=document.getElementById('price-editor'),form=dialog.querySelector('form'),fields=form.elements,list=$('[data-price-list]');
 const el=(tag,cls,text)=>{const n=document.createElement(tag);n.className=cls||'';if(text!==undefined)n.textContent=text;return n;};
 const svg=path=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+path+'</svg>';
 const icons={edit:svg('<path d="m15 4 5 5M4 20l5-1L21 7l-4-4L5 15l-1 5Z"/>'),arrow:svg('<path d="m9 6 6 6-6 6"/>'),Website:svg('<rect x="3" y="4" width="18" height="13" rx="3"/><path d="M8 21h8m-4-4v4M3 8h18"/><path d="M6 6h.01M9 6h.01"/>'),SEO:svg('<circle cx="10" cy="10" r="7"/><path d="m15 15 6 6M6 12l3-3 3 2 2-4"/>'),Promovare:svg('<path d="m14 4 7-2v18l-7-3H5a3 3 0 0 1-3-3v-4a3 3 0 0 1 3-3h9V4ZM14 7v10M6 17l2 5h4l-2-5"/>'),Automatizări:svg('<rect x="5" y="5" width="14" height="14" rx="4"/><path d="M9 2v3m6-3v3M9 19v3m6-3v3M2 9h3m-3 6h3m14-6h3m-3 6h3m-12-5 2-3-1 4h3l-2 3"/>'),Analiză:svg('<path d="M4 3v17h17M8 15v-4m5 4V7m5 8v-6"/>')};
 const normalize=s=>s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,''),number=n=>new Intl.NumberFormat('ro-RO',{minimumFractionDigits:Number.isInteger(n)?0:2,maximumFractionDigits:2}).format(n),tax=p=>p.mode==='quote'?'':({without:'Fără TVA',included:'TVA inclus',none:''}[p.tax]);
 let items=[],group='',current=null,busy=false,snapshot='';
 function values(){return{mode:fields.mode.value,label:fields.label.value,amount:fields.amount.value,currency:fields.currency.value,period:fields.period.value,tax:fields.tax.value};}
 function signature(){return JSON.stringify(values());}
 function text(p){if(p.mode==='quote')return p.label||'Ofertă personalizată';const amount=Number(String(p.amount).replace(',','.'));return[(p.mode==='from'?'De la':p.mode==='fixed'?'Fix':p.label),Number.isFinite(amount)?number(amount):'—',p.currency==='RON'?'lei':'EUR',p.period].filter(Boolean).join(' ');}
 function message(value,error=false){const n=$('[data-price-feedback]');n.textContent=value;n.hidden=!value;n.classList.toggle('is-error',error);}
 async function api(body){const r=await fetch('prices-api.php',{credentials:'same-origin',cache:'no-store',...(body?{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:JSON.stringify(body)}:{})});const data=await r.json();if(!r.ok)throw new Error(data.error||'Nu am putut încărca prețurile.');return data;}
 function card(p,i){
  const b=el('button','rates-card');b.type='button';b.dataset.category=p.group;b.style.animationDelay=Math.min(i*25,150)+'ms';b.setAttribute('aria-label','Editează '+p.name+', '+text(p));
  const top=el('span','rates-card-top'),category=el('span','rates-category'),icon=el('span','rates-category-icon');icon.innerHTML=icons[p.group]||icons.Website;category.append(icon,el('span','',p.group));
  const edit=el('span','rates-edit');edit.innerHTML=icons.edit;top.append(category,edit);
  const value=el('span','rates-card-value'+(p.mode==='quote'?' is-quote':''));
  if(p.mode==='quote'){value.append(el('span','rates-quote',p.label||'Ofertă personalizată'));}
  else{value.append(el('span','rates-prefix',p.mode==='from'?'De la':p.mode==='fixed'?'Preț fix':p.label),el('span','rates-amount-value',number(Number(p.amount))),el('span','rates-unit',[(p.currency==='RON'?'lei':'EUR'),p.period].filter(Boolean).join(' ')));}
  const footer=el('span','rates-card-footer'),action=el('span','rates-card-action','Editează');const arrow=el('span','rates-card-arrow');arrow.innerHTML=icons.arrow;action.append(arrow);footer.append(el('span','rates-tax',tax(p)|| (p.mode==='quote'?'La cerere':'Tarif serviciu')),action);
  b.append(top,el('span','rates-card-name',p.name),value,footer);b.addEventListener('click',()=>open(p));return b;
 }
 function render(){const q=normalize($('input[type=search]').value.trim());const filtered=items.filter(p=>(!group||p.group===group)&&q.split(/\s+/).every(t=>normalize(p.name+' '+p.group+' '+text(p)).includes(t)));list.replaceChildren(...filtered.map(card));$('[data-price-count]').textContent=filtered.length+' servicii și pachete';$('[data-price-empty]').hidden=!!filtered.length;root.querySelectorAll('[data-price-group]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.priceGroup===group)));}
 function preview(){const p=values(),quote=p.mode==='quote';dialog.querySelector('[data-price-preview]').textContent=text(p);dialog.querySelector('[data-price-preview-tax]').textContent=tax(p);dialog.querySelector('[data-price-label-field]').hidden=!['custom','quote'].includes(p.mode);dialog.querySelector('.rates-values').hidden=quote;dialog.querySelector('[data-price-period-field]').hidden=quote;fields.amount.required=!quote;}
 function open(p){current=p;form.reset();for(const k of ['mode','label','amount','currency','period','tax'])fields[k].value=p[k]??'';dialog.querySelector('h2').textContent=p.name;dialog.querySelector('[data-price-url]').href=p.url;dialog.querySelector('[data-price-error]').hidden=true;snapshot=signature();preview();CmsDialogs.open(dialog);}
 dialog.beforeClose=async()=>!busy&&(snapshot===signature()||await CmsDialogs.ask({kind:'unsaved',title:'Ai modificări nesalvate',message:'Prețul de pe website rămâne neschimbat dacă închizi acum.',cancel:'Continuă editarea',accept:'Renunță la modificări'}));
 form.addEventListener('input',preview);form.addEventListener('change',e=>{if(e.target.name==='mode'){if(fields.mode.value==='quote')fields.label.value='Ofertă personalizată';else if(fields.mode.value==='custom'&&fields.label.value==='Ofertă personalizată')fields.label.value='începând de la';}preview();});
 function setBusy(v){busy=v;form.querySelectorAll('button,input,select').forEach(n=>n.disabled=v);dialog.querySelector('.cms-dialog-x').disabled=v;form.querySelector('.rates-save span').textContent=v?'Se salvează…':'Salvează pe website';form.setAttribute('aria-busy',String(v));}
 form.addEventListener('submit',async e=>{e.preventDefault();if(busy)return;const input={...values(),id:current.id,revision:current.revision};setBusy(true);dialog.querySelector('[data-price-error]').hidden=true;try{const data=await api(input);items=items.map(p=>p.id===data.item.id?data.item:p);snapshot=signature();setBusy(false);await CmsDialogs.close(dialog);render();message('Preț salvat. Paginile serviciului au fost actualizate.');}catch(error){setBusy(false);const n=dialog.querySelector('[data-price-error]');n.textContent=error.message;n.hidden=false;n.scrollIntoView({block:'nearest',behavior:'smooth'});}});
 $('input[type=search]').addEventListener('input',render);root.querySelectorAll('[data-price-group]').forEach(b=>b.addEventListener('click',()=>{group=b.dataset.priceGroup;render();}));
 window.addEventListener('beforeunload',e=>{if(dialog.open&&signature()!==snapshot){e.preventDefault();e.returnValue='';}});
 const exportDialog=document.getElementById('price-export'),exportForm=exportDialog.querySelector('form'),exportError=exportDialog.querySelector('[data-price-export-error]');let exporting=false;
 const exportLabel=()=>{exportForm.querySelector('.rates-save span').textContent=exporting?'Se pregătește…':'Descarcă '+(exportForm.elements.format.value==='pdf'?'PDF':'Excel');};
 $('[data-price-export]').addEventListener('click',()=>{exportForm.elements.group.value=group;exportError.hidden=true;exportLabel();CmsDialogs.open(exportDialog);});
 exportDialog.beforeClose=()=>!exporting;
 exportForm.addEventListener('change',exportLabel);
 exportForm.addEventListener('submit',async e=>{
  e.preventDefault();if(exporting)return;
  const format=exportForm.elements.format.value,params=new URLSearchParams({format,group:exportForm.elements.group.value});
  exporting=true;$('[data-price-export]').disabled=true;exportError.hidden=true;exportLabel();exportForm.setAttribute('aria-busy','true');exportDialog.querySelectorAll('button,input,select').forEach(n=>n.disabled=true);
  try{
   const response=await fetch('prices-export.php?'+params,{credentials:'same-origin',cache:'no-store'});
   const expected=format==='pdf'?'application/pdf':'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
   if(!response.ok||!response.headers.get('Content-Type')?.includes(expected))throw Error(response.status===401?'Sesiunea a expirat. Autentifică-te din nou pentru export.':'Raportul nu a putut fi generat. Încearcă din nou.');
   const blob=await response.blob(),url=URL.createObjectURL(blob),a=document.createElement('a');
   a.href=url;a.download=response.headers.get('Content-Disposition')?.match(/filename="([^"]+)"/)?.[1]||'CAB-IT-Preturi.'+format;
   document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),60000);
   exporting=false;await CmsDialogs.close(exportDialog);message('Raportul '+(format==='pdf'?'PDF':'Excel')+' este pregătit pentru descărcare.');
  }catch(error){exportError.textContent=error.message;exportError.hidden=false;}
  finally{exporting=false;$('[data-price-export]').disabled=false;exportForm.setAttribute('aria-busy','false');exportDialog.querySelectorAll('button,input,select').forEach(n=>n.disabled=false);exportLabel();}
 });
 api().then(data=>{items=data.items;render();}).catch(e=>message(e.message,true)).finally(()=>list.setAttribute('aria-busy','false'));
})();
