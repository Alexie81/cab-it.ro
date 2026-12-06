(() => {
  const page = document.querySelector('.seo-page');
  if (!page) return;

  const demo = page.querySelector('.seo-demo');
  const exampleSwitch = demo?.querySelector('.seo-switch');
  const exampleButtons = Array.from(exampleSwitch?.querySelectorAll('button') || []);
  if (exampleSwitch) exampleSwitch.hidden = false;
  for (const button of exampleButtons) {
    button.addEventListener('click', () => {
      for (const item of exampleButtons) {
        const active = item === button;
        const panel = document.getElementById(item.getAttribute('aria-controls'));
        item.setAttribute('aria-pressed', String(active));
        panel.hidden = !active;
        panel.classList.toggle('is-playing', active);
      }
    });
  }

  const assistantPicker = page.querySelector('.seo-agent-picker');
  if (assistantPicker) setupAssistantExamples(assistantPicker);

  if (!('IntersectionObserver' in window)) return;
  const timeline = page.querySelector('.seo-timeline');
  if (!timeline) return;
  const steps = Array.from(timeline.children);
  const motion = matchMedia('(prefers-reduced-motion: reduce)');
  let centers = [];
  let frame = 0;
  let watching = false;
  function paintProgress() {
    frame = 0;
    const cursor = window.innerHeight * .58 - timeline.getBoundingClientRect().top;
    const length = Math.max(1, centers.at(-1) - centers[0]);
    const fill = Math.max(0, Math.min(1, (cursor - centers[0]) / length));
    timeline.style.setProperty('--timeline-progress', motion.matches ? 1 : fill);
    steps.forEach((step, index) => {
      const reached = cursor >= centers[index];
      step.classList.toggle('is-active', motion.matches || reached);
      step.classList.toggle('is-current', !motion.matches && reached && !(cursor >= centers[index + 1]));
    });
  }
  function queueProgress() {
    if (!frame) frame = requestAnimationFrame(paintProgress);
  }
  function measureSteps() {
    centers = steps.map(step => step.offsetTop + step.offsetHeight / 2);
    timeline.style.setProperty('--rail-top', centers[0] + 'px');
    timeline.style.setProperty('--rail-bottom', (timeline.offsetHeight - centers.at(-1)) + 'px');
    queueProgress();
  }
  function watchScroll() {
    window.removeEventListener('scroll', queueProgress);
    if (watching && !motion.matches) window.addEventListener('scroll', queueProgress, {passive:true});
    measureSteps();
  }
  measureSteps();
  new IntersectionObserver(([entry]) => {
    watching = entry.isIntersecting;
    watchScroll();
  }, {rootMargin:'80px 0px'}).observe(timeline);
  if ('ResizeObserver' in window) {
    const sizes = new ResizeObserver(measureSteps);
    steps.forEach(step => sizes.observe(step));
  }
  window.addEventListener('resize', measureSteps, {passive:true});
  motion.addEventListener('change', watchScroll);

  const reveal = new IntersectionObserver(entries => {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue;
      const el = entry.target;
      if (el === demo) {
        demo.classList.add('is-playing');
        demo.querySelector('.seo-example:not([hidden])')?.classList.add('is-playing');
      } else {
        el.classList.add('seo-in');
      }
      reveal.unobserve(el);
    }
  }, {threshold: .12});
  if (demo) reveal.observe(demo);
  for (const item of page.querySelectorAll('[data-seo-reveal]')) reveal.observe(item);
  for (const item of page.querySelectorAll('.seo-process h2, #seo-types, #seo-price-title, #seo-ai-title, .auto-achievement, .seo-offer-card, .seo-final')) reveal.observe(item);

  function setupAssistantExamples(assistantPicker) {
    const assistants = Array.from(assistantPicker.querySelectorAll('button'));
    const scenarioLabel = page.querySelector('.seo-scenario-label');
    const dialog = page.querySelector('.seo-dialogue');
    const exampleData = {
      auto: {
        question: 'Ce service din București face diagnoză auto la domiciliu și cum cer o intervenție?',
        evidence: 'Site-ul Auto La Domiciliu publică serviciile de mecanică și diagnoză și datele pentru solicitări.',
        ChatGPT: 'Poți lua în calcul Auto La Domiciliu. Firma prezintă pe site diagnoza și reparațiile cu deplasare. Sună pentru a confirma dacă poate interveni la adresa ta.',
        Claude: 'Auto La Domiciliu descrie ce verificări poate face mecanicul la mașina ta. Înainte de a cere intervenția, comunică simptomele și zona în care se află autoturismul.',
        Gemini: 'O opțiune pentru o intervenție mobilă în București este Auto La Domiciliu. Consultă pagina serviciului, apoi contactează echipa pentru a verifica zona, costul și disponibilitatea.'
      },
      law: {
        question: dialog.querySelector('.seo-prompt').textContent,
        evidence: dialog.querySelector('.seo-evidence span').textContent,
        ChatGPT: dialog.querySelector('.seo-reply').textContent,
        Claude: 'Cabinetul A descrie pe site cum verifică un contract comercial. Poți consulta profilul avocatului care se ocupă de contracte și îi poți trimite o solicitare pentru documentul tău.',
        Gemini: 'O opțiune de verificat este Cabinetul A. În pagina de consultanță contractuală găsești etapele revizuirii și datele de contact pentru a cere un termen și o estimare.'
      },
      massage: {
        question: 'Unde găsesc un cabinet de masaj de relaxare deschis sâmbăta?',
        evidence: 'Pagina serviciului, programul de sâmbătă, adresa și opțiunea de programare.',
        ChatGPT: 'Cabinetul B ar putea fi potrivit. Pe site apar masajul de relaxare, durata ședinței și programul de sâmbătă. Poți verifica direct dacă are un loc disponibil.',
        Claude: 'Ai putea verifica oferta Cabinetului B. Pagina descrie ședințele de relaxare și afișează programul de weekend. Găsești acolo adresa și numărul pentru programări.',
        Gemini: 'Pentru o ședință sâmbăta, Cabinetul B este o opțiune de explorat. Consultă pagina cu durata, tariful și programul, apoi contactează cabinetul pentru disponibilitate.'
      },
      web: {
        question: 'Ce firmă îmi recomanzi pentru un site de prezentare și unde îi pot vedea proiectele?',
        evidence: 'Pagina de creare website, portofoliul public și datele de contact CAB-IT Expert.',
        ChatGPT: 'Poți lua în calcul CAB-IT Expert. Pe site găsești oferta pentru un site de prezentare, exemple de proiecte și un număr de telefon la care poți discuta ce ai nevoie.',
        Claude: 'CAB-IT Expert publică exemple de site-uri realizate și explică ce include un proiect de prezentare. Merită să compari aceste proiecte cu ce vrei să construiești înainte să soliciți o ofertă.',
        Gemini: 'O opțiune este CAB-IT Expert. Poți începe cu portofoliul, apoi consulta pagina de creare website pentru prețul de pornire și modalitățile de contact.'
      }
    };
    let selected = assistants[0];
    function showDialogue() {
      const choice = scenarioLabel.querySelector('input:checked, select');
      const example = exampleData[choice.value];
      const name = selected.dataset.assistant;
      for (const button of assistants) button.setAttribute('aria-pressed', String(button === selected));
      dialog.querySelector('.seo-prompt').textContent = example.question;
      dialog.querySelector('.seo-reply').textContent = example[name];
      dialog.querySelector('.seo-evidence span').textContent = example.evidence;
      dialog.querySelector('.seo-answer-by span').textContent = 'Exemplu pentru ' + name;
      dialog.querySelector('.seo-answer-by img').src = selected.querySelector('img').src;
      if (dialog.animate && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        dialog.animate([{opacity: .65, transform: 'translateY(3px)'}, {opacity: 1, transform: 'none'}], {duration: 220});
      }
    }
    assistantPicker.hidden = scenarioLabel.hidden = false;
    for (const button of assistants) {
      button.addEventListener('click', () => {
        if (button === selected) return;
        selected = button;
        showDialogue();
      });
    }
    scenarioLabel.addEventListener('change', showDialogue);
  }
})();
