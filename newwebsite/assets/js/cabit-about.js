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

  const viewport = section.querySelector('#about-gallery');
  const nav = section.querySelector('.about-gallery-nav');
  const pagination = section.querySelector('.about-gallery-pagination');
  if (!viewport || !nav || !pagination) return;

  const track = viewport.querySelector('.about-projects');
  const cards = Array.from(track.querySelectorAll('.about-project'));
  if (!cards.length) return;
  const [previous, next] = nav.querySelectorAll('button');
  const status = pagination.querySelector('.about-gallery-status');
  const dots = pagination.querySelector('.about-gallery-dots');
  const compact = window.matchMedia('(max-width: 680px)');
  const frame = viewport.closest('.about-gallery-frame');
  let first = 0;
  const buttons = cards.map((card, index) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.setAttribute('aria-controls', viewport.id);
    button.setAttribute('aria-label', 'Începe cu ' + card.querySelector('h3').textContent);
    button.addEventListener('click', () => render(index));
    dots.append(button);
    return button;
  });

  function render(requested) {
    const count = Math.min(cards.length, compact.matches ? 1 : 2);
    const last = cards.length - count;
    first = Math.max(0, Math.min(requested, last));
    frame.classList.toggle('is-paged', last > 0);
    nav.hidden = pagination.hidden = last === 0;
    track.style.setProperty('--visible-cards', count);
    track.style.setProperty('--first-project', first);
    dots.style.setProperty('--first-project', first);
    cards.forEach((card, index) => {
      const offscreen = index < first || index >= first + count;
      if (offscreen && card.contains(document.activeElement)) viewport.focus({ preventScroll: true });
      card.inert = offscreen;
    });
    buttons.forEach((button, index) => {
      if (index > last && button === document.activeElement) buttons[first].focus({ preventScroll: true });
      button.hidden = index > last;
      button.setAttribute('aria-current', index === first ? 'page' : 'false');
    });
    previous.setAttribute('aria-disabled', String(first === 0));
    next.setAttribute('aria-disabled', String(first === last));
    const range = count === 1 ? String(first + 1) : (first + 1) + '–' + (first + count);
    const label = range + ' din ' + cards.length;
    if (status.textContent !== label) status.textContent = label;
  }

  previous.addEventListener('click', () => render(first - 1));
  next.addEventListener('click', () => render(first + 1));
  function onArrowKey(event) {
    if (event.altKey || event.ctrlKey || event.metaKey || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
    event.preventDefault();
    render(first + (event.key === 'ArrowLeft' ? -1 : 1));
    if (dots.contains(event.target)) buttons[first].focus({ preventScroll: true });
  }
  frame.addEventListener('keydown', onArrowKey);
  dots.addEventListener('keydown', onArrowKey);

  let origin;
  viewport.addEventListener('touchstart', event => {
    origin = event.touches.length === 1 ? event.touches[0] : null;
  }, { passive: true });
  viewport.addEventListener('touchcancel', () => { origin = null; });
  viewport.addEventListener('touchend', event => {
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
