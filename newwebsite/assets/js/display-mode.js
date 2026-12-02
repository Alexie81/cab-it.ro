/* Shared seasonal presentation. The server remains the source of the active mode. */
(() => {
  'use strict';
  if (window.__cabitDisplayMode) return;
  window.__cabitDisplayMode = true;
  const root = document.documentElement, base = new URL('../../', document.currentScript.src);
  const reduce = matchMedia('(prefers-reduced-motion: reduce)');
  let timer, last, dialog, origin, closing = false, animation, request = 0, paused = false;
  try { paused = localStorage.getItem('cabit-season-motion') === 'off'; } catch (_) {}
  root.dataset.seasonMotion = paused ? 'off' : 'on';
  const style = document.createElement('link');
  style.rel = 'stylesheet'; style.href = new URL('assets/css/national-day.css?v=20261202-flags2', base).href;
  document.head.append(style);
  const flag = '<span class="national-flag" aria-hidden="true"><i></i><i></i><i></i></span>';
  const cross = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17"/></svg>';
  function node(tag, name, html) { const el = document.createElement(tag); el.className = name; el.dataset.nationalUi = ''; if (html) el.innerHTML = html; return el; }
  function trigger(name, html) {
    const button = node('button', name, html); button.type = 'button';
    button.setAttribute('aria-label', '1 Decembrie · Despre Ziua Națională'); button.setAttribute('aria-haspopup', 'dialog');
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
    dialog = node('dialog', 'national-dialog'); dialog.id = 'national-day-info'; dialog.setAttribute('aria-labelledby', 'national-title');
    dialog.innerHTML = '<div class="national-dialog-grip" aria-hidden="true"><span></span></div><button class="national-close" type="button" aria-label="Închide informațiile">'+cross+'</button>'+
      '<div class="national-dialog-art" aria-hidden="true"><span class="national-art-ring"></span><span class="national-art-date">01<small>DECEMBRIE</small></span><div class="national-art-flag">'+flag+'</div><span class="national-art-spark">✦</span></div>'+
      '<div class="national-dialog-copy"><span class="national-eyebrow">ZIUA NAȚIONALĂ A ROMÂNIEI</span><h2 id="national-title" tabindex="-1">Trei culori.<br><em>O singură sărbătoare.</em></h2>'+
      '<p>La 1 Decembrie sărbătorim Ziua Națională a României. Data amintește de Adunarea de la Alba Iulia din 1918 și de hotărârea de unire cu România.</p>'+
      '<div class="national-facts"><span><b>1918</b>Alba Iulia</span><span><b>1 Decembrie</b>Ziua Națională</span></div>'+
      '<p class="national-wish">La mulți ani, România! <span>Cu drag, echipa CAB-IT.</span></p>'+
      '<a class="national-history" href="https://www.politiadefrontiera.ro/ro/main/i-1-decembrie--ziua-nationala-a-romaniei-39022.html" target="_blank" rel="noopener noreferrer">Descoperă povestea zilei <span>· Sursă oficială</span></a>'+
      '<div class="national-motion"><span>Animațiile temei<small>Poți păstra doar culorile.</small></span><button type="button" role="switch" aria-label="Animațiile temei" aria-checked="'+(!paused)+'"><i></i></button></div></div>';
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
    dialog.querySelector('[role=switch]').addEventListener('click', e => { paused = !paused; root.dataset.seasonMotion = paused ? 'off' : 'on'; e.currentTarget.setAttribute('aria-checked', String(!paused)); try { localStorage.setItem('cabit-season-motion', paused ? 'off' : 'on'); } catch (_) {} });
  }
  function apply(value) {
    if (!['standard', 'national-day', 'christmas', 'new-year'].includes(value?.mode)) return;
    last = value; root.dataset.displayMode = value.mode;
    if (value.mode === 'national-day') mount();
    else {
      close(true);
      document.querySelectorAll('.national-footer-logo').forEach(wrap => { const logo = wrap.querySelector('img'); if (logo) wrap.before(logo); });
      document.querySelectorAll('[data-national-ui]').forEach(el => el.remove()); dialog = null;
    }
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
  document.addEventListener('visibilitychange', update);
  update();
})();
