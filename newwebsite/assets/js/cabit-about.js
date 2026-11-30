(() => {
  const section = document.querySelector('.about-studio');
  if (!section) return;
  const motion = window.matchMedia('(prefers-reduced-motion: no-preference)');
  if ('IntersectionObserver' in window && motion.matches) {
    const observer = new IntersectionObserver(entries => {
      for (const entry of entries) {
        if (entry.isIntersecting) {
          entry.target.classList.add('about-enter');
          observer.unobserve(entry.target);
        }
      }
    }, { threshold: 0.12 });
    section.querySelectorAll('[data-about-enter], .about-story, .about-tech-group img').forEach(element => observer.observe(element));
  }

  const track = section.querySelector('#about-gallery');
  const nav = section.querySelector('.about-gallery-nav');
  if (!track || !nav) return;

  const cards = Array.from(track.querySelectorAll('.about-project'));
  if (!cards.length) return;
  const [previous, next] = nav.querySelectorAll('button');
  const status = section.querySelector('.about-gallery-status');
  const compact = window.matchMedia('(max-width: 680px)');
  const frame = track.closest('.about-gallery-frame');
  let first = 0;

  function render(requested) {
    const count = Math.min(cards.length, compact.matches ? 1 : 2);
    const start = Math.max(0, Math.min(requested, cards.length - count));
    const direction = Math.sign(start - first);
    first = start;
    cards.forEach((card, index) => {
      const visible = index >= start && index < start + count;
      const entering = visible && card.hidden;
      if (!visible && card.contains(document.activeElement)) track.focus({ preventScroll: true });
      card.hidden = !visible;
      if (entering && direction && motion.matches && card.animate) {
        card.animate([{ opacity: .65, transform: 'scale(.985)' }, { opacity: 1, transform: 'none' }], {
          duration: 230, easing: 'cubic-bezier(.2,.8,.2,1)'
        });
      }
    });
    const multiplePages = cards.length > count;
    nav.hidden = !multiplePages;
    frame.classList.toggle('is-paged', multiplePages);
    previous.setAttribute('aria-disabled', String(start === 0));
    next.setAttribute('aria-disabled', String(start + count === cards.length));
    const range = count === 1 ? String(start + 1) : (start + 1) + '–' + (start + count);
    const label = multiplePages ? range + ' din ' + cards.length : '';
    if (status.textContent !== label) status.textContent = label;
  }

  previous.addEventListener('click', () => render(first - 1));
  next.addEventListener('click', () => render(first + 1));
  frame.addEventListener('keydown', event => {
    if (event.altKey || event.ctrlKey || event.metaKey || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
    event.preventDefault();
    render(first + (event.key === 'ArrowLeft' ? -1 : 1));
  });

  let origin;
  track.addEventListener('touchstart', event => {
    origin = event.touches.length === 1 ? event.touches[0] : null;
  }, { passive: true });
  track.addEventListener('touchcancel', () => { origin = null; });
  track.addEventListener('touchend', event => {
    if (!origin) return;
    const last = event.changedTouches[0];
    const dx = last.clientX - origin.clientX;
    const dy = last.clientY - origin.clientY;
    origin = null;
    if (Math.abs(dx) < 44 || Math.abs(dx) <= Math.abs(dy) * 1.4) return;
    if (event.cancelable) event.preventDefault();
    render(first + (dx < 0 ? 1 : -1));
  }, { passive: false });
  compact.addEventListener('change', () => render(first));
  render(first);
})();
