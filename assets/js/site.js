(() => {
  const button = document.querySelector('.menu-button');
  const menu = document.getElementById('menu');
  if (button) {
    const set = open => { button.setAttribute('aria-expanded', open); menu.classList.toggle('open', open); };
    button.addEventListener('click', () => set(button.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') { set(false); button.focus(); }
    });
  }
  // Stops a double click from sending a form twice. The page reload or the back button frees it again.
  document.addEventListener('submit', e => {
    if (e.target.method !== 'post' || e.defaultPrevented) return;
    if (e.target.dataset.sent) { e.preventDefault(); return; }
    e.target.dataset.sent = '1';
    e.submitter?.setAttribute('aria-busy', 'true');
  });
  addEventListener('pageshow', () => document.querySelectorAll('form[data-sent]').forEach(f => {
    delete f.dataset.sent;
    f.querySelector('[aria-busy]')?.removeAttribute('aria-busy');
  }));
  for (const box of document.querySelectorAll('[data-show-password]')) {
    box.addEventListener('change', () => box.form.querySelectorAll('.pw').forEach(i => { i.type = box.checked ? 'text' : 'password'; }));
  }
})();
