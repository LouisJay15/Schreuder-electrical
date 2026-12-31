(async () => {
  const $ = id => document.getElementById(id);
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const rand = n => 'R' + Math.round(n).toString().replace(/\B(?=(\d{3})+$)/g, '\u00a0');
  const el = (tag, props = {}, ...kids) => { const n = Object.assign(document.createElement(tag), props); n.append(...kids); return n; };

  /* ---------- The loan picture ---------- */
  const FULL = 1e6, LOAN = 6e5, CALL = 0.7, FINAL = 0.8;
  const stage = $('stage'), drop = $('drop');
  const say = r => r >= FINAL - 1e-4 ? 'loan-to-value. The bitcoin can be sold.'
    : r >= CALL - 1e-4 ? 'loan-to-value. A margin call is made.'
    : r > 0.6005 ? 'loan-to-value. The safety gap is shrinking.'
    : 'loan-to-value. There is room for the price to move.';

  function draw(value, loan, held = true) {
    const r = loan / value;
    stage.style.setProperty('--v', value / FULL);
    stage.style.setProperty('--l', loan / FULL);
    stage.classList.toggle('held', held);
    stage.classList.toggle('paid', loan > 1000);
    stage.classList.toggle('called', loan > 1000 && r >= CALL - 1e-4);
    $('v-asset').textContent = rand(value);
    $('v-debt').textContent = rand(loan);
    $('v-ltv').textContent = loan > 1000 ? Math.round(r * 100) + '%' : 'No loan';
    $('v-say').textContent = loan > 1000 ? say(r) : held ? 'yet. The bitcoin is set apart as security.' : 'open. The bitcoin is free to use.';
  }
  function dropTo(percent) {
    drop.value = percent;
    $('v-drop').textContent = percent + '%';
    drop.setAttribute('aria-valuetext', `${percent}% fall, loan-to-value ${Math.round(LOAN / (FULL * (1 - percent / 100)) * 100)}%`);
    draw(FULL * (1 - percent / 100), LOAN);
  }
  drop.addEventListener('input', () => { stopTween(); dropTo(+drop.value); });

  let frame = 0;
  const stopTween = () => cancelAnimationFrame(frame);
  function tweenDrop(target) {
    stopTween();
    if (calm) return dropTo(target);
    const from = +drop.value, start = performance.now();
    const tick = now => {
      const t = Math.min(1, (now - start) / 900);
      dropTo(Math.round(from + (target - from) * (1 - (1 - t) ** 3)));
      if (t < 1) frame = requestAnimationFrame(tick);
    };
    frame = requestAnimationFrame(tick);
  }

  /* ---------- Scrolling carries the same picture through the whole loan ---------- */
  const scenes = [[1, 0, 0], [1, 0, 1], [1, .6, 1], [.9, .6, 1], [.857143, .6, 1], [1, .6, 1], [1, 0, 0]];
  const steps = [...document.querySelectorAll('#steps li')];
  let inStory = false;
  function scrub() {
    const wide = innerWidth > 900;
    const line = innerHeight * (wide ? .5 : .72);
    const mids = steps.map(s => { const b = s.getBoundingClientRect(); return b.top + b.height / 2; });
    const active = mids[0] < innerHeight * 1.05;
    if (!active) {
      if (inStory) { inStory = false; stage.classList.remove('story'); dropTo(+drop.value); }
      return;
    }
    stopTween();
    inStory = true;
    stage.classList.add('story');
    let i = mids.findLastIndex(m => m <= line);
    let t = 0;
    if (i < 0) i = 0;
    else if (i < steps.length - 1) t = (line - mids[i]) / (mids[i + 1] - mids[i]);
    // Hold each scene while its text is being read, then move during the gap between two steps.
    t = Math.max(0, Math.min(1, (t - .35) / .4));
    if (calm) t = Math.round(t);
    t = t * t * (3 - 2 * t);
    const a = scenes[i], b = scenes[Math.min(i + 1, scenes.length - 1)];
    draw(FULL * (a[0] + (b[0] - a[0]) * t), FULL * (a[1] + (b[1] - a[1]) * t), !!(t < .5 ? a[2] : b[2]));
    steps.forEach((s, n) => s.classList.toggle('now', n === (t < .5 ? i : i + 1)));
  }
  let queued = false;
  const onScroll = () => { if (!queued) { queued = true; requestAnimationFrame(() => { queued = false; scrub(); }); } };
  addEventListener('scroll', onScroll, { passive: true });
  addEventListener('resize', onScroll);
  dropTo(0);
  if (!calm) $('steps').classList.add('live');
  scrub();

  /* ---------- White-label preview ---------- */
  document.querySelectorAll('.swatches button').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('.swatches button').forEach(o => o.setAttribute('aria-pressed', o === b));
    $('app').dataset.brand = b.dataset.brand;
    $('app-name').textContent = b.textContent.trim();
  }));

  /* ---------- The guide ---------- */
  const log = $('log'), ask = $('ask'), input = $('question'), starters = $('starters');
  let guide = null;
  const loaded = fetch('/assets/data/guide.json').then(r => { if (!r.ok) throw new Error(r.status); return r.json(); });
  loaded.then(d => { guide = d; }, () => {});
  const topic = id => guide.topics.find(t => t.id === id);

  const cards = {
    roles: () => {
      const paths = [['An exchange or crypto platform', 'white-label'], ['A fintech or advisory business', 'partner-start'], ['An institution', 'borrow'], ['A private holder', 'borrow']];
      return el('div', { className: 'card roles' }, ...paths.map(([label, id]) => {
        const b = el('button', { type: 'button', textContent: label });
        b.addEventListener('click', () => reply(label, { kind: 'answer', topic: topic(id) }));
        return b;
      }));
    },
    journey: () => el('ol', { className: 'card journey' }, ...['Request', 'Identity and credit checks', 'Agreement signed', 'Asset set apart', 'Rand paid out', 'Ratio watched', 'Repaid and released'].map(s => el('li', { textContent: s }))),
    split: () => el('div', { className: 'card split' },
      el('div', {}, el('b', { textContent: 'You' }), el('p', { textContent: 'Your app, your brand, your client relationship' })),
      el('div', {}, el('b', { textContent: 'Aloe Credit' }), el('p', { textContent: 'Credit decision, funding, margin calls, release' }))),
    loan: () => {
      const id = 'c' + Math.random().toString(36).slice(2, 7);
      const value = el('input', { id: id + 'v', type: 'text', inputMode: 'numeric', value: '1 000 000', autocomplete: 'off' });
      const ltv = el('input', { id: id + 'l', type: 'range', min: 20, max: 60, step: 5, value: 60 });
      const out = el('output', {});
      const update = () => {
        const v = Math.min(1e10, +value.value.replace(/\D/g, '') || 0);
        out.replaceChildren(el('b', { textContent: rand(v * ltv.value / 100) }), ` at ${ltv.value}% loan-to-value. A margin call would come if the asset fell to ${rand(v * ltv.value / 70)}.`);
      };
      value.addEventListener('input', update);
      ltv.addEventListener('input', update);
      update();
      return el('div', { className: 'card loan' }, el('label', { htmlFor: value.id, textContent: 'Asset value in rand' }), value, el('label', { htmlFor: ltv.id, textContent: 'Loan-to-value' }), ltv, out,
        el('a', { href: '/loan-simulator', textContent: 'Open the full simulator' }));
    },
  };
  const moves = { drop: 10, margin: 15 };

  function links(ids, className) {
    return el('div', { className }, ...ids.map(id => {
      const t = topic(id), b = el('button', { type: 'button', textContent: t.q });
      b.addEventListener('click', () => reply(t.q, { kind: 'answer', topic: t }));
      return b;
    }));
  }

  function open(change) {
    if (ask.classList.contains('talking')) return change();
    const go = () => { ask.classList.add('talking'); log.hidden = false; change(); };
    if (calm || !document.startViewTransition || innerWidth < 901) go(); else document.startViewTransition(go);
  }

  function reply(question, result) {
    const t = result.topic;
    open(() => {
      log.querySelectorAll('.next').forEach(n => n.remove());
      const you = el('p', { className: 'you', textContent: question });
      const body = el('div', { className: 'bot' });
      if (result.kind === 'near') body.append(el('p', { className: 'soft', textContent: guide.near }));
      [...t.a, ...(t.chat || [])].forEach(p => body.append(el('p', { textContent: p })));
      if (cards[t.card]) body.append(cards[t.card]());
      if (t.link) body.append(el('a', { className: 'button small', href: t.link[0], textContent: t.link[1] }));
      body.append(links(t.next, 'next'));
      log.append(you, body);
      starters.hidden = true;
      log.scrollTo({ top: you.offsetTop - 12, behavior: calm ? 'instant' : 'smooth' });
      if (moves[t.card] && !inStory) tweenDrop(moves[t.card]);
    });
  }

  $('composer').addEventListener('submit', async e => {
    e.preventDefault();
    const question = input.value.trim();
    if (!question) return input.focus();
    try { await loaded; } catch { location.href = '/questions'; return; }
    input.value = '';
    reply(question, AloeGuide.answer(guide, question));
  });
  starters.addEventListener('click', async e => {
    const a = e.target.closest('[data-ask]');
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    try { await loaded; } catch { location.href = a.href; return; }
    reply(a.textContent.trim(), { kind: 'answer', topic: topic(a.dataset.ask) });
  });
  document.querySelector('[data-focus-ask]').addEventListener('click', e => {
    e.preventDefault();
    scrollTo({ top: 0, behavior: calm ? 'instant' : 'smooth' });
    input.focus({ preventScroll: true });
  });
})();
