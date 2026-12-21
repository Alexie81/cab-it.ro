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
  function seoBudget(active, regular, periods, duration = 3) {
    const months = Math.min(duration, Math.max(0, periods));
    return months * active + (duration - months) * regular;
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
  const pct = n => n > 0 && n < 0.00005 ? '<0,01%' : decimal.format(n * 100) + '%';
  function part(tag, name, text) {
    const node = document.createElement(tag);
    node.className = name;
    node.textContent = text;
    return node;
  }
  function notice(title, message, invalid = []) {
    invalid.forEach(input => input.setAttribute('aria-invalid', 'true'));
    output.className = 'ds-notice';
    output.replaceChildren(part('strong', 'ds-alert', title), part('span', 'ds-message', message));
  }
  function result(title, amount, rows, note = '', ratio = null) {
    output.className = ratio === null ? '' : 'ds-rate';
    const value = part('strong', 'ds-value', amount);
    if (ratio !== null) value.style.setProperty('--rate', (ratio * 100) + '%');
    const list = part('span', 'ds-rows', '');
    for (const [label, figure] of rows) {
      const row = part('span', 'ds-row', label);
      row.append(part('b', '', figure));
      list.append(row);
    }
    output.replaceChildren(part('span', 'ds-title', title), value, list);
    if (note) output.append(part('span', 'ds-note', note));
  }
  let state = {};
  try { state = JSON.parse(document.getElementById('cabit-offers-state')?.textContent || '{}'); } catch { /* static fallback */ }
  let catalog = state.prices || {};
  let userFee = false;

  function update() {
    const priceKey = {
      'buget-magazin': field('package')?.value,
      'cost-cerere': 'ads', 'raport-seo': 'seo_monthly'
    }[id];
    // Both the expiry fallback and subsequent campaign updates replace visible price elements.
    const element = priceKey && Array.from(document.querySelectorAll('main cabit-money[data-price-id="' + priceKey + '"]'))
      .find(el => !el.closest('del'));
    const record = catalog[priceKey];
    const current = Number(element?.dataset.priceAmount);
    const currency = element?.dataset.priceCurrency;
    if (priceKey && (!record || record.mode === 'quote' || !element || current <= 0 || !Number.isFinite(current) || currency !== 'RON')) {
      notice('Estimare la cerere', 'Confirmăm tariful și moneda aplicabile proiectului tău înainte de ofertare.');
      return;
    }
    const tax = record?.tax === 'without' ? 'fără TVA' : record?.tax === 'included' ? 'cu TVA' : 'conform tarifelor afișate';
    if (id === 'cost-cerere' && !userFee) field('fee').value = String(current);
    fields.forEach(input => input.removeAttribute('aria-invalid'));
    const invalid = fields.filter(input => !input.validity.valid);
    if (invalid.length) {
      const input = invalid[0];
      const message = input.validity.stepMismatch && input.step === '1' ? 'Folosește numere întregi pentru vizite și cereri.'
        : 'Introdu o valoare între ' + decimal.format(input.min) + ' și ' + decimal.format(input.max) +
          (input.step === '1' ? '.' : ', cu cel mult două zecimale.');
      return notice('Verifică valorile', message, invalid);
    }
    if (id === 'buget-magazin') {
      result('Buget de lansare de la', money(current + value('extra')), [
        ['Pachet', money(current)], ['Import și integrări', money(value('extra'))]
      ], 'Sume ' + tax + '. Transportul, tranzacțiile și licențele recurente se verifică separat.');
    } else if (id === 'cost-cerere') {
      const data = ads(value('media'), value('fee'), value('margin'), value('close'));
      if (!data) return notice('Verifică bugetul', 'Bugetul media, marja și rata de închidere trebuie să fie pozitive.');
      result('Prag total pe cerere', money(data.gross), [
        ['Din care media, cel mult', money(data.maxMedia)],
        ['Buget lunar total', money(data.total)],
        ['Cereri estimate la prag', decimal.format(data.inquiries)],
        ['Contracte necesare', decimal.format(data.contracts)]
      ], 'Tariful de pornire pentru administrare este ' + tax + '.');
    } else if (id === 'rata-conversie') {
      const rates = conversion(value('visits'), value('sent'), value('qualified'));
      if (!rates) {
        const tooMany = value('sent') > value('visits');
        return notice('Verifică numărul de cereri', tooMany ? 'Confirmările nu pot depăși vizitele.' :
          'Cererile acceptate nu pot depăși confirmările.', [field(tooMany ? 'sent' : 'qualified')]);
      }
      result('Rata de conversie', pct(rates[2]), [
        ['Confirmate din vizite', pct(rates[0])],
        ['Acceptate din confirmate', rates[1] === null ? '—' : pct(rates[1])]
      ], 'Cereri acceptate din totalul vizitelor', rates[2]);
    } else if (id === 'raport-seo') {
      const base = Number(record._offer?.old_amount || current);
      const periods = current === base ? 0 : Number(record._offer?.periods ?? 1);
      const months = Number(box.querySelector('[name="months"]:checked').value);
      const amount = seoBudget(current, base, periods, months);
      const rows = [['Prima lună de la', money(current)], ['Tarif standard lunar', money(base)]];
      if (base > current) rows.push(['Reducere totală', money(base * months - amount)]);
      result((months === 1 ? 'Prima lună' : 'Total pe ' + months + ' luni') + ' de la', money(amount), rows,
        'Estimare ' + tax + ', conform ofertei curente.');
    }
  }

  box.querySelector('.ds-reset').addEventListener('click', () => {
    userFee = false;
    for (const input of fields) input.value = input.defaultValue;
    if (id === 'raport-seo') box.querySelector('[name="months"][value="3"]').checked = true;
    if (id === 'buget-magazin') {
      field('package').selectedIndex = 0;
      field('package').dispatchEvent(new Event('change', { bubbles: true }));
    }
    update();
  });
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
  if (id === 'buget-magazin') {
    const link = box.parentElement.querySelector('.ds-quote');
    function syncPlan() {
      const url = new URL(link.href);
      url.searchParams.set('pachet', field('package').value);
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
