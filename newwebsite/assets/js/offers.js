/* Shared campaign presentation. Price arithmetic belongs exclusively to PHP. */
(() => {
  'use strict';
  if (window.CabitOffers) return;
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const icon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 4h8l10 10-7 7L3 10V4Z"/><circle cx="7.5" cy="8" r="1"/></svg>';
  const number = n => new Intl.NumberFormat('ro-RO',{maximumFractionDigits:2}).format(n);
  const date = s => s ? s.slice(8,10)+'.'+s.slice(5,7)+'.'+s.slice(0,4)+' · '+s.slice(11) : 'La activare';
  const theme = o => o.theme || document.documentElement.dataset.displayMode || 'standard';
  const themeName = value => ({'national-day':'Ziua Națională',christmas:'Ediția de Crăciun','new-year':'Anul Nou',standard:'CAB-IT Expert'}[value] || 'CAB-IT Expert');
  let firstPaint=null, stateRendered=false;
  let state=null, observer=null, resize=null, timer=null, origin=null, modal=null, imageModal=null, paused=false, signature='', clockOffset=0;
  const expandIcon='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H3v5m13-5h5v5M3 16v5h5m13-5v5h-5"/></svg>';
  const pieces=[];
  function button(text, cls=''){return '<button type="button" class="co-button '+cls+'" data-offer-open>'+esc(text)+'</button>';}
  function decorate(el,o){el.classList.add('cabit-offer');el.dataset.offerTheme=theme(o);el.dataset.offerId=o.id;}
  const uiIcon = (name) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+({calendar:'<rect x="3" y="5" width="18" height="16" rx="4"/><path d="M7 3v4m10-4v4M3 11h18m-13 5h3"/>',shield:'<path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6l8-3Z"/><path d="m8 12 3 3 5-6"/>',services:'<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',chevron:'<path d="m8 10 4 4 4-4"/>',phone:'<path d="M5 3h4l2 5-3 2c1 3 3 5 6 6l2-3 5 2v4c0 2-3 3-5 2C8 19 3 13 3 6c0-2 1-3 2-3Z"/>'}[name]||'')+'</svg>';
  function seasonalArt(o,placement=''){
    const mode=theme(o);
    if(mode==='national-day')return '<img class="co-flag" src="/assets/img/seasonal/romania-flag.svg" alt="">';
    if(mode==='christmas'&&placement==='badge')return '<span class="co-christmas-discount"><span>−</span><b>'+number(o.percent)+'<small>%</small><img src="/assets/img/cards/santa-hat-240.webp" alt=""></b></span>';
    if(mode==='christmas')return '<img class="co-hat" src="/assets/img/cards/santa-hat-240.webp" alt=""><span class="co-snow-spark">✦</span>';
    if(mode==='new-year')return '<span class="co-toast">'+(window.CabitSeasonalArtwork?.champagne()||icon)+'</span>';
    return icon;
  }
  function barBadge(o){
    if(theme(o)==='christmas')return seasonalArt(o,'badge');
    return '<span class="co-bar-discount"><span class="co-mini-art">'+seasonalArt(o)+'</span><b>−'+number(o.percent)+'<small>%</small></b></span>';
  }
  function scene(o){return '<div class="co-scene" aria-hidden="true"><span class="co-scene-orb"></span><span class="co-scene-art">'+seasonalArt(o)+'</span><span class="co-scene-spark"></span></div>';}
  function showModal(o){
    if(modal?.open)return;
    origin=document.activeElement;modal=document.createElement('dialog');decorate(modal,o);modal.classList.add('co-dialog');modal.classList.toggle('co-has-poster',!!o.image);modal.setAttribute('aria-labelledby','co-dialog-title');
    // The CMS uses an exclusive end. Show the final valid calendar day for midnight cutoffs.
    const midnight=o.ends_at?.endsWith('T00:00') && Number.isFinite(o.ends_timestamp);
    const end=midnight
      ? new Intl.DateTimeFormat('ro-RO',{day:'2-digit',month:'2-digit',year:'numeric',timeZone:'Europe/Bucharest'}).format(o.ends_timestamp*1000-1)
      : o.ends_at?date(o.ends_at):'Până la dezactivare';
    modal.innerHTML=`<button class="co-close" type="button" aria-label="Închide oferta">×</button><div class="co-modal-scroll">
      ${o.image?'<button type="button" class="co-poster" aria-label="Mărește afișul" aria-haspopup="dialog"><img class="co-image" src="'+esc(o.image)+'" alt="'+esc(o.image_alt)+'"><span class="co-poster-expand" aria-hidden="true">'+expandIcon+'</span></button>':'<div class="co-art" aria-hidden="true"><span class="co-season-art">'+seasonalArt(o)+'</span><strong>−'+number(o.percent)+'%</strong><span>'+esc(themeName(theme(o)))+'</span></div>'}
      <div class="co-copy"><span class="co-eyebrow">${esc(o.subtitle)}</span><h2 id="co-dialog-title" tabindex="-1">${esc(o.title)}</h2>${o.description_html?'<div class="co-rich-content co-description">'+o.description_html+'</div>':'<p class="co-description">'+esc(o.description)+'</p>'}
      <div class="co-facts"><div class="co-discount"><small>Reducerea ta</small><strong>−${number(o.percent)}<span>%</span></strong></div><div class="co-cap">${uiIcon('shield')}<span>${o.cap_ron!==null?'<strong>Maximum '+number(o.cap_ron)+' lei</strong><small>reducere, o singură dată pe proiect</small>':'<strong>Pe proiectul tău</strong><small>Reducere aplicată o singură dată.</small>'}</span></div></div>
      <div class="co-dates"><div>${uiIcon('calendar')}<span><small>Începe</small><strong>${esc(date(o.starts_at))}</strong></span></div><div>${uiIcon('calendar')}<span><small>${midnight?'Până la (inclusiv)':o.ends_at?'Se încheie':'Valabilitate'}</small><strong>${esc(end)}</strong></span></div><small class="co-timezone">Date și ore în fusul României</small></div>
      <details class="co-services"><summary>${uiIcon('services')}<span>Servicii eligibile</span><b>${o.eligible.length}</b>${uiIcon('chevron')}</summary><ul>${o.eligible.map(s=>'<li>'+esc(s)+'</li>').join('')}</ul></details>
      <p class="co-subscription">Abonamente: ${Number(o.subscription_periods)===1?'prima perioadă':'primele '+Number(o.subscription_periods)+' perioade'} de facturare. Ulterior se aplică tariful de bază. Politica TVA a fiecărui serviciu se păstrează.</p>${o.terms_html?'<div class="co-rich-content co-terms">'+o.terms_html+'</div>':'<p class="co-terms">'+esc(o.terms)+'</p>'}<p class="co-terms">${esc(o.exclusions)}</p></div></div>
      <div class="co-modal-actions"><a class="co-button" href="${esc(o.primary_url)}">${o.primary_url.startsWith('tel:')?uiIcon('phone'):''}<span>${esc(o.primary_text)}</span></a>${o.secondary_enabled?'<a class="co-secondary" href="'+esc(o.secondary_url)+'">'+esc(o.secondary_text)+'<span aria-hidden="true"> ›</span></a>':''}</div>`;
    document.body.append(modal);modal.querySelector('.co-close').onclick=closeModal;modal.addEventListener('cancel',e=>{e.preventDefault();closeModal();});
    modal.querySelector('.co-poster')?.addEventListener('click',()=>showPoster(o));
    modal.addEventListener('click',e=>{if(e.target===modal){const r=modal.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)closeModal();}});
    modal.showModal();document.documentElement.classList.add('co-dialog-open');modal.querySelector('h2').focus({preventScroll:true});
  }
  function showPoster(o){
    if(imageModal?.open)return;
    imageModal=document.createElement('dialog');decorate(imageModal,o);imageModal.classList.add('co-image-dialog');imageModal.setAttribute('aria-labelledby','co-image-title');
    imageModal.innerHTML='<header class="co-image-toolbar"><strong id="co-image-title">Afișul ofertei</strong><button type="button" class="co-image-zoom" aria-label="Mărește imaginea" aria-pressed="false" title="Mărește imaginea">'+expandIcon+'</button><button type="button" class="co-image-close" aria-label="Închide afișul">×</button></header><div class="co-image-stage" tabindex="0" role="region" aria-label="Imaginea ofertei; se poate derula când este mărită"><img src="'+esc(o.image)+'" alt="'+esc(o.image_alt)+'"></div>';
    document.body.append(imageModal);
    imageModal.querySelector('.co-image-close').onclick=()=>closePoster();
    imageModal.querySelector('.co-image-zoom').onclick=e=>{const zoomed=imageModal.classList.toggle('is-zoomed');e.currentTarget.setAttribute('aria-pressed',String(zoomed));e.currentTarget.setAttribute('aria-label',zoomed?'Potrivește imaginea în fereastră':'Mărește imaginea');e.currentTarget.title=zoomed?'Potrivește imaginea în fereastră':'Mărește imaginea';};
    imageModal.addEventListener('cancel',e=>{e.preventDefault();e.stopPropagation();closePoster();});
    imageModal.addEventListener('click',e=>{if(e.target===imageModal){const r=imageModal.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)closePoster();}});
    imageModal.showModal();imageModal.querySelector('.co-image-close').focus({preventScroll:true});
  }
  function closePoster(restore=true){if(!imageModal)return;imageModal.close();imageModal.remove();imageModal=null;if(restore&&modal?.open)modal.querySelector('.co-poster')?.focus({preventScroll:true});}
  function closeModal(){closePoster(false);if(!modal)return;modal.close();modal.remove();modal=null;document.documentElement.classList.remove('co-dialog-open');if(origin?.isConnected)origin.focus({preventScroll:true});}
  function match(pages,path){return pages.includes('*')||pages.includes(path);}
  function buildBanner(o,kind){const el=document.createElement('section');decorate(el,o);el.classList.add('co-banner','co-'+kind);el.setAttribute('aria-label','Ofertă CAB-IT Expert');
    el.innerHTML=scene(o)+'<div class="co-symbol" aria-hidden="true">'+seasonalArt(o,'badge')+'</div><div class="co-banner-copy"><div class="co-banner-meta"><span class="co-eyebrow">'+esc(themeName(theme(o)))+'</span><span class="co-rate">−'+number(o.percent)+'%</span></div><p>'+esc(o[kind+'_text'])+'</p></div>'+button(o[kind+'_button']);
    if(kind==='banner')el.dataset.textAnimation=o.banner_animation;
    el.dataset.paused=String(paused);el.querySelector('button').onclick=()=>showModal(o);return el;
  }
  function applyFragments(fragments){
    if(!fragments||!Object.keys(fragments).length)return;
    const saved=[...document.querySelectorAll('[data-shop-package] input:checked')].map(n=>[n.name,n.value]);
    const walker=document.createTreeWalker(document,NodeFilter.SHOW_COMMENT);const starts=[];
    while(walker.nextNode()){const n=walker.currentNode;if(n.data.startsWith('cms-price:')&&fragments[n.data.slice(10)]!==undefined)starts.push(n);}
    starts.forEach(start=>{const id=start.data.slice(10);let end=start.nextSibling;while(end&&!(end.nodeType===8&&end.data==='/cms-price:'+id))end=end.nextSibling;if(!end)return;
      const range=document.createRange();range.setStartAfter(start);range.setEndBefore(end);range.deleteContents();range.insertNode(range.createContextualFragment(fragments[id]));});
    saved.forEach(([name,value])=>document.querySelectorAll('[data-shop-package] input').forEach(n=>{if(n.name===name&&n.value===value)n.checked=true;}));
    document.dispatchEvent(new CustomEvent('cabit:prices-updated'));
  }
  function clear(){observer?.disconnect();resize?.disconnect();pieces.splice(0).forEach(n=>n.remove());document.querySelector('#cabit-offers-schema')?.remove();document.querySelector('.next-header')?.classList.remove('co-bar-visible','co-bar-static');closeModal();}
  function render(payload,{preview=false,path=location.pathname}={}){
    if(payload!==state)clockOffset=payload.now*1000-Date.now();state=payload;clearTimeout(timer);
    const next=JSON.stringify([payload.offers,payload.fragments,payload.prices,payload.structured_data,document.documentElement.dataset.displayMode,!!window.CabitSeasonalArtwork,path]);
    if(signature!==next){
      const alreadyPrinted=!stateRendered && payload===firstPaint;
      clear();signature=next;
      if(!alreadyPrinted)applyFragments(payload.fragments);
      stateRendered=true;
      document.querySelector('[data-offer-space]')?.remove();
      if(!preview&&payload.structured_data?.['@graph']?.length){const schema=document.createElement('script');schema.type='application/ld+json';schema.id='cabit-offers-schema';schema.textContent=JSON.stringify(payload.structured_data);document.head.append(schema);}
      document.dispatchEvent(new CustomEvent('cabit:prices-catalog',{detail:payload.prices}));
      const header=document.querySelector('.next-header');const footer=document.querySelector('.next-footer,footer');
      const onErrorPage = document.body.classList.contains('cabit-page-404');
      payload.offers.forEach(o=>{
        // Keep the way back visible first. Render a campaign once, below the 404 links.
        if (onErrorPage && footer) {
          const atBottom = o.footer_enabled && match(o.footer_pages, path);
          if (atBottom || (o.banner_enabled && match(o.banner_pages, path))) {
            const banner = buildBanner(o, atBottom ? 'footer' : 'banner');
            footer.before(banner);
            pieces.push(banner);
            return;
          }
        }
        let main=null;
        if(o.banner_enabled&&match(o.banner_pages,path)&&header){main=buildBanner(o,'banner');header.after(main);pieces.push(main);}
        if(o.footer_enabled&&match(o.footer_pages,path)&&footer){const bottom=buildBanner(o,'footer');footer.before(bottom);pieces.push(bottom);}
        if(o.bar_enabled&&match(o.bar_pages,path)&&header){
          const slot=document.createElement('div');slot.className='co-bar-slot';const bar=document.createElement('div');decorate(bar,o);bar.classList.add('co-bar');
          bar.innerHTML='<span class="co-bar-mark" aria-hidden="true">'+barBadge(o)+'</span><span class="co-sr">Reducere '+number(o.percent)+'%. '+esc(o.bar_text)+'</span><div class="co-marquee" aria-hidden="true"><div class="co-track"><div class="co-loop"></div><div class="co-loop"></div></div></div><button type="button" class="co-button" data-offer-open><span class="co-desktop">'+esc(o.bar_button)+'</span><span class="co-mobile">'+esc(o.bar_button_mobile)+'</span><span aria-hidden="true">›</span></button>';
          const loops=bar.querySelectorAll('.co-loop');const track=bar.querySelector('.co-track');
          // Read the available width once, before writing either copy of the loop.
          const marquee=bar.querySelector('.co-marquee');
          const line='<span>'+esc(o.bar_text)+'<i aria-hidden="true"> · </i></span>';
          loops.forEach(loop=>{loop.innerHTML=line;});
          let copies=1;
          const measure=()=>{
            const width=loops[0].firstElementChild.getBoundingClientRect().width;
            if(!width)return;
            const count=Math.max(1,Math.min(30,Math.ceil((marquee.clientWidth+32)/width)));
            if(count===copies)return;
            copies=count;
            loops.forEach(loop=>{while(loop.children.length>count)loop.lastChild.remove();loop.insertAdjacentHTML('beforeend',line.repeat(count-loop.children.length));});
          };
          track.style.animationDuration=o.bar_duration+'s';bar.dataset.motion=o.bar_animation;slot.append(bar);header.prepend(slot);pieces.push(slot);
          resize=new ResizeObserver(measure);resize.observe(marquee);resize.observe(loops[0].firstElementChild);
          bar.dataset.paused=String(paused);bar.querySelector('[data-offer-open]').onclick=()=>showModal(o);
          const visibility=visible=>{header.classList.toggle('co-bar-visible',visible);slot.dataset.visible=String(visible);bar.inert=!visible;bar.setAttribute('aria-hidden',String(!visible));};
          // The floating row does not change document flow at scroll thresholds.
          header.classList.toggle('co-bar-static',!main);
          if(main){visibility(false);observer=new IntersectionObserver(entries=>visibility(!entries[0].isIntersecting),{threshold:0});observer.observe(main);}else visibility(true);
        }
      });
    }
    if(!preview&&payload.expires){const delay=payload.expires*1000-(Date.now()+clockOffset);timer=setTimeout(()=>{if(Date.now()+clockOffset>=payload.expires*1000){clear();signature='';applyFragments(payload.base_fragments);document.dispatchEvent(new CustomEvent('cabit:prices-catalog',{detail:payload.base_prices}));}refresh();},Math.max(0,Math.min(delay,2147483647)));}
  }
  async function refresh(){if(window.__CABIT_OFFER_PREVIEW__)return;try{const r=await fetch('/offers.php?path='+encodeURIComponent(location.pathname),{cache:'no-store',credentials:'omit'});if(!r.ok)throw Error();render(await r.json());}catch(_){if(state?.expires&&Date.now()+clockOffset>=state.expires*1000){clear();signature='';applyFragments(state.base_fragments);document.dispatchEvent(new CustomEvent('cabit:prices-catalog',{detail:state.base_prices}));}}}
  function resume(){if(state?.expires&&Date.now()+clockOffset>=state.expires*1000){clear();signature='';applyFragments(state.base_fragments);document.dispatchEvent(new CustomEvent('cabit:prices-catalog',{detail:state.base_prices}));}refresh();}
  window.CabitOffers={render,showModal,closeModal,resolveTheme:theme};
  window.addEventListener('cabit:display-mode',()=>{if(state)render(state,{preview:!!window.__CABIT_OFFER_PREVIEW__,path:window.__CABIT_OFFER_PREVIEW_PATH__||location.pathname});});
  const offerStyles=document.querySelector('link[href*="/offers.css"]');if(!offerStyles){const style=document.createElement('link');style.rel='stylesheet';style.href='/assets/css/offers.css?v=20261231-ny1';document.head.append(style);}
  if(window.__CABIT_OFFER_PREVIEW__){render(window.__CABIT_OFFER_PREVIEW__,{preview:true,path:window.__CABIT_OFFER_PREVIEW_PATH__||'/'});return;}
  const initial=document.querySelector('#cabit-offers-state');if(initial){try{firstPaint=JSON.parse(initial.textContent);render(firstPaint);firstPaint=null;}catch(_){}}
  if(!state)refresh();setInterval(()=>{if(!document.hidden)refresh();},15000);
  if('BroadcastChannel' in window){const changes=new BroadcastChannel('cabit-offers');changes.onmessage=resume;}
  window.addEventListener('pageshow',e=>{if(e.persisted)resume();});document.addEventListener('visibilitychange',()=>{if(!document.hidden)resume();});
})();
