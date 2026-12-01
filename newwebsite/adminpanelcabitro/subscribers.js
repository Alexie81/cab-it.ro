(function(){
  'use strict';
  const root=document.querySelector('[data-subscribers]');if(!root)return;
  const form=root.querySelector('.subs-filters'),list=root.querySelector('[data-subs-list]'),detail=document.getElementById('subscriber-detail'),exportDialog=document.getElementById('subscribers-export'),feedback=root.querySelector('[data-subs-feedback]');
  const svg={arrow:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m9 6 6 6-6 6"/></svg>',pause:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="5" y="4" width="5" height="16" rx="2"/><rect x="14" y="4" width="5" height="16" rx="2"/></svg>',check:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m5 12 4 4L19 6"/></svg>'};
  let state={status:'',page:1},current=null,controller=null,busy=false,searchTimer=0,detailRequest=0;
  const $=(selector)=>root.querySelector(selector),el=(tag,cls,text)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(text!==undefined)n.textContent=text;return n;};
  const date=(v,time=false)=>v?new Intl.DateTimeFormat('ro-RO',{day:'2-digit',month:'2-digit',year:'numeric',...(time?{hour:'2-digit',minute:'2-digit'}:{}),timeZone:'Europe/Bucharest'}).format(new Date(v)):'—';
  function message(text,error=false){feedback.textContent=text;feedback.hidden=!text;feedback.classList.toggle('is-error',error);}
  function params(){const p=new URLSearchParams(new FormData(form));p.set('status',state.status);p.set('page',state.page);p.set('per_page',$('[name=per_page]').value);return p;}
  async function request(query,body,signal){const response=await fetch('subscribers-api.php'+(query?'?'+query:''),{credentials:'same-origin',cache:'no-store',signal,...(body?{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf},body:JSON.stringify(body)}:{})});const data=await response.json();if(!response.ok)throw new Error(data.error||'Nu am putut încărca datele.');return data;}
  function renderRow(r){
    const row=el('button','subs-row');row.type='button';row.dataset.subscriberId=r.id;row.setAttribute('aria-label','Detalii pentru '+r.email);
    const person=el('span','subs-person'),avatar=el('span','subs-avatar',r.email.charAt(0).toUpperCase()),copy=el('span'),meta=el('small','',r.source==='local-demo'?'Test local':r.source);avatar.setAttribute('aria-hidden','true');copy.append(el('strong','',r.email));if(r.is_demo)meta.append(el('span','subs-test','Test'));copy.append(meta);person.append(avatar,copy);
    const status=el('span','subs-status'+(r.status==='unsubscribed'?' is-unsubscribed':''),r.status==='active'?'Abonat':'Dezabonat');
    const created=el('span','subs-cell');created.append(el('span','',date(r.created_at)),el('small','','Prima abonare'));
    const duration=el('span','subs-cell');duration.append(el('span','',r.duration),el('small','','Timp activ'));
    const arrow=el('span','subs-row-arrow');arrow.innerHTML=svg.arrow;arrow.setAttribute('aria-hidden','true');row.append(person,status,created,duration,arrow);row.addEventListener('click',()=>openDetail(r.id));return row;
  }
  async function load(){
    if(controller)controller.abort();controller=new AbortController();const own=controller;list.setAttribute('aria-busy','true');
    try{
      const data=await request(params(),null,own.signal);if(own!==controller)return;list.replaceChildren(...data.items.map(renderRow));
      if(!data.items.length){const empty=el('div','subs-empty');empty.append(el('h2','','Niciun contact în această listă.'),el('p','','Schimbă filtrele sau revino după prima abonare.'));list.append(empty);}
      state.page=data.page;Object.keys(data.stats).forEach(key=>$('[data-subs-count="'+key+'"]').textContent=new Intl.NumberFormat('ro-RO').format(data.stats[key]));
      const badge=document.querySelector('.cms-nav-link[href="?section=subscribers"] .cms-count');if(badge)badge.textContent=data.active_total;
      $('[data-subs-total]').textContent=data.total+' '+(data.total===1?'contact':'contacte');$('[data-subs-range]').textContent=(data.total?(data.page-1)*data.per_page+1:0)+'–'+Math.min(data.page*data.per_page,data.total)+' din '+data.total;
      $('[data-subs-page]').textContent=data.page+' / '+data.pages;$('[data-subs-prev]').disabled=data.page<=1;$('[data-subs-next]').disabled=data.page>=data.pages;
      root.querySelectorAll('[data-subs-status]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.subsStatus===state.status)));
    }catch(error){if(error.name!=='AbortError')message(error.message,true);}finally{if(own===controller)list.setAttribute('aria-busy','false');}
  }
  function fillDetail(r){
    current=r;detail.querySelector('[data-sub-email]').textContent=r.email;const status=detail.querySelector('[data-sub-status]');status.textContent=r.status==='active'?'Abonat activ':'Dezabonat';status.classList.toggle('is-unsubscribed',r.status!=='active');
    detail.querySelector('[data-sub-demo]').hidden=!r.is_demo;detail.querySelector('[data-sub-source]').textContent='Sursă: '+(r.source==='local-demo'?'Test local':r.source);
    detail.querySelector('[data-sub-duration]').textContent=r.duration;detail.querySelector('[data-sub-created]').textContent=date(r.created_at,true);
    detail.querySelector('[data-sub-state-label]').firstChild.textContent=r.status==='active'?'Activ din':'Dezabonat la';detail.querySelector('[data-sub-state-date]').textContent=date(r.status==='active'?r.active_since:r.unsubscribed_at,true);
    const history=detail.querySelector('[data-sub-history]');history.replaceChildren();r.history.forEach(h=>{const li=el('li'),copy=el('span');copy.append(el('strong','',({subscribed:'Prima abonare',unsubscribed:'Dezabonare',resubscribed:'Reabonare'})[h.action]||h.action),el('small','',h.actor.startsWith('admin:')?'Din panoul de administrare':h.actor==='local-demo'?'Contact demonstrativ':'Formularul website-ului'));const time=el('time','',date(h.occurred_at,true));time.dateTime=h.occurred_at;li.append(copy,time);history.append(li);});
    const toggle=detail.querySelector('[data-sub-toggle]');toggle.classList.toggle('is-unsubscribe',r.status==='active');toggle.innerHTML=r.status==='active'?svg.pause:svg.check;toggle.append(document.createTextNode(r.status==='active'?'Dezabonează':'Reabonează'));detail.querySelector('[data-sub-error]').hidden=true;
  }
  async function openDetail(id){const version=++detailRequest;try{const data=await request('id='+id);if(version!==detailRequest)return;fillDetail(data.item);CmsDialogs.open(detail);}catch(e){message(e.message,true);}}
  async function action(kind){
    if(busy||!current)return;busy=true;const r=current;const choices={delete:{title:'Ștergi acest contact?',message:r.email+' va fi eliminat definitiv, împreună cu istoricul. Abonarea se oprește automat.',accept:'Șterge și dezabonează',danger:true},unsubscribe:{title:'Oprești abonarea?',message:r.email+' va fi scos din lista abonaților activi. Păstrezi contactul și istoricul.',accept:'Dezabonează',notice:false},resubscribe:{title:'Reactivezi abonarea?',message:'Folosește această opțiune când persoana a cerut să primească din nou noutățile. Data primei abonări și istoricul se păstrează.',accept:'Reabonează'}};
    try{
      if(!(await CmsDialogs.ask(choices[kind])))return;
      detail.querySelectorAll('[data-sub-toggle],[data-sub-delete]').forEach(b=>b.disabled=true);
      await request('',{action:kind,id:r.id,version:r.version});
      if(kind==='delete'){await CmsDialogs.close(detail);current=null;}else{const data=await request('id='+r.id);fillDetail(data.item);}
      message(({delete:'Contactul a fost șters și dezabonat.',unsubscribe:'Abonarea a fost oprită.',resubscribe:'Abonarea a fost reactivată.'})[kind]);await load();
    }catch(e){const error=detail.querySelector('[data-sub-error]');error.hidden=false;error.textContent=e.message;error.classList.add('is-error');}
    finally{busy=false;detail.querySelectorAll('[data-sub-toggle],[data-sub-delete]').forEach(b=>b.disabled=false);}
  }
  form.addEventListener('submit',e=>{e.preventDefault();clearTimeout(searchTimer);state.page=1;message('');load();});
  form.q.addEventListener('input',()=>{clearTimeout(searchTimer);searchTimer=setTimeout(()=>{state.page=1;message('');load();},300);});
  form.period.addEventListener('change',()=>{const custom=form.period.value==='custom';form.querySelector('.subs-date-range').hidden=!custom;form.querySelectorAll('[type=date]').forEach(i=>{i.required=custom;i.setCustomValidity('');});if(!custom){state.page=1;message('');load();}else checkDates(form);});
  form.sort.addEventListener('change',()=>{state.page=1;load();});
  root.querySelectorAll('[data-subs-status]').forEach(b=>b.addEventListener('click',()=>{state.status=b.dataset.subsStatus;state.page=1;message('');load();}));
  $('[name=per_page]').addEventListener('change',()=>{state.page=1;load();});$('[data-subs-prev]').addEventListener('click',()=>{state.page--;load();});$('[data-subs-next]').addEventListener('click',()=>{state.page++;load();});
  $('[data-subs-reset]').addEventListener('click',()=>{clearTimeout(searchTimer);form.reset();form.querySelector('.subs-date-range').hidden=true;form.querySelectorAll('[type=date]').forEach(i=>{i.required=false;i.setCustomValidity('');});state={status:'',page:1};message('');load();});
  detail.querySelector('[data-sub-toggle]').addEventListener('click',()=>action(current.status==='active'?'unsubscribe':'resubscribe'));detail.querySelector('[data-sub-delete]').addEventListener('click',()=>action('delete'));
  $('[data-subs-export]').addEventListener('click',()=>{CmsDialogs.open(exportDialog);});
  const exportForm=exportDialog.querySelector('form');exportForm.period.addEventListener('change',()=>{const custom=exportForm.period.value==='custom';exportForm.querySelector('.subs-export-dates').hidden=!custom;exportForm.querySelectorAll('[type=date]').forEach(i=>{i.required=custom;i.setCustomValidity('');});if(custom)checkDates(exportForm);});
  function checkDates(f){const from=f.elements.from,until=f.elements.until;until.setCustomValidity(from.value&&until.value&&from.value>until.value?'Data de sfârșit trebuie să fie după început.':'');}
  [form,exportForm].forEach(f=>f.querySelectorAll('[type=date]').forEach(i=>i.addEventListener('input',()=>checkDates(f))));
  const dateParts=Object.fromEntries(new Intl.DateTimeFormat('en-CA',{timeZone:'Europe/Bucharest',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date()).map(p=>[p.type,p.value]));const today=dateParts.year+'-'+dateParts.month+'-'+dateParts.day;[form,exportForm].forEach(f=>{f.elements.from.defaultValue=today.slice(0,8)+'01';f.elements.until.defaultValue=today;});
  load();const initial=new URLSearchParams(location.search).get('subscriber');if(initial&&/^\d+$/.test(initial))openDetail(Number(initial));
})();
