/* Shared seasonal presentation. The server remains the source of the active mode. */
(() => {
  'use strict';
  if (window.__cabitDisplayMode) return;
  window.__cabitDisplayMode = true;
  const root = document.documentElement, base = new URL('../../', document.currentScript.src);
  const reduce = matchMedia('(prefers-reduced-motion: reduce)');
  let timer, last, dialog, origin, closing = false, animation, request = 0, paused = false, mountedMode, logoObserver;
  const googleLogos = new Map();
  const christmasLogos = new Map();
  const decorated = new Set();
  const snowSelector = '.proof-row>div,.home-project-media,.featured-project-visual,.cabit-article-visual,.news-public-cover,.christmas-partner-frame,.christmas-news-image';
  const googleSelector = 'img[src*="google-wordmark-official.png"]:not(.hero-google-wordmark)';
  try { paused = localStorage.getItem('cabit-season-motion') === 'off'; } catch (_) {}
  root.dataset.seasonMotion = paused ? 'off' : 'on';
  function loadStyle(name) {
    if (name === 'standard' || document.querySelector('link[href*="/'+name+'.css"]')) return;
    const style = document.createElement('link');
    style.rel = 'stylesheet'; style.href = new URL('assets/css/'+name+'.css?v=20261231-3', base).href;
    document.head.append(style);
  }
  const flag = '<span class="national-flag" aria-hidden="true"><i></i><i></i><i></i></span>';
  const cross = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17"/></svg>';
  function node(tag, name, html) { const el = document.createElement(tag); el.className = name; el.dataset.nationalUi = ''; if (html) el.innerHTML = html; return el; }
  function trigger(name, html) {
    const button = node('button', name, html); button.type = 'button';
    if (!button.textContent.trim()) button.setAttribute('aria-label', 'Despre ediția de sărbători');
    button.setAttribute('aria-haspopup', 'dialog');
    button.setAttribute('aria-controls', 'national-day-info'); button.setAttribute('aria-expanded', 'false');
    button.dataset.nationalTrigger = ''; button.addEventListener('click', open); return button;
  }
  function animate(frames, duration) {
    animation?.cancel();
    animation = dialog.animate(frames, {duration: reduce.matches ? 0 : duration, easing: 'cubic-bezier(.22,.85,.25,1)', fill: 'both'});
    return animation;
  }
  function close(immediate = false) {
    if (!dialog?.open || closing) return;
    closing = true;
    const target = dialog;
    const finish = () => {
      if (dialog !== target) return;
      animation?.cancel(); target.close(); target.style.transform = ''; closing = false;
      root.classList.remove('national-dialog-open');
      document.querySelectorAll('[data-national-trigger]').forEach(el => el.setAttribute('aria-expanded', 'false'));
      if (origin?.isConnected && !immediate) origin.focus({preventScroll: true});
    };
    if (immediate) { finish(); return; }
    const from = getComputedStyle(target).transform;
    animate([{opacity: 1, transform: from === 'none' ? 'translateY(0)' : from}, {opacity: 0, transform: innerWidth <= 620 ? 'translateY(100%)' : 'translateY(16px) scale(.97)'}], 240).finished.catch(() => {}).then(finish);
  }
  function open(event) {
    if (dialog.open || closing) return;
    origin = event.currentTarget;
    dialog.showModal(); root.classList.add('national-dialog-open'); origin.setAttribute('aria-expanded', 'true');
    const motion = animate([{opacity: 0, transform: innerWidth <= 620 ? 'translateY(100%)' : 'translateY(18px) scale(.96)'}, {opacity: 1, transform: 'translateY(0) scale(1)'}], 430);
    motion.finished.catch(() => {}).then(() => { if (!closing) motion.cancel(); });
    dialog.querySelector('h2').focus({preventScroll: true});
  }
  function syncGoogleLogos(scan = document) {
    if (mountedMode !== 'national-day') return;
    if (!scan.querySelectorAll) scan = document;
    const candidates = [...scan.querySelectorAll(googleSelector)];
    if (scan.matches?.(googleSelector)) candidates.push(scan);
    candidates.forEach(img => {
      if (!googleLogos.has(img)) googleLogos.set(img, {src:img.getAttribute('src'), srcset:img.getAttribute('srcset'), alt:img.getAttribute('alt'), title:img.getAttribute('title')});
    });
    googleLogos.forEach((original, img) => {
      if (!img.isConnected) { googleLogos.delete(img); return; }
      const active = !paused && !reduce.matches;
      const src = active ? new URL('assets/img/seasonal/google-romania-national-day-2025.gif', base).href : original.src;
      if (img.getAttribute('src') === src && img.classList.contains('seasonal-google-doodle') === active) return;
      if (img.getAttribute('src') !== src) img.setAttribute('src', src);
      img.classList.toggle('seasonal-google-doodle', active);
      if (active) {
        img.removeAttribute('srcset');
        img.alt = 'Google · Ziua Națională a României';
        img.title = 'Doodle oficial Google · Ziua Națională 2025';
      } else restoreLogoAttributes(img, original, false);
    });
  }
  function restoreLogoAttributes(img, original, restoreSource = true) {
    if (restoreSource) img.setAttribute('src', original.src);
    ['srcset','alt','title'].forEach(name => { if (original[name] === null) img.removeAttribute(name); else img.setAttribute(name, original[name]); });
    img.classList.remove('seasonal-google-doodle');
  }
  function cleanup() {
    logoObserver?.disconnect(); logoObserver = null;
    animation?.cancel(); animation = null;
    if (dialog?.open) dialog.close();
    closing = false; root.classList.remove('national-dialog-open');
    googleLogos.forEach((original,img) => restoreLogoAttributes(img, original)); googleLogos.clear();
    christmasLogos.forEach((original,img) => { restoreLogoAttributes(img, original); img.classList.remove('seasonal-christmas-logo'); }); christmasLogos.clear();
    decorated.forEach(el => { el.classList.remove('christmas-snow-target'); }); decorated.clear();
    document.querySelectorAll('.national-footer-logo,.christmas-footer-logo,.christmas-partner-frame,.christmas-inline-google,.christmas-news-image').forEach(wrap => { const logo = wrap.querySelector('img'); if (logo) wrap.before(logo); });
    document.querySelectorAll('[data-national-ui]').forEach(el => el.remove()); dialog = null;
  }
  function mount() {
    if (document.querySelector('.national-ambient')) return;
    const ambient = node('div', 'national-ambient', '<span class="national-glow national-glow--blue"></span><span class="national-glow national-glow--gold"></span><span class="national-glow national-glow--red"></span>'+['one','two','three','four','five'].map(name => '<span class="national-floating-flag national-floating-flag--'+name+'"><span class="national-cloth"></span></span>').join(''));
    ambient.setAttribute('aria-hidden', 'true'); document.body.prepend(ambient);
    document.querySelector('.next-logo, .cms-toolbar-brand, .admin-login-brand')?.append(node('span', 'national-logo-flag', flag));
    const footerLogo = document.querySelector('.footer-brand > img:not(.footer-partner-badge)');
    if (footerLogo) {
      // Keep the original logo node and dimensions; unwrap it when the theme ends.
      const wrap = node('span', 'national-footer-logo'); footerLogo.before(wrap); wrap.append(footerLogo, node('span', 'national-logo-flag', flag));
    }
    const hero = document.querySelector('.hero.section-shell');
    if (hero) { const art = node('span', 'national-hero-flag', '<span class="national-cloth"></span>'); art.setAttribute('aria-hidden', 'true'); hero.prepend(art); }
    const heading = document.querySelector('main h1');
    if (heading && !document.body.matches('.admin-app,.admin-login-page')) heading.before(trigger('national-edition', flag+'<span>1 Decembrie <b>·</b> Ziua Națională</span>'));
    const menuHead = document.querySelector('.next-mobile-menu__head, .cms-sheet-head');
    if (menuHead) menuHead.after(trigger('national-menu-edition', flag+'<span>La mulți ani, România!<small>Împreună, în trei culori.</small></span>'));
    syncGoogleLogos();
    // Text typing and counters are frequent. Only inspect new element subtrees, not the entire page.
    logoObserver = new MutationObserver(records => records.forEach(record => record.addedNodes.forEach(added => {
      if (added.nodeType === 1) syncGoogleLogos(added);
    })));
    logoObserver.observe(document.body, {childList:true, subtree:true});
    dialog = node('dialog', 'national-dialog'); dialog.id = 'national-day-info'; dialog.setAttribute('aria-labelledby', 'national-title');
    dialog.innerHTML = '<div class="national-dialog-grip" aria-hidden="true"><span></span></div><button class="national-close" type="button" aria-label="Închide informațiile">'+cross+'</button>'+
      '<div class="national-dialog-art" aria-hidden="true"><span class="national-art-ring"></span><span class="national-art-date">01<small>DECEMBRIE</small></span><div class="national-art-flag">'+flag+'</div><span class="national-art-spark">✦</span></div>'+
      '<div class="national-dialog-copy"><span class="national-eyebrow">ZIUA NAȚIONALĂ A ROMÂNIEI</span><h2 id="national-title" tabindex="-1">Trei culori.<br><em>O singură sărbătoare.</em></h2>'+
      '<p>La 1 Decembrie sărbătorim Ziua Națională a României. Data amintește de Adunarea de la Alba Iulia din 1918 și de hotărârea de unire cu România.</p>'+
      '<div class="national-facts"><span><b>1918</b>Alba Iulia</span><span><b>1 Decembrie</b>Ziua Națională</span></div>'+
      '<p class="national-wish">La mulți ani, România! <span>Cu drag, echipa CAB-IT.</span></p>'+
      '<a class="national-history" href="https://www.politiadefrontiera.ro/ro/main/i-1-decembrie--ziua-nationala-a-romaniei-39022.html" target="_blank" rel="noopener noreferrer">Descoperă povestea zilei <span>· Sursă oficială</span></a>'+
      '<div class="national-motion"><span>Animațiile temei<small>Poți păstra doar culorile.</small></span><button type="button" role="switch" aria-label="Animațiile temei" aria-checked="'+(!paused)+'"><i></i></button></div></div>';
    bindDialog();
  }
  function bindDialog() {
    document.body.append(dialog);
    dialog.querySelector('.national-close').addEventListener('click', () => close());
    dialog.addEventListener('cancel', e => { e.preventDefault(); close(); });
    let backdrop = false;
    const outside = e => { const r = dialog.getBoundingClientRect(); return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom; };
    dialog.addEventListener('pointerdown', e => { backdrop = e.target === dialog && outside(e); });
    dialog.addEventListener('click', e => { if (backdrop && e.target === dialog && outside(e)) close(); backdrop = false; });
    const grip = dialog.querySelector('.national-dialog-grip'); let start = null, delta = 0;
    grip.addEventListener('pointerdown', e => { if (innerWidth > 620 || closing || e.button !== 0) return; start = e.clientY; delta = 0; animation?.cancel(); grip.setPointerCapture(e.pointerId); });
    grip.addEventListener('pointermove', e => { if (start === null) return; delta = Math.max(0, e.clientY - start); dialog.style.transform = 'translateY('+delta+'px)'; });
    const release = () => { if (start === null) return; start = null; if (delta > 75) close(); else { const motion = animate([{transform:'translateY('+delta+'px)'},{transform:'translateY(0)'}], 250); motion.finished.catch(() => {}).then(() => { motion.cancel(); if (dialog) dialog.style.transform = ''; }); } };
    grip.addEventListener('pointerup', release); grip.addEventListener('pointercancel', release);
    dialog.querySelector('[role=switch]').addEventListener('click', e => { paused = !paused; root.dataset.seasonMotion = paused ? 'off' : 'on'; e.currentTarget.setAttribute('aria-checked', String(!paused)); syncGoogleLogos(); try { localStorage.setItem('cabit-season-motion', paused ? 'off' : 'on'); } catch (_) {} });
  }
  function mountChristmas() {
    const star = '<span class="christmas-star" aria-hidden="true">✦</span>';
    const hatIcon = '<span class="christmas-hat-icon" aria-hidden="true"></span>';
    const flakes = Array.from({length:38}, (_, i) => '<span class="christmas-flake'+(i%3===0?' is-crystal':'')+'" style="--x:'+((i*37+7)%100)+'%;--size:'+(i%3===0?18+i%4*4:4+i%4)+'px;--duration:'+(13+i%7*2)+'s;--delay:-'+(i*2.7)+'s;--sway:'+(i%2?-38:38)+'px"></span>').join('');
    const ambient = document.querySelector('[data-server-winter="ambient"]') || node('div', 'national-ambient christmas-ambient', '<span class="christmas-glow christmas-glow--green"></span><span class="christmas-glow christmas-glow--gold"></span><span class="christmas-cane christmas-cane--left"></span><span class="christmas-cane christmas-cane--right"></span>');
    ambient.dataset.nationalUi=''; ambient.setAttribute('aria-hidden','true'); if(!ambient.isConnected)document.body.prepend(ambient);
    const snow = node('div','christmas-snow',flakes); snow.setAttribute('aria-hidden','true'); document.body.append(snow);
    document.querySelectorAll('.next-logo>img,.next-mobile-menu__brand>img,.cms-toolbar-brand>img,.cms-brand>img').forEach(img => {
      christmasLogos.set(img,{src:img.getAttribute('src'),srcset:img.getAttribute('srcset'),alt:img.getAttribute('alt'),title:img.getAttribute('title')});
      img.src=new URL('assets/img/cards/cab-it-christmas-208.webp',base).href; img.removeAttribute('srcset'); img.classList.add('seasonal-christmas-logo');
    });
    document.querySelectorAll('.admin-login-brand').forEach(brand => {
      const hat = node('span','christmas-logo-hat'); hat.setAttribute('aria-hidden','true'); brand.append(hat);
    });
    const footerLogo = document.querySelector('.footer-brand > img:not(.footer-partner-badge)');
    if (footerLogo) { const wrap = node('span','christmas-footer-logo'); footerLogo.before(wrap); wrap.append(footerLogo); }
    document.querySelectorAll('.footer-partner-badge,.partner-trust>img').forEach(img => {
      const wrap=node('span','christmas-partner-frame'+(img.matches('.partner-trust>img')?' is-trust':'')); img.before(wrap); wrap.append(img);
    });
    document.querySelectorAll('.hero-google-wordmark').forEach(img => {
      const wrap=node('span','christmas-inline-google'); img.before(wrap); wrap.append(img);
      const hat=node('span','christmas-google-hat'); hat.setAttribute('aria-hidden','true'); wrap.append(hat);
    });
    decorateSnow(document);
    document.querySelectorAll('.search-mast').forEach(mast => {
      const hat=node('span','christmas-google-hat'); hat.setAttribute('aria-hidden','true'); mast.append(hat);
    });
    document.querySelectorAll('.next-footer').forEach(footer => {
      const decor=node('div','christmas-footer-decor','<span class="christmas-footer-snow"></span><span class="christmas-footer-cane"></span><span class="christmas-footer-cane is-right"></span><span class="christmas-footer-bauble is-red"></span><span class="christmas-footer-bauble is-gold"></span>');
      decor.setAttribute('aria-hidden','true'); footer.prepend(decor);
    });
    document.querySelectorAll('.next-header,.cms-toolbar').forEach(header => {
      const lights=node('span','christmas-navbar-lights',Array.from({length:18},(_,i)=>'<i style="--bulb-delay:-'+(i%5*1.1)+'s"><span class="christmas-light-bulb"></span></i>').join('')); lights.setAttribute('aria-hidden','true'); header.append(lights);
    });
    const hero = document.querySelector('.hero.section-shell');
    if (hero) { const art=hero.querySelector('[data-server-winter="hero"]') || node('div','christmas-hero-art','<span class="christmas-hero-orbit"></span><span class="christmas-hero-cane"></span><span class="christmas-bauble christmas-bauble--red"></span><span class="christmas-bauble christmas-bauble--gold"></span><span class="christmas-hero-snowbank"></span>'+star); art.dataset.nationalUi=''; art.setAttribute('aria-hidden','true'); if(!art.isConnected)hero.prepend(art); }
    const heading=document.querySelector('main h1');
    if (heading && !document.body.matches('.admin-app,.admin-login-page')) heading.before(trigger('national-edition christmas-edition',hatIcon+'<span>Ediția de Crăciun <b>·</b> Magia e în detalii</span>'));
    const menuHead=document.querySelector('.next-mobile-menu__head,.cms-sheet-head');
    if (menuHead) menuHead.after(trigger('national-menu-edition christmas-menu-edition',hatIcon+'<span>Sărbători cu bucurie.<small>Un strop de magie, de la CAB-IT.</small></span>'));
    dialog=node('dialog','national-dialog christmas-dialog'); dialog.id='national-day-info'; dialog.setAttribute('aria-labelledby','christmas-title');
    dialog.innerHTML='<div class="national-dialog-grip" aria-hidden="true"><span></span></div><button class="national-close" type="button" aria-label="Închide informațiile">'+cross+'</button>'+
      '<div class="national-dialog-art christmas-dialog-art" aria-hidden="true"><span class="christmas-art-number">25<small>DECEMBRIE</small></span><span class="christmas-art-cane"></span><span class="christmas-art-spark">✦</span></div>'+
      '<div class="national-dialog-copy"><span class="national-eyebrow">EDIȚIA CAB-IT DE CRĂCIUN</span><h2 id="christmas-title" tabindex="-1">Un strop de magie.<br><em>Mai aproape de oameni.</em></h2><p>Am îmbrăcat website-ul în culori de sărbătoare: verde de brad, roșu cald și lumină aurie. Cu fulgi, acadele și o căciuliță pentru C-ul nostru.</p><div class="christmas-wish"><span aria-hidden="true">✦</span><p>Sărbători cu bucurie!<small>Cu drag, echipa CAB-IT.</small></p></div><div class="national-motion"><span>Animațiile temei<small>Poți păstra doar decorul și culorile.</small></span><button type="button" role="switch" aria-label="Animațiile temei" aria-checked="'+(!paused)+'"><i></i></button></div></div>';
    bindDialog();
    // Lists and related cards can arrive after the theme. Text animations do not need a scan.
    logoObserver = new MutationObserver(records => records.forEach(record => record.addedNodes.forEach(added => {
      if (added.nodeType === 1 && !added.hasAttribute('data-national-ui')) decorateSnow(added);
    })));
    logoObserver.observe(document.body, {childList:true, subtree:true});
  }
  function decorateSnow(scan) {
    const images = [...scan.querySelectorAll('.news-row a>img')];
    if (scan.matches?.('.news-row a>img')) images.push(scan);
    images.forEach(img => { const wrap=node('span','christmas-news-image'); img.before(wrap); wrap.append(img); });
    const targets = [...scan.querySelectorAll(snowSelector)];
    if (scan.matches?.(snowSelector)) targets.push(scan);
    targets.forEach(target => {
      if (decorated.has(target) && target.querySelector(':scope > .christmas-snow-cap')) return;
      target.classList.add('christmas-snow-target'); decorated.add(target);
      const cap=node('cabit-snow-cap','christmas-snow-cap'); cap.setAttribute('aria-hidden','true'); target.append(cap);
    });
  }
  let glassId = 0;
  function champagne() {
    // Independent SVG groups let the glasses meet naturally at their rims.
    const id = 'ny-glass-'+(++glassId);
    const glass = x => '<path d="M'+(x-18)+' 25 Q'+(x-20)+' 77 '+(x-13)+' 96 Q'+x+' 118 '+(x+13)+' 96 Q'+(x+20)+' 77 '+(x+18)+' 25Z" fill="url(#'+id+'-glass)" stroke="#b9c9d4" stroke-width="1.6"/>'+
      '<path d="M'+(x-17)+' 57 Q'+(x-17)+' 85 '+(x-11)+' 98 Q'+x+' 112 '+(x+11)+' 98 Q'+(x+17)+' 85 '+(x+17)+' 57Z" fill="url(#'+id+'-wine)"/>'+
      '<ellipse cx="'+x+'" cy="57" rx="17" ry="3.5" fill="#fff0ad" fill-opacity=".85"/><ellipse cx="'+x+'" cy="25" rx="18" ry="4" fill="#ffffff44" stroke="#c5d2db" stroke-width="1.5"/>'+
      '<path d="M'+x+' 110V179M'+(x-18)+' 185Q'+x+' 175 '+(x+18)+' 185Q'+x+' 191 '+(x-18)+' 185Z" fill="#ffffff55" stroke="#aebdc9" stroke-width="2.5" stroke-linecap="round"/>'+
      '<path d="M'+(x-12)+' 32Q'+(x-15)+' 70 '+(x-7)+' 96M'+(x+12)+' 35L'+(x+11)+' 53" fill="none" stroke="white" stroke-width="3" stroke-linecap="round" opacity=".8"/>'+
      '<g fill="#fff6d5" class="newyear-bubbles"><circle cx="'+(x-4)+'" cy="86" r="2"/><circle cx="'+(x+5)+'" cy="72" r="1.5"/><circle cx="'+(x+2)+'" cy="95" r="1"/></g>';
    return '<svg class="newyear-glasses" viewBox="0 0 220 210" aria-hidden="true"><defs><linearGradient id="'+id+'-glass"><stop stop-color="#abc5d44d"/><stop offset=".25" stop-color="#ffffffc7"/><stop offset=".5" stop-color="#fff5"/><stop offset=".8" stop-color="#dae6ec99"/><stop offset="1" stop-color="#8dabb94d"/></linearGradient><linearGradient id="'+id+'-wine" x2="1" y2=".5"><stop stop-color="#a56b1f"/><stop offset=".25" stop-color="#e4b85e"/><stop offset=".55" stop-color="#ffedac"/><stop offset="1" stop-color="#c89035"/></linearGradient></defs><g class="newyear-glass-left">'+glass(65)+'</g><g class="newyear-glass-right">'+glass(155)+'</g><g class="newyear-clink" fill="none" stroke="#d7ac53" stroke-width="2.5" stroke-linecap="round"><path d="M110 8v-6m-12 9-4-5m28 5 4-5"/></g></svg>';
  }
  function firework(index) {
    return '<span class="newyear-firework newyear-firework--'+index+'"><span class="newyear-rocket"></span><span class="newyear-burst">'+Array.from({length:18},(_,i)=>'<i style="--angle:'+(i*20)+'deg;--reach:'+(i%2?66:92)+'px"></i>').join('')+'</span></span>';
  }
  function newYear(value) {
    if (Number.isInteger(value.celebration_year) && value.celebration_year >= 2000 && value.celebration_year <= 9999) return value.celebration_year;
    const parts = Object.fromEntries(new Intl.DateTimeFormat('en-GB',{timeZone:'Europe/Bucharest',year:'numeric',month:'numeric'}).formatToParts(new Date((value.server_time || Date.now()/1000)*1000)).map(p=>[p.type,p.value]));
    return Number(parts.year)+(Number(parts.month)>3?1:0);
  }
  // Shared illustrations, usable by a campaign without enabling a site-wide theme.
  window.CabitSeasonalArtwork = {champagne, newYear};
  function updateNewYear(value) {
    const year = String(newYear(value));
    document.querySelectorAll('[data-new-year-number]').forEach(el => { if(el.textContent !== year) el.textContent = year; });
  }
  function mountNewYear() {
    const number = '<span data-new-year-number></span>';
    const ambient=node('div','national-ambient newyear-ambient','<span class="newyear-aura newyear-aura--gold"></span><span class="newyear-aura newyear-aura--blue"></span>'+[1,2,3,4].map(firework).join('')+'<span class="newyear-background-glasses">'+champagne()+'</span>');
    ambient.dataset.nationalUi=''; ambient.setAttribute('aria-hidden','true'); if(!ambient.isConnected)document.body.prepend(ambient);
    document.querySelectorAll('.next-logo,.cms-toolbar-brand,.cms-brand').forEach(brand=>{
      const seal=node('span','newyear-logo-seal',number);seal.setAttribute('aria-hidden','true');brand.append(seal);
    });
    document.querySelectorAll('.next-header,.cms-toolbar').forEach(header=>{
      const trim=node('span','newyear-header-trim','<i></i><i></i><i></i><i></i><i></i>');trim.setAttribute('aria-hidden','true');header.append(trim);
    });
    const hero=document.querySelector('.hero.section-shell');
    if(hero){const art=node('div','newyear-hero-art','<span class="newyear-hero-year">'+number+'</span><span class="newyear-hero-toast">'+champagne()+'</span>');art.setAttribute('aria-hidden','true');hero.prepend(art);}
    const heading=document.querySelector('main h1');
    if(heading&&!document.body.matches('.admin-app,.admin-login-page'))heading.before(trigger('national-edition newyear-edition',champagne()+'<span>La mulți ani, '+number+'! <b>·</b> Un nou început</span>'));
    const menuHead=document.querySelector('.next-mobile-menu__head,.cms-sheet-head');
    if(menuHead)menuHead.after(trigger('national-menu-edition newyear-menu-edition',champagne()+'<span>Un an plin de posibilități.<small>Împreună în '+number+'.</small></span>'));
    document.querySelectorAll('.next-footer').forEach(footer=>{
      const decor=node('div','newyear-footer-decor','<span class="newyear-footer-toast">'+champagne()+'</span><span class="newyear-footer-year">'+number+'</span>');decor.setAttribute('aria-hidden','true');footer.prepend(decor);
    });
    dialog=node('dialog','national-dialog newyear-dialog');dialog.id='national-day-info';dialog.setAttribute('aria-labelledby','newyear-title');
    dialog.innerHTML='<div class="national-dialog-grip" aria-hidden="true"><span></span></div><button class="national-close" type="button" aria-label="Închide informațiile">'+cross+'</button>'+
      '<div class="national-dialog-art newyear-dialog-art" aria-hidden="true">'+firework(1)+'<span class="newyear-dialog-year">'+number+'<small>UN NOU ÎNCEPUT</small></span><span class="newyear-dialog-toast">'+champagne()+'</span></div>'+
      '<div class="national-dialog-copy"><span class="national-eyebrow">EDIȚIA CAB-IT DE ANUL NOU</span><h2 id="newyear-title" tabindex="-1">La mulți ani, '+number+'!<br><em>Idei noi. Posibilități noi.</em></h2><p>Un toast pentru proiectele care prind viață, colaborările frumoase și fiecare pas înainte. Îți dorim un an cu bucurie, inspirație și reușite!</p><div class="newyear-wish"><span aria-hidden="true">✦</span><p>Să construim lucruri frumoase.<small>Cu drag, echipa CAB-IT.</small></p></div><div class="national-motion"><span>Animațiile temei<small>Artificii și pahare care ciocnesc.</small></span><button type="button" role="switch" aria-label="Animațiile temei" aria-checked="'+(!paused)+'"><i></i></button></div></div>';
    bindDialog();updateNewYear(last);
  }
  function apply(value) {
    if (!['standard', 'national-day', 'christmas', 'new-year'].includes(value?.mode)) return;
    last = value;
    if (mountedMode !== value.mode) {
      if(value.mode!=='christmas')document.querySelectorAll('[data-server-winter]').forEach(n=>n.remove());
      cleanup(); mountedMode = value.mode; root.dataset.displayMode = value.mode;
      if (value.mode !== 'standard') loadStyle('national-day');
      loadStyle(value.mode);
      document.querySelector('[data-edition-space]')?.remove();
      if (value.mode === 'national-day') mount();
      else if (value.mode === 'christmas') mountChristmas();
      else if (value.mode === 'new-year') mountNewYear();
    }
    if (value.mode === 'new-year') updateNewYear(value);
    window.dispatchEvent(new CustomEvent('cabit:display-mode', {detail: {mode: value.mode, label: value.label}}));
  }
  function arm() {
    clearTimeout(timer); let delay = 60000;
    if (last?.next_change) delay = Math.min(delay, Math.max(1000, (last.next_change - last.server_time) * 1000));
    timer = setTimeout(update, delay);
  }
  async function update() {
    clearTimeout(timer); if (document.hidden) return;
    const version = ++request, controller = new AbortController(), timeout = setTimeout(() => controller.abort(), 8000);
    try { const r = await fetch(new URL('display-mode.php', base), {cache:'no-store', credentials:'omit', signal:controller.signal}); if (!r.ok) throw Error(); const value = await r.json(); if (version === request) apply(value); }
    catch (_) { if (version === request && (!last || last.until && last.until * 1000 <= Date.now())) apply({mode:'standard'}); }
    finally { clearTimeout(timeout); if (version === request) arm(); }
  }
  window.addEventListener('cabit:display-mode-saved', e => { ++request; apply(e.detail); arm(); });
  reduce.addEventListener('change', syncGoogleLogos);
  document.addEventListener('visibilitychange', () => {root.classList.toggle('season-page-hidden',document.hidden);update();});
  const initialMode = document.querySelector('#cabit-public-mode');
  if (initialMode) {
    try { apply(JSON.parse(initialMode.textContent)); } catch (_) {}
  }
  if (last) arm(); else update();
})();
