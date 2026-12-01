(() => {
  'use strict';
  let section = document.querySelector('.cms-report');
  if (!section || !window.Chart) return;

  const shortDay = day => day.slice(8, 10) + '.' + day.slice(5, 7);
  const number = new Intl.NumberFormat('ro-RO');
  const show = value => value == null ? '—' : number.format(value);
  const reduce = matchMedia('(prefers-reduced-motion: reduce)');
  const forecastColor = '#7847b5';
  const clock = new Intl.DateTimeFormat('ro-RO', { timeZone: 'Europe/Bucharest', hour: '2-digit', minute: '2-digit' });
  const month = new Intl.DateTimeFormat('ro-RO', { timeZone: 'UTC', month: 'short', year: '2-digit' });
  let key = 'visitors', unit = 'day', project = true;
  let chart, report, buttons, points, futureIndex, lastInspected, revealStart, request;
  let readouts, resetTouch;
  const pick = selector => section.querySelector(selector);
  let viewport = null, expanded = null, closingExpanded = false;

  function syncViewport() {
    const total = points.length;
    if (viewport && viewport.count >= total) viewport = null;
    if (viewport) viewport.start = Math.max(0, Math.min(total - viewport.count, viewport.start));
    chart.options.scales.x.min = viewport ? viewport.start : undefined;
    chart.options.scales.x.max = viewport ? viewport.start + viewport.count - 1 : undefined;
    const count = viewport ? viewport.count : total;
    chart.data.datasets.forEach((dataset, index) => {
      dataset.pointRadius = count <= 18 ? (index ? 2.5 : 3.2) : 0;
      dataset.pointBorderWidth = count <= 18 ? 1.5 : 0;
      dataset.pointHoverBorderWidth = 1.5;
    });
    pick('[data-zoom="reset"]').textContent = Math.round(total / Math.max(1, count) * 100) + '%';
    pick('[data-zoom="reset"]').disabled = !viewport;
    pick('[data-zoom="out"]').disabled = !viewport;
    pick('[data-zoom="in"]').disabled = count <= 3;
    pick('.cms-chart-navigator').hidden = !viewport;
    if (viewport) {
      const slider = pick('[data-pan]');
      slider.max = total - count;
      slider.value = viewport.start;
      slider.style.setProperty('--pan-fill', (Number(slider.max) ? viewport.start / Number(slider.max) * 100 : 0) + '%');
      const label = dateLabel(points[viewport.start].time, true) + ' – ' + dateLabel(points[viewport.start + count - 1].time, true);
      pick('[data-zoom-period]').textContent = label;
      slider.setAttribute('aria-valuetext', label);
    }
  }

  function setViewport(start, count, animate = true) {
    count = Math.max(Math.min(3, points.length), Math.min(points.length, Math.round(count)));
    viewport = count < points.length ? {start:Math.round(start), count} : null;
    resetTouch();
    chart.setActiveElements([]);
    chart.tooltip.setActiveElements([], {x:0,y:0});
    syncViewport();
    const firstVisible = viewport?.start || 0;
    const lastVisible = viewport ? viewport.start + viewport.count - 1 : points.length - 1;
    inspect(Math.max(firstVisible, Math.min(lastVisible, lastInspected ?? lastVisible)));
    chart.update(!animate || reduce.matches ? 'none' : undefined);
  }

  function zoomBy(factor, anchor) {
    const start = viewport?.start || 0, count = viewport?.count || points.length;
    const center = anchor ?? start + (count - 1) / 2;
    const next = Math.max(3, Math.min(points.length, Math.round(count * factor)));
    setViewport(center - (center - start) * next / count, next);
  }

  async function closeExpanded(animate = true) {
    if (!expanded || closingExpanded) return;
    closingExpanded = true;
    const {dialog, panel, placeholder, button} = expanded;
    if (animate && !reduce.matches) {
      await dialog.animate([{opacity:1,transform:'translateY(0) scale(1)'},{opacity:0,transform:'translateY(16px) scale(.96)'}], {duration:230,easing:'ease-in',fill:'forwards'}).finished.catch(() => {});
    }
    dialog.close();
    placeholder.replaceWith(panel);
    dialog.remove();
    document.body.classList.remove('cms-chart-open');
    button.setAttribute('aria-expanded', 'false');
    button.title = 'Mărește graficul';
    button.setAttribute('aria-label', button.title);
    button.querySelector('[data-expand-icon]').hidden = false;
    button.querySelector('[data-collapse-icon]').hidden = true;
    expanded = null;
    closingExpanded = false;
    chart.resize();
    button.focus({preventScroll:true});
  }

  function openExpanded() {
    if (expanded) { closeExpanded(); return; }
    resetTouch();
    const panel = pick('.cms-traffic'), button = pick('[data-expand]');
    const origin = panel.getBoundingClientRect();
    const placeholder = document.createElement('div');
    placeholder.style.height = origin.height + 'px';
    panel.before(placeholder);
    const dialog = document.createElement('dialog');
    dialog.className = 'cms-chart-dialog';
    dialog.setAttribute('aria-label', 'Grafic interactiv mărit');
    section.append(dialog);
    dialog.append(panel);
    expanded = {dialog,panel,placeholder,button};
    dialog.showModal();
    document.body.classList.add('cms-chart-open');
    button.setAttribute('aria-expanded', 'true');
    button.title = 'Micșorează graficul';
    button.setAttribute('aria-label', button.title);
    button.querySelector('[data-expand-icon]').hidden = true;
    button.querySelector('[data-collapse-icon]').hidden = false;
    button.focus({preventScroll:true});
    dialog.addEventListener('cancel', event => { event.preventDefault(); closeExpanded(); });
    dialog.addEventListener('click', event => {
      const box = dialog.getBoundingClientRect();
      if (event.target === dialog && (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom)) closeExpanded();
    });
    chart.resize();
    if (!reduce.matches) {
      const destination = dialog.getBoundingClientRect();
      dialog.animate([{opacity:.4,transformOrigin:'top left',transform:`translate(${origin.left-destination.left}px,${origin.top-destination.top}px) scale(${origin.width/destination.width},${origin.height/destination.height})`}, {opacity:1,transformOrigin:'top left',transform:'translate(0,0) scale(1,1)'}], {duration:460,easing:'cubic-bezier(.22,.8,.25,1)'});
    }
  }

  function bindZoomGestures() {
    const canvas = chart.canvas;
    let pinch = null, frame = 0, distance = 0;
    canvas.addEventListener('wheel', event => {
      if (!event.ctrlKey || event.deltaY === 0) return;
      event.preventDefault();
      const r = canvas.getBoundingClientRect();
      const anchor = chart.scales.x.getValueForPixel((event.clientX-r.left)*chart.width/r.width);
      zoomBy(event.deltaY > 0 ? 1.25 : .8, anchor);
    }, {passive:false});
    canvas.addEventListener('dblclick', event => {
      if (!expanded) return;
      const r = canvas.getBoundingClientRect();
      zoomBy(.5, chart.scales.x.getValueForPixel((event.clientX-r.left)*chart.width/r.width));
    });
    // Keep one-finger page scrolling native; only a two-finger gesture belongs to the chart.
    canvas.addEventListener('touchstart', event => {
      if (event.touches.length !== 2) { pinch = null; return; }
      if (event.cancelable) event.preventDefault();
      resetTouch();
      const [a,b] = event.touches;
      const r = canvas.getBoundingClientRect();
      const anchor = chart.scales.x.getValueForPixel(((a.clientX+b.clientX)/2-r.left)*chart.width/r.width);
      const count = viewport?.count || points.length;
      distance = Math.max(1,Math.hypot(a.clientX-b.clientX,a.clientY-b.clientY));
      pinch = {distance,count,anchor,fraction:(anchor-(viewport?.start || 0))/Math.max(1,count-1)};
    }, {passive:false});
    canvas.addEventListener('touchmove', event => {
      if (!pinch || event.touches.length !== 2) return;
      if (event.cancelable) event.preventDefault();
      const [a,b] = event.touches;
      distance = Math.max(1,Math.hypot(a.clientX-b.clientX,a.clientY-b.clientY));
      if (frame) return;
      frame = requestAnimationFrame(() => {
        frame = 0;
        if (!pinch) return;
        const count = Math.max(3, Math.min(points.length, Math.round(pinch.count * pinch.distance / distance)));
        setViewport(pinch.anchor - pinch.fraction * (count-1), count, false);
      });
    }, {passive:false});
    for (const name of ['touchend','touchcancel']) canvas.addEventListener(name, () => {
      pinch = null;
      cancelAnimationFrame(frame);
      frame = 0;
    });
  }

  function dateLabel(time, full = false) {
    if (unit === 'hour') return (full ? shortDay(time) + ' · ' : '') + clock.format(new Date(time)) + (full ? ' UTC' + time.slice(-6) : '');
    if (unit === 'month') return month.format(new Date(time + 'T12:00:00Z'));
    const label = shortDay(time) + (full ? '.' + time.slice(0, 4) : '');
    return unit === 'week' && full ? 'Săptămâna din ' + label : label;
  }

  function source(time) {
    if (!report.siteFrom || !['visitors','views'].includes(key)) return 'Site';
    const day = time.slice(0, 10);
    if (day >= report.siteFrom) return 'Site';
    const end = new Date(day + 'T12:00:00Z');
    if (unit === 'week') end.setUTCDate(end.getUTCDate() + 6);
    if (unit === 'month') end.setUTCMonth(end.getUTCMonth() + 1, 0);
    if (end.toISOString().slice(0,10) >= report.siteFrom) return 'Google și site';
    return key === 'visitors' ? 'Clicuri Google' : 'Afișări în Google';
  }

  function inspect(index) {
    const point = points[index];
    if (!point || lastInspected === index) return;
    lastInspected = index;
    const real = index !== futureIndex;
    for (const reading of readouts) {
      reading.date.textContent = dateLabel(point.time, true);
      reading.date.dateTime = point.time;
      reading.actual.textContent = show(real ? point.actual[key] : null);
      reading.expected.textContent = show(point.expected[key]);
      reading.expected.parentElement.hidden = !project;
      reading.source.textContent = real ? source(point.time) : '';
      reading.source.hidden = !real;
    }
    pick('.cms-inspect').hidden = false;
  }

  function bindTouchCursor() {
    const canvas = chart.canvas;
    const guide = pick('.cms-touch-guide');
    const tip = pick('.cms-point-tip');
    let pointer = null, frame = 0, clientX = 0, clientY = 0;
    const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

    function paint() {
      frame = 0;
      const rect = canvas.getBoundingClientRect();
      const area = chart.chartArea;
      if (!rect.width || !area || !points.length) return;
      const x = clamp((clientX - rect.left) * chart.width / rect.width, area.left, area.right);
      const index = clamp(chart.scales.x.getValueForPixel(x), 0, points.length - 1);
      const changed = lastInspected !== index || !chart.getActiveElements().length;
      inspect(index);
      guide.hidden = tip.hidden = false;
      if (changed) {
        chart.setActiveElements(chart.data.datasets.flatMap((dataset,datasetIndex) => dataset.data[index] == null ? [] : [{datasetIndex,index}]));
        chart.update('none');
      }
      const px = x * rect.width / chart.width;
      const py = clientY - rect.top;
      guide.style.top = area.top * rect.height / chart.height + 'px';
      guide.style.height = area.height * rect.height / chart.height + 'px';
      guide.style.transform = 'translate3d(' + px + 'px,0,0)';
      const gap = 14;
      const left = px + gap + tip.offsetWidth <= rect.width ? px + gap : px - gap - tip.offsetWidth;
      const top = py > tip.offsetHeight + gap ? py - tip.offsetHeight - gap : py + gap;
      tip.style.transform = 'translate3d(' + clamp(left, 0, rect.width - tip.offsetWidth) + 'px,'
        + clamp(top, 0, Math.max(0, area.bottom * rect.height / chart.height - tip.offsetHeight)) + 'px,0)';
    }
    function track(event) {
      if (event.pointerType !== 'mouse' && event.pointerId !== pointer) return;
      clientX = event.clientX;
      clientY = event.clientY;
      if (!frame) frame = requestAnimationFrame(paint);
    }
    function finish() {
      cancelAnimationFrame(frame);
      frame = 0;
      pointer = null;
      guide.hidden = tip.hidden = true;
      chart.setActiveElements([]);
      chart.draw();
    }
    canvas.addEventListener('pointerdown', event => {
      if (event.pointerType === 'mouse') return;
      if (!event.isPrimary) { finish(); return; }
      if (!points.length) return;
      pointer = event.pointerId;
      // Direct touch has implicit pointer capture. Safari cancels it when a vertical pan starts.
      track(event);
    });
    canvas.addEventListener('pointermove', track);
    canvas.addEventListener('pointerleave', event => { if (event.pointerType === 'mouse') finish(); });
    for (const name of ['pointerup', 'pointercancel', 'lostpointercapture']) {
      canvas.addEventListener(name, event => { if (pointer === event.pointerId) finish(); });
    }
    return finish;
  }

  const cursor = {
    id: 'reportInteraction',
    beforeDatasetsDraw(instance) {
      // Reveal the curve once after changing a selection using the chart's own animation frames.
      const progress = reduce.matches ? 1 : Math.min(1, (performance.now() - revealStart) / 410);
      const { ctx, chartArea: a } = instance;
      ctx.save();
      ctx.beginPath();
      ctx.rect(a.left - 7, a.top - 8, (a.width + 14) * (1 - (1 - progress) ** 3), a.height + 16);
      ctx.clip();
    },
    afterDatasetsDraw(instance) {
      const { ctx, chartArea: a } = instance;
      ctx.restore();
      const hit = instance.getActiveElements()[0];
      if (!hit) return;
      const { x } = hit.element;
      ctx.save();
      if (pick('.cms-touch-guide').hidden) {
        ctx.strokeStyle = '#8294ab'; ctx.setLineDash([3,4]); ctx.beginPath();
        ctx.moveTo(x, a.top); ctx.lineTo(x, a.bottom); ctx.stroke(); ctx.setLineDash([]);
      }
      for (const active of instance.getActiveElements()) {
        const {x,y} = active.element;
        if (!Number.isFinite(y)) continue;
        const color = instance.data.datasets[active.datasetIndex].borderColor;
        ctx.fillStyle = color + '20'; ctx.beginPath(); ctx.arc(x,y,9,0,2*Math.PI); ctx.fill();
        ctx.strokeStyle = '#fff'; ctx.lineWidth = 2; ctx.fillStyle = color;
        ctx.beginPath(); ctx.arc(x,y,4.5,0,2*Math.PI); ctx.fill(); ctx.stroke();
      }
      ctx.restore();
    }
  };

  function mount() {
    viewport = null;
    report = JSON.parse(pick('[data-chart-report]').textContent);
    buttons = [...section.querySelectorAll('[data-metric]')];
    for (const button of buttons) button.disabled = false;
    pick('.cms-chart-controls').hidden = false;
    pick('[data-unit]').hidden = false;
    pick('[data-expand]').hidden = false;
    pick('.cms-plot').hidden = false;
    const strip = pick('.cms-inspect');
    const tip = pick('.cms-point-tip');
    tip.replaceChildren(...Array.from(strip.children, child => child.cloneNode(true)));
    readouts = [strip, tip].map(root => ({
      date: root.querySelector('time'), source: root.querySelector('[data-point-source]'),
      actual: root.querySelector('[data-point-actual]'), expected: root.querySelector('[data-point-expected]')
    }));
    chart = new Chart(pick('canvas'), {
      type: 'line', plugins: [cursor], data: { labels: [], datasets: [] },
      options: {
        responsive: true, maintainAspectRatio: false, locale: 'ro-RO',
        font: { family: getComputedStyle(section).fontFamily },
        events: [],
        animation: reduce.matches ? false : { duration: 540, easing: 'easeOutCubic' },
        interaction: { mode: 'index', intersect: false, axis: 'x' },
        layout: { padding: { top: 9, right: 7 } },
        scales: {
          x: { offset:true, grid:{display:false}, border:{display:false},
            ticks:{color:'#5f6368', maxTicksLimit:6, maxRotation:0} },
          y: { beginAtZero:true, suggestedMax:1, border:{display:false}, grid:{color:'#e8edf4'},
            ticks:{color:'#5f6368', precision:0, maxTicksLimit:5} }
        },
        plugins: { legend:{display:false}, tooltip:{
          enabled:false,
          displayColors:false, backgroundColor:'#ffffff', titleColor:'#202124', bodyColor:'#4d596a',
          borderColor:'#dce3ed', borderWidth:1, cornerRadius:10, padding:12,
          callbacks: {
            title: entries => entries.length ? dateLabel(points[entries[0].dataIndex].time, true) : '',
            label: item => item.dataset.label + ' ' + show(item.parsed.y),
            labelTextColor: item => item.dataset.borderColor
          }
        } }
      }
    });
    resetTouch = bindTouchCursor();
    bindZoomGestures();
    render();
  }

  function render() {
    resetTouch();
    const selected = buttons.find(button => button.dataset.metric === key);
    for (const button of buttons) button.setAttribute('aria-pressed', String(button === selected));
    for (const tile of document.querySelectorAll('.cms-overview [data-show-metric]')) {
      if (tile.dataset.showMetric === key) tile.setAttribute('aria-current', 'true');
      else tile.removeAttribute('aria-current');
    }
    const hourly = report.series.hour?.points.some(point => point.actual[key] !== null);
    const select = pick('[data-unit]');
    const option = select.querySelector('[value="hour"]');
    option.disabled = !hourly;
    option.textContent = hourly ? 'Orar' : report.series.hour ? 'Orar · fără date' : 'Orar · maximum 3 zile';
    option.title = hourly ? '' : report.series.hour
      ? 'Nu există înregistrări orare pentru acest indicator în interval. Istoricul importat din Google conține totaluri zilnice.'
      : 'Selectează Astăzi sau un interval de cel mult 3 zile pentru gruparea pe ore.';
    if (unit === 'hour' && !hourly) unit = 'day';
    select.value = unit;
    pick('[data-project]').checked = project;
    const series = report.series[unit];
    points = series.points.slice();
    futureIndex = project && series.prediction[key] !== null ? points.length : -1;
    if (futureIndex >= 0) points.push({ time: series.next, expected: series.prediction });
    const values = points.map((point, index) => index === futureIndex ? null : point.actual[key]);
    const estimates = points.map(point => point.expected[key]);
    const label = selected.querySelector('.cms-metric-name').textContent;
    const color = selected.dataset.color;
    pick('[data-current-label]').textContent = label;
    pick('[data-total]').textContent = show(report.totals[key]);
    pick('[data-forecast]').textContent = show(series.prediction[key]);
    pick('[data-forecast]').parentElement.hidden = !project;
    pick('[data-forecast-label]').textContent = 'Prognoză · ' + dateLabel(series.next, true);
    section.style.setProperty('--reading-color', color);
    for (const col of section.querySelectorAll('[data-column]')) {
      col.classList.toggle('cms-column-active', col.dataset.column === key);
    }
    pick('.cms-daily tfoot').hidden = !project;
    const empty = pick('[data-empty]');
    empty.hidden = values.some(value => value != null) || (project && estimates.some(value => value != null));
    empty.textContent = 'Nu există măsurători pentru acest indicator în interval.';
    chart.data.labels = points.map(point => dateLabel(point.time));
    chart.data.datasets = [{
      label:'Real', data:values, borderColor:color, pointBackgroundColor:color, borderWidth:2.6,
      fill:'origin', backgroundColor(context) {
        const {ctx,chartArea} = context.chart;
        if (!chartArea) return color + '0a';
        const gradient = ctx.createLinearGradient(0,chartArea.top,0,chartArea.bottom);
        gradient.addColorStop(0,color + '16'); gradient.addColorStop(1,color + '01');
        return gradient;
      },
      pointBorderColor: '#ffffff', pointBorderWidth: 1.5,
      pointRadius: values.length < 15 ? 3.2 : 1, pointHoverRadius:5, pointHitRadius:14,
      tension:0.2, cubicInterpolationMode:'monotone'
    }];
    if (project) chart.data.datasets.push({
      label:'Prognoză', data:estimates, borderColor:forecastColor, backgroundColor:forecastColor,
      borderWidth:2, borderDash:[5,5], order:1,
      pointRadius:estimates.length < 15 ? 2.5 : 0, pointHoverRadius:5, pointHitRadius:14,
      pointBorderColor:'#ffffff', pointBorderWidth:1,
      tension:0.2, cubicInterpolationMode:'monotone'
    });
    chart.setActiveElements([]);
    chart.tooltip.setActiveElements([], {x:0,y:0});
    lastInspected = -1;
    const lastReal = series.points.findLastIndex(point => point.actual[key] != null);
    pick('.cms-inspect').hidden = true;
    if (lastReal >= 0) inspect(lastReal);
    else if (futureIndex >= 0) inspect(futureIndex);
    syncViewport();
    revealStart = performance.now();
    chart.update(reduce.matches ? 'none' : undefined);
  }

  async function changePeriod(url, push) {
    if (expanded) await closeExpanded(false);
    request?.abort();
    const controller = new AbortController();
    request = controller;
    section.setAttribute('aria-busy', 'true');
    try {
      const response = await fetch(url, { signal: controller.signal, cache: 'no-store' });
      if (!response.ok) throw new Error('Raport indisponibil');
      const html = new DOMParser().parseFromString(await response.text(), 'text/html');
      const next = html.querySelector('.cms-report');
      const overview = html.querySelector('.cms-overview');
      if (!next || !next.querySelector('[data-chart-report]') || !overview) throw new Error('Sesiune expirată');
      if (controller.signal.aborted) return;
      resetTouch();
      chart.destroy();
      document.querySelector('.cms-overview').replaceWith(overview);
      section.replaceWith(next);
      section = next;
      mount();
      if (push) history.pushState(null, '', url);
      (section.querySelector('.cms-period [aria-current]') || section.querySelector('.cms-period a'))?.focus({ preventScroll: true });
    } catch (error) {
      if (!controller.signal.aborted) location.assign(url);
    } finally {
      if (request === controller) section.removeAttribute('aria-busy');
    }
  }

  document.addEventListener('click', event => {
    if (event.target.closest('[data-expand]')) { openExpanded(); return; }
    const zoom = event.target.closest('[data-zoom]');
    if (zoom) {
      if (zoom.dataset.zoom === 'reset') setViewport(0, points.length);
      else zoomBy(zoom.dataset.zoom === 'in' ? .5 : 2);
      return;
    }
    const tile = event.target.closest('.cms-overview [data-show-metric]');
    if (tile && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
      event.preventDefault();
      key = tile.dataset.showMetric;
      render();
      chart.canvas.focus({ preventScroll:true });
      pick('#traffic-heading').scrollIntoView({ behavior:reduce.matches ? 'instant' : 'smooth', block:'start' });
      return;
    }
    if (!section.contains(event.target)) return;
    const button = event.target.closest('[data-metric]');
    if (button) {
      key = button.dataset.metric;
      render();
      if (!reduce.matches) pick('.cms-readings').animate(
        [{ opacity:0.45, transform:'translateY(4px)' }, { opacity:1, transform:'translateY(0)' }],
        {duration:280, easing:'ease-out'});
      if (matchMedia('(max-width:620px)').matches && pick('.cms-plot').getBoundingClientRect().bottom < 60) {
        pick('#traffic-heading').scrollIntoView({ behavior:reduce.matches ? 'instant' : 'smooth', block:'start' });
      }
      return;
    }
    const link = event.target.closest('.cms-period a, [data-report-period]');
    if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && event.button === 0) {
      event.preventDefault(); changePeriod(link.href, true);
    }
  });
  document.addEventListener('change', event => {
    if (event.target.matches('[data-project]')) project = event.target.checked;
    else if (event.target.matches('[data-unit]')) { unit = event.target.value; viewport = null; }
    else return;
    render();
  });
  document.addEventListener('input', event => {
    if (event.target.matches('[data-pan]') && viewport) setViewport(Number(event.target.value), viewport.count, false);
  });
  document.addEventListener('keydown', event => {
    if (event.target !== chart.canvas || !['ArrowLeft','ArrowRight','Home','End','Escape'].includes(event.key)) return;
    event.preventDefault();
    let active = [];
    if (event.key !== 'Escape') {
      const datasets = chart.data.datasets;
      const valid = points.flatMap((_point,i) => (!viewport || i >= viewport.start && i < viewport.start + viewport.count) && datasets.some(dataset => dataset.data[i] != null) ? [i] : []);
      if (!valid.length) return;
      let pos = valid.indexOf(lastInspected) + (event.key === 'ArrowLeft' ? -1 : 1);
      if (event.key === 'Home') pos = 0;
      if (event.key === 'End') pos = valid.length - 1;
      const index = valid[Math.max(0, Math.min(valid.length - 1, pos))];
      inspect(index);
      active = datasets.flatMap((dataset,datasetIndex) => dataset.data[index] == null ? [] : [{datasetIndex,index}]);
    }
    chart.setActiveElements(active);
    chart.tooltip.setActiveElements(active, {x:chart.chartArea.left,y:chart.chartArea.top});
    chart.update('none');
  });
  document.addEventListener('submit', event => {
    if (!event.target.matches('.cms-range form')) return;
    event.preventDefault();
    const url = new URL(location.href);
    url.search = new URLSearchParams(new FormData(event.target)).toString();
    changePeriod(url, true);
  });
  window.addEventListener('popstate', () => changePeriod(location.href, false));
  mount();
})();
