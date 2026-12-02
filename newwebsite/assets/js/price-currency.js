(() => {
  'use strict';
  const key = 'cabit-price-currency';
  const validCurrency = value => value === 'RON' || value === 'EUR';
  const initialCurrency = (saved, zone, language) => validCurrency(saved) ? saved :
    zone === 'Europe/Bucharest' ? 'RON' : zone ? 'EUR' : /^ro(?:-|$)/i.test(language || '') ? 'RON' : 'EUR';
  const convert = (amount, base, target, rate) => base === target ? amount : base === 'RON' ? amount / rate : amount * rate;
  const number = (amount, converted) => new Intl.NumberFormat('ro-RO', {
    minimumFractionDigits: converted || !Number.isInteger(amount) ? 2 : 0, maximumFractionDigits: 2
  }).format(amount);
  if (typeof module !== 'undefined' && module.exports) {
    module.exports = { initialCurrency, convert, number }; return;
  }
  let nodes = [...document.querySelectorAll('cabit-money')];
  if (!nodes.length) return;
  let saved = null, zone = '', quote = null, preference;
  try { saved = localStorage.getItem(key); } catch (_) {}
  try { zone = Intl.DateTimeFormat().resolvedOptions().timeZone; } catch (_) {}
  preference = initialCurrency(saved, zone, navigator.language);
  let sources = nodes.map(node => ({ node, text: node.textContent, ...node.dataset }));
  const controls = [];
  const svg = '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h15m-4-4 4 4-4 4M20 16H5m4-4-4 4 4 4"/></svg>';
  const createControl = host => {
    const toolbar = document.createElement('div'); toolbar.className = 'cabit-currency';
    toolbar.innerHTML = '<div class="cabit-currency-main"><span class="cabit-currency-icon">' + svg + '</span><span class="cabit-currency-label">Moneda prețurilor</span><div class="cabit-currency-switch" role="group" aria-label="Moneda prețurilor"><button type="button" data-currency="RON" aria-pressed="false" aria-label="Afișează prețurile în lei" disabled>Lei</button><button type="button" data-currency="EUR" aria-pressed="false" aria-label="Afișează prețurile în euro" disabled>€</button></div></div><span class="cabit-currency-status" role="status" aria-live="polite"></span>';
    host(toolbar);
    toolbar.querySelectorAll('[data-currency]').forEach(button => button.addEventListener('click', () => {
      preference = button.dataset.currency;
      try { localStorage.setItem(key, preference); } catch (_) {}
      apply(true);
      toolbar.querySelector('[role="status"]').textContent = 'Prețurile sunt afișate în ' + (preference === 'RON' ? 'lei.' : 'euro.');
    }));
    controls.push(toolbar);
  };
  // Place the main control beside pricing, and a compact copy below a hero price when present.
  const area = document.querySelector('#pachete, #catalog, #oferta, #tarife, section.pricing-section');
  if (area) {
    const heading = area.querySelector('h2');
    let anchor = heading;
    if (heading && heading.parentElement !== area && !heading.parentElement.querySelector('cabit-money')) anchor = heading.parentElement;
    createControl(toolbar => anchor ? anchor.after(toolbar) : area.prepend(toolbar));
  }
  const hero = document.querySelector('.web-call-hero, .seo-hero, .out-hero');
  const heroMoney = hero && hero.querySelector('cabit-money');
  if (heroMoney) {
    const anchor = heroMoney.closest('.studio-estimate, .ads-rate, .studio-price, .out-price, .web-hero-price') || heroMoney.closest('p') || heroMoney.parentElement.parentElement;
    createControl(toolbar => { toolbar.classList.add('is-compact'); anchor.after(toolbar); });
  }
  if (!controls.length) return;
  function apply(animate = false) {
    if (!quote) return;
    sources.forEach(item => {
      const base = item.priceCurrency, amount = Number(item.priceAmount), converted = base !== preference;
      if (!Number.isFinite(amount) || !validCurrency(base)) return;
      const value = number(convert(amount, base, preference, quote.rate), converted);
      const currency = preference === 'RON' ? 'lei' : '€';
      item.node.textContent = item.priceField === 'full' ? [item.priceLabel, value, currency, item.pricePeriod].filter(Boolean).join(' ') : item.priceField === 'amount' ? value : currency;
      item.node.title = converted ? 'Echivalent la cursul BNR. Preț de bază: ' + number(amount, false) + ' ' + base : '';
    });
    controls.forEach(toolbar => {
      toolbar.querySelectorAll('[data-currency]').forEach(button => {
        button.disabled = false; button.setAttribute('aria-pressed', String(button.dataset.currency === preference));
      });
      toolbar.dataset.currency = preference;
    });
    document.documentElement.dataset.priceCurrency = preference;
    if (animate && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
      const visible = nodes.filter(node => node.checkVisibility ? node.checkVisibility() : node.getClientRects().length);
      visible.forEach(node => { node.getAnimations().forEach(animation => animation.cancel()); node.animate([{ opacity: .35 }, { opacity: 1 }], { duration: 230, easing: 'ease-out' }); });
    }
    document.dispatchEvent(new CustomEvent('cabit:currency-change', { detail: { currency: preference } }));
  }
  document.addEventListener('cabit:prices-updated', () => { nodes = [...document.querySelectorAll('cabit-money')]; sources = nodes.map(node => ({ node, text: node.textContent, ...node.dataset })); apply(); });
  const controller = new AbortController(); const timer = setTimeout(() => controller.abort(), 8000);
  fetch('/exchange-rate.php', { signal: controller.signal, credentials: 'omit', cache: 'no-store' })
    .then(response => { if (!response.ok) throw new Error('Rate unavailable'); return response.json(); })
    .then(data => {
      if (!data.ok || data.base !== 'EUR' || data.quote !== 'RON' || !Number.isFinite(data.rate) || data.rate <= 0 || !/^\d{4}-\d{2}-\d{2}$/.test(data.date)) throw new Error('Invalid rate');
      quote = data;
      controls.forEach(toolbar => { toolbar.dataset.bnrDate = data.date; });
      apply();
    })
    .catch(() => {
      controls.forEach(toolbar => {
        toolbar.classList.add('has-currency-error');
        toolbar.querySelector('[role="status"]').textContent = 'Conversie indisponibilă momentan. Afișăm prețurile de bază.';
        toolbar.querySelectorAll('[data-currency]').forEach(button => button.setAttribute('aria-pressed', String(sources.every(item => item.priceCurrency === button.dataset.currency))));
      });
    }).finally(() => clearTimeout(timer));
  window.addEventListener('storage', event => { if (event.key === key && validCurrency(event.newValue)) { preference = event.newValue; apply(); } });
})();
