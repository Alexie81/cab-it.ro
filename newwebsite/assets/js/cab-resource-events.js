/* Observe public resource interactions only after analytics consent. Never forward test inputs. */
(() => {
  'use strict';
  if (window.__cabResourceEvents) return;
  window.__cabResourceEvents = true;
  const track = (name, resource, placement) => {
    if (window.__cabitAnalyticsConsent !== true || navigator.doNotTrack === '1' ||
        navigator.globalPrivacyControl === true || typeof window.gtag !== 'function') return;
    if (!/^[a-z0-9-]{1,60}$/.test(resource)) return;
    const data = { send_to:'G-QPKXFL2GW9', resource_id:resource,
      page_location:location.origin + location.pathname, page_referrer:'' };
    if (placement) data.placement = placement;
    window.gtag('event', name, data);
  };
  const page = location.pathname.split('/').filter(Boolean).pop() || 'resurse';
  const isService = /^\/servicii\/(?:[a-z-]+\/)?$/.test(location.pathname);
  document.addEventListener('click', event => {
    const link = event.target.closest?.('a[href]');
    if (!link || link.origin !== location.origin) return;
    if (isService && link.pathname === '/contact/' && link.hash === '#formular' && link.closest('main')) {
      const placement = link.closest('.cab-service-brief') ? 'brief'
        : link.closest('[data-service-hero], .web-intro') ? 'hero'
        : link.closest('[data-service-final], .studio-final') ? 'final' : 'page';
      track('service_quote_click', page, placement);
    }
    const sheet = link.pathname.match(/^\/assets\/cab-it-([a-z-]+)\.csv$/);
    const resource = link.closest('.cab-practice')?.dataset.resource || page;
    if (link.hasAttribute('download')) track('worksheet_click', sheet ? sheet[1] : resource);
    else if (link.closest('.cab-practice,.lab')) {
      if (/^\/(?:contact|preturi|servicii)\//.test(link.pathname)) track('resource_offer_click', resource);
      else if (link.pathname.startsWith('/resurse/')) track('resource_open',link.pathname.split('/').filter(Boolean).pop());
    }
  });
  const test = document.querySelector('[data-lab]');
  if (test) {
    let used = false;
    const start = () => {if (!used) track('demo_interaction',page); used = true;};
    test.addEventListener('input',start);
    test.addEventListener('click',event => { if (event.target.closest('button:not([data-action=reset])')) start(); });
  }
  const video = document.querySelector('.lab video');
  if (video) {
    video.addEventListener('playing', () => track('demo_play',page), {once:true});
    video.addEventListener('ended', () => track('demo_complete',page), {once:true});
  }
})();
