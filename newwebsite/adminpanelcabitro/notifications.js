(function(){
  'use strict';
  var root=document.querySelector('[data-notifications]');if(!root)return;
  var panel=root.querySelector('dialog'),bell=root.querySelector('.cms-bell'),list=root.querySelector('[data-notice-list]'),feedback=root.querySelector('[data-notice-feedback]');
  var small=matchMedia('(max-width:820px)'),hover=matchMedia('(hover:hover)'),items=[],page=1,all=false,more=false,busy=false,last='',payload=null,hideTimer=0,swiping=false;
  var full=document.querySelector('[data-notice-page]'),fullItems=[],selected=new Set(),fullPage=1,fullState='',fullData=null,fullBusy=false;
  function icon(kind){var node=document.querySelector('.cms-nav-link[title="'+({audit:'Audituri',subscriber:'Abonați',security:'Securitate',draft:'Articole',performance:'Dashboard'}[kind]||'')+'"] .cms-icon');return node?.innerHTML||({phone:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m6 3 3 1 1 4-2 2c1 3 3 5 6 6l2-2 4 1 1 3c0 2-2 3-4 3C10 20 4 14 3 7c0-2 1-4 3-4Z"/></svg>',whatsapp:'<img src="../assets/img/partners/whatsapp-official.svg" alt="">'}[kind]||bell.querySelector('svg').outerHTML);}
  function message(text){feedback.hidden=!text;feedback.textContent=text;}
  async function api(body){var response=await fetch('notifications-api.php'+(body?'':'?page='+page),{credentials:'same-origin',cache:'no-store',method:body?'POST':'GET',headers:body?{'Content-Type':'application/json','X-CSRF-Token':root.dataset.csrf}:{},body:body?JSON.stringify(body):undefined});var data=await response.json();if(!response.ok)throw new Error(data.error||'Notificările nu sunt disponibile.');return data;}
  function text(tag,value,className){var el=document.createElement(tag);el.textContent=value;if(className)el.className=className;return el;}
  function safeLink(raw){var url=new URL(raw,location.href);return url.origin===location.origin&&url.pathname.endsWith('/adminpanelcabitro/index.php')?url.href:'index.php';}
  async function action(kind,id){try{await api({action:kind,id:id});items=kind==='delete'?items.filter(n=>n.id!==id):items.map(n=>n.id===id?Object.assign({},n,{read_at:Math.floor(Date.now()/1000)}):n);render();await refresh(true);if(full)await loadFull();}catch(error){message(error.message);render();}}
  function render(){renderRows(list,items.slice(0,3),false);}
  function renderRows(target,visible,isFull){
    target.replaceChildren();
    if(!visible.length){var empty=text('div','','cms-notice-empty');empty.innerHTML=bell.querySelector('svg').outerHTML;empty.append(text('strong','Ești la zi.'),text('span','Activitatea nouă va apărea aici.'));target.append(empty);}
    visible.forEach(function(n){
      var row=document.createElement('article');row.className='cms-notice-item'+(n.read_at?' is-read':'');row.dataset.noticeId=n.id;
      var readBg=text('span','Citită','cms-swipe-read'),deleteBg=text('span','Șterge','cms-swipe-delete');readBg.ariaHidden=deleteBg.ariaHidden='true';row.append(readBg,deleteBg);
      var surface=document.createElement('div');surface.className='cms-notice-surface';
      var link=document.createElement('a');link.className='cms-notice-link';link.href=safeLink(n.url);
      var glyph=text('span','','cms-notice-icon is-'+n.kind);glyph.innerHTML=icon(n.kind);glyph.ariaHidden='true';
      var copy=document.createElement('span');copy.append(text('strong',n.title),text('span',n.body));
      var date=new Date(n.created_at*1000),time=text('time',new Intl.DateTimeFormat('ro-RO',{day:'numeric',month:'short',hour:'2-digit',minute:'2-digit'}).format(date));time.dateTime=date.toISOString();copy.append(time);link.append(glyph,copy);
      link.addEventListener('click',async function(e){if(swiping){e.preventDefault();return;}e.preventDefault();try{await api({action:'read',id:n.id});location.href=link.href;}catch(error){message(error.message);}});
      if(isFull){var select=document.createElement('input');select.type='checkbox';select.className='notice-row-select';select.ariaLabel='Selectează: '+n.title;select.checked=selected.has(n.id);select.addEventListener('change',()=>{select.checked?selected.add(n.id):selected.delete(n.id);syncSelection();});var selection=document.createElement('label');selection.className='notice-select-control';selection.append(select);surface.append(selection);}
      if(n.note)copy.append(text('span',n.note,'notice-personal-note'));
      surface.append(link);var controls=document.createElement('div');controls.className='cms-notice-actions';
      if(!n.read_at){var read=text('button','✓');read.type='button';read.title=read.ariaLabel='Marchează citită';read.addEventListener('click',()=>action('read',n.id));controls.append(read);}
      if(isFull){var edit=text('button','');edit.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m15 4 5 5M4 20l5-1L21 7l-4-4L5 15l-1 5Z"/></svg>';edit.type='button';edit.ariaLabel=edit.title='Editează notița';edit.addEventListener('click',()=>editNote(n));controls.append(edit);}
      var remove=text('button','×');remove.type='button';remove.title=remove.ariaLabel='Șterge notificarea';remove.addEventListener('click',()=>action('delete',n.id));controls.append(remove);surface.append(controls);row.append(surface);target.append(row);
      var start=null,dx=0,axis='';surface.addEventListener('pointerdown',function(e){if(e.pointerType==='mouse'||e.target.closest('button,input,label'))return;start={x:e.clientX,y:e.clientY};dx=0;axis='';});
      surface.addEventListener('pointermove',function(e){if(!start)return;dx=e.clientX-start.x;var dy=e.clientY-start.y;if(!axis&&Math.max(Math.abs(dx),Math.abs(dy))>8)axis=Math.abs(dx)>Math.abs(dy)?'x':'y';if(axis==='x'){swiping=true;surface.setPointerCapture(e.pointerId);e.preventDefault();surface.style.transform='translateX('+Math.max(-110,Math.min(110,dx))+'px)';row.classList.toggle('swiping-read',dx>0);row.classList.toggle('swiping-delete',dx<0);}}, {passive:false});
      function release(e){if(!start)return;var perform=axis==='x'&&Math.abs(dx)>64;start=null;surface.style.transform='';row.classList.remove('swiping-read','swiping-delete');if(perform&&e.type!=='pointercancel')action(dx<0?'delete':'read',n.id);setTimeout(()=>swiping=false,100);}
      surface.addEventListener('pointerup',release);surface.addEventListener('pointercancel',release);
    });

  }
  async function refresh(force){if(busy||swiping||(!force&&document.hidden))return;busy=true;try{
    var data=await api();payload=data;var key=JSON.stringify(data.items);if(force||key!==last){if(page===1)items=data.items;else items=[...new Map(items.concat(data.items).map(n=>[n.id,n])).values()];last=key;more=data.hasMore;render();}
    var badge=root.querySelector('[data-notice-badge]');badge.hidden=!data.unread;badge.textContent=data.unread>99?'99+':data.unread;bell.ariaLabel='Notificări'+(data.unread?', '+data.unread+' necitite':'');root.querySelector('[data-notice-total]').textContent=data.total||'';var nav=document.querySelector('.cms-nav-link[title="Notificări"]');if(nav){var count=nav.querySelector('.cms-count');if(!count){count=text('span','','cms-count');nav.append(count);}count.textContent=data.unread||'';count.hidden=!data.unread;}
    root.querySelector('[data-notice-read-all]').disabled=!data.unread;
  }catch(error){if(panel.open)message(error.message);}finally{busy=false;}}
  function open(focus){clearTimeout(hideTimer);if(!panel.open){window.CmsDialogs.open(panel,{modal:small.matches,focus:focus!==false});bell.setAttribute('aria-expanded','true');}refresh(true);}
  function close(){clearTimeout(hideTimer);window.CmsDialogs.close(panel);}
  bell.addEventListener('click',()=>panel.open?close():open(true));
  bell.addEventListener('pointerenter',()=>{if(hover.matches&&!small.matches)open(false);});
  root.addEventListener('pointerenter',()=>clearTimeout(hideTimer));
  document.addEventListener('pointermove',function(e){
    if(!panel.open||small.matches||e.pointerType!=='mouse')return;
    var r=panel.getBoundingClientRect(),b=bell.getBoundingClientRect();
    var inside=e.clientX>=r.left-3&&e.clientX<=r.right+3&&e.clientY>=r.top&&e.clientY<=r.bottom+3;
    var bridge=e.clientY>=b.top-8&&e.clientY<=r.top+3&&e.clientX>=Math.min(r.left,b.left)-8&&e.clientX<=Math.max(r.right,b.right)+8;
    if(inside||bridge)clearTimeout(hideTimer);else{clearTimeout(hideTimer);hideTimer=setTimeout(close,160);}
  });
  document.addEventListener('pointerdown',e=>{if(panel.open&&!small.matches&&!root.contains(e.target))close();});
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&panel.open){e.preventDefault();close();}});
  panel.addEventListener('close',()=>{bell.setAttribute('aria-expanded','false');});small.addEventListener('change',()=>{if(panel.open)close();});
  root.querySelector('[data-notice-all]').addEventListener('click',()=>{location.href='index.php?section=notifications';});
  root.querySelector('[data-notice-read-all]').addEventListener('click',async()=>{try{await api({action:'read_all'});items=items.map(n=>Object.assign({},n,{read_at:n.read_at||Date.now()/1000}));render();await refresh(true);if(full)await loadFull();}catch(e){message(e.message);}});
  function syncSelection(){
    if(!full)return;var available=new Set(fullItems.map(n=>n.id));selected=new Set([...selected].filter(id=>available.has(id)));
    var select=full.querySelector('[data-select-notices]');select.checked=fullItems.length>0&&selected.size===fullItems.length;select.indeterminate=selected.size>0&&!select.checked;
    full.querySelector('[data-selected-label]').textContent=selected.size?selected.size+' selectate':'Selectează pagina';full.querySelector('[data-bulk-read]').disabled=full.querySelector('[data-bulk-delete]').disabled=!selected.size;
  }
  async function loadFull(){
    if(!full||fullBusy)return;fullBusy=true;var form=full.querySelector('form'),status=full.querySelector('[data-notice-page-feedback]');
    try{var query=new URLSearchParams(new FormData(form));query.set('state',fullState);query.set('page',fullPage);query.set('per_page',full.querySelector('[name=per_page]').value);
      var response=await fetch('notifications-api.php?'+query,{credentials:'same-origin',cache:'no-store'});var data=await response.json();if(!response.ok)throw new Error(data.error||'Nu am putut încărca notificările.');
      fullData=data;fullPage=data.page;fullItems=data.items;renderRows(full.querySelector('[data-notice-page-list]'),fullItems,true);syncSelection();
      full.querySelector('[data-total]').textContent=data.total;full.querySelector('[data-unread]').textContent=data.unread;full.querySelector('[data-read]').textContent=data.total-data.unread;
      full.querySelector('[data-page-range]').textContent=(data.filtered?((data.page-1)*data.perPage+1)+'–'+Math.min(data.page*data.perPage,data.filtered):'0')+' din '+data.filtered;
      full.querySelector('[data-page-number]').textContent=data.page+' / '+Math.max(1,Math.ceil(data.filtered/data.perPage));full.querySelector('[data-page-prev]').disabled=data.page<=1;full.querySelector('[data-page-next]').disabled=!data.hasMore;status.hidden=true;
    }catch(error){status.hidden=false;status.textContent=error.message;}finally{fullBusy=false;}
  }
  function editNote(n){var dialog=document.getElementById('notice-note');dialog.querySelector('[name=id]').value=n.id;dialog.querySelector('textarea').value=n.note||'';dialog.querySelector('[data-note-error]').hidden=true;window.CmsDialogs.open(dialog);}
  if(full){
    full.querySelector('form').addEventListener('submit',e=>{e.preventDefault();fullPage=1;selected.clear();loadFull();});full.querySelector('[name=kind]').addEventListener('change',()=>{fullPage=1;selected.clear();loadFull();});
    full.querySelectorAll('[data-notice-state]').forEach(button=>button.addEventListener('click',()=>{fullState=button.dataset.noticeState;fullPage=1;selected.clear();full.querySelectorAll('[data-notice-state]').forEach(b=>b.ariaPressed=String(b===button));loadFull();}));
    full.querySelector('[name=per_page]').addEventListener('change',()=>{fullPage=1;selected.clear();loadFull();});full.querySelector('[data-page-prev]').addEventListener('click',()=>{fullPage--;selected.clear();loadFull();});full.querySelector('[data-page-next]').addEventListener('click',()=>{fullPage++;selected.clear();loadFull();});
    full.querySelector('[data-select-notices]').addEventListener('change',function(){selected=this.checked?new Set(fullItems.map(n=>n.id)):new Set();renderRows(full.querySelector('[data-notice-page-list]'),fullItems,true);syncSelection();});
    async function bulk(kind){if(!selected.size)return;if(kind==='bulk_delete'&&!await window.CmsDialogs.ask({title:'Ștergi notificările selectate?',message:selected.size+' notificări vor fi eliminate din cont.',accept:'Șterge notificările',danger:true}))return;
      try{await api({action:kind,ids:[...selected]});selected.clear();await loadFull();await refresh(true);}catch(e){var out=full.querySelector('[data-notice-page-feedback]');out.hidden=false;out.textContent=e.message;}}
    full.querySelector('[data-bulk-read]').addEventListener('click',()=>bulk('bulk_read'));full.querySelector('[data-bulk-delete]').addEventListener('click',()=>bulk('bulk_delete'));
    var noteDialog=document.getElementById('notice-note');noteDialog.querySelector('form').addEventListener('submit',async e=>{e.preventDefault();var button=e.target.querySelector('[type=submit]');button.disabled=true;try{await api({action:'note',id:Number(e.target.elements.id.value),note:e.target.elements.note.value});await window.CmsDialogs.close(noteDialog);await loadFull();await refresh(true);}catch(error){var out=noteDialog.querySelector('[data-note-error]');out.hidden=false;out.textContent=error.message;}finally{button.disabled=false;}});
    loadFull();setInterval(()=>{if(!document.hidden&&!swiping&&!selected.size&&!noteDialog.open)loadFull();},15000);
  }
  var enable=root.querySelector('[data-push-enable]'),disable=root.querySelector('[data-push-disable]'),help=root.querySelector('[data-push-help]'),registration=null;
  function explain(value){help.hidden=!value;help.textContent=value;}
  function syncPush(active){enable.hidden=active;disable.hidden=!active;}
  async function existing(){if(!('serviceWorker' in navigator)||!isSecureContext)return;registration=await navigator.serviceWorker.getRegistration(new URL('./',location.href));if(registration){var sub=await registration.pushManager?.getSubscription();if(sub&&window.Notification?.permission==='granted'){try{await api({action:'subscribe',subscription:sub.toJSON()});syncPush(true);}catch(error){syncPush(false);explain(error.message);}}else syncPush(false);}}
  enable.addEventListener('click',async function(){
    if(!isSecureContext){explain('Alertele necesită HTTPS. Previzualizarea locală de pe telefon trebuie accesată printr-o adresă HTTPS.');return;}
    if(!('PushManager' in window)||!('Notification' in window)){explain('Pe iPhone: din meniul de partajare, alege „Adaugă pe ecranul principal”, deschide aplicația de acolo și activează alertele (iOS 16.4 sau mai nou).');return;}
    if(Notification.permission==='denied'){explain('Notificările sunt blocate. Permite-le din setările browserului pentru acest site.');return;}
    if(!payload?.publicKey){explain('Configurarea push nu este încă disponibilă. Reîncarcă pagina și încearcă din nou.');return;}
    enable.disabled=true;try{
      var permission=await Notification.requestPermission();if(permission!=='granted'){explain('Poți activa alertele mai târziu din acest meniu.');return;}
      registration=await navigator.serviceWorker.register('notifications-sw.js',{scope:'./',updateViaCache:'none'});await navigator.serviceWorker.ready;
      var raw=atob(payload.publicKey.replace(/-/g,'+').replace(/_/g,'/')),key=Uint8Array.from(raw,c=>c.charCodeAt(0));
      var sub=await registration.pushManager.getSubscription()||await registration.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:key});
      await api({action:'subscribe',subscription:sub.toJSON()});syncPush(true);explain('Alertele sunt activate pentru contul tău pe acest dispozitiv.');
    }catch(error){explain('Nu am putut activa alertele. '+error.message);}finally{enable.disabled=false;}
  });
  disable.addEventListener('click',async()=>{try{var sub=await registration?.pushManager.getSubscription();if(sub){await api({action:'unsubscribe',endpoint:sub.endpoint});await sub.unsubscribe();}syncPush(false);explain('Alertele sunt oprite pe acest dispozitiv.');}catch(e){explain(e.message);}});
  // Restore server delivery after a remembered login, without prompting for permission.
  existing().catch(()=>{});refresh(true);setInterval(()=>refresh(false),15000);document.addEventListener('visibilitychange',()=>{if(!document.hidden){page=1;refresh(true);}});
  var article=document.querySelector('form:has([name=action][value=save_article])');
  if(article){var key=article.querySelector('[name=notification_draft_key]');if(!key){key=document.createElement('input');key.type='hidden';key.name='notification_draft_key';key.value=new URLSearchParams(location.search).get('draft')||crypto.randomUUID();article.append(key);}var timer=0,dirty=false,revision=0;
    async function draft(){if(!dirty)return;var sentRevision=revision,fields={};new FormData(article).forEach((value,name)=>{if(typeof value==='string')fields[name]=value;});try{await api({action:'draft',key:key.value,fields:fields});if(sentRevision===revision)dirty=false;}catch(_){} }
    article.addEventListener('input',()=>{dirty=true;revision++;clearTimeout(timer);timer=setTimeout(draft,2000);});article.addEventListener('submit',()=>{clearTimeout(timer);dirty=false;});document.addEventListener('visibilitychange',()=>{if(document.hidden)draft();});
  }
})();
