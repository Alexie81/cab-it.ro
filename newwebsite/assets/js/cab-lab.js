/* The inline examples and recorded walkthroughs execute these same local rules. */
(function () {
  'use strict';
  function reconcile(expected, paid) {
    const result = new Map(expected.map(([key, amount]) => [key, {key, amount, paid: []}]));
    for (const [key, amount] of paid) {
      if (!result.has(key)) result.set(key, {key, amount:null, paid:[]});
      result.get(key).paid.push(amount);
    }
    return Array.from(result.values(), row => {
      const match = row.paid.length === 1 && row.amount !== null;
      const delta = match ? row.paid[0] - row.amount : null;
      const status = row.amount === null ? 'Fără comandă' : !row.paid.length ? 'Lipsește' :
        row.paid.length > 1 ? 'Dublură' : delta !== 0 ? 'Diferență' : 'Potrivire';
      return {...row, delta, status};
    });
  }
  function stock(log, event) {
    // All deliveries belong to the same test order, even after its return.
    if (event === 'return' && !log.includes('send')) return log;
    return log.includes(event) ? log : log.concat(event);
  }
  function openings(minutes, reserved) {
    return [['16:30',75], ['18:00',30]].filter(([time, free]) =>
      minutes <= free && !reserved.includes(time)).map(([time]) => time);
  }
  const bills = [['C101',18000],['C102',24000],['C103',9000],['C104',12000]];
  const receipts = [['C104',12000],['C102',21000],['C101',18000],['C104',12000]];
  if (typeof module !== 'undefined') {
    module.exports = {reconcile, stock, openings, bills, receipts};
    return;
  }
  const panel = document.querySelector('[data-lab]');
  if (!panel) return;
  panel.hidden = false;
  const get = selector => panel.querySelector(selector);
  const say = text => { get('[role=status]').textContent = text; };
  const button = name => get('[data-action="' + name + '"]');
  if (panel.dataset.lab === 'crm') {
    let events = [];
    panel.addEventListener('click', event => {
      const action = event.target.closest('button')?.dataset.action;
      if (!action) return;
      const next = action === 'reset' ? [] : stock(events, action);
      const returned = next.includes('return'), sent = next.includes('send');
      const repeat = events === next;
      events = next;
      get('[data-total]').textContent = sent ? '1' : '0';
      get('[data-stock]').textContent = sent && !returned ? '0' : '1';
      get('[data-back]').textContent = returned ? '1' : '0';
      button('send').textContent = sent ? 'Retrimite C101' : 'Trimite C101';
      button('return').disabled = !sent;
      say(repeat ? 'Mesaj deja procesat. Valorile rămân neschimbate.' :
        returned ? 'Retur verificat. Piesa a revenit o singură dată în stoc.' :
        sent ? 'O comandă salvată. Încearcă să o trimiți din nou.' : 'O piesă disponibilă. Nicio comandă.');
    });
  } else if (panel.dataset.lab === 'excel') {
    const price = value => value === null ? '—' : (value/100).toLocaleString('ro-RO') + ' lei';
    const compare = () => {
      const money = get('input');
      if (!money.validity.valid || money.value === '') {
        get('tbody').replaceChildren();
        say('Scrie o sumă între 0 și 9999 lei, cu cel mult două zecimale.');
        return;
      }
      const paid = receipts.slice();
      paid[1] = ['C102', Math.round(money.valueAsNumber * 100)];
      const result = reconcile(bills, paid);
      get('tbody').replaceChildren(...result.map(row => {
        const tr = document.createElement('tr');
        for (const label of [row.key, price(row.amount), row.paid.length > 1 ? '2 rânduri' : price(row.paid[0] ?? null), row.status]) {
          const td = document.createElement('td');
          td.textContent = label;
          tr.append(td);
        }
        tr.dataset.ok = String(row.status === 'Potrivire');
        return tr;
      }));
      const delta = result.find(row => row.key === 'C102').delta;
      say((delta ? 'C102 are ' + price(Math.abs(delta)) + (delta < 0 ? ' în minus.' : ' în plus.') :
        'C102 este achitată integral.') + ' Verifică separat plata lipsă și dublura.');
    };
    get('input').addEventListener('input', compare);
    button('reset').onclick = () => {get('input').value = 210; compare();};
    compare();
  } else if (panel.dataset.lab === 'calendar') {
    let held = [], chosen = '';
    function refresh() {
      const minutes = Number(get('select').value);
      const available = openings(minutes,held);
      chosen = '';
      for (const slot of panel.querySelectorAll('[data-time]')) {
        slot.disabled = !available.includes(slot.dataset.time);
        slot.setAttribute('aria-pressed','false');
      }
      button('save').disabled = true;
      say(available.length ? 'Ore disponibile pentru ' + minutes + ' de minute · ' + available.join(' și ') :
        'Nu mai există loc pentru durata selectată. Alege alt serviciu sau reia testul.');
    }
    get('select').onchange = refresh;
    for (const slot of panel.querySelectorAll('[data-time]')) {
      slot.onclick = () => {
        chosen = slot.dataset.time;
        for (const other of panel.querySelectorAll('[data-time]')) other.setAttribute('aria-pressed',String(other === slot));
        button('save').disabled = false;
        say('Ai ales ora ' + chosen + '. Confirmă intervalul în agenda de test.');
      };
    }
    button('save').onclick = () => {
      if (!openings(Number(get('select').value),held).includes(chosen)) return;
      const time = chosen;
      held.push(time);
      refresh();
      say('Ora ' + time + ' a fost rezervată în simulare și nu mai poate fi selectată. Nu s-a trimis nicio programare reală.');
    };
    button('reset').onclick = () => {held = []; get('select').value = '30'; refresh();};
    refresh();
  }
})();
