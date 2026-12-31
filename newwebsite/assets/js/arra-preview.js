// The preview is local. Its two displays share one clock, including pauses.
(() => {
  const demo = document.querySelector('.arra-demo');
  if (!demo || !demo.animate) return;
  const reduce = matchMedia('(prefers-reduced-motion: reduce)');
  const controls = demo.querySelector('.arra-controls');
  const toggle = controls.querySelector('.arra-play');
  const step = demo.querySelector('.arra-step');
  const buttons = [...controls.querySelectorAll('[data-show]')];
  let visible = !('IntersectionObserver' in window);
  let paused = reduce.matches;
  let clock;

  function sync() {
    const running = visible && !paused && !document.hidden;
    demo.classList.toggle('is-paused', !running);
    toggle.setAttribute('aria-label', (paused ? 'Pornește' : 'Oprește') + ' animația ARRA Events');
    toggle.classList.toggle('is-stopped', paused);
    if (clock) running ? clock.play() : clock.pause();
  }

  function show(frame, intro = false, manual = false) {
    clock?.cancel();
    demo.classList.toggle('is-returning', manual && intro);
    demo.classList.toggle('is-opening', intro);
    demo.dataset.frame = frame;
    step.setAttribute('aria-label', frame === 'home' ? 'Deschide galeria ARRA Events' : 'Revino la pagina de start ARRA Events');
    buttons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.show === frame)));
    const progress = controls.querySelector('[aria-pressed="true"] span');
    clock = progress.animate([{ transform: 'scaleX(.06)' }, { transform: 'scaleX(1)' }], {
      duration: 4200, delay: intro ? 1800 : 0, fill: 'both'
    });
    clock.onfinish = () => show(frame === 'home' ? 'decor' : 'home', frame === 'decor' && !reduce.matches);
    sync();
  }

  function select(frame) {
    paused = true;
    show(frame, frame === 'home' && demo.dataset.frame === 'decor' && !reduce.matches, true);
  }
  buttons.forEach(button => button.addEventListener('click', () => select(button.dataset.show)));
  step.addEventListener('click', () => select(demo.dataset.frame === 'home' ? 'decor' : 'home'));
  toggle.addEventListener('click', () => {
    paused = !paused;
    sync();
  });
  document.addEventListener('visibilitychange', sync);
  reduce.addEventListener('change', () => {
    paused = reduce.matches;
    show(demo.dataset.frame);
  });
  if ('IntersectionObserver' in window) {
    // Keep the mockups clear of the duplicate floating contact bar.
    const sticky = document.querySelector('.web-sticky-actions');
    if (sticky) {
      new IntersectionObserver(([entry]) => {
        sticky.classList.toggle('web-hero-visible', entry.isIntersecting);
      }, { rootMargin: '-90px 0px 0px' }).observe(document.querySelector('.web-intro-contact'));
    }
    new IntersectionObserver(([entry]) => {
      visible = entry.isIntersecting && entry.intersectionRatio >= .2;
      sync();
    }, { threshold: [0, .2] }).observe(demo);
  }
  // Manual controls remain usable with reduced motion. A failed gallery leaves the home screenshot.
  const images = [...demo.querySelectorAll('img')];
  const load = src => {
    const img = new Image();
    img.src = src;
    return img.decode();
  };
  if (!paused) demo.classList.add('is-opening', 'is-paused');
  const intro = paused ? [] : ['wide', 'phone'].map(size =>
    load('/assets/img/case-studies/arra-' + size + '-intro.webp'));
  Promise.all([...images.map(img => img.decode()), ...intro]).then(() => {
    step.hidden = false;
    controls.hidden = false;
    show('home', !paused && !!intro.length);
  }).catch(() => demo.classList.remove('is-opening'));
})();
