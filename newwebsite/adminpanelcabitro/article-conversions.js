(() => {
  'use strict';
  const panel = document.querySelector('#conversii');
  if (!panel) return;
  const get = name => panel.querySelector('[data-conv-' + name + ']');
  const days = get('days'), sort = get('sort'), search = get('search');
  const previous = get('previous'), next = get('next'), status = get('status');
  const format = new Intl.NumberFormat('ro-RO', {maximumFractionDigits: 2});
  const normalize = s => s.normalize('NFD').replace(/\p{M}/gu,'').toLowerCase();
  const size = 10;
  let records = [], page = 0, controller, period = '';
  function render() {
    const term = normalize(search.value.trim());
    const rows = records.filter(r => r.filter.includes(term));
    const key = sort.value;
    rows.sort((a,b) => (b[key] ?? -1) - (a[key] ?? -1) || b.handoffs-a.handoffs ||
      b.direct-a.direct || b.quotes-a.quotes || b.views-a.views || a.title.localeCompare(b.title,'ro'));
    const pages = Math.ceil(rows.length/size);
    previous.disabled = page === 0;
    next.disabled = page+1 >= pages;
    get('page').textContent = pages ? (page+1)+' / '+pages : '—';
    status.textContent = period+' · '+(rows.length ? rows.length+' articole cu activitate' : 'Nu există activitate pentru selecția ta.');
    const body = get('rows');
    body.replaceChildren();
    rows.slice(page*size,(page+1)*size).forEach(row => {
      const tr = body.insertRow(), button = document.createElement('button');
      button.type = 'button';
      button.dataset.articleStats = row.slug;
      button.dataset.days = days.value;
      button.textContent = row.title;
      tr.insertCell().append(button);
      ['views','ai_views','quotes','rate','direct','assisted','handoffs','audits'].forEach(k => {
        const cell = tr.insertCell();
        cell.textContent = row[k] == null ? '—' : format.format(row[k]);
        if (key === k) cell.className = 'conv-selected';
      });
    });
  }
  async function load() {
    controller?.abort();
    controller = new AbortController();
    const {signal} = controller;
    status.textContent = 'Se încarcă indicatorii…';
    records = []; page = 0;
    previous.disabled = next.disabled = true;
    sort.disabled = search.disabled = true;
    get('rows').replaceChildren(); get('page').textContent = '';
    try {
      const response = await fetch('article-editor-api.php?conversions=1&period='+days.value,{cache:'no-store',signal});
      const data = await response.json();
      if (signal.aborted) return;
      if (!response.ok || !Array.isArray(data.rows)) throw Error();
      const date = s => s.split('-').reverse().join('.');
      period = date(data.from)+' – '+date(data.until);
      records = data.rows.map(r => {
        const sum = (...keys) => keys.reduce((s,k) => s+(r[k] || 0),0);
        const quotes = sum('intro_quote','final_quote','contact');
        return {title:r.title,slug:r.slug,filter:normalize(r.title+' '+r.slug),views:r.views || 0,
          ai_views:r.ai_views || 0,quotes,rate:r.views ? quotes*100/r.views : null,
          direct:sum('phone','whatsapp','email'),assisted:sum('assisted_phone','assisted_whatsapp','assisted_email'),
          handoffs:r.handoffs || 0,audits:r.audits || 0};
      });
      sort.disabled = search.disabled = false;
      render();
    } catch (error) {
      if (!signal.aborted) status.textContent = 'Nu am putut încărca raportul. Închide și redeschide secțiunea pentru a reîncerca.';
    }
  }
  panel.addEventListener('toggle', () => panel.open ? load() : controller?.abort());
  days.addEventListener('change', load);
  sort.addEventListener('change', () => { page = 0; render(); });
  search.addEventListener('input', () => { page = 0; render(); });
  previous.addEventListener('click', () => { page--; render(); });
  next.addEventListener('click', () => { page++; render(); });
  if (location.hash === '#conversii') panel.open = true;
})();
