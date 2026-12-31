const showcase = document.querySelector('[data-hero-showcase]');

// Resume decorative loops just before the section enters the viewport.
if ('IntersectionObserver' in window) {
  const decorations = new IntersectionObserver(entries => {
    for (const entry of entries) {
      entry.target.classList.toggle('is-outside-viewport', !entry.isIntersecting);
    }
  }, { rootMargin: '250px 0px' });
  document.querySelectorAll('.audit-delivery, .testimonial-section, .contact-section')
    .forEach(element => decorations.observe(element));
}

if (showcase) {
  const track = showcase.querySelector('.hero-showcase__track');
  const slides = Array.from(track.children);
  const controls = showcase.querySelector('.hero-showcase__controls');
  const dots = controls.querySelectorAll('.hero-showcase__dots i');
  const status = controls.querySelector('[data-hero-slide-status]');
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const results = [
    { query: 'creare magazin online', title: 'Creare magazin online | CAB-IT Expert', description: 'Magazine online cu produse, plăți și livrare. Vezi cum lucrăm și ce include proiectul.' },
    { query: 'creare website București', title: 'Creare website în București | CAB-IT Expert', description: 'Website-uri de prezentare pentru firme. Descoperă proiectele, etapele de lucru și opțiunile de lansare.' },
    { query: 'servicii web design București', title: 'Web design pentru firme | CAB-IT Expert', description: 'Design adaptat afacerii tale, de la prima schiță până la pagina pe care o văd clienții pe telefon.' },
  ];
  const searchQuery = track.querySelector('[data-search-query]');
  const resultTitle = track.querySelector('[data-result-title]');
  const resultDescription = track.querySelector('[data-result-description]');
  let typingTimer;
  let deleting = false;
  let length = 0;
  const rotationDelay = 6000;
  let currentSlide = 0;
  let currentSearch = 0;
  let requestedSlide = null;
  let inView = !('IntersectionObserver' in window);
  let hovered = false;
  let touched = false;
  let keyboardFocus = false;
  let scrollTimer;
  let rotationTimer;

  function typeSearch() {
    const result = results[currentSearch];
    length = Math.max(0, Math.min(result.query.length, length + (deleting ? -1 : 1)));
    searchQuery.textContent = result.query.slice(0, length);
    let delay = deleting ? 38 : 82;
    if (length === result.query.length) {
      resultTitle.textContent = result.title;
      resultDescription.textContent = result.description;
      deleting = true;
      delay = 1450;
    } else if (length === 0) {
      currentSearch = (currentSearch + 1) % results.length;
      deleting = false;
      delay = 220;
    }
    typingTimer = window.setTimeout(typeSearch, delay);
  }

  function syncTyping() {
    window.clearTimeout(typingTimer);
    if (!resultTitle || !resultDescription) return;
    if (motion.matches) {
      const result = results[currentSearch];
      searchQuery.textContent = result.query;
      resultTitle.textContent = result.title;
      resultDescription.textContent = result.description;
      length = result.query.length;
      deleting = true;
      return;
    }
    if (inView && !document.hidden && currentSlide === 0) typeSearch();
  }

  function scheduleRotation() {
    window.clearTimeout(rotationTimer);
    if (motion.matches || !inView || document.hidden || hovered || touched || keyboardFocus || scrollTimer) return;

    rotationTimer = window.setTimeout(() => moveSlide(1, false), rotationDelay);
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
        syncTyping();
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
      syncTyping();
      scheduleRotation();
    }, { threshold: .25 }).observe(showcase);
  }
  document.addEventListener('visibilitychange', scheduleRotation);
  motion.addEventListener('change', scheduleRotation);
  document.addEventListener('visibilitychange', syncTyping);
  motion.addEventListener('change', syncTyping);
  syncTyping();
  controls.hidden = false;
  scheduleRotation();
}
/* Each dot selects one reachable viewport, including the final partial group. */
document.querySelectorAll('[data-reader-controls]').forEach(controls => {
  const section = controls.closest('section');
  const track = section.querySelector('.news-track, [data-testimonial-track], [data-home-articles], [data-home-projects]');
  const cards = Array.from(track.children);
  const dots = controls.querySelector('[data-carousel-dots]');
  const prev = controls.querySelector('[data-carousel-prev]');
  const next = controls.querySelector('[data-carousel-next]');
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let offsets = [];
  let indicatorsFrame = 0;
  let centers = [];
  let active = 0;
  let timer;

  function select(index) {
    if (index < 0 || index >= offsets.length) return;
    track.scrollTo({ left: offsets[index], behavior: motion.matches ? 'instant' : 'smooth' });
  }

  function paintIndicator() {
    if (centers.length < 2 || centers.length !== offsets.length) return;
    const x = Math.min(offsets[offsets.length - 1], Math.max(0, track.scrollLeft));
    const i = Math.max(1, offsets.findIndex(offset => offset >= x));
    const fraction = (x - offsets[i - 1]) / (offsets[i] - offsets[i - 1]);
    const center = centers[i - 1] + fraction * (centers[i] - centers[i - 1]);
    dots.style.setProperty('--dot-center', center + 'px');
  }

  function sync() {
    active = offsets.reduce((best, x, i) =>
      Math.abs(x - track.scrollLeft) < Math.abs(offsets[best] - track.scrollLeft) ? i : best, 0);
    prev.disabled = active === 0;
    next.disabled = active === offsets.length - 1;
    Array.from(dots.children).forEach((button, i) => button.setAttribute('aria-current', i === active ? 'page' : 'false'));
  }

  function measure() {
    if (!cards.length) return;
    const start = cards[0].getBoundingClientRect().left;
    const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
    const perPage = Math.max(1, Math.round((track.clientWidth + gap) / (cards[0].getBoundingClientRect().width + gap)));
    const end = Math.max(0, track.scrollWidth - track.clientWidth);
    offsets = [];
    for (let i = 0; i < cards.length; i += perPage) {
      const x = Math.min(end, cards[i].getBoundingClientRect().left - start);
      if (!offsets.length || x > offsets[offsets.length - 1] + 1) offsets.push(x);
    }
    if (offsets.length !== dots.childElementCount) {
      dots.replaceChildren(...offsets.map((_, i) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.setAttribute('aria-label', 'Pagina ' + (i + 1) + ' din ' + offsets.length);
        button.addEventListener('click', () => select(i));
        return button;
      }));
    }
    controls.hidden = offsets.length < 2;
    // All tracks write first, then read the finished indicator layout together.
    if (!indicatorsFrame) indicatorsFrame=requestAnimationFrame(measureIndicators);
  }

  function measureIndicators() {
    indicatorsFrame=0;
    const left = dots.getBoundingClientRect().left;
    centers = Array.from(dots.children, button => {
      const box = button.getBoundingClientRect();
      return box.left - left + box.width / 2;
    });
    dots.classList.toggle('has-slider', offsets.length > 1);
    paintIndicator();
    sync();
  }

  prev.addEventListener('click', () => select(active - 1));
  next.addEventListener('click', () => select(active + 1));
  track.addEventListener('scroll', () => {
    paintIndicator();
    window.clearTimeout(timer);
    timer = window.setTimeout(sync, 55);
  }, { passive: true });
  section.addEventListener('keydown', event => {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    event.preventDefault();
    select(active + (event.key === 'ArrowLeft' ? -1 : 1));
  });
  if ('ResizeObserver' in window) {
    const resize = new ResizeObserver(measure);
    if ('IntersectionObserver' in window) {
      const near = new IntersectionObserver(entries => {
        if (!entries.some(entry => entry.isIntersecting)) return;
        resize.observe(track);
        near.disconnect();
      }, {rootMargin:'800px 0px'});
      near.observe(track);
    } else resize.observe(track);
  } else {
    measure();
    window.addEventListener('resize', measure);
  }
});

// The review shares the same dismissal path for the close button, backdrop and sheet gesture.
const reviewDialog = document.querySelector('.testimonial-modal__dialog');
if (reviewDialog) {
  const grip = document.createElement('button');
  grip.type = 'button';
  grip.className = 'review-grabber';
  grip.setAttribute('aria-label', 'Închide recenzia');
  grip.setAttribute('data-testimonial-close', '');
  reviewDialog.prepend(grip);
  let pointer = null;
  let startY = 0;
  let distance = 0;
  let moved = false;
  grip.addEventListener('pointerdown', event => {
    if (!event.isPrimary || event.button !== 0) return;
    pointer = event.pointerId;
    startY = event.clientY;
    distance = 0;
    moved = false;
    grip.setPointerCapture(pointer);
    reviewDialog.classList.add('is-dragging');
  });
  grip.addEventListener('pointermove', event => {
    if (event.pointerId !== pointer) return;
    distance = Math.max(0, event.clientY - startY);
    moved ||= distance > 5;
    reviewDialog.style.setProperty('--sheet-drag', distance + 'px');
  });
  function finishReviewDrag(event) {
    if (event.pointerId !== pointer) return;
    pointer = null;
    const dismiss = event.type === 'pointerup' && distance >= Math.min(72, reviewDialog.offsetHeight * .2);
    reviewDialog.classList.remove('is-dragging');
    if (dismiss) reviewDialog.querySelector('.testimonial-modal__close').click();
    reviewDialog.style.removeProperty('--sheet-drag');
  }
  grip.addEventListener('pointerup', finishReviewDrag);
  grip.addEventListener('pointercancel', finishReviewDrag);
  grip.addEventListener('lostpointercapture', finishReviewDrag);
  grip.addEventListener('click', event => {
    if (moved && event.detail !== 0) { event.stopPropagation(); moved = false; }
  });
  reviewDialog.addEventListener('keydown', event => {
    if (event.key !== 'Tab') return;
    const close = reviewDialog.querySelector('.testimonial-modal__close');
    const first = grip.offsetWidth ? grip : close;
    if (event.shiftKey && document.activeElement === first) {event.preventDefault(); close.focus();}
    else if (!event.shiftKey && document.activeElement === close) {event.preventDefault(); first.focus();}
  });
}
