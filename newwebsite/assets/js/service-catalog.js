(() => {
  const catalog = document.querySelector('.directory-catalog');
  if (catalog) {
    const controls = catalog.querySelector('.directory-controls');
    const grid = catalog.querySelector('.directory-grid');
    const cards = [...grid.children];
    const status = catalog.querySelector('.directory-status');
    controls.hidden = false;
    for (const button of controls.querySelectorAll('button')) {
      button.addEventListener('click', () => {
        if (button.getAttribute('aria-pressed') === 'true') return;
        const group = button.dataset.filter;
        for (const option of controls.children) {
          option.setAttribute('aria-pressed', String(option === button));
        }
        grid.dataset.filtered = group;
        for (const card of cards) {
          card.hidden = group !== 'all' && group !== card.dataset.group;
        }
        status.textContent = cards.filter(card => !card.hidden).length + ' servicii afișate';
      });
    }
  }

  const format = new Intl.NumberFormat('ro-RO', { style: 'percent', maximumFractionDigits: 2 });
  for (const panel of document.querySelectorAll('[data-rate-panel]')) {
    const total = panel.querySelector('[data-total]');
    const done = panel.querySelector('[data-done]');
    const output = panel.querySelector('output');
    function update() {
      const visits = total.valueAsNumber;
      const conversions = done.valueAsNumber;
      const validVisits = Number.isSafeInteger(visits) && visits > 0;
      const validConversions = Number.isSafeInteger(conversions) && conversions >= 0 && (!validVisits || conversions <= visits);
      total.setAttribute('aria-invalid', String(!validVisits));
      done.setAttribute('aria-invalid', String(!validConversions));
      output.toggleAttribute('data-invalid', !validVisits || !validConversions);
      if (!validVisits) output.textContent = 'Introdu un număr întreg de sesiuni, mai mare decât zero.';
      else if (!validConversions) output.textContent = 'Introdu un număr întreg între zero și totalul sesiunilor.';
      else output.textContent = format.format(conversions / visits);
    }
    panel.querySelector('.rate-inputs').hidden = false;
    total.addEventListener('input', update);
    done.addEventListener('input', update);
    update();
  }
})();
