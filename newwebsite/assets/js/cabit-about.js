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
  const cards = Array.from(track.children);
  const [previous, next] = nav.querySelectorAll('button');
  const status = nav.querySelector('.about-gallery-status');
  const positions = () => cards.map(card => card.getBoundingClientRect().left - track.getBoundingClientRect().left + track.scrollLeft);
  function update() {
    const left = track.scrollLeft;
    const visible = positions().map((x,i) => x + cards[i].offsetWidth / 2 >= left && x + cards[i].offsetWidth / 2 < left + track.clientWidth);
    const start = visible.indexOf(true) + 1;
    const end = visible.lastIndexOf(true) + 1;
    const label = (start === end ? start : start + '–' + end) + ' din ' + cards.length;
    if (start && status.textContent !== label) status.textContent = label;
    previous.disabled = left <= 2;
    next.disabled = left + track.clientWidth >= track.scrollWidth - 2;
    nav.hidden = track.scrollWidth <= track.clientWidth + 2;
  }
  function move(direction) {
    const positionsInTrack = positions();
    const left = track.scrollLeft;
    const dest = direction < 0
      ? positionsInTrack.filter(x => x < left - 4).pop() ?? 0
      : positionsInTrack.find(x => x > left + 4) ?? track.scrollWidth;
    track.scrollTo({ left: dest, behavior: motion.matches ? 'smooth' : 'auto' });
  }
  previous.addEventListener('click', () => move(-1));
  next.addEventListener('click', () => move(1));
  track.addEventListener('keydown', event => {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    event.preventDefault();
    move(event.key === 'ArrowLeft' ? -1 : 1);
  });
  let frame = 0;
  track.addEventListener('scroll', () => {
    if (!frame) frame = requestAnimationFrame(() => { frame = 0; update(); });
  }, { passive: true });
  if ('ResizeObserver' in window) new ResizeObserver(update).observe(track);
  else window.addEventListener('resize', update);
  update();
})();
