/* The offer renderer owns prices. This calculator uses their original unit and never sends input data. */
(() => {
  const closeToCents = n => Math.ceil(n - Number.EPSILON * Math.max(1, n) * 4);
  function ads(media, fee, margin, percent) {
    if (media <= 0 || margin <= 0 || percent <= 0 || percent > 100 || fee < 0) return null;
    const gross = margin * (percent / 100);
    const total = media + fee;
    return {
      total, gross, maxMedia: gross * media / total,
      contracts: closeToCents(total / margin),
      inquiries: closeToCents(total / gross)
    };
  }
  function conversion(visits, sent, accepted) {
    if (![visits, sent, accepted].every(Number.isSafeInteger) || visits <= 0 || sent < 0 ||
        accepted < 0 || accepted > sent || sent > visits) return null;
    return [sent / visits, sent ? accepted / sent : null, accepted / visits];
  }
  function seoBudget(active, regular, periods) {
    const months = Math.min(3, Math.max(0, periods));
    return months * active + (3 - months) * regular;
  }
  if (typeof document === 'undefined') {
    if (typeof module !== 'undefined') module.exports = { ads, conversion, seoBudget };
    return;
  }
  const box = document.querySelector('.cabit-decision [data-estimator]');
  if (!box) return;
  const id = box.dataset.estimator;
  const output = box.querySelector('output');
  const field = name => box.querySelector('[name="' + name + '"]');
  const value = name => Number(field(name).value);
  const fields = Array.from(box.querySelectorAll('input[type="number"]'));
  const decimal = new Intl.NumberFormat('ro-RO', { maximumFractionDigits: 2 });
  const currencyFormat = new Intl.NumberFormat('ro-RO', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const money = n => (Number.isInteger(n) ? decimal : currencyFormat).format(n) + ' lei';
  const pct = n => decimal.format(n * 100) + '%';
  function result(first, rest) {
    const big = document.createElement('strong');
    big.textContent = first;
    output.replaceChildren(big, document.createTextNode(rest));
  }
  function optional(name) { return field(name).value !== ''; }
  let state = {};
  try { state = JSON.parse(document.getElementById('cabit-offers-state')?.textContent || '{}'); } catch { /* static fallback */ }
  let catalog = state.prices || {};
  let userFee = false;

  function update() {
    const priceKey = {
      'buget-site': 'website', 'buget-magazin': field('package')?.value,
      'cost-cerere': 'ads', 'raport-seo': 'seo_monthly'
    }[id];
    // Both the expiry fallback and subsequent campaign updates replace visible price elements.
    const element = priceKey && Array.from(document.querySelectorAll('main cabit-money[data-price-id="' + priceKey + '"]'))
      .find(el => !el.closest('del'));
    const record = catalog[priceKey];
    const current = Number(element?.dataset.priceAmount);
    const currency = element?.dataset.priceCurrency;
    if (priceKey && (!record || record.mode === 'quote' || !element || current <= 0 || !Number.isFinite(current) || currency !== 'RON')) {
      result('Estimare la cerere', 'Confirmăm tariful și moneda aplicabile proiectului tău înainte de ofertare.');
      return;
    }
    const tax = record?.tax === 'without' ? 'fără TVA' : record?.tax === 'included' ? 'cu TVA' : 'conform tarifelor afișate';
    if (id === 'cost-cerere' && !userFee) field('fee').value = String(current);
    if (fields.some(input => !input.validity.valid || (input.value === '' && ['cost-cerere','rata-conversie'].includes(id)))) {
      result('Verifică valorile', 'Folosește numere în limitele indicate, fără valori negative. Procentele pot ajunge la 100%.');
      return;
    }
    if (id === 'buget-site') {
      const included = box.querySelector('input:checked') && !optional('extra') ? ' Opțiunile bifate sunt de cotat.' : '';
      const renewal = optional('renew') ? money(value('renew')) : 'de confirmat';
      result('De la ' + money(current + value('extra') + value('first')) + ' în primul an',
        'Pachet ' + money(current) + ', suplimente introduse ' + money(value('extra') + value('first')) +
        '. Reînnoiri în anul 2 — ' + renewal + '. Sume orientative ' + tax + '. Costurile necunoscute nu intră în total.' + included);
    } else if (id === 'buget-magazin') {
      result('De la ' + money(current + value('extra')), 'Pachet ' + money(current) + ' și costuri introduse ' +
        money(value('extra')) + '. Estimare ' + tax + ', înainte de costurile recurente.');
    } else if (id === 'cost-cerere') {
      const data = ads(value('media'), value('fee'), value('margin'), value('close'));
      if (!data) return result('Pragul nu poate fi calculat', 'Bugetul media, marja și rata de închidere trebuie să fie mai mari decât zero.');
      result(money(data.gross) + ' / cerere, în total',
        'Din acest prag, media poate consuma cel mult ' + money(data.maxMedia) + ' pe cerere. La un cost lunar de ' +
        money(data.total) + ', pragul teoretic este de ' + data.inquiries + ' cereri la rata aleasă. Pentru acoperirea cheltuielii ai nevoie de ' +
        data.contracts + (data.contracts === 1 ? ' contract.' : ' contracte.') + ' Folosește sume pe aceeași bază fiscală. Tariful de pornire este ' + tax + '.');
    } else if (id === 'rata-conversie') {
      const rates = conversion(value('visits'), value('sent'), value('qualified'));
      if (!rates) return result('Verifică ordinea valorilor', 'Sunt necesare vizite. Cererile acceptate nu pot depăși confirmările, iar confirmările nu pot depăși vizitele.');
      result(pct(rates[2]) + ' din vizite aduc cereri acceptate',
        pct(rates[0]) + ' din vizite au o confirmare. ' + (rates[1] === null ? 'Fără confirmări nu putem calcula rata de acceptare.' : pct(rates[1]) + ' dintre cererile confirmate sunt acceptate.'));
    } else if (id === 'raport-seo') {
      const base = Number(record._offer?.old_amount || current);
      const periods = current === base ? 0 : Number(record._offer?.periods ?? 1);
      const amount = seoBudget(current, base, periods);
      result('De la ' + money(amount) + ' în 3 luni',
        'Prima lună de la ' + money(current) + '. Tarif standard de la ' + money(base) + ' pe lună, ' + tax +
        '. Calcul orientativ pentru un proiect, conform ofertei curente. Auditul separat și intervențiile suplimentare se cotează la cerere.');
    }
  }

  box.hidden = false;
  box.addEventListener('input', event => {
    if (event.target.name === 'fee') userFee = true;
    update();
  });
  box.addEventListener('change', update);
  document.addEventListener('cabit:prices-catalog', event => { catalog = event.detail || {}; update(); });
  document.addEventListener('cabit:prices-updated', update);
  window.addEventListener('pageshow', update);
  update();

  // The URL contains public option codes only. No prices, margins, or free text.
  if (id === 'buget-site' || id === 'buget-magazin') {
    const link = box.parentElement.querySelector('.ds-quote');
    function syncPlan() {
      const codes = id === 'buget-magazin' ? [field('package').value]
        : ['copy', 'language', 'calendar'].filter(name => field(name).checked);
      const url = new URL(link.href);
      if (codes.length) url.searchParams.set('pachet', codes.join('.'));
      else url.searchParams.delete('pachet');
      link.href = url.href;
    }
    function syncShop() {
      const tier = document.querySelector('[data-shop-package] input[name="shop-products"]:checked');
      if (tier && field('package')) {
        field('package').value = tier.value;
        update();
      }
      syncPlan();
    }
    box.addEventListener('change', event => {
      if (event.target === field('package')) {
        const radio = Array.from(document.querySelectorAll('[data-shop-package] input[name="shop-products"]'))
          .find(el => el.value === event.target.value);
        if (radio && !radio.checked) {
          radio.checked = true;
          radio.dispatchEvent(new Event('change', { bubbles: true }));
        }
      }
      syncPlan();
    });
    document.addEventListener('change', event => {
      if (event.target.matches('[data-shop-package] input[name="shop-products"]')) syncShop();
    });
    window.addEventListener('pageshow', syncShop);
    syncShop();
  }
})();
