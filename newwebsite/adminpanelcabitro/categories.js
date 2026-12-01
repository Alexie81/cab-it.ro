(function () {
  'use strict';
  const root=document.querySelector('[data-categories]');if(!root)return;
  const $=s=>root.querySelector(s), form=$('.cats-filters'), list=$('[data-cat-list]'), wrap=$('.cats-table-wrap'), dialog=document.getElementById('category-editor'), editor=dialog.querySelector('form'), name=editor.elements.name, slug=editor.elements.slug;
  const element=(tag,cls,text)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(text!==undefined)n.textContent=text;return n;};
  const icon={folder:'<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 7a2 2 0 0 1 2-2h5l2 3h7a2 2 0 0 1 2 2v9H3V7Z"/><path d="M3 10h18"/></svg>',edit:'<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m15 4 5 5M4 20l5-1L21 7l-4-4L5 15l-1 5Z"/></svg>',chevron:'<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m9 6 6 6-6 6"/></svg>'};
  let state={usage:'',page:1}, current=null, snapshot='', busy=false, slugEdited=false, controller=null, requestId=0, timer=0;
  const date=v=>v?new Intl.DateTimeFormat('ro-RO',{day:'2-digit',month:'2-digit',year:'numeric',timeZone:'Europe/Bucharest'}).format(new Date(v)):'—';
  const slugify=v=>v.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
  const signature=()=>JSON.stringify([name.value,slug.value]);
  function message(text,error=false){const node=$('[data-cat-feedback]');node.textContent=text;node.hidden=!text;node.classList.toggle('is-error',error);}
  async function api(query='',body=null,signal){const response=await fetch('categories-api.php'+(query?'?'+query:''),{credentials:'same-origin',cache:'no-store',signal,...(body?{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:JSON.stringify(body)}:{})});const data=await response.json();if(!response.ok)throw new Error(data.error||'Nu am putut încărca lista.');return data;}
  function row(r){
    const tr=element('tr','cats-row'), identity=element('td'), button=element('button','cats-name-button');button.type='button';button.setAttribute('aria-label','Editează categoria '+r.name);
    const symbol=element('span','cats-row-icon');symbol.innerHTML=icon.folder;const copy=element('span','cats-row-copy');copy.append(element('strong','',r.name),element('small','','#'+r.slug));button.append(symbol,copy);button.addEventListener('click',()=>open(r.id));identity.append(button);
    const projects=element('td','cats-project-cell'), badge=element('span','cats-project-badge'+(!r.works_count?' is-empty':''),r.works_count+' '+(r.works_count===1?'proiect':'proiecte'));projects.append(badge);
    const created=element('td','cats-date-cell');created.append(element('small','cats-mobile-label','Creată la'),element('time','',date(r.created_at)));created.querySelector('time').dateTime=r.created_at;
    const actions=element('td','cats-row-actions'), edit=element('button','cats-edit-button');edit.type='button';edit.title='Editează '+r.name;edit.setAttribute('aria-label','Deschide '+r.name);edit.innerHTML=icon.edit;edit.addEventListener('click',()=>open(r.id));actions.append(edit);tr.append(identity,projects,created,actions);return tr;
  }
  async function load(){
    controller?.abort();controller=new AbortController();const own=controller;wrap.setAttribute('aria-busy','true');
    const params=new URLSearchParams(new FormData(form));params.set('usage',state.usage);params.set('page',state.page);params.set('per_page',$('[name=per_page]').value);
    try {const data=await api(params,null,own.signal);if(own!==controller)return;
      list.replaceChildren(...data.items.map(row));$('.cats-empty').hidden=!!data.items.length;$('.cats-table').hidden=!data.items.length;state.page=data.page;
      Object.entries(data.stats).forEach(([key,value])=>$('[data-cat-count="'+key+'"]').textContent=new Intl.NumberFormat('ro-RO').format(value));
      const badge=document.querySelector('.cms-nav-link[href="?section=categories"] .cms-count');if(badge)badge.textContent=data.stats.all;
      $('[data-cat-total]').textContent=data.total+' '+(data.total===1?'categorie':'categorii');$('[data-cat-range]').textContent=(data.total?(data.page-1)*data.per_page+1:0)+'–'+Math.min(data.page*data.per_page,data.total)+' din '+data.total;
      $('[data-cat-page]').textContent=data.page+' / '+data.pages;$('[data-cat-prev]').disabled=data.page<=1;$('[data-cat-next]').disabled=data.page>=data.pages;
      root.querySelectorAll('[data-cat-usage]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.catUsage===state.usage)));
    }catch(error){if(error.name!=='AbortError')message(error.message,true);}finally{if(own===controller)wrap.setAttribute('aria-busy','false');}
  }
  function preview(){dialog.querySelector('[data-cat-preview-name]').textContent=name.value.trim()||'Noua ta categorie';dialog.querySelector('[data-cat-name-count]').textContent=name.value.length+' / 80';}
  function fill(r){
    current=r;editor.reset();name.value=r?.name||'';slug.value=r?.slug||'';slugEdited=!!r;snapshot=signature();
    dialog.querySelector('h2').textContent=r?'Editează categoria':'Categorie nouă';dialog.querySelector('[data-cat-delete]').hidden=!r;dialog.querySelector('[data-cat-error]').hidden=true;
    const count=r?.works_count||0;dialog.querySelector('[data-cat-preview-count]').textContent=r?(count?count+' '+(count===1?'proiect asociat':'proiecte asociate'):'Niciun proiect asociat'):'Pregătită pentru proiectele tale';
    dialog.querySelector('.cats-projects').hidden=!r;dialog.querySelector('[data-cat-project-total]').textContent=count;
    const projects=dialog.querySelector('[data-cat-projects]');projects.replaceChildren();
    (r?.works||[]).forEach(w=>{const a=element('a','');a.href='index.php?section=portfolio&edit='+w.id;a.append(element('span','',w.title));const arrow=element('span');arrow.innerHTML=icon.chevron;a.append(arrow);a.addEventListener('click',async e=>{if(signature()!==snapshot){e.preventDefault();if(await confirmDiscard())location.href=a.href;}});projects.append(a);});
    if(!count)projects.append(element('p','','Poți atribui categoria când editezi un proiect din portofoliu.'));preview();
  }
  async function open(id){const own=++requestId;try{const data=id?await api('id='+id):null;if(own!==requestId)return;fill(data?.item||null);CmsDialogs.open(dialog);}catch(e){message(e.message,true);}}
  async function confirmDiscard(){return !!(await CmsDialogs.ask({kind:'unsaved',title:'Păstrezi modificările?',message:'Ai schimbări nesalvate în această categorie.',cancel:'Continuă editarea',accept:'Renunță la modificări'}));}
  dialog.beforeClose=async()=>!busy&&(signature()===snapshot||await confirmDiscard());
  function setBusy(value){busy=value;editor.querySelectorAll('button,input').forEach(b=>b.disabled=value);dialog.querySelector('.cms-dialog-x').disabled=value;}
  function showError(text){const node=dialog.querySelector('[data-cat-error]');node.textContent=text;node.hidden=false;node.scrollIntoView({block:'nearest',behavior:'smooth'});}
  async function mutate(action){
    if(busy)return;
    if(action==='delete'&&!(await CmsDialogs.ask({title:'Ștergi această categorie?',message:'„'+current.name+'” va fi eliminată. Cele '+current.works_count+' proiecte asociate rămân în portofoliu și își păstrează celelalte categorii.',accept:'Șterge categoria',danger:true})))return;
    setBusy(true);dialog.querySelector('[data-cat-error]').hidden=true;
    try{const data=await api('',{action,id:current?.id||0,revision:current?.revision||'',name:name.value,slug:slug.value});snapshot=signature();setBusy(false);await CmsDialogs.close(dialog);message(data.warning||(action==='delete'?'Categoria a fost ștearsă. Proiectele au fost păstrate.':'Categoria a fost salvată.'),!!data.warning);await load();}
    catch(e){setBusy(false);showError(e.message);}
  }
  editor.addEventListener('submit',e=>{e.preventDefault();mutate('save');});
  name.addEventListener('input',()=>{if(!slugEdited)slug.value=slugify(name.value);preview();});slug.addEventListener('input',()=>{slugEdited=true;});
  dialog.querySelector('[data-cat-auto-slug]').addEventListener('click',()=>{slugEdited=false;slug.value=slugify(name.value);});dialog.querySelector('[data-cat-delete]').addEventListener('click',()=>mutate('delete'));
  $('[data-cat-new]').addEventListener('click',()=>open());form.addEventListener('submit',e=>{e.preventDefault();clearTimeout(timer);state.page=1;message('');load();});
  form.q.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>{state.page=1;message('');load();},230);});form.sort.addEventListener('change',()=>{state.page=1;load();});
  root.querySelectorAll('[data-cat-usage]').forEach(b=>b.addEventListener('click',()=>{state.usage=b.dataset.catUsage;state.page=1;message('');load();}));
  function reset(){clearTimeout(timer);form.reset();state={usage:'',page:1};message('');load();}
  $('[data-cat-reset]').addEventListener('click',reset);$('[data-cat-reset-empty]').addEventListener('click',reset);
  $('[name=per_page]').addEventListener('change',()=>{state.page=1;load();});$('[data-cat-prev]').addEventListener('click',()=>{state.page--;load();});$('[data-cat-next]').addEventListener('click',()=>{state.page++;load();});
  load();const initial=new URLSearchParams(location.search);if(initial.has('new'))open();else if(/^\d+$/.test(initial.get('edit')||''))open(Number(initial.get('edit')));
})();
