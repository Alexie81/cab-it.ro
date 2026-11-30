(() => {
  const input = document.getElementById('archive-query');
  const source = document.getElementById('archive-title-index');
  if (!input || !source) return;

  const panel = document.querySelector('.archive-matches');
  const heading = panel.querySelector('h2');
  const list = panel.querySelector('ul');
  const more = panel.querySelector('.archive-more');
  const status = document.getElementById('archive-live');
  let articles;
  let timer;

  function normalize(value) {
    return value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('ro').trim();
  }

  function showResults() {
    const query = input.value.trim();
    const text = normalize(query);
    if (text.length < 2) {
      panel.hidden = true;
      status.textContent = '';
      return;
    }
    if (!articles) {
      articles = JSON.parse(source.textContent).map(([title, url]) => ({ title, url, text: normalize(title) }));
    }
    const words = text.split(/\s+/);
    const matches = articles.filter(article => words.every(word => article.text.includes(word)));
    const visible = matches.slice(0, 6);
    const message = matches.length === 0 ? 'Niciun titlu găsit' : matches.length === 1 ? 'Un titlu găsit' : matches.length + ' titluri găsite';
    heading.textContent = message;
    status.textContent = message + (matches.length > visible.length ? '. Primele șase rezultate sunt afișate.' : '.');
    list.replaceChildren(...visible.map(article => {
      const row = document.createElement('li');
      const link = document.createElement('a');
      link.href = article.url;
      link.textContent = article.title;
      row.append(link);
      return row;
    }));
    more.href = '/blog/?' + new URLSearchParams({ q: query });
    panel.hidden = false;
  }

  input.addEventListener('input', () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(showResults, 120);
  });
  input.addEventListener('keydown', event => {
    if (event.key === 'Escape' && input.value) {
      event.preventDefault();
      input.value = '';
      window.clearTimeout(timer);
      showResults();
    }
  });
  window.addEventListener('pageshow', showResults);
})();
