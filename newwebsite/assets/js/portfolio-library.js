(() => {
  const section = document.querySelector('.project-index');
  if (!section) return;
  const filters = section.querySelector('.project-filters');
  const buttons = [...filters.querySelectorAll('button[data-filter]')];
  const picker = section.querySelector('select');
  const field = section.querySelector('input[type="search"]');
  const status = section.querySelector('.project-count');
  const empty = section.querySelector('.project-empty');
  const grid = section.querySelector('.project-grid');
  const pager = section.querySelector('.project-pagination');
  const numbers = pager.querySelector('.project-page-numbers');
  const previous = pager.querySelector('[data-step="-1"]');
  const next = pager.querySelector('[data-step="1"]');
  const form = field.form;
  const clear = form.querySelector('.project-search__clear');
  const suggestions = [...form.querySelectorAll('.project-search__ideas button')];
  const normalize = value => value.toLocaleLowerCase('ro').normalize('NFD')
    .replace(/\p{M}/gu,'').replace(/\be[- ]commerce\b/g,'ecommerce').replace(/[^a-z0-9]+/g,' ').trim();
  const stop = new Set(('a ai al ale am ar as au ca cam care caut cautam ce cel cei ceva chiar cum cu da daca de din dintre doresc dorim dupa exemple exemplu face fac facem fara fi fie firma firmei fost gasesc ' +
    'imi imi in inca intr la le lor ma mai meu mi mult ne nevoie nostru o online ori pe pentru pot poate poata potrivit prin proiect proiecte proiectul proiectele sa sau se si sunt sur unul un una unde unui unei vad vrea vrem vreau').split(' '));
  // Map different expressions of the same need to the vocabulary used by the case studies.
  const concepts = [
    ['magazin',/^(magazin|shop|ecommerce|boutique)/], ['site',/^(site|website|web)$/],
    ['programare',/^(programar|programare|rezerv|calendar|booking|agenda)/], ['service',/^(service|atelier|reparat|repara$)/],
    ['piesa',/^(pies|component[ae])/], ['stoc',/^(stoc|inventar)/],
    ['aplicatie',/^(aplicati|soft(?:ware)?$|app$)/], ['factura',/^(factur)/],
    ['automatizare',/^(automatiz|automate$)/], ['comanda',/^(comand|comenz)/], ['raport',/^(raport|rapoarte)/],
    ['meniu',/^(meniu|meniuri)/], ['restaurant',/^(restaurant|localuri)/], ['copii',/^(bebe|bebelus|copii)/],
    ['haine',/^(moda$|fashion|imbracaminte|haine|vestiment)/], ['masaj',/^(masaj|maseur)/],
    ['eveniment',/^(eveniment|events?$)/], ['trotineta',/^(trotinet)/], ['calculator',/^(calculator|laptop|pc$)/],
    ['publicitate',/^(promovar|campani|reclam|publicitat|ads$)/], ['foto',/^(foto|fotograf)/]
  ];
  const aliases = new Map();
  function concept(word) {
    if (!aliases.has(word)) aliases.set(word, concepts.find(([,pattern]) => pattern.test(word))?.[0] || word);
    return aliases.get(word);
  }
  function terms(text) {
    const words = new Set(normalize(text).split(' ').filter(Boolean));
    return {words, topics:new Set([...words].map(concept))};
  }
  const projects = [...grid.querySelectorAll('article')].map(card => {
    const title = normalize(card.querySelector('h2,h3').textContent);
    return {card,title,fields:[
      [terms(title),10], [terms(card.querySelector('.cabit-portfolio-card__body p').textContent),6],
      [terms(card.dataset.metaTag || ''),4], [terms(card.dataset.searchTopics || ''),3]
    ]};
  });

  function relevance(project, query, words) {
    if (!query) return 1;
    if (project.title === query) return 1000;
    if (project.title.includes(query)) return 200;
    if (!words.length) return 0;
    let score = 0;
    for (const word of words) {
      let best = 0;
      for (const [field, weight] of project.fields) {
        if (field.words.has(word)) best = Math.max(best,weight + 3);
        else if (field.topics.has(concept(word))) best = Math.max(best,weight);
        else if (word.length >= 4 && [...field.words].some(term => term.startsWith(word))) best = Math.max(best,weight * .45);
      }
      if (!best) return 0;
      score += best;
    }
    return score;
  }
  const pageSize = 6;
  let page = 1;
  let category = '*';
  let matches = projects;
  for (const button of buttons) {
    button.type = 'button';
    picker.add(new Option(button.textContent.trim(), button.dataset.filter));
  }

  function showPage(requested) {
    const total = matches.length;
    const pages = Math.ceil(total / pageSize);
    page = Math.max(1, Math.min(requested, pages));
    const start = (page - 1) * pageSize;
    const visible = matches.slice(start, start + pageSize);
    const onPage = new Set(visible);
    for (const project of projects) {
      project.card.hidden = !onPage.has(project);
      project.card.classList.toggle('project-row-end', project === visible[visible.length - 1]);
    }
    grid.dataset.shown = String(visible.length);
    empty.hidden = total !== 0;
    status.textContent = total === 0 ? '0 proiecte' : total === 1 ? '1 proiect' :
      pages > 1 ? 'Proiectele ' + (start + 1) + '–' + (start + visible.length) + ' din ' + total : total + ' proiecte';
    pager.hidden = pages < 2;
    if (numbers.childElementCount !== pages) {
      numbers.replaceChildren();
      for (let i = 1; i <= pages; i++) {
        const link = document.createElement('button');
        link.type = 'button';
        link.dataset.page = String(i);
        link.textContent = String(i);
        link.setAttribute('aria-label', 'Pagina ' + i);
        link.setAttribute('aria-controls', grid.id);
        numbers.append(link);
      }
    }
    for (const link of numbers.children) {
      if (Number(link.dataset.page) === page) link.setAttribute('aria-current','page');
      else link.removeAttribute('aria-current');
    }
    previous.disabled = page === 1;
    next.disabled = page >= pages;
  }

  function filterProjects(requested = 1) {
    const query = normalize(field.value);
    const words = [...new Set(query.split(' ').filter(word => word && !stop.has(word)))];
    const scores = new Map();
    for (const project of projects) {
      if (category !== '*' && !project.card.classList.contains(category.slice(1))) continue;
      const score = relevance(project, query, words);
      if (score) scores.set(project, score);
    }
    matches = [...scores.keys()].sort((a,b) => scores.get(b) - scores.get(a));
    const ordered = [...matches, ...projects.filter(project => !scores.has(project))];
    if (ordered.some((project,i) => grid.children[i] !== project.card)) {
      grid.append(...ordered.map(project => project.card));
    }
    clear.hidden = !field.value;
    suggestions.forEach(button => button.setAttribute('aria-pressed',String(query === normalize(button.textContent))));
    for (const button of buttons) {
      const current = button.dataset.filter === category;
      button.setAttribute('aria-pressed', String(current));
      button.classList.toggle('active', current);
    }
    picker.value = category;
    showPage(requested);
  }

  pager.addEventListener('click', event => {
    const button = event.target.closest('button');
    if (!button || button.disabled) return;
    const requested = button.dataset.page ? Number(button.dataset.page) : page + Number(button.dataset.step);
    if (requested === page) return;
    showPage(requested);
    section.querySelector('#project-index-title').focus({preventScroll:true});
    section.scrollIntoView({block:'start', behavior:'instant'});
  });
  filters.addEventListener('click', event => {
    const button = event.target.closest('button[data-filter]');
    if (button) { category = button.dataset.filter; filterProjects(); }
  });
  picker.addEventListener('change', () => { category = picker.value; filterProjects(); });
  function setQuery(value) {
    field.value = value;
    filterProjects();
  }
  form.addEventListener('submit', event => { event.preventDefault(); filterProjects(); });
  suggestions.forEach(button => button.addEventListener('click', () => setQuery(button.textContent)));
  clear.addEventListener('click', () => { setQuery(''); field.focus({preventScroll:true}); });
  field.addEventListener('keydown', event => {
    if (event.key === 'Escape' && field.value) { event.preventDefault(); setQuery(''); }
  });
  field.addEventListener('input', () => filterProjects());
  empty.querySelector('button').addEventListener('click', () => {
    category = '*'; field.value = ''; filterProjects(); field.focus({preventScroll:true});
  });
  grid.addEventListener('click', event => {
    if (event.target.closest('a')) history.replaceState({...history.state, projectLibrary:{category, query:field.value, page}}, '');
  });
  section.querySelector('.project-search').hidden = false;
  section.querySelector('.project-tools').hidden = false;
  const saved = history.state?.projectLibrary;
  if (saved && buttons.some(button => button.dataset.filter === saved.category)) {
    category = saved.category;
    field.value = typeof saved.query === 'string' ? saved.query.slice(0,160) : '';
  }
  filterProjects(Number.isInteger(saved?.page) ? saved.page : 1);
})();
