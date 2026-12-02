(()=>{'use strict';const root=document.querySelector('[data-article-library]');if(!root)return;
const form=root.querySelector('[data-article-filters]'),feedback=root.querySelector('[data-article-feedback]');let controller,timer,serial=0;
const dates=()=>{root.querySelector('[data-article-dates]').hidden=form.elements.period.value!=='custom';};
const urlForForm=()=>{const p=new URLSearchParams(new FormData(form));p.set('page','1');return '?'+p;};
async function load(url,push=true){clearTimeout(timer);controller?.abort();controller=new AbortController();const current=++serial;const results=root.querySelector('[data-article-results]');results.setAttribute('aria-busy','true');feedback.hidden=true;
try{const response=await fetch(url,{signal:controller.signal,headers:{'X-Requested-With':'XMLHttpRequest'}});if(!response.ok)throw Error();const doc=new DOMParser().parseFromString(await response.text(),'text/html');if(current!==serial)return;const next=doc.querySelector('[data-article-results]');if(!next)throw Error();
root.querySelector('[data-article-results]').replaceWith(next);root.querySelector('[data-article-tabs]').replaceWith(doc.querySelector('[data-article-tabs]'));
const fresh=doc.querySelector('[data-article-filters]');for(const control of form.elements)if(control.name&&fresh.elements[control.name]&&document.activeElement!==control)control.value=fresh.elements[control.name].value;
form.elements.sort.querySelector('[value="newest"]').textContent=fresh.elements.sort.querySelector('[value="newest"]').textContent;dates();document.dispatchEvent(new CustomEvent('cabit-article-list-loaded'));
if(push)history.pushState(null,'',url);const count=root.querySelector('[data-article-tabs] .is-active strong');if(count){const section=form.elements.section?.value==='news'?'news':'articles';const selector='.admin-sidebar a[href="?section='+section+'"] .admin-nav-count';const badge=document.querySelector(selector);if(badge)badge.textContent=doc.querySelector(selector)?.textContent||badge.textContent;}
}catch(error){if(error.name!=='AbortError'&&current===serial){feedback.textContent='Lista nu s-a putut actualiza. Încearcă din nou.';feedback.hidden=false;}}finally{if(current===serial)root.querySelector('[data-article-results]').setAttribute('aria-busy','false');}}
form.addEventListener('submit',e=>{e.preventDefault();load(urlForForm());});
form.elements.q.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>{if(form.elements.q.value.trim())form.elements.sort.value='relevance';load(urlForForm());},350);});
form.addEventListener('change',e=>{if(e.target.name==='q')return;if(e.target.name==='period'){dates();if(e.target.value==='next7')form.elements.status.value='scheduled';if(e.target.value==='custom')return;}load(urlForForm());});
root.addEventListener('click',e=>{const link=e.target.closest('[data-article-nav]');if(!link||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey||e.button>0)return;e.preventDefault();if(link.getAttribute('aria-disabled')==='true')return;load(link.getAttribute('href'));});
root.addEventListener('change',e=>{if(!e.target.matches('[data-article-page-size]'))return;form.elements.per_page.value=e.target.value;load(urlForForm());});
document.addEventListener('cabit-article-saved',()=>{const u=new URL(location.href);['new','edit','edit_editorial','draft'].forEach(k=>u.searchParams.delete(k));load(u.href,false);});
window.addEventListener('popstate',()=>load(location.href,false));dates();
})();
