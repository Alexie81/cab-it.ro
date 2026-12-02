import {Editor,Node,Extension,mergeAttributes} from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Image from '@tiptap/extension-image';
import {TableKit} from '@tiptap/extension-table';
import {TextStyle,Color,BackgroundColor} from '@tiptap/extension-text-style';
import TextAlign from '@tiptap/extension-text-align';
import Placeholder from '@tiptap/extension-placeholder';

const dialog=document.querySelector('#portfolio-writer');
if(dialog) initialize();
function initialize(){
  const $=s=>dialog.querySelector(s),field=n=>dialog.querySelector(`[name="${n}"]`),api='portfolio-api.php';
  const categoriesDialog=document.querySelector('#writer-categories'),previewDialog=document.querySelector('#writer-preview');
  let slugTimer,slugController,slugSequence=0,lastSlugKey='';
  let editor,item=null,dirty=false,contentDirty=false,loading=false,saving=false,uploading=false,categories=[],saveTimer,uploadKind='body',savedSelection=0,categoryValue='Fără categorie';
  let sections={objective:'',work_done:'',results:'',testimonial:''},activeStory='objective',gallery=[];
  const safe=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const icons={pencil:'<path d="m15 4 5 5M4 20l5-1L21 7a2 2 0 0 0-5-5L4 14z"/>',trash:'<path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7m4-7v7"/>',bold:'<path d="M6 4h7a4 4 0 0 1 0 8H6zm0 8h8a4 4 0 0 1 0 8H6z"/>',italic:'<path d="M10 4h9M5 20h9M15 4 9 20"/>',underline:'<path d="M6 3v7a6 6 0 0 0 12 0V3M4 21h16"/>',strike:'<path d="M17 5c-1-3-10-3-10 2 0 3 10 5 10 9 0 5-10 5-11 1M3 12h18"/>',list:'<path d="M9 5h12M9 12h12M9 19h12M3 5h1M3 12h1M3 19h1"/>',ordered:'<path d="M10 5h11M10 12h11M10 19h11M3 3h2v5H3m0 4c3-2 4 1 0 4h3m-3 3h2v3H3"/>',quote:'<path d="M4 7h6v7H5c0 3 2 4 3 4M14 7h6v7h-5c0 3 2 4 3 4"/>',code:'<path d="m8 6-6 6 6 6m8-12 6 6-6 6m-3-14-2 16"/>',link:'<path d="m9 15 6-6M8 16l-2 2a4 4 0 0 1-6-6l5-5a4 4 0 0 1 6 0m2 1 2-2a4 4 0 0 1 6 6l-5 5a4 4 0 0 1-6 0" transform="translate(1 0) scale(.92)"/>',image:'<rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8" cy="8" r="1.5"/><path d="m3 17 6-6 4 4 3-3 5 5"/>',table:'<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/>',line:'<path d="M4 12h16"/>',undo:'<path d="m8 4-5 5 5 5M3 9h11a6 6 0 0 1 0 12"/>',redo:'<path d="m16 4 5 5-5 5m5-5H10a6 6 0 0 0 0 12"/>',left:'<path d="M4 5h16M4 10h10M4 15h16M4 20h10"/>',center:'<path d="M4 5h16M7 10h10M4 15h16M7 20h10"/>',right:'<path d="M4 5h16M10 10h10M4 15h16M10 20h10"/>',note:'<rect x="3" y="3" width="18" height="18" rx="4"/><path d="M12 7v1m0 4v5"/>',clear:'<path d="m5 17 10-13 6 5-10 13H7l-4-4M7 14l7 6M13 21h8"/>'};
  const icon=n=>`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${icons[n]||icons.note}</svg>`;
  const button=(cmd,label,i)=>`<button type="button" data-command="${cmd}" title="${label}" aria-label="${label}">${icon(i)}</button>`;
  $('.writer-toolbar').innerHTML=`<select data-format aria-label="Stil de text"><option value="p">Paragraf</option><option value="h2">Titlu H2</option><option value="h3">Titlu H3</option><option value="h4">Titlu H4</option></select><span class="writer-tools-group">${button('bold','Aldin · Ctrl+B','bold')}${button('italic','Cursiv · Ctrl+I','italic')}${button('underline','Subliniat · Ctrl+U','underline')}${button('strike','Text tăiat','strike')}</span><span class="writer-tools-group">${button('bulletList','Listă cu marcatori','list')}${button('orderedList','Listă numerotată','ordered')}${button('blockquote','Citat','quote')}${button('codeBlock','Bloc de cod','code')}</span><span class="writer-tools-group">${button('link','Adaugă sau modifică un link','link')}${button('image','Inserează imagine','image')}${button('table','Inserează tabel','table')}${button('horizontalRule','Separator','line')}</span><span class="writer-tools-group">${button('undo','Anulează · Ctrl+Z','undo')}${button('redo','Refă · Ctrl+Shift+Z','redo')}</span><details class="writer-more"><summary>Mai multe <span>⌄</span></summary><div>${button('left','Aliniază la stânga','left')}${button('center','Centrează','center')}${button('right','Aliniază la dreapta','right')}${button('note','Casetă informativă','note')}${button('clear','Elimină formatarea','clear')}<label>Culoare text<input type="color" value="#18343b" data-text-color></label><label>Evidențiere<input type="color" value="#fff0ad" data-background-color></label></div></details>`;

  const blocks=['div','section','nav','details','figure'].map(tag=>Node.create({name:'cabit_'+tag,group:'block',content:'block+',defining:true,addAttributes(){return {class:{default:null},id:{default:null},'aria-label':{default:null}};},parseHTML(){return [{tag}];},renderHTML({HTMLAttributes}){return [tag,HTMLAttributes,0];}}));
  const captions=['figcaption','summary'].map(tag=>Node.create({name:'cabit_'+tag,group:'block',content:'inline*',parseHTML(){return [{tag}];},renderHTML(){return [tag,0];}}));
  captions.push(Node.create({name:'cabit_time',group:'inline',inline:true,content:'inline*',addAttributes(){return {datetime:{default:null}};},parseHTML(){return [{tag:'time'}];},renderHTML({HTMLAttributes}){return ['time',HTMLAttributes,0];}}));
  const preserve=Extension.create({name:'cabit_attributes',addGlobalAttributes(){return [{types:['paragraph','heading','blockquote','bulletList','orderedList','listItem','table','tableCell','tableHeader'],attributes:{class:{default:null},id:{default:null}}}];}});
  const responsiveImage=Image.extend({addAttributes(){return {...this.parent?.(),width:{default:null},height:{default:null},size:{default:100,parseHTML:el=>parseInt(el.getAttribute('data-size')||el.style.width)||100,renderHTML:attrs=>({'data-size':attrs.size,style:`width:${attrs.size}%;height:auto`})}};}});
  editor=new Editor({element:$('#writer-canvas'),extensions:[StarterKit.configure({heading:{levels:[2,3,4]},link:{openOnClick:false,autolink:true,protocols:['https','http','mailto','tel']}}),responsiveImage.configure({allowBase64:false}),TableKit.configure({table:{resizable:true}}),TextStyle,Color,BackgroundColor,TextAlign.configure({types:['heading','paragraph']}),Placeholder.configure({placeholder:'Spune povestea. Scrie, lipește sau adaugă primul bloc…'}),...blocks,...captions,preserve],content:'',editorProps:{attributes:{'aria-label':'Conținutul proiectului',role:'textbox','aria-multiline':'true',spellcheck:'true'},handlePaste(view,event){const files=event.clipboardData?.files;if(files?.length){event.preventDefault();upload(files[0],'body');return true;}return false;},handleDrop(view,event){if(event.dataTransfer?.files?.length){event.preventDefault();const pos=view.posAtCoords({left:event.clientX,top:event.clientY});if(pos)editor.commands.setTextSelection(pos.pos);upload(event.dataTransfer.files[0],'body');return true;}return false;}},onUpdate(){if(!loading){sections[activeStory]=editor.getHTML();contentDirty=true;changed();}},onSelectionUpdate(){updateToolbar();}});

  function key(){return `cabit-portfolio-writer-${dialog.dataset.admin}-${item?.slug||'new'}`;}
  function error(message){$('.writer-error').textContent=message;$('.writer-error').hidden=!message;}
  function status(message){$('[data-writer-status]').textContent=message;}
  async function request(input,method='POST'){
    const response=await fetch(api+(method==='GET'?input:''),{method,credentials:'same-origin',cache:'no-store',headers:method==='GET'?{}:{'Content-Type':'application/json','X-CSRF-Token':dialog.dataset.csrf},...(method==='GET'?{}:{body:JSON.stringify(input)})});
    let data;try{data=await response.json();}catch{throw Error('Serverul nu a răspuns corect. Conținutul rămâne aici.');}
    if(!response.ok)throw Error(data.error||'Operațiunea nu a reușit.');return data;
  }
  function data(){
    const out={action:'save',id:item?.id||0,original_slug:item?.slug||'',revision:item?.revision||'',...sections,gallery,category_ids:[...dialog.querySelectorAll('[data-project-category]:checked')].map(e=>Number(e.value))};
    for(const n of ['title','excerpt','seo_title','meta_description','slug','cover_image','cover_alt','keywords','category','date_published','external_url','date_added'])out[n]=field(n).value;
    for(const n of ['auto_seo_title','auto_meta_description','indexable','ai_visible'])out[n]=field(n).checked;
    out.state=$('[name="state"]:checked').value;return out;
  }
  function updateSEO(){
    const doc=new DOMParser().parseFromString([sections.objective,sections.work_done,sections.results].join(' '),'text/html');const plain=doc.body.textContent.replace(/\s+/g,' ').trim();
    if(field('auto_seo_title').checked)field('seo_title').value=(field('title').value.trim()+' · Studiu de caz CAB-IT').slice(0,80);
    if(field('auto_meta_description').checked)field('meta_description').value=(plain||field('title').value.trim()).slice(0,160);
    field('seo_title').readOnly=field('auto_seo_title').checked;field('meta_description').readOnly=field('auto_meta_description').checked;
    $('[data-seo-title-count]').textContent=`${field('seo_title').value.length} caractere · recomandat aproximativ 50–60`;
    $('[data-seo-description-count]').textContent=`${field('meta_description').value.length} caractere · recomandat aproximativ 140–160`;
    $('[data-search-title]').textContent=field('seo_title').value||'Titlul proiectului';$('[data-search-description]').textContent=field('meta_description').value||'Descrierea va apărea aici.';
    const words=plain?plain.split(/\s+/).length:0;$('[data-word-count]').textContent=`${words.toLocaleString('ro')} cuvinte · ${Math.max(1,Math.ceil(words/200))} min de lectură`;
    if(!item&&!field('slug').dataset.manual)field('slug').value=field('title').value.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'').slice(0,150);
    $('[data-search-path]').textContent='https://cab-it.ro › portofoliu › '+(field('slug').value||'proiect');
    $('[data-search-query]').textContent=field('keywords').value.split(',')[0].trim()||field('title').value||'Subiectul proiectului';
    const previewCover=field('cover_image').value||categories.find(c=>c.name===field('category').value)?.default_image||'';const thumb=$('[data-search-image]');thumb.hidden=!previewCover;thumb.src=previewCover;
    checkSlug();
  }
  function checkSlug(){
    const slug=field('slug').value.trim(),key=slug+'|'+(item?.slug||'');
    if(key===lastSlugKey)return;lastSlugKey=key;clearTimeout(slugTimer);slugController?.abort();
    const sequence=++slugSequence,el=$('[data-slug-status]');
    el.dataset.state='checking';el.textContent=slug?'Verificăm disponibilitatea…':'Scrie titlul sau adresa proiectului.';
    if(!slug)return;
    slugTimer=setTimeout(async()=>{
      slugController=new AbortController();
      try{const response=await fetch(api+'?check_slug='+encodeURIComponent(slug)+'&original='+encodeURIComponent(item?.slug||''),{credentials:'same-origin',cache:'no-store',signal:slugController.signal});
        if(!response.ok)throw Error();const result=await response.json();if(sequence!==slugSequence)return;
        el.dataset.state=result.available?'available':'taken';el.textContent=result.available?'Este disponibilă.':'Această adresă a proiectului nu este disponibilă.';
        field('slug').setAttribute('aria-invalid',String(!result.available));
      }catch(e){if(e.name==='AbortError'||sequence!==slugSequence)return;el.dataset.state='checking';el.textContent='Verificarea nu este disponibilă momentan. Reîncercăm la salvare.';}
    },300);
  }
  function updateState(){const state=$('[name="state"]:checked').value;$('[data-schedule-field]').hidden=state!=='scheduled';$('[data-writer-save] span').textContent={draft:'Salvează ciorna',published:item?.state==='published'?'Salvează proiectul':'Publică proiectul',scheduled:'Programează proiectul'}[state];}
  function changed(){if(loading)return;dirty=true;status('Modificări nesalvate');updateSEO();updateState();clearTimeout(saveTimer);saveTimer=setTimeout(()=>{try{localStorage.setItem(key(),JSON.stringify({saved:Date.now(),data:data()}));status('Copie de recuperare pe acest dispozitiv');}catch{status('Modificări nesalvate');}},1000);}
  function tab(name){dialog.querySelectorAll('[data-writer-tab]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.writerTab===name)));dialog.querySelectorAll('[data-writer-panel]').forEach(p=>p.hidden=p.dataset.writerPanel!==name);$('.writer-scroll').scrollTop=0;}
  function refreshCover(){const own=field('cover_image').value;const url=own||categories.find(c=>c.name===field('category').value)?.default_image||'';const cover=$('[data-writer-cover]');cover.hidden=!url;cover.querySelector('img').src=url||'';$('[data-cover-add]').hidden=!!own;$('[data-cover-remove]').hidden=!own;}
  function fill(record){
    loading=true;lastSlugKey='';const meta=typeof record.seo_metadata==='string'?JSON.parse(record.seo_metadata||'{}'):{};const preferences=meta;
    for(const n of ['title','excerpt','seo_title','meta_description','slug','cover_image','external_url','date_added'])field(n).value=record[n]||'';
    field('cover_alt').value=record.cover_alt??meta.image_alt??'';field('keywords').value=record.keywords??[meta.primary_keyword,...(meta.secondary_keywords||[])].filter(Boolean).join(', ');
    categoryValue=record.category??'Fără categorie';populateCategories(record.category_ids||[]);
    field('auto_seo_title').checked=record.auto_seo_title??preferences.auto_seo_title??!record.seo_title;
    field('auto_meta_description').checked=record.auto_meta_description??preferences.auto_meta_description??!record.meta_description;
    if(preferences.auto_excerpt&&!record.action)field('excerpt').value='';
    field('indexable').checked=record.indexable??true;field('ai_visible').checked=record.ai_visible??true;
    const state=record.state||'draft';$(`[name="state"][value="${state}"]`).checked=true;
    const date=record.date_published?new Date(record.date_published):new Date(Date.now()+86400000);
    field('date_published').value=new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Bucharest',year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',hour12:false}).format(date).replace(' ','T');
    sections={objective:record.objective||'',work_done:record.work_done||'',results:record.results||'',testimonial:record.testimonial||''};activeStory='objective';gallery=record.gallery||[];switchStory('objective');renderGallery();if(!field('date_added').value)field('date_added').value=new Intl.DateTimeFormat('sv-SE',{timeZone:'Europe/Bucharest'}).format(new Date());field('slug').readOnly=!!item;delete field('slug').dataset.manual;
    refreshCover();updateSEO();updateState();dirty=false;contentDirty=false;loading=false;updateToolbar();
  }
  async function open(query=''){
    if(loading||saving)return;error('');loading=true;
    try{
      const response=await request(query?'?'+query:'','GET');categories=response.categories||[];item=response.item||null;
      fill(response.item||response.recovery||{});$('#writer-heading').textContent=item?'Proiectul tău.':'Un proiect nou.';
      status(item?'Versiunea salvată este încărcată':'Pregătit pentru ideile tale');tab('write');window.CmsDialogs.open(dialog,{focus:false});
      let saved;try{saved=JSON.parse(localStorage.getItem(key())||'null');}catch{}
      if(saved&&Date.now()-saved.saved<7*86400000&&(!item||saved.data.revision===item.revision)){
        const recover=await window.CmsDialogs.ask({title:'Continuăm de unde ai rămas?',message:'Există o copie cu modificări nesalvate pe acest dispozitiv.',accept:'Recuperează',cancel:'Deschide versiunea salvată'});
        if(recover){fill(saved.data);dirty=true;contentDirty=true;status('Modificările au fost recuperate');}else localStorage.removeItem(key());
      }
    }catch(e){window.CmsDialogs.ask({title:'Editorul nu s-a putut deschide',message:e.message,notice:true,accept:'Închide'});}finally{loading=false;}
  }
  dialog.beforeClose=async()=>{
    if(saving||uploading)return false;if(!dirty)return true;
    return !!await window.CmsDialogs.ask({title:'Ai modificări nesalvate',message:'Poți continua editarea sau închide fără să le publici. Copia de recuperare rămâne pe acest dispozitiv.',kind:'unsaved',accept:'Închide editorul',cancel:'Continuă editarea'});
  };
  async function save(){
    if(saving||uploading)return;updateSEO();error('');
    if(field('title').value.trim().length<3){error('Scrie un titlu de minimum 3 caractere.');tab('write');field('title').focus();return;}
    saving=true;const payload=data();if(payload.state!=='draft'){
      const ok=await window.CmsDialogs.ask({title:payload.state==='scheduled'?'Programezi proiectul?':item?.state==='published'?'Salvezi modificările publice?':'Publici proiectul acum?',message:payload.state==='scheduled'?`Proiectul va apărea la ${field('date_published').value.replace('T',' · ')}, ora României.`:'Pagina și indexurile site-ului se actualizează împreună.',accept:payload.state==='scheduled'?'Programează':'Confirmă'});if(!ok){saving=false;return;}
    }
    saving=true;$('[data-writer-save]').disabled=true;status('Se salvează…');clearTimeout(saveTimer);
    try{const oldKey=key();const response=await request(payload);item=response.item;dirty=false;contentDirty=false;localStorage.removeItem(oldKey);localStorage.removeItem(key());fill(item);$('#writer-heading').textContent='Proiect salvat.';if(response.warning)error(response.warning);status({draft:'Ciornă salvată · doar în administrare',scheduled:'Programare salvată',published:'Publicat · portofoliu, căutare și SEO sincronizate'}[item.state]);document.dispatchEvent(new CustomEvent('cabit-portfolio-saved'));}
    catch(e){error(e.message);status('Modificările nu au fost salvate');}finally{saving=false;$('[data-writer-save]').disabled=false;}
  }
  function updateToolbar(){if(!editor)return;dialog.querySelectorAll('[data-command]').forEach(b=>b.setAttribute('aria-pressed',String(editor.isActive(b.dataset.command))));$('[data-writer-image-tools]').hidden=!editor.isActive('image');$('[data-writer-table-tools]').hidden=!editor.isActive('table');if(editor.isActive('image')){$('[data-image-width]').value=editor.getAttributes('image').size||100;$('[data-image-size]').textContent=$('[data-image-width]').value+'%';}}
  async function command(name){
    const chain=()=>editor.chain().focus();
    const toggles={bold:'toggleBold',italic:'toggleItalic',underline:'toggleUnderline',strike:'toggleStrike',bulletList:'toggleBulletList',orderedList:'toggleOrderedList',blockquote:'toggleBlockquote',codeBlock:'toggleCodeBlock',horizontalRule:'setHorizontalRule',undo:'undo',redo:'redo'};
    if(toggles[name]){chain()[toggles[name]]().run();updateToolbar();return;}
    if(['left','center','right'].includes(name)){chain().setTextAlign(name).run();return;}
    if(name==='clear'){chain().unsetAllMarks().clearNodes().run();return;}
    if(name==='note'){chain().insertContent('<div class="cabit-rich-note"><p><strong>De reținut</strong></p><p>Scrie ideea esențială.</p></div><p></p>').run();return;}
    if(name==='image'){uploadKind='body';savedSelection=editor.state.selection.from;$('[data-writer-upload]').click();return;}
    if(name==='table'){chain().insertTable({rows:3,cols:3,withHeaderRow:true}).run();return;}
    if(name==='link'){
      const selection=editor.state.selection;
      const value=await window.CmsDialogs.ask({title:'Link în proiect',message:'Adresă HTTPS, cale internă, email sau telefon.',input:true,value:editor.getAttributes('link').href||'https://',accept:'Aplică'});
      if(value===null)return;if(!/^(https?:\/\/|\/(?!\/)|#|mailto:|tel:)/i.test(value)){error('Adresa linkului nu este validă.');return;}
      chain().setTextSelection({from:selection.from,to:selection.to}).extendMarkRange('link').setLink({href:value,target:'_blank',rel:'noopener noreferrer'}).run();
    }
  }
  async function upload(file,kind){
    if(uploading||!file)return;error('');uploading=true;$('[data-writer-save]').disabled=true;status('Se încarcă imaginea…');
    try{
      const form=new FormData();form.append('image',file);const response=await fetch(api,{method:'POST',credentials:'same-origin',headers:{'X-CSRF-Token':dialog.dataset.csrf},body:form});const result=await response.json();if(!response.ok||!result.url)throw Error(result.error||'Imaginea nu a putut fi încărcată.');
      if(kind==='cover'){field('cover_image').value=result.url;refreshCover();changed();}
      else {editor.chain().focus().setImage({src:result.url,alt:file.name.replace(/\.[^.]+$/,'').replace(/[-_]/g,' '),size:100}).run();updateToolbar();}
    }catch(e){error(e.message);}finally{uploading=false;$('[data-writer-save]').disabled=false;$('[data-writer-upload]').value='';status(dirty?'Modificări nesalvate':'Imagine pregătită');}
  }
  function populateCategories(selected){selected??=[...dialog.querySelectorAll('[data-project-category]:checked')].map(e=>Number(e.value));const tags=$('[data-project-categories]');tags.innerHTML=categories.map(c=>`<label><input type="checkbox" data-project-category value="${c.id}" ${selected.includes(c.id)?'checked':''}><span>${safe(c.name)}</span></label>`).join('');const select=field('category');const names=[...new Set(['Fără categorie',categoryValue,...categories.map(c=>c.name)])];select.replaceChildren(...names.map(name=>new Option(name,name,false,name===categoryValue)));}
  function renderCategories(){const query=categoriesDialog.querySelector('[type=search]').value.toLocaleLowerCase('ro');const list=categoriesDialog.querySelector('[data-category-list]');list.replaceChildren();for(const category of categories.filter(c=>c.name.toLocaleLowerCase('ro').includes(query))){const row=document.createElement('div');row.className='writer-category-row';row.innerHTML=`<span>${category.default_image?`<img src="${safe(category.default_image)}" alt="">`:icon('note')}<strong>${safe(category.name)}</strong></span><div><button type="button" data-category-edit="${category.id}" title="Editează" aria-label="Editează ${safe(category.name)}">${icon('pencil')}</button><button type="button" data-category-delete="${category.id}" title="Șterge categoria" aria-label="Șterge ${safe(category.name)}">${icon('trash')}</button></div>`;list.append(row);}if(!list.children.length)list.textContent='Nicio categorie. Adaugă prima categorie mai sus.';}
  async function openCategories(){try{const result=await request('','GET');categories=result.categories;renderCategories();window.CmsDialogs.open(categoriesDialog);}catch(e){error(e.message);}}
  function categoryImage(){const f=categoriesDialog.querySelector('form'),img=f.querySelector('[data-category-image-preview]');img.hidden=!f.elements.default_image.value;img.src=f.elements.default_image.value||'';}
  categoriesDialog.querySelector('[name=default_image]').addEventListener('input',categoryImage);
  categoriesDialog.querySelector('[data-category-upload]').addEventListener('click',()=>categoriesDialog.querySelector('[data-category-file]').click());
  categoriesDialog.querySelector('[data-category-file]').addEventListener('change',async e=>{
    const file=e.target.files[0];if(!file)return;const f=categoriesDialog.querySelector('form'),b=f.querySelector('[type=submit]'),err=categoriesDialog.querySelector('[data-category-error]');b.disabled=true;err.hidden=true;
    try{const body=new FormData();body.append('image',file);const response=await fetch(api,{method:'POST',credentials:'same-origin',headers:{'X-CSRF-Token':dialog.dataset.csrf},body});const result=await response.json();if(!response.ok)throw Error(result.error||'Încărcarea nu a reușit.');f.elements.default_image.value=result.url;categoryImage();}
    catch(e){err.hidden=false;err.textContent=e.message;}finally{b.disabled=false;e.target.value='';}
  });
  categoriesDialog.querySelector('[type=search]').addEventListener('input',renderCategories);
  categoriesDialog.querySelector('form').addEventListener('submit',async e=>{e.preventDefault();const f=e.target;const submit=f.querySelector('button');submit.disabled=true;const message=categoriesDialog.querySelector('[data-category-error]');message.hidden=true;try{const result=await request({action:'category_save',id:f.elements.id.value,name:f.elements.name.value,default_image:f.elements.default_image.value,revision:categories.find(c=>c.id===Number(f.elements.id.value))?.revision||''});const previous=categories.find(c=>c.id===Number(f.elements.id.value));if(previous?.name===categoryValue)categoryValue=f.elements.name.value.trim();categories=result.categories;f.reset();categoryImage();renderCategories();populateCategories();refreshCover();updateSEO();}catch(e){message.textContent=e.message;message.hidden=false;}finally{submit.disabled=false;}});
  categoriesDialog.addEventListener('click',async e=>{const edit=e.target.closest('[data-category-edit]'),remove=e.target.closest('[data-category-delete]');if(edit){const c=categories.find(c=>c.id===Number(edit.dataset.categoryEdit));const f=categoriesDialog.querySelector('form');f.elements.id.value=c.id;f.elements.name.value=c.name;f.elements.default_image.value=c.default_image||'';categoryImage();f.elements.name.focus();}if(remove){const ok=await window.CmsDialogs.ask({title:'Ștergi această categorie?',message:'Proiectele sunt păstrate. Categoria este eliminată din proiectele asociate și din filtre.',danger:true,accept:'Șterge categoria'});if(!ok)return;try{const result=await request({action:'category_delete',id:remove.dataset.categoryDelete,revision:categories.find(c=>c.id===Number(remove.dataset.categoryDelete))?.revision||''});const removed=categories.find(c=>c.id===Number(remove.dataset.categoryDelete));if(removed?.name===categoryValue)categoryValue='Fără categorie';categories=result.categories;renderCategories();populateCategories();refreshCover();updateSEO();}catch(e){const p=categoriesDialog.querySelector('[data-category-error]');p.textContent=e.message;p.hidden=false;}}});
  document.addEventListener('click',async e=>{
    const add=e.target.closest('[data-writer-new]'),edit=e.target.closest('[data-writer-edit]'),remove=e.target.closest('[data-writer-delete]'),cats=e.target.closest('[data-writer-categories]');
    if(add||edit){e.preventDefault();open(edit?'slug='+encodeURIComponent(edit.dataset.writerEdit):'');}
    if(cats){e.preventDefault();openCategories();}
    if(remove){e.preventDefault();const ok=await window.CmsDialogs.ask({title:'Ștergi proiectul?',message:'Proiectul dispare din portofoliu, căutare, sitemap și catalogul AI. Imaginile sursă sunt păstrate.',danger:true,accept:'Șterge proiectul'});if(!ok)return;remove.disabled=true;try{const result=await request('?slug='+encodeURIComponent(remove.dataset.writerDelete),'GET');await request({action:'delete',id:result.item.id,revision:result.item.revision});document.dispatchEvent(new CustomEvent('cabit-portfolio-saved'));}catch(e){window.CmsDialogs.ask({title:'Ștergerea nu a reușit',message:e.message,notice:true,accept:'Închide'});}finally{remove.disabled=false;}}
  });
  dialog.addEventListener('click',e=>{const t=e.target.closest('[data-writer-tab]');if(t)tab(t.dataset.writerTab);const cmd=e.target.closest('[data-command]');if(cmd)command(cmd.dataset.command);const table=e.target.closest('[data-table-command]');if(table)editor.chain().focus()[table.dataset.tableCommand]().run();if(e.target.closest('[data-cover-add]')){uploadKind='cover';$('[data-writer-upload]').click();}});
  $('.writer-toolbar').addEventListener('pointerdown',e=>{if(e.target.closest('button'))e.preventDefault();});
  $('[data-format]').addEventListener('change',e=>{const value=e.target.value;const chain=editor.chain().focus();if(value==='p')chain.setParagraph().run();else chain.toggleHeading({level:Number(value.slice(1))}).run();});
  $('[data-text-color]').addEventListener('input',e=>editor.chain().focus().setColor(e.target.value).run());
  $('[data-background-color]').addEventListener('input',e=>editor.chain().focus().setBackgroundColor(e.target.value).run());
  $('[data-image-width]').addEventListener('input',e=>{editor.commands.updateAttributes('image',{size:Number(e.target.value),width:null,height:null});$('[data-image-size]').textContent=e.target.value+'%';});
  $('[data-image-alt]').addEventListener('click',async()=>{const pos=editor.state.selection.from;const value=await window.CmsDialogs.ask({title:'Descrie imaginea',message:'Text alternativ pentru accesibilitate și SEO.',input:true,value:editor.getAttributes('image').alt||'',accept:'Salvează'});if(value!==null)editor.chain().focus().setNodeSelection(pos).updateAttributes('image',{alt:value}).run();});
  $('[data-image-remove]').addEventListener('click',()=>editor.chain().focus().deleteSelection().run());
  $('[data-cover-remove]').addEventListener('click',()=>{field('cover_image').value='';refreshCover();changed();});
  $('[data-writer-upload]').addEventListener('change',e=>{if(uploadKind==='body')editor.commands.setTextSelection(savedSelection);upload(e.target.files[0],uploadKind);});
  field('slug').addEventListener('input',()=>field('slug').dataset.manual='1');
  dialog.addEventListener('input',e=>{if(e.target.closest('.tiptap')||e.target.matches('[type=file]'))return;if(e.target.matches('[data-project-category]'))changed();if(e.target.matches('[name]')){if(e.target.name==='category'){categoryValue=e.target.value;refreshCover();}if(e.target.name==='cover_image')refreshCover();changed();}});
  dialog.addEventListener('change',e=>{if(e.target.matches('[data-project-category]'))changed();if(e.target.matches('[name]')){if(e.target.name==='category'){categoryValue=e.target.value;refreshCover();}changed();}});
  $('[data-writer-save]').addEventListener('click',save);
  $('[data-writer-focus]').addEventListener('click',()=>{dialog.classList.toggle('is-expanded');$('[data-writer-focus]').setAttribute('aria-pressed',String(dialog.classList.contains('is-expanded')));});
  $('[data-writer-preview]').addEventListener('click',async()=>{error('');try{updateSEO();const result=await request({...data(),action:'preview'});previewDialog.querySelector('iframe').srcdoc=result.html;window.CmsDialogs.open(previewDialog);}catch(e){error(e.message);}});
  window.addEventListener('beforeunload',e=>{if(dirty&&dialog.open){e.preventDefault();e.returnValue='';}});
  dialog.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='s'){e.preventDefault();save();}});
  function switchStory(name){activeStory=name;loading=true;editor.commands.setContent(sections[name]||'',{emitUpdate:false});loading=false;dialog.querySelectorAll('[data-story]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.story===name)));$('[data-story-hint]').textContent={objective:'De unde a pornit clientul și ce dorea să obțină?',work_done:'Explică soluția, serviciile și etapele implementate.',results:'Descrie rezultatele observate și cum le-ați măsurat.',testimonial:'Opțional: cuvintele clientului, publicate cu acordul lui.'}[name];updateToolbar();}
  dialog.querySelectorAll('[data-story]').forEach(b=>b.addEventListener('click',()=>switchStory(b.dataset.story)));
  function renderGallery(){const list=$('[data-gallery-list]');list.replaceChildren();$('[data-gallery-empty]').hidden=!!gallery.length;gallery.forEach((g,i)=>{const card=document.createElement('article');card.className='portfolio-gallery-card';card.innerHTML=`<img src="${safe(g.path)}" alt="${safe(g.alt_text)}"><label>Descriere imagine<input data-gallery-alt="${i}" value="${safe(g.alt_text)}" maxlength="240" placeholder="Ce se vede în imagine?"></label><div><span>${i+1} / ${gallery.length}</span><button type="button" data-gallery-move="${i}" data-direction="-1" aria-label="Mută imaginea mai sus" ${i===0?'disabled':''}>↑</button><button type="button" data-gallery-move="${i}" data-direction="1" aria-label="Mută imaginea mai jos" ${i===gallery.length-1?'disabled':''}>↓</button><button type="button" data-gallery-cover="${i}" title="Folosește drept copertă" aria-label="Folosește drept copertă">${icon('image')}</button><button type="button" data-gallery-remove="${i}" aria-label="Elimină imaginea din galerie">${icon('trash')}</button></div>`;list.append(card);});}
  $('[data-gallery-list]').addEventListener('input',e=>{if(e.target.matches('[data-gallery-alt]')){gallery[Number(e.target.dataset.galleryAlt)].alt_text=e.target.value;changed();}});
  $('[data-gallery-list]').addEventListener('click',e=>{const move=e.target.closest('[data-gallery-move]'),remove=e.target.closest('[data-gallery-remove]'),cover=e.target.closest('[data-gallery-cover]');if(move){const i=Number(move.dataset.galleryMove),next=i+Number(move.dataset.direction);if(next>=0&&next<gallery.length)[gallery[i],gallery[next]]=[gallery[next],gallery[i]];}if(remove)gallery.splice(Number(remove.dataset.galleryRemove),1);if(cover){const g=gallery[Number(cover.dataset.galleryCover)];field('cover_image').value=g.path;field('cover_alt').value=g.alt_text;refreshCover();}if(move||remove||cover){renderGallery();changed();}});
  $('[data-gallery-add]').addEventListener('click',()=>$('[data-gallery-files]').click());
  $('[data-gallery-files]').addEventListener('change',async e=>{if(uploading)return;const files=[...e.target.files];if(gallery.length+files.length>40){error('Poți adăuga cel mult 40 de imagini.');return;}uploading=true;$('[data-writer-save]').disabled=true;$('[data-gallery-add]').disabled=true;try{for(const [i,file] of files.entries()){status(`Încarcă imaginea ${i+1} din ${files.length}…`);const body=new FormData();body.append('image',file);const res=await fetch(api,{method:'POST',credentials:'same-origin',headers:{'X-CSRF-Token':dialog.dataset.csrf},body});const result=await res.json();if(!res.ok||!result.url)throw Error(result.error||'Încărcarea nu a reușit.');gallery.push({path:result.url,alt_text:file.name.replace(/\.[^.]+$/,'').replace(/[-_]/g,' ')});renderGallery();changed();}}catch(e){error(e.message);}finally{uploading=false;$('[data-writer-save]').disabled=false;$('[data-gallery-add]').disabled=false;e.target.value='';}});
  const params=new URLSearchParams(location.search);if(params.has('new'))open();else if(params.has('edit_editorial'))open('slug='+encodeURIComponent(params.get('edit_editorial')));else if(params.has('edit'))open('id='+encodeURIComponent(params.get('edit')));else if(params.has('draft'))open('draft='+encodeURIComponent(params.get('draft')));
}
