/* Article interactions: aggregate counters, no cookies or visitor identifiers. */
(()=>{'use strict';
  if(window.__cabitArticleEngagement)return;window.__cabitArticleEngagement=true;
  const script=document.currentScript,root=new URL('../../',script?.src||location.href),endpoint=new URL('article-event.php',root);
  const articleSlug=url=>{if(url.origin!==location.origin)return '';const match=url.pathname.match(/^\/(?:blog|portofoliu|stiri)\/([a-z0-9][a-z0-9-]*)\/$/);return match&&!['arhiva','page','politica-editoriala'].includes(match[1])?match[1]:'';};
  const slug=articleSlug(new URL(location.href)),kind=location.pathname.startsWith('/portofoliu/')?'portfolio':location.pathname.startsWith('/stiri/')?'news':'article';
  const allowed=()=>navigator.doNotTrack!=='1'&&navigator.globalPrivacyControl!==true&&window.__cabitAnalyticsConsent!==false;
  function report(event,target=slug,targetKind=kind){
    if(!target||!allowed()||endpoint.origin!==location.origin)return;
    const id=crypto.randomUUID?.()||Date.now().toString(36)+'-'+Math.random().toString(36).slice(2)+'-'+Math.random().toString(36).slice(2);
    fetch(endpoint,{method:'POST',keepalive:true,credentials:'same-origin',referrerPolicy:'no-referrer',headers:{'Content-Type':'application/json'},body:JSON.stringify({event,slug:target,kind:targetKind,id})}).then(response=>{
      if(!['intro_quote','final_quote'].includes(event)||response.headers.get('X-Cabit-Measurement')!=='recorded')return;
      if(!allowed()||window.__cabitAnalyticsConsent!==true||typeof window.gtag!=='function')return;
      window.gtag('event','article_quote_click',{send_to:'G-QPKXFL2GW9',placement:event==='intro_quote'?'intro':'final',page_location:location.origin+location.pathname,page_referrer:''});
    }).catch(()=>{});
  }
  const companyNumber=value=>['40771532949','40764198917','40762093915'].includes(value.replace(/\D/g,'').replace(/^00/,'').replace(/^0(?=7\d{8}$)/,'40'));
  let lastAction='',lastTime=0;
  function action(event){
    if(!allowed())return;
    const now=Date.now();
    if(event===lastAction&&now-lastTime<700)return;
    lastAction=event; lastTime=now; report(event);
  }
  document.addEventListener('click',event=>{
    const link=event.target.closest?.('a[href]');if(!link||event.button>0||link.closest('[data-article-share-dialog]'))return;
    let url;try{url=new URL(link.href,location.href);}catch{return;}
    const destination=articleSlug(url);if(destination&&(destination!==slug||(url.pathname.startsWith('/portofoliu/')?'portfolio':url.pathname.startsWith('/stiri/')?'news':'article')!==kind))report('opens',destination,url.pathname.startsWith('/portofoliu/')?'portfolio':url.pathname.startsWith('/stiri/')?'news':'article');
    if(!slug)return;
    if(url.protocol==='tel:'&&companyNumber(url.pathname))action('phone');
    else if(url.protocol==='whatsapp:'||['wa.me','api.whatsapp.com','web.whatsapp.com'].includes(url.hostname)){
      if(companyNumber(url.searchParams.get('phone')||(url.hostname==='wa.me'?url.pathname:'')))action('whatsapp');
    }
    else if(kind==='article'&&url.protocol==='mailto:'&&/@cab-it\.ro$/i.test(url.pathname))action('email');
    else if(kind==='article'&&url.origin===location.origin&&url.pathname==='/contact/'){
      action(link.closest('#oferta-articol')?'intro_quote':link.closest('#contact-articol')?'final_quote':'contact');
    }
    else if(kind==='article'&&url.origin===location.origin&&/^\/(?:servicii\/|preturi\/)/.test(url.pathname)&&link.closest('article'))action('services');
    else if(link.closest('.cabit-article-content, .article-content, [data-article-body], .cabit-case-story, .cabit-case-hero'))report('links');
  },{capture:true});
  if(!slug)return;
  let viewed=false;
  function view(){if(viewed||document.prerendering||document.visibilityState!=='visible'||!allowed())return;viewed=true;report('views');}
  document.addEventListener('cabit:analytics-consent',view);
  view();document.addEventListener('visibilitychange',view);document.addEventListener('prerenderingchange',view);
  const css=document.createElement('link');css.rel='stylesheet';css.href=new URL('assets/css/article-engagement.css?v=20261202-2',root);document.head.append(css);
  const icon='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m8.6 10.6 6.8-4.2M8.6 13.4l6.8 4.2"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="5" r="3"/><circle cx="18" cy="19" r="3"/></svg>';
  const trigger=document.createElement('button');trigger.type='button';trigger.className='article-share-trigger';trigger.innerHTML=icon+'<span>Distribuie articolul</span>';trigger.setAttribute('aria-label','Distribuie articolul');document.body.append(trigger);
  if(kind==='portfolio'){trigger.querySelector('span').textContent='Distribuie proiectul';trigger.setAttribute('aria-label','Distribuie proiectul');}
  if(kind==='news'){trigger.querySelector('span').textContent='Distribuie știrea';trigger.setAttribute('aria-label','Distribuie știrea');}
  // Follow the existing contact dock without adding any scroll-loop work.
  function alignShare(){const desktop=document.querySelector('.cabi-smart-button--desktop'),mobile=document.querySelector('.mobile-contact');const anchor=desktop?.getBoundingClientRect().width?desktop:mobile;if(!anchor)return;const r=anchor.getBoundingClientRect();if(!r.width)return;trigger.style.right=Math.max(12,document.documentElement.clientWidth-r.right)+'px';trigger.style.bottom=Math.max(16,innerHeight-r.top+12)+'px';trigger.style.width=r.width+'px';trigger.style.height=r.width+'px';}
  const dockObserver=new ResizeObserver(alignShare);for(const el of document.querySelectorAll('.mobile-contact,.cabi-smart-button--desktop'))dockObserver.observe(el);window.addEventListener('resize',alignShare,{passive:true});alignShare();
  const sheet=document.createElement('dialog');sheet.className='article-share-dialog';sheet.dataset.articleShareDialog='';sheet.setAttribute('aria-labelledby','article-share-title');
  sheet.innerHTML='<div class="article-share-grip"></div><button type="button" class="article-share-close" aria-label="Închide">×</button><span class="article-share-symbol">'+icon+'</span><h2 id="article-share-title">O idee bună merită dată mai departe.</h2><p data-share-title></p><div class="article-share-actions"><a data-share-whatsapp target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor"><path d="M20.5 3.5A11.9 11.9 0 0 0 12 0C5.4 0 .1 5.3.1 11.9c0 2.1.5 4.1 1.6 5.9L0 24l6.3-1.6c1.7.9 3.7 1.4 5.7 1.4 6.6 0 12-5.3 12-11.9 0-3.2-1.2-6.2-3.5-8.4ZM12 21.8c-1.8 0-3.5-.5-5-1.4l-.4-.2-3.7 1 1-3.6-.3-.4a9.9 9.9 0 1 1 8.4 4.6Zm5.4-7.4c-.3-.2-1.8-.9-2-.9-.3-.1-.5-.2-.7.1l-.9 1.1c-.2.2-.3.2-.6.1-1.6-.8-2.7-1.5-3.8-3.3-.3-.5.3-.5.9-1.7.1-.2 0-.4 0-.6L9.4 7c-.2-.5-.5-.5-.7-.5H8c-.2 0-.5.1-.8.4-.9.9-1.3 2-.9 3.4.4 1.4 1.6 3.2 3.8 5.1 2.6 2.2 4.8 2.8 6.4 2.3.9-.3 1.6-1.4 1.7-2.1.1-.6.1-.8-.1-.9l-.7-.3Z"/></svg><span>WhatsApp</span></a><a data-share-facebook target="_blank" rel="noopener noreferrer"><b aria-hidden="true">f</b><span>Facebook</span></a><button type="button" data-share-copy><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="8" y="8" width="12" height="13" rx="3"/><path d="M15 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h3"/></svg><span>Copiază linkul</span></button></div><p role="status" data-share-status></p>';
  document.body.append(sheet);const title=document.querySelector('h1')?.textContent.trim()||document.title;const url='https://cab-it.ro/'+(kind==='portfolio'?'portofoliu':kind==='news'?'stiri':'blog')+'/'+slug+'/';
  sheet.querySelector('[data-share-title]').textContent=title;
  sheet.querySelector('[data-share-whatsapp]').href='https://wa.me/?text='+encodeURIComponent(title+' '+url);
  sheet.querySelector('[data-share-facebook]').href='https://www.facebook.com/sharer/sharer.php?u='+encodeURIComponent(url);
  const close=()=>{sheet.classList.add('is-closing');setTimeout(()=>{sheet.close();sheet.classList.remove('is-closing');trigger.focus({preventScroll:true});},220);};
  sheet.querySelector('.article-share-close').onclick=close;sheet.addEventListener('cancel',e=>{e.preventDefault();close();});sheet.addEventListener('click',e=>{if(e.target===sheet){const r=sheet.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)close();}});
  trigger.addEventListener('click',()=>sheet.showModal());
  if(navigator.share){const native=document.createElement('button');native.type='button';native.className='article-share-native';native.textContent='Alte aplicații';sheet.querySelector('.article-share-actions').after(native);native.onclick=async()=>{try{await navigator.share({title,url});report('shares');close();}catch(e){if(e.name!=='AbortError')sheet.querySelector('[data-share-status]').textContent='Poți folosi opțiunile de mai sus.';}};}
  sheet.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>report('shares')));
  sheet.querySelector('[data-share-copy]').addEventListener('click',async()=>{try{await navigator.clipboard.writeText(url);report('copies');sheet.querySelector('[data-share-status]').textContent='Link copiat. Îl poți trimite mai departe.';}catch{sheet.querySelector('[data-share-status]').textContent=url;}});
})();
