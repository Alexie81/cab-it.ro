const showcase = document.querySelector('[data-hero-showcase]');

if (showcase) {
  const track = showcase.querySelector('.hero-showcase__track');
  const slides = Array.from(track.children);
  const controls = showcase.querySelector('.hero-showcase__controls');
  const dots = controls.querySelectorAll('.hero-showcase__dots i');
  const status = controls.querySelector('[data-hero-slide-status]');
  const rotationButton = controls.querySelector('[data-hero-rotation]');
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const queries = [
    ['creare website București', 'site-ul-tau.example'],
    ['servicii web design București', 'brandul-tau.example'],
    ['creare magazin online', 'magazinul-tau.example'],
  ];
  const searchQuery = track.querySelector('[data-search-query]');
  const searchDomain = track.querySelector('[data-search-domain]');
  const rotationDelay = 6000;
  let currentSlide = 0;
  let currentSearch = 0;
  let requestedSlide = null;
  let rotationEnabled = !motion.matches;
  let inView = !('IntersectionObserver' in window);
  let hovered = false;
  let touched = false;
  let keyboardFocus = false;
  let scrollTimer;
  let rotationTimer;

  function scheduleRotation() {
    window.clearTimeout(rotationTimer);
    if (!rotationEnabled || !inView || document.hidden || hovered || touched || keyboardFocus || scrollTimer) return;

    rotationTimer = window.setTimeout(() => moveSlide(1, false), rotationDelay);
  }

  function updateRotationButton() {
    rotationButton.dataset.rotation = rotationEnabled ? 'playing' : 'paused';
    rotationButton.setAttribute('aria-label', rotationEnabled ? 'Pune pe pauză rotația automată' : 'Pornește rotația automată');
    scheduleRotation();
  }

  function updateSlide() {
    scrollTimer = undefined;
    requestedSlide = null;
    if (track.clientWidth) {
      const slideIndex = Math.max(0, Math.min(slides.length - 1, Math.round(track.scrollLeft / track.clientWidth)));
      if (slideIndex !== currentSlide) {
        slides[currentSlide].classList.remove('is-current');
        dots[currentSlide].classList.remove('is-current');
        currentSlide = slideIndex;
        if (currentSlide === 0) {
          currentSearch = (currentSearch + 1) % queries.length;
          [searchQuery.textContent, searchDomain.textContent] = queries[currentSearch];
        }
        slides[currentSlide].classList.add('is-current');
        dots[currentSlide].classList.add('is-current');
        status.textContent = slides[currentSlide].getAttribute('aria-label');
      }
    }
    scheduleRotation();
  }

  function waitForScroll() {
    window.clearTimeout(rotationTimer);
    window.clearTimeout(scrollTimer);
    scrollTimer = window.setTimeout(updateSlide, 100);
  }

  function moveSlide(direction, manual = true) {
    requestedSlide = ((requestedSlide ?? currentSlide) + direction + slides.length) % slides.length;
    status.setAttribute('aria-live', manual ? 'polite' : 'off');
    track.scrollTo({ left: requestedSlide * track.clientWidth });
    waitForScroll();
  }

  controls.querySelector('[data-hero-previous]').addEventListener('click', () => moveSlide(-1));
  controls.querySelector('[data-hero-next]').addEventListener('click', () => moveSlide(1));
  rotationButton.addEventListener('click', () => {
    rotationEnabled = !rotationEnabled;
    keyboardFocus = false;
    updateRotationButton();
  });
  showcase.addEventListener('pointerenter', event => {
    if (event.pointerType !== 'mouse') return;
    hovered = true;
    scheduleRotation();
  });
  showcase.addEventListener('pointerleave', () => {
    hovered = false;
    scheduleRotation();
  });
  showcase.addEventListener('focusin', event => {
    keyboardFocus = event.target.matches(':focus-visible');
    scheduleRotation();
  });
  showcase.addEventListener('focusout', event => {
    if (showcase.contains(event.relatedTarget)) return;
    keyboardFocus = false;
    scheduleRotation();
  });
  track.addEventListener('touchstart', () => {
    touched = true;
    status.setAttribute('aria-live', 'polite');
    scheduleRotation();
  }, { passive: true });
  for (const eventName of ['touchend', 'touchcancel']) {
    track.addEventListener(eventName, event => {
      touched = event.touches.length > 0;
      scheduleRotation();
    }, { passive: true });
  }
  track.addEventListener('scroll', waitForScroll, { passive: true });
  track.addEventListener('keydown', event => {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    event.preventDefault();
    moveSlide(event.key === 'ArrowLeft' ? -1 : 1);
  });
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(([entry]) => {
      inView = entry.isIntersecting;
      scheduleRotation();
    }, { threshold: .25 }).observe(showcase);
  }
  document.addEventListener('visibilitychange', scheduleRotation);
  motion.addEventListener('change', event => {
    if (!event.matches) return;
    rotationEnabled = false;
    updateRotationButton();
  });
  controls.hidden = false;
  updateRotationButton();
}
