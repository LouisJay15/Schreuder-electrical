(() => {
  const $ = id => document.getElementById(id);
  const NS = 'http://www.w3.org/2000/svg';
  const rand = n => 'R' + Math.round(n).toString().replace(/\B(?=(\d{3})+$)/g, '\u00a0');
  const CALL = 70, FINAL = 80;
  const svg = $('chart');

  function add(tag, attrs, text) {
    const n = document.createElementNS(NS, tag);
    for (const k in attrs) n.setAttribute(k, attrs[k]);
    if (text) n.textContent = text;
    svg.append(n);
  }

  function draw() {
    const value = Math.min(1e12, +$('value').value.replace(/\D/g, '') || 0);
    const ltv = +$('ltv').value, fall = +$('fall').value;
    const loan = value * ltv / 100;
    const at = f => ltv / (1 - f / 100);
    const now = at(fall);
    const callFall = (1 - ltv / CALL) * 100, finalFall = (1 - ltv / FINAL) * 100;

    $('ltv-out').textContent = ltv + '%';
    $('fall-out').textContent = fall + '%';
    $('loan').textContent = rand(loan);
    $('call').textContent = rand(loan / CALL * 100);
    $('final').textContent = rand(loan / FINAL * 100);
    const lead = `After a ${fall}% fall the asset is worth ${rand(value * (1 - fall / 100))} and loan-to-value is ${Math.round(now)}%. `;
    $('verdict').textContent = !value ? 'Enter the value of the asset to begin.'
      : lead + (now >= 100 ? 'The loan is now larger than the asset. It would have been sold before this point.'
      : now >= FINAL ? 'The asset can be sold to protect the loan.'
      : now >= CALL ? 'A margin call has been made. More security or a part repayment is needed.'
      : `It can fall ${(callFall - fall).toFixed(1).replace(/\.0$/, '')} points further before a margin call.`);

    const w = svg.clientWidth, h = svg.clientHeight, L = 46, R = 12, T = 14, B = 44;
    const X = f => L + f / 80 * (w - L - R), Y = r => T + (100 - Math.min(100, r)) / 100 * (h - T - B);
    svg.setAttribute('viewBox', `0 0 ${w} ${h}`);
    svg.replaceChildren();
    for (const r of [0, 20, 40, 60, 100]) {
      add('line', { class: 'axis', x1: L, x2: w - R, y1: Y(r), y2: Y(r) });
      add('text', { x: L - 8, y: Y(r) + 5, 'text-anchor': 'end' }, r + '%');
    }
    for (const f of [0, 20, 40, 60, 80]) add('text', { x: X(f), y: h - B + 20, 'text-anchor': f === 80 ? 'end' : 'middle' }, f + '%');
    add('text', { x: L, y: h - 4 }, 'Price fall from today');
    add('line', { class: 'call-line', x1: L, x2: w - R, y1: Y(CALL), y2: Y(CALL) });
    add('line', { class: 'final-line', x1: L, x2: w - R, y1: Y(FINAL), y2: Y(FINAL) });
    const end = 100 - ltv, pts = [];
    for (let f = 0; f <= Math.min(80, end); f += .5) pts.push(`${X(f).toFixed(1)},${Y(at(f)).toFixed(1)}`);
    add('polyline', { class: 'curve', points: pts.join(' ') });
    // Keep the two labels on whichever side the curve is not.
    const left = finalFall > 34;
    const lx = left ? L + 6 : w - R, anchor = left ? 'start' : 'end';
    add('text', { class: 'strong', x: lx, y: Y(FINAL) - 7, 'text-anchor': anchor }, 'Can be sold, 80%');
    add('text', { class: 'strong', x: lx, y: Y(CALL) + 18, 'text-anchor': anchor }, 'Margin call, 70%');
    add('line', { class: 'now', x1: X(fall), x2: X(fall), y1: Y(now), y2: Y(0) });
    add('circle', { class: 'dot', cx: X(fall), cy: Y(now), r: 9 });
    svg.setAttribute('aria-label', $('verdict').textContent);
  }
  $('value').addEventListener('blur', e => { const n = e.target.value.replace(/\D/g, ''); if (n) e.target.value = rand(+n).slice(1).replace(/\u00a0/g, ' '); });
  $('sim').addEventListener('input', draw);
  $('sim').addEventListener('submit', e => e.preventDefault());
  $('sim').addEventListener('reset', () => setTimeout(draw));
  new ResizeObserver(draw).observe(svg);
})();
