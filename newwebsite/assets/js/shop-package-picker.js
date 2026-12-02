(() => {
  'use strict';
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  function bind() { document.querySelectorAll('[data-shop-package]').forEach(picker => {
    if(picker.dataset.bound) return; picker.dataset.bound='true';
    let animation;
    const card = picker.closest('article');
    picker.addEventListener('change', event => {
      if (!event.target.matches('input[type="radio"]')) return;
      const selected = event.target.value;
      const panel = [...picker.querySelectorAll('[data-shop-tier]')].find(item => item.dataset.shopTier === selected);
      if (!panel) return;
      if (animation) animation.cancel();
      if (!reduced.matches) animation = panel.animate([
        { opacity: .2, transform: 'translateY(7px)' },
        { opacity: 1, transform: 'translateY(0)' }
      ], { duration: 320, easing: 'cubic-bezier(.22,.8,.25,1)' });
      picker.querySelector('[role="status"]').textContent = [...panel.querySelectorAll('.shop-package-price > *, .shop-package-tax, .shop-package-description')].map(item => item.textContent.trim()).filter(Boolean).join(' ');
      card.querySelectorAll('a[href*="serviciu=magazin-online"]').forEach(link => {
        const url = new URL(link.href);
        url.searchParams.set('pachet', selected);
        link.href = url.href;
      });
    });
  }); }
  bind(); document.addEventListener('cabit:prices-updated',bind);
})();
