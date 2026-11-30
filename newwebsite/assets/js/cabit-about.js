(() => {
  const section = document.querySelector('.about-studio');
  if (!section || !('IntersectionObserver' in window) || !window.matchMedia('(prefers-reduced-motion: no-preference)').matches) return;

  const observer = new IntersectionObserver(entries => {
    for (const entry of entries) {
      if (entry.isIntersecting) {
        entry.target.classList.add('about-enter');
        observer.unobserve(entry.target);
      }
    }
  }, { threshold: 0.12 });
  section.querySelectorAll('[data-about-enter]').forEach(element => observer.observe(element));
})();
