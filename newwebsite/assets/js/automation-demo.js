for (const flow of document.querySelectorAll('.studio-flow')) {
  const steps = Array.from(flow.querySelectorAll('li'));
  const controls = flow.querySelector('.studio-controls');
  const advance = controls.querySelector('button');
  const message = flow.querySelector('.studio-step-info');
  const position = controls.querySelector('small');
  let index = 0;

  function showStep() {
    steps.forEach((step, i) => {
      if (i === index) step.setAttribute('aria-current', 'step');
      else step.removeAttribute('aria-current');
    });
    const active = steps[index];
    message.textContent = active.querySelector('p').textContent;
    position.textContent = 'Pasul ' + (index + 1) + ' din ' + steps.length;
    advance.querySelector('span').textContent = index === steps.length - 1 ? 'Reia exemplul' : 'Pasul următor';
  }

  flow.dataset.flowReady = '';
  advance.addEventListener('click', () => {
    index = (index + 1) % steps.length;
    showStep();
  });
  showStep();
  controls.hidden = message.hidden = false;
}
