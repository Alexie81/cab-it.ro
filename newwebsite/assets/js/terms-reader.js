(() => {
  const reader = document.querySelector('.terms-reader');
  if (!reader) return;
  const nav = reader.querySelector('.terms-nav');
  const label = nav.querySelector('strong');
  const toggle = nav.querySelector('button');
  const menu = nav.querySelector('#terms-chapters');
  const links = [...menu.querySelectorAll('a')];
  const headings = links.map(link => document.getElementById(link.hash.slice(1)));
  const small = matchMedia('(max-width:760px)');
  function setOpen(open) {
    toggle.setAttribute('aria-expanded', String(open));
    menu.hidden = !open;
  }
  function fit() {
    toggle.hidden = !small.matches;
    label.hidden = small.matches;
    setOpen(!small.matches);
  }
  toggle.addEventListener('click', () => setOpen(menu.hidden));
  nav.addEventListener('keydown', event => {
    if (small.matches && !menu.hidden && event.key === 'Escape') {
      setOpen(false);
      toggle.focus();
    }
  });
  menu.addEventListener('click', event => {
    const link = event.target.closest('a');
    if (!link || !small.matches) return;
    setOpen(false);
    headings[links.indexOf(link)].focus({preventScroll:true});
  });
  small.addEventListener('change', fit);
  fit();
  function markChapter() {
    const offset = parseFloat(getComputedStyle(headings[0]).scrollMarginTop) + 4;
    let active = 0;
    for (let i = 1; i < headings.length; i++) {
      if (headings[i].getBoundingClientRect().top > offset) break;
      active = i;
    }
    links.forEach((link,i) => {
      if (i === active) link.setAttribute('aria-current','location');
      else link.removeAttribute('aria-current');
    });
  }
  if ('IntersectionObserver' in window) {
    let observer;
    function observeChapters() {
      const top = Math.min(innerHeight - 2, Math.ceil(parseFloat(getComputedStyle(headings[0]).scrollMarginTop)) + 4);
      observer?.disconnect();
      observer = new IntersectionObserver(markChapter, {rootMargin:'-' + top + 'px 0px -' + (innerHeight - top - 2) + 'px 0px'});
      headings.forEach(heading => observer.observe(heading));
      markChapter();
    }
    observeChapters();
    window.addEventListener('resize', observeChapters);
  }
  window.addEventListener('hashchange', markChapter);
  markChapter();
})();
