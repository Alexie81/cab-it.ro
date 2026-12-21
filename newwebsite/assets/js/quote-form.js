// Load before cabit-next initializes the form. Never copy URL text into the brief.
(() => {
  const form = document.querySelector('#formular[data-conversation-form]');
  if (!form || form.querySelector('input[name="service"]:checked')) return;
  const key = new URLSearchParams(location.search).get('serviciu');
  const topics = new Map([
    ['website', ['Creare website', 'Ce servicii oferi și ce ai vrea să poată face un vizitator pe site?']],
    ['website-local', ['Creare website', 'În ce localități lucrezi și pentru ce servicii vrei să primești cereri?']],
    ['restaurant', ['Creare website', 'Cum se numește localul? Ai nevoie de meniu, rezervări sau comenzi online?', 'Site restaurant']],
    ['programari', ['Creare website', 'Ce servicii se pot rezerva și cum gestionezi acum programările?', 'Site cu programări']],
    ['redesign', ['Creare website', 'Care este adresa site-ului actual? Ce vrei să schimbi și ce pagini trebuie păstrate?', 'Refacere site']],
    ['tehnic', ['Creare website', 'Ce platformă folosești și ce problemă vrei să rezolvi? Nu trimite parole sau date de acces.', 'Suport web']],
    ['magazin-online', ['Creare website', 'Ce vinzi și câte produse ai? Dacă ai deja magazinul, spune-ne ce vrei să îmbunătățești.', 'Magazin online']],
    ['seo', ['SEO în Google', 'Care este adresa site-ului și pentru ce servicii sau produse vrei să fii găsit?']],
    ['seo-local', ['SEO în Google', 'Ce servicii oferi și în ce localități? Poți adăuga linkul profilului din Google Maps.', 'SEO local']],
    ['audit-seo', ['SEO în Google', 'Ce site vrei să analizăm și ce schimbări ai observat în Google?', 'Audit SEO']],
    ['promovare', ['Reclame online', 'Ce promovezi, în ce zonă și ce buget lunar ai pentru reclame?']],
    ['social-media', ['Reclame online', 'Pe ce rețele vrei să publici și ce materiale ai deja?', 'Social media']],
    ['automatizare', ['Automatizare AI', 'Ce sarcină se repetă, cât de des și în ce aplicații lucrează echipa?', 'Automatizări']],
    ['crm', ['Automatizare AI', 'Cum înregistrezi cererile acum și ce ar trebui să poată face echipa în CRM?', 'Aplicație CRM']],
    ['conversii', ['Creare website', 'Pe ce pagină se opresc vizitatorii și ce acțiune ai vrea să finalizeze?', 'Conversii']],
    ['analiza', ['Creare website', 'Ce site vrei să măsori și ce decizie ai vrea să iei pe baza datelor?', 'Analiză digitală']]
  ]);
  if (!topics.has(key)) return;
  const [group, question, label] = topics.get(key);
  const choices = Array.from(form.querySelectorAll('input[name="service"]'));
  const index = choices.findIndex(input => input.value === group);
  if (index < 0) return;
  const choice = choices[index];
  const hint = form.querySelectorAll('.contact-prompt > span')[index];
  choice.checked = true;
  if (hint) hint.textContent = question;
  const plan = new URLSearchParams(location.search).get('pachet');
  if (plan && (key === 'website' || key === 'magazin-online')) {
    const options = key === 'website'
      ? [['copy', 'texte pentru pagini'], ['language', 'versiune în altă limbă'], ['calendar', 'rezervări online']]
      : [['shop', 'până la 100 de produse'], ['shop500', '101–500 de produse'], ['shoplarge', 'peste 500 de produse']];
    const brief = form.querySelector('textarea[name="message"]');
    const codes = key === 'website' ? plan.split('.') : [plan];
    const selected = options.filter(([code]) => codes.includes(code)).map(([, text]) => text);
    if (brief && !brief.value && selected.length) {
      brief.value = 'Doresc o ofertă pentru ' +
        (key === 'website' ? 'un site de prezentare cu ' : 'un magazin online cu ') + selected.join(', ') + '.\n';
    }
  }
  if (label && choice.parentElement.lastChild?.nodeType === Node.TEXT_NODE) {
    choice.parentElement.lastChild.textContent = label;
    choice.value = label;
    // The default prompts are toggled by CSS using the original radio values.
    if (hint) {
      const showHint = () => { hint.style.display = choice.checked ? 'block' : ''; };
      showHint();
      form.addEventListener('change', showHint);
    }
  }
})();
