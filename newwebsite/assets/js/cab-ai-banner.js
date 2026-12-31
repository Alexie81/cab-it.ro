(() => {
  'use strict';
  const banner = document.getElementById('cab-ai');
  if (!banner) return;

  const slides = [...banner.querySelectorAll('.cabai-slide')];
  const controls = banner.querySelector('.cabai-controls');
  const choices = [...controls.querySelectorAll('button[aria-controls]')];
  if (!slides.length || choices.length !== slides.length) return;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  let current = 0, visible = false, paused = false, hovering = false;
  // The opening frame already shows the answer. Later examples include typing time.
  let delay = 2700;
  let timer, touch;

  function schedule() {
    clearTimeout(timer);
    const run = visible && !document.hidden && !paused && !hovering &&
      !reduced.matches && !banner.contains(document.activeElement);
    banner.classList.toggle('is-running', run);
    if (run) timer = setTimeout(() => select(current + 1, false), delay);
  }

  function select(index, manual = true) {
    const next = (index + slides.length) % slides.length;
    if (manual) paused = true;
    if (next !== current) {
      const previous = slides[current];
      delay = 5000;
      const moveFocus = previous.contains(document.activeElement);
      previous.classList.remove('cabai-in');
      previous.classList.toggle('cabai-out', !reduced.matches);
      previous.inert = true;
      previous.setAttribute('aria-hidden', 'true');
      current = next;
      const active = slides[current];
      active.removeAttribute('aria-hidden');
      active.inert = false;
      active.classList.remove('cabai-out');
      active.classList.add('cabai-in');
      choices.forEach((button, i) => button.setAttribute('aria-pressed', String(i === current)));
      if (moveFocus) active.querySelector('a').focus({ preventScroll: true });
    }
    schedule();
  }

  slides.forEach(slide => slide.addEventListener('animationend', event => {
    if (event.animationName === 'cabai-out') slide.classList.remove('cabai-out');
  }));
  controls.hidden = false;
  choices.forEach((button, i) => button.addEventListener('click', () => select(i)));
  banner.addEventListener('keydown', event => {
    if (event.altKey || event.ctrlKey || event.metaKey) return;
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
      event.preventDefault();
      select(current + (event.key === 'ArrowRight' ? 1 : -1));
      if (choices.includes(event.target)) choices[current].focus({ preventScroll: true });
    }
  });
  banner.addEventListener('pointerdown', event => {
    touch = event.isPrimary && event.pointerType === 'touch' && !event.target.closest('a,button')
      ? { id: event.pointerId, x: event.clientX, y: event.clientY } : null;
  });
  banner.addEventListener('pointercancel', () => { touch = null; });
  banner.addEventListener('pointerup', event => {
    if (touch?.id !== event.pointerId) return;
    const dx = event.clientX - touch.x, dy = event.clientY - touch.y;
    touch = null;
    if (Math.abs(dx) >= 40 && Math.abs(dx) > Math.abs(dy) * 1.5) select(current + (dx < 0 ? 1 : -1));
  });

  banner.addEventListener('pointerenter', event => { hovering = event.pointerType === 'mouse'; schedule(); });
  banner.addEventListener('pointerleave', () => { hovering = false; schedule(); });
  banner.addEventListener('focusin', schedule);
  banner.addEventListener('focusout', () => requestAnimationFrame(schedule));
  document.addEventListener('visibilitychange', schedule);
  reduced.addEventListener('change', () => {
    slides.forEach(slide => slide.classList.remove('cabai-in', 'cabai-out'));
    schedule();
  });
  // Only rotate while the banner is on screen.
  if (!('IntersectionObserver' in window)) return;
  const observer = new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    schedule();
  });
  observer.observe(banner);
})();
