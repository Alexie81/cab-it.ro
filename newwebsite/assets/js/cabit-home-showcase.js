const showcase = document.querySelector('[data-hero-showcase]');

if (showcase) {
  const track = showcase.querySelector('.hero-showcase__track');
  const slides = Array.from(track.children);
  const controls = showcase.querySelector('.hero-showcase__controls');
  const dots = controls.querySelectorAll('.hero-showcase__dots i');
  const status = controls.querySelector('[data-hero-slide-status]');
  let currentSlide = 0;
  let scrollTimer;

  function updateSlide() {
    const slideIndex = Math.min(slides.length - 1, Math.round(track.scrollLeft / track.clientWidth));
    if (!Number.isFinite(slideIndex) || slideIndex === currentSlide) return;

    slides[currentSlide].classList.remove('is-current');
    dots[currentSlide].classList.remove('is-current');
    currentSlide = slideIndex;
    slides[currentSlide].classList.add('is-current');
    dots[currentSlide].classList.add('is-current');
    status.textContent = slides[currentSlide].getAttribute('aria-label');
  }

  function moveSlide(direction) {
    const nextIndex = (currentSlide + direction + slides.length) % slides.length;
    track.scrollTo({ left: nextIndex * track.clientWidth });
  }

  controls.querySelector('[data-hero-previous]').addEventListener('click', () => moveSlide(-1));
  controls.querySelector('[data-hero-next]').addEventListener('click', () => moveSlide(1));
  track.addEventListener('scroll', () => {
    window.clearTimeout(scrollTimer);
    scrollTimer = window.setTimeout(updateSlide, 90);
  }, { passive: true });
  track.addEventListener('keydown', event => {
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    event.preventDefault();
    moveSlide(event.key === 'ArrowLeft' ? -1 : 1);
  });
  controls.hidden = false;
}
